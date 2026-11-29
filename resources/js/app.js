import './bootstrap';
import '../bootstrap/js/bootstrap.bundle.min.js';
import './succession.js';
import './live_search.js';
import './gallery_select.js';

// Isama ang mga larawan sa resources/images sa Vite manifest (para gumana ang Vite::asset() sa build).
import.meta.glob(['../images/**']);