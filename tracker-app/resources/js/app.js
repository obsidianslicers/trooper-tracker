import '../svelte/lib/polyfills';

import './bootstrap';

// Bootstrap (bundle includes Popper)
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

//  custom 
import './custom/bootstrap-events.js';
import './custom/forms.js';
import './custom/hash-link-collapse.js';
import './custom/toasts.js';
import './custom/tooltips.js';
