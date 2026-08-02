# Tasks: Continuous Barcode Scanning + Scan Sound

## Review Workload Forecast

| Field | Value |
|-------|-------|
| Estimated changed lines | ~240 (range 200–300) |
| 400-line budget risk | Low |
| Chained PRs recommended | No (size fits one PR) |
| Suggested split | 3 work-unit commits (chain-ready) |
| Delivery strategy | force-chained (feature-branch-chain) |
| Chain strategy | feature-branch-chain |

Decision needed before apply: No
Chained PRs recommended: No
Chain strategy: feature-branch-chain
400-line budget risk: Low

### Suggested Work Units

| Unit | Goal | Likely PR | Notes |
|------|------|-----------|-------|
| 1 | Component props + flash element + static tests | PR 1 | base = feature/barcode-continuous-scan |
| 2 | Keep-alive + dedup JS + symbol tests | PR 2 | base = PR 1 branch |
| 3 | Beep/flash JS + POS/form wiring + view tests | PR 3 | base = PR 2 branch |

## Phase 1: Component Foundation (Unit 1)

- [x] 1.1 RED `BarcodeScannerTest`: `<x-barcode-scanner />` renders `continuous: false, sound: false` in `x-data="barcodeScanner({...})"`; with `:continuous="true" :sound="true"` renders `true`
- [x] 1.2 RED `BarcodeScannerTest`: assert `x-show="flash"` element present
- [x] 1.3 GREEN `backend/resources/views/components/barcode-scanner.blade.php`: `@props` add `continuous`/`sound` (default `false`); render booleans into x-data payload
- [x] 1.4 GREEN same file: add flash overlay (green tint + check badge, `x-show="flash"`, `x-cloak`, z-20) inside viewfinder (design D5)

## Phase 2: Keep-Alive & Dedup (Unit 2)

- [x] 2.1 RED `BarcodeScannerTest` (file-read of `backend/resources/js/barcode-scanner.js`, pattern: PosV2ScannerTest STORE_JS): symbols `COOLDOWN_MS`, `DEDUP_MS`, `pause(true)`, `resume()`
- [x] 2.2 GREEN `barcode-scanner.js`: read `continuous`/`sound` options; `_lastDecoded` dedup lock (`DEDUP_MS`=1500) before `onScan`; `_clearCooldownTimer()` (design D2)
- [x] 2.3 GREEN `barcode-scanner.js`: `continuous`+ok → `_beginCooldown()`: `pause(true)`, hide `scannerPausedUiElement` (try/catch), 1s (`COOLDOWN_MS`) → `resume()`; `continuous`+non-ok → keep scanning; `!continuous` → existing close path (D2/D3)
- [x] 2.4 GREEN `barcode-scanner.js`: `_cleanup()` clears cooldown timers — teardown mid-cooldown safe (`stop()` legal from PAUSED)

## Phase 3: Beep, Flash & Wiring (Unit 3)

- [x] 3.1 RED `BarcodeScannerTest`: JS contains `createOscillator`; `PosV2ScannerTest`: output has `continuous: true`, `sound: true`, `agregar(m[0]); return true`; `VariantFormScannerTest`: `sound: true` + `return true`, NOT `continuous: true` (regression guard)
- [x] 3.2 GREEN `barcode-scanner.js`: `_playBeep()` — AudioContext created/resumed in `startScanner()` gesture; ~1000 Hz square, ~120 ms, fast gain envelope, silent try/catch; `_showFlash()` ~300 ms timer (D1/D4/D5)
- [x] 3.3 GREEN `backend/resources/views/pos/index.blade.php`: `:continuous="true" :sound="true"`; exact-match branch returns `true`
- [x] 3.4 GREEN `backend/resources/views/catalog/variants/form.blade.php`: `:sound="true"`; `return true` after barcode fill

## Phase 4: Verification

- [x] 4.1 Run `cd backend && composer test` — 10 new tests all green; 231 passed / 3 failed. NOTE: the 3 failures are PRE-EXISTING and out of scope (2 stale `BarcodeScannerTest` assertions predating this change — `it_renders_the_scanner_trigger_button`, `it_renders_start_camera_button`; 1 `AdminSidebarTest` nav-count from uncommitted working-tree changes). No new failures introduced.
- [ ] 4.2 Execute manual device checklist (record in verify-report.md at sdd-verify): Android Chrome, iOS Safari, desktop — N-item multi-scan without reopening; exactly one add per decode; beep only on success; flash on add; repeat scan increments after cooldown; close fully tears down; form still closes after scan — NOT executable in apply (no physical devices); verify-phase deliverable per design.md/testing notes.
