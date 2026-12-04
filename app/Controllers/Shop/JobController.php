<?php
/**
 * Meme Studio — JobController (M2). FR-JOB-01–05 (PRD §7.3).
 * Queue (filter by status/customer/date/job number, phone-friendly),
 * create/edit with 1+ service items (price prefilled from the shop price
 * list, editable on the job), one-tap status change (Delivered stamps
 * delivered_at), printable receipt (FR-JOB-04, browser print).
 * Money is computed in JobService, never trusted from the form.
 * Writes call TrialGuard::requireNotLocked(); queue/view/receipt stay
 * readable when locked.
 */
declare(strict_types=1);

class JobController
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
        $filters = [
            'status' => trim((string) ($_GET['status'] ?? '')),
            'customer_id' => (int) ($_GET['customer_id'] ?? 0),
            'date' => trim((string) ($_GET['date'] ?? '')),
            'q' => trim((string) ($_GET['q'] ?? '')),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $model = new Job();
        View::render('shop/jobs/queue', [
            'title' => t('job.queue'),
            'jobs' => $model->queueForShop($shopId, $filters, $perPage, ($page - 1) * $perPage),
            'total' => $model->countForShop($shopId, $filters),
            'filters' => $filters,
            'page' => $page,
            'per_page' => $perPage,
            'customers' => (new Customer())->allForShop($shopId, '', 200),
            'is_locked' => TrialGuard::isLocked(),
        ], 'shop');
    }

    public function create(): void
    {
        TrialGuard::requireNotLocked();
        $shopId = $this->shopId();
        $customerId = (int) ($_GET['customer_id'] ?? 0);
        $customer = $customerId > 0 ? (new Customer())->findForShop($customerId, $shopId) : null;
        View::render('shop/jobs/form', [
            'title' => t('job.new'),
            'job' => null,
            'items' => [],
            'customer' => $customer,
            'customers' => (new Customer())->allForShop($shopId, '', 200),
            'services' => (new Service())->allForShop($shopId, true),
            'reusable' => $customer !== null ? (new File())->reusableForCustomer($customerId, $shopId) : [],
            'errors' => [],
        ], 'shop');
    }

    public function store(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/jobs/create');
        $shopId = $this->shopId();
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $customer = $customerId > 0 ? (new Customer())->findForShop($customerId, $shopId) : null;
        $items = JobService::cleanItems($_POST['items'] ?? [], $shopId);
        $errors = [];
        if ($customer === null) {
            $errors['customer_id'] = t('form.required');
        }
        if ($items === []) {
            $errors['items'] = t('job.invalid_items');
        }
        if ($errors !== []) {
            View::render('shop/jobs/form', [
                'title' => t('job.new'),
                'job' => null,
                'items' => $items,
                'customer' => $customer,
                'customers' => (new Customer())->allForShop($shopId, '', 200),
                'services' => (new Service())->allForShop($shopId, true),
                'reusable' => $customer !== null ? (new File())->reusableForCustomer($customerId, $shopId) : [],
                'errors' => $errors,
            ], 'shop');
        }
        $totals = JobService::totals($items, (float) ($_POST['amount_paid'] ?? 0));
        $reuseIds = array_map('intval', (array) ($_POST['reuse_file_ids'] ?? []));
        $jobId = JobService::create($shopId, (int) Auth::user()['id'], [
            'customer_id' => $customerId,
            'items' => $items,
            'total' => $totals['total'],
            'paid' => $totals['paid'],
            'due' => $totals['due'],
            'delivery_note' => trim((string) ($_POST['delivery_note'] ?? '')) ?: null,
        ], $reuseIds);
        flash('success', t('job.created_msg'));
        redirect('shop/jobs/view', ['id' => $jobId]);
    }

    public function view(): void
    {
        $shopId = $this->shopId();
        $job = (new Job())->findForShop((int) ($_GET['id'] ?? 0), $shopId);
        if ($job === null) {
            flash('error', t('error.not_found'));
            redirect('shop/jobs');
        }
        View::render('shop/jobs/view', [
            'title' => $job['job_number'],
            'job' => $job,
            'items' => (new JobItem())->forJob((int) $job['id']),
            'files' => (new File())->forJob((int) $job['id'], $shopId),
            'outputs' => Database::fetchAll(
                'SELECT wo.*, f.original_name AS output_name FROM work_outputs wo
                 LEFT JOIN files f ON f.id = wo.output_file_id
                 WHERE wo.job_id = :job_id AND wo.shop_id = :shop_id
                 ORDER BY wo.created_at DESC, wo.id DESC',
                ['job_id' => (int) $job['id'], 'shop_id' => $shopId]
            ),
            'is_locked' => TrialGuard::isLocked(),
        ], 'shop');
    }

    public function edit(): void
    {
        TrialGuard::requireNotLocked();
        $shopId = $this->shopId();
        $job = (new Job())->findForShop((int) ($_GET['id'] ?? 0), $shopId);
        if ($job === null || $job['status'] === 'delivered' || $job['status'] === 'cancelled') {
            flash('error', t('error.not_found'));
            redirect('shop/jobs');
        }
        $customer = (new Customer())->findForShop((int) $job['customer_id'], $shopId);
        View::render('shop/jobs/form', [
            'title' => t('job.edit'),
            'job' => $job,
            'items' => (new JobItem())->forJob((int) $job['id']),
            'customer' => $customer,
            'customers' => (new Customer())->allForShop($shopId, '', 200),
            'services' => (new Service())->allForShop($shopId, true),
            'reusable' => [],
            'errors' => [],
        ], 'shop');
    }

    public function update(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/jobs');
        $shopId = $this->shopId();
        $id = (int) ($_POST['id'] ?? 0);
        $job = (new Job())->findForShop($id, $shopId);
        if ($job === null || $job['status'] === 'delivered' || $job['status'] === 'cancelled') {
            flash('error', t('error.not_found'));
            redirect('shop/jobs');
        }
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $customer = $customerId > 0 ? (new Customer())->findForShop($customerId, $shopId) : null;
        $items = JobService::cleanItems($_POST['items'] ?? [], $shopId);
        $errors = [];
        if ($customer === null) {
            $errors['customer_id'] = t('form.required');
        }
        if ($items === []) {
            $errors['items'] = t('job.invalid_items');
        }
        if ($errors !== []) {
            View::render('shop/jobs/form', [
                'title' => t('job.edit'),
                'job' => $job,
                'items' => $items,
                'customer' => $customer,
                'customers' => (new Customer())->allForShop($shopId, '', 200),
                'services' => (new Service())->allForShop($shopId, true),
                'reusable' => [],
                'errors' => $errors,
            ], 'shop');
        }
        $totals = JobService::totals($items, (float) ($_POST['amount_paid'] ?? 0));
        JobService::update($id, $shopId, (int) Auth::user()['id'], [
            'customer_id' => $customerId,
            'items' => $items,
            'total' => $totals['total'],
            'paid' => $totals['paid'],
            'due' => $totals['due'],
            'delivery_note' => trim((string) ($_POST['delivery_note'] ?? '')) ?: null,
        ]);
        flash('success', t('job.updated_msg'));
        redirect('shop/jobs/view', ['id' => $id]);
    }

    /** One-tap status change (FR-JOB-05). */
    public function changeStatus(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/jobs');
        $shopId = $this->shopId();
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        if (JobService::changeStatus($id, $shopId, (int) Auth::user()['id'], $status)) {
            flash('success', t('job.status_changed'));
        } else {
            flash('error', t('error.generic'));
        }
        redirect('shop/jobs/view', ['id' => $id]);
    }

    public function delete(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/jobs');
        if (JobService::delete((int) ($_POST['id'] ?? 0), $this->shopId(), (int) Auth::user()['id'])) {
            flash('success', t('job.deleted_msg'));
        } else {
            flash('error', t('error.not_found'));
        }
        redirect('shop/jobs');
    }

    /** Printable receipt (FR-JOB-04, Decision D9: browser print). */
    public function receipt(): void
    {
        $shopId = $this->shopId();
        $job = (new Job())->findForShop((int) ($_GET['id'] ?? 0), $shopId);
        if ($job === null) {
            flash('error', t('error.not_found'));
            redirect('shop/jobs');
        }
        View::render('shop/jobs/receipt', [
            'title' => t('receipt.title') . ' — ' . $job['job_number'],
            'job' => $job,
            'items' => (new JobItem())->forJob((int) $job['id']),
            'shop' => TrialGuard::shopForUser(),
        ], 'shop');
    }
}
