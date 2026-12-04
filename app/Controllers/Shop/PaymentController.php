<?php
/**
 * Meme Studio — PaymentController (M5). Manual payment flow (PRD §10.4,
 * FR-PAY-01/02/03, D5). No gateway, no automated checkout.
 *
 * Steps: choose plan + duration (BillingController::subscribe) -> choose an
 * enabled method here -> see the receiving number, the exact amount and the
 * instructions -> send the money -> submit sender number + transaction ID
 * -> saved pending immediately, shop sees 'payment submitted — waiting
 * for verification'. A switched-off method never appears here (FR-PAY-01);
 * a direct POST for a disabled method fails in PaymentService::submit().
 */
declare(strict_types=1);

class PaymentController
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

    /**
     * Payment screen. GET params: plan, duration, method (optional).
     * Without a method: method picker. With a method: receiving number +
     * exact amount + instructions + sender/txn form.
     */
    public function show(): void
    {
        $shop = $this->shop();
        $planId = (int) ($_GET['plan'] ?? 0);
        $duration = (string) ($_GET['duration'] ?? '6mo');
        $methodId = (int) ($_GET['method'] ?? 0);
        $plan = $planId > 0 ? PlanService::find($planId) : null;
        if ($plan === null || (int) $plan['is_active'] !== 1 || !in_array($duration, PlanService::DURATIONS, true)) {
            flash('error', t('billing.plan_not_available'));
            redirect('shop/billing/plans');
        }
        $methods = PaymentService::enabledMethods();
        if ($methods === []) {
            flash('error', t('payment.no_methods'));
            redirect('shop/billing/plans');
        }
        $method = null;
        if ($methodId > 0) {
            foreach ($methods as $candidate) {
                if ((int) $candidate['id'] === $methodId) {
                    $method = $candidate;
                    break;
                }
            }
            if ($method === null) {
                flash('error', t('payment.method_unavailable'));
                redirect('shop/pay', ['plan' => $planId, 'duration' => $duration]);
            }
            if (empty($method['receiving_number'])) {
                flash('warning', t('payment.method_no_number'));
            }
        }
        View::render('shop/billing/pay', [
            'title' => t('payment.title'),
            'shop' => $shop,
            'status' => TrialService::status((int) $shop['id']),
            'plan' => $plan,
            'duration' => $duration,
            'amount' => PlanService::priceFor($plan, $duration),
            'methods' => $methods,
            'method' => $method,
            'pending' => PaymentService::forShop((int) $shop['id'], 5),
        ], 'shop');
    }

    /** Submit sender number + transaction ID (FR-PAY-02). */
    public function submit(): void
    {
        $shop = $this->shop();
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/billing/plans');
        }
        $planId = (int) ($_POST['plan_id'] ?? 0);
        $duration = (string) ($_POST['duration'] ?? '6mo');
        $methodId = (int) ($_POST['payment_method_id'] ?? 0);
        try {
            $paymentId = PaymentService::submit(
                (int) $shop['id'],
                $planId,
                $duration,
                $methodId,
                (string) ($_POST['sender_number'] ?? ''),
                (string) ($_POST['transaction_id'] ?? '')
            );
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            redirect('shop/pay', ['plan' => $planId, 'duration' => $duration, 'method' => $methodId]);
        }
        Activity::log((int) Auth::user()['id'], 'payments.submit_form', 'payment', $paymentId, null);
        flash('success', t('payment.submitted_success'));
        redirect('shop/billing/history');
    }

    /** Payment receipt: PDF download or browser-print view (FR-PAY-04, D9). */
    public function receipt(): void
    {
        $shop = $this->shop();
        $paymentId = (int) ($_GET['id'] ?? 0);
        $format = (string) ($_GET['format'] ?? 'print');
        $payment = ReceiptService::paymentData((int) $shop['id'], $paymentId);
        if ($payment === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'shop');
            exit;
        }
        if ($format === 'pdf') {
            $bytes = ReceiptService::paymentReceiptPdf((int) $shop['id'], $paymentId);
            if ($bytes === null) {
                flash('warning', t('receipt.pdf_unavailable'));
                redirect('shop/pay/receipt', ['id' => $paymentId, 'format' => 'print']);
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="payment-receipt-' . $paymentId . '.pdf"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        }
        View::render('shop/billing/receipt_payment', [
            'title' => t('receipt.payment_title'),
            'shop' => $shop,
            'payment' => $payment,
            'receipt_html' => ReceiptService::paymentReceiptHtml((int) $shop['id'], $paymentId),
        ], 'shop');
    }
}
