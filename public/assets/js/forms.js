/**
 * GraamSetu - Form Enhancement JavaScript
 *
 * Features:
 *  1. Client-side validation (username, email, password, required)
 *  2. Real-time inline error feedback on blur
 *  3. Character counter for <textarea> fields
 *  4. CSRF token refresh for long-form sessions
 *  5. File upload preview (image inputs)
 *  6. Dirty-state detection (warn before navigating away)
 *  7. Dynamic form sections (show/hide based on <select>/<radio>)
 *  8. Auto-slug generation from title fields (admin forms)
 *
 * All validation is supplementary to server-side validation.
 * Never trust client-side validation alone.
 */

'use strict';

/* =========================================================
   Namespace
   ========================================================= */
const GraamSetuForms = (function () {

    /* ---------------------------------------------------------
       Shared escape helper (prevent XSS in injected messages)
       --------------------------------------------------------- */
    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }


    /* ==========================================================
       1 & 2. Client-side Validation + Real-time Inline Errors
       ==========================================================
       Attach data-validate="<rules>" to any input/select/textarea.
       Rules are comma-separated tokens, e.g.:
         data-validate="required,email"
         data-validate="required,minlength:6,maxlength:100"
         data-validate="required,username"
         data-validate="required,password"
         data-validate="required,match:#password"

       An error container <span class="field-error" data-for="<inputId>">
       is looked up or created automatically.
    ========================================================== */
    const Validator = {

        /* Regex patterns */
        PATTERNS: {
            // Alphanumeric + underscores/hyphens, 3-30 chars
            username: /^[a-zA-Z0-9_-]{3,30}$/,
            // Standard email pattern
            email:    /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/,
            // Phone: optional +, digits, spaces, hyphens, parens
            phone:    /^[+\d][\d\s\-().]{6,19}$/,
        },

        init() {
            // Validate on blur for every input with data-validate
            document.addEventListener('focusout', (e) => {
                const field = e.target;
                if (!field.dataset.validate) return;
                this._validateField(field);
            });

            // Clear error on focus (so the user isn't greeted by red on re-entry)
            document.addEventListener('focusin', (e) => {
                const field = e.target;
                if (!field.dataset.validate) return;
                this._clearError(field);
            });

            // Full form validation on submit
            document.querySelectorAll('form[data-validate-form]').forEach(form => {
                form.addEventListener('submit', (e) => {
                    if (!this._validateForm(form)) {
                        e.preventDefault();
                        e.stopPropagation();
                        // Re-enable submit buttons (FormLoading may have locked them)
                        if (window.GraamSetu?.FormLoading) {
                            GraamSetu.FormLoading.unlockAll();
                        }
                    }
                });
            });
        },

        /**
         * Validate every data-validate field in the form.
         * @param  {HTMLFormElement} form
         * @returns {boolean} true if all valid
         */
        _validateForm(form) {
            let valid = true;
            form.querySelectorAll('[data-validate]').forEach(field => {
                if (!this._validateField(field)) valid = false;
            });
            // Focus first invalid field
            const first = form.querySelector('.field--invalid');
            if (first) first.focus();
            return valid;
        },

        /**
         * Validate a single field against its data-validate rules.
         * @param  {HTMLElement} field
         * @returns {boolean}
         */
        _validateField(field) {
            const rules  = field.dataset.validate.split(',').map(r => r.trim());
            const value  = field.value.trim();
            let   error  = null;

            for (const rule of rules) {
                error = this._checkRule(rule, value, field);
                if (error) break;
            }

            if (error) {
                this._showError(field, error);
                return false;
            } else {
                this._showSuccess(field);
                return true;
            }
        },

        /**
         * Apply a single rule to a value.
         * @param  {string}      rule
         * @param  {string}      value
         * @param  {HTMLElement} field  (needed for 'match' rule)
         * @returns {string|null} error message or null if valid
         */
        _checkRule(rule, value, field) {
            // Parameterised rules, e.g. "minlength:8", "match:#other-id"
            const [name, param] = rule.split(':');

            switch (name) {
                case 'required':
                    if (value === '') return `${this._label(field)} is required.`;
                    break;

                case 'email':
                    if (value && !this.PATTERNS.email.test(value))
                        return 'Please enter a valid email address.';
                    break;

                case 'username':
                    if (value && !this.PATTERNS.username.test(value))
                        return 'Username must be 3–30 characters: letters, numbers, _ or -.';
                    break;

                case 'phone':
                    if (value && !this.PATTERNS.phone.test(value))
                        return 'Please enter a valid phone number.';
                    break;

                case 'password':
                    if (value && value.length < 8)
                        return 'Password must be at least 8 characters.';
                    break;

                case 'minlength': {
                    const min = parseInt(param, 10);
                    if (value && value.length < min)
                        return `${this._label(field)} must be at least ${min} characters.`;
                    break;
                }

                case 'maxlength': {
                    const max = parseInt(param, 10);
                    if (value.length > max)
                        return `${this._label(field)} must not exceed ${max} characters.`;
                    break;
                }

                case 'match': {
                    // param is a CSS selector for the other field, e.g. "#password"
                    const other = document.querySelector(param);
                    if (other && value !== other.value.trim())
                        return 'Passwords do not match.';
                    break;
                }

                case 'numeric':
                    if (value && isNaN(Number(value)))
                        return `${this._label(field)} must be a number.`;
                    break;

                case 'url':
                    try {
                        if (value) new URL(value);
                    } catch {
                        return 'Please enter a valid URL (including http:// or https://).';
                    }
                    break;

                default:
                    break; // Unknown rule — skip silently
            }

            return null; // Rule passed
        },

        /**
         * Derive a human-readable label from the field's <label> or name attribute.
         * @param  {HTMLElement} field
         * @returns {string}
         */
        _label(field) {
            const labelEl = field.id
                ? document.querySelector(`label[for="${CSS.escape(field.id)}"]`)
                : null;
            if (labelEl) return labelEl.textContent.replace(/[*:]/g, '').trim();
            return field.name
                ? field.name.replace(/[_-]/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
                : 'This field';
        },

        /**
         * Show an inline error for a field.
         * @param {HTMLElement} field
         * @param {string}      message
         */
        _showError(field, message) {
            field.classList.add('field--invalid');
            field.classList.remove('field--valid');
            field.setAttribute('aria-invalid', 'true');

            let errEl = this._getOrCreateErrorEl(field);
            errEl.textContent = message;
            errEl.hidden      = false;

            // Link the error to the field for screen readers
            field.setAttribute('aria-describedby', errEl.id);
        },

        /**
         * Mark a field as valid and clear its error.
         * @param {HTMLElement} field
         */
        _showSuccess(field) {
            field.classList.remove('field--invalid');
            field.classList.add('field--valid');
            field.setAttribute('aria-invalid', 'false');

            const errEl = this._getErrorEl(field);
            if (errEl) { errEl.textContent = ''; errEl.hidden = true; }
        },

        /**
         * Clear styling without marking as valid (on re-focus).
         * @param {HTMLElement} field
         */
        _clearError(field) {
            field.classList.remove('field--invalid');
        },

        /**
         * Find the error element associated with a field.
         * Looks for [data-for="<id>"] or the next sibling .field-error.
         * @param  {HTMLElement} field
         * @returns {HTMLElement|null}
         */
        _getErrorEl(field) {
            if (field.id) {
                const el = document.querySelector(`.field-error[data-for="${CSS.escape(field.id)}"]`);
                if (el) return el;
            }
            const next = field.nextElementSibling;
            if (next?.classList.contains('field-error')) return next;
            return null;
        },

        /**
         * Get existing or create a new error element next to the field.
         * @param  {HTMLElement} field
         * @returns {HTMLElement}
         */
        _getOrCreateErrorEl(field) {
            const existing = this._getErrorEl(field);
            if (existing) return existing;

            const errEl          = document.createElement('span');
            errEl.className      = 'field-error';
            errEl.setAttribute('role', 'alert');
            errEl.setAttribute('aria-live', 'polite');
            errEl.hidden         = true;

            // Generate a stable id
            if (field.id) {
                errEl.id              = `${field.id}-error`;
                errEl.dataset.for     = field.id;
            }

            // Insert after field (or after its wrapper if present)
            field.insertAdjacentElement('afterend', errEl);
            return errEl;
        },
    };


    /* ==========================================================
       3. Character Counter for Textareas
       HTML pattern:
         <textarea id="description" name="description"
                   data-maxlength="500" rows="5">…</textarea>
         <!-- Counter injected automatically by JS -->
    ========================================================== */
    const CharCounter = {
        init() {
            document.querySelectorAll('textarea[data-maxlength]').forEach(ta => {
                const max     = parseInt(ta.dataset.maxlength, 10);
                if (isNaN(max)) return;

                const counter = this._createCounter(ta, max);
                this._update(ta, counter, max);

                ta.addEventListener('input', () => this._update(ta, counter, max));
            });
        },

        _createCounter(ta, max) {
            const span       = document.createElement('span');
            span.className   = 'char-counter';
            span.setAttribute('aria-live', 'polite');
            ta.insertAdjacentElement('afterend', span);
            return span;
        },

        _update(ta, counter, max) {
            const remaining = max - ta.value.length;
            counter.textContent = `${remaining} characters remaining`;
            counter.classList.toggle('char-counter--warning', remaining < 20);
            counter.classList.toggle('char-counter--danger',  remaining < 0);

            // Soft enforce: prevent typing beyond max
            if (ta.value.length > max) {
                ta.value = ta.value.substring(0, max);
                counter.textContent = '0 characters remaining';
            }
        },
    };


    /* ==========================================================
       4. CSRF Token Refresh
       For long sessions: every 15 minutes, re-fetch a fresh CSRF
       token from /csrf-token and update all hidden inputs named
       "csrf_token" on the page.

       Backend endpoint should return:
         { "token": "<new_token>" }

       Only runs when there are CSRF inputs present.
    ========================================================== */
    const CsrfRefresh = {
        INTERVAL_MS: 12 * 60 * 1000,  // 12 minutes

        init() {
            if (window.__gsCsrfSyncActive) return;
            const endpoint = document.querySelector('meta[name="csrf-refresh-url"]')?.content;
            const inputs   = document.querySelectorAll('input[name="_csrf_token"], input[name="csrf_token"]');
            if (!endpoint || inputs.length === 0) return;

            this.ENDPOINT = endpoint;
            window.__gsCsrfSyncActive = true;
            setInterval(() => this._refresh(), this.INTERVAL_MS);
        },

        async _refresh() {
            try {
                const response = await fetch(this.ENDPOINT, {
                    method:      'GET',
                    credentials: 'same-origin',
                    cache:       'no-store',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                    },
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const data = await response.json();
                if (data.token) {
                    document.querySelectorAll('input[name="_csrf_token"], input[name="csrf_token"]').forEach(input => {
                        input.value = data.token;
                    });
                    console.info('[GraamSetu] CSRF token refreshed.');
                }
            } catch (err) {
                console.warn('[GraamSetu] CSRF refresh failed:', err.message);
            }
        },
    };


    /* ==========================================================
       5. File Upload Preview
       Shows a thumbnail preview when the user selects an image
       file via an <input type="file">.

       HTML pattern:
         <input type="file" id="avatar" name="avatar"
                accept="image/*" data-preview="avatar-preview">
         <img id="avatar-preview" class="upload-preview"
              src="" alt="Preview" hidden>
    ========================================================== */
    const FilePreview = {
        MAX_SIZE_BYTES: 5 * 1024 * 1024,   // 5 MB sanity check

        init() {
            document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
                input.addEventListener('change', () => this._onFileChange(input));
            });
        },

        _onFileChange(input) {
            const previewId = input.dataset.preview;
            const preview   = document.getElementById(previewId);
            if (!preview) return;

            const file = input.files?.[0];

            if (!file) {
                preview.hidden = true;
                preview.src    = '';
                return;
            }

            // Basic type guard (server validates properly)
            if (!file.type.startsWith('image/')) {
                this._showFileError(input, 'Please select an image file (JPEG, PNG, GIF, WebP).');
                preview.hidden = true;
                return;
            }

            if (file.size > this.MAX_SIZE_BYTES) {
                this._showFileError(input, 'Image must be smaller than 5 MB.');
                preview.hidden = true;
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                preview.src    = e.target.result;
                preview.hidden = false;
                preview.alt    = `Preview of ${escapeHtml(file.name)}`;
            };
            reader.readAsDataURL(file);
        },

        _showFileError(input, message) {
            // Reuse Validator's error display if available
            if (window.GraamSetuForms?.Validator) {
                GraamSetuForms.Validator._showError(input, message);
            } else {
                alert(message);
            }
        },
    };


    /* ==========================================================
       6. Dirty-State Detection
       Warns the user before navigating away from a form that has
       unsaved changes.

       HTML pattern:
         <form data-dirty-check … >…</form>

       The warning is suppressed when the form itself is submitted.
    ========================================================== */
    const DirtyState = {
        _isDirty:      false,
        _suppressWarn: false,

        init() {
            const forms = document.querySelectorAll('form[data-dirty-check]');
            if (forms.length === 0) return;

            forms.forEach(form => {
                // Capture the baseline state of each field
                const baseline = this._snapshot(form);

                // Watch for changes
                form.addEventListener('input',  () => {
                    this._isDirty = this._hasChanged(form, baseline);
                });
                form.addEventListener('change', () => {
                    this._isDirty = this._hasChanged(form, baseline);
                });

                // Suppress warning when submitting
                form.addEventListener('submit', () => {
                    this._suppressWarn = true;
                });
            });

            window.addEventListener('beforeunload', (e) => {
                if (this._isDirty && !this._suppressWarn) {
                    const message = 'You have unsaved changes. Leave anyway?';
                    e.preventDefault();
                    e.returnValue = message;  // required for Chrome
                    return message;
                }
            });
        },

        /**
         * Capture current field values as a flat key→value map.
         * @param  {HTMLFormElement} form
         * @returns {Map}
         */
        _snapshot(form) {
            const map = new Map();
            form.querySelectorAll('input, select, textarea').forEach(field => {
                if (!field.name) return;
                const key = field.name + (field.type === 'checkbox' ? '_cb' : '');
                map.set(key, field.type === 'checkbox' ? field.checked : field.value);
            });
            return map;
        },

        /**
         * Compare current field values against a baseline snapshot.
         * @param  {HTMLFormElement} form
         * @param  {Map}            baseline
         * @returns {boolean}
         */
        _hasChanged(form, baseline) {
            for (const [key, originalVal] of baseline) {
                const name  = key.replace('_cb', '');
                const field = form.querySelector(`[name="${CSS.escape(name)}"]`);
                if (!field) continue;
                const currentVal = field.type === 'checkbox' ? field.checked : field.value;
                if (currentVal !== originalVal) return true;
            }
            return false;
        },
    };


    /* ==========================================================
       7. Dynamic Form Sections
       Show or hide form sections based on a <select> or <radio>
       value. Uses data attributes to declare the relationship.

       HTML pattern:
         <select name="role" data-controls-sections>
           <option value="user">User</option>
           <option value="provider">Service Provider</option>
         </select>

         <section id="section-provider" data-show-when="role:provider" hidden>
           <!-- provider-specific fields -->
         </section>

         For radio buttons:
         <input type="radio" name="type" value="business"
                data-controls-sections>
    ========================================================== */
    const DynamicSections = {
        init() {
            // Gather all trigger elements
            const triggers = document.querySelectorAll('[data-controls-sections]');
            if (triggers.length === 0) return;

            // Build a map: fieldName → list of {section, requiredValue} pairs
            this._map = this._buildMap();

            // Apply initial state
            triggers.forEach(trigger => this._update(trigger));

            // Listen for changes
            document.addEventListener('change', (e) => {
                const trigger = e.target.closest('[data-controls-sections]');
                if (trigger) this._update(trigger);
            });
        },

        /**
         * Build the name → sections map from [data-show-when] attributes.
         * data-show-when="fieldName:value"
         * @returns {Map<string, Array<{section, value}>>}
         */
        _buildMap() {
            const map = new Map();
            document.querySelectorAll('[data-show-when]').forEach(section => {
                const parts = section.dataset.showWhen.split(':');
                if (parts.length < 2) return;
                const [name, value] = parts;
                if (!map.has(name)) map.set(name, []);
                map.get(name).push({ section, value });
            });
            return map;
        },

        /**
         * Show/hide sections based on the current value of a trigger element.
         * @param {HTMLElement} trigger
         */
        _update(trigger) {
            const name    = trigger.name;
            if (!name || !this._map.has(name)) return;

            // For radio groups, only act on the checked one
            if (trigger.type === 'radio' && !trigger.checked) return;

            const current = trigger.value;
            this._map.get(name).forEach(({ section, value }) => {
                const show = current === value;
                section.hidden = !show;

                // Toggle required on inputs inside the section
                // to prevent validation errors on hidden fields
                section.querySelectorAll('[data-required-dynamic]').forEach(field => {
                    field.required = show;
                });
            });
        },
    };


    /* ==========================================================
       8. Auto-Slug Generation
       Listens to a "title" input and populates a "slug" input
       automatically (for admin create/edit forms).

       HTML pattern:
         <input type="text"   id="title"  name="title"
                data-slug-source="slug">
         <input type="text"   id="slug"   name="slug"
                data-slug-target readonly>
    ========================================================== */
    const AutoSlug = {
        init() {
            const sources = document.querySelectorAll('[data-slug-source]');
            sources.forEach(source => {
                const targetId = source.dataset.slugSource;
                const target   = document.getElementById(targetId) ||
                                 document.querySelector(`[data-slug-target][name="${targetId}"]`);
                if (!target) return;

                let userEdited = false;

                // Stop auto-slug if the user manually edits the slug field
                target.addEventListener('input', () => { userEdited = true; });

                source.addEventListener('input', () => {
                    if (userEdited) return;
                    target.value = this._slugify(source.value);
                });
            });
        },

        /**
         * Convert a human-readable title to a URL-safe slug.
         * e.g. "Hello World! (2024)" → "hello-world-2024"
         * @param  {string} str
         * @returns {string}
         */
        _slugify(str) {
            return str
                .toLowerCase()
                .normalize('NFD')                       // decompose accented chars
                .replace(/[\u0300-\u036f]/g, '')        // strip accent marks
                .replace(/[^a-z0-9\s-]/g, '')           // keep alphanumeric, spaces, hyphens
                .trim()
                .replace(/[\s_]+/g, '-')                // spaces/underscores → hyphens
                .replace(/-+/g, '-')                    // collapse multiple hyphens
                .replace(/^-+|-+$/g, '');               // strip leading/trailing hyphens
        },
    };


    /* ---------------------------------------------------------
       Public API
       --------------------------------------------------------- */
    return {
        Validator,
        CharCounter,
        CsrfRefresh,
        FilePreview,
        DirtyState,
        DynamicSections,
        AutoSlug,

        init() {
            Validator.init();
            CharCounter.init();
            CsrfRefresh.init();
            FilePreview.init();
            DirtyState.init();
            DynamicSections.init();
            AutoSlug.init();

            console.info('[GraamSetu] Form modules initialised.');
        },
    };

})(); // end GraamSetuForms IIFE


/* =========================================================
   Bootstrap on DOM ready
   ========================================================= */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => GraamSetuForms.init());
} else {
    GraamSetuForms.init();
}
