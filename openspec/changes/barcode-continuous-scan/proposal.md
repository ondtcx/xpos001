# Proposal: Continuous Barcode Scanning + Scan Sound

## Intent

POS cashiers scan multiple items per sale, but the scanner hard-closes after every decode — `handleScan()` (`barcode-scanner.js:61-70`) calls `_stopCamera()` + `open = false` BEFORE `onScan` runs, forcing a reopen per item. Goal: continuous multi-scan flow in POS with audio + visual confirmation, without regressing the variant form (close-after-scan must stay its default).

## Scope

### In Scope
- `continuous` and `sound` props on the Blade component (both default `false` → form behavior unchanged)
- Keep-alive camera strategy: `pause(true)` cooldown (~1s) → `resume()`; `stopScanner()` still fully tears down
- Web Audio beep on successful add only; modal flash on POS add
- Static PHPUnit plumbing tests + manual device test checklist

### Out of Scope
- JS unit tests for camera/audio behavior (no JS test runner installed)
- Mute toggle UI, scan-from-image, batch scanning, keyboard-wedge changes

## Capabilities

### New Capabilities
None — no new spec domains.

### Modified Capabilities
- `barcode-scanner`: MUST support continuous mode (keep-alive, no auto-close) when opted in via `continuous`; MUST play a success beep via `sound`; the "modal closes after scan" scenario becomes opt-in behavior.

## Approach

- **continuous** (POS only, decision 1): POS passes `continuous: true`; component skips the auto-close block. Form keeps default close-after-scan.
- **sound** (both, decision 2): beep ONLY on success — POS exact-match `agregar()`; form input fill. No beep on non-match.
- **Non-match in POS** (decision 3): camera stays alive, keeps scanning; `busqueda` filters, no pause.
- **Flash** (decision 4): brief confirmation overlay inside the modal on POS add.
- **Camera** (decision 5): keep-alive — `pause(true)` (freeze + stop decode) for ~1s cooldown then `resume()`. Mandatory suppression of duplicate `agregar()` fires from the live camera. Close (X/backdrop) → `stopScanner()` full teardown.
- **Beep** (decision 6): Web Audio — `AudioContext` + `OscillatorNode` (~1000 Hz square, ~120 ms, fast gain envelope). Create/resume the context inside `startScanner()` (the open-button click gesture); defensive `ctx.resume()` before beep (iOS Safari silent-failure guard).
- **TDD scope** (decision 7): PHPUnit covers static plumbing only; JS camera/audio NOT unit-testable.

## Testing Scope

PHPUnit covers: props render in x-data payload; POS output contains `continuous: true`; form output does NOT (regression guard); JS source contains cooldown/pause symbols. Manual device checklist (Android + iOS Safari + desktop) is a mandated verify-phase deliverable.

## Affected Areas

| Area | Impact | Description |
|------|--------|-------------|
| `backend/resources/views/components/barcode-scanner.blade.php` | Modified | `continuous`/`sound` props → x-data payload; flash element |
| `backend/resources/js/barcode-scanner.js` | Modified | keep-alive state machine, cooldown timer, beep util, flash |
| `backend/resources/views/pos/index.blade.php` | Modified | `continuous: true`, `sound: true` |
| `backend/resources/views/catalog/variants/form.blade.php` | Modified | `sound: true` only |
| `backend/tests/Feature/{BarcodeScannerTest,PosV2ScannerTest,VariantFormScannerTest}.php` | Modified | plumbing + regression assertions |

## Risks

| Risk | Likelihood | Mitigation |
|------|------------|------------|
| Duplicate adds from live camera | Med | pause/resume cooldown mandatory on every scan |
| Variant form regression | Med | default `continuous=false` + negative regression test |
| iOS Safari silent beep | Med | AudioContext created in user gesture; `resume()` before beep |
| State-machine races (pause/resume/timeout) | Med | single cooldown timer; teardown clears all timers |
| Camera/memory leak on stop | Low | `stopScanner()` reuses `_stopCamera()`; null out instance |

## Rollback Plan

Revert `barcode-scanner.blade.php`, `barcode-scanner.js`, and both consumer views; drop added tests. Pure frontend — no DB/migration impact.

## Dependencies

- `html5-qrcode` ^2.3.8 `pause()`/`resume()`/`getState()` — confirm API availability in v2.3.8 during design
- No new npm packages

## Success Criteria

- [ ] POS: scan N items without reopening modal; each exact match auto-adds once, beeps, flashes
- [ ] POS non-match: camera keeps scanning, no beep
- [ ] Form: closes after scan, beep plays, barcode input filled
- [ ] Manual device checklist passes (Android, iOS Safari, desktop)
- [ ] `cd backend && composer test` green incl. regression guards

## Proposal question round

Decisions fixed per brief; parameters assumed and needing user review:
1. Cooldown: 1s (brief allows 1–1.5s).
2. Beep: 1000 Hz square, ~120 ms, fast gain envelope.
3. Flash: green overlay pulse ~300 ms inside modal.
4. No mute toggle in this change.
