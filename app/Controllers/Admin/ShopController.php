<?php
/**
 * Meme Studio — Admin ShopController (M6, FR-ADMIN-02, D7, D14).
 * List/search shops, detail view, extend trial/paid period, ban / suspend /
 * reactivate (proper notice: reason required, panel notice + email, tokens
 * revoked), schedule/cancel/execute deletion (7-day notice, typed
 * confirmation, data export in the notice period). No approval step for
 * new shops — they are active on registration (D7); nothing here adds one.
 */
declare(strict_types=1);

class ShopController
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
        $q = trim($_GET['q'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $planId = (int) ($_GET['plan_id'] ?? 0);
        [$page, $perPage, $offset] = AdminService::pageParams();
        $result = AdminService::shopList($q === '' ? null : $q, $status === '' ? null : $status, $planId > 0 ? $planId : null, $perPage, $offset);
        View::render('admin/shops/list', [
            'title' => t('admin.shops'),
            'shops' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'q' => $q,
            'status' => $status,
            'plan_id' => $planId,
            'plans' => (new Plan())->all(),
        ], 'admin');
    }

    public function show(): void
    {
        $shop = AdminService::shopDetail((int) ($_GET['id'] ?? 0));
        if ($shop === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'admin');
            return;
        }
        View::render('admin/shops/detail', [
            'title' => $shop['name'],
            'shop' => $shop,
            'delete_notice_days' => SettingsService::deleteNoticeDays(),
        ], 'admin');
    }

    /** Extend a trial or a paid period. Reason is recorded in the log. */
    public function extend(): void
    {
        $id = (int) ($_POST['shop_id'] ?? 0);
        $this->checkCsrf('admin/shops/view', ['id' => $id]);
        $kind = $_POST['kind'] ?? 'trial';
        $days = (int) ($_POST['days'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        if (!in_array($kind, ['trial', 'paid'], true) || $days < 1 || $days > 3650 || $reason === '') {
            flash('error', t('admin.shop_extend_invalid'));
            redirect('admin/shops/view', ['id' => $id]);
        }
        $ok = AdminService::extendShop($id, $kind, $days, $reason, (int) $this->admin()['id']);
        flash($ok ? 'success' : 'error', $ok ? t('admin.shop_extended') : t('admin.shop_extend_failed'));
        redirect('admin/shops/view', ['id' => $id]);
    }

    /** Ban / suspend / reactivate. Reason is mandatory (proper notice). */
    public function moderate(): void
    {
        $id = (int) ($_POST['shop_id'] ?? 0);
        $this->checkCsrf('admin/shops/view', ['id' => $id]);
        $action = $_POST['action'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        if (!in_array($action, ['ban', 'suspend', 'reactivate'], true) || $reason === '') {
            flash('error', t('admin.shop_moderate_reason_required'));
            redirect('admin/shops/view', ['id' => $id]);
        }
        $ok = AdminService::moderateShop($id, $action, $reason, (int) $this->admin()['id']);
        flash($ok ? 'success' : 'error', $ok ? t('admin.shop_moderated') : t('error.generic'));
        redirect('admin/shops/view', ['id' => $id]);
    }

    /** Start the D14 deletion notice (reason required, 7-day period). */
    public function scheduleDelete(): void
    {
        $id = (int) ($_POST['shop_id'] ?? 0);
        $this->checkCsrf('admin/shops/view', ['id' => $id]);
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '') {
            flash('error', t('admin.shop_moderate_reason_required'));
            redirect('admin/shops/view', ['id' => $id]);
        }
        $scheduled = AdminService::scheduleDelete($id, $reason, (int) $this->admin()['id']);
        flash($scheduled !== null ? 'success' : 'error', $scheduled !== null ? t('admin.shop_delete_scheduled', ['date' => $scheduled]) : t('error.generic'));
        redirect('admin/shops/view', ['id' => $id]);
    }

    public function cancelDelete(): void
    {
        $id = (int) ($_POST['shop_id'] ?? 0);
        $this->checkCsrf('admin/shops/view', ['id' => $id]);
        $ok = AdminService::cancelDelete($id, (int) $this->admin()['id'], trim($_POST['reason'] ?? ''));
        flash($ok ? 'success' : 'error', $ok ? t('admin.shop_delete_cancelled') : t('error.generic'));
        redirect('admin/shops/view', ['id' => $id]);
    }

    /**
     * Execute the deletion: only after the scheduled date, only when the
     * typed confirmation matches the shop name exactly.
     */
    public function delete(): void
    {
        $id = (int) ($_POST['shop_id'] ?? 0);
        $this->checkCsrf('admin/shops/view', ['id' => $id]);
        $result = AdminService::executeDelete($id, (string) ($_POST['confirm_name'] ?? ''), (int) $this->admin()['id']);
        if ($result === 'deleted') {
            flash('success', t('admin.shop_deleted'));
            redirect('admin/shops');
        }
        $messages = [
            'not_found' => t('error.not_found'),
            'no_notice' => t('admin.shop_delete_no_notice'),
            'too_early' => t('admin.shop_delete_too_early'),
            'name_mismatch' => t('admin.shop_delete_name_mismatch'),
            'failed' => t('error.generic'),
        ];
        flash('error', $messages[$result] ?? t('error.generic'));
        redirect('admin/shops/view', ['id' => $id]);
    }

    /** Export the shop's data (CSV/ZIP) — available during the notice period (D14). */
    public function export(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $export = AdminService::exportShopData($id);
        if ($export['bytes'] === '') {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'admin');
            return;
        }
        Activity::log((int) $this->admin()['id'], 'admin.shop_export', 'shop', $id, $export['filename']);
        header('Content-Type: ' . $export['mime']);
        header('Content-Disposition: attachment; filename="' . $export['filename'] . '"');
        header('Content-Length: ' . strlen($export['bytes']));
        echo $export['bytes'];
        exit;
    }
}
