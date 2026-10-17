
<?php $selected = old('payment_method', $default ?? null); ?>
<div class="pay-options" data-pay-group>
    <?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="pay-opt">
            <input type="radio" name="payment_method" id="pm_<?php echo e($m->code); ?>" value="<?php echo e($m->code); ?>" data-needs-trx="<?php echo e($m->needs_transaction ? 1 : 0); ?>" <?php if($selected === $m->code || (! $selected && $loop->first && empty($allowCod))): echo 'checked'; endif; ?>>
            <label for="pm_<?php echo e($m->code); ?>">
                <?php if($m->logo): ?><img src="<?php echo e(media($m->logo)); ?>" alt=""><?php endif; ?>
                <strong><?php echo e($m->name); ?></strong>
                <span><?php echo e($m->account_type); ?></span>
            </label>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php if(! empty($allowCod)): ?>
        <div class="pay-opt">
            <input type="radio" name="payment_method" id="pm_cod" value="cod" data-needs-trx="0" <?php if($selected === 'cod' || ! $selected): echo 'checked'; endif; ?>>
            <label for="pm_cod"><strong><?php echo e(__('Cash on delivery')); ?></strong><span><?php echo e(__('Pay the courier')); ?></span></label>
        </div>
    <?php endif; ?>
</div>
<?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="pay-detail" data-pay-detail="<?php echo e($m->code); ?>" hidden>
        <?php if($m->account_number): ?>
            <div><?php echo __('Send :amount to this :method :type:', ['amount' => '<strong>'.e(isset($amount) ? money($amount) : __('the amount')).'</strong>', 'method' => e($m->name), 'type' => e(strtolower($m->account_type ?: __('account')))]); ?></div>
            <div class="mt-1 d-flex" style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
                <strong class="acc"><?php echo e($m->account_number); ?></strong>
                <button type="button" class="btn btn-sm btn-outline" data-copy="<?php echo e($m->account_number); ?>"><?php echo e(__('Copy')); ?></button>
            </div>
            <?php if($m->account_name): ?><div class="small muted"><?php echo e(__('Account name: :name', ['name' => $m->account_name])); ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if($m->instructions): ?><div class="small mt-1"><?php echo nl2br(e($m->instructions)); ?></div><?php endif; ?>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php if(! empty($allowCod)): ?>
    <div class="pay-detail" data-pay-detail="cod" hidden><?php echo e(__('Pay the courier in cash when your books arrive. Please keep the exact amount ready.')); ?></div>
<?php endif; ?>

<div data-pay-needs class="mt-2">
    <div class="form-row">
        <div class="field">
            <label for="sender_number"><?php echo e(__('Sender number')); ?> <span class="req">*</span></label>
            <input class="input <?php $__errorArgs = ['sender_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="sender_number" name="sender_number" value="<?php echo e(old('sender_number')); ?>" data-required="1" placeholder="01XXXXXXXXX" inputmode="tel">
            <?php $__errorArgs = ['sender_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="error-text"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div class="field">
            <label for="transaction_id"><?php echo e(__('Transaction ID')); ?> <span class="req">*</span></label>
            <input class="input <?php $__errorArgs = ['transaction_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="transaction_id" name="transaction_id" value="<?php echo e(old('transaction_id')); ?>" data-required="1" placeholder="<?php echo e(__('For example 9H7K2L4M1N')); ?>" style="text-transform:uppercase">
            <?php $__errorArgs = ['transaction_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="error-text"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>
    <?php if($withAmount ?? false): ?>
        <div class="field">
            <label for="amount"><?php echo e(__('Amount sent (Tk)')); ?> <span class="req">*</span></label>
            <input type="number" step="0.01" min="0" class="input <?php $__errorArgs = ['amount'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="amount" name="amount" value="<?php echo e(old('amount', $amount ?? '')); ?>">
            <?php $__errorArgs = ['amount'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="error-text"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    <?php endif; ?>
    <div class="field">
        <label for="payment_proof"><?php echo e(__('Screenshot of payment (optional)')); ?></label>
        <input type="file" class="input" id="payment_proof" name="payment_proof" accept="image/*">
        <div class="hint"><?php echo e(__('JPG or PNG, up to 5 MB. Helps us verify faster. Stored privately.')); ?></div>
        <?php $__errorArgs = ['payment_proof'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="error-text"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
</div>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/partials/payment-fields.blade.php ENDPATH**/ ?>