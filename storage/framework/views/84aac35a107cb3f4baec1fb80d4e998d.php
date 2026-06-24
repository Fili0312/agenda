<?php $__env->startSection('title', 'Richieste di prenotazione'); ?>
<?php $__env->startSection('heading', 'Richieste di prenotazione'); ?>

<?php $__env->startSection('content'); ?>
<section class="card mgmt-list-card">
    <h2 class="card-title">Da confermare (<?php echo e($requests->count()); ?>)</h2>
    <p class="login-subtitle">Prenotazioni inviate dai pazienti tramite app, in attesa di conferma.</p>

    <div class="table-wrap">
        <table class="data-table data-table-collapsible">
            <thead>
                <tr>
                    <th>Paziente</th>
                    <th>Prestazione</th>
                    <th>Data e ora</th>
                    <th>Sede</th>
                    <th>Note</th>
                    <th class="col-actions">Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $requests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $req): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td data-label="Paziente"><strong><?php echo e($req->patient?->full_name ?? '—'); ?></strong></td>
                        <td data-label="Prestazione"><?php echo e($req->medicalService?->name ?? '—'); ?></td>
                        <td data-label="Data e ora"><?php echo e($req->appointment_date->format('d/m/Y')); ?> · <?php echo e(substr($req->start_time, 0, 5)); ?>–<?php echo e(substr($req->end_time, 0, 5)); ?></td>
                        <td data-label="Sede"><?php echo e($req->location?->name ?? '—'); ?></td>
                        <td data-label="Note"><?php echo e($req->notes ?: '—'); ?></td>
                        <td class="col-actions" data-label="Azioni">
                            <form method="POST" action="<?php echo e(route('requests.confirm', $req)); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-mini">Conferma</button>
                            </form>
                            <form method="POST" action="<?php echo e(route('requests.reject', $req)); ?>"
                                  onsubmit="return confirm('Rifiutare la richiesta di <?php echo e($req->patient?->full_name); ?>?');">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-mini btn-mini-danger">Rifiuta</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="empty-row">Nessuna richiesta in attesa.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.management', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/agenda/resources/views/requests/index.blade.php ENDPATH**/ ?>