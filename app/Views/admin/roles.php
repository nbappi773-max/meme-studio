<?php
/**
 * Admin roles & permissions (FR-RBAC-02, §6.2). $roles, $permissions.
 * Only the Staff role is editable; Super Admin and Shop Owner rows are
 * shown read-only with the reason why they cannot be changed here.
 */
$staff = null;
foreach ($roles as $r) {
    if ($r['name'] === 'staff') {
        $staff = $r;
    }
}
$shopPerms = array_filter($permissions, static fn ($p) => !str_starts_with($p['key'], 'admin.'));
$adminPerms = array_filter($permissions, static fn ($p) => str_starts_with($p['key'], 'admin.'));
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.roles')) ?></h1>
<p class="mb-6 text-sm opacity-70"><?= esc(t('admin.roles_hint')) ?></p>

<section class="card mb-6 p-5" aria-labelledby="roles-heading">
    <h2 id="roles-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.roles_list')) ?></h2>
    <ul class="flex flex-col gap-2 text-sm">
        <?php foreach ($roles as $r): ?>
            <li><strong><?= esc($r['display_name_en']) ?></strong> (<?= esc($r['name']) ?>) — <?= esc(t('admin.permissions_count', ['count' => count($r['permission_ids'])])) ?><?php if ($r['name'] !== 'staff'): ?><br><span class="text-xs opacity-70"><?= esc(t('admin.role_locked_reason')) ?></span><?php endif; ?></li>
        <?php endforeach; ?>
    </ul>
</section>

<?php if ($staff !== null): ?>
    <form method="post" action="<?= esc(url('admin/roles/save')) ?>" class="card p-5">
        <?= csrf_field() ?>
        <h2 class="mb-3 text-lg font-semibold"><?= esc(t('admin.staff_permissions')) ?></h2>
        <p class="mb-4 text-sm opacity-70"><?= esc(t('admin.staff_permissions_hint')) ?></p>
        <fieldset class="mb-4">
            <legend class="mb-2 font-semibold"><?= esc(t('admin.shop_permissions')) ?></legend>
            <div class="flex flex-col gap-2 text-sm">
                <?php foreach ($shopPerms as $p): ?>
                    <label class="flex items-start gap-2"><input type="checkbox" name="permissions[]" value="<?= (int) $p['id'] ?>"<?= in_array((int) $p['id'], $staff['permission_ids'], true) ? ' checked' : '' ?>> <span><strong><?= esc($p['key']) ?></strong> — <?= esc($p['description_en'] ?? '') ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <fieldset class="mb-4">
            <legend class="mb-2 font-semibold"><?= esc(t('admin.admin_permissions')) ?></legend>
            <p class="mb-2 text-sm opacity-70"><?= esc(t('admin.admin_permissions_hint')) ?></p>
            <div class="flex flex-col gap-2 text-sm opacity-60">
                <?php foreach ($adminPerms as $p): ?>
                    <label class="flex items-start gap-2"><input type="checkbox" disabled> <span><strong><?= esc($p['key']) ?></strong> — <?= esc($p['description_en'] ?? '') ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
    </form>
<?php endif; ?>
