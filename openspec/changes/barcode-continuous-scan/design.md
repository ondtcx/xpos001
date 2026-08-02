# Design: Continuous Barcode Scanning + Scan Sound

## Technical Approach

Extend the existing `barcodeScanner` Alpine component (`barcode-scanner.js`) with two opt-in props — `continuous` (camera stays alive after a successful scan) and `sound` (Web Audio beep) — plus a cooldown lock, value-based dedup, and an in-modal success flash. POS opts into both; the variant form opts into `sound` only, keeping close-after-scan. Views signal success by returning truthy from `onScan`, which drives beep + flash. Covers delta spec: modified Scanner Component, POS/Form integrations, Sound, Flash, Non-Match Keep-Scanning.

## Verified: html5-qrcode 2.3.8 pause/resume

Installed version exposes the full API (evidence):

- `backend/node_modules/html5-qrcode/esm/html5-qrcode.d.ts` L41-43: `pause(shouldPauseVideo?: boolean)`, `resume()`, `getState(): Html5QrcodeScannerState`; impl `esm/html5-qrcode.js` L189-224.
- **`scanContext()` L536-540**: when `isPaused()` → skips decode and does NOT fire the success callback. `pause()` reliably suppresses decodes.
- `showPausedState()` L822-826 renders a dark English "Scanner paused" overlay (strings.js L26) — must be neutralized during cooldown.
- `stop()` is legal from PAUSED (state-manager `isScanning()` = state ≠ NOT_STARTED) — teardown mid-cooldown is safe.

**Cooldown uses pause/resume AND a callback-level dedup lock**: after `resume()`, a still-held barcode re-decodes within ~100ms; only the JS-side lock swallows that duplicate.

## Architecture Decisions

### D1: Success signaling — `onScan` return value (no new prop)

| Option | Tradeoff | Decision |
|---|---|---|
| `onScan` returns truthy | Implicit contract; views add `return true` | **chosen** — no new prop, view owns success semantics |
| Separate `onSuccess` prop | Explicit, but two callbacks to wire | rejected — more surface, one feedback path |
| Component assumes success | Beeps on non-match | rejected — violates spec scenario |

### D2: Cooldown = `pause(true)` 1s + value dedup 1.5s

| Option | Tradeoff | Decision |
|---|---|---|
| `pause(true)` 1s + dedup lock (`DEDUP_MS`=1500) | Two mechanisms; kills decode churn AND post-resume re-fire | **chosen** |
| `pause(true)` only | Still-held barcode re-adds after resume | rejected — duplicates |
| Timestamp lock only, no pause | Decode churn continues; battery/CPU | rejected — proposal mandates pause/resume |

Dedup guard runs BEFORE `onScan` on every decode (also suppresses repeated non-match re-filters). `COOLDOWN_MS`=1000 < `DEDUP_MS`=1500, satisfying "repeat scan increments after cooldown".

### D3: "Scanner paused" overlay neutralized

| Option | Tradeoff | Decision |
|---|---|---|
| Hide `scannerPausedUiElement` after `pause()` | Couples to instance field; try/catch-guarded, cosmetic-only failure | **chosen** |
| Accept English overlay | 1s dark English blink conflicts with ES UI | rejected |

### D4: Beep — Web Audio, context created in user gesture

`AudioContext` created + resumed in `startScanner()` (button-click gesture, iOS unlock); defensive `ctx.resume()` before each beep. 1000 Hz square, ~120 ms, exponential gain envelope. Silent-fail try/catch — scanning never breaks on audio errors.

### D5: Flash — reactive boolean + 300 ms timer

Green tint + check badge inside viewfinder (`x-show="flash"`, z-20 above the paused overlay). Timers cleared in `_cleanup()` (race guard).

## State Machine

```
CLOSED ──startScanner()──▶ SCANNING ──decode──▶ handleScan
  ▲                          ▲   │                   │
  │      resume() after 1s   │   │ ok truthy          │ ok falsy
  │                          │   ▼                   ▼
  └─── stopScanner() ◀─ COOLDOWN (pause, beep, flash)   SCANNING (keep scanning)
```

Form mode (`continuous=false`): SCANNING → success → CLOSED (unchanged).

## Data Flow

```
decode → handleScan(text) → _isDuplicate() guard →
  onScan(text) [view: set busqueda; agregar() on exact match; return ok] →
    ok ? _beginCooldown() pause(1s)→resume ∥ _playBeep() ∥ _showFlash()
         ∥ restart timeout timer
    : (nothing — camera live, busqueda filtered)
```

## Interfaces / Contracts

Component props (Blade → x-data payload booleans): `continuous: bool = false`, `sound: bool = false`.

**Contract: `onScan` MUST return truthy on successful add/fill.** POS returns `true` in the exact-match branch; form returns `true` after fill; non-match returns falsy.

JS internals: `COOLDOWN_MS=1000`, `DEDUP_MS=1500`, `_lastDecoded`, `_beginCooldown()`, `_playBeep()`, `_showFlash()`, `_clearCooldownTimer()`.

Beep (non-obvious — iOS handling):

```js
_playBeep() {
  if (!sound) return;
  try {
    if (this._audioCtx?.state === 'suspended') this._audioCtx.resume();
    const t0 = this._audioCtx.currentTime;
    const osc = this._audioCtx.createOscillator();          // square, 1000 Hz
    const g = this._audioCtx.createGain();
    g.gain.setValueAtTime(0.0001, t0);
    g.gain.exponentialRampToValueAtTime(0.3, t0 + 0.01);    // fast attack
    g.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.12); // ~120 ms decay
    osc.connect(g).connect(this._audioCtx.destination);
    osc.start(t0); osc.stop(t0 + 0.13);
  } catch (_) { /* audio must never break scanning */ }
}
```

## File Changes & Test Strategy

| File | Action | Change | PHPUnit mapping (RED first, `cd backend && composer test`) |
|---|---|---|---|
| `backend/resources/views/components/barcode-scanner.blade.php` | Modify | `continuous`/`sound` props → x-data payload; flash element | `BarcodeScannerTest`: defaults render `continuous: false, sound: false`; with props render `true`; `x-show="flash"` present |
| `backend/resources/js/barcode-scanner.js` | Modify | Keep-alive state machine, dedup lock, cooldown, beep, flash | `BarcodeScannerTest`: symbols `COOLDOWN_MS`, `DEDUP_MS`, `pause(true)`, `resume()`, `createOscillator`, `_beginCooldown` |
| `backend/resources/views/pos/index.blade.php` | Modify | `:continuous="true" :sound="true"`; onScan returns `true` on exact match | `PosV2ScannerTest`: output has `continuous: true`, `sound: true`, `agregar(m[0]); return true` |
| `backend/resources/views/catalog/variants/form.blade.php` | Modify | `:sound="true"`; onScan returns `true` | `VariantFormScannerTest`: output has `sound: true`; NOT `continuous: true` (regression guard); `return true` |

~14 new tests; all 31 existing tests stay green. JS camera/audio behavior covered by the manual device checklist (verify-phase deliverable, as before).

## Migration / Rollout

None — pure frontend; form behavior unchanged by defaults. Rollback: revert 4 files, drop added tests.

## Risks

| Risk | Mitigation |
|---|---|
| Post-resume duplicate add | `DEDUP_MS` callback lock (mandatory) |
| Variant form regression | default `continuous=false` + negative test |
| iOS Safari silent beep | ctx created/resumed in gesture; defensive `resume()`; try/catch |
| Race: close during cooldown | teardown clears cooldown/flash timers; `stop()` legal from PAUSED; `pause()`/`resume()` try/catch |
| `onScan` return contract forgotten | tests assert `return true` in both views |

## Open Questions

None.
