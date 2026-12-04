<?php
/**
 * Meme Studio — GovPhotoController (M4). Government photo & signature
 * (PRD §8.6, FR-TOOL-10/11/12). Crop + KB work happens in the browser
 * (Canvas, govphoto.js); the server validates exact pixels + KB, stores
 * the finished file in the customer workspace and counts exactly one use
 * per saved export — one bulk ZIP = one use (FR-TOOL-22).
 * Sizes come from Admin settings (gov_photo_width/height,
 * gov_signature_width/height, gov_photo_kb_target), never hard-coded.
 */
declare(strict_types=1);

class GovPhotoController
{
    protected string $toolKey = 'govphoto';

    public function show(): void
    {
        $data = ToolOutputService::pageData($this->toolKey);
        $data['title'] = t('tools.govphoto_title');
        $data['photo_w'] = Settings::getInt('gov_photo_width', 300);
        $data['photo_h'] = Settings::getInt('gov_photo_height', 300);
        $data['sig_w'] = Settings::getInt('gov_signature_width', 300);
        $data['sig_h'] = Settings::getInt('gov_signature_height', 80);
        $data['kb_target'] = Settings::getInt('gov_photo_kb_target', 100);
        $data['max_image_mb'] = Settings::getInt('max_image_mb', 10);
        $data['max_bulk'] = ToolOutputService::maxBulkFiles();
        $data['saved'] = (new WorkOutput())->latestForTool((int) $data['shop']['id'], $this->toolKey, 5);
        View::render('shop/tools/govphoto', $data, 'shop');
    }

    /** Server-side process: upload original -> exact pixels + KB cap -> download. */
    public function process(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $this->toolKey);
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $kind = ($_POST['kind'] ?? 'photo') === 'signature' ? 'signature' : 'photo';
        $targetKb = max(10, (int) ($_POST['target_kb'] ?? Settings::getInt('gov_photo_kb_target', 100)));
        $allowShrink = !empty($_POST['allow_shrink']);
        $file = $_FILES['photo'] ?? null;
        if (!is_array($file)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.no_file')], 400);
        }
        $err = ToolOutputService::validateUpload($file, ToolOutputService::IMAGE_MIME, ToolOutputService::maxImageBytes(), ['jpg', 'jpeg', 'png', 'webp']);
        if ($err !== '') {
            ToolOutputService::json(['ok' => false, 'error' => t($err)], 400);
        }
        if (!ImageService::available()) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.govphoto_no_gd')], 500);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $width = $kind === 'signature' ? Settings::getInt('gov_signature_width', 300) : Settings::getInt('gov_photo_width', 300);
        $height = $kind === 'signature' ? Settings::getInt('gov_signature_height', 80) : Settings::getInt('gov_photo_height', 300);
        $dest = ToolOutputService::tempFile((int) $shop['id'], $this->toolKey, 'jpg');
        $result = ImageService::govPhoto((string) $file['tmp_name'], $dest, $width, $height, $targetKb, $kind, $allowShrink);
        if ($result === null) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.generic')], 500);
        }
        if (!$result['met']) {
            @unlink($dest);
            ToolOutputService::json([
                'ok' => false,
                'error' => t('tools.govphoto_kb_impossible', ['kb' => $targetKb, 'got' => round($result['bytes'] / 1024, 1)]),
                'bytes' => $result['bytes'],
                'width' => $width,
                'height' => $height,
            ], 422);
        }
        $name = $kind === 'signature' ? 'signature-' . $width . 'x' . $height . '.jpg' : 'photo-' . $width . 'x' . $height . '.jpg';
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $name, ['kind' => $kind, 'width' => $width, 'height' => $height, 'target_kb' => $targetKb],
            $dest, $name, 'image/jpeg', $kind === 'signature' ? 'signature' : 'photo'
        );
        if (!$saved['ok']) {
            @unlink($dest);
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], $this->toolKey);
        ToolOutputService::streamDownload($dest, $name, 'image/jpeg');
    }

    /** Save a browser-processed file (Canvas output): validate, store, count once. */
    public function save(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $this->toolKey);
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $kind = ($_POST['kind'] ?? 'photo') === 'signature' ? 'signature' : 'photo';
        $targetKb = max(10, (int) ($_POST['target_kb'] ?? Settings::getInt('gov_photo_kb_target', 100)));
        $bytes = ToolOutputService::uploadedBytes('output_file');
        if ($bytes === null) {
            $bytes = ToolOutputService::base64Bytes((string) ($_POST['output_data'] ?? ''), 'image/');
        }
        if ($bytes === null || strlen($bytes) < 100) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.no_output')], 400);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $width = $kind === 'signature' ? Settings::getInt('gov_signature_width', 300) : Settings::getInt('gov_photo_width', 300);
        $height = $kind === 'signature' ? Settings::getInt('gov_signature_height', 80) : Settings::getInt('gov_photo_height', 300);
        $tmp = ToolOutputService::tempFile((int) $shop['id'], $this->toolKey, 'jpg');
        file_put_contents($tmp, $bytes);
        $info = ImageService::info($tmp);
        if ($info === null || $info['width'] !== $width || $info['height'] !== $height) {
            @unlink($tmp);
            ToolOutputService::json(['ok' => false, 'error' => t('tools.govphoto_wrong_pixels', ['w' => $width, 'h' => $height])], 422);
        }
        if ($info['bytes'] > $targetKb * 1024) {
            @unlink($tmp);
            ToolOutputService::json([
                'ok' => false,
                'error' => t('tools.govphoto_kb_impossible', ['kb' => $targetKb, 'got' => round($info['bytes'] / 1024, 1)]),
            ], 422);
        }
        $name = $kind === 'signature' ? 'signature-' . $width . 'x' . $height . '.jpg' : 'photo-' . $width . 'x' . $height . '.jpg';
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $name, ['kind' => $kind, 'width' => $width, 'height' => $height, 'target_kb' => $targetKb],
            $tmp, $name, 'image/jpeg', $kind === 'signature' ? 'signature' : 'photo'
        );
        @unlink($tmp);
        if (!$saved['ok']) {
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], $this->toolKey);
        ToolOutputService::json([
            'ok' => true,
            'output_id' => $saved['output_id'],
            'remaining' => FeatureUsage::remaining((int) $shop['id'], $this->toolKey),
            'width' => $width,
            'height' => $height,
            'kb' => round($info['bytes'] / 1024, 1),
        ]);
    }

    /** Save a browser-built bulk ZIP as ONE output (one use, FR-TOOL-22). */
    public function saveBulk(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $this->toolKey);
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
        $tmp = ToolOutputService::tempFile((int) $shop['id'], $this->toolKey, 'zip');
        file_put_contents($tmp, $bytes);
        $name = 'gov-photos-' . date('Y-m-d') . '.zip';
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $name, ['bulk' => true, 'file_count' => $count],
            $tmp, $name, 'application/zip', 'output'
        );
        @unlink($tmp);
        if (!$saved['ok']) {
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], $this->toolKey);
        ToolOutputService::json([
            'ok' => true,
            'output_id' => $saved['output_id'],
            'remaining' => FeatureUsage::remaining((int) $shop['id'], $this->toolKey),
        ]);
    }
}
