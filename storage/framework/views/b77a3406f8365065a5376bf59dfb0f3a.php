
<aside class="booking-panel" id="booking-panel" aria-hidden="true" aria-labelledby="booking-title">
    <div class="panel-header">
        <h2 id="booking-title">Nuova prenotazione</h2>
        <button type="button" class="panel-close" id="panel-close" aria-label="Chiudi pannello"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'x']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'x']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></button>
    </div>

    <form id="booking-form" class="panel-body" novalidate>
        <?php echo csrf_field(); ?>

        
        <fieldset class="panel-section">
            <legend>Dati appuntamento</legend>

            <div class="form-row">
                <div class="form-group">
                    <label for="f-date">Data</label>
                    <input type="text" id="f-date" name="appointment_date_label" readonly>
                    
                    <input type="hidden" id="f-date-value" name="appointment_date">
                </div>
            </div>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label for="f-start">Ora inizio</label>
                    <input type="text" id="f-start" name="start_time" readonly>
                </div>
                <div class="form-group">
                    <label for="f-end">Ora fine</label>
                    <input type="text" id="f-end" name="end_time_label" readonly>
                </div>
            </div>

            <div class="form-group">
                <label for="f-service">Tipo di prestazione</label>
                <select id="f-service" name="medical_service_id" required>
                    <option value="">— Seleziona —</option>
                    <?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($service->id); ?>"
                                data-duration="<?php echo e($service->duration_minutes); ?>">
                            <?php echo e($service->name); ?> (<?php echo e($service->duration_minutes); ?> min)
                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <p class="field-error" data-error-for="medical_service_id"></p>
            </div>

            <div class="form-group">
                <label for="f-location">Luogo</label>
                <select id="f-location" name="location_id" required>
                    <option value="">— Seleziona —</option>
                    <?php $__currentLoopData = $locations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $location): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($location->id); ?>"><?php echo e($location->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <p class="field-error" data-error-for="location_id"></p>
            </div>
        </fieldset>

        
        <fieldset class="panel-section">
            <legend>Paziente</legend>

            
            <div class="form-group" id="patient-search-group">
                <label for="f-patient-search">Cerca o scrivi un nome</label>
                <input type="text" id="f-patient-search"
                       placeholder="Es. Giulia, Rossi, codice fiscale…"
                       autocomplete="off">
                <ul class="patient-results" id="patient-results" hidden></ul>
                <p class="field-error" data-error-for="first_name"></p>
            </div>

            
            <div class="selected-patient" id="selected-patient" hidden>
                <span id="selected-patient-name"></span>
                <button type="button" class="link-btn" id="clear-patient">cambia</button>
            </div>
            <input type="hidden" id="f-patient-id" name="patient_id">

            
            <div class="new-patient-fields" id="new-patient-fields" hidden>
                <div class="new-patient-head">
                    <span><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'user-plus','size' => 'sm']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'user-plus','size' => 'sm']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> Nuovo paziente</span>
                    <button type="button" class="link-btn" id="collapse-new">annulla</button>
                </div>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="f-first-name">Nome *</label>
                        <input type="text" id="f-first-name" name="first_name">
                    </div>
                    <div class="form-group">
                        <label for="f-last-name">Cognome</label>
                        <input type="text" id="f-last-name" name="last_name">
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="f-fiscal">Codice fiscale</label>
                        <input type="text" id="f-fiscal" name="fiscal_code">
                    </div>
                    <div class="form-group">
                        <label for="f-birth">Data di nascita</label>
                        <input type="date" id="f-birth" name="birth_date">
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="f-phone">Telefono</label>
                        <input type="text" id="f-phone" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="f-email">Email</label>
                        <input type="email" id="f-email" name="email">
                        <p class="field-error" data-error-for="email"></p>
                    </div>
                </div>
            </div>
        </fieldset>

        
        <fieldset class="panel-section">
            <legend>Note</legend>
            <div class="form-group">
                <label for="f-notes">Note (opzionali)</label>
                <textarea id="f-notes" name="notes" rows="3"></textarea>
            </div>
        </fieldset>

        <div class="panel-actions">
            <button type="button" class="btn btn-ghost" id="cancel-booking">Annulla</button>
            <button type="submit" class="btn btn-primary" id="save-booking">Salva prenotazione</button>
        </div>
    </form>
</aside>
<?php /**PATH /var/www/agenda/resources/views/agenda/partials/booking-panel.blade.php ENDPATH**/ ?>