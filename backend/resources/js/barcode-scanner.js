// barcode-scanner.js
// Alpine.js component wrapping html5-qrcode for camera-based barcode scanning.
// Uses the low-level Html5Qrcode API for full lifecycle control.
// See: https://www.npmjs.com/package/html5-qrcode

import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

const SCAN_TIMEOUT_MS = 10_000;
const SCANNER_ID = 'barcode-scanner-reader';

export function barcodeScanner(options = {}) {
  let html5QrCode = null;
  let timeoutTimer = null;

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
    cameraAvailable: null, // null=unknown, true=available, false=no camera
    _starting: false,      // guard against duplicate startScanner calls

    // --- Actions ---

    startScanner() {
      if (this._starting) return;
      this._starting = true;
      this.open = true;
      this.scanning = false;
      this.error = null;
      this.timeoutHint = false;

      this.$nextTick(() => this._initCamera());
    },

    stopScanner() {
      this._starting = false;
      this._cleanup();
      this.open = false;
      this.scanning = false;
      this.error = null;
      this.timeoutHint = false;
    },

    handleScan(text) {
      this._starting = false;
      this._stopCamera();
      this.open = false;
      this.scanning = false;
      this.timeoutHint = false;
      if (typeof options.onScan === 'function') {
        options.onScan(text);
      }
    },

    // --- Internal helpers ---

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
