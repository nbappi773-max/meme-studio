<?php
/**
 * Meme Studio — Admin ReportController (M6).
 * Platform reports: shops by plan/status, revenue by period/method,
 * trial conversion (trial -> paid), payments by status. Failed mail is
 * visible on its own screen (FR-MAIL-03) with recipient + error, so a
 * broken SMTP setup is spotted early.
 */
declare(strict_types=1);

class ReportController
{
    public function index(): void
    {
        $to = AdminService::validDate($_GET['to'] ?? null) ?? date('Y-m-d');
        $from = AdminService::validDate($_GET['from'] ?? null) ?? date('Y-m-d', strtotime($to . ' -29 days'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        View::render('admin/reports', [
            'title' => t('admin.reports'),
            'from' => $from,
            'to' => $to,
            'shops_by_plan' => AdminService::shopsByPlanStatus(),
            'revenue_by_period' => AdminService::revenueByPeriod($from, $to),
            'revenue_by_method' => AdminService::revenueByMethod($from, $to),
            'trial_conversion' => AdminService::trialConversion($from, $to),
            'payments_by_status' => AdminService::paymentsByStatus($from, $to),
        ], 'admin');
    }

    /** Failed (and sent) mail, with recipient + error (FR-MAIL-03). */
    public function mailLogs(): void
    {
        $status = trim($_GET['status'] ?? 'error');
        [$page, $perPage, $offset] = AdminService::pageParams();
        $result = AdminService::mailLogs($status, $perPage, $offset);
        View::render('admin/reports/mail_logs', [
            'title' => t('admin.mail_logs'),
            'logs' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'status' => $status,
        ], 'admin');
    }
}
