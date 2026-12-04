<?php
/**
 * Meme Studio — ToolOutputService (M4). Shared helpers for the M4 tools:
 * upload validation, temp processing scratch, ZIP building, JSON + download
 * responses, and the Admin limits from settings.
 *
 * Saving is deliberately NOT done here: (new WorkOutput())->saveOutput()
 * (M3) is THE single place a tool output is persisted — it stores the file
 * under storage/uploads/<shop_id>/tools/<toolKey>/, inserts the files +
 * work_outputs rows, and calls FeatureUsage::record() EXACTLY ONCE inside
 * one transaction (FR-TOOL-22). M4 controllers pass finished file BYTES to
 * it via saveFileOutput() below, so there is exactly one counting path.
 * Do not add a second save path here.
 */
declare(strict_types=1);

class ToolOutputService
{
    public const IMAGE_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    public const PDF_MIME = ['application/pdf'];
    public const DOCX_MIME = [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip', // .docx is a zip; the extension is checked too
    ];

    /** Shop's customers for the picker (id, name, mobile). */
    public static function customersForShop(int $shopId): array
    {
        return Database::fetchAll(
            'SELECT id, name, mobile FROM customers WHERE shop_id = :shop_id ORDER BY name ASC',
            ['shop_id' => $shopId]
        );
    }

    /** Human KB/MB formatting for the UI. */
    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * Validate a $_FILES entry (error, size, extension, MIME). Returns
     * '' when valid, otherwise a lang key for the error message.
     */
    public static function validateUpload(array $file, array $allowedMime, int $maxBytes, array $allowedExt = []): string
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return 'error.no_file';
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return 'error.upload_failed';
        }
        if ((int) $file['size'] > $maxBytes) {
            return 'error.file_too_big';
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if ($allowedExt !== [] && !in_array($ext, $allowedExt, true)) {
            return 'error.file_type';
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file((string) $file['tmp_name']);
        if ($mime === false || !in_array($mime, $allowedMime, true)) {
            return 'error.file_type';
        }
        return '';
    }

    /**
     * Save a finished file through M3's WorkOutput (the ONLY save path).
     * Reads the bytes off disk, stores, counts exactly one use. Returns the
     * WorkOutput result array ['ok','output_id','file_id','reason'?].
     */
    public static function saveFileOutput(
        int $shopId,
        int $userId,
        string $toolKey,
        ?int $customerId,
        string $title,
        array $settings,
        string $finishedPath,
        string $originalName,
        string $mime,
        string $fileType = 'output',
        ?int $inputFileId = null
    ): array {
        $bytes = @file_get_contents($finishedPath);
        if ($bytes === false) {
            return ['ok' => false, 'output_id' => null, 'file_id' => null, 'reason' => 'store_failed'];
        }
        return (new WorkOutput())->saveOutput(
            $shopId, $userId, $toolKey, $customerId, $title, $settings,
            $bytes, $originalName, $mime, $fileType, $inputFileId
        );
    }

    /** Temp scratch dir for in-progress work (NOT the file store). */
    public static function tempDir(int $shopId, string $toolKey): string
    {
        $dir = sys_get_temp_dir() . '/meme-studio/' . $shopId . '/' . preg_replace('/[^a-z0-9_]/', '', $toolKey);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /** A fresh temp file path inside the scratch dir. */
    public static function tempFile(int $shopId, string $toolKey, string $ext): string
    {
        return self::tempDir($shopId, $toolKey) . '/' . bin2hex(random_bytes(10)) . '.' . preg_replace('/[^a-z0-9]/', '', $ext);
    }

    /** Build a ZIP from ['name' => absolutePath] entries. Returns bool. */
    public static function buildZip(array $entries, string $destZip): bool
    {
        if (!class_exists('ZipArchive')) {
            return false;
        }
        $dir = dirname($destZip);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $zip = new ZipArchive();
        if ($zip->open($destZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }
        foreach ($entries as $name => $path) {
            if (is_file($path)) {
                $zip->addFile($path, $name);
            }
        }
        $ok = $zip->close();
        return $ok && is_file($destZip) && filesize($destZip) > 0;
    }

    /** Stream a file on disk to the browser as a download, then stop. */
    public static function streamDownload(string $absolutePath, string $downloadName, string $mime): never
    {
        if (!is_file($absolutePath)) {
            http_response_code(404);
            echo 'File not found.';
            exit;
        }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
        header('Content-Length: ' . filesize($absolutePath));
        header('Cache-Control: no-store');
        readfile($absolutePath);
        exit;
    }

    /** Stream raw bytes as a download, then stop. */
    public static function streamBytes(string $bytes, string $downloadName, string $mime): never
    {
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: no-store');
        echo $bytes;
        exit;
    }

    /** JSON response helper for the tool AJAX endpoints. */
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Max image bytes from settings (Admin max_image_mb, default 10). */
    public static function maxImageBytes(): int
    {
        return Settings::getInt('max_image_mb', 10) * 1024 * 1024;
    }

    /** Max PDF bytes from settings (Admin max_pdf_mb, default 25). */
    public static function maxPdfBytes(): int
    {
        return Settings::getInt('max_pdf_mb', 25) * 1024 * 1024;
    }

    /** Max files per batch from settings (Admin max_bulk_files, default 50). */
    public static function maxBulkFiles(): int
    {
        return Settings::getInt('max_bulk_files', 50);
    }

    /* ------------------- shared tool-page helpers (M4) ------------------- */
    /* Same contract as M3's per-controller helpers, centralised here so the
     * four M4 controllers stay small and consistent. */

    /** View data every M4 tool page needs (header partial + trial display). */
    public static function pageData(string $toolKey): array
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $shopId = (int) $shop['id'];
        $tool = ToolsRegistry::findByKey($toolKey);
        $remaining = FeatureUsage::remaining($shopId, $toolKey);
        return [
            'tool_key' => $toolKey,
            'tool' => $tool,
            'shop' => $shop,
            'customers' => self::customersForShop($shopId),
            'selected_customer_id' => self::preselectedCustomerId($shopId),
            'remaining' => $remaining,
            'trial_total' => FeatureUsage::trialLimit(),
            'is_paid' => TrialGuard::hasActiveSubscription($shop),
            'is_locked' => self::isToolLocked($shop, $toolKey),
            'is_exhausted' => FeatureUsage::isExhausted($shopId, $toolKey),
        ];
    }

    /** ?customer_id= preselect (tool run from a customer page, FR-CUST-04). */
    public static function preselectedCustomerId(int $shopId): ?int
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
    public static function isToolLocked(?array $shop, string $toolKey): bool
    {
        if ($shop === null) {
            return true;
        }
        $planId = $shop['current_plan_id'] !== null ? (int) $shop['current_plan_id'] : null;
        $isTrial = TrialGuard::isOnTrial($shop);
        foreach (ToolsRegistry::publishedForPlan($planId, $isTrial) as $tool) {
            if ($tool['key'] === $toolKey) {
                return !empty($tool['locked']);
            }
        }
        return true;
    }

    /**
     * Validate the posted customer_id: empty = unfiled output (FR-CUST-04),
     * otherwise it must belong to this shop. Returns null, an id, or false.
     */
    public static function customerIdFromPost(?array $shop): int|null|false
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

    /** Guard shared by every M4 POST handler: CSRF + lock + tool lock. */
    public static function guardPost(?array $shop, string $toolKey): ?array
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            return ['ok' => false, 'status' => 403, 'error' => t('error.csrf')];
        }
        TrialGuard::requireNotLocked();
        if (self::isToolLocked($shop, $toolKey)) {
            return ['ok' => false, 'status' => 403, 'error' => t('tools.locked')];
        }
        return null;
    }

    /** Decode a data: URL (data:<mime>;base64,...) into bytes, MIME-checked. */
    public static function base64Bytes(string $dataUrl, string $mimePrefix): ?string
    {
        if (!str_starts_with($dataUrl, 'data:')) {
            return null;
        }
        $parts = explode(',', $dataUrl, 2);
        if (count($parts) !== 2 || !str_contains($parts[0], ';base64')) {
            return null;
        }
        $mime = substr($parts[0], 5, (int) strpos($parts[0], ';') - 5);
        if ($mimePrefix !== '' && !str_starts_with($mime, $mimePrefix)) {
            return null;
        }
        $bytes = base64_decode($parts[1], true);
        return $bytes === false ? null : $bytes;
    }

    /** Bytes of an uploaded file field, or null. */
    public static function uploadedBytes(string $field): ?string
    {
        $file = $_FILES[$field] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = $file['tmp_name'] ?? '';
        if (!is_string($tmp) || !is_uploaded_file($tmp)) {
            return null;
        }
        $bytes = file_get_contents($tmp);
        return $bytes === false ? null : $bytes;
    }

    /** JSON error for a failed saveOutput() result. */
    public static function saveErrorJson(array $result): never
    {
        $status = $result['reason'] === 'exhausted' ? 403 : 500;
        $error = $result['reason'] === 'exhausted'
            ? t('trial.uses_exhausted', ['total' => FeatureUsage::trialLimit()])
            : t('error.generic');
        self::json(['ok' => false, 'error' => $error], $status);
    }
}
