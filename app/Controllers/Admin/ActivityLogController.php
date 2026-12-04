<?php
/**
 * Meme Studio — Admin ActivityLogController (M6, FR-ADMIN-06, §6).
 * View/search the activity log; export shop + payment lists as CSV
 * spreadsheets (white-background downloads — exports are never themed).
 */
declare(strict_types=1);

class ActivityLogController
{
    private function admin(): array
    {
        return Auth::user();
    }

    public function index(): void
    {
        $q = trim($_GET['q'] ?? '');
        $action = trim($_GET['action'] ?? '');
        [$page, $perPage, $offset] = AdminService::pageParams();
        $result = AdminService::activityLog($q === '' ? null : $q, $action === '' ? null : $action, $perPage, $offset);
        $actions = array_column(Database::fetchAll('SELECT DISTINCT action FROM activity_logs ORDER BY action ASC'), 'action');
        View::render('admin/activity_log', [
            'title' => t('admin.activity_log'),
            'entries' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'q' => $q,
            'action' => $action,
            'actions' => $actions,
        ], 'admin');
    }

    /** CSV export of shops or payments (FR-ADMIN-06). */
    public function export(): void
    {
        $type = $_GET['type'] ?? 'shops';
        $q = trim($_GET['q'] ?? '');
        if ($type === 'payments') {
            $csv = AdminService::paymentsCsv(null, $q === '' ? null : $q);
            $filename = 'meme-studio-payments-' . date('Ymd') . '.csv';
            $detail = 'payments export';
        } else {
            $csv = AdminService::shopsCsv($q === '' ? null : $q, null);
            $filename = 'meme-studio-shops-' . date('Ymd') . '.csv';
            $detail = 'shops export';
        }
        Activity::log((int) $this->admin()['id'], 'admin.export_' . ($type === 'payments' ? 'payments' : 'shops'), 'export', null, $detail);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "\xEF\xBB\xBF" . $csv; // UTF-8 BOM so Excel shows Bangla correctly.
        exit;
    }
}
