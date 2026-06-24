<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Agenda Medica'); ?></title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/agenda.css', 'resources/js/agenda.js']); ?>
</head>
<body>
    <?php echo $__env->yieldContent('body'); ?>
</body>
</html>
<?php /**PATH /var/www/agenda/resources/views/layouts/app.blade.php ENDPATH**/ ?>