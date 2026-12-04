<?php
/**
 * Meme Studio — Admin PlanController (M6, FR-ADMIN-03, FR-CFG-02, D3/D15).
 * Create/edit tiers: both duration prices, all limits, feature switches.
 * Deactivating a plan never breaks shops already on it (AdminService::
 * setPlanActive only flips the flag; subscriptions are untouched).
 * The 1-year price defaults to 2 x 6-month minus the Admin discount when
 * the Admin leaves it blank — the stored value is what the shop pays.
 */
declare(strict_types=1);

class PlanController
{
    private function admin(): array
    {
        return Auth::user();
    }

    private function checkCsrf(string $backTo, array $query = []): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect($backTo, $query);
        }
    }

    public function index(): void
    {
        View::render('admin/plans/list', [
            'title' => t('admin.plans'),
            'plans' => (new Plan())->all(),
            'shops_per_plan' => $this->shopCounts(),
        ], 'admin');
    }

    private function shopCounts(): array
    {
        $counts = [];
        foreach (Database::fetchAll('SELECT current_plan_id, COUNT(*) AS c FROM shops WHERE current_plan_id IS NOT NULL GROUP BY current_plan_id') as $row) {
            $counts[(int) $row['current_plan_id']] = (int) $row['c'];
        }
        return $counts;
    }

    public function create(): void
    {
        View::render('admin/plans/form', [
            'title' => t('admin.plan_create'),
            'plan' => null,
            'discount' => SettingsService::oneYearDiscountPercent(),
        ], 'admin');
    }

    public function store(): void
    {
        $this->checkCsrf('admin/plans/create');
        $data = $this->validatedPlan(null);
        if ($data === null) {
            redirect('admin/plans/create');
        }
        $id = AdminService::createPlan($data, (int) $this->admin()['id']);
        flash('success', t('admin.plan_saved'));
        redirect('admin/plans/edit', ['id' => $id]);
    }

    public function edit(): void
    {
        $plan = (new Plan())->find((int) ($_GET['id'] ?? 0));
        if ($plan === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'admin');
            return;
        }
        View::render('admin/plans/form', [
            'title' => $plan['name_en'],
            'plan' => $plan,
            'discount' => SettingsService::oneYearDiscountPercent(),
        ], 'admin');
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->checkCsrf('admin/plans/edit', ['id' => $id]);
        $data = $this->validatedPlan($id);
        if ($data === null) {
            redirect('admin/plans/edit', ['id' => $id]);
        }
        // Slug is immutable after creation (it is the plan's identity in
        // seeds, registry plans JSON and exports) — drop it on update.
        unset($data['slug']);
        AdminService::updatePlan($id, $data, (int) $this->admin()['id']);
        flash('success', t('admin.plan_saved'));
        redirect('admin/plans');
    }

    public function toggle(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->checkCsrf('admin/plans');
        $plan = (new Plan())->find($id);
        if ($plan === null) {
            flash('error', t('error.not_found'));
            redirect('admin/plans');
        }
        AdminService::setPlanActive($id, (int) $plan['is_active'] !== 1, (int) $this->admin()['id']);
        flash('success', t('admin.plan_saved'));
        redirect('admin/plans');
    }

    /**
     * Validate plan input. Returns the DB row array or null (flashes the
     * error and keeps input). Limits: 0 = unlimited for jobs/customers
     * (schema comment); max_staff 0 is NOT unlimited — at least 1 staff.
     */
    private function validatedPlan(?int $id): ?array
    {
        $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $nameBn = trim((string) ($_POST['name_bn'] ?? ''));
        $price6 = (float) ($_POST['price_6mo'] ?? 0);
        $price1 = $_POST['price_1yr'] ?? '';
        $discount = max(0, min(100, (int) ($_POST['discount_percent'] ?? SettingsService::oneYearDiscountPercent())));
        if ($nameEn === '' || $nameBn === '' || $price6 < 0) {
            flash('error', t('admin.plan_invalid'));
            return null;
        }
        if ($id === null) {
            if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,49}$/', $slug) || (new Plan())->findBySlug($slug) !== null) {
                flash('error', t('admin.plan_slug_invalid'));
                return null;
            }
        }
        $price1yr = $price1 === '' || $price1 === null
            ? Plan::yearlyPriceFrom($price6, $discount)
            : max(0.0, (float) $price1);
        $features = [
            'pdf_suite' => isset($_POST['feature_pdf_suite']),
            'bijoy' => isset($_POST['feature_bijoy']),
            'bulk' => isset($_POST['feature_bulk']),
            'ocr' => isset($_POST['feature_ocr']),
            'templates' => isset($_POST['feature_templates']),
        ];
        return [
            'slug' => $slug,
            'name_en' => $nameEn,
            'name_bn' => $nameBn,
            'price_6mo' => $price6,
            'price_1yr' => $price1yr,
            'discount_percent' => $discount,
            'max_staff' => max(1, (int) ($_POST['max_staff'] ?? 1)),
            'max_storage_gb' => max(0.0, (float) ($_POST['max_storage_gb'] ?? 1)),
            'max_jobs_per_month' => max(0, (int) ($_POST['max_jobs_per_month'] ?? 0)),
            'max_customers' => max(0, (int) ($_POST['max_customers'] ?? 0)),
            'features' => json_encode($features),
            'support_level' => trim((string) ($_POST['support_level'] ?? 'standard')),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'display_order' => max(0, (int) ($_POST['display_order'] ?? 0)),
        ];
    }
}
