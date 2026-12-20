/**
 * GraamSetu - Search JavaScript
 *
 * Features:
 *  1. Debounced live search (300 ms delay)
 *  2. Fetch API call to /search?q=... (expects JSON response)
 *  3. Dropdown results display (homepage / global search bar)
 *  4. Search results page rendering
 *  5. Clear results on empty query
 *  6. Loading spinner during fetch
 *  7. Error state handling
 *  8. Keyboard navigation (Arrow Up/Down, Enter, Escape)
 *  9. No external tracking / analytics calls
 *
 * Expected JSON response shape from /search:
 *   {
 *     "success": true,
 *     "results": [
 *       {
 *         "id":          1,
 *         "title":       "Complaint title or service name",
 *         "type":        "complaint" | "provider" | "category",
 *         "description": "Short description…",
 *         "url":         "/complaints/view/1"
 *       },
 *       …
 *     ],
 *     "total": 12
 *   }
 *
 * Expected HTML pattern (global search bar):
 *   <div class="search-container" id="global-search-container">
 *     <form class="search-form" action="/search" method="get"
 *           role="search" id="global-search-form">
 *       <input type="search" name="q" id="global-search-input"
 *              class="search-input"
 *              placeholder="Search services, complaints…"
 *              autocomplete="off"
 *              aria-label="Search GraamSetu"
 *              aria-autocomplete="list"
 *              aria-controls="search-dropdown">
 *       <button type="submit" class="search-btn" aria-label="Submit search">
 *         Search
 *       </button>
 *     </form>
 *     <!-- Dropdown injected here by JS -->
 *   </div>
 */

'use strict';

/* =========================================================
   Namespace
   ========================================================= */
const GraamSetuSearch = (function () {

    /* ---------------------------------------------------------
       Configuration
       --------------------------------------------------------- */
    const CONFIG = {
        endpoint:       '/search',          // backend endpoint
        debounceMs:     300,                // delay before firing fetch
        minQueryLength: 2,                  // don't search single chars
        maxResults:     8,                  // cap dropdown items shown
        inputId:        'global-search-input',
        containerId:    'global-search-container',
        dropdownId:     'search-dropdown',
    };


    /* ---------------------------------------------------------
       State
       --------------------------------------------------------- */
    let _debounceTimer    = null;   // setTimeout handle
    let _currentQuery     = '';     // last searched string
    let _activeIndex      = -1;     // keyboard-highlighted result index
    let _abortController  = null;   // fetch AbortController


    /* ---------------------------------------------------------
       DOM references (resolved in init)
       --------------------------------------------------------- */
    let _input     = null;
    let _container = null;
    let _dropdown  = null;
    let _results   = [];    // current result objects from last fetch


    /* ---------------------------------------------------------
       Utility: debounce
       Returns a function that delays invoking fn by wait ms.
       --------------------------------------------------------- */
    function debounce(fn, wait) {
        return function (...args) {
            clearTimeout(_debounceTimer);
            _debounceTimer = setTimeout(() => fn.apply(this, args), wait);
        };
    }


    /* ---------------------------------------------------------
       Utility: escape HTML special chars before inserting into
       innerHTML to prevent XSS from search results.
       --------------------------------------------------------- */
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(String(str)));
        return div.innerHTML;
    }

    function safeUrl(rawUrl) {
        const u = String(rawUrl || '').trim();
        if (u.startsWith('/') || u.startsWith('http://') || u.startsWith('https://')) {
            return u;
        }
        return '#';
    }


    /* ---------------------------------------------------------
       Utility: highlight matching portion of text.
       Wraps query occurrences in <mark> tags (case-insensitive).
       --------------------------------------------------------- */
    function highlight(text, query) {
        if (!query) return escapeHtml(text);
        // Escape regex special chars in the query
        const escaped = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const regex   = new RegExp(`(${escaped})`, 'gi');
        return escapeHtml(text).replace(regex, '<mark>$1</mark>');
    }


    /* ==========================================================
       Core Module: LiveSearch
       ========================================================== */
    const LiveSearch = {

        init() {
            _input     = document.getElementById(CONFIG.inputId);
            _container = document.getElementById(CONFIG.containerId);

            if (!_input || !_container) return;  // not on a page with search

            // Build the dropdown shell
            _dropdown = this._buildDropdown();
            _container.appendChild(_dropdown);

            // Debounced input handler
            const debouncedSearch = debounce((query) => this._doSearch(query), CONFIG.debounceMs);

            _input.addEventListener('input', () => {
                const query = _input.value.trim();
                _currentQuery = query;

                if (query.length < CONFIG.minQueryLength) {
                    this._clearDropdown();
                    return;
                }
                this._showSpinner();
                debouncedSearch(query);
            });

            // Keyboard navigation inside the input
            _input.addEventListener('keydown', (e) => this._onInputKeydown(e));

            // Hide dropdown when focus leaves the search container
            document.addEventListener('click', (e) => {
                if (!_container.contains(e.target)) {
                    this._closeDropdown();
                }
            });

            // Also handle the search results page (static results list)
            this._initResultsPage();
        },

        /**
         * Build the dropdown container element.
         * @returns {HTMLElement}
         */
        _buildDropdown() {
            const el = document.createElement('div');
            el.id            = CONFIG.dropdownId;
            el.className     = 'search-dropdown';
            el.setAttribute('role', 'listbox');
            el.setAttribute('aria-label', 'Search suggestions');
            el.hidden        = true;
            return el;
        },

        /**
         * Perform the search fetch request.
         * @param {string} query
         */
        async _doSearch(query) {
            // Abort any in-flight request
            if (_abortController) _abortController.abort();
            _abortController = new AbortController();

            const url = `${CONFIG.endpoint}?q=${encodeURIComponent(query)}&ajax=1`;

            try {
                const response = await fetch(url, {
                    signal:      _abortController.signal,
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const data = await response.json();

                // Guard: query may have changed while awaiting
                if (query !== _currentQuery) return;

                if (data.success && Array.isArray(data.results)) {
                    _results = data.results.slice(0, CONFIG.maxResults);
                    this._renderDropdown(_results, query, data.total);
                } else {
                    this._showError('Unexpected response from server.');
                }

            } catch (err) {
                if (err.name === 'AbortError') return;  // intentionally cancelled
                console.warn('[GraamSetu Search] Fetch failed:', err.message);
                this._showError('Search is unavailable. Please try again.');
            }
        },

        /**
         * Render results list inside the dropdown.
         * @param {Object[]} results
         * @param {string}   query
         * @param {number}   total  total server-side matches
         */
        _renderDropdown(results, query, total) {
            _dropdown.innerHTML = '';
            _activeIndex        = -1;

            if (results.length === 0) {
                _dropdown.innerHTML =
                    '<p class="search-no-results">No results found for <strong>' +
                    escapeHtml(query) + '</strong>.</p>';
                _dropdown.hidden = false;
                return;
            }

            const list = document.createElement('ul');
            list.className = 'search-results-list';
            list.setAttribute('role', 'listbox');

            results.forEach((item, idx) => {
                const li = document.createElement('li');
                li.className = 'search-result-item';
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', 'false');
                li.dataset.index = idx;

                const targetUrl = safeUrl(item.url);
                li.innerHTML = `
                    <a href="${escapeHtml(targetUrl)}" class="search-result-link"
                       tabindex="-1">
                        <span class="result-type result-type--${escapeHtml(item.type)}">
                            ${escapeHtml(item.type)}
                        </span>
                        <span class="result-title">
                            ${highlight(item.title, query)}
                        </span>
                        ${item.description
                            ? `<span class="result-desc">${highlight(item.description, query)}</span>`
                            : ''}
                    </a>`;

                // Mouse selection
                li.addEventListener('mousedown', (e) => {
                    e.preventDefault();  // prevent input blur before navigation
                    window.location.href = targetUrl;
                });

                li.addEventListener('mouseover', () => this._setActive(idx));

                list.appendChild(li);
            });

            _dropdown.appendChild(list);

            // "View all results" footer link when server has more
            if (total > CONFIG.maxResults) {
                const more = document.createElement('a');
                more.href      = `${CONFIG.endpoint}?q=${encodeURIComponent(query)}`;
                more.className = 'search-view-all';
                more.textContent = `View all ${total} results →`;
                _dropdown.appendChild(more);
            }

            _dropdown.hidden = false;
            _input.setAttribute('aria-expanded', 'true');
        },

        /**
         * Show a spinning loader in the dropdown.
         */
        _showSpinner() {
            _dropdown.innerHTML =
                '<div class="search-spinner" aria-live="polite" aria-label="Searching…">' +
                '<span class="spinner-ring"></span>' +
                '</div>';
            _dropdown.hidden = false;
        },

        /**
         * Show an inline error message.
         * @param {string} message
         */
        _showError(message) {
            _dropdown.innerHTML =
                `<p class="search-error" role="alert">${escapeHtml(message)}</p>`;
            _dropdown.hidden = false;
        },

        /**
         * Clear and hide the dropdown. Reset state.
         */
        _clearDropdown() {
            if (_abortController) _abortController.abort();
            _dropdown.innerHTML = '';
            _dropdown.hidden    = true;
            _activeIndex        = -1;
            _results            = [];
            _input.setAttribute('aria-expanded', 'false');
        },

        /**
         * Alias used when closing without clearing (e.g. on outside click).
         */
        _closeDropdown() {
            _dropdown.hidden = true;
            _activeIndex     = -1;
            _input.setAttribute('aria-expanded', 'false');
        },

        /* --------------------------------------------------
           Keyboard Navigation (Arrow keys, Enter, Escape)
           -------------------------------------------------- */
        _onInputKeydown(e) {
            const items = _dropdown.querySelectorAll('.search-result-item');

            switch (e.key) {
                case 'ArrowDown':
                    e.preventDefault();
                    if (_dropdown.hidden) { _dropdown.hidden = false; }
                    this._setActive(Math.min(_activeIndex + 1, items.length - 1));
                    break;

                case 'ArrowUp':
                    e.preventDefault();
                    this._setActive(Math.max(_activeIndex - 1, 0));
                    break;

                case 'Enter':
                    if (_activeIndex >= 0 && items[_activeIndex]) {
                        e.preventDefault();
                        const link = items[_activeIndex].querySelector('a');
                        if (link) window.location.href = link.href;
                    }
                    // Otherwise fall through to form submit (browser default)
                    break;

                case 'Escape':
                    this._closeDropdown();
                    _input.blur();
                    break;

                default:
                    break;
            }
        },

        /**
         * Set the visually & aria-highlighted result item.
         * @param {number} index
         */
        _setActive(index) {
            const items = _dropdown.querySelectorAll('.search-result-item');
            if (items.length === 0) return;

            // Clamp
            index = Math.max(0, Math.min(index, items.length - 1));

            items.forEach((item, i) => {
                const active = (i === index);
                item.classList.toggle('search-result-item--active', active);
                item.setAttribute('aria-selected', String(active));
            });

            _activeIndex = index;

            // Update input aria-activedescendant
            const activeItem = items[index];
            if (activeItem) {
                _input.setAttribute('aria-activedescendant', activeItem.id || '');
                // Ensure it's visible inside the dropdown
                activeItem.scrollIntoView({ block: 'nearest' });
            }
        },

        /* --------------------------------------------------
           Search Results Page
           If a dedicated results page exists (with id="search-results-container"),
           this reads the current ?q= param and highlights matches on page load.
           The page itself is server-rendered; JS only adds enhancements.
           -------------------------------------------------- */
        _initResultsPage() {
            const resultsPage = document.getElementById('search-results-container');
            if (!resultsPage) return;

            const params = new URLSearchParams(window.location.search);
            const q      = params.get('q') || '';

            if (!q) return;

            // Highlight matches in already-rendered server results
            resultsPage.querySelectorAll('.result-title, .result-desc').forEach(el => {
                el.innerHTML = highlight(el.textContent, q);
            });

            // Keep the search input populated
            if (_input) _input.value = q;
        },
    };


    /* ---------------------------------------------------------
       Public API
       --------------------------------------------------------- */
    return {
        LiveSearch,

        init() {
            LiveSearch.init();
            console.info('[GraamSetu] Search module initialised.');
        },
    };

})(); // end GraamSetuSearch IIFE


/* =========================================================
   Bootstrap on DOM ready
   ========================================================= */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => GraamSetuSearch.init());
} else {
    GraamSetuSearch.init();
}
