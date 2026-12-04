<?php
/**
 * Meme Studio — Admin AnnouncementController (M6, FR-ADMIN-07).
 * Post a notice with a start/end date. It appears on every shop dashboard
 * while it is active and inside its date window. READ CONTRACT for the
 * shop dashboard (M2): AdminService::activeAnnouncements() —
 *   is_active = 1 AND (starts_at IS NULL OR starts_at <= NOW())
 *   AND (ends_at IS NULL OR ends_at >= NOW()), ORDER BY starts_at DESC.
 */
declare(strict_types=1);

class AnnouncementController
{
    private function admin(): array
    {
        return Auth::user();
    }

    private function checkCsrf(string $backTo): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect($backTo);
        }
    }

    public function index(): void
    {
        View::render('admin/announcements', [
            'title' => t('admin.announcements'),
            'announcements' => AdminService::announcements(),
        ], 'admin');
    }

    public function save(): void
    {
        $this->checkCsrf('admin/announcements');
        $id = (int) ($_POST['id'] ?? 0);
        $titleEn = trim((string) ($_POST['title_en'] ?? ''));
        $titleBn = trim((string) ($_POST['title_bn'] ?? ''));
        $starts = trim((string) ($_POST['starts_at'] ?? ''));
        $ends = trim((string) ($_POST['ends_at'] ?? ''));
        if ($titleEn === '' || $titleBn === '') {
            flash('error', t('admin.announcement_invalid'));
            redirect('admin/announcements');
        }
        if ($starts !== '' && $ends !== '' && strtotime($ends) < strtotime($starts)) {
            flash('error', t('admin.announcement_dates_invalid'));
            redirect('admin/announcements');
        }
        AdminService::saveAnnouncement([
            'title_en' => $titleEn,
            'title_bn' => $titleBn,
            'body_en' => trim((string) ($_POST['body_en'] ?? '')),
            'body_bn' => trim((string) ($_POST['body_bn'] ?? '')),
            'starts_at' => $starts === '' ? null : date('Y-m-d H:i:s', strtotime($starts)),
            'ends_at' => $ends === '' ? null : date('Y-m-d H:i:s', strtotime($ends)),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ], (int) $this->admin()['id'], $id > 0 ? $id : null);
        flash('success', t('admin.announcement_saved'));
        redirect('admin/announcements');
    }

    public function delete(): void
    {
        $this->checkCsrf('admin/announcements');
        AdminService::deleteAnnouncement((int) ($_POST['id'] ?? 0), (int) $this->admin()['id']);
        flash('success', t('admin.announcement_deleted'));
        redirect('admin/announcements');
    }
}
