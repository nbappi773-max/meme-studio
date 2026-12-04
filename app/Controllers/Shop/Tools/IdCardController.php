<?php
/**
 * Meme Studio — IdCardController (M3). ID card layout (PRD §8.2, FR-TOOL-04).
 * Front + back upload, auto-crop each side (Cropper.js, card ratio), both
 * sides at actual size (85.6 × 54 mm, ISO/IEC 7810 ID-1) on one A4 page,
 * colour / B&W choice, front-only layout option, PDF export (jsPDF).
 * Save flow is shared with PassportController::saveClientPdf().
 */
declare(strict_types=1);

class IdCardController extends PassportController
{
    protected string $toolKey = 'idcard';

    public function index(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $data = $this->pageData($user, $shop);
        $data['title'] = t('tools.idcard_title');
        $data['card_w_mm'] = 85.6;
        $data['card_h_mm'] = 54.0;
        $data['saved'] = (new WorkOutput())->latestForTool((int) $shop['id'], $this->toolKey, 5);
        View::render('shop/tools/idcard', $data, 'shop');
    }

    /** Save a finished ID-card A4 PDF. JSON. */
    public function save(): void
    {
        $this->saveClientPdf(
            t('tools.idcard_title'),
            ['layout', 'colour'],
            'id-card-a4.pdf',
            null
        );
    }
}
