<?php
/**
 * Meme Studio — Admin DashboardController (M6, FR-ADMIN-01).
 * M7 NOTE: class renamed AdminDashboardController — the Shop panel has its
 * own DashboardController and both lived in the global namespace, so
 * loading both route files declared the same class twice (PHP fatal).
 * The file name is unchanged; only the class name changed.
 * Platform totals, revenue for the chosen period, payments awaiting
 * confirmation (linked to the queue), newest signups.
 */
declare(strict_types=1);

class AdminDashboardController
{
    public function index(): void
    {
        $to = AdminService::validDate($_GET['to'] ?? null) ?? date('Y-m-d');
        $from = AdminService::validDate($_GET['from'] ?? null) ?? date('Y-m-d', strtotime($to . ' -29 days'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        View::render('admin/dashboard', [
            'title' => t('admin.dashboard'),
            'from' => $from,
            'to' => $to,
            'stats' => AdminService::dashboardStats($from, $to),
            'newest' => AdminService::newestShops(8),
            'pending' => AdminService::paymentList('pending', null, 5, 0)['rows'],
        ], 'admin');
    }
}
