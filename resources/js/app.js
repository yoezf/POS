import './bootstrap';

import Alpine from 'alpinejs';
import pos from './pos';
import kitchen from './kitchen';
import lines from './lines';

window.Alpine = Alpine;
Alpine.data('pos', pos);
Alpine.data('kitchen', kitchen);
Alpine.data('lines', lines);

Alpine.start();
