<?php
/**
 * GraamSetu — Flash Message Component
 *
 * Reads flash messages from $_SESSION['flash'] and renders them.
 * Supports types: success | error | warning | info
 * Auto-dismisses after 5 seconds via inline JS (no external dependency).
 *
 * Usage: <?php include 'components/flash.php'; ?>
 *
 * Flash format in session (set by controllers):
 *   $_SESSION['flash'] = ['type' => 'success', 'message' => 'Done!']
 *   — OR an array of flash messages:
 *   $_SESSION['flash'] = [
 *       ['type' => 'error',   'message' => 'Something went wrong.'],
 *       ['type' => 'success', 'message' => 'Profile updated.'],
 *   ]
 *
 * @package GraamSetu\Views\Components
 */

// Nothing to render if no flash in session
if (empty($_SESSION['flash'])) {
    return;
}

$flashes = $_SESSION['flash'];

// Normalise: single flash (associative) → wrap in array
if (isset($flashes['type'])) {
    $flashes = [$flashes];
}

// Consume immediately — show once only
unset($_SESSION['flash']);

// Allowed types (whitelist for safety)
$allowedTypes = ['success', 'error', 'warning', 'info'];

// Icon SVG paths keyed by type
$icons = [
    'success' => 'M22 11.08V12a10 10 0 1 1-5.93-9.14M22 4 12 14.01l-3-3',
    'error'   => 'M12 22c5.52 0 10-4.48 10-10S17.52 2 12 2 2 6.48 2 12s4.48 10 10 10zM12 8v4M12 16h.01',
    'warning' => 'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0zM12 9v4M12 17h.01',
    'info'    => 'M12 22c5.52 0 10-4.48 10-10S17.52 2 12 2 2 6.48 2 12s4.48 10 10 10zM12 16v-4M12 8h.01',
];

// ARIA role map
$roles = [
    'success' => 'status',
    'error'   => 'alert',
    'warning' => 'alert',
    'info'    => 'status',
];
?>

<?php if (!empty($flashes)): ?>
<div class="flash-container" aria-live="polite" aria-atomic="false">
    <?php foreach ($flashes as $index => $flash):
        $type    = in_array($flash['type'] ?? '', $allowedTypes, true) ? $flash['type'] : 'info';
        $message = htmlspecialchars($flash['message'] ?? '', ENT_QUOTES, 'UTF-8');
        $icon    = $icons[$type];
        $role    = $roles[$type];
        $flashId = 'flash-' . $index . '-' . uniqid('', true);

        if (empty($message)) continue;
    ?>
    <div class="flash flash--<?= $type ?>"
         id="<?= htmlspecialchars($flashId, ENT_QUOTES, 'UTF-8') ?>"
         role="<?= $role ?>"
         aria-live="<?= $role === 'alert' ? 'assertive' : 'polite' ?>">

        <!-- Type icon -->
        <svg class="flash__icon"
             width="20" height="20"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="2"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">
            <path d="<?= $icon ?>"/>
        </svg>

        <!-- Message text -->
        <p class="flash__message"><?= $message ?></p>

        <!-- Dismiss button -->
        <button type="button"
                class="flash__dismiss"
                aria-label="Dismiss <?= $type ?> message"
                onclick="
                    (function(el){
                        el.style.opacity = '0';
                        el.style.transform = 'translateY(-8px)';
                        setTimeout(function(){ el.remove(); }, 300);
                    })(document.getElementById(<?= json_encode($flashId) ?>))
                ">
            <svg width="16" height="16" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2.5"
                 stroke-linecap="round" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </button>

    </div>
    <?php endforeach; ?>
</div>

<!-- Auto-dismiss after 5 seconds -->
<script>
(function () {
    var delay = 5000; // ms
    var container = document.querySelector('.flash-container');
    if (!container) return;

    var flashes = container.querySelectorAll('.flash');
    flashes.forEach(function (el) {
        setTimeout(function () {
            if (!el.parentNode) return; // already removed
            el.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            el.style.opacity    = '0';
            el.style.transform  = 'translateY(-8px)';
            setTimeout(function () { el.remove(); }, 300);
        }, delay);
    });
}());
</script>
<?php endif; ?>
