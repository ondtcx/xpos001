@props(['onScan' => 'null', 'continuous' => false, 'sound' => false])

<div
    x-data="barcodeScanner({
        continuous: {{ $continuous ? 'true' : 'false' }},
        sound: {{ $sound ? 'true' : 'false' }},
        onScan: {{ $onScan }}
    })"
>
    {{-- Trigger button --}}
    <button
        type="button"
        x-on:click="cameraAvailable !== false && startScanner"
        x-bind:disabled="cameraAvailable === false"
        x-bind:class="{
            'opacity-50 cursor-not-allowed': cameraAvailable === false,
            'hover:bg-gray-50': cameraAvailable !== false
        }"
        class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
        x-bind:title="cameraAvailable === false ? 'No hay cámara disponible en este dispositivo' : 'Escanear código de barras'"
    >
        {{-- Camera icon (Heroicon outline) — no-slash overlay when unavailable --}}
        <span class="relative">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
            </svg>
            {{-- Diagonal slash overlay when camera unavailable --}}
            <svg x-show="cameraAvailable === false" x-cloak xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#dc2626" class="absolute inset-0 size-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" />
            </svg>
        </span>
    </button>

    {{-- Camera modal overlay --}}
    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
        x-on:click.self="stopScanner"
    >
        <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-2xl">
            {{-- Modal header --}}
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900">Escanear código de barras</h3>
                <button
                    type="button"
                    x-on:click="stopScanner"
                    class="rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Viewfinder: always visible so Html5Qrcode can measure it --}}
            <div class="relative rounded-lg overflow-hidden">
                <div id="barcode-scanner-reader" x-ref="scannerView" class="min-h-[240px] w-full bg-black"></div>

                {{-- Permission request overlay (before camera starts) --}}
                <div
                    x-show="!scanning && !error"
                    x-cloak
                    class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-gray-50 px-6"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="mb-4 size-12 text-gray-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                    </svg>
                    <p class="text-sm text-gray-500">Permití el acceso a la cámara cuando el navegador lo solicite.</p>
                </div>

                {{-- Error overlay --}}
                <div
                    x-show="error"
                    x-cloak
                    class="absolute inset-0 z-10 flex flex-col items-center justify-center border border-red-200 bg-red-50 p-4"
                >
                    <p class="text-sm font-medium text-red-800" x-text="error"></p>
                    <p class="mt-1 text-xs text-red-600">Podés ingresar el código manualmente.</p>
                    <button
                        type="button"
                        x-on:click="stopScanner"
                        class="mt-3 inline-flex items-center rounded-md bg-white px-3 py-1.5 text-sm font-semibold text-red-700 shadow-sm ring-1 ring-red-300 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                    >
                        Cerrar
                    </button>
                </div>

                {{-- Timeout hint overlay --}}
                <div
                    x-show="timeoutHint"
                    x-cloak
                    class="absolute bottom-0 left-0 right-0 z-10 rounded-md bg-amber-50 p-3 text-sm text-amber-800"
                >
                    <p>No se detectó ningún código. Asegurate de que el código de barras esté bien iluminado y centrado en el recuadro.</p>
                </div>

                {{-- Success flash (continuous mode auto-add confirmation, ~300 ms) --}}
                <div
                    x-show="flash"
                    x-cloak
                    class="pointer-events-none absolute inset-0 z-20 flex items-center justify-center bg-emerald-500/30"
                >
                    <span class="flex size-16 items-center justify-center rounded-full bg-emerald-500 text-white shadow-lg">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="size-8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
