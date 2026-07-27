<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryLot;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SalePresentation;
use App\Models\SalePrice;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CatalogImportFromExcel extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'catalog:import-from-excel';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import products, categories, brands, variants, prices and stock from the LIDE Excel file';

    /**
     * Path to the Node.js parser script.
     */
    protected string $parserScript;

    /**
     * Path to the Excel file.
     */
    protected string $excelPath;

    /**
     * Default base unit ID (Unidad).
     * Dynamically resolved from the database.
     */
    protected ?int $defaultBaseUnitId = null;

    /**
     * Admin user ID for created_by fields.
     */
    protected int $adminUserId = 1;

    public function __construct()
    {
        parent::__construct();

        $this->parserScript = storage_path('app/import/parse-excel.mjs');
        $this->excelPath = base_path('../data/tienda-db.xlsx');
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // ── 0. Resolve default base unit ────────────────────────────
        $baseUnit = \App\Models\BaseUnit::where('name', 'Unidad')->first();
        if (! $baseUnit) {
            $this->error('No se encontró la unidad base "Unidad". Asegúrate de que exista un registro en base_units.');

            return Command::FAILURE;
        }
        $this->defaultBaseUnitId = $baseUnit->id;

        // ── 1. Verify prerequisites ──────────────────────────────────
        if (! file_exists($this->parserScript)) {
            $this->error("Parser script not found: {$this->parserScript}");

            return Command::FAILURE;
        }

        if (! file_exists($this->excelPath)) {
            $this->error("Excel file not found: {$this->excelPath}");

            return Command::FAILURE;
        }

        // Verify Node.js is available
        $nodeCheck = shell_exec('node --version 2>NUL');
        if (! $nodeCheck) {
            $this->error('Node.js is not available. Please install Node.js.');

            return Command::FAILURE;
        }

        // ── 2. Parse the Excel via Node.js ──────────────────────────
        $this->line('Parsing Excel file...');

        $command = sprintf(
            'node %s 2>NUL',
            escapeshellarg($this->parserScript)
        );

        $output = shell_exec($command);

        if (! $output) {
            $this->error('Failed to parse Excel file. Check that the Node.js script runs correctly.');

            return Command::FAILURE;
        }

        $data = json_decode($output, true);

        if (! $data || ! isset($data['products'])) {
            $this->error('Invalid JSON output from parser.');

            return Command::FAILURE;
        }

        $products = $data['products'];
        $this->info(sprintf('Parsed %d products from Excel.', count($products)));

        // ── 3. Import within a transaction ──────────────────────────
        DB::beginTransaction();

        try {
            // Track counters
            $categoriesCreated = 0;
            $brandsCreated = 0;
            $productsCreated = 0;
            $productsSkipped = 0;
            $variantsCreated = 0;
            $presentationsCreated = 0;
            $pricesCreated = 0;
            $lotsCreated = 0;
            $lotsSkippedNegative = 0;

            // ── 3a. Seed categories ────────────────────────────────
            $this->line('Importing categories...');
            $categoryCache = [];

            foreach ($data['categories'] as $catName) {
                $category = Category::firstOrCreate(
                    ['name' => $catName],
                    ['is_active' => true]
                );
                if ($category->wasRecentlyCreated) {
                    $categoriesCreated++;
                }
                $categoryCache[$catName] = $category->id;
            }

            // ── 3b. Seed brands ────────────────────────────────────
            $this->line('Importing brands...');
            $brandCache = [];

            foreach ($data['brands'] as $brandName) {
                $brand = Brand::firstOrCreate(
                    ['name' => $brandName],
                    ['is_active' => true]
                );
                if ($brand->wasRecentlyCreated) {
                    $brandsCreated++;
                }
                $brandCache[$brandName] = $brand->id;
            }

            // ── 3c. Import products → variants → presentations → prices → lots ──
            $now = Carbon::now();

            foreach ($products as $item) {
                $name = trim($item['name']);
                if (empty($name)) {
                    continue;
                }

                $internalCode = 'IMP-' . $item['old_id'];

                // Check for duplicate by internal_code
                $existingProduct = Product::where('internal_code', $internalCode)->first();
                if ($existingProduct) {
                    $this->warn(sprintf('SKIP: %s ya existe (internal_code: %s)', $name, $internalCode));
                    $productsSkipped++;
                    continue;
                }

                // Resolve category
                $categoryId = null;
                if (isset($categoryCache[$item['category']])) {
                    $categoryId = $categoryCache[$item['category']];
                }

                // Resolve brand
                $brandId = null;
                if (! empty($item['brand']) && isset($brandCache[$item['brand']])) {
                    $brandId = $brandCache[$item['brand']];
                }

                // Create the product
                $product = Product::create([
                    'name' => $name,
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'internal_code' => $internalCode,
                    'status' => 'active',
                ]);
                $productsCreated++;

                // SKU for variant
                $sku = 'IMP-' . $item['old_id'];

                // Check for duplicate SKU
                $existingVariant = ProductVariant::where('sku', $sku)->first();
                if ($existingVariant) {
                    $this->warn(sprintf('SKIP variant for %s: SKU %s ya existe', $name, $sku));
                    continue;
                }

                // Create variant
                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'name' => $name,
                    'sku' => $sku,
                    'base_unit_id' => $this->defaultBaseUnitId,
                    'is_active' => true,
                ]);
                $variantsCreated++;

                // Create default presentation
                $presentation = SalePresentation::create([
                    'product_variant_id' => $variant->id,
                    'name' => 'Unidad',
                    'conversion_factor' => 1,
                    'is_default' => true,
                    'is_active' => true,
                ]);
                $presentationsCreated++;

                // Create price (convert dollars to cents)
                $priceCents = (int) round($item['price'] * 100);
                SalePrice::create([
                    'sale_presentation_id' => $presentation->id,
                    'price_amount' => $priceCents,
                    'starts_at' => $now,
                    'created_by' => $this->adminUserId,
                ]);
                $pricesCreated++;

                // Create inventory lot if stock > 0
                if ($item['stock'] !== null && $item['stock'] > 0) {
                    InventoryLot::create([
                        'variant_id' => $variant->id,
                        'origin_type' => 'manual',
                        'received_at' => $now,
                        'initial_quantity' => $item['stock'],
                        'available_quantity' => $item['stock'],
                        'bonus_quantity' => 0,
                        'unit_cost_final_amount' => 0,
                        'status' => 'active',
                    ]);
                    $lotsCreated++;
                } elseif ($item['stock'] !== null && $item['stock'] < 0) {
                    $lotsSkippedNegative++;
                }
            }

            DB::commit();

            // ── 4. Show results ────────────────────────────────────
            $this->newLine();
            $this->info('=== Importación completada ===');
            $this->line("Categorías: {$categoriesCreated} creadas");
            $this->line("Marcas: {$brandsCreated} creadas");
            $this->line("Productos: {$productsCreated} creados ({$productsSkipped} ya existían)");
            $this->line("Variantes: {$variantsCreated} creadas");
            $this->line("Presentaciones: {$presentationsCreated} creadas");
            $this->line("Precios: {$pricesCreated} creados");
            $this->line("Stock: {$lotsCreated} lotes creados, {$lotsSkippedNegative} ignorados (stock negativo)");

            return Command::SUCCESS;

        } catch (\Throwable $e) {
            DB::rollBack();

            $this->error('Error durante la importación: ' . $e->getMessage());
            $this->line('Rollback completado. No se realizaron cambios.');

            return Command::FAILURE;
        }
    }
}
