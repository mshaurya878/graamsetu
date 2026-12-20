<?php
/**
 * Register View — GraamSetu
 * Exact Design System: Bootstrap 5, Font Awesome, and Saffron/Forest Theme.
 */
?>
<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong>Notice:</strong> <?= escape($errors['general']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 bg-white">
            <div class="text-center mb-4">
                <div class="logo-badge mx-auto mb-2" style="width:52px; height:52px; font-size:1.5rem;">
                    <i class="fa-solid fa-bridge"></i>
                </div>
                <h3 class="fw-bold text-dark mb-1">Join GraamSetu</h3>
                <p class="text-muted small">Register as a citizen to access community services and report issues</p>
            </div>

            <form action="<?= url('register') ?>" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="full_name" class="form-label small fw-semibold text-muted">Full Legal Name</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-id-card text-muted"></i></span>
                        <input type="text" 
                               name="full_name" 
                               id="full_name" 
                               class="form-control form-control-gs border-start-0 <?= !empty($errors['full_name']) ? 'is-invalid' : '' ?>" 
                               placeholder="e.g. Ramesh Kumar Patel" 
                               value="<?= escape($old['full_name'] ?? '') ?>" 
                               required 
                               autofocus>
                        <?php if (!empty($errors['full_name'])): ?>
                            <div class="invalid-feedback"><?= escape($errors['full_name']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="username" class="form-label small fw-semibold text-muted">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-user text-muted"></i></span>
                            <input type="text" 
                                   name="username" 
                                   id="username" 
                                   class="form-control form-control-gs border-start-0 <?= !empty($errors['username']) ? 'is-invalid' : '' ?>" 
                                   placeholder="e.g. ramesh_patel" 
                                   value="<?= escape($old['username'] ?? '') ?>" 
                                   required>
                            <?php if (!empty($errors['username'])): ?>
                                <div class="invalid-feedback"><?= escape($errors['username']) ?></div>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">3–50 chars; letters, numbers, _ or -</small>
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label small fw-semibold text-muted">Mobile Number (Optional)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-phone text-muted"></i></span>
                            <input type="tel" 
                                   name="phone" 
                                   id="phone" 
                                   class="form-control form-control-gs border-start-0 <?= !empty($errors['phone']) ? 'is-invalid' : '' ?>" 
                                   placeholder="e.g. +91 9876543210" 
                                   value="<?= escape($old['phone'] ?? '') ?>">
                            <?php if (!empty($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= escape($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold text-muted">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-envelope text-muted"></i></span>
                        <input type="email" 
                               name="email" 
                               id="email" 
                               class="form-control form-control-gs border-start-0 <?= !empty($errors['email']) ? 'is-invalid' : '' ?>" 
                               placeholder="e.g. ramesh@example.com" 
                               value="<?= escape($old['email'] ?? '') ?>" 
                               required>
                        <?php if (!empty($errors['email'])): ?>
                            <div class="invalid-feedback"><?= escape($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="password" class="form-label small fw-semibold text-muted">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                            <input type="password" 
                                   name="password" 
                                   id="password" 
                                   class="form-control form-control-gs border-start-0 border-end-0 <?= !empty($errors['password']) ? 'is-invalid' : '' ?>" 
                                   placeholder="Min 10 characters" 
                                   required>
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('password', this)" title="Show / Hide Password">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                            <?php if (!empty($errors['password'])): ?>
                                <div class="invalid-feedback"><?= escape($errors['password']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="confirm_password" class="form-label small fw-semibold text-muted">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                            <input type="password" 
                                   name="confirm_password" 
                                   id="confirm_password" 
                                   class="form-control form-control-gs border-start-0 border-end-0 <?= !empty($errors['confirm_password']) ? 'is-invalid' : '' ?>" 
                                   placeholder="Repeat password" 
                                   required>
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('confirm_password', this)" title="Show / Hide Password">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                            <?php if (!empty($errors['confirm_password'])): ?>
                                <div class="invalid-feedback"><?= escape($errors['confirm_password']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary-gs w-100 py-2 fs-6 shadow-sm">
                    <i class="fa-solid fa-user-plus me-2"></i> Complete Citizen Registration
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <p class="small text-muted mb-0">Already registered on GraamSetu? 
                    <a href="<?= url('login') ?>" class="text-primary-gs fw-semibold text-decoration-none">Sign In</a>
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
