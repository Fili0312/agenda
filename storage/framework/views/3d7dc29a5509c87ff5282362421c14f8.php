<?php $__env->startSection('title', 'Accesso — Agenda Medica'); ?>

<?php $__env->startSection('body'); ?>
<div class="login-screen">
    <div class="login-card">
        <h1 class="login-title">Agenda Medica</h1>
        <p class="login-subtitle">Accedi per gestire l'agenda ambulatoriale</p>

        <?php if(session('status')): ?>
            <div class="alert alert-success" role="alert">
                <?php echo e(session('status')); ?>

            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>
            <div class="alert alert-error" role="alert">
                <?php echo e($errors->first()); ?>

            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo e(route('login')); ?>" class="login-form">
            <?php echo csrf_field(); ?>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo e(old('email')); ?>"
                       required autofocus autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       required autocomplete="current-password">
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="remember" value="1">
                <span>Ricordami</span>
            </label>

            <button type="submit" class="btn btn-primary btn-block">Accedi</button>
        </form>

        <p class="login-subtitle" style="margin-top:0.75rem;text-align:center;">
            <a href="<?php echo e(route('password.request')); ?>">Password dimenticata?</a>
        </p>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/agenda/resources/views/auth/login.blade.php ENDPATH**/ ?>