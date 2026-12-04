<?php
/**
 * Meme Studio — PdfToolsController (M4). The seven PDF tools (PRD §8.8,
 * FR-TOOL-15/16). Merge / split / reorder / page numbers run server-side
 * on vendored FPDI + TCPDF. Compress uses Ghostscript when present, else
 * an honestly-labelled FPDI re-save. PDF to image uses Ghostscript /
 * Poppler when present, else the browser PDF.js fallback. PDF to text is
 * a pure-PHP extractor for text-based PDFs; scanned PDFs are reported and
 * linked to the OCR tool. Every tool shows page count + size before
 * processing and output size after; Admin maxima (25 MB / 200 pages by
 * default) produce a clear message, not a failure. One completed output
 * counts exactly one use (FR-TOOL-22).
 */
declare(strict_types=1);

class PdfToolsController
{
    /** The seven tool keys on this page, in display order. */
    public const TOOLS = ['pdf_merge', 'pdf_split', 'pdf_reorder', 'pdf_compress', 'pdf_to_image', 'pdf_to_text', 'pdf_pagenum'];

    public function show(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $shopId = (int) $shop['id'];
        $data = ToolOutputService::pageData('pdf_merge');
        $data['title'] = t('tools.pdf_title');
        $data['tools'] = self::TOOLS;
        $data['remaining_by_tool'] = [];
        $data['locked_by_tool'] = [];
        foreach (self::TOOLS as $key) {
            $data['remaining_by_tool'][$key] = FeatureUsage::remaining($shopId, $key);
            $data['locked_by_tool'][$key] = ToolOutputService::isToolLocked($shop, $key);
        }
        $data['fpdi_ready'] = PdfToolsService::fpdiReady();
        $data['tcpdf_available'] = PdfService::tcpdfAvailable();
        $data['ghostscript'] = PdfToolsService::ghostscriptAvailable();
        $data['poppler'] = PdfToolsService::popplerAvailable();
        $data['max_pdf_mb'] = Settings::getInt('max_pdf_mb', 25);
        $data['max_pdf_pages'] = Settings::getInt('max_pdf_pages', 200);
        $data['max_bulk'] = ToolOutputService::maxBulkFiles();
        $data['saved'] = (new WorkOutput())->latestForTool($shopId, 'pdf_merge', 5);
        View::render('shop/tools/pdf_tools', $data, 'shop');
    }

    /** POST: inspect a PDF — page count + size BEFORE processing (FR-TOOL-15). */
    public function inspect(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.csrf')], 403);
        }
        TrialGuard::requireNotLocked($user);
        $file = $_FILES['pdf'] ?? null;
        if (!is_array($file)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.no_file')], 400);
        }
        $err = ToolOutputService::validateUpload($file, ToolOutputService::PDF_MIME, ToolOutputService::maxPdfBytes(), ['pdf']);
        if ($err !== '') {
            ToolOutputService::json(['ok' => false, 'error' => t($err)], 400);
        }
        $pages = PdfToolsService::pageCount((string) $file['tmp_name']);
        $limitError = PdfToolsService::checkLimits((string) $file['tmp_name'], $pages);
        ToolOutputService::json([
            'ok' => true,
            'pages' => $pages,
            'bytes' => (int) $file['size'],
            'size_human' => ToolOutputService::formatBytes((int) $file['size']),
            'limit_error' => $limitError !== '' ? t('tools.' . $limitError) : '',
            'name' => (string) $file['name'],
        ]);
    }

    /** POST: merge 2+ PDFs in order. Streams the merged PDF. */
    public function merge(): void
    {
        $this->runPdfTool('pdf_merge', function (array $paths, string $dest): ?array {
            /* Shop-set order: JSON list of indices into the uploaded files. */
            $order = json_decode((string) ($_POST['order'] ?? '[]'), true);
            if (is_array($order) && $order !== []) {
                $ordered = [];
                foreach ($order as $idx) {
                    $idx = (int) $idx;
                    if (isset($paths[$idx])) {
                        $ordered[] = $paths[$idx];
                    }
                }
                if (count($ordered) === count($paths)) {
                    $paths = $ordered;
                }
            }
            $bytes = PdfToolsService::merge($paths, $dest);
            return $bytes === null ? null : ['bytes' => $bytes, 'name' => 'merged-' . date('Y-m-d') . '.pdf', 'mime' => 'application/pdf', 'type' => 'pdf'];
        }, true);
    }

    /** POST: split — one file per page, or page ranges. Streams PDF or ZIP. */
    public function split(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, 'pdf_split');
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $file = $this->singlePdf('pdf_split');
        if ($file === null) {
            return; // singlePdf already answered
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $mode = ($_POST['mode'] ?? 'pages') === 'range' ? 'range' : 'pages';
        $ranges = [];
        if ($mode === 'range') {
            $decoded = json_decode((string) ($_POST['ranges'] ?? '[]'), true);
            if (is_array($decoded)) {
                foreach ($decoded as $r) {
                    if (is_array($r) && count($r) === 2) {
                        $ranges[] = [(int) $r[0], (int) $r[1]];
                    }
                }
            }
            if ($ranges === []) {
                ToolOutputService::json(['ok' => false, 'error' => t('tools.pdf_split_no_range')], 400);
            }
        }
        $dir = ToolOutputService::tempDir((int) $shop['id'], 'pdf_split');
        $parts = PdfToolsService::split((string) $file['tmp_name'], $dir, $mode === 'pages' ? 'pages' : $ranges);
        if ($parts === []) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.generic')], 500);
        }
        if (count($parts) === 1) {
            $this->finishSingle($shop, $user, 'pdf_split', $customerId, $parts[0], 'split-' . date('Y-m-d') . '.pdf', 'application/pdf', 'pdf', ['mode' => $mode, 'parts' => 1]);
            return;
        }
        $entries = [];
        foreach ($parts as $part) {
            $entries[basename($part)] = $part;
        }
        $zip = ToolOutputService::tempFile((int) $shop['id'], 'pdf_split', 'zip');
        if (!ToolOutputService::buildZip($entries, $zip)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.generic')], 500);
        }
        $this->finishSingle($shop, $user, 'pdf_split', $customerId, $zip, 'split-' . date('Y-m-d') . '.zip', 'application/zip', 'output', ['mode' => $mode, 'parts' => count($parts), 'bulk' => true]);
    }

    /** POST: reorder pages by drag order. Streams the reordered PDF. */
    public function reorder(): void
    {
        $this->runPdfTool('pdf_reorder', function (array $paths, string $dest): ?array {
            $order = json_decode((string) ($_POST['order'] ?? '[]'), true);
            if (!is_array($order) || $order === []) {
                return null;
            }
            $bytes = PdfToolsService::reorder($paths[0], array_map('intval', $order), $dest);
            return $bytes === null ? null : ['bytes' => $bytes, 'name' => 'reordered-' . date('Y-m-d') . '.pdf', 'mime' => 'application/pdf', 'type' => 'pdf'];
        }, false);
    }

    /** POST: compress. Streams the PDF + reports the method honestly. */
    public function compress(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, 'pdf_compress');
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $file = $this->singlePdf('pdf_compress');
        if ($file === null) {
            return;
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $quality = in_array(($_POST['quality'] ?? 'screen'), ['screen', 'ebook', 'print'], true) ? (string) $_POST['quality'] : 'screen';
        $dest = ToolOutputService::tempFile((int) $shop['id'], 'pdf_compress', 'pdf');
        $result = PdfToolsService::compress((string) $file['tmp_name'], $dest, $quality);
        if ($result === null) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.pdf_compress_unavailable')], 500);
        }
        $name = 'compressed-' . date('Y-m-d') . '.pdf';
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], 'pdf_compress', $customerId,
            $name,
            ['quality' => $quality, 'method' => $result['method'], 'before_bytes' => $result['before'], 'after_bytes' => $result['bytes']],
            $dest, $name, 'application/pdf', 'pdf'
        );
        if (!$saved['ok']) {
            @unlink($dest);
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], 'pdf_compress');
        /* The method + sizes travel as response headers so the download
         * still starts immediately and the UI can show the honest label. */
        header('X-PDF-Method: ' . $result['method']);
        header('X-PDF-Before: ' . $result['before']);
        header('X-PDF-After: ' . $result['bytes']);
        ToolOutputService::streamDownload($dest, $name, 'application/pdf');
    }

    /** POST: PDF to images. Streams a ZIP, or answers browser-fallback JSON. */
    public function toImage(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, 'pdf_to_image');
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $file = $this->singlePdf('pdf_to_image');
        if ($file === null) {
            return;
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $format = ($_POST['format'] ?? 'jpg') === 'png' ? 'png' : 'jpg';
        $dpi = max(72, min(300, (int) ($_POST['dpi'] ?? 150)));
        $dir = ToolOutputService::tempDir((int) $shop['id'], 'pdf_to_image');
        $result = PdfToolsService::toImages((string) $file['tmp_name'], $dir, $format, $dpi);
        if ($result['method'] === 'browser') {
            /* No server renderer: the browser renders with PDF.js instead.
             * Nothing is saved or counted yet — the JS fallback saves the
             * finished ZIP through saveBulk() when it is done. */
            ToolOutputService::json([
                'ok' => true,
                'fallback' => 'browser',
                'pages' => $result['pages'] ?? 0,
                'message' => t('tools.pdf_to_image_browser'),
            ]);
        }
        $entries = [];
        foreach ($result['files'] as $i => $path) {
            $entries['page-' . ($i + 1) . '.' . $format] = $path;
        }
        $zip = ToolOutputService::tempFile((int) $shop['id'], 'pdf_to_image', 'zip');
        if (!ToolOutputService::buildZip($entries, $zip)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.generic')], 500);
        }
        $this->finishSingle($shop, $user, 'pdf_to_image', $customerId, $zip, 'pdf-images-' . date('Y-m-d') . '.zip', 'application/zip', 'output', ['format' => $format, 'dpi' => $dpi, 'method' => $result['method'], 'pages' => count($entries), 'bulk' => true]);
    }

    /** POST: PDF to text. Streams a .txt, or answers scanned=true. */
    public function toText(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, 'pdf_to_text');
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $file = $this->singlePdf('pdf_to_text');
        if ($file === null) {
            return;
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        $result = PdfToolsService::toText((string) $file['tmp_name']);
        if ($result['scanned']) {
            ToolOutputService::json([
                'ok' => false,
                'scanned' => true,
                'pages' => $result['pages'],
                'error' => t('tools.pdf_scanned'),
            ], 422);
        }
        $tmp = ToolOutputService::tempFile((int) $shop['id'], 'pdf_to_text', 'txt');
        file_put_contents($tmp, $result['text']);
        $name = pathinfo((string) $file['name'], PATHINFO_FILENAME) . '.txt';
        $this->finishSingle($shop, $user, 'pdf_to_text', $customerId, $tmp, $name, 'text/plain', 'document', ['pages' => $result['pages']]);
    }

    /** POST: add page numbers. Streams the numbered PDF. */
    public function pagenum(): void
    {
        $this->runPdfTool('pdf_pagenum', function (array $paths, string $dest): ?array {
            $position = in_array(($_POST['position'] ?? 'bc'), ['tl', 'tc', 'tr', 'bl', 'bc', 'br'], true) ? (string) $_POST['position'] : 'bc';
            $format = in_array(($_POST['format'] ?? 'n'), ['n', 'page-n', 'n-of-total'], true) ? (string) $_POST['format'] : 'n';
            $bytes = PdfToolsService::addPageNumbers($paths[0], $dest, $position, $format);
            return $bytes === null ? null : ['bytes' => $bytes, 'name' => 'numbered-' . date('Y-m-d') . '.pdf', 'mime' => 'application/pdf', 'type' => 'pdf'];
        }, false);
    }

    /** POST: save a browser-rendered PDF-to-image ZIP (PDF.js fallback). One use. */
    public function saveBulk(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, 'pdf_to_image');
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
        $tmp = ToolOutputService::tempFile((int) $shop['id'], 'pdf_to_image', 'zip');
        file_put_contents($tmp, $bytes);
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], 'pdf_to_image', $customerId,
            'pdf-images-' . date('Y-m-d') . '.zip',
            ['method' => 'browser', 'pages' => $count, 'bulk' => true],
            $tmp, 'pdf-images-' . date('Y-m-d') . '.zip', 'application/zip', 'output'
        );
        @unlink($tmp);
        if (!$saved['ok']) {
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], 'pdf_to_image');
        ToolOutputService::json(['ok' => true, 'output_id' => $saved['output_id']]);
    }

    /* ------------------------------ helpers ----------------------------- */

    /**
     * Shared flow for merge / reorder / pagenum: one or more PDFs in,
     * one PDF out (save + count once + stream).
     */
    private function runPdfTool(string $toolKey, callable $work, bool $multi): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $guard = ToolOutputService::guardPost($shop, $toolKey);
        if ($guard !== null) {
            ToolOutputService::json($guard, $guard['status']);
        }
        $files = $multi ? $this->reorderFiles($_FILES['pdfs'] ?? null) : [];
        if (!$multi) {
            $single = $this->singlePdf($toolKey);
            if ($single === null) {
                return;
            }
            $files = [$single];
        }
        if ($multi && count($files) < 2) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.pdf_merge_need_two')], 400);
        }
        $customerId = ToolOutputService::customerIdFromPost($shop);
        if ($customerId === false) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.customer_invalid')], 400);
        }
        if (!PdfToolsService::fpdiReady()) {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.pdf_fpdi_missing')], 500);
        }
        $paths = [];
        foreach ($files as $file) {
            $err = ToolOutputService::validateUpload($file, ToolOutputService::PDF_MIME, ToolOutputService::maxPdfBytes(), ['pdf']);
            if ($err !== '') {
                ToolOutputService::json(['ok' => false, 'error' => t($err)], 400);
            }
            $pages = PdfToolsService::pageCount((string) $file['tmp_name']);
            $limitError = PdfToolsService::checkLimits((string) $file['tmp_name'], $pages);
            if ($limitError !== '') {
                ToolOutputService::json(['ok' => false, 'error' => t('tools.' . $limitError)], 400);
            }
            $paths[] = (string) $file['tmp_name'];
        }
        $dest = ToolOutputService::tempFile((int) $shop['id'], $toolKey, 'pdf');
        $result = $work($paths, $dest);
        if ($result === null || !is_file($dest)) {
            @unlink($dest);
            ToolOutputService::json(['ok' => false, 'error' => t('error.generic')], 500);
        }
        $this->finishSingle($shop, $user, $toolKey, $customerId, $dest, $result['name'], $result['mime'], $result['type'], ['bytes' => $result['bytes']]);
    }

    /** Validate + return the single uploaded PDF, or answer JSON and null. */
    private function singlePdf(string $toolKey): ?array
    {
        $file = $_FILES['pdf'] ?? null;
        if (!is_array($file)) {
            ToolOutputService::json(['ok' => false, 'error' => t('error.no_file')], 400);
        }
        $err = ToolOutputService::validateUpload($file, ToolOutputService::PDF_MIME, ToolOutputService::maxPdfBytes(), ['pdf']);
        if ($err !== '') {
            ToolOutputService::json(['ok' => false, 'error' => t($err)], 400);
        }
        $pages = PdfToolsService::pageCount((string) $file['tmp_name']);
        $limitError = PdfToolsService::checkLimits((string) $file['tmp_name'], $pages);
        if ($limitError !== '') {
            ToolOutputService::json(['ok' => false, 'error' => t('tools.' . $limitError)], 400);
        }
        return $file;
    }

    /** Save one finished file (one use) and stream it to the browser. */
    private function finishSingle(?array $shop, ?array $user, string $toolKey, ?int $customerId, string $path, string $name, string $mime, string $type, array $settings): void
    {
        $saved = ToolOutputService::saveFileOutput(
            (int) $shop['id'], (int) $user['id'], $toolKey, $customerId,
            $name, $settings, $path, $name, $mime, $type
        );
        if (!$saved['ok']) {
            @unlink($path);
            ToolOutputService::saveErrorJson($saved);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $saved['output_id'], $toolKey);
        ToolOutputService::streamDownload($path, $name, $mime);
    }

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
}
