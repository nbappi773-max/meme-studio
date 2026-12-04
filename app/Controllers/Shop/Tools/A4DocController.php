<?php
/**
 * Meme Studio — A4DocController (M3). Photo to clean A4 document (PRD §8.3,
 * FR-TOOL-05). Phone photo of a document, corner-drag perspective correction
 * + straighten (canvas homography in a4doc.js; OpenCV.js optional when it
 * loads), clean B&W / colour enhance, fitted on A4, print-ready PDF
 * (jsPDF). Multi-page input combines into one PDF in the order shown.
 * Save flow is shared with PassportController::saveClientPdf().
 */
declare(strict_types=1);

class A4DocController extends PassportController
{
    protected string $toolKey = 'a4doc';

    public function index(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $data = $this->pageData($user, $shop);
        $data['title'] = t('tools.a4doc_title');
        $data['saved'] = (new WorkOutput())->latestForTool((int) $shop['id'], $this->toolKey, 5);
        View::render('shop/tools/a4doc', $data, 'shop');
    }

    /** Save a finished A4 document PDF (one or many pages). JSON. */
    public function save(): void
    {
        $this->saveClientPdf(
            t('tools.a4doc_title'),
            ['mode', 'pages'],
            'a4-document.pdf',
            null
        );
    }
}
