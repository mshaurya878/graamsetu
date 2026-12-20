/**
 * GraamSetu - Navigation JavaScript
 *
 * Handles:
 *  1. Mobile hamburger menu toggle (open/close)
 *  2. Close menu when clicking outside
 *  3. Active nav link detection based on current URL
 *  4. Keyboard navigation (Escape closes, focus trap inside mobile menu)
 *  5. Sticky header shadow on scroll
 *  6. Admin sidebar: collapsible sections + active state via sessionStorage
 */

'use strict';

/* =========================================================
   Namespace
   ========================================================= */
const GraamSetuNav = (function () {

    /* ---------------------------------------------------------
       1 & 2 & 4. Mobile Hamburger Menu
       Expected HTML structure:

         <header class="site-header" id="site-header">
           <nav class="main-nav" id="main-nav" aria-label="Main navigation">
             <button class="hamburger" id="hamburger-btn"
                     aria-controls="nav-menu"
                     aria-expanded="false"
                     aria-label="Open navigation menu">
               <span class="hamburger-bar"></span>
               <span class="hamburger-bar"></span>
               <span class="hamburger-bar"></span>
             </button>

             <ul class="nav-menu" id="nav-menu" role="menubar">
               <li role="none"><a href="/" role="menuitem">Home</a></li>
               ...
             </ul>
           </nav>
         </header>
       --------------------------------------------------------- */
    const MobileMenu = {
        _hamburger: null,
        _menu:      null,
        _isOpen:    false,

        init() {
            this._hamburger = document.getElementById('hamburger-btn');
            this._menu      = document.getElementById('nav-menu');

            if (!this._hamburger || !this._menu) return;

            // Toggle on hamburger click
            this._hamburger.addEventListener('click', () => this._toggle());

            // Close when clicking outside the nav
            document.addEventListener('click', (e) => {
                if (this._isOpen &&
                    !this._hamburger.contains(e.target) &&
                    !this._menu.contains(e.target)) {
                    this._close();
                }
            });

            // Keyboard handling
            document.addEventListener('keydown', (e) => {
                if (!this._isOpen) return;

                if (e.key === 'Escape') {
                    this._close();
                    this._hamburger.focus();
                    return;
                }

                // Trap focus inside menu when open
                if (e.key === 'Tab') {
                    this._trapFocus(e);
                }
            });

            // Close menu when a menu item is clicked (single-page behaviour)
            this._menu.addEventListener('click', (e) => {
                if (e.target.closest('a')) this._close();
            });
        },

        _toggle() {
            this._isOpen ? this._close() : this._open();
        },

        _open() {
            this._isOpen = true;
            this._menu.classList.add('nav-menu--open');
            this._hamburger.classList.add('hamburger--active');
            this._hamburger.setAttribute('aria-expanded', 'true');
            this._hamburger.setAttribute('aria-label', 'Close navigation menu');

            // Focus first focusable item in menu
            const first = this._getFocusableItems()[0];
            if (first) first.focus();
        },

        _close() {
            this._isOpen = false;
            this._menu.classList.remove('nav-menu--open');
            this._hamburger.classList.remove('hamburger--active');
            this._hamburger.setAttribute('aria-expanded', 'false');
            this._hamburger.setAttribute('aria-label', 'Open navigation menu');
        },

        /**
         * Trap Tab / Shift+Tab focus inside the open mobile menu.
         * @param {KeyboardEvent} e
         */
        _trapFocus(e) {
            const items  = this._getFocusableItems();
            if (items.length === 0) return;

            const first = items[0];
            const last  = items[items.length - 1];

            if (e.shiftKey) {
                // Shift+Tab: if focus is on first item, wrap to last
                if (document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                }
            } else {
                // Tab: if focus is on last item, wrap to first
                if (document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        },

        /**
         * Return all keyboard-focusable elements inside the nav menu.
         * @returns {HTMLElement[]}
         */
        _getFocusableItems() {
            return Array.from(
                this._menu.querySelectorAll(
                    'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'
                )
            );
        },
    };


    /* ---------------------------------------------------------
       3. Active Nav Link Detection
       Compares each <a> href against window.location.pathname.
       Adds class "nav-active" to the matching link (and its
       parent <li> if present). Handles both exact and prefix
       matches (e.g., /admin/* marks the /admin link active).
       --------------------------------------------------------- */
    const ActiveLink = {
        ACTIVE_CLASS: 'nav-active',

        init() {
            const currentPath = window.location.pathname.replace(/\/$/, '') || '/';

            document.querySelectorAll('.main-nav a, .admin-sidebar a').forEach(link => {
                const href = (link.getAttribute('href') || '').replace(/\/$/, '') || '/';

                // Exact match or prefix match (for nested sections)
                const isActive = href === currentPath ||
                                 (href !== '/' && currentPath.startsWith(href));

                if (isActive) {
                    link.classList.add(this.ACTIVE_CLASS);
                    link.setAttribute('aria-current', 'page');
                    // Also mark parent list item
                    const li = link.closest('li');
                    if (li) li.classList.add(this.ACTIVE_CLASS);
                }
            });
        },
    };


    /* ---------------------------------------------------------
       5. Sticky Header Shadow
       Adds .header--scrolled (with box-shadow) when the user
       scrolls down more than 4 px.
       --------------------------------------------------------- */
    const StickyHeader = {
        _header:    null,
        _threshold: 4,

        init() {
            this._header = document.getElementById('site-header');
            if (!this._header) return;

            window.addEventListener('scroll', () => this._onScroll(), { passive: true });
            this._onScroll();   // set initial state
        },

        _onScroll() {
            const scrolled = window.scrollY > this._threshold;
            this._header.classList.toggle('header--scrolled', scrolled);
        },
    };


    /* ---------------------------------------------------------
       6. Admin Sidebar: Collapsible Sections + Active State
       Expected HTML structure for the admin sidebar:

         <aside class="admin-sidebar" id="admin-sidebar">
           <nav aria-label="Admin navigation">
             <div class="sidebar-section">
               <button class="sidebar-toggle"
                       aria-expanded="true"
                       aria-controls="section-complaints"
                       data-section="complaints">
                 Complaints ▾
               </button>
               <ul id="section-complaints" class="sidebar-links">
                 <li><a href="/admin/complaints">All Complaints</a></li>
                 <li><a href="/admin/complaints/pending">Pending</a></li>
               </ul>
             </div>
             <!-- more sections… -->
           </nav>
         </aside>

       Open/closed state is persisted in sessionStorage so it
       survives page navigations within the same session.
       --------------------------------------------------------- */
    const AdminSidebar = {
        STORAGE_KEY: 'gs_sidebar_state',   // JSON object: { sectionKey: boolean }

        init() {
            const sidebar = document.getElementById('admin-sidebar');
            if (!sidebar) return;

            const toggles = sidebar.querySelectorAll('.sidebar-toggle');
            if (toggles.length === 0) return;

            const state = this._loadState();

            toggles.forEach(btn => {
                const key      = btn.dataset.section;
                const targetId = btn.getAttribute('aria-controls');
                const panel    = targetId ? document.getElementById(targetId) : null;

                if (!panel) return;

                // Restore persisted state; default open if no state saved
                const isOpen = state[key] !== undefined ? state[key] : true;
                this._applyState(btn, panel, isOpen);

                btn.addEventListener('click', () => {
                    const nowOpen = btn.getAttribute('aria-expanded') === 'true';
                    this._applyState(btn, panel, !nowOpen);
                    this._saveState(key, !nowOpen);
                });
            });

            // Highlight active link inside the sidebar (delegated to ActiveLink,
            // but also expand the section containing the active link)
            const activeLink = sidebar.querySelector('.' + ActiveLink.ACTIVE_CLASS);
            if (activeLink) {
                const section = activeLink.closest('.sidebar-section');
                if (section) {
                    const btn   = section.querySelector('.sidebar-toggle');
                    const panel = section.querySelector('.sidebar-links');
                    if (btn && panel) {
                        this._applyState(btn, panel, true);
                        const key = btn.dataset.section;
                        if (key) this._saveState(key, true);
                    }
                }
            }
        },

        /**
         * Expand or collapse a sidebar section.
         * @param {HTMLButtonElement} btn   toggle button
         * @param {HTMLElement}       panel collapsible panel
         * @param {boolean}           open  desired state
         */
        _applyState(btn, panel, open) {
            btn.setAttribute('aria-expanded', String(open));
            panel.classList.toggle('sidebar-links--open',   open);
            panel.classList.toggle('sidebar-links--closed', !open);
            // Animate max-height for smooth collapse
            panel.style.maxHeight = open ? panel.scrollHeight + 'px' : '0';
        },

        /**
         * Load the sidebar open/closed state from sessionStorage.
         * @returns {Object}
         */
        _loadState() {
            try {
                return JSON.parse(sessionStorage.getItem(this.STORAGE_KEY) || '{}');
            } catch {
                return {};
            }
        },

        /**
         * Persist one section's open/closed state to sessionStorage.
         * @param {string}  key    section identifier
         * @param {boolean} isOpen
         */
        _saveState(key, isOpen) {
            const state = this._loadState();
            state[key]  = isOpen;
            try {
                sessionStorage.setItem(this.STORAGE_KEY, JSON.stringify(state));
            } catch {
                // sessionStorage not available — silently ignore
            }
        },
    };


    /* ---------------------------------------------------------
       Public API
       --------------------------------------------------------- */
    return {
        MobileMenu,
        ActiveLink,
        StickyHeader,
        AdminSidebar,

        init() {
            MobileMenu.init();
            ActiveLink.init();
            StickyHeader.init();
            AdminSidebar.init();

            console.info('[GraamSetu] Navigation modules initialised.');
        },
    };

})(); // end GraamSetuNav IIFE


/* =========================================================
   Bootstrap on DOM ready
   ========================================================= */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => GraamSetuNav.init());
} else {
    GraamSetuNav.init();
}
