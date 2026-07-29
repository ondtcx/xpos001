import './bootstrap';

import Alpine from 'alpinejs';
import { registerPosStore } from './pos-store';
import { barcodeScanner } from './barcode-scanner';

window.Alpine = Alpine;

registerPosStore(Alpine, window.__POS_INITIAL_V2__);
Alpine.data('barcodeScanner', barcodeScanner);

Alpine.start();
