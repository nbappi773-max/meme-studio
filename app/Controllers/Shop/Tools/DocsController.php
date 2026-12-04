<?php
/**
 * Meme Studio — DocsController (M3). Ready-made documents (PRD §8.5,
 * FR-TOOL-08/09). The document types are templates in category 10 of the
 * template library — dolil, abedon, prottoyon at minimum — so the Admin can
 * add more types without a code change (M6): this controller never hard-codes
 * a document-type list; it reads category 10. Each type presents a simple
 * form built from the template's own field definitions, a live preview, and
 * exports a print-ready PDF on the template's paper size. Filled data +
 * finished document are saved to the customer workspace for correction and
 * reprinting.
 */
declare(strict_types=1);

class DocsController extends PassportController
{
    protected string $toolKey = 'docs';

    public function index(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $data = $this->pageData($user, $shop);
        $data['title'] = t('tools.docs_title');
        $data['types'] = (new Template())->forCategory(10);
        $selectedId = (int) ($_GET['template_id'] ?? $data['types'][0]['id'] ?? 0);
        $selected = null;
        foreach ($data['types'] as $type) {
            if ((int) $type['id'] === $selectedId) {
                $selected = $type;
                break;
            }
        }
        $data['selected'] = $selected ?? ($data['types'][0] ?? null);
        $data['fields'] = $data['selected'] !== null ? TemplateService::formFields($data['selected']) : [];
        $data['saved'] = (new WorkOutput())->latestForTool((int) $shop['id'], $this->toolKey, 5);
        View::render('shop/tools/docs', $data, 'shop');
    }

    /** Export the filled document as a PDF: save + count one use + stream. */
    public function export(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/tools/docs');
        }
        TrialGuard::requireNotLocked($user);
        if ($this->isToolLocked($shop)) {
            flash('error', t('tools.locked'));
            redirect('shop/tools/docs');
        }
        $templateId = (int) ($_POST['template_id'] ?? 0);
        $template = (new Template())->find($templateId);
        if ($template === null || (int) $template['category_id'] !== 10) {
            flash('error', t('tools.docs_no_type'));
            redirect('shop/tools/docs');
        }
        $fields = TemplateService::formFields($template);
        $values = [];
        $missing = [];
        foreach ($fields as $field) {
            $value = trim((string) ($_POST['field_' . $field['key']] ?? ''));
            if ($field['required'] && $value === '') {
                $missing[] = $field['label'];
            }
            $values[$field['key']] = $value;
        }
        if ($missing !== []) {
            keep_old_input($_POST);
            flash('error', t('tools.docs_missing') . ': ' . implode(', ', $missing));
            redirect('shop/tools/docs', ['template_id' => $templateId]);
        }
        $customerId = $this->customerId($shop);
        if ($customerId === false) {
            flash('error', t('tools.customer_invalid'));
            redirect('shop/tools/docs');
        }
        $pdf = TemplateService::renderPdf($template, $values);
        if ($pdf === null) {
            flash('warning', t('tools.pdf_unavailable_print'));
            redirect('shop/tools/docs', ['template_id' => $templateId]);
        }
        $title = Template::displayName($template) . ' — ' . ($values['applicant_name'] ?? $values['name'] ?? '');
        $filename = $this->docFilename($template, $values);
        $result = (new WorkOutput())->saveOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            trim($title), ['template_id' => $templateId, 'values' => $values, 'paper' => $template['paper']],
            $pdf, $filename, 'application/pdf', 'pdf'
        );
        if (!$result['ok']) {
            flash('error', $result['reason'] === 'exhausted'
                ? t('trial.uses_exhausted', ['total' => FeatureUsage::trialLimit()])
                : t('error.generic'));
            redirect('shop/tools/docs', ['template_id' => $templateId]);
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $result['output_id'], 'docs');
        $this->streamDownload($pdf, $filename, 'application/pdf');
    }

    private function docFilename(array $template, array $values): string
    {
        $base = preg_replace('/[^\p{L}\p{N}_\-]+/u', '-', (string) ($template['name_en'] ?? 'document')) ?? 'document';
        $who = preg_replace('/[^\p{L}\p{N}_\-]+/u', '-', (string) ($values['applicant_name'] ?? $values['name'] ?? '')) ?? '';
        $name = trim($base . ($who !== '' ? '-' . $who : ''), '-');
        return mb_substr($name, 0, 80) . '.pdf';
    }
}
