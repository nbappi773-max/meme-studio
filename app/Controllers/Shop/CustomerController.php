<?php
/**
 * Meme Studio — CustomerController (M2). FR-CUST-01–08 (PRD §7.2).
 * List/search (partial name OR mobile, with last job + last visit),
 * add/edit/delete, and the customer workspace: details, full job history,
 * all files, all tool outputs grouped by type, outstanding due, one-tap
 * new job reusing saved photos/signatures, re-download/re-print of outputs.
 * Writes call TrialGuard::requireNotLocked(); reads stay open when locked.
 */
declare(strict_types=1);

class CustomerController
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
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $model = new Customer();
        View::render('shop/customers/list', [
            'title' => t('cust.title'),
            'customers' => $model->allForShop($shopId, $q, $perPage, ($page - 1) * $perPage),
            'total' => $model->countForShop($shopId, $q),
            'q' => $q,
            'page' => $page,
            'per_page' => $perPage,
            'is_locked' => TrialGuard::isLocked(),
        ], 'shop');
    }

    public function create(): void
    {
        TrialGuard::requireNotLocked();
        View::render('shop/customers/form', [
            'title' => t('cust.add'),
            'customer' => null,
            'errors' => [],
            'duplicate' => null,
            'input' => ['name' => '', 'mobile' => '', 'address' => '', 'note' => ''],
        ], 'shop');
    }

    public function store(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/customers/create');
        $shopId = $this->shopId();
        $input = $_POST;
        $errors = CustomerService::validate($input);
        if ($errors !== []) {
            keep_old_input(CustomerService::clean($input));
            View::render('shop/customers/form', [
                'title' => t('cust.add'),
                'customer' => null,
                'errors' => $errors,
                'duplicate' => null,
                'input' => CustomerService::clean($input),
            ], 'shop');
        }
        $confirmed = !empty($_POST['duplicate_confirmed']);
        $result = CustomerService::create($shopId, (int) Auth::user()['id'], $input, $confirmed);
        if (isset($result['duplicate'])) {
            // FR-CUST-03: warn before saving a duplicate mobile.
            keep_old_input(CustomerService::clean($input));
            View::render('shop/customers/form', [
                'title' => t('cust.add'),
                'customer' => null,
                'errors' => [],
                'duplicate' => $result['duplicate'],
                'input' => CustomerService::clean($input),
            ], 'shop');
        }
        clear_old_input();
        flash('success', t('cust.created'));
        redirect('shop/customers/view', ['id' => $result['id']]);
    }

    public function edit(): void
    {
        TrialGuard::requireNotLocked();
        $shopId = $this->shopId();
        $customer = (new Customer())->findForShop((int) ($_GET['id'] ?? 0), $shopId);
        if ($customer === null) {
            flash('error', t('error.not_found'));
            redirect('shop/customers');
        }
        View::render('shop/customers/form', [
            'title' => t('cust.edit'),
            'customer' => $customer,
            'errors' => [],
            'duplicate' => null,
            'input' => $customer,
        ], 'shop');
    }

    public function update(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/customers');
        $shopId = $this->shopId();
        $id = (int) ($_POST['id'] ?? 0);
        $customer = (new Customer())->findForShop($id, $shopId);
        if ($customer === null) {
            flash('error', t('error.not_found'));
            redirect('shop/customers');
        }
        $errors = CustomerService::validate($_POST);
        if ($errors !== []) {
            keep_old_input(CustomerService::clean($_POST));
            View::render('shop/customers/form', [
                'title' => t('cust.edit'),
                'customer' => $customer,
                'errors' => $errors,
                'duplicate' => null,
                'input' => CustomerService::clean($_POST),
            ], 'shop');
        }
        CustomerService::update($id, $shopId, (int) Auth::user()['id'], $_POST);
        clear_old_input();
        flash('success', t('cust.updated'));
        redirect('shop/customers/view', ['id' => $id]);
    }

    /** Customer workspace (FR-CUST-02/05/07). Read-only when locked. */
    public function workspace(): void
    {
        $shopId = $this->shopId();
        $customer = (new Customer())->findForShop((int) ($_GET['id'] ?? 0), $shopId);
        if ($customer === null) {
            flash('error', t('error.not_found'));
            redirect('shop/customers');
        }
        $customerId = (int) $customer['id'];
        View::render('shop/customers/workspace', [
            'title' => $customer['name'],
            'customer' => $customer,
            'jobs' => (new Job())->forCustomer($customerId, $shopId),
            'files' => (new File())->forCustomer($customerId, $shopId),
            'outputs' => CustomerService::groupedOutputs($shopId, $customerId),
            'outstanding_due' => (new Customer())->outstandingDue($customerId, $shopId),
            'reusable' => (new File())->reusableForCustomer($customerId, $shopId),
            'is_locked' => TrialGuard::isLocked(),
        ], 'shop');
    }

    public function delete(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/customers');
        $shopId = $this->shopId();
        if (CustomerService::delete((int) ($_POST['id'] ?? 0), $shopId, (int) Auth::user()['id'])) {
            flash('success', t('cust.deleted'));
        } else {
            flash('error', t('error.not_found'));
        }
        redirect('shop/customers');
    }
}
