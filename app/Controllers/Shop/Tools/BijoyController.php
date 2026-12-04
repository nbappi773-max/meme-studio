<?php
/**
 * Meme Studio — BijoyController (M4). Bijoy <-> Unicode converter
 * (PRD §8.7, FR-TOOL-13/14). Text conversion runs in the browser
 * (bijoy.js) AND on the server (BijoyService) with the same table.
 * .docx conversion: upload -> mandatory side-by-side preview -> the shop
 * confirms -> converted file is saved to the customer workspace alongside
 * the original and counts exactly one use (FR-TOOL-22). Formatting is
 * preserved best-effort (the primary path edits only the text in
 * document.xml, so layout survives untouched — see BijoyService).
 * Copying converted text does not count; downloading/saving does.
 */
declare(strict_types=1);

class BijoyController
{
    protected string $toolKey = 'bijoy';

    public function show(): void
    {
        $data = ToolOutputService::pageData($this->toolKey);
        $data['title'] = t('tools.bijoy_title');
        $data['phpword_available'] = BijoyService::phpWordAvailable();
        $data['saved'] = (new WorkOutput())->latestForTool((int) $data['shop']['id'], $this->toolKey, 5);
        View::render('shop/tools/bijoy', $data, 'shop');
    }

    /** POST: convert pasted/typed text (preview only — no use counted). */
    public function convertText(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.csrf')], 403);
        }
        TrialGuard::requireNotLocked($user);
        $direction = ($_POST['direction'] ?? 'bijoy_to_unicode') === 'unicode_to_bijoy' ? 'unicode_to_bijoy' : 'bijoy_to_unicode';
        $text = (string) ($_POST['text'] ?? '');
        if (mb_strlen($text, 'UTF-8') > 200000) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.bijoy_too_long')], 400);
        }
        $digits = !isset($_POST['digits']) || $_POST['digits'] !== '0';
        ToolOutputService::json([
            'ok' => true,
            'converted' => BijoyService::convert($text, $direction, $digits),
            'direction' => $direction,
        ]);
    }

    /** POST: save converted text as a .txt download (counts one use). */
    public function saveText(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $this->toolKey);
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $direction = ($_POST['direction'] ?? 'bijoy_to_unicode') === 'unicode_to_bijoy' ? 'unicode_to_bijoy' : 'bijoy_to_unicode';
        $text = (string) ($_POST['text'] ?? '');
        if ($text === '' || mb_strlen($text, 'UTF-8') > 200000) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.no_output')], 400);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $tmp = ToolOutputService::tempFile((int) $shop['id'], $this->toolKey, 'txt');
        file_put_contents($tmp, $text);
        $name = ($direction === 'unicode_to_bijoy' ? 'bijoy-' : 'unicode-') . date('Ymd-His') . '.txt';
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $name, ['direction' => $direction, 'chars' => mb_strlen($text, 'UTF-8')],
            $tmp, $name, 'text/plain', 'document'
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

    /**
     * POST: upload a .docx, convert it, return the side-by-side preview.
     * Nothing is saved or counted yet — the shop must confirm first.
     * The converted file waits in temp storage, referenced by session.
     */
    public function convertDocx(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.csrf')], 403);
        }
        TrialGuard::requireNotLocked($user);
        if (ToolOutputService::isToolLocked($shop, $this->toolKey)) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.locked')], 403);
        }
        $direction = ($_POST['direction'] ?? 'bijoy_to_unicode') === 'unicode_to_bijoy' ? 'unicode_to_bijoy' : 'bijoy_to_unicode';
        $digits = !isset($_POST['digits']) || $_POST['digits'] !== '0';
        $file = $_FILES['docx'] ?? null;
        if (!is_array($file)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.no_file')], 400);
        }
        $err = ToolOutputService::validateUpload($file, ToolOutputService::DOCX_MIME, 10 * 1024 * 1024, ['docx']);
        if ($err !== '') {
            ToolOutputService::json(['ok' => false, 'error' => t($err)], 400);
        }
        $this->pruneStaleDocx((int) $shop['id']);
        $srcTmp = ToolOutputService::tempFile((int) $shop['id'], $this->toolKey, 'docx');
        if (!move_uploaded_file((string) $file['tmp_name'], $srcTmp)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.upload_failed')], 500);
        }
        $destTmp = ToolOutputService::tempFile((int) $shop['id'], $this->toolKey, 'docx');
        $result = BijoyService::convertDocx($srcTmp, $direction, $destTmp, $digits);
        if ($result['path'] === null) {
            @unlink($srcTmp);
            ToolOutputService::json(['ok' => false, 'error' => t('tools.bijoy_docx_failed')], 500);
        }
        $token = bin2hex(random_bytes(16));
        $_SESSION['bijoy_docx'][$token] = [
            'converted_path' => $result['path'],
            'original_path' => $srcTmp,
            'original_name' => (string) $file['name'],
            'direction' => $direction,
            'method' => $result['method'],
            'shop_id' => (int) $shop['id'],
            'created_at' => time(),
        ];
        $preview = array_slice($result['preview'], 0, 200);
        ToolOutputService::json([
            'ok' => true,
            'token' => $token,
            'method' => $result['method'],
            'paragraphs' => count($result['preview']),
            'preview' => $preview,
            'converted_name' => $this->convertedName((string) $file['name'], $result['method']),
            'warning' => $result['method'] === 'phpword'
                ? t('tools.bijoy_docx_phpword_note')
                : ($result['method'] === 'text' ? t('tools.bijoy_docx_text_note') : ''),
        ]);
    }

    /**
     * POST: confirm the previewed .docx — save converted + original to the
     * customer workspace (one use) and stream the converted file.
     */
    public function confirmDocx(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $this->toolKey);
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $token = (string) ($_POST['token'] ?? '');
        $pending = $_SESSION['bijoy_docx'][$token] ?? null;
        if (!is_array($pending) || (int) $pending['shop_id'] !== (int) $shop['id']) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.bijoy_docx_expired')], 400);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $convertedPath = (string) $pending['converted_path'];
        $originalPath = (string) $pending['original_path'];
        if (!is_file($convertedPath) || !is_file($originalPath)) {
            unset($_SESSION['bijoy_docx'][$token]);
            ToolOutputService::json(['ok' => false, 'error' => t('tools.bijoy_docx_expired')], 400);
        }
        $convertedName = $this->convertedName((string) $pending['original_name'], (string) $pending['method']);
        $mime = str_ends_with($convertedName, '.txt') ? 'text/plain' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        /* Save the ORIGINAL first (no use counted — it is the input). */
        $originalBytes = @file_get_contents($originalPath);
        $inputFileId = null;
        if ($originalBytes !== false) {
            $inputFileId = (new WorkOutput())->saveInputFile(
                (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
                $originalBytes, (string) $pending['original_name'], $mime === 'text/plain'
                    ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : $mime,
                'document'
            );
        }
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $convertedName,
            ['direction' => $pending['direction'], 'method' => $pending['method'], 'original_name' => $pending['original_name']],
            $convertedPath, $convertedName, $mime, 'document', $inputFileId
        );
        unset($_SESSION['bijoy_docx'][$token]);
        if (!$saved['ok']) {
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], $this->toolKey);
        ToolOutputService::streamDownload($convertedPath, $convertedName, $mime);
    }

    private function convertedName(string $originalName, string $method): string
    {
        $base = pathinfo($originalName, PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9_\- ]/', '', $base) ?: 'converted';
        if ($method === 'text') {
            return $base . '-converted.txt';
        }
        return $base . '-converted.docx';
    }

    /** Delete pending .docx conversions older than 1 hour. */
    private function pruneStaleDocx(int $shopId): void
    {
        $pending = $_SESSION['bijoy_docx'] ?? [];
        foreach ($pending as $token => $item) {
            if (!is_array($item) || (int) ($item['shop_id'] ?? 0) !== $shopId) {
                continue;
            }
            if (time() - (int) ($item['created_at'] ?? 0) > 3600) {
                @unlink((string) ($item['converted_path'] ?? ''));
                @unlink((string) ($item['original_path'] ?? ''));
                unset($_SESSION['bijoy_docx'][$token]);
            }
        }
    }
}
