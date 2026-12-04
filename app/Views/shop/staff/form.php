<?php /** Staff add/edit form. $member (null = new), $errors. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc($title) ?></h1>
<form method="post" action="<?= esc(url($member !== null ? 'shop/staff/update' : 'shop/staff/store')) ?>" class="card flex flex-col gap-4 p-6" novalidate>
    <?= csrf_field() ?>
    <?php if ($member !== null): ?><input type="hidden" name="id" value="<?= (int) $member['id'] ?>"><?php endif; ?>
    <?php if (!empty($errors['limit'])): ?><p class="form-error"><?= esc($errors['limit']) ?></p><?php endif; ?>
    <div>
        <label class="form-label" for="name"><?= esc(t('staff.name')) ?> *</label>
        <input class="form-input" id="name" name="name" type="text" required maxlength="150" value="<?= old('name', $member['name'] ?? '') ?>">
        <?php if (!empty($errors['name'])): ?><p class="form-error"><?= esc($errors['name']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="mobile"><?= esc(t('staff.mobile')) ?> *</label>
        <input class="form-input" id="mobile" name="mobile" type="tel" required maxlength="30" value="<?= old('mobile', $member['mobile'] ?? '') ?>" placeholder="01XXXXXXXXX">
        <?php if (!empty($errors['mobile'])): ?><p class="form-error"><?= esc($errors['mobile']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="email"><?= esc(t('staff.email')) ?> *</label>
        <input class="form-input" id="email" name="email" type="email" required maxlength="255" value="<?= old('email', $member['email'] ?? '') ?>">
        <?php if (!empty($errors['email'])): ?><p class="form-error"><?= esc($errors['email']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="password"><?= esc(t('staff.password')) ?><?= $member === null ? ' *' : '' ?></label>
        <input class="form-input" id="password" name="password" type="password"<?= $member === null ? ' required' : '' ?> minlength="8" autocomplete="new-password">
        <p class="mt-1 text-xs opacity-70"><?= esc(t('staff.password_hint')) ?></p>
        <?php if (!empty($errors['password'])): ?><p class="form-error"><?= esc($errors['password']) ?></p><?php endif; ?>
    </div>
    <?php if ($member !== null): ?>
    <div>
        <label class="form-label" for="status"><?= esc(t('staff.status')) ?></label>
        <select class="form-input" id="status" name="status">
            <option value="active"<?= $member['status'] === 'active' ? ' selected' : '' ?>><?= esc(t('staff.active')) ?></option>
            <option value="suspended"<?= $member['status'] === 'suspended' ? ' selected' : '' ?>><?= esc(t('staff.suspended')) ?></option>
        </select>
    </div>
    <?php endif; ?>
    <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
        <a class="btn-secondary" href="<?= esc(url('shop/staff')) ?>"><?= esc(t('form.cancel')) ?></a>
    </div>
</form>
