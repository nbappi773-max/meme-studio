<?php
/**
 * Meme Studio — Admin PaymentController (M6, FR-ADMIN-04, FR-PAY-03).
 * M7 NOTE: class renamed AdminPaymentController — the Shop panel has its
 * own PaymentController (M5 manual-payment flow) and both lived in the
 * global namespace, so loading both route files declared the same class
 * twice (PHP fatal). File name unchanged; only the class name changed.
 * Queue UI only: the money logic lives in M5's PaymentService.
 *   PaymentService::confirm($paymentId, $adminId) — activates/extends the
 *     subscription, sends the confirmation email + notice, logs activity.
 *   PaymentService::reject($paymentId, $adminId, $reason) — reason
 *     required, notifies the shop panel + email.
 *   PaymentService::pendingQueue() — queue rows.
 * This controller flags duplicate transaction IDs BEFORE confirm
 * (AdminService::duplicateTxnInfo) and never activates a subscription
 * itself. If PaymentService is not installed yet (M5 still building),
 * confirm/reject fail loudly with an honest message instead of a
 * half-done activation — see CORE-GAP note in the milestone report.
 */
declare(strict_types=1);

class AdminPaymentController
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

    /** Queue: pending first by default, filterable by status + search. */
    public function index(): void
    {
        $status = trim($_GET['status'] ?? 'pending');
        $q = trim($_GET['q'] ?? '');
        [$page, $perPage, $offset] = AdminService::pageParams();
        $result = AdminService::paymentList($status, $q === '' ? null : $q, $perPage, $offset);
        $rows = $result['rows'];
        foreach ($rows as &$row) {
            $row['duplicate'] = AdminService::duplicateTxnInfo((string) $row['transaction_id'], (int) $row['id']);
        }
        unset($row);
        View::render('admin/payments/queue', [
            'title' => t('admin.payments'),
            'payments' => $rows,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'status' => $status,
            'q' => $q,
            'pending_count' => (int) (Database::fetchOne("SELECT COUNT(*) AS c FROM payments WHERE status = 'pending'")['c'] ?? 0),
        ], 'admin');
    }

    /** One submission: full context + duplicate warning before confirm. */
    public function show(): void
    {
        $payment = AdminService::paymentDetail((int) ($_GET['id'] ?? 0));
        if ($payment === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'admin');
            return;
        }
        $payment['duplicate'] = $payment['duplicates']; // queue table uses the singular key
        View::render('admin/payments/queue', [
            'title' => t('admin.payment_detail'),
            'payments' => [$payment],
            'total' => 1,
            'page' => 1,
            'per_page' => 25,
            'status' => $payment['status'],
            'q' => '',
            'pending_count' => 0,
            'detail' => $payment,
        ], 'admin');
    }

    public function confirm(): void
    {
        $id = (int) ($_POST['payment_id'] ?? 0);
        $this->checkCsrf('admin/payments/view', ['id' => $id]);
        if (!class_exists('PaymentService')) {
            flash('error', t('admin.payments_service_missing'));
            redirect('admin/payments/view', ['id' => $id]);
        }
        PaymentService::confirm($id, (int) $this->admin()['id']);
        flash('success', t('admin.payment_confirmed'));
        redirect('admin/payments');
    }

    /** Reject: reason is mandatory; PaymentService notifies shop + email. */
    public function reject(): void
    {
        $id = (int) ($_POST['payment_id'] ?? 0);
        $this->checkCsrf('admin/payments/view', ['id' => $id]);
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '') {
            flash('error', t('admin.payment_reject_reason_required'));
            redirect('admin/payments/view', ['id' => $id]);
        }
        if (!class_exists('PaymentService')) {
            flash('error', t('admin.payments_service_missing'));
            redirect('admin/payments/view', ['id' => $id]);
        }
        PaymentService::reject($id, (int) $this->admin()['id'], $reason);
        flash('success', t('admin.payment_rejected'));
        redirect('admin/payments');
    }

    /** History: every submission, any status, rejected ones stay visible. */
    public function history(): void
    {
        $status = trim($_GET['status'] ?? 'all');
        $q = trim($_GET['q'] ?? '');
        [$page, $perPage, $offset] = AdminService::pageParams();
        $result = AdminService::paymentList($status === 'all' ? null : $status, $q === '' ? null : $q, $perPage, $offset);
        View::render('admin/payments/history', [
            'title' => t('admin.payment_history'),
            'payments' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'status' => $status,
            'q' => $q,
        ], 'admin');
    }
}
