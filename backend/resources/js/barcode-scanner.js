// barcode-scanner.js
// Alpine.js component wrapping html5-qrcode for camera-based barcode scanning.
// Uses the low-level Html5Qrcode API for full lifecycle control.
// See: https://www.npmjs.com/package/html5-qrcode

import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

const SCAN_TIMEOUT_MS = 10_000;
const SCANNER_ID = 'barcode-scanner-reader';
const COOLDOWN_MS = 1_000; // freeze camera after a successful add (design D2)
const DEDUP_MS = 1_500;    // swallow duplicate decodes of the same value (design D2)
const FLASH_MS = 300;      // success flash duration in continuous mode (design D5)

export function barcodeScanner(options = {}) {
  const continuous = options.continuous === true;
  const sound = options.sound === true;

  let html5QrCode = null;
  let timeoutTimer = null;
  let cooldownTimer = null;
  let flashTimer = null;

  return {
    // --- Lifecycle ---

    init() {
      // Probe camera availability without prompting for permission.
      // enumerateDevices() lists all media devices without triggering a permission dialog
      // on most browsers — it returns device types but not labels until granted.
      if (navigator.mediaDevices?.enumerateDevices) {
        navigator.mediaDevices.enumerateDevices().then((devices) => {
          this.cameraAvailable = devices.some((d) => d.kind === 'videoinput');
        }).catch(() => {
          // Can't probe — leave as null (unknown)
        });
      }
    },

    // --- Reactive state ---
    open: false,
    scanning: false,
    error: null,
    timeoutHint: false,
    flash: false,          // success flash overlay (design D5)
    cameraAvailable: null, // null=unknown, true=available, false=no camera
    _starting: false,      // guard against duplicate startScanner calls
    _lastDecoded: null,    // { value, at } — dedup lock state (design D2)

    // --- Actions ---

    startScanner() {
      if (this._starting) return;
      this._starting = true;
      this._lastDecoded = null;
      this.open = true;
      this.scanning = false;
      this.error = null;
      this.timeoutHint = false;
      this.flash = false;

      // Create/resume the AudioContext inside the user gesture (button click)
      // so iOS Safari allows the beep later; resume() is repeated defensively
      // before each beep (design D4).
      if (sound && !this._audioCtx) {
        try {
          const AudioCtx = window.AudioContext || window.webkitAudioContext;
          if (AudioCtx) this._audioCtx = new AudioCtx();
        } catch (_) {
          // Audio must never break scanning
        }
      }
      if (this._audioCtx?.state === 'suspended') {
        try {
          this._audioCtx.resume();
        } catch (_) {
          // Audio must never break scanning
        }
      }

      this.$nextTick(() => this._initCamera());
    },

    stopScanner() {
      this._starting = false;
      this._cleanup();
      this._lastDecoded = null;
      this.open = false;
      this.scanning = false;
      this.error = null;
      this.timeoutHint = false;
      this.flash = false;
    },

    handleScan(text) {
      this._starting = false;
      this.timeoutHint = false;

      // Dedup lock runs BEFORE onScan on every decode — it also swallows the
      // re-fire that happens ~100ms after resume() with a still-held barcode.
      if (this._isDuplicate(text)) return;

      this._lastDecoded = { value: text, at: Date.now() };

      const ok = typeof options.onScan === 'function'
        ? options.onScan(text) === true
        : false;

      // Beep only on successful add/fill (design D1/D4)
      if (ok && sound) this._playBeep();

      // Form mode (continuous=false): close after decode (unchanged behavior).
      if (!continuous) {
        this._stopCamera();
        this.open = false;
        this.scanning = false;
        return;
      }

      // Continuous mode: success → flash + pause/resume cooldown keeping the
      // camera alive; non-match → keep scanning, no beep, no flash.
      if (ok) {
        this._showFlash();
        this._beginCooldown();
        this._startTimeoutTimer();
      }
    },

    // --- Internal helpers ---

    _isDuplicate(text) {
      if (!this._lastDecoded || this._lastDecoded.value !== text) return false;
      return Date.now() - this._lastDecoded.at < DEDUP_MS;
    },

    _beginCooldown() {
      this._clearCooldownTimer();
      if (html5QrCode) {
        try {
          html5QrCode.pause(true);
        } catch (_) {
          // pause() throws when not strictly scanning — safe to ignore
        }
        try {
          // Neutralize the library's dark English "Scanner paused" overlay
          // (showPausedState() reveals it on pause()).
          if (html5QrCode.scannerPausedUiElement) {
            html5QrCode.scannerPausedUiElement.style.display = 'none';
          }
        } catch (_) {
          // Cosmetic only — scanning must never break here
        }
      }
      cooldownTimer = setTimeout(() => {
        cooldownTimer = null;
        if (html5QrCode) {
          try {
            html5QrCode.resume();
          } catch (_) {
            // resume() throws when not paused (e.g. teardown) — safe to ignore
          }
        }
      }, COOLDOWN_MS);
    },

    _clearCooldownTimer() {
      if (cooldownTimer) {
        clearTimeout(cooldownTimer);
        cooldownTimer = null;
      }
    },

    _playBeep() {
      if (!this._audioCtx) return;
      try {
        // iOS Safari may suspend the context after creation — resume first
        if (this._audioCtx.state === 'suspended') this._audioCtx.resume();
        const t0 = this._audioCtx.currentTime;
        const osc = this._audioCtx.createOscillator();          // square, 1000 Hz
        const gain = this._audioCtx.createGain();
        gain.gain.setValueAtTime(0.0001, t0);
        gain.gain.exponentialRampToValueAtTime(0.3, t0 + 0.01); // fast attack
        gain.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.12); // ~120 ms decay
        osc.connect(gain).connect(this._audioCtx.destination);
        osc.start(t0);
        osc.stop(t0 + 0.13);
      } catch (_) {
        // Audio must never break scanning
      }
    },

    _showFlash() {
      this.flash = true;
      this._clearFlashTimer();
      flashTimer = setTimeout(() => {
        flashTimer = null;
        this.flash = false;
      }, FLASH_MS);
    },

    _clearFlashTimer() {
      if (flashTimer) {
        clearTimeout(flashTimer);
        flashTimer = null;
      }
    },

    async _initCamera() {
      try {
        // formatsToSupport goes in the constructor config in v2 API
        html5QrCode = new Html5Qrcode(SCANNER_ID, {
          formatsToSupport: [
            Html5QrcodeSupportedFormats.EAN_13,
            Html5QrcodeSupportedFormats.UPC_A,
            Html5QrcodeSupportedFormats.CODE_128,
            Html5QrcodeSupportedFormats.CODE_39,
          ],
        });

        // Check if the scannerView ref exists before starting
        if (!this.$refs.scannerView) {
          this._starting = false;
          this.error = 'No se pudo iniciar la cámara: no se encontró el visor.';
          return;
        }

        // videoConstraints bypasses the library's restrictive
        // createVideoConstraints() which rejects { ideal: ... }.
        // Using ideal facingMode so desktops with only front camera
        // fall back instead of throwing OverconstrainedError.
        await html5QrCode.start(
          { facingMode: 'environment' },
          {
            fps: 10,
            videoConstraints: {
              facingMode: { ideal: 'environment' },
            },
          },
          (decodedText) => {
            // On successful decode
            this.handleScan(decodedText);
          },
          () => {
            // On decode failure (noop — we scan continuously)
          }
        );

        this.scanning = true;
        this._startTimeoutTimer();
        this._starting = false;
      } catch (err) {
        this._starting = false;
        this.scanning = false;

        // html5-qrcode v2 converts errors to strings:
        // "Error getting userMedia, error = OverconstrainedError: ..."
        const raw = (typeof err === 'string') ? err : '';
        const errName = err?.name || '';
        const errMsg = err?.message || raw;

        if (errName === 'NotAllowedError' || raw.includes('NotAllowedError')) {
          this.error = 'Permiso de cámara denegado. Habilita el acceso a la cámara en la configuración de tu navegador e intenta de nuevo.';
        } else if (errName === 'NotFoundError' || raw.includes('NotFoundError')) {
          this.error = 'No se encontró ninguna cámara en este dispositivo.';
        } else if (errName === 'NotReadableError' || raw.includes('NotReadableError')) {
          this.error = 'La cámara está siendo usada por otra aplicación (videollamada, cámara web, etc.). Cerrá esa aplicación e intentá de nuevo.';
        } else if (errName === 'OverconstrainedError' || raw.includes('OverconstrainedError')) {
          this.error = 'No se pudo acceder a la cámara con la configuración solicitada. Probá de nuevo o ingresá el código manualmente.';
        } else if (errName === 'AbortError' || raw.includes('AbortError')) {
          this.error = 'No se pudo acceder a la cámara por un error inesperado.';
        } else if (errName === 'SecurityError' || raw.includes('SecurityError')) {
          this.error = 'El acceso a la cámara fue bloqueado por políticas de seguridad. Probá usando HTTPS.';
        } else if (errName === 'TypeError' || !errName) {
          this.error = 'No se pudo acceder a la cámara. Verificá que haya una cámara conectada y que el navegador tenga permisos.';
        } else {
          this.error = 'Error al acceder a la cámara (' + errName + ')' + (errMsg ? ': ' + errMsg : '');
        }
      }
    },

    _stopCamera() {
      this._clearTimeoutTimer();
      if (html5QrCode) {
        try {
          html5QrCode.stop();
        } catch (_) {
          // Already stopped — ignore
        }
        html5QrCode = null;
      }
    },

    _cleanup() {
      this._stopCamera();
      this._clearTimeoutTimer();
      this._clearCooldownTimer();
      this._clearFlashTimer();
    },

    _startTimeoutTimer() {
      this._clearTimeoutTimer();
      timeoutTimer = setTimeout(() => {
        this.timeoutHint = true;
      }, SCAN_TIMEOUT_MS);
    },

    _clearTimeoutTimer() {
      if (timeoutTimer) {
        clearTimeout(timeoutTimer);
        timeoutTimer = null;
      }
    },
  };
}
