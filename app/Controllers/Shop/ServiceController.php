<?php
/**
 * Meme Studio — ServiceController (M2). FR-PRICE-01/02 (PRD §7.4).
 * Owner-only price-list CRUD (route permission services.manage; staff has
 * no such permission in the seeded matrix). First visit seeds the starter
 * service list when the shop has none (FR-PRICE-02 — shops already exist
 * via M1 registration, so seeding happens here, not at signup).
 * Writes call TrialGuard::requireNotLocked().
 */
declare(strict_types=1);

class ServiceController
{
    private function shopId(): int
    {
        return (int) (Auth::user()['shop_id'] ?? 0);
    }

    private function requireCsrf(string $back): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect($back);
        }
    }

    public function index(): void
    {
        $shopId = $this->shopId();
        $model = new Service();
        $seeded = 0;
        if (!TrialGuard::isLocked()) {
            $seeded = $model->seedStarterIfEmpty($shopId);
        }
        View::render('shop/services/list', [
            'title' => t('service.title'),
            'services' => $model->allForShop($shopId),
            'seeded' => $seeded,
            'is_locked' => TrialGuard::isLocked(),
        ], 'shop');
    }

    public function create(): void
    {
        TrialGuard::requireNotLocked();
        View::render('shop/services/form', [
            'title' => t('service.add'),
            'service' => null,
            'errors' => [],
        ], 'shop');
    }

    public function store(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/services/create');
        $data = $this->clean($_POST);
        $errors = $this->validate($data);
        if ($errors !== []) {
            keep_old_input($data);
            View::render('shop/services/form', [
                'title' => t('service.add'),
                'service' => null,
                'errors' => $errors,
            ], 'shop');
        }
        (new Service())->create($this->shopId(), $data);
        Activity::log((int) Auth::user()['id'], 'services.create', 'service', null, $data['name']);
        clear_old_input();
        flash('success', t('service.created'));
        redirect('shop/services');
    }

    public function edit(): void
    {
        TrialGuard::requireNotLocked();
        $service = (new Service())->findForShop((int) ($_GET['id'] ?? 0), $this->shopId());
        if ($service === null) {
            flash('error', t('error.not_found'));
            redirect('shop/services');
        }
        View::render('shop/services/form', [
            'title' => t('service.edit'),
            'service' => $service,
            'errors' => [],
        ], 'shop');
    }

    public function update(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/services');
        $id = (int) ($_POST['id'] ?? 0);
        $service = (new Service())->findForShop($id, $this->shopId());
        if ($service === null) {
            flash('error', t('error.not_found'));
            redirect('shop/services');
        }
        $data = $this->clean($_POST);
        $errors = $this->validate($data);
        if ($errors !== []) {
            keep_old_input($data);
            View::render('shop/services/form', [
                'title' => t('service.edit'),
                'service' => $service,
                'errors' => $errors,
            ], 'shop');
        }
        (new Service())->update($id, $this->shopId(), $data);
        Activity::log((int) Auth::user()['id'], 'services.update', 'service', $id, $data['name']);
        clear_old_input();
        flash('success', t('service.updated'));
        redirect('shop/services');
    }

    public function delete(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/services');
        (new Service())->delete((int) ($_POST['id'] ?? 0), $this->shopId());
        Activity::log((int) Auth::user()['id'], 'services.delete', 'service', (int) ($_POST['id'] ?? 0), null);
        flash('success', t('service.deleted'));
        redirect('shop/services');
    }

    private function clean(array $input): array
    {
        return [
            'name' => trim((string) ($input['name'] ?? '')),
            'unit' => trim((string) ($input['unit'] ?? 'piece')) ?: 'piece',
            'default_price' => max(0, (float) ($input['default_price'] ?? 0)),
            'is_active' => !empty($input['is_active']) ? 1 : 0,
        ];
    }

    private function validate(array $data): array
    {
        $errors = [];
        if ($data['name'] === '') {
            $errors['name'] = t('form.required');
        }
        if ($data['default_price'] < 0) {
            $errors['default_price'] = t('form.required');
        }
        return $errors;
    }
}
