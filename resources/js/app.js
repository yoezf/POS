import './bootstrap';

import Alpine from 'alpinejs';
import pos from './pos';
import kitchen from './kitchen';
import lines from './lines';
import photoPicker from './photo';
import sendIntent, { choosePrinter, nativeApp } from './btprint';

window.Alpine = Alpine;
window.hgPrint = sendIntent;
window.hgChoosePrinter = choosePrinter;
window.hgNativeApp = nativeApp;
Alpine.data('pos', pos);
Alpine.data('kitchen', kitchen);
Alpine.data('lines', lines);
Alpine.data('photoPicker', photoPicker);

Alpine.start();
