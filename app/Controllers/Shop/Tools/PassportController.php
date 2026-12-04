<?php
/**
 * Meme Studio — PassportController (M3). Passport photo sheet (PRD §8.1,
 * FR-TOOL-01–03). Layout/crop/preview/export happen in the browser
 * (Cropper.js + jsPDF); the server only validates, stores the finished PDF
 * and the source photo in the customer workspace, and counts exactly one
 * use per saved export (FR-TOOL-22). Previews and cropping never count.
 */
declare(strict_types=1);

class PassportController
{
    protected string $toolKey = 'passport';

    public function index(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $data = $this->pageData($user, $shop);
        $data['title'] = t('tools.passport_title');
        $data['presets'] = [
            ['key' => 'passport', 'w_mm' => 40, 'h_mm' => 50, 'label' => t('tools.passport_preset_passport')],
            ['key' => 'stamp', 'w_mm' => 25, 'h_mm' => 30, 'label' => t('tools.passport_preset_stamp')],
        ];
        $data['sheet_sizes'] = ['A4', '4R'];
        $data['saved'] = (new WorkOutput())->latestForTool((int) $shop['id'], $this->toolKey, 5);
        View::render('shop/tools/passport', $data, 'shop');
    }

    /** Save a finished passport sheet PDF (+ optional source photo). JSON. */
    public function save(): void
    {
        $this->saveClientPdf(
            t('tools.passport_title'),
            ['sheet_size', 'preset', 'copies', 'brightness', 'contrast'],
            'passport-sheet.pdf',
            'source_data'
        );
    }

    /**
     * Shared save flow for the image-layout tools (passport / idcard / a4doc):
     * the browser generated the PDF (jsPDF); the server validates, stores it
     * (+ optional source image), counts exactly one use, and answers JSON.
     * $sourceField: POST data-URL field holding the source image to keep for
     * reuse, or null when the tool has no reusable source photo.
     */
    protected function saveClientPdf(string $defaultTitle, array $settingKeys, string $fileName, ?string $sourceField = null): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => t('error.csrf')]);
            return;
        }
        TrialGuard::requireNotLocked($user);
        if ($this->isToolLocked($shop)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => t('tools.locked')]);
            return;
        }
        $customerId = $this->customerId($shop);
        if ($customerId === false) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => t('tools.customer_invalid')]);
            return;
        }
        $pdfBytes = $this->uploadedBytes('output_file', 'application/pdf');
        if ($pdfBytes === null) {
            $pdfBytes = $this->base64Bytes((string) ($_POST['output_data'] ?? ''), 'application/pdf');
        }
        if ($pdfBytes === null || strlen($pdfBytes) < 100) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => t('tools.no_output')]);
            return;
        }
        $inputFileId = null;
        if ($sourceField !== null) {
            $source = $this->base64Bytes((string) ($_POST[$sourceField] ?? ''), 'image/');
            if ($source !== null) {
                $inputFileId = (new WorkOutput())->saveInputFile(
                    (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
                    $source, $this->toolKey . '-source.jpg', 'image/jpeg', 'photo'
                );
            }
        }
        $result = (new WorkOutput())->saveOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            trim((string) ($_POST['title'] ?? $defaultTitle)),
            $this->settingsFromPost($settingKeys), $pdfBytes, $fileName, 'application/pdf', 'pdf', $inputFileId
        );
        if (!$result['ok']) {
            http_response_code($result['reason'] === 'exhausted' ? 403 : 500);
            echo json_encode(['ok' => false, 'error' => $result['reason'] === 'exhausted' ? t('trial.uses_exhausted', ['total' => FeatureUsage::trialLimit()]) : t('error.generic')]);
            return;
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $result['output_id'], $this->toolKey);
        echo json_encode([
            'ok' => true,
            'output_id' => $result['output_id'],
            'remaining' => FeatureUsage::remaining((int) $shop['id'], $this->toolKey),
        ]);
    }

    // ---------- shared per-controller helpers (M3 tools) ----------

    protected function pageData(?array $user, ?array $shop): array
    {
        $shopId = (int) $shop['id'];
        $tool = ToolsRegistry::findByKey($this->toolKey);
        $remaining = FeatureUsage::remaining($shopId, $this->toolKey);
        return [
            'tool_key' => $this->toolKey,
            'tool' => $tool,
            'shop' => $shop,
            'customers' => $this->customerList($shopId),
            'selected_customer_id' => $this->preselectedCustomerId($shopId),
            'remaining' => $remaining,
            'trial_total' => FeatureUsage::trialLimit(),
            'is_paid' => TrialGuard::hasActiveSubscription($shop),
            'is_locked' => $this->isToolLocked($shop),
            'is_exhausted' => FeatureUsage::isExhausted($shopId, $this->toolKey),
        ];
    }

    protected function customerList(int $shopId): array
    {
        return Database::fetchAll(
            'SELECT id, name, mobile FROM customers WHERE shop_id = :shop_id ORDER BY name ASC',
            ['shop_id' => $shopId]
        );
    }

    /** ?customer_id= preselect (tool run from a customer page / job, FR-CUST-04). */
    protected function preselectedCustomerId(int $shopId): ?int
    {
        $id = (int) ($_GET['customer_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $row = Database::fetchOne(
            'SELECT id FROM customers WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
        return $row === null ? null : $id;
    }

    /** Locked when the plan excludes the tool or the trial excludes it. */
    protected function isToolLocked(?array $shop): bool
    {
        if ($shop === null) {
            return true;
        }
        $planId = $shop['current_plan_id'] !== null ? (int) $shop['current_plan_id'] : null;
        $isTrial = TrialGuard::isOnTrial($shop);
        foreach (ToolsRegistry::publishedForPlan($planId, $isTrial) as $tool) {
            if ($tool['key'] === $this->toolKey) {
                return !empty($tool['locked']);
            }
        }
        return true;
    }

    /**
     * Validate the posted customer_id: empty = unfiled output (FR-CUST-04),
     * otherwise it must belong to this shop. Returns null (unfiled), an id,
     * or false when the id is not this shop's customer.
     */
    protected function customerId(?array $shop): int|null|false
    {
        $raw = trim((string) ($_POST['customer_id'] ?? ''));
        if ($raw === '') {
            return null;
        }
        $id = (int) $raw;
        if ($id <= 0) {
            return false;
        }
        $row = Database::fetchOne(
            'SELECT id FROM customers WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => (int) $shop['id']]
        );
        return $row === null ? false : $id;
    }

    protected function settingsFromPost(array $keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            if (isset($_POST[$key]) && $_POST[$key] !== '') {
                $out[$key] = is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
            }
        }
        return $out;
    }

    protected function uploadedBytes(string $field, string $mimePrefix): ?string
    {
        $file = $_FILES[$field] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = $file['tmp_name'] ?? '';
        if (!is_string($tmp) || !is_uploaded_file($tmp)) {
            return null;
        }
        $mime = (string) ($file['type'] ?? '');
        if ($mime !== '' && !str_starts_with($mime, $mimePrefix) && $mimePrefix !== 'application/pdf') {
            return null;
        }
        $bytes = file_get_contents($tmp);
        return $bytes === false ? null : $bytes;
    }

    /** Stream file bytes to the browser as a download and stop. */
    protected function streamDownload(string $bytes, string $filename, string $mime): void
    {
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: private, max-age=0');
        echo $bytes;
    }

    /** Decode a data: URL (data:<mime>;base64,...) into bytes, MIME-checked. */
    protected function base64Bytes(string $dataUrl, string $mimePrefix): ?string
    {
        if (!str_starts_with($dataUrl, 'data:')) {
            return null;
        }
        $parts = explode(',', $dataUrl, 2);
        if (count($parts) !== 2) {
            return null;
        }
        if (!str_contains($parts[0], ';base64')) {
            return null;
        }
        $mime = substr($parts[0], 5, (int) strpos($parts[0], ';') - 5);
        if ($mimePrefix !== '' && !str_starts_with($mime, $mimePrefix)) {
            return null;
        }
        $bytes = base64_decode($parts[1], true);
        return $bytes === false ? null : $bytes;
    }
}
