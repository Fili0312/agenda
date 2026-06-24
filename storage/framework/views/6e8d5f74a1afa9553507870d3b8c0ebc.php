
<aside class="services-sidebar" id="services-sidebar">
    
    <h2 class="sidebar-title" id="sidebar-title" role="button" tabindex="0"
        aria-controls="services-list" aria-expanded="true">Prestazioni</h2>

    <p class="sidebar-hint">Seleziona una prestazione, poi clicca uno slot libero.</p>

    <div class="services-list" id="services-list" role="listbox" aria-label="Prestazioni">
        <?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            
            <button type="button"
                    class="service-card"
                    role="option"
                    aria-selected="false"
                    data-service-id="<?php echo e($service->id); ?>"
                    data-duration="<?php echo e($service->duration_minutes); ?>"
                    data-color="<?php echo e($service->color); ?>"
                    style="--svc-color: <?php echo e($service->color); ?>;">
                <span class="service-color-dot" aria-hidden="true"></span>
                <span class="service-info">
                    <span class="service-name"><?php echo e($service->name); ?></span>
                    <span class="service-duration"><?php echo e($service->duration_minutes); ?> min</span>
                </span>
                <span class="service-check" aria-hidden="true">✓</span>
            </button>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</aside>
<?php /**PATH /var/www/agenda/resources/views/agenda/partials/services-sidebar.blade.php ENDPATH**/ ?>