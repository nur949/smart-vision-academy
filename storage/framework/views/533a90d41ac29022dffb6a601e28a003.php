<?php
    /** @var string $name @var array $field @var mixed $value @var bool $locked */
    $type = $field['type'];
    $id = 'f_'.$name;
    $locked = ($locked ?? false) || (! empty($field['lock_existing']) && isset($item) && $item->exists);
    $value = old($name, $value);
?>
<div class="mb-3">
    <?php if($type === 'toggle'): ?>
        <label class="form-check form-switch">
            <input type="hidden" name="<?php echo e($name); ?>" value="0">
            <input class="form-check-input" type="checkbox" name="<?php echo e($name); ?>" value="1" id="<?php echo e($id); ?>" <?php if($value): echo 'checked'; endif; ?>>
            <span class="form-check-label"><?php echo e($field['label']); ?></span>
        </label>
    <?php elseif($type === 'info'): ?>
        <div class="form-label mb-1"><?php echo e($field['label']); ?></div>
        <?php if(! empty($field['proof']) && $value): ?>
            <a href="<?php echo e(route('admin.file', ['path' => $value])); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><?php echo icon('eye'); ?> Open file</a>
        <?php else: ?>
            <div class="text-secondary"><?php echo e($value ?: '-'); ?></div>
        <?php endif; ?>
    <?php else: ?>
        <label class="form-label" for="<?php echo e($id); ?>"><?php echo e($field['label']); ?><?php if(str_contains($field['rules'] ?? '', 'required')): ?><span class="text-danger"> *</span><?php endif; ?></label>

        <?php switch($type):
            case ('textarea'): ?>
                <textarea class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" rows="<?php echo e($field['rows'] ?? 3); ?>"><?php echo e($value); ?></textarea>
                <?php break; ?>

            <?php case ('richtext'): ?>
                <input type="hidden" name="<?php echo e($name); ?>" id="<?php echo e($id); ?>" value="<?php echo e($value); ?>">
                <div data-richtext="<?php echo e($id); ?>"></div>
                <?php break; ?>

            <?php case ('money'): ?>
            <?php case ('decimal'): ?>
                <div class="input-group">
                    <?php if($type === 'money'): ?><span class="input-group-text"><?php echo e(setting('currency_symbol', 'Tk')); ?></span><?php endif; ?>
                    <input type="number" step="0.01" min="0" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value !== null && $value !== '' ? (float) $value : ''); ?>">
                </div>
                <?php break; ?>

            <?php case ('code_upper'): ?>
                <input type="text" class="form-control text-uppercase font-monospace" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>">
                <?php break; ?>

            <?php case ('number'): ?>
                <input type="number" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>" <?php if($locked): echo 'readonly'; endif; ?>>
                <?php break; ?>

            <?php case ('email'): ?>
            <?php case ('url'): ?>
                <input type="<?php echo e($type === 'url' ? 'text' : 'email'); ?>" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>" <?php if($type === 'url'): ?> placeholder="https://" <?php endif; ?>>
                <?php break; ?>

            <?php case ('color'): ?>
                <input type="color" class="form-control form-control-color" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value ?: '#0f766e'); ?>">
                <?php break; ?>

            <?php case ('date'): ?>
                <input type="date" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : ''); ?>">
                <?php break; ?>

            <?php case ('datetime'): ?>
                <input type="datetime-local" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value ? \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Dhaka')->format('Y-m-d\TH:i') : ''); ?>">
                <?php break; ?>

            <?php case ('slug'): ?>
                <div class="input-group">
                    <span class="input-group-text text-secondary small">/</span>
                    <input type="text" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>" data-slug-source="<?php echo e($field['source']); ?>" <?php if($locked): echo 'readonly'; endif; ?> placeholder="Generated automatically">
                </div>
                <?php break; ?>

            <?php case ('select'): ?>
                <select class="form-select" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" <?php if($locked): echo 'disabled'; endif; ?>>
                    <?php $__currentLoopData = $field['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($val); ?>" <?php if((string) $value === (string) $val): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php break; ?>

            <?php case ('belongs'): ?>
                <?php
                    $q = $field['model']::query()->orderBy($field['order_by'] ?? 'id');
                    if (! empty($field['scope'])) { $q->where($field['scope'][0], $field['scope'][1]); }
                    if (! empty($field['self']) && isset($item) && $item->exists) { $q->where('id', '!=', $item->id); }
                    if (method_exists($field['model'], 'scopeForStaff')) { $q->forStaff(auth()->user()); }
                    $opts = $q->limit(2000)->get()->mapWithKeys(fn ($m) => [$m->id => $m->{$field['display']}]);
                ?>
                <select class="form-select" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>">
                    <option value="">None</option>
                    <?php $__currentLoopData = $opts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($val); ?>" <?php if((string) $value === (string) $val): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php break; ?>

            <?php case ('icon'): ?>
                <div class="icon-picker">
                    <input type="radio" name="<?php echo e($name); ?>" value="" id="<?php echo e($id); ?>_none" <?php if(! $value): echo 'checked'; endif; ?>>
                    <label for="<?php echo e($id); ?>_none" title="None" class="small text-secondary">None</label>
                    <?php $__currentLoopData = \App\Support\Icon::options(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <input type="radio" name="<?php echo e($name); ?>" value="<?php echo e($key); ?>" id="<?php echo e($id); ?>_<?php echo e($key); ?>" <?php if($value === $key): echo 'checked'; endif; ?>>
                        <label for="<?php echo e($id); ?>_<?php echo e($key); ?>" title="<?php echo e($label); ?>"><?php echo icon($key); ?></label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php break; ?>

            <?php case ('image'): ?>
                <div class="image-field">
                    <img src="<?php echo e(media($value)); ?>" id="<?php echo e($id); ?>_preview" class="preview <?php echo e($value ? '' : 'd-none'); ?>" alt="">
                    <div class="flex-fill">
                        <input type="file" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" accept="image/*" data-preview="<?php echo e($id); ?>_preview">
                        <?php if($value): ?>
                            <label class="form-check mt-2 mb-0">
                                <input type="checkbox" class="form-check-input" name="remove_<?php echo e($name); ?>" value="1">
                                <span class="form-check-label small text-secondary">Remove current image</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
                <?php break; ?>

            <?php case ('video'): ?>
                <?php if($value): ?>
                    <video src="<?php echo e(media($value)); ?>" class="mb-2 w-100 rounded" style="max-width:360px" muted playsinline preload="metadata" controls></video>
                <?php endif; ?>
                <input type="file" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" accept="video/mp4,video/webm">
                <?php if($value): ?>
                    <label class="form-check mt-2 mb-0"><input type="checkbox" class="form-check-input" name="remove_<?php echo e($name); ?>" value="1"><span class="form-check-label small text-secondary">Remove current video</span></label>
                <?php endif; ?>
                <?php break; ?>

            <?php case ('file'): ?>
                <input type="file" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" accept="<?php echo e(! empty($field['mimes']) ? '.'.str_replace(',', ',.', $field['mimes']) : ''); ?>">
                <?php if($value): ?>
                    <div class="d-flex gap-3 align-items-center mt-2 small">
                        <a href="<?php echo e(str_starts_with($value, 'private/') ? route('admin.file', ['path' => $value]) : media($value)); ?>" target="_blank" rel="noopener"><?php echo icon('file-text'); ?> <?php echo e(basename($value)); ?></a>
                        <label class="form-check m-0"><input type="checkbox" class="form-check-input" name="remove_<?php echo e($name); ?>" value="1"><span class="form-check-label text-secondary">Remove</span></label>
                    </div>
                <?php endif; ?>
                <?php break; ?>

            <?php case ('list'): ?>
                <textarea class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" rows="<?php echo e($field['rows'] ?? 5); ?>"><?php echo e(is_array($value) ? implode("\n", $value) : $value); ?></textarea>
                <?php break; ?>

            <?php case ('keyvalue'): ?>
                <?php $pairs = is_array($value) ? $value : []; if (! $pairs) { $pairs = [['label' => '', 'value' => '']]; } ?>
                <div data-kv="<?php echo e($name); ?>" data-kv-key="<?php echo e($field['key_label'] ?? 'Label'); ?>" data-kv-value="<?php echo e($field['value_label'] ?? 'Value'); ?>">
                    <div data-kv-rows>
                        <?php $__currentLoopData = $pairs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pair): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="kv-row">
                                <input class="form-control" name="<?php echo e($name); ?>_keys[]" value="<?php echo e($pair['label'] ?? ''); ?>" placeholder="<?php echo e($field['key_label'] ?? 'Label'); ?>">
                                <input class="form-control" name="<?php echo e($name); ?>_values[]" value="<?php echo e($pair['value'] ?? ''); ?>" placeholder="<?php echo e($field['value_label'] ?? 'Value'); ?>">
                                <button type="button" class="btn btn-outline-danger btn-icon" data-kv-remove aria-label="Remove">&times;</button>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-kv-add><?php echo icon('plus'); ?> Add row</button>
                </div>
                <?php break; ?>

            <?php default: ?>
                <input type="text" class="form-control" id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>" <?php if($locked): echo 'readonly'; endif; ?>>
        <?php endswitch; ?>
    <?php endif; ?>

    <?php if(! empty($field['help'])): ?>
        <div class="form-hint"><?php echo e($field['help']); ?></div>
    <?php endif; ?>
</div>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/partials/field.blade.php ENDPATH**/ ?>