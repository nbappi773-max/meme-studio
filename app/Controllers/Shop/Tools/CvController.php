<?php
/**
 * Meme Studio — CvController (M3). CV builder (PRD §8.4, FR-TOOL-06/07).
 * Designs come from the template library, category 3 — at least 4, Tailwind
 * designs. One data array, so switching designs keeps the entered data.
 * Photo is placeable on designs that support one (square-cropped in the
 * browser). Export is a clean PDF (TCPDF server-side) + browser print.
 * The entered CV data is saved to the customer workspace (work_outputs
 * settings) so the CV can be re-edited and re-exported without re-typing.
 * A draft save (no file) never counts as a use; an export counts once.
 */
declare(strict_types=1);

class CvController extends PassportController
{
    protected string $toolKey = 'cv';

    public function index(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $data = $this->pageData($user, $shop);
        $data['title'] = t('tools.cv_title');
        $data['designs'] = CvService::designs();
        $data['selected_design_id'] = (int) ($_GET['design'] ?? $data['designs'][0]['id'] ?? 0);
        $data['saved'] = (new WorkOutput())->latestForTool((int) $shop['id'], $this->toolKey, 5);
        $data['load_data'] = null;
        $loadId = (int) ($_GET['load_output'] ?? 0);
        if ($loadId > 0) {
            $loaded = (new WorkOutput())->find($loadId, (int) $shop['id']);
            if ($loaded !== null && $loaded['tool_key'] === 'cv') {
                $settings = json_decode((string) ($loaded['settings'] ?? ''), true);
                if (is_array($settings) && isset($settings['cv'])) {
                    $data['load_data'] = $settings['cv'];
                    $data['selected_design_id'] = (int) ($settings['design_id'] ?? $data['selected_design_id']);
                }
            }
        }
        View::render('shop/tools/cv', $data, 'shop');
    }

    /** Export the CV as a PDF: save to workspace + count one use + stream. */
    public function export(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/tools/cv');
        }
        TrialGuard::requireNotLocked($user);
        if ($this->isToolLocked($shop)) {
            flash('error', t('tools.locked'));
            redirect('shop/tools/cv');
        }
        [$cv, $errors] = CvService::parseInput($_POST);
        $designId = (int) ($_POST['design_id'] ?? 0);
        $design = CvService::findDesign($designId);
        if ($design === null) {
            $errors['design'] = t('tools.cv_no_design');
        }
        $photo = $this->base64Bytes((string) ($_POST['photo_data'] ?? ''), 'image/');
        if ($photo !== null && strlen($photo) > 0 && strlen($photo) < 2 * 1024 * 1024) {
            $cv['photo'] = 'data:image/jpeg;base64,' . base64_encode($photo);
        }
        if ($errors !== []) {
            keep_old_input($_POST);
            flash('error', reset($errors));
            redirect('shop/tools/cv');
        }
        $customerId = $this->customerId($shop);
        if ($customerId === false) {
            flash('error', t('tools.customer_invalid'));
            redirect('shop/tools/cv');
        }
        $pdf = CvService::exportPdf($design, $cv);
        if ($pdf === null) {
            // TCPDF missing: the CV data is still saved, print from browser.
            (new WorkOutput())->saveOutput(
                (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
                $cv['full_name'], ['cv' => $cv, 'design_id' => $designId]
            );
            flash('warning', t('tools.pdf_unavailable_print'));
            redirect('shop/tools/cv');
        }
        $filename = $this->cvFilename($cv['full_name']);
        $result = (new WorkOutput())->saveOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $cv['full_name'], ['cv' => $cv, 'design_id' => $designId],
            $pdf, $filename, 'application/pdf', 'pdf'
        );
        if (!$result['ok']) {
            flash('error', $result['reason'] === 'exhausted'
                ? t('trial.uses_exhausted', ['total' => FeatureUsage::trialLimit()])
                : t('error.generic'));
            redirect('shop/tools/cv');
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $result['output_id'], 'cv');
        $this->streamDownload($pdf, $filename, 'application/pdf');
    }

    /** Save the CV data as a draft (no file, no use counted) for re-editing. */
    public function saveDraft(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/tools/cv');
        }
        TrialGuard::requireNotLocked($user);
        [$cv, $errors] = CvService::parseInput($_POST);
        $photo = $this->base64Bytes((string) ($_POST['photo_data'] ?? ''), 'image/');
        if ($photo !== null && strlen($photo) > 0 && strlen($photo) < 2 * 1024 * 1024) {
            $cv['photo'] = 'data:image/jpeg;base64,' . base64_encode($photo);
        }
        if ($errors !== []) {
            keep_old_input($_POST);
            flash('error', reset($errors));
            redirect('shop/tools/cv');
        }
        $customerId = $this->customerId($shop);
        if ($customerId === false) {
            flash('error', t('tools.customer_invalid'));
            redirect('shop/tools/cv');
        }
        $designId = (int) ($_POST['design_id'] ?? 0);
        $result = (new WorkOutput())->saveOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $cv['full_name'] . ' — ' . t('tools.cv_draft'),
            ['cv' => $cv, 'design_id' => $designId, 'draft' => true]
        );
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? t('tools.cv_draft_saved') : t('error.generic'));
        redirect('shop/tools/cv');
    }

    private function cvFilename(string $fullName): string
    {
        $name = preg_replace('/[^\p{L}\p{N}_\- ]+/u', '', $fullName) ?? '';
        $name = trim((string) preg_replace('/\s+/', '-', $name));
        return ($name !== '' ? mb_substr($name, 0, 60) : 'cv') . '-cv.pdf';
    }
}
