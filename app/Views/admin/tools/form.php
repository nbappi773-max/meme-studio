<?php
/**
 * Admin tool form (FR-ADMIN-08/10, FR-ICON-05). $tool (null = create),
 * $plans, $icon_choices. Icons come from the two libraries only — no
 * uploaded image files. Link tools need a URL + open mode (frame/new tab).
 */
$isEdit = $tool !== null;
$planIds = $isEdit ? ToolsRegistry::plansFor($tool) : [1, 2, 3];
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc($isEdit ? $tool['name_en'] : t('admin.tool_create')) ?></h1>

<form method="post" action="<?= esc(url($isEdit ? 'admin/tools/edit' : 'admin/tools/create')) ?>" class="card flex flex-col gap-4 p-5">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $tool['id'] ?>"><?php endif; ?>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="form-label" for="key"><?= esc(t('admin.tool_key')) ?> *</label>
            <input class="form-input" id="key" name="key" type="text" required maxlength="50" pattern="[a-z0-9][a-z0-9_-]{1,49}" value="<?= esc($tool['key'] ?? '') ?>"<?= $isEdit ? ' disabled' : '' ?>>
            <?php if ($isEdit): ?><p class="mt-1 text-xs opacity-70"><?= esc(t('admin.tool_key_locked')) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="form-label" for="route"><?= esc(t('admin.tool_route')) ?> *</label>
            <input class="form-input" id="route" name="route" type="text" required maxlength="255" value="<?= esc($tool['route'] ?? '') ?>" placeholder="shop/tools/passport">
        </div>
        <div>
            <label class="form-label" for="name_en"><?= esc(t('admin.name_en')) ?> *</label>
            <input class="form-input" id="name_en" name="name_en" type="text" required maxlength="100" value="<?= esc($tool['name_en'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="name_bn"><?= esc(t('admin.name_bn')) ?> *</label>
            <input class="form-input" id="name_bn" name="name_bn" type="text" required maxlength="100" value="<?= esc($tool['name_bn'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="description_en"><?= esc(t('admin.description_en')) ?></label>
            <input class="form-input" id="description_en" name="description_en" type="text" maxlength="255" value="<?= esc($tool['description_en'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="description_bn"><?= esc(t('admin.description_bn')) ?></label>
            <input class="form-input" id="description_bn" name="description_bn" type="text" maxlength="255" value="<?= esc($tool['description_bn'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="icon_library"><?= esc(t('admin.icon_library')) ?> *</label>
            <select class="form-input" id="icon_library" name="icon_library">
                <option value="lucide"<?= ($tool['icon_library'] ?? 'lucide') === 'lucide' ? ' selected' : '' ?>>Lucide</option>
                <option value="fontawesome"<?= ($tool['icon_library'] ?? '') === 'fontawesome' ? ' selected' : '' ?>>Font Awesome</option>
            </select>
        </div>
        <div>
            <label class="form-label" for="icon_name"><?= esc(t('admin.icon_name')) ?> *</label>
            <input class="form-input" id="icon_name" name="icon_name" type="text" required maxlength="100" list="icon-list" value="<?= esc($tool['icon_name'] ?? 'wrench') ?>">
            <datalist id="icon-list">
                <?php foreach ($icon_choices as $lib => $names): foreach ($names as $n): ?><option value="<?= esc($n) ?>"></option><?php endforeach; endforeach; ?>
            </datalist>
            <p class="mt-1 text-xs opacity-70"><?= esc(t('admin.icon_hint')) ?></p>
        </div>
        <div>
            <label class="form-label" for="type"><?= esc(t('admin.type')) ?> *</label>
            <select class="form-input" id="type" name="type">
                <option value="built-in"<?= ($tool['type'] ?? 'built-in') === 'built-in' ? ' selected' : '' ?>><?= esc(t('admin.type_builtin')) ?></option>
                <option value="link"<?= ($tool['type'] ?? '') === 'link' ? ' selected' : '' ?>><?= esc(t('admin.type_link')) ?></option>
            </select>
        </div>
        <div>
            <label class="form-label" for="display_order"><?= esc(t('admin.display_order')) ?></label>
            <input class="form-input" id="display_order" name="display_order" type="number" min="0" value="<?= (int) ($tool['display_order'] ?? 0) ?>">
        </div>
        <div>
            <label class="form-label" for="link_url"><?= esc(t('admin.link_url')) ?></label>
            <input class="form-input" id="link_url" name="link_url" type="url" maxlength="500" value="<?= esc($tool['link_url'] ?? '') ?>" placeholder="https://">
            <p class="mt-1 text-xs opacity-70"><?= esc(t('admin.link_url_hint')) ?></p>
        </div>
        <div>
            <label class="form-label" for="link_open_mode"><?= esc(t('admin.link_open_mode')) ?></label>
            <select class="form-input" id="link_open_mode" name="link_open_mode">
                <option value="new_tab"<?= ($tool['link_open_mode'] ?? 'new_tab') === 'new_tab' ? ' selected' : '' ?>><?= esc(t('admin.link_open_new_tab')) ?></option>
                <option value="frame"<?= ($tool['link_open_mode'] ?? '') === 'frame' ? ' selected' : '' ?>><?= esc(t('admin.link_open_frame')) ?></option>
            </select>
        </div>
    </div>

    <fieldset>
        <legend class="mb-2 font-semibold"><?= esc(t('admin.plans')) ?></legend>
        <div class="flex flex-wrap gap-4 text-sm">
            <?php foreach ($plans as $p): ?>
                <label class="flex items-center gap-2"><input type="checkbox" name="plans[]" value="<?= (int) $p['id'] ?>"<?= in_array((int) $p['id'], $planIds, true) ? ' checked' : '' ?>> <?= esc($p['name_en']) ?></label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <div class="flex flex-wrap gap-4 text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="published" value="1"<?= !$isEdit || (int) $tool['published'] === 1 ? ' checked' : '' ?>> <?= esc(t('admin.published')) ?></label>
        <label class="flex items-center gap-2"><input type="checkbox" name="trial_available" value="1"<?= !$isEdit || (int) $tool['trial_available'] === 1 ? ' checked' : '' ?>> <?= esc(t('admin.trial_available')) ?></label>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
        <a class="btn-ghost underline" href="<?= esc(url('admin/tools')) ?>"><?= esc(t('form.cancel')) ?></a>
    </div>
</form>
