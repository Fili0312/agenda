<?php $__env->startSection('title', 'Agenda Medica'); ?>

<?php $__env->startSection('body'); ?>

<script>
    window.__AGENDA__ = <?php echo json_encode($bootstrap, 15, 512) ?>;
    window.__ROUTES__ = {
        day:            "<?php echo e(route('agenda.day')); ?>",
        week:           "<?php echo e(route('agenda.week')); ?>",
        storeAppointment: "<?php echo e(route('appointments.store')); ?>",
        patientSearch:  "<?php echo e(route('patients.search')); ?>",
    };
</script>

<div class="agenda-app">
    
    <?php echo $__env->make('agenda.partials.topbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="agenda-body">
        
        <?php echo $__env->make('agenda.partials.services-sidebar', ['services' => $bootstrap['services']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        
        <?php echo $__env->make('agenda.partials.schedule', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    
    <?php echo $__env->make('agenda.partials.booking-panel', [
        'services'  => $bootstrap['services'],
        'locations' => $bootstrap['locations'],
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <div class="panel-backdrop" id="panel-backdrop" hidden></div>

    
    <div class="toast-container" id="toast-container" aria-live="polite"></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/agenda/resources/views/agenda/index.blade.php ENDPATH**/ ?>