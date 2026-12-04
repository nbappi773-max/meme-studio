<?php
/**
 * Meme Studio — FileController (M2). FR-FILE-01–03 (PRD §7.5).
 * Upload photos/documents against a customer or a job, list, download,
 * delete. Tool outputs appear in the same store labelled with their tool
 * (work_outputs rows written by M3/M4 show here via files.tool_key).
 * Download is served ONLY through this controller after a shop-ownership
 * check — never a public link (FR-FILE-03). Locked shops: list stays
 * readable, upload/download/delete are blocked (requireNotLocked).
 */
declare(strict_types=1);

class FileController
{
    private function shopId(): int
    {
        return (int) (Auth::user()['shop_id'] ?? 0);
    }

    private function requireCsrf(string $back): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect($back);
        }
    }

    public function index(): void
    {
        $shopId = $this->shopId();
        $filters = [
            'customer_id' => (int) ($_GET['customer_id'] ?? 0),
            'job_id' => (int) ($_GET['job_id'] ?? 0),
            'type' => trim((string) ($_GET['type'] ?? '')),
            'tool_key' => trim((string) ($_GET['tool_key'] ?? '')),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        View::render('shop/files/list', [
            'title' => t('file.title'),
            'files' => (new File())->allForShop($shopId, $filters, $perPage, ($page - 1) * $perPage),
            'filters' => $filters,
            'page' => $page,
            'per_page' => $perPage,
            'storage' => FileStorageService::storageSummary($shopId),
            'is_locked' => TrialGuard::isLocked(),
            'customers' => (new Customer())->allForShop($shopId, '', 200),
        ], 'shop');
    }

    public function uploadForm(): void
    {
        TrialGuard::requireNotLocked();
        $shopId = $this->shopId();
        $customerId = (int) ($_GET['customer_id'] ?? 0);
        $jobId = (int) ($_GET['job_id'] ?? 0);
        View::render('shop/files/list', [
            'title' => t('file.upload'),
            'files' => (new File())->allForShop($shopId, [], 20),
            'filters' => ['customer_id' => $customerId, 'job_id' => $jobId, 'type' => '', 'tool_key' => ''],
            'page' => 1,
            'per_page' => 20,
            'storage' => FileStorageService::storageSummary($shopId),
            'is_locked' => false,
            'customers' => (new Customer())->allForShop($shopId, '', 200),
            'show_upload' => true,
            'upload_customer_id' => $customerId,
            'upload_job_id' => $jobId,
        ], 'shop');
    }

    public function upload(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/files');
        $shopId = $this->shopId();
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $jobId = (int) ($_POST['job_id'] ?? 0);
        $type = in_array($_POST['type'] ?? '', ['photo', 'signature', 'document', 'pdf', 'other'], true)
            ? (string) $_POST['type'] : 'other';
        if ($customerId > 0 && (new Customer())->findForShop($customerId, $shopId) === null) {
            flash('error', t('error.not_found'));
            redirect('shop/files');
        }
        if ($jobId > 0 && (new Job())->findForShop($jobId, $shopId) === null) {
            flash('error', t('error.not_found'));
            redirect('shop/files');
        }
        $errorKey = null;
        $id = FileStorageService::store($shopId, $_FILES['file'] ?? [], [
            'customer_id' => $customerId > 0 ? $customerId : null,
            'job_id' => $jobId > 0 ? $jobId : null,
            'type' => $type,
            'uploaded_by' => (int) Auth::user()['id'],
        ], $errorKey);
        if ($id === null) {
            flash('error', t($errorKey ?? 'file.upload_failed'));
            redirect('shop/files');
        }
        Activity::log((int) Auth::user()['id'], 'files.upload', 'file', $id, null);
        flash('success', t('file.uploaded_msg'));
        redirect('shop/files');
    }

    /** Download through the controller only, after a shop-ownership check. */
    public function download(): void
    {
        TrialGuard::requireNotLocked();
        $shopId = $this->shopId();
        $file = (new File())->findForShop((int) ($_GET['id'] ?? 0), $shopId);
        if ($file === null) {
            http_response_code(404);
            echo esc(t('error.not_found'));
            exit;
        }
        $full = FileStorageService::absolutePath($shopId, (string) $file['stored_path']);
        if ($full === '' || !is_file($full) || !is_readable($full)) {
            http_response_code(404);
            echo esc(t('error.not_found'));
            exit;
        }
        $mime = (string) ($file['mime_type'] ?: 'application/octet-stream');
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($full));
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', (string) $file['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($full);
        exit;
    }

    public function delete(): void
    {
        TrialGuard::requireNotLocked();
        $this->requireCsrf('shop/files');
        $shopId = $this->shopId();
        $file = (new File())->findForShop((int) ($_POST['id'] ?? 0), $shopId);
        if ($file === null) {
            flash('error', t('error.not_found'));
            redirect('shop/files');
        }
        FileStorageService::deleteFileRow($file, $shopId);
        Activity::log((int) Auth::user()['id'], 'files.delete', 'file', (int) $file['id'], (string) $file['original_name']);
        flash('success', t('file.deleted'));
        redirect('shop/files');
    }
}
