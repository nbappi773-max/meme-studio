<?php /** Customer add/edit form (FR-CUST-01/03). $customer (null = new), $errors, $duplicate, $input. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc($title) ?></h1>

<?php if (!empty($duplicate)): ?>
    <div class="flash flash-warning" role="alert">
        <strong><?= esc(t('cust.duplicate_warning')) ?></strong><br>
        <?= esc($duplicate['name']) ?> · <?= esc($duplicate['mobile']) ?> — <?= esc(format_date($duplicate['created_at'] ?? null, 'd M Y')) ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= esc(url($customer !== null ? 'shop/customers/update' : 'shop/customers/store')) ?>" class="card flex flex-col gap-4 p-6" novalidate>
    <?= csrf_field() ?>
    <?php if ($customer !== null): ?><input type="hidden" name="id" value="<?= (int) $customer['id'] ?>"><?php endif; ?>
    <?php /* duplicate_confirmed is sent only by the checkbox below (FR-CUST-03). */ ?>
    <div>
        <label class="form-label" for="name"><?= esc(t('cust.name')) ?> *</label>
        <input class="form-input" id="name" name="name" type="text" required maxlength="150" value="<?= esc($input['name'] ?? '') ?>">
        <?php if (!empty($errors['name'])): ?><p class="form-error"><?= esc($errors['name']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="mobile"><?= esc(t('cust.mobile')) ?> *</label>
        <input class="form-input" id="mobile" name="mobile" type="tel" required maxlength="30" value="<?= esc($input['mobile'] ?? '') ?>" placeholder="01XXXXXXXXX">
        <?php if (!empty($errors['mobile'])): ?><p class="form-error"><?= esc($errors['mobile']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="address"><?= esc(t('cust.address')) ?></label>
        <textarea class="form-input" id="address" name="address" rows="2" maxlength="500"><?= esc($input['address'] ?? '') ?></textarea>
    </div>
    <div>
        <label class="form-label" for="note"><?= esc(t('cust.note')) ?></label>
        <textarea class="form-input" id="note" name="note" rows="3"><?= esc($input['note'] ?? '') ?></textarea>
    </div>
    <?php if (!empty($duplicate)): ?>
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="duplicate_confirmed" value="1" class="mt-1" required>
            <span><?= esc(t('cust.duplicate_confirm')) ?></span>
        </label>
    <?php endif; ?>
    <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
        <a class="btn-secondary" href="<?= esc(url($customer !== null ? 'shop/customers/view' : 'shop/customers', $customer !== null ? ['id' => $customer['id']] : [])) ?>"><?= esc(t('form.cancel')) ?></a>
    </div>
</form>
