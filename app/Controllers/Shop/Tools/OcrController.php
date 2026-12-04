<?php
/**
 * Meme Studio — OcrController (M3). Handwriting / printed text to editable
 * document (PRD §8.13, FR-TOOL-21). Recognition runs in the browser with
 * Tesseract.js (ocr.js); the recognised text is shown in an EDITABLE
 * correction box — mandatory, never presented as final. Export sends only
 * the shop-corrected text to the server, which builds .docx (PhpWord when
 * installed, else an honestly-labelled .doc fallback — see OcrService) or
 * PDF, saves it to the customer workspace, and counts one use per export.
 */
declare(strict_types=1);

class OcrController extends PassportController
{
    protected string $toolKey = 'ocr';

    public function index(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $data = $this->pageData($user, $shop);
        $data['title'] = t('tools.ocr_title');
        $data['phpword_available'] = OcrService::phpWordAvailable();
        $data['saved'] = (new WorkOutput())->latestForTool((int) $shop['id'], $this->toolKey, 5);
        View::render('shop/tools/ocr', $data, 'shop');
    }

    /** Export the CORRECTED text to .docx/.doc or PDF. One export = one use. */
    public function export(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/tools/ocr');
        }
        TrialGuard::requireNotLocked($user);
        if ($this->isToolLocked($shop)) {
            flash('error', t('tools.locked'));
            redirect('shop/tools/ocr');
        }
        $text = trim((string) ($_POST['corrected_text'] ?? ''));
        if ($text === '') {
            flash('error', t('tools.ocr_empty'));
            redirect('shop/tools/ocr');
        }
        if (mb_strlen($text) > 100000) {
            flash('error', t('tools.ocr_too_long'));
            redirect('shop/tools/ocr');
        }
        $format = (string) ($_POST['format'] ?? 'pdf');
        if (!in_array($format, ['pdf', 'docx'], true)) {
            $format = 'pdf';
        }
        $customerId = $this->customerId($shop);
        if ($customerId === false) {
            flash('error', t('tools.customer_invalid'));
            redirect('shop/tools/ocr');
        }
        $title = trim((string) ($_POST['title'] ?? t('tools.ocr_title')));
        if ($format === 'docx') {
            [$bytes, $filename, $mime, $actualFormat] = OcrService::exportWord($text, $title);
            $fileType = 'document';
        } else {
            $bytes = OcrService::exportPdf($text, $title);
            if ($bytes === null) {
                flash('warning', t('tools.pdf_unavailable_print'));
                redirect('shop/tools/ocr');
            }
            $filename = 'ocr-text.pdf';
            $mime = 'application/pdf';
            $actualFormat = 'pdf';
            $fileType = 'pdf';
        }
        $result = (new WorkOutput())->saveOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $title, ['format' => $actualFormat, 'text' => mb_substr($text, 0, 20000)],
            $bytes, $filename, $mime, $fileType
        );
        if (!$result['ok']) {
            flash('error', $result['reason'] === 'exhausted'
                ? t('trial.uses_exhausted', ['total' => FeatureUsage::trialLimit()])
                : t('error.generic'));
            redirect('shop/tools/ocr');
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $result['output_id'], 'ocr');
        $this->streamDownload($bytes, $filename, $mime);
    }
}
