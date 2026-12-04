<?php
/**
 * Meme Studio — Admin PaymentMethodController (M6, FR-PAY-01).
 * CRUD for bKash / Nagad / Upay / Rocket: receiving number, instructions,
 * on/off switch, display order. Switching a method off removes it from
 * the shop payment screen immediately (M5 reads only enabled methods);
 * it never affects payments already submitted.
 */
declare(strict_types=1);

class PaymentMethodController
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
        View::render('admin/payment_methods', [
            'title' => t('admin.payment_methods'),
            'methods' => AdminService::paymentMethods(),
        ], 'admin');
    }

    /** Create or update a method (id empty = create). */
    public function save(): void
    {
        $this->checkCsrf('admin/payment-methods');
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
        $number = trim((string) ($_POST['receiving_number'] ?? ''));
        if ($name === '' || !preg_match('/^[a-z0-9][a-z0-9_-]{1,49}$/', $slug)) {
            flash('error', t('admin.payment_method_invalid'));
            redirect('admin/payment-methods');
        }
        $existing = Database::fetchOne('SELECT id FROM payment_methods WHERE slug = :slug' . ($id > 0 ? ' AND id != :id' : ''), array_filter(['slug' => $slug, 'id' => $id > 0 ? $id : null], static fn ($v) => $v !== null));
        if ($existing !== null) {
            flash('error', t('admin.payment_method_slug_taken'));
            redirect('admin/payment-methods');
        }
        AdminService::savePaymentMethod([
            'name' => $name,
            'slug' => $slug,
            'receiving_number' => $number === '' ? null : $number,
            'instructions' => trim((string) ($_POST['instructions'] ?? '')),
            'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
            'display_order' => max(0, (int) ($_POST['display_order'] ?? 0)),
        ], (int) $this->admin()['id'], $id > 0 ? $id : null);
        flash('success', t('admin.payment_method_saved'));
        redirect('admin/payment-methods');
    }

    public function toggle(): void
    {
        $this->checkCsrf('admin/payment-methods');
        $id = (int) ($_POST['id'] ?? 0);
        $method = Database::fetchOne('SELECT * FROM payment_methods WHERE id = :id', ['id' => $id]);
        if ($method === null) {
            flash('error', t('error.not_found'));
            redirect('admin/payment-methods');
        }
        AdminService::setPaymentMethodEnabled($id, (int) $method['is_enabled'] !== 1, (int) $this->admin()['id']);
        flash('success', t('admin.payment_method_saved'));
        redirect('admin/payment-methods');
    }
}
