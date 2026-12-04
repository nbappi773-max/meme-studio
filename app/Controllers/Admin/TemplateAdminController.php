<?php
/**
 * Meme Studio — Admin TemplateAdminController (M6, FR-TPL-01, FR-ICON-05).
 * Admin side of the template library: add/edit/deactivate/re-categorise
 * system templates and their categories. Direct PDO is used because M3's
 * Template model does not exist yet — no duplicate model is created here.
 * Shop-created templates (shop_templates) are private to their shop and
 * are never listed or edited from this screen.
 */
declare(strict_types=1);

class TemplateAdminController
{
    private function admin(): array
    {
        return Auth::user();
    }

    private function checkCsrf(string $backTo, array $query = []): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect($backTo, $query);
        }
    }

    public function index(): void
    {
        $categoryId = (int) ($_GET['category_id'] ?? 0);
        [$page, $perPage, $offset] = AdminService::pageParams();
        $result = AdminService::templates($categoryId > 0 ? $categoryId : null, $perPage, $offset);
        View::render('admin/templates/list', [
            'title' => t('admin.templates'),
            'templates' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'category_id' => $categoryId,
            'categories' => AdminService::templateCategories(),
        ], 'admin');
    }

    public function create(): void
    {
        View::render('admin/templates/form', [
            'title' => t('admin.template_create'),
            'template' => null,
            'categories' => AdminService::templateCategories(),
        ], 'admin');
    }

    public function store(): void
    {
        $this->checkCsrf('admin/templates/create');
        $data = $this->validatedTemplate();
        if ($data === null) {
            redirect('admin/templates/create');
        }
        AdminService::saveTemplate($data, (int) $this->admin()['id']);
        flash('success', t('admin.template_saved'));
        redirect('admin/templates');
    }

    public function edit(): void
    {
        $template = Database::fetchOne('SELECT * FROM templates WHERE id = :id', ['id' => (int) ($_GET['id'] ?? 0)]);
        if ($template === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'admin');
            return;
        }
        View::render('admin/templates/form', [
            'title' => $template['name_en'],
            'template' => $template,
            'categories' => AdminService::templateCategories(),
        ], 'admin');
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->checkCsrf('admin/templates/edit', ['id' => $id]);
        $data = $this->validatedTemplate();
        if ($data === null) {
            redirect('admin/templates/edit', ['id' => $id]);
        }
        AdminService::saveTemplate($data, (int) $this->admin()['id'], $id);
        flash('success', t('admin.template_saved'));
        redirect('admin/templates');
    }

    public function toggle(): void
    {
        $this->checkCsrf('admin/templates');
        $id = (int) ($_POST['id'] ?? 0);
        $template = Database::fetchOne('SELECT * FROM templates WHERE id = :id', ['id' => $id]);
        if ($template === null) {
            flash('error', t('error.not_found'));
            redirect('admin/templates');
        }
        Database::execute('UPDATE templates SET is_active = :a WHERE id = :id', ['a' => (int) $template['is_active'] !== 1 ? 1 : 0, 'id' => $id]);
        Activity::log((int) $this->admin()['id'], 'admin.template_toggle', 'template', $id, $template['name_en']);
        flash('success', t('admin.template_saved'));
        redirect('admin/templates');
    }

    /** Create or update a template category (icon from the two libraries only). */
    public function saveCategory(): void
    {
        $this->checkCsrf('admin/templates');
        $id = (int) ($_POST['category_id'] ?? 0);
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $nameBn = trim((string) ($_POST['name_bn'] ?? ''));
        $iconLibrary = $_POST['icon_library'] ?? 'lucide';
        $iconName = trim((string) ($_POST['icon_name'] ?? 'layout-template'));
        if ($nameEn === '' || $nameBn === '' || !in_array($iconLibrary, ['lucide', 'fontawesome'], true) || $iconName === '') {
            flash('error', t('admin.template_category_invalid'));
            redirect('admin/templates');
        }
        AdminService::saveTemplateCategory([
            'name_en' => $nameEn,
            'name_bn' => $nameBn,
            'icon_library' => $iconLibrary,
            'icon_name' => $iconName,
            'display_order' => max(0, (int) ($_POST['display_order'] ?? 0)),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ], (int) $this->admin()['id'], $id > 0 ? $id : null);
        flash('success', t('admin.template_category_saved'));
        redirect('admin/templates');
    }

    private function validatedTemplate(): ?array
    {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $nameBn = trim((string) ($_POST['name_bn'] ?? ''));
        $layout = trim((string) ($_POST['layout_data'] ?? ''));
        if ($categoryId <= 0 || $nameEn === '' || $nameBn === '') {
            flash('error', t('admin.template_invalid'));
            return null;
        }
        if ($layout !== '') {
            json_decode($layout);
            if (json_last_error() !== JSON_ERROR_NONE) {
                flash('error', t('admin.template_layout_invalid'));
                return null;
            }
        }
        return [
            'category_id' => $categoryId,
            'name_en' => $nameEn,
            'name_bn' => $nameBn,
            'layout_data' => $layout === '' ? null : $layout,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }
}
