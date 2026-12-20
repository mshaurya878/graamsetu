<?php
/**
 * Login View — GraamSetu
 * Exact Design System with Bootstrap 5, Font Awesome, and Saffron/Forest Palette.
 */
?>
<div class="row justify-content-center">
    <div class="col-lg-5 col-md-7">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong>Notice:</strong> <?= escape($error) ?>
                <?php if (!empty($locked) && !empty($lock_until)): ?>
                    <div class="mt-2 text-danger small fw-bold">
                        <i class="fa-solid fa-lock me-1"></i> Account locked until: <?= escape($lock_until) ?>
                    </div>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 bg-white">
            <div class="text-center mb-4">
                <div class="logo-badge mx-auto mb-2" style="width:52px; height:52px; font-size:1.5rem;">
                    <i class="fa-solid fa-bridge"></i>
                </div>
                <h3 class="fw-bold text-dark mb-1">Welcome to GraamSetu</h3>
                <p class="text-muted small">Sign in to access your digital village portal</p>
            </div>

            <form action="<?= url('login') ?>" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="username" class="form-label small fw-semibold text-muted">Username or Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-user text-muted"></i></span>
                        <input type="text" 
                               name="username" 
                               id="username" 
                               class="form-control form-control-gs border-start-0" 
                               placeholder="e.g. shaurya_mishra" 
                               value="<?= escape($old['username'] ?? '') ?>" 
                               required 
                               autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label small fw-semibold text-muted mb-0">Password</label>
                        <a href="<?= url('forgot-password') ?>" class="small text-primary-gs text-decoration-none">Forgot password?</a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                        <input type="password" 
                               name="password" 
                               id="password" 
                               class="form-control form-control-gs border-start-0 border-end-0" 
                               placeholder="Enter your account password" 
                               required>
                        <button class="btn btn-light border border-start-0 text-muted" 
                                type="button" 
                                id="togglePasswordBtn" 
                                onclick="togglePasswordVisibility('password', this)" 
                                title="Show / Hide Password" 
                                aria-label="Show / Hide Password">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary-gs w-100 py-2 fs-6 mt-3 shadow-sm">
                    <i class="fa-solid fa-right-to-bracket me-2"></i> Sign In to Portal
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <p class="small text-muted mb-0">Don't have an account yet? 
                    <a href="<?= url('register') ?>" class="text-primary-gs fw-semibold text-decoration-none">Register as Citizen</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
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
</script>
