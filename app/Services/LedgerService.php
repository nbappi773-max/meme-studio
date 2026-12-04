<?php
/**
 * Meme Studio — LedgerService (M5). Shop billing ledger and reports
 * (PRD §7.6, FR-LEDGER-01–03).
 *
 * The ledger is COMPUTED from jobs + job_items — there is no separate
 * ledger table, so it can never drift from the jobs themselves. Every
 * job feeds it automatically (FR-LEDGER-01); a due stays visible on the
 * customer record until it is paid, because the due is read live from
 * jobs.amount_due (FR-CUST-07).
 *
 * Definitions (M5 choices, recorded here because the PRD does not pin
 * them down — see the milestone report):
 *  - Cancelled jobs are EXCLUDED from all money totals and job counts
 *    (a cancelled job is void; it charged nothing). They are counted
 *    separately in reports as cancelled_count.
 *  - "Income" for a day/month = SUM(amount_paid) of jobs CREATED in that
 *    period. jobs has no payment date, so a later part-payment on an old
 *    job is attributed to the job's creation day. This is the only
 *    definition computable from the M1 schema.
 *  - "Dues outstanding" = SUM(amount_due) over all non-cancelled jobs,
 *    regardless of date — a due never ages out until paid.
 *  - "Top services" rank by revenue (SUM line_total) from job_items,
 *    using the service_name snapshot (survives rename/delete).
 *  - The ledger is the shop's internal counter record only; the MVP
 *    collects NO online payments from the shop's customers (FR-LEDGER-03).
 *    amount_paid here is cash/counter money the shop recorded on the job.
 */
declare(strict_types=1);

class LedgerService
{
    /** Money totals for a shop, optionally within a date range (inclusive). */
    public static function totals(int $shopId, ?string $from = null, ?string $to = null): array
    {
        $where = "shop_id = :shop_id AND status <> 'cancelled'";
        $params = ['shop_id' => $shopId];
        if ($from !== null) {
            $where .= ' AND DATE(created_at) >= :from';
            $params['from'] = $from;
        }
        if ($to !== null) {
            $where .= ' AND DATE(created_at) <= :to';
            $params['to'] = $to;
        }
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS jobs,
                    COALESCE(SUM(total), 0) AS charged,
                    COALESCE(SUM(amount_paid), 0) AS paid,
                    COALESCE(SUM(amount_due), 0) AS due
             FROM jobs WHERE ' . $where,
            $params
        );
        return [
            'jobs' => (int) ($row['jobs'] ?? 0),
            'charged' => (float) ($row['charged'] ?? 0),
            'paid' => (float) ($row['paid'] ?? 0),
            'due' => (float) ($row['due'] ?? 0),
        ];
    }

    /** Jobs for the ledger list, newest first, with customer names. */
    public static function entries(int $shopId, ?string $from = null, ?string $to = null, ?string $status = null, int $limit = 100): array
    {
        $where = 'j.shop_id = :shop_id';
        $params = ['shop_id' => $shopId];
        if ($from !== null) {
            $where .= ' AND DATE(j.created_at) >= :from';
            $params['from'] = $from;
        }
        if ($to !== null) {
            $where .= ' AND DATE(j.created_at) <= :to';
            $params['to'] = $to;
        }
        if ($status !== null && $status !== '') {
            $where .= ' AND j.status = :status';
            $params['status'] = $status;
        }
        return Database::fetchAll(
            'SELECT j.*, c.name AS customer_name, c.mobile AS customer_mobile
             FROM jobs j JOIN customers c ON c.id = j.customer_id
             WHERE ' . $where . ' ORDER BY j.created_at DESC, j.id DESC
             LIMIT ' . max(1, (int) $limit),
            $params
        );
    }

    /**
     * Customers with an outstanding due (FR-LEDGER-01 / FR-CUST-07).
     * A customer disappears from this list the moment their due hits 0.
     */
    public static function customerDues(int $shopId): array
    {
        return Database::fetchAll(
            "SELECT c.id AS customer_id, c.name, c.mobile,
                    COUNT(j.id) AS jobs, COALESCE(SUM(j.amount_due), 0) AS due,
                    MAX(j.created_at) AS last_job_at
             FROM customers c
             JOIN jobs j ON j.customer_id = c.id AND j.shop_id = :shop_id
             WHERE c.shop_id = :shop_id AND j.status <> 'cancelled'
             GROUP BY c.id, c.name, c.mobile
             HAVING due > 0 ORDER BY due DESC, last_job_at DESC",
            ['shop_id' => $shopId]
        );
    }

    /** Daily report for one date (FR-LEDGER-02). */
    public static function dailyReport(int $shopId, string $date): array
    {
        $totals = self::totals($shopId, $date, $date);
        $byStatus = Database::fetchAll(
            'SELECT status, COUNT(*) AS c FROM jobs
             WHERE shop_id = :shop_id AND DATE(created_at) = :date GROUP BY status',
            ['shop_id' => $shopId, 'date' => $date]
        );
        $counts = ['pending' => 0, 'in_progress' => 0, 'ready' => 0, 'delivered' => 0, 'cancelled' => 0];
        foreach ($byStatus as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }
        return [
            'period' => 'daily',
            'date' => $date,
            'from' => $date,
            'to' => $date,
            'jobs' => $totals['jobs'],
            'charged' => $totals['charged'],
            'income' => $totals['paid'],
            'due' => $totals['due'],
            'dues_outstanding' => self::duesOutstanding($shopId),
            'by_status' => $counts,
            'top_services' => self::topServices($shopId, $date, $date),
        ];
    }

    /** Monthly report: totals + per-day breakdown + top services (FR-LEDGER-02). */
    public static function monthlyReport(int $shopId, int $year, int $month): array
    {
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));
        $totals = self::totals($shopId, $from, $to);
        $byDay = Database::fetchAll(
            'SELECT DATE(created_at) AS d, COUNT(*) AS jobs,
                    COALESCE(SUM(total), 0) AS charged, COALESCE(SUM(amount_paid), 0) AS income
             FROM jobs WHERE shop_id = :shop_id AND status <> :cancelled
               AND DATE(created_at) BETWEEN :from AND :to
             GROUP BY DATE(created_at) ORDER BY d ASC',
            ['shop_id' => $shopId, 'cancelled' => 'cancelled', 'from' => $from, 'to' => $to]
        );
        $byStatus = Database::fetchAll(
            'SELECT status, COUNT(*) AS c FROM jobs
             WHERE shop_id = :shop_id AND DATE(created_at) BETWEEN :from AND :to GROUP BY status',
            ['shop_id' => $shopId, 'from' => $from, 'to' => $to]
        );
        $counts = ['pending' => 0, 'in_progress' => 0, 'ready' => 0, 'delivered' => 0, 'cancelled' => 0];
        foreach ($byStatus as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }
        return [
            'period' => 'monthly',
            'year' => $year,
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'jobs' => $totals['jobs'],
            'charged' => $totals['charged'],
            'income' => $totals['paid'],
            'due' => $totals['due'],
            'dues_outstanding' => self::duesOutstanding($shopId),
            'by_status' => $counts,
            'by_day' => $byDay,
            'top_services' => self::topServices($shopId, $from, $to),
        ];
    }

    /** Total dues outstanding right now (all dates, non-cancelled jobs). */
    public static function duesOutstanding(int $shopId): float
    {
        $row = Database::fetchOne(
            "SELECT COALESCE(SUM(amount_due), 0) AS due FROM jobs
             WHERE shop_id = :shop_id AND status <> 'cancelled'",
            ['shop_id' => $shopId]
        );
        return (float) ($row['due'] ?? 0);
    }

    /** Top services by revenue in a period (FR-LEDGER-02). */
    public static function topServices(int $shopId, ?string $from, ?string $to, int $limit = 10): array
    {
        $where = 'j.shop_id = :shop_id AND j.status <> :cancelled';
        $params = ['shop_id' => $shopId, 'cancelled' => 'cancelled'];
        if ($from !== null) {
            $where .= ' AND DATE(j.created_at) >= :from';
            $params['from'] = $from;
        }
        if ($to !== null) {
            $where .= ' AND DATE(j.created_at) <= :to';
            $params['to'] = $to;
        }
        return Database::fetchAll(
            'SELECT ji.service_name, COUNT(*) AS times,
                    COALESCE(SUM(ji.quantity), 0) AS quantity,
                    COALESCE(SUM(ji.line_total), 0) AS revenue
             FROM job_items ji JOIN jobs j ON j.id = ji.job_id
             WHERE ' . $where . '
             GROUP BY ji.service_name ORDER BY revenue DESC, times DESC
             LIMIT ' . max(1, (int) $limit),
            $params
        );
    }

    /**
     * Spreadsheet export (CSV) of the ledger in a period: one row per job
     * plus a totals row. Returned as a string; the controller streams it
     * with a .csv filename (FR-LEDGER-02).
     */
    public static function exportCsv(int $shopId, ?string $from, ?string $to): string
    {
        $rows = self::entries($shopId, $from, $to, null, 5000);
        $totals = self::totals($shopId, $from, $to);
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Job No', 'Date', 'Customer', 'Mobile', 'Status', 'Total', 'Paid', 'Due']);
        foreach ($rows as $row) {
            fputcsv($out, [
                $row['job_number'],
                $row['created_at'],
                $row['customer_name'],
                $row['customer_mobile'],
                $row['status'],
                number_format((float) $row['total'], 2, '.', ''),
                number_format((float) $row['amount_paid'], 2, '.', ''),
                number_format((float) $row['amount_due'], 2, '.', ''),
            ]);
        }
        fputcsv($out, []);
        fputcsv($out, [
            'TOTAL', '', '', '',
            $totals['jobs'] . ' jobs',
            number_format($totals['charged'], 2, '.', ''),
            number_format($totals['paid'], 2, '.', ''),
            number_format($totals['due'], 2, '.', ''),
        ]);
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return $csv === false ? '' : $csv;
    }
}
