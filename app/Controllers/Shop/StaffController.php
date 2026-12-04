<?php
/**
 * Meme Studio — StaffController (M2). PRD §4/§6.2.
 * Owner-only staff accounts CRUD (users with role staff, same shop_id).
 * Enforcement is two-layer: the route carries permission staff.manage
 * (staff role does NOT have it in the seeded matrix), AND every method
 * here re-checks role_name === 'shop_owner' — hiding the menu is never
 * the only protection (FR-RBAC-01). Staff get no delete, no money/reports/
 * settings/staff permissions (seeded role_permissions, Admin-changeable).
 * Plan staff cap (plans.max_staff; trial shops use the Pro limit, D4)
 * is enforced on create.
 */
declare(strict_types=1);

class StaffController
{
    private function shopId(): int
    {
        return (int) (Auth::user()['shop_id'] ?? 0);
    }

    private function requireOwner(): void
    {
        RBAC::requirePermission('staff.manage');
        if ((Auth::user()['role_name'] ?? '') !== 'shop_owner') {
            http_response_code(403);
            View::render('errors/403', ['title' => t('error.forbidden')], 'shop');
            exit;
        }
    }

    private function requireCsrf(string $back): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect($back);
        }
    }

    private function staffLimit(): int
    {
        $shop = TrialGuard::shopForUser();
        $plan = $shop !== null ? FileStorageService::limitPlanForShop($shop) : null;
        return $plan !== null ? (int) ($plan['max_staff'] ?? 1) : 1;
    }

    public function index(): void
    {
        $this->requireOwner();
        $shopId = $this->shopId();
        View::render('shop/staff/list', [
            'title' => t('staff.title'),
            'staff' => (new User())->findByShopAndRole($shopId, 'staff'),
            'staff_limit' => $this->staffLimit(),
            'is_locked' => TrialGuard::isLocked(),
        ], 'shop');
    }

    public function create(): void
    {
        $this->requireOwner();
        TrialGuard::requireNotLocked();
        View::render('shop/staff/form', [
            'title' => t('staff.add'),
            'member' => null,
            'errors' => [],
        ], 'shop');
    }

    public function store(): void
    {
        $this->requireOwner();
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/staff/create');
        $shopId = $this->shopId();
        $userModel = new User();
        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'mobile' => trim((string) ($_POST['mobile'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $errors = $this->validate($input, $password, true);
        if ($userModel->emailExists($input['email'])) {
            $errors['email'] = t('auth.email_taken');
        }
        $staff = $userModel->findByShopAndRole($shopId, 'staff');
        if (count($staff) >= $this->staffLimit()) {
            $errors['limit'] = t('staff.limit_reached');
        }
        if ($errors !== []) {
            keep_old_input($input);
            View::render('shop/staff/form', [
                'title' => t('staff.add'),
                'member' => null,
                'errors' => $errors,
            ], 'shop');
        }
        $roleId = $userModel->roleIdByName('staff');
        $id = $userModel->create([
            'shop_id' => $shopId,
            'role_id' => $roleId,
            'name' => $input['name'],
            'mobile' => $input['mobile'],
            'email' => $input['email'],
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active',
            'theme_preference' => 'system',
            'language' => 'bn',
        ]);
        Activity::log((int) Auth::user()['id'], 'staff.create', 'user', $id, $input['name']);
        clear_old_input();
        flash('success', t('staff.created'));
        redirect('shop/staff');
    }

    public function edit(): void
    {
        $this->requireOwner();
        TrialGuard::requireNotLocked();
        $member = $this->findStaff((int) ($_GET['id'] ?? 0));
        if ($member === null) {
            flash('error', t('error.not_found'));
            redirect('shop/staff');
        }
        View::render('shop/staff/form', [
            'title' => t('staff.edit'),
            'member' => $member,
            'errors' => [],
        ], 'shop');
    }

    public function update(): void
    {
        $this->requireOwner();
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/staff');
        $id = (int) ($_POST['id'] ?? 0);
        $member = $this->findStaff($id);
        if ($member === null) {
            flash('error', t('error.not_found'));
            redirect('shop/staff');
        }
        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'mobile' => trim((string) ($_POST['mobile'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $errors = $this->validate($input, $password, false);
        $userModel = new User();
        if ($input['email'] !== $member['email'] && $userModel->emailExists($input['email'], $id)) {
            $errors['email'] = t('auth.email_taken');
        }
        if ($errors !== []) {
            keep_old_input($input);
            View::render('shop/staff/form', [
                'title' => t('staff.edit'),
                'member' => $member,
                'errors' => $errors,
            ], 'shop');
        }
        $userModel->update($id, [
            'name' => $input['name'],
            'mobile' => $input['mobile'],
            'email' => $input['email'],
            'status' => in_array($_POST['status'] ?? '', ['active', 'suspended'], true) ? (string) $_POST['status'] : 'active',
        ]);
        if ($password !== '') {
            $userModel->changePassword($id, $password);
        }
        Activity::log((int) Auth::user()['id'], 'staff.update', 'user', $id, $input['name']);
        clear_old_input();
        flash('success', t('staff.updated'));
        redirect('shop/staff');
    }

    public function delete(): void
    {
        $this->requireOwner();
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/staff');
        $id = (int) ($_POST['id'] ?? 0);
        $member = $this->findStaff($id);
        if ($member === null) {
            flash('error', t('error.not_found'));
            redirect('shop/staff');
        }
        if ($id === (int) Auth::user()['id']) {
            flash('error', t('staff.cannot_delete_self'));
            redirect('shop/staff');
        }
        Auth::revokeRememberTokens($id);
        Database::execute('DELETE FROM users WHERE id = :id', ['id' => $id]);
        Activity::log((int) Auth::user()['id'], 'staff.delete', 'user', $id, (string) $member['name']);
        flash('success', t('staff.deleted'));
        redirect('shop/staff');
    }

    private function findStaff(int $id): ?array
    {
        $row = (new User())->find($id);
        if ($row === null || (int) ($row['shop_id'] ?? 0) !== $this->shopId() || ($row['role_name'] ?? '') !== 'staff') {
            return null;
        }
        return $row;
    }

    private function validate(array $input, string $password, bool $passwordRequired): array
    {
        $errors = [];
        if ($input['name'] === '') {
            $errors['name'] = t('form.required');
        }
        if (!preg_match('/^01[3-9]\d{8}$/', $input['mobile'])) {
            $errors['mobile'] = t('form.invalid_mobile');
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('form.invalid_email');
        }
        if ($passwordRequired && strlen($password) < 8) {
            $errors['password'] = t('form.password_min');
        }
        if (!$passwordRequired && $password !== '' && strlen($password) < 8) {
            $errors['password'] = t('form.password_min');
        }
        return $errors;
    }
}
