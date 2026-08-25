import 'bootstrap/dist/js/bootstrap.bundle.min.js';

/**
 * Desktop sidebar collapse (full <-> icon-only), persisted per-browser via
 * localStorage so the choice survives navigation and reloads. Mobile uses
 * the separate Bootstrap Offcanvas drawer instead (layouts/sidebar.blade.php)
 * and is unaffected by this state.
 */
const CC_SIDEBAR_STORAGE_KEY = 'cascred.sidebar.collapsed';

document.addEventListener('DOMContentLoaded', () => {
    const shell = document.querySelector('.cc-shell');
    const toggle = document.getElementById('ccSidebarCollapseToggle');

    if (!shell || !toggle) {
        return;
    }

    if (window.localStorage.getItem(CC_SIDEBAR_STORAGE_KEY) === '1') {
        shell.classList.add('cc-sidebar-collapsed');
    }

    toggle.addEventListener('click', () => {
        const collapsed = shell.classList.toggle('cc-sidebar-collapsed');
        window.localStorage.setItem(CC_SIDEBAR_STORAGE_KEY, collapsed ? '1' : '0');
    });
});
