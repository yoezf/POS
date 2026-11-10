import './bootstrap';

import Alpine from 'alpinejs';
import pos from './pos';
import kitchen from './kitchen';

window.Alpine = Alpine;
Alpine.data('pos', pos);
Alpine.data('kitchen', kitchen);

Alpine.start();
