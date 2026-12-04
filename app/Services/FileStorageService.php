<?php
/**
 * Meme Studio — FileStorageService (M2). Private file storage
 * (FR-FILE-01–03, PRD §7.5, ARCH §4/§6).
 * - Files live under storage/uploads/<shop_id>/… (config uploads.storage_path),
 *   random names, never a public direct link.
 * - MIME (finfo) + extension + size validated on every upload.
 * - Download only via FileController, which re-checks shop ownership.
 * - Storage is counted per shop (SUM files.size_bytes, the authority) against
 *   the plan limit; 90% warns on the dashboard, 100% blocks uploads
 *   (FR-FILE-02) — existing files are never deleted.
 *
 * PATH NOTE (cross-milestone): schema.sql says stored_path is relative to
 * storage/uploads/<shop_id>/. M3's WorkOutput::storeFile() stores paths
 * relative to storage/uploads/ WITH the shop id prefix ("<shop_id>/tools/…").
 * absolutePath() below accepts BOTH forms so M2 downloads work for rows
 * written by either milestone. M2 writes the schema form (no shop prefix).
 */
declare(strict_types=1);

class FileStorageService
{
    /** extension => [mime, max MB key, files.type] */
    private const ALLOWED = [
        'jpg' => ['image/jpeg', 'photo'],
        'jpeg' => ['image/jpeg', 'photo'],
        'png' => ['image/png', 'photo'],
        'webp' => ['image/webp', 'photo'],
        'gif' => ['image/gif', 'photo'],
        'pdf' => ['application/pdf', 'pdf'],
    ];

    public static function basePath(): string
    {
        return rtrim((string) config('uploads.storage_path', BASE_PATH . '/storage/uploads'), '/');
    }

    /** Absolute disk path for a stored_path in either the M2 or M3 form. */
    public static function absolutePath(int $shopId, string $storedPath): string
    {
        $storedPath = ltrim(str_replace('\\', '/', $storedPath), '/');
        $prefix = $shopId . '/';
        if (str_starts_with($storedPath, $prefix)) {
            $storedPath = substr($storedPath, strlen($prefix));
        }
        // Never let a stored path escape the shop directory.
        $full = self::basePath() . '/' . $shopId . '/' . $storedPath;
        $realBase = realpath(self::basePath() . '/' . $shopId);
        if ($realBase !== false) {
            $real = realpath($full);
            if ($real !== false && !str_starts_with($real, $realBase)) {
                return '';
            }
        }
        return $full;
    }

    /** Plan that governs this shop's storage limit (ARCH §5 / D4). */
    public static function limitPlanForShop(array $shop): ?array
    {
        // Active paid subscription wins.
        if (TrialGuard::hasActiveSubscription($shop)) {
            $row = Database::fetchOne(
                "SELECT p.* FROM subscriptions s JOIN plans p ON p.id = s.plan_id
                 WHERE s.shop_id = :shop_id AND s.status = 'active' AND s.expires_at > NOW()
                 ORDER BY s.expires_at DESC LIMIT 1",
                ['shop_id' => $shop['id']]
            );
            if ($row !== null) {
                return $row;
            }
        }
        // Trial shops get the Pro feature set (D4) — Pro limits apply.
        if (TrialGuard::isOnTrial($shop)) {
            return (new Plan())->findBySlug('pro');
        }
        if (!empty($shop['current_plan_id'])) {
            return (new Plan())->find((int) $shop['current_plan_id']);
        }
        return (new Plan())->findBySlug('starter');
    }

    /** [used_bytes, limit_bytes, percent, plan_row] — limit 0/NULL = unlimited. */
    public static function storageSummary(int $shopId): array
    {
        $shop = (new Shop())->find($shopId);
        $used = (new File())->storageUsedBytes($shopId);
        $plan = $shop !== null ? self::limitPlanForShop($shop) : null;
        $limitGb = $plan !== null ? (float) ($plan['max_storage_gb'] ?? 0) : 1.0;
        $limitBytes = $limitGb > 0 ? (int) ($limitGb * 1024 * 1024 * 1024) : 0;
        $percent = $limitBytes > 0 ? round($used / $limitBytes * 100, 1) : 0.0;
        return ['used' => $used, 'limit' => $limitBytes, 'percent' => $percent, 'plan' => $plan];
    }

    public static function isFull(int $shopId): bool
    {
        $summary = self::storageSummary($shopId);
        return $summary['limit'] > 0 && $summary['used'] >= $summary['limit'];
    }

    /** Would this upload fit? False at 100% (FR-FILE-02: block, never delete). */
    public static function canAccept(int $shopId, int $bytes): bool
    {
        $summary = self::storageSummary($shopId);
        if ($summary['limit'] <= 0) {
            return true; // Unlimited plan.
        }
        return ($summary['used'] + $bytes) < $summary['limit'];
    }

    /** Refresh the cached shops.storage_used_bytes from the files table. */
    public static function recount(int $shopId): void
    {
        $used = (new File())->storageUsedBytes($shopId);
        (new Shop())->update($shopId, ['storage_used_bytes' => $used]);
    }

    /** Validate one $_FILES entry. Returns [ok, error_key, ext, mime, size]. */
    public static function validateUpload(array $file): array
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return [false, 'file.no_file', null, null, 0];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return [false, 'file.upload_failed', null, null, 0];
        }
        $size = (int) ($file['size'] ?? 0);
        $ext = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$ext])) {
            return [false, 'file.invalid_type', null, null, $size];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($file['tmp_name']) ?: '');
        if ($mime !== self::ALLOWED[$ext][0]) {
            return [false, 'file.invalid_type', null, null, $size];
        }
        $maxMb = $ext === 'pdf'
            ? SettingsService::maxPdfMb()
            : SettingsService::maxImageMb();
        if ($size > $maxMb * 1024 * 1024) {
            return [false, 'file.too_big', $ext, $mime, $size];
        }
        return [true, null, $ext, $mime, $size];
    }

    /**
     * Store a validated upload. Returns the new files.id, or null + $errorKey.
     * $meta: customer_id, job_id, type (photo|signature|document|pdf|other),
     * tool_key, uploaded_by. Subdirectory: uploads/<shop_id>/<subdir>/.
     */
    public static function store(int $shopId, array $file, array $meta, ?string &$errorKey = null): ?int
    {
        [$ok, $err, $ext, $mime, $size] = self::validateUpload($file);
        if (!$ok) {
            $errorKey = $err;
            return null;
        }
        if (!self::canAccept($shopId, $size)) {
            $errorKey = 'file.storage_full';
            return null;
        }
        $subdir = $meta['subdir'] ?? date('Y-m');
        $dir = self::basePath() . '/' . $shopId . '/' . $subdir;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            error_log('Meme Studio: cannot create upload dir ' . $dir);
            $errorKey = 'file.upload_failed';
            return null;
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $full = $dir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $full)) {
            $errorKey = 'file.upload_failed';
            return null;
        }
        $type = $meta['type'] ?? self::ALLOWED[$ext][1];
        $id = (new File())->create($shopId, [
            'customer_id' => $meta['customer_id'] ?? null,
            'job_id' => $meta['job_id'] ?? null,
            'work_output_id' => $meta['work_output_id'] ?? null,
            'stored_path' => $subdir . '/' . $name,
            'original_name' => (string) ($file['name'] ?? $name),
            'mime_type' => $mime,
            'size_bytes' => $size,
            'type' => $type,
            'tool_key' => $meta['tool_key'] ?? null,
            'uploaded_by' => $meta['uploaded_by'] ?? null,
        ]);
        self::recount($shopId);
        return $id;
    }

    /** Store a shop logo (not a customer file — no files row, not counted). */
    public static function storeLogo(int $shopId, array $file, ?string &$errorKey = null): ?string
    {
        [$ok, $err, $ext, $mime, $size] = self::validateUpload($file);
        if (!$ok || $ext === 'pdf') {
            $errorKey = $err ?? 'file.invalid_type';
            return null;
        }
        $dir = self::basePath() . '/' . $shopId . '/logo';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $errorKey = 'file.upload_failed';
            return null;
        }
        $name = 'logo-' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            $errorKey = 'file.upload_failed';
            return null;
        }
        return 'logo/' . $name;
    }

    /** Delete a files row + its bytes on disk, then recount storage. */
    public static function deleteFileRow(array $fileRow, int $shopId): void
    {
        $full = self::absolutePath($shopId, (string) $fileRow['stored_path']);
        if ($full !== '' && is_file($full)) {
            @unlink($full);
        }
        (new File())->delete((int) $fileRow['id'], $shopId);
        self::recount($shopId);
    }

    public static function humanSize(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
