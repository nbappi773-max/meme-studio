<?php
/**
 * Meme Studio — ReceiptService (M5). Simple PDF + browser-print receipts
 * (PRD D9, FR-JOB-04, FR-PAY-04).
 *
 * Two receipts:
 *  - Job receipt: shop name, items, total, paid, due (FR-JOB-04).
 *  - Payment receipt: plan, duration, amount, method, transaction ID,
 *    verified date (FR-PAY-04 — downloadable invoice/receipt for a
 *    confirmed payment).
 * Print/PDF output is ALWAYS white background, dark text — never themed
 * (PRD §16.2 / FR-PROFILE-04). PDF goes through M1 PdfService (TCPDF);
 * when TCPDF is absent the *Pdf() methods return null and the controller
 * falls back to the browser-print view.
 * Every method re-checks shop ownership: a shop can only receipt its own
 * jobs and payments (ARCH §4).
 */
declare(strict_types=1);

class ReceiptService
{
    /** Job + items + customer, shop-scoped. Null when not found / not yours. */
    public static function jobData(int $shopId, int $jobId): ?array
    {
        $job = Database::fetchOne(
            'SELECT j.*, c.name AS customer_name, c.mobile AS customer_mobile, c.address AS customer_address
             FROM jobs j JOIN customers c ON c.id = j.customer_id
             WHERE j.id = :id AND j.shop_id = :shop_id',
            ['id' => $jobId, 'shop_id' => $shopId]
        );
        if ($job === null) {
            return null;
        }
        $job['items'] = Database::fetchAll(
            'SELECT * FROM job_items WHERE job_id = :job_id ORDER BY id ASC',
            ['job_id' => $jobId]
        );
        $job['shop'] = (new Shop())->find($shopId);
        return $job;
    }

    /** Payment + plan + method, shop-scoped. Null when not found / not yours. */
    public static function paymentData(int $shopId, int $paymentId): ?array
    {
        $payment = Database::fetchOne(
            'SELECT p.*, pl.name_en AS plan_name_en, pl.name_bn AS plan_name_bn
             FROM payments p LEFT JOIN plans pl ON pl.id = p.plan_id
             WHERE p.id = :id AND p.shop_id = :shop_id',
            ['id' => $paymentId, 'shop_id' => $shopId]
        );
        if ($payment === null) {
            return null;
        }
        $payment['shop'] = (new Shop())->find($shopId);
        return $payment;
    }

    /** HTML for a job receipt (white bg, dark text — print-ready). */
    public static function jobReceiptHtml(int $shopId, int $jobId): ?string
    {
        $job = self::jobData($shopId, $jobId);
        if ($job === null) {
            return null;
        }
        $shop = $job['shop'];
        $rows = '';
        foreach ($job['items'] as $item) {
            $rows .= '<tr><td>' . esc($item['service_name']) . '</td>'
                . '<td>' . esc((string) $item['quantity']) . '</td>'
                . '<td>' . esc(money($item['unit_price'])) . '</td>'
                . '<td>' . esc(money($item['line_total'])) . '</td></tr>';
        }
        if ($rows === '') {
            $rows = '<tr><td colspan="4">' . esc(t('receipt.no_items')) . '</td></tr>';
        }
        return '<h1 style="font-size:20px;margin:0 0 4px 0;">' . esc($shop['name'] ?? t('app.name')) . '</h1>'
            . '<p style="margin:0 0 2px 0;">' . esc($shop['address'] ?? '') . ' ' . esc($shop['phone'] ?? '') . '</p>'
            . '<h2 style="font-size:16px;margin:14px 0 6px 0;">' . esc(t('receipt.job_title')) . ' — ' . esc($job['job_number']) . '</h2>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('receipt.customer')) . ': ' . esc($job['customer_name']) . ' (' . esc($job['customer_mobile']) . ')</p>'
            . '<p style="margin:0 0 10px 0;">' . esc(t('receipt.date')) . ': ' . esc(format_date($job['created_at'], 'd M Y')) . ' | ' . esc(t('receipt.status')) . ': ' . esc($job['status']) . '</p>'
            . '<table width="100%" cellpadding="6" cellspacing="0" border="1">'
            . '<tr><th>' . esc(t('receipt.item')) . '</th><th>' . esc(t('receipt.qty')) . '</th><th>' . esc(t('receipt.price')) . '</th><th>' . esc(t('receipt.amount')) . '</th></tr>'
            . $rows
            . '</table>'
            . '<p style="margin:10px 0 2px 0;">' . esc(t('receipt.total')) . ': <b>' . esc(money($job['total'])) . '</b></p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('receipt.paid')) . ': ' . esc(money($job['amount_paid'])) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('receipt.due')) . ': <b>' . esc(money($job['amount_due'])) . '</b></p>'
            . ($job['delivery_note'] !== null && $job['delivery_note'] !== ''
                ? '<p style="margin:8px 0 0 0;">' . esc($job['delivery_note']) . '</p>' : '')
            . '<p style="margin:14px 0 0 0;font-size:12px;">' . esc(t('receipt.thanks')) . '</p>';
    }

    /** HTML for a payment (subscription) receipt. */
    public static function paymentReceiptHtml(int $shopId, int $paymentId): ?string
    {
        $payment = self::paymentData($shopId, $paymentId);
        if ($payment === null) {
            return null;
        }
        $shop = $payment['shop'];
        $planName = current_locale() === 'bn' ? (string) $payment['plan_name_bn'] : (string) $payment['plan_name_en'];
        $duration = ((string) $payment['duration'] === '1yr') ? t('billing.duration_1yr') : t('billing.duration_6mo');
        return '<h1 style="font-size:20px;margin:0 0 4px 0;">' . esc($shop['name'] ?? t('app.name')) . '</h1>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('app.name')) . ' — ' . esc(t('receipt.payment_title')) . '</p>'
            . '<h2 style="font-size:16px;margin:14px 0 6px 0;">' . esc(t('receipt.payment_title')) . ' #' . esc((string) $payment['id']) . '</h2>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('billing.plan')) . ': ' . esc($planName) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('billing.duration')) . ': ' . esc($duration) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('billing.amount')) . ': <b>' . esc(money($payment['amount'])) . '</b></p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('billing.method')) . ': ' . esc((string) ($payment['method_name'] ?? '')) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('billing.sender_number')) . ': ' . esc($payment['sender_number']) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('billing.txn_id')) . ': ' . esc($payment['transaction_id']) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('billing.status')) . ': ' . esc($payment['status']) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('receipt.submitted_at')) . ': ' . esc(format_date($payment['created_at'])) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('receipt.verified_at')) . ': ' . esc(format_date($payment['verified_at'])) . '</p>'
            . '<p style="margin:14px 0 0 0;font-size:12px;">' . esc(t('receipt.thanks')) . '</p>';
    }

    /** HTML for a ledger/report export (white bg, dark text). */
    public static function ledgerReportHtml(int $shopId, array $report, string $shopName): string
    {
        $title = $report['period'] === 'daily'
            ? t('ledger.report_daily_title', ['date' => $report['date']])
            : t('ledger.report_monthly_title', ['year' => $report['year'], 'month' => $report['month']]);
        $rows = '';
        foreach ($report['top_services'] as $service) {
            $rows .= '<tr><td>' . esc($service['service_name']) . '</td>'
                . '<td>' . esc((string) $service['times']) . '</td>'
                . '<td>' . esc(money($service['revenue'])) . '</td></tr>';
        }
        if ($rows === '') {
            $rows = '<tr><td colspan="3">' . esc(t('ledger.no_data')) . '</td></tr>';
        }
        return '<h1 style="font-size:20px;margin:0 0 4px 0;">' . esc($shopName) . '</h1>'
            . '<h2 style="font-size:16px;margin:0 0 10px 0;">' . esc($title) . '</h2>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('ledger.jobs')) . ': ' . esc((string) $report['jobs']) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('ledger.charged')) . ': ' . esc(money($report['charged'])) . '</p>'
            . '<p style="margin:0 0 2px 0;">' . esc(t('ledger.income')) . ': <b>' . esc(money($report['income'])) . '</b></p>'
            . '<p style="margin:0 0 10px 0;">' . esc(t('ledger.dues_outstanding')) . ': <b>' . esc(money($report['dues_outstanding'])) . '</b></p>'
            . '<table width="100%" cellpadding="6" cellspacing="0" border="1">'
            . '<tr><th>' . esc(t('ledger.service')) . '</th><th>' . esc(t('ledger.times')) . '</th><th>' . esc(t('ledger.revenue')) . '</th></tr>'
            . $rows . '</table>';
    }

    /** Job receipt as PDF bytes, or null when TCPDF is unavailable. */
    public static function jobReceiptPdf(int $shopId, int $jobId): ?string
    {
        $html = self::jobReceiptHtml($shopId, $jobId);
        return $html === null ? null : PdfService::htmlToPdf($html, t('receipt.job_title'));
    }

    /** Payment receipt as PDF bytes, or null when TCPDF is unavailable. */
    public static function paymentReceiptPdf(int $shopId, int $paymentId): ?string
    {
        $html = self::paymentReceiptHtml($shopId, $paymentId);
        return $html === null ? null : PdfService::htmlToPdf($html, t('receipt.payment_title'));
    }

    /** Ledger/report as PDF bytes, or null when TCPDF is unavailable. */
    public static function ledgerReportPdf(int $shopId, array $report, string $shopName): ?string
    {
        return PdfService::htmlToPdf(self::ledgerReportHtml($shopId, $report, $shopName), t('ledger.reports_title'));
    }
}
