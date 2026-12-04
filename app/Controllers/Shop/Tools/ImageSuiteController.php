<?php
/**
 * Meme Studio — ImageSuiteController (M4). Resize (FR-TOOL-17), KB
 * compression (FR-TOOL-18), format conversion (FR-TOOL-19) and image to
 * PDF (FR-TOOL-20). Processing happens in the browser first (Canvas,
 * image_suite.js); the server GD endpoints below are the fallback and the
 * validation path. Every completed output is saved through WorkOutput
 * (exactly one use; one bulk ZIP = one use, FR-TOOL-22).
 * The shop's own used resize sizes are remembered per shop in the
 * shop_recent_sizes table (migration 007) — shown as quick presets.
 */
declare(strict_types=1);

class ImageSuiteController
{
    public function showResize(): void
    {
        $this->show('img_resize', 'tools.img_resize_title');
    }

    public function showCompress(): void
    {
        $this->show('img_compress', 'tools.img_compress_title');
    }

    public function showConvert(): void
    {
        $this->show('img_convert', 'tools.img_convert_title');
    }

    public function showToPdf(): void
    {
        $this->show('img_to_pdf', 'tools.img_to_pdf_title');
    }

    private function show(string $toolKey, string $titleKey): void
    {
        $data = ToolOutputService::pageData($toolKey);
        $data['title'] = t($titleKey);
        $data['max_image_mb'] = Settings::getInt('max_image_mb', 10);
        $data['max_bulk'] = ToolOutputService::maxBulkFiles();
        $data['gd_available'] = ImageService::available();
        $data['webp_available'] = ImageService::webpSupported();
        $data['tcpdf_available'] = PdfService::tcpdfAvailable();
        $data['presets'] = $this->presets();
        $data['recent_sizes'] = $this->recentSizes((int) $data['shop']['id']);
        $data['saved'] = (new WorkOutput())->latestForTool((int) $data['shop']['id'], $toolKey, 5);
        $view = match ($toolKey) {
            'img_resize' => 'shop/tools/img_resize',
            'img_compress' => 'shop/tools/img_compress',
            'img_convert' => 'shop/tools/img_convert',
            default => 'shop/tools/img_to_pdf',
        };
        View::render($view, $data, 'shop');
    }

    /** Ready presets, incl. 300x300 and common job/admission sizes. */
    private function presets(): array
    {
        return [
            ['w' => 300, 'h' => 300, 'label' => '300 × 300'],
            ['w' => 600, 'h' => 600, 'label' => '600 × 600'],
            ['w' => 413, 'h' => 531, 'label' => '35 × 45 mm @ 300 DPI'],
            ['w' => 800, 'h' => 600, 'label' => '800 × 600'],
            ['w' => 1024, 'h' => 768, 'label' => '1024 × 768'],
            ['w' => 1200, 'h' => 900, 'label' => '1200 × 900'],
            ['w' => 1920, 'h' => 1080, 'label' => '1920 × 1080'],
        ];
    }

    /** The shop's own remembered sizes (most used first). */
    private function recentSizes(int $shopId): array
    {
        try {
            return Database::fetchAll(
                'SELECT width, height, uses FROM shop_recent_sizes WHERE shop_id = :shop_id ORDER BY uses DESC, updated_at DESC LIMIT 8',
                ['shop_id' => $shopId]
            );
        } catch (Throwable) {
            return []; // table not migrated yet — presets still work
        }
    }

    /** Remember a size the shop used (POST, no use counted). */
    public function rememberSize(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.csrf')], 403);
        }
        $w = max(1, (int) ($_POST['width'] ?? 0));
        $h = max(1, (int) ($_POST['height'] ?? 0));
        if ($w <= 0 || $h <= 0 || $w > 10000 || $h > 10000) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.generic')], 400);
        }
        try {
            Database::execute(
                'INSERT INTO shop_recent_sizes (shop_id, tool_key, width, height, uses)
                 VALUES (:shop_id, :tool, :w, :h, 1)
                 ON DUPLICATE KEY UPDATE uses = uses + 1, updated_at = NOW()',
                ['shop_id' => (int) $shop['id'], 'tool' => 'img_resize', 'w' => $w, 'h' => $h]
            );
        } catch (Throwable $e) {
            error_log('Meme Studio rememberSize failed: ' . $e->getMessage());
        }
        ToolOutputService::json(['ok' => true]);
    }

    /* ------------------------- server processing ------------------------ */

    /** POST: resize one image on the server (GD fallback). Streams the file. */
    public function processResize(): void
    {
        $this->processSingle('img_resize', function (string $src, string $dest): ?array {
            $mode = ($_POST['mode'] ?? 'pixels') === 'percent' ? 'percent' : 'pixels';
            $keepAspect = !empty($_POST['keep_aspect']);
            $format = in_array(($_POST['format'] ?? 'jpg'), ['jpg', 'png', 'webp'], true) ? (string) $_POST['format'] : 'jpg';
            $quality = max(10, min(100, (int) ($_POST['quality'] ?? 88)));
            if ($mode === 'percent') {
                $pct = max(1, min(400, (int) ($_POST['percent'] ?? 100))) / 100;
                $info = ImageService::info($src);
                if ($info === null) {
                    return null;
                }
                $w = max(1, (int) round($info['width'] * $pct));
                $h = max(1, (int) round($info['height'] * $pct));
            } else {
                $w = max(1, (int) ($_POST['width'] ?? 0));
                $h = max(1, (int) ($_POST['height'] ?? 0));
                if ($w <= 0 || $h <= 0) {
                    return null;
                }
            }
            $result = ImageService::resizeTo($src, $dest, $w, $h, $format, $quality, $keepAspect);
            return $result;
        }, 'resized');
    }

    /** POST: compress one image to a target KB on the server. Streams the file. */
    public function processCompress(): void
    {
        $this->processSingle('img_compress', function (string $src, string $dest): ?array {
            $targetKb = max(5, (int) ($_POST['target_kb'] ?? 100));
            $format = in_array(($_POST['format'] ?? 'jpg'), ['jpg', 'png', 'webp'], true) ? (string) $_POST['format'] : 'jpg';
            $allowShrink = !empty($_POST['allow_shrink']);
            return ImageService::compressToKb($src, $dest, $targetKb, $format, $allowShrink);
        }, 'compressed');
    }

    /** POST: convert one image's format on the server. Streams the file. */
    public function processConvert(): void
    {
        $this->processSingle('img_convert', function (string $src, string $dest): ?array {
            $format = in_array(($_POST['format'] ?? 'jpg'), ['jpg', 'png', 'webp'], true) ? (string) $_POST['format'] : 'jpg';
            $quality = max(10, min(100, (int) ($_POST['quality'] ?? 88)));
            return ImageService::convertFormat($src, $dest, $format, $quality);
        }, 'converted');
    }

    /**
     * Shared single-image server flow: validate upload -> run $work ->
     * save (one use) -> stream the finished file. When the KB target cannot
     * be met, answer 422 with the numbers instead of a broken file.
     */
    private function processSingle(string $toolKey, callable $work, string $namePrefix): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $toolKey);
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $file = $_FILES['image'] ?? null;
        if (!is_array($file)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.no_file')], 400);
        }
        $err = ToolOutputService::validateUpload($file, ToolOutputService::IMAGE_MIME, ToolOutputService::maxImageBytes(), ['jpg', 'jpeg', 'png', 'webp', 'gif']);
        if ($err !== '') {
            ToolOutputService::json(['ok' => false, 'error' => t($err)], 400);
        }
        if (!ImageService::available()) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.img_no_gd')], 500);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $srcInfo = ImageService::info((string) $file['tmp_name']);
        $beforeBytes = $srcInfo['bytes'] ?? (int) $file['size'];
        $beforeW = $srcInfo['width'] ?? 0;
        $beforeH = $srcInfo['height'] ?? 0;
        $dest = ToolOutputService::tempFile((int) $shop['id'], $toolKey, 'jpg');
        $result = $work((string) $file['tmp_name'], $dest);
        if ($result === null || !is_file($dest)) {
            @unlink($dest);
            ToolOutputService::json(['ok' => false, 'error' => t('error.generic')], 500);
        }
        if (isset($result['met']) && $result['met'] === false) {
            @unlink($dest);
            ToolOutputService::json([
                'ok' => false,
                'error' => t('tools.img_kb_impossible', ['kb' => (int) ($_POST['target_kb'] ?? 0), 'got' => round($result['bytes'] / 1024, 1)]),
                'bytes' => $result['bytes'],
            ], 422);
        }
        if ($toolKey === 'img_resize') {
            $this->rememberSizeRow((int) $shop['id'], (int) $result['width'], (int) $result['height']);
        }
        $ext = $result['format'] ?? 'jpg';
        $name = $namePrefix . '-' . $result['width'] . 'x' . $result['height'] . '.' . $ext;
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $toolKey, $customerId,
            $name,
            [
                'before_bytes' => $beforeBytes, 'before_w' => $beforeW, 'before_h' => $beforeH,
                'after_bytes' => $result['bytes'], 'width' => $result['width'], 'height' => $result['height'],
                'format' => $ext, 'quality' => $result['quality'] ?? null,
            ],
            $dest, $name, 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext), 'photo'
        );
        if (!$saved['ok']) {
            @unlink($dest);
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], $toolKey);
        ToolOutputService::streamDownload($dest, $name, 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext));
    }

    /** POST: images -> one A4 PDF (server, TCPDF). Streams the PDF. */
    public function buildPdf(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, 'img_to_pdf');
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $files = $this->reorderFiles($_FILES['images'] ?? null);
        $maxBulk = ToolOutputService::maxBulkFiles();
        if ($files === []) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.no_file')], 400);
        }
        if (count($files) > $maxBulk) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.bulk_too_many', ['max' => $maxBulk])], 400);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        if (!PdfService::tcpdfAvailable()) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.img_pdf_unavailable')], 500);
        }
        $layout = ($_POST['layout'] ?? 'single') === 'grid' ? 'grid' : 'single';
        $paths = [];
        foreach ($files as $file) {
            $err = ToolOutputService::validateUpload($file, ToolOutputService::IMAGE_MIME, ToolOutputService::maxImageBytes(), ['jpg', 'jpeg', 'png', 'webp']);
            if ($err !== '') {
                ToolOutputService::json(['ok' => false, 'error' => t($err)], 400);
            }
            $paths[] = (string) $file['tmp_name'];
        }
        $dest = ToolOutputService::tempFile((int) $shop['id'], 'img_to_pdf', 'pdf');
        $pages = ImageService::imagesToPdf($paths, $dest, $layout);
        if ($pages === null) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.generic')], 500);
        }
        $name = 'images-' . date('Y-m-d') . '.pdf';
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], 'img_to_pdf', $customerId,
            $name, ['layout' => $layout, 'images' => count($paths), 'pages' => $pages],
            $dest, $name, 'application/pdf', 'pdf'
        );
        if (!$saved['ok']) {
            @unlink($dest);
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], 'img_to_pdf');
        ToolOutputService::streamDownload($dest, $name, 'application/pdf');
    }

    /** Save a browser-processed file (single): validate, store, count once. */
    public function save(): void
    {
        $toolKey = in_array(($_POST['tool'] ?? ''), ['img_resize', 'img_compress', 'img_convert', 'img_to_pdf'], true)
            ? (string) $_POST['tool'] : 'img_resize';
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $toolKey);
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $bytes = ToolOutputService::uploadedBytes('output_file');
        if ($bytes === null) {
            $mimePrefix = $toolKey === 'img_to_pdf' ? 'application/pdf' : 'image/';
            $bytes = ToolOutputService::base64Bytes((string) ($_POST['output_data'] ?? ''), $mimePrefix);
        }
        if ($bytes === null || strlen($bytes) < 100) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.no_output')], 400);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        /* Validation per tool: compress must meet its KB target. */
        if ($toolKey === 'img_compress') {
            $targetKb = max(5, (int) ($_POST['target_kb'] ?? 0));
            if ($targetKb > 0 && strlen($bytes) > $targetKb * 1024) {
                ToolOutputService::json([
                    'ok' => false,
                    'error' => t('tools.img_kb_impossible', ['kb' => $targetKb, 'got' => round(strlen($bytes) / 1024, 1)]),
                ], 422);
            }
        }
        $isPdf = $toolKey === 'img_to_pdf';
        $ext = $isPdf ? 'pdf' : (strtolower((string) ($_POST['format'] ?? 'jpg')) === 'png' ? 'png' : (strtolower((string) ($_POST['format'] ?? 'jpg')) === 'webp' ? 'webp' : 'jpg'));
        $tmp = ToolOutputService::tempFile((int) $shop['id'], $toolKey, $ext);
        file_put_contents($tmp, $bytes);
        $name = $isPdf ? 'images-' . date('Y-m-d') . '.pdf' : $toolKey . '-' . date('Ymd-His') . '.' . $ext;
        $mime = $isPdf ? 'application/pdf' : 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
        $settings = [];
        foreach (['width', 'height', 'target_kb', 'format', 'quality', 'layout'] as $k) {
            if (isset($_POST[$k]) && $_POST[$k] !== '') {
                $settings[$k] = $_POST[$k];
            }
        }
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $toolKey, $customerId,
            $name, $settings, $tmp, $name, $mime, $isPdf ? 'pdf' : 'photo'
        );
        @unlink($tmp);
        if (!$saved['ok']) {
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], $toolKey);
        ToolOutputService::json([
            'ok' => true,
            'output_id' => $saved['output_id'],
            'remaining' => FeatureUsage::remaining((int) $shop['id'], $toolKey),
        ]);
    }

    /** Save a browser-built bulk ZIP as ONE output (one use, FR-TOOL-22). */
    public function saveBulk(): void
    {
        $toolKey = in_array(($_POST['tool'] ?? ''), ['img_resize', 'img_compress', 'img_convert'], true)
            ? (string) $_POST['tool'] : 'img_resize';
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $toolKey);
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $bytes = ToolOutputService::uploadedBytes('output_file');
        if ($bytes === null) {
            $bytes = ToolOutputService::base64Bytes((string) ($_POST['output_data'] ?? ''), 'application/zip');
        }
        if ($bytes === null || strlen($bytes) < 100 || substr($bytes, 0, 2) !== 'PK') {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.no_output')], 400);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $count = max(1, (int) ($_POST['file_count'] ?? 1));
        $tmp = ToolOutputService::tempFile((int) $shop['id'], $toolKey, 'zip');
        file_put_contents($tmp, $bytes);
        $name = $toolKey . '-bulk-' . date('Y-m-d') . '.zip';
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $toolKey, $customerId,
            $name, ['bulk' => true, 'file_count' => $count],
            $tmp, $name, 'application/zip', 'output'
        );
        @unlink($tmp);
        if (!$saved['ok']) {
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], $toolKey);
        ToolOutputService::json([
            'ok' => true,
            'output_id' => $saved['output_id'],
            'remaining' => FeatureUsage::remaining((int) $shop['id'], $toolKey),
        ]);
    }

    /* ------------------------------ helpers ----------------------------- */

    /** Normalise a multi-file $_FILES array into a list of file arrays. */
    private function reorderFiles(mixed $files): array
    {
        if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
            return [];
        }
        $out = [];
        foreach (array_keys($files['name']) as $i) {
            $out[] = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            ];
        }
        return $out;
    }

    private function rememberSizeRow(int $shopId, int $w, int $h): void
    {
        if ($shopId <= 0) {
            return;
        }
        try {
            Database::execute(
                'INSERT INTO shop_recent_sizes (shop_id, tool_key, width, height, uses)
                 VALUES (:shop_id, :tool, :w, :h, 1)
                 ON DUPLICATE KEY UPDATE uses = uses + 1, updated_at = NOW()',
                ['shop_id' => $shopId, 'tool' => 'img_resize', 'w' => $w, 'h' => $h]
            );
        } catch (Throwable) {
            /* Table not migrated yet — remembering is a nice-to-have. */
        }
    }
}
