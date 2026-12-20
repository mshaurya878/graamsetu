/**
 * GraamSetu - Main Application JavaScript
 * Vanilla JS, no frameworks, modular
 *
 * Modules:
 *  - FlashMessages   : auto-dismiss alert banners
 *  - PasswordToggle  : show / hide password input
 *  - PasswordStrength: visual strength meter
 *  - FormLoading     : disable / spinner on submit
 *  - ConfirmDialog   : custom confirm for destructive actions
 *  - BackToTop       : floating scroll-to-top button
 *  - SmoothScroll    : anchor link smooth scrolling
 *  - PrintPage       : print helper for complaint reference pages
 */

'use strict';

/* =========================================================
   Namespace
   ========================================================= */
const GraamSetu = (function () {

    /* ---------------------------------------------------------
       1. Flash Message Auto-Dismiss
       Dismisses .flash-message elements after 5 seconds with
       a CSS fade-out transition.
       --------------------------------------------------------- */
    const FlashMessages = {
        DISPLAY_MS: 5000,   // visible duration before fade
        FADE_MS:    500,    // matches CSS transition duration

        init() {
            const flashes = document.querySelectorAll('.flash-message');
            flashes.forEach(el => this._schedule(el));

            // Manual close buttons (×) inside flash containers
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.flash-close');
                if (btn) {
                    const flash = btn.closest('.flash-message');
                    if (flash) this._dismiss(flash);
                }
            });
        },

        /**
         * Schedule auto-dismiss for a single flash element.
         * @param {HTMLElement} el
         */
        _schedule(el) {
            setTimeout(() => this._dismiss(el), this.DISPLAY_MS);
        },

        /**
         * Fade out then remove the element from the DOM.
         * @param {HTMLElement} el
         */
        _dismiss(el) {
            if (!el || el.classList.contains('flash-hiding')) return;
            el.classList.add('flash-hiding');
            el.style.transition = `opacity ${this.FADE_MS}ms ease, max-height ${this.FADE_MS}ms ease, margin ${this.FADE_MS}ms ease`;
            el.style.opacity    = '0';
            el.style.maxHeight  = '0';
            el.style.marginBottom = '0';
            el.style.overflow   = 'hidden';
            setTimeout(() => el.remove(), this.FADE_MS + 50);
        },
    };


    /* ---------------------------------------------------------
       2. Password Show / Hide Toggle
       Works with any <input type="password"> that has a sibling
       or nearby element carrying [data-toggle-password="<id>"].

       HTML pattern:
         <div class="password-wrapper">
           <input type="password" id="password" name="password">
           <button type="button" class="password-toggle"
                   data-toggle-password="password"
                   aria-label="Show password">
             <span class="toggle-icon">👁</span>
           </button>
         </div>
       --------------------------------------------------------- */
    const PasswordToggle = {
        init() {
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-toggle-password]');
                if (!btn) return;

                const targetId = btn.dataset.togglePassword;
                const input    = document.getElementById(targetId);
                if (!input) return;

                const isHidden = input.type === 'password';
                input.type     = isHidden ? 'text' : 'password';

                // Update button aria-label and icon text
                btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                const icon = btn.querySelector('.toggle-icon');
                if (icon) icon.textContent = isHidden ? '🙈' : '👁';
            });
        },
    };


    /* ---------------------------------------------------------
       3. Password Strength Indicator
       Evaluates live as the user types and fills a meter bar.

       HTML pattern:
         <input type="password" id="password" name="password"
                data-strength-target="strength-meter">
         <div id="strength-meter" class="strength-meter" hidden>
           <div class="strength-bar"></div>
           <span class="strength-label"></span>
         </div>

       Levels: very weak (1) | weak (2) | fair (3) | strong (4)
       --------------------------------------------------------- */
    const PasswordStrength = {
        levels: [
            { label: 'Very Weak', color: '#e53e3e', width: '25%',  cls: 'strength-very-weak' },
            { label: 'Weak',      color: '#dd6b20', width: '50%',  cls: 'strength-weak'      },
            { label: 'Fair',      color: '#d69e2e', width: '75%',  cls: 'strength-fair'      },
            { label: 'Strong',    color: '#38a169', width: '100%', cls: 'strength-strong'    },
        ],

        init() {
            const inputs = document.querySelectorAll('input[type="password"][data-strength-target]');
            inputs.forEach(input => {
                input.addEventListener('input', () => this._evaluate(input));
            });
        },

        /**
         * Score a password and update the associated meter.
         * @param {HTMLInputElement} input
         */
        _evaluate(input) {
            const meterId = input.dataset.strengthTarget;
            const meter   = document.getElementById(meterId);
            if (!meter) return;

            const val = input.value;

            if (val.length === 0) {
                meter.hidden = true;
                return;
            }

            meter.hidden = false;
            const score  = this._score(val);             // 0-3
            const level  = this.levels[score];
            const bar    = meter.querySelector('.strength-bar');
            const label  = meter.querySelector('.strength-label');

            if (bar) {
                bar.style.width            = level.width;
                bar.style.backgroundColor  = level.color;
                // Remove previous level classes then add current
                this.levels.forEach(l => bar.classList.remove(l.cls));
                bar.classList.add(level.cls);
            }
            if (label) label.textContent = level.label;
        },

        /**
         * Return a score 0-3 for a password string.
         * Criteria (each adds 1 point beyond baseline):
         *   - length ≥ 8                  (baseline minimum)
         *   - contains uppercase + lower   (+1)
         *   - contains digit               (+1)
         *   - contains special char        (+1)
         *   - length ≥ 12 bonus            (+1, replaces one)
         * Clamped to [0, 3].
         * @param {string} val
         * @returns {number}
         */
        _score(val) {
            let score = 0;
            if (val.length >= 8)                           score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val))  score++;
            if (/\d/.test(val))                            score++;
            if (/[^A-Za-z0-9]/.test(val))                 score++;
            if (val.length >= 12)                          score++;  // extra point for long
            // Normalise to 0-3 index
            return Math.min(3, Math.max(0, score - 1));
        },
    };


    /* ---------------------------------------------------------
       4. Form Submission Loading States
       On submit: disables the submit button and inserts a small
       CSS spinner so users know the request is in progress.

       HTML pattern — any <form> that should show loading state:
         <form method="post" data-loading>
           ...
           <button type="submit" class="btn-primary">Save</button>
         </form>

       Or target a specific button:
         <button type="submit" data-loading-btn>Save</button>
       --------------------------------------------------------- */
    const FormLoading = {
        SPINNER_HTML: '<span class="btn-spinner" aria-hidden="true"></span>',

        init() {
            // Forms with data-loading attribute
            document.querySelectorAll('form[data-loading]').forEach(form => {
                form.addEventListener('submit', () => this._setLoading(form));
            });

            // Individual submit buttons with data-loading-btn
            document.querySelectorAll('[data-loading-btn]').forEach(btn => {
                const form = btn.closest('form');
                if (form) {
                    form.addEventListener('submit', () => this._lockButton(btn));
                }
            });
        },

        /**
         * Lock every submit button inside the form.
         * @param {HTMLFormElement} form
         */
        _setLoading(form) {
            form.querySelectorAll('[type="submit"]').forEach(btn => this._lockButton(btn));
        },

        /**
         * Disable a single button and inject a spinner.
         * @param {HTMLButtonElement} btn
         */
        _lockButton(btn) {
            if (btn.disabled) return;               // already locked
            btn.disabled = true;
            btn.dataset.originalText = btn.innerHTML;
            btn.insertAdjacentHTML('afterbegin', this.SPINNER_HTML);
            btn.classList.add('btn-loading');
        },

        /**
         * Re-enable all locked buttons (e.g., on validation failure).
         * Call GraamSetu.FormLoading.unlockAll() from other scripts if needed.
         */
        unlockAll() {
            document.querySelectorAll('button.btn-loading').forEach(btn => {
                btn.disabled  = false;
                btn.innerHTML = btn.dataset.originalText || btn.innerHTML;
                btn.classList.remove('btn-loading');
            });
        },
    };


    /* ---------------------------------------------------------
       5. Confirm Dialog for Dangerous Actions
       Intercepts clicks on elements with [data-confirm] and shows
       a lightweight custom modal instead of the browser's native
       confirm(). Returns a Promise that resolves true/false.

       HTML pattern:
         <button data-confirm="Are you sure you want to delete this?">
           Delete
         </button>

         Or as a link wrapping a form submit:
         <a href="/admin/delete?id=5"
            data-confirm="Permanently delete provider #5?">Delete</a>
       --------------------------------------------------------- */
    const ConfirmDialog = {
        _modal: null,

        init() {
            this._buildModal();

            document.addEventListener('click', (e) => {
                const trigger = e.target.closest('[data-confirm]');
                if (!trigger) return;

                e.preventDefault();
                e.stopPropagation();

                const message = trigger.dataset.confirm ||
                                'Are you sure you want to perform this action?';

                this.show(message).then(confirmed => {
                    if (!confirmed) return;

                    // If trigger is a submit button, submit its parent form
                    if (trigger.type === 'submit' || trigger.tagName === 'BUTTON') {
                        trigger.closest('form')?.submit();
                    // If trigger is a link, navigate to its href
                    } else if (trigger.tagName === 'A' && trigger.href) {
                        window.location.href = trigger.href;
                    // If trigger has a form attribute, submit that form
                    } else if (trigger.dataset.confirmForm) {
                        document.getElementById(trigger.dataset.confirmForm)?.submit();
                    }
                });
            });
        },

        /** Build the modal HTML once and append to body. */
        _buildModal() {
            const overlay = document.createElement('div');
            overlay.id        = 'confirm-overlay';
            overlay.className = 'confirm-overlay';
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-labelledby', 'confirm-title');
            overlay.hidden    = true;

            overlay.innerHTML = `
                <div class="confirm-box">
                    <h3 id="confirm-title" class="confirm-title">Please Confirm</h3>
                    <p  id="confirm-message" class="confirm-message"></p>
                    <div class="confirm-actions">
                        <button id="confirm-cancel" class="btn btn-secondary">Cancel</button>
                        <button id="confirm-ok"     class="btn btn-danger">Confirm</button>
                    </div>
                </div>`;

            document.body.appendChild(overlay);
            this._modal = overlay;

            // Cancel button
            overlay.querySelector('#confirm-cancel').addEventListener('click', () => {
                this._resolve(false);
            });

            // OK button
            overlay.querySelector('#confirm-ok').addEventListener('click', () => {
                this._resolve(true);
            });

            // Click outside the box to cancel
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) this._resolve(false);
            });

            // Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !overlay.hidden) this._resolve(false);
            });
        },

        /**
         * Show the dialog with a custom message.
         * @param {string} message
         * @returns {Promise<boolean>}
         */
        show(message) {
            this._modal.querySelector('#confirm-message').textContent = message;
            this._modal.hidden = false;
            this._modal.querySelector('#confirm-ok').focus();

            return new Promise(resolve => {
                this._resolverFn = resolve;
            });
        },

        /**
         * Resolve the open promise and close the modal.
         * @param {boolean} result
         */
        _resolve(result) {
            this._modal.hidden = true;
            if (typeof this._resolverFn === 'function') {
                this._resolverFn(result);
                this._resolverFn = null;
            }
        },
    };


    /* ---------------------------------------------------------
       6. Back-to-Top Button
       Injects a floating button that appears after scrolling
       200 px and smoothly scrolls to the top on click.
       --------------------------------------------------------- */
    const BackToTop = {
        SCROLL_THRESHOLD: 200,
        _btn: null,

        init() {
            this._btn = this._createButton();
            document.body.appendChild(this._btn);

            window.addEventListener('scroll', () => this._onScroll(), { passive: true });
            this._btn.addEventListener('click', () => this._scrollToTop());
        },

        _createButton() {
            const btn = document.createElement('button');
            btn.id            = 'back-to-top';
            btn.className     = 'back-to-top';
            btn.setAttribute('aria-label', 'Back to top');
            btn.innerHTML     = '&#8679;';  // ↑ unicode arrow
            btn.hidden        = true;
            return btn;
        },

        _onScroll() {
            const scrolled = window.scrollY > this.SCROLL_THRESHOLD;
            this._btn.hidden  = !scrolled;
            this._btn.classList.toggle('visible', scrolled);
        },

        _scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    };


    /* ---------------------------------------------------------
       7. Smooth Scroll for Anchor Links
       Intercepts clicks on <a href="#..."> and smoothly scrolls
       to the target element. Respects prefers-reduced-motion.
       --------------------------------------------------------- */
    const SmoothScroll = {
        init() {
            const prefersReduced = window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches;

            if (prefersReduced) return;     // respect accessibility preference

            document.addEventListener('click', (e) => {
                const link = e.target.closest('a[href^="#"]');
                if (!link) return;

                const hash   = link.getAttribute('href');
                if (hash === '#') return;   // bare hash — skip

                const target = document.querySelector(hash);
                if (!target) return;

                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });

                // Update URL hash without jumping
                history.pushState(null, '', hash);

                // Move focus to target for accessibility
                if (!target.hasAttribute('tabindex')) {
                    target.setAttribute('tabindex', '-1');
                }
                target.focus({ preventScroll: true });
            });
        },
    };


    /* ---------------------------------------------------------
       8. Print Functionality
       Provides a print helper for complaint reference pages.
       Buttons with [data-print] trigger window.print().
       Buttons with [data-print-section="<id>"] print only that
       section by temporarily hiding all other content.

       HTML pattern:
         <button data-print>Print this page</button>
         <button data-print-section="complaint-detail">
           Print complaint
         </button>
       --------------------------------------------------------- */
    const PrintPage = {
        init() {
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-print]');
                if (!btn) return;

                const sectionId = btn.dataset.printSection;
                if (sectionId) {
                    this._printSection(sectionId);
                } else {
                    window.print();
                }
            });
        },

        /**
         * Print only a specific DOM section.
         * Hides siblings, prints, restores.
         * @param {string} sectionId
         */
        _printSection(sectionId) {
            const section = document.getElementById(sectionId);
            if (!section) { window.print(); return; }

            // Mark everything else as print-hidden
            const all = document.body.children;
            const hidden = [];
            Array.from(all).forEach(el => {
                if (!el.contains(section) && el !== section) {
                    el.classList.add('print-hidden');
                    hidden.push(el);
                }
            });

            // Add temporary print CSS class to section
            section.classList.add('print-only');

            window.print();

            // Restore
            hidden.forEach(el => el.classList.remove('print-hidden'));
            section.classList.remove('print-only');
        },
    };


    /* ---------------------------------------------------------
       Public API
       --------------------------------------------------------- */
    return {
        FlashMessages,
        PasswordToggle,
        PasswordStrength,
        FormLoading,
        ConfirmDialog,
        BackToTop,
        SmoothScroll,
        PrintPage,

        /**
         * Bootstrap all modules when the DOM is ready.
         */
        init() {
            FlashMessages.init();
            PasswordToggle.init();
            PasswordStrength.init();
            FormLoading.init();
            ConfirmDialog.init();
            BackToTop.init();
            SmoothScroll.init();
            PrintPage.init();

            console.info('[GraamSetu] App modules initialised.');
        },
    };

})(); // end GraamSetu IIFE


/* =========================================================
   Bootstrap on DOM ready
   ========================================================= */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => GraamSetu.init());
} else {
    // DOM already parsed (script loaded with defer/async)
    GraamSetu.init();
}
