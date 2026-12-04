<?php
/**
 * Meme Studio — Admin RoleController (M6, FR-RBAC-02, §6.2).
 * The Super Admin can change the Staff role's permissions from the panel,
 * without a code change. Only the Staff role is editable: super_admin
 * permissions are enforced in code (RBAC::can) and shop_owner implicitly
 * holds every shop permission, so editing either would silently break the
 * RBAC contract. Every change is logged with who changed what and when.
 */
declare(strict_types=1);

class RoleController
{
    private function admin(): array
    {
        return Auth::user();
    }

    public function index(): void
    {
        $data = AdminService::rolesWithPermissions();
        View::render('admin/roles', [
            'title' => t('admin.roles'),
            'roles' => $data['roles'],
            'permissions' => $data['permissions'],
        ], 'admin');
    }

    public function save(): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('admin/roles');
        }
        $result = AdminService::updateStaffPermissions((array) ($_POST['permissions'] ?? []), (int) $this->admin()['id']);
        flash('success', t('admin.roles_saved', ['added' => count($result['added']), 'removed' => count($result['removed'])]));
        redirect('admin/roles');
    }
}
