/* GraamSetu Global JavaScript Helpers */

document.addEventListener('DOMContentLoaded', function() {
    // Auto dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 6000);
    });

    // Tooltip initialization
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Double-submit guard on POST forms (prevents duplicate POSTs triggering CSRF rotation 403)
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if ((form.method || '').toUpperCase() !== 'POST') return;
        if (e.defaultPrevented) return;

        if (form.dataset.gsSubmitting === '1') {
            e.preventDefault();
            return;
        }
        form.dataset.gsSubmitting = '1';

        const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        setTimeout(function() {
            if (e.defaultPrevented) {
                delete form.dataset.gsSubmitting;
                return;
            }
            submitButtons.forEach(function(btn) { btn.disabled = true; });
            setTimeout(function() {
                delete form.dataset.gsSubmitting;
                submitButtons.forEach(function(btn) { btn.disabled = false; });
            }, 6000);
        }, 0);
    });

    // Keep CSRF tokens synced across long-idle tabs & browser back-forward cache (bfcache)
    const csrfMeta = document.querySelector('meta[name="csrf-refresh-url"]');
    const csrfInputs = document.querySelectorAll('input[name="_csrf_token"], input[name="csrf_token"]');
    if (csrfMeta && csrfMeta.content && csrfInputs.length > 0 && !window.__gsCsrfSyncActive) {
        window.__gsCsrfSyncActive = true;
        let lastSyncAt = Date.now();
        const refreshCsrfTokens = function() {
            fetch(csrfMeta.content, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
                .then(function(res) { return res.ok ? res.json() : null; })
                .then(function(data) {
                    if (data && data.token) {
                        lastSyncAt = Date.now();
                        document.querySelectorAll('input[name="_csrf_token"], input[name="csrf_token"]').forEach(function(input) {
                            input.value = data.token;
                        });
                    }
                })
                .catch(function() { /* non-fatal */ });
        };

        window.addEventListener('pageshow', function(evt) {
            if (evt.persisted) {
                refreshCsrfTokens();
            }
        });

        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible' && (Date.now() - lastSyncAt) > 5 * 60 * 1000) {
                refreshCsrfTokens();
            }
        });

        setInterval(refreshCsrfTokens, 12 * 60 * 1000);
    }
});

/**
 * Reusable Show/Hide Password Visibility Toggle
 * @param {string} fieldId - ID of the input field
 * @param {HTMLElement} btn - Button element triggering toggle
 */
function togglePasswordVisibility(fieldId, btn) {
    const input = document.getElementById(fieldId);
    if (!input) return;
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    } else {
        input.type = 'password';
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
}
