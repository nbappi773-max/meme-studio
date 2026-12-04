<?php
/**
 * Meme Studio — Admin ToolController (M6, FR-ADMIN-08/09/10/11, FR-ICON-05).
 * Tools registry UI: bn+en names, icon (Lucide / Font Awesome library +
 * name — uploaded images are NOT accepted as icons), description, route,
 * type built-in|link, link URL + open mode (frame / new tab), display
 * order, published switch, plans included, trial availability.
 * Publishing is immediate: the shop tools home renders from
 * ToolsRegistry::publishedForPlan() only, so switching a tool on/off or
 * changing its plan gating applies at once and never deletes shop data
 * or saved outputs. Link tools are labelled as leaving Meme Studio and
 * never receive customer files (enforced by never passing files to them —
 * the shop side only opens the URL).
 */
declare(strict_types=1);

class ToolController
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
        View::render('admin/tools/list', [
            'title' => t('admin.tools'),
            'tools' => ToolsRegistry::all(),
            'plans' => (new Plan())->all(),
        ], 'admin');
    }

    public function create(): void
    {
        View::render('admin/tools/form', [
            'title' => t('admin.tool_create'),
            'tool' => null,
            'plans' => (new Plan())->all(),
            'icon_choices' => $this->iconChoices(),
        ], 'admin');
    }

    public function store(): void
    {
        $this->checkCsrf('admin/tools/create');
        $data = $this->validatedTool(null);
        if ($data === null) {
            redirect('admin/tools/create');
        }
        $id = AdminService::createTool($data, (int) $this->admin()['id']);
        flash('success', t('admin.tool_saved'));
        redirect('admin/tools/edit', ['id' => $id]);
    }

    public function edit(): void
    {
        $tool = (new Tool())->find((int) ($_GET['id'] ?? 0));
        if ($tool === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'admin');
            return;
        }
        View::render('admin/tools/form', [
            'title' => $tool['name_en'],
            'tool' => $tool,
            'plans' => (new Plan())->all(),
            'icon_choices' => $this->iconChoices(),
        ], 'admin');
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $this->checkCsrf('admin/tools/edit', ['id' => $id]);
        $data = $this->validatedTool($id);
        if ($data === null) {
            redirect('admin/tools/edit', ['id' => $id]);
        }
        $wasPublished = (int) ((new Tool())->find($id)['published'] ?? 0);
        unset($data['key']); // Registry key is immutable (ARCH §7 identity).
        (new Tool())->update($id, $data);
        // CORE-GAP: M1 Tool::update()'s allow-list has no link_open_mode
        // (the column is new in migration 006), so it is saved here
        // directly instead of editing the M1 model.
        Database::execute(
            'UPDATE tools SET link_open_mode = :mode WHERE id = :id',
            ['mode' => $data['link_open_mode'], 'id' => $id]
        );
        $nowPublished = (int) $data['published'];
        Activity::log(
            (int) $this->admin()['id'],
            $nowPublished !== $wasPublished ? ($nowPublished === 1 ? 'admin.tool_publish' : 'admin.tool_unpublish') : 'admin.tool_update',
            'tool', $id, $data['name_en'] . ' — published=' . $nowPublished . ', plans=' . $data['plans']
        );
        flash('success', t('admin.tool_saved'));
        redirect('admin/tools');
    }

    public function toggle(): void
    {
        $this->checkCsrf('admin/tools');
        $id = (int) ($_POST['id'] ?? 0);
        $tool = (new Tool())->find($id);
        if ($tool === null) {
            flash('error', t('error.not_found'));
            redirect('admin/tools');
        }
        AdminService::setToolPublished($id, (int) $tool['published'] !== 1, (int) $this->admin()['id']);
        flash('success', t('admin.tool_saved'));
        redirect('admin/tools');
    }

    /**
     * Validate registry input. Link tools require a valid http(s) URL and
     * an open mode; built-in tools require an internal route. Icon names
     * are restricted to the two libraries — no file upload (FR-ICON-05).
     */
    private function validatedTool(?int $id): ?array
    {
        $key = strtolower(trim((string) ($_POST['key'] ?? '')));
        $nameEn = trim((string) ($_POST['name_en'] ?? ''));
        $nameBn = trim((string) ($_POST['name_bn'] ?? ''));
        $type = $_POST['type'] ?? 'built-in';
        $route = trim((string) ($_POST['route'] ?? ''));
        $linkUrl = trim((string) ($_POST['link_url'] ?? ''));
        $iconLibrary = $_POST['icon_library'] ?? 'lucide';
        $iconName = trim((string) ($_POST['icon_name'] ?? ''));
        if ($nameEn === '' || $nameBn === '' || !in_array($type, ['built-in', 'link'], true)
            || !in_array($iconLibrary, ['lucide', 'fontawesome'], true) || $iconName === '') {
            flash('error', t('admin.tool_invalid'));
            return null;
        }
        if ($id === null) {
            if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,49}$/', $key) || ToolsRegistry::findByKey($key) !== null) {
                flash('error', t('admin.tool_key_invalid'));
                return null;
            }
        }
        if ($type === 'link') {
            if (!filter_var($linkUrl, FILTER_VALIDATE_URL) || !str_starts_with($linkUrl, 'http')) {
                flash('error', t('admin.tool_link_invalid'));
                return null;
            }
            $route = 'shop/tools/link';
        } elseif ($route === '') {
            flash('error', t('admin.tool_invalid'));
            return null;
        }
        $planIds = [];
        foreach ((array) ($_POST['plans'] ?? []) as $pid) {
            $planIds[] = (int) $pid;
        }
        $planIds = array_values(array_unique(array_filter($planIds, static fn ($p) => $p > 0)));
        return [
            'key' => $key,
            'name_en' => $nameEn,
            'name_bn' => $nameBn,
            'description_en' => trim((string) ($_POST['description_en'] ?? '')),
            'description_bn' => trim((string) ($_POST['description_bn'] ?? '')),
            'icon_library' => $iconLibrary,
            'icon_name' => $iconName,
            'route' => $route,
            'type' => $type,
            'link_url' => $type === 'link' ? $linkUrl : null,
            'link_open_mode' => in_array($_POST['link_open_mode'] ?? '', ['frame', 'new_tab'], true) ? $_POST['link_open_mode'] : 'new_tab',
            'display_order' => max(0, (int) ($_POST['display_order'] ?? 0)),
            'published' => isset($_POST['published']) ? 1 : 0,
            'plans' => json_encode($planIds),
            'trial_available' => isset($_POST['trial_available']) ? 1 : 0,
        ];
    }

    /** Curated Lucide + Font Awesome picks for the icon picker (FR-ICON-05). */
    private function iconChoices(): array
    {
        return [
            'lucide' => ['camera', 'credit-card', 'scan-text', 'briefcase', 'scroll-text', 'image', 'languages', 'copy', 'scissors', 'arrow-up-down', 'shrink', 'file-image', 'file-text', 'hash', 'scaling', 'minimize-2', 'repeat', 'file-output', 'scan-line', 'layout-template', 'wrench', 'settings', 'printer', 'file', 'folder', 'star', 'heart', 'mail', 'award', 'flag', 'newspaper', 'share-2', 'contact'],
            'fontawesome' => ['fa-solid fa-camera', 'fa-solid fa-id-card', 'fa-solid fa-file-pdf', 'fa-solid fa-image', 'fa-solid fa-language', 'fa-solid fa-print', 'fa-solid fa-scissors', 'fa-solid fa-copy', 'fa-solid fa-wrench', 'fa-solid fa-gear', 'fa-solid fa-star', 'fa-solid fa-envelope', 'fa-brands fa-whatsapp'],
        ];
    }
}
