<?php
/**
 * Meme Studio — LedgerController (M5). Shop ledger + reports (PRD §7.6,
 * FR-LEDGER-01–03) and job receipts (FR-JOB-04, D9).
 *
 * Read-only views (index, reports) are allow_locked: a locked shop's data
 * stays visible read-only (§10.3). Exports and the job receipt are
 * DOWNLOADS, so they are NOT allow_locked — the Router sends a locked
 * shop to the paywall instead (§10.3: downloading is blocked while locked).
 * The payment receipt (PaymentController) is the exception: it proves a
 * payment, so it stays reachable while locked.
 */
declare(strict_types=1);

class LedgerController
{
    private function shop(): array
    {
        $shop = TrialGuard::shopForUser(Auth::user());
        if ($shop === null) {
            flash('error', t('error.generic'));
            redirect('profile');
        }
        return $shop;
    }

    private function validDate(?string $value, string $fallback): string
    {
        if ($value !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }
        return $fallback;
    }

    /** Ledger: totals, dues outstanding, per-customer dues, job entries. */
    public function index(): void
    {
        $shop = $this->shop();
        $shopId = (int) $shop['id'];
        $today = date('Y-m-d');
        $from = $this->validDate($_GET['from'] ?? null, date('Y-m-01'));
        $to = $this->validDate($_GET['to'] ?? null, $today);
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $status = (string) ($_GET['status'] ?? '');
        if (!in_array($status, ['pending', 'in_progress', 'ready', 'delivered', 'cancelled'], true)) {
            $status = '';
        }
        View::render('shop/ledger/index', [
            'title' => t('ledger.title'),
            'shop' => $shop,
            'totals_all' => LedgerService::totals($shopId),
            'totals_period' => LedgerService::totals($shopId, $from, $to),
            'dues_outstanding' => LedgerService::duesOutstanding($shopId),
            'customer_dues' => LedgerService::customerDues($shopId),
            'entries' => LedgerService::entries($shopId, $from, $to, $status !== '' ? $status : null, 100),
            'from' => $from,
            'to' => $to,
            'status_filter' => $status,
        ], 'shop');
    }

    /** Daily / monthly reports on screen (FR-LEDGER-02). */
    public function reports(): void
    {
        $shop = $this->shop();
        $shopId = (int) $shop['id'];
        $period = (string) ($_GET['period'] ?? 'monthly');
        if ($period === 'daily') {
            $date = $this->validDate($_GET['date'] ?? null, date('Y-m-d'));
            $report = LedgerService::dailyReport($shopId, $date);
        } else {
            $period = 'monthly';
            $year = (int) ($_GET['year'] ?? (int) date('Y'));
            $month = (int) ($_GET['month'] ?? (int) date('m'));
            if ($year < 2000 || $year > 2100) {
                $year = (int) date('Y');
            }
            if ($month < 1 || $month > 12) {
                $month = (int) date('m');
            }
            $report = LedgerService::monthlyReport($shopId, $year, $month);
        }
        View::render('shop/ledger/reports', [
            'title' => t('ledger.reports_title'),
            'shop' => $shop,
            'period' => $period,
            'report' => $report,
            'dues_outstanding' => LedgerService::duesOutstanding($shopId),
        ], 'shop');
    }

    /** Spreadsheet export of the ledger (CSV, FR-LEDGER-02). */
    public function exportCsv(): void
    {
        $shop = $this->shop();
        $from = $this->validDate($_GET['from'] ?? null, date('Y-m-01'));
        $to = $this->validDate($_GET['to'] ?? null, date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $csv = LedgerService::exportCsv((int) $shop['id'], $from, $to);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ledger-' . $from . '-to-' . $to . '.csv"');
        echo "\xEF\xBB\xBF" . $csv; // UTF-8 BOM so Excel shows Bangla correctly.
        exit;
    }

    /** Report as PDF (FR-LEDGER-02); falls back to the on-screen report. */
    public function exportPdf(): void
    {
        $shop = $this->shop();
        $shopId = (int) $shop['id'];
        $period = (string) ($_GET['period'] ?? 'monthly');
        if ($period === 'daily') {
            $date = $this->validDate($_GET['date'] ?? null, date('Y-m-d'));
            $report = LedgerService::dailyReport($shopId, $date);
            $filename = 'report-daily-' . $date . '.pdf';
        } else {
            $year = (int) ($_GET['year'] ?? (int) date('Y'));
            $month = (int) ($_GET['month'] ?? (int) date('m'));
            if ($year < 2000 || $year > 2100) {
                $year = (int) date('Y');
            }
            if ($month < 1 || $month > 12) {
                $month = (int) date('m');
            }
            $report = LedgerService::monthlyReport($shopId, $year, $month);
            $filename = sprintf('report-monthly-%04d-%02d.pdf', $year, $month);
        }
        $bytes = ReceiptService::ledgerReportPdf($shopId, $report, (string) $shop['name']);
        if ($bytes === null) {
            flash('warning', t('receipt.pdf_unavailable'));
            redirect('shop/reports', ['period' => $period]);
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }

    /** Job receipt: PDF download or browser-print view (FR-JOB-04, D9). */
    public function jobReceipt(): void
    {
        $shop = $this->shop();
        $jobId = (int) ($_GET['job'] ?? 0);
        $format = (string) ($_GET['format'] ?? 'print');
        $job = ReceiptService::jobData((int) $shop['id'], $jobId);
        if ($job === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'shop');
            exit;
        }
        if ($format === 'pdf') {
            $bytes = ReceiptService::jobReceiptPdf((int) $shop['id'], $jobId);
            if ($bytes === null) {
                flash('warning', t('receipt.pdf_unavailable'));
                redirect('shop/ledger/receipt', ['job' => $jobId, 'format' => 'print']);
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="job-receipt-' . $job['job_number'] . '.pdf"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        }
        View::render('shop/ledger/receipt_job', [
            'title' => t('receipt.job_title'),
            'shop' => $shop,
            'job' => $job,
            'receipt_html' => ReceiptService::jobReceiptHtml((int) $shop['id'], $jobId),
        ], 'shop');
    }
}
