<?php
/**
 * Admin payment methods (FR-PAY-01). $methods.
 * One form per method (create/update share the save route); an off switch
 * removes the method from the shop payment screen immediately.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.payment_methods')) ?></h1>
<p class="mb-6 text-sm opacity-70"><?= esc(t('admin.payment_methods_hint')) ?></p>

<div class="flex flex-col gap-6">
    <?php foreach ($methods as $m): ?>
        <form method="post" action="<?= esc(url('admin/payment-methods/save')) ?>" class="card p-5">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="name-<?= (int) $m['id'] ?>"><?= esc(t('admin.method_name')) ?> *</label>
                    <input class="form-input" id="name-<?= (int) $m['id'] ?>" name="name" type="text" required maxlength="50" value="<?= esc($m['name']) ?>">
                </div>
                <div>
                    <label class="form-label" for="slug-<?= (int) $m['id'] ?>"><?= esc(t('admin.slug')) ?> *</label>
                    <input class="form-input" id="slug-<?= (int) $m['id'] ?>" name="slug" type="text" required maxlength="50" value="<?= esc($m['slug']) ?>">
                </div>
                <div>
                    <label class="form-label" for="number-<?= (int) $m['id'] ?>"><?= esc(t('admin.receiving_number')) ?></label>
                    <input class="form-input" id="number-<?= (int) $m['id'] ?>" name="receiving_number" type="text" maxlength="50" value="<?= esc($m['receiving_number'] ?? '') ?>" placeholder="<?= esc(t('admin.receiving_number_hint')) ?>">
                </div>
                <div>
                    <label class="form-label" for="order-<?= (int) $m['id'] ?>"><?= esc(t('admin.display_order')) ?></label>
                    <input class="form-input" id="order-<?= (int) $m['id'] ?>" name="display_order" type="number" min="0" value="<?= (int) $m['display_order'] ?>">
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="inst-<?= (int) $m['id'] ?>"><?= esc(t('admin.instructions')) ?></label>
                    <textarea class="form-input" id="inst-<?= (int) $m['id'] ?>" name="instructions" rows="2"><?= esc($m['instructions'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_enabled" value="1"<?= (int) $m['is_enabled'] === 1 ? ' checked' : '' ?>> <?= esc(t('admin.enabled')) ?></label>
                <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
            </div>
        </form>
        <form method="post" action="<?= esc(url('admin/payment-methods/toggle')) ?>" class="card -mt-4 p-3">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button type="submit" class="btn-ghost underline"><?= (int) $m['is_enabled'] === 1 ? esc(t('admin.disable')) : esc(t('admin.enable')) ?></button>
            <span class="text-xs opacity-70"><?= esc(t('admin.payment_method_toggle_hint')) ?></span>
        </form>
    <?php endforeach; ?>

    <form method="post" action="<?= esc(url('admin/payment-methods/save')) ?>" class="card p-5">
        <?= csrf_field() ?>
        <h2 class="mb-3 text-lg font-semibold"><?= esc(t('admin.payment_method_add')) ?></h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="form-label" for="name-new"><?= esc(t('admin.method_name')) ?> *</label><input class="form-input" id="name-new" name="name" type="text" required maxlength="50"></div>
            <div><label class="form-label" for="slug-new"><?= esc(t('admin.slug')) ?> *</label><input class="form-input" id="slug-new" name="slug" type="text" required maxlength="50" placeholder="bkash"></div>
            <div><label class="form-label" for="number-new"><?= esc(t('admin.receiving_number')) ?></label><input class="form-input" id="number-new" name="receiving_number" type="text" maxlength="50"></div>
            <div><label class="form-label" for="order-new"><?= esc(t('admin.display_order')) ?></label><input class="form-input" id="order-new" name="display_order" type="number" min="0" value="5"></div>
            <div class="sm:col-span-2"><label class="form-label" for="inst-new"><?= esc(t('admin.instructions')) ?></label><textarea class="form-input" id="inst-new" name="instructions" rows="2"></textarea></div>
        </div>
        <div class="mt-4 flex gap-3">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_enabled" value="1" checked> <?= esc(t('admin.enabled')) ?></label>
            <button type="submit" class="btn-primary"><?= esc(t('admin.payment_method_add')) ?></button>
        </div>
    </form>
</div>
