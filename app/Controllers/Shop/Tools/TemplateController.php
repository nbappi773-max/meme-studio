<?php
/**
 * Meme Studio — TemplateController (M3). Template library (PRD §8.14,
 * FR-TPL-01–04). Shows the 10 categories with system templates (seeded by
 * M3) plus the shop's own templates (private to the shop). A shop can create
 * a template from blank or by copying a system template, edit it, and save
 * it under its own name. Using a template from the library or from a job
 * screen (FR-TPL-03 — the use links carry ?customer_id= / ?job_id= through
 * to the owning tool) produces an output that saves to the customer
 * workspace like any tool output. Producing an output counts one use of the
 * 'templates' feature (FR-TPL-04); browsing, previewing and editing do not.
 *
 * Category routing for "use": CV designs (cat 3) -> CV builder, document
 * layouts (cat 10) -> ready docs, passport sheets (cat 1) -> passport tool,
 * ID layouts (cat 2) -> ID card tool, everything else -> generic fill form
 * on this page, rendered from the template's own field definitions.
 */
declare(strict_types=1);

class TemplateController extends PassportController
{
    protected string $toolKey = 'templates';

    public function index(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        $data = $this->pageData($user, $shop);
        $data['title'] = t('tools.templates_title');
        $data['categories'] = Template::categories();
        $data['counts'] = Template::countsByCategory();
        $data['grouped'] = (new Template())->allGrouped();
        $data['shop_templates'] = (new ShopTemplate())->forShop((int) $shop['id']);
        $data['use_template'] = $this->useTemplate($shop);
        $data['use_fields'] = $data['use_template'] !== null ? TemplateService::formFields($data['use_template']) : [];
        View::render('shop/tools/templates', $data, 'shop');
    }

    /** Resolve ?use_system= / ?use_shop= into a template row (shop-scoped). */
    private function useTemplate(?array $shop): ?array
    {
        $systemId = (int) ($_GET['use_system'] ?? 0);
        if ($systemId > 0) {
            $row = (new Template())->find($systemId);
            if ($row !== null) {
                $row['source'] = 'system';
                // Category-owned tools handle their own templates directly.
                $cat = (int) $row['category_id'];
                if ($cat === 3) {
                    redirect('shop/tools/cv', ['design' => $systemId] + $this->passthrough());
                }
                if ($cat === 10) {
                    redirect('shop/tools/docs', ['template_id' => $systemId] + $this->passthrough());
                }
                if ($cat === 1) {
                    redirect('shop/tools/passport', $this->passthrough());
                }
                if ($cat === 2) {
                    redirect('shop/tools/idcard', $this->passthrough());
                }
                return $row;
            }
        }
        $shopId = (int) ($_GET['use_shop'] ?? 0);
        if ($shopId > 0) {
            $row = (new ShopTemplate())->find($shopId, (int) $shop['id']);
            if ($row !== null) {
                $row['source'] = 'shop';
                return $row;
            }
        }
        return null;
    }

    /** Carry customer_id / job_id through a "use template" redirect (FR-TPL-03). */
    private function passthrough(): array
    {
        $out = [];
        if ((int) ($_GET['customer_id'] ?? 0) > 0) {
            $out['customer_id'] = (int) $_GET['customer_id'];
        }
        if ((int) ($_GET['job_id'] ?? 0) > 0) {
            $out['job_id'] = (int) $_GET['job_id'];
        }
        return $out;
    }

    /** Create or update one of the shop's own templates. No use counted. */
    public function save(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/tools/templates');
        }
        TrialGuard::requireNotLocked($user);
        $name = trim((string) ($_POST['name'] ?? ''));
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $categoryId = $categoryId > 0 ? $categoryId : null;
        $html = TemplateService::sanitizeLayoutHtml((string) ($_POST['layout_html'] ?? '')); // M7: strip scripts/handlers (stored-XSS fix)
        $fieldsRaw = trim((string) ($_POST['fields_json'] ?? ''));
        $fields = [];
        if ($fieldsRaw !== '') {
            $decoded = json_decode($fieldsRaw, true);
            if (!is_array($decoded)) {
                flash('error', t('tools.templates_fields_invalid'));
                redirect('shop/tools/templates');
            }
            $fields = $decoded;
        }
        if ($name === '' || $html === '') {
            flash('error', t('form.required'));
            redirect('shop/tools/templates');
        }
        $layout = ['html' => $html, 'fields' => $fields, 'paper' => in_array($_POST['paper'] ?? 'A4', ['A4', 'Legal'], true) ? $_POST['paper'] : 'A4'];
        $model = new ShopTemplate();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $existing = $model->find($id, (int) $shop['id']);
            if ($existing === null) {
                flash('error', t('error.not_found'));
                redirect('shop/tools/templates');
            }
            $model->update($id, (int) $shop['id'], $categoryId, $name, $layout);
            Activity::log((int) $user['id'], 'templates.update', 'shop_template', $id, $name);
        } else {
            $id = $model->create((int) $shop['id'], $categoryId, $name, $layout, (int) $user['id']);
            Activity::log((int) $user['id'], 'templates.create', 'shop_template', $id, $name);
        }
        flash('success', t('tools.templates_saved'));
        redirect('shop/tools/templates');
    }

    /** Copy a system template into the shop's own templates. No use counted. */
    public function copy(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/tools/templates');
        }
        TrialGuard::requireNotLocked($user);
        $system = (new Template())->find((int) ($_POST['template_id'] ?? 0));
        if ($system === null) {
            flash('error', t('error.not_found'));
            redirect('shop/tools/templates');
        }
        $name = trim((string) ($_POST['name'] ?? '')) !== ''
            ? trim((string) $_POST['name'])
            : Template::displayName($system) . ' — ' . t('tools.templates_my_copy');
        $id = (new ShopTemplate())->copyFromSystem((int) $shop['id'], $system, $name, (int) $user['id']);
        Activity::log((int) $user['id'], 'templates.copy', 'shop_template', $id, $name);
        flash('success', t('tools.templates_saved'));
        redirect('shop/tools/templates');
    }

    /** Delete one of the shop's own templates (system templates are Admin-only). */
    public function delete(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/tools/templates');
        }
        TrialGuard::requireNotLocked($user);
        (new ShopTemplate())->delete((int) ($_POST['id'] ?? 0), (int) $shop['id']);
        flash('success', t('common.success'));
        redirect('shop/tools/templates');
    }

    /**
     * Produce an output from a (system or shop) template: render to PDF,
     * save to the customer workspace, count ONE 'templates' use (FR-TPL-04),
     * and stream the PDF. Browsing/previewing never reaches this method.
     */
    public function export(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/tools/templates');
        }
        TrialGuard::requireNotLocked($user);
        if ($this->isToolLocked($shop)) {
            flash('error', t('tools.locked'));
            redirect('shop/tools/templates');
        }
        $template = $this->exportTemplate($shop);
        if ($template === null) {
            flash('error', t('error.not_found'));
            redirect('shop/tools/templates');
        }
        $fields = TemplateService::formFields($template);
        $values = [];
        foreach ($fields as $field) {
            $values[$field['key']] = trim((string) ($_POST['field_' . $field['key']] ?? ''));
        }
        $customerId = $this->customerId($shop);
        if ($customerId === false) {
            flash('error', t('tools.customer_invalid'));
            redirect('shop/tools/templates');
        }
        $pdf = TemplateService::renderPdf($template, $values);
        if ($pdf === null) {
            flash('warning', t('tools.pdf_unavailable_print'));
            redirect('shop/tools/templates');
        }
        $name = (string) ($template['name'] ?? $template['name_en'] ?? 'template');
        $filename = mb_substr((string) preg_replace('/[^\p{L}\p{N}_\-]+/u', '-', $name), 0, 80) . '.pdf';
        $result = (new WorkOutput())->saveOutput(
            (int) $shop['id'], (int) $user['id'], $this->toolKey, $customerId,
            $name, ['template_id' => (int) $template['id'], 'source' => $template['source'] ?? 'system', 'values' => $values],
            $pdf, $filename, 'application/pdf', 'pdf'
        );
        if (!$result['ok']) {
            flash('error', $result['reason'] === 'exhausted'
                ? t('trial.uses_exhausted', ['total' => FeatureUsage::trialLimit()])
                : t('error.generic'));
            redirect('shop/tools/templates');
        }
        Activity::log((int) $user['id'], 'tools.output_saved', 'work_output', $result['output_id'], 'templates');
        $this->streamDownload($pdf, $filename, 'application/pdf');
    }

    private function exportTemplate(?array $shop): ?array
    {
        $source = (string) ($_POST['source'] ?? 'system');
        $id = (int) ($_POST['template_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        if ($source === 'shop') {
            $row = (new ShopTemplate())->find($id, (int) $shop['id']);
            if ($row !== null) {
                $row['source'] = 'shop';
            }
            return $row;
        }
        $row = (new Template())->find($id);
        if ($row !== null) {
            $row['source'] = 'system';
        }
        return $row;
    }
}
