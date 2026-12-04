<?php
/**
 * Meme Studio — AdminService (M6). Super Admin helpers used by the Admin
 * controllers: dashboard stats, shop moderation (FR-ADMIN-02, D7/D14),
 * plans (FR-ADMIN-03), payment queue helpers (FR-ADMIN-04 / FR-PAY-03),
 * platform reports, settings whitelist, roles, announcements, mail logs.
 *
 * Boundaries (do not cross): payment confirm/reject is owned by M5's
 * PaymentService — this service NEVER activates a subscription itself, it
 * only reads the queue and flags duplicates. Templates are read/written
 * with direct PDO because M3's Template model does not exist yet.
 * Shop deletion purge order respects the schema's ON DELETE RESTRICT FKs:
 * a naive DELETE FROM shops would fail, so purgeShopData() deletes child
 * rows in dependency order inside one transaction.
 */
declare(strict_types=1);

class AdminService
{
    // ------------------------------------------------------------------
    // Pagination + small helpers
    // ------------------------------------------------------------------

    /** [page, perPage, offset] from ?page=, clamped. */
    public static function pageParams(int $defaultPerPage = 25): array
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = max(5, min(100, (int) ($_GET['per_page'] ?? $defaultPerPage)));
        return [$page, $perPage, ($page - 1) * $perPage];
    }

    /** Validate a YYYY-MM-DD date or return null. */
    public static function validDate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $dt !== false && $dt->format('Y-m-d') === $value ? $value : null;
    }

    /** CSV-escape one row for fputcsv-style output (used by exporters). */
    public static function csvLine(array $row): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_map(static fn ($v) => $v === null ? '' : (string) $v, $row));
        rewind($out);
        $line = stream_get_contents($out);
        fclose($out);
        return $line === false ? '' : $line;
    }

    // ------------------------------------------------------------------
    // Dashboard (FR-ADMIN-01)
    // ------------------------------------------------------------------

    /**
     * Platform numbers for a period. Revenue = confirmed payments whose
     * verified_at falls in the period. "Expired" = trial over AND no active
     * paid subscription; "on trial" = trial window still open, no paid sub.
     */
    public static function dashboardStats(string $from, string $to): array
    {
        $total = (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM shops')['c'] ?? 0);
        $onTrial = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS c FROM shops s
             WHERE s.trial_ends_at > NOW()
               AND NOT EXISTS (SELECT 1 FROM subscriptions sub
                 WHERE sub.shop_id = s.id AND sub.status = 'active' AND sub.expires_at > NOW())"
        )['c'] ?? 0);
        $activePaid = (int) (Database::fetchOne(
            "SELECT COUNT(DISTINCT shop_id) AS c FROM subscriptions
             WHERE status = 'active' AND expires_at > NOW()"
        )['c'] ?? 0);
        $expired = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS c FROM shops s
             WHERE (s.trial_ends_at IS NULL OR s.trial_ends_at <= NOW())
               AND NOT EXISTS (SELECT 1 FROM subscriptions sub
                 WHERE sub.shop_id = s.id AND sub.status = 'active' AND sub.expires_at > NOW())"
        )['c'] ?? 0);
        $newSignups = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM shops WHERE created_at BETWEEN :from AND :to',
            ['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']
        )['c'] ?? 0);
        $revenue = (float) (Database::fetchOne(
            "SELECT COALESCE(SUM(amount), 0) AS s FROM payments
             WHERE status = 'confirmed' AND verified_at BETWEEN :from AND :to",
            ['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']
        )['s'] ?? 0);
        $pendingPayments = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS c FROM payments WHERE status = 'pending'"
        )['c'] ?? 0);
        $bannedSuspended = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS c FROM shops WHERE status IN ('banned', 'suspended')"
        )['c'] ?? 0);
        $pendingDeletion = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM shops WHERE delete_scheduled_at IS NOT NULL'
        )['c'] ?? 0);
        return [
            'total_shops' => $total,
            'on_trial' => $onTrial,
            'active_paid' => $activePaid,
            'expired' => $expired,
            'new_signups' => $newSignups,
            'revenue' => $revenue,
            'pending_payments' => $pendingPayments,
            'banned_suspended' => $bannedSuspended,
            'pending_deletion' => $pendingDeletion,
        ];
    }

    /** Newest shops for the dashboard list. */
    public static function newestShops(int $limit = 8): array
    {
        return Database::fetchAll(
            'SELECT s.*, u.name AS owner_name, u.email AS owner_email,
                    p.name_en AS plan_name_en
             FROM shops s
             LEFT JOIN users u ON u.id = s.owner_user_id
             LEFT JOIN plans p ON p.id = s.current_plan_id
             ORDER BY s.created_at DESC, s.id DESC LIMIT ' . max(1, (int) $limit)
        );
    }

    // ------------------------------------------------------------------
    // Shops (FR-ADMIN-02, D7, D14)
    // ------------------------------------------------------------------

    /** Shop list with search (name / owner / email / phone) + status/plan filter. */
    public static function shopList(?string $q, ?string $status, ?int $planId, int $limit, int $offset): array
    {
        $where = [];
        $params = [];
        if ($q !== null && $q !== '') {
            $where[] = '(s.name LIKE :q OR u.name LIKE :q OR u.email LIKE :q OR s.phone LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($status !== null && $status !== '') {
            $where[] = 's.status = :status';
            $params['status'] = $status;
        }
        if ($planId !== null && $planId > 0) {
            $where[] = 's.current_plan_id = :plan_id';
            $params['plan_id'] = $planId;
        }
        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $rows = Database::fetchAll(
            'SELECT s.*, u.name AS owner_name, u.email AS owner_email,
                    p.name_en AS plan_name_en
             FROM shops s
             LEFT JOIN users u ON u.id = s.owner_user_id
             LEFT JOIN plans p ON p.id = s.current_plan_id
             ' . $whereSql . '
             ORDER BY s.created_at DESC, s.id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
        $count = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM shops s
             LEFT JOIN users u ON u.id = s.owner_user_id ' . $whereSql,
            $params
        )['c'] ?? 0);
        return ['rows' => $rows, 'total' => $count];
    }

    /** Full detail for one shop: owner, users, subscriptions, payments, notices. */
    public static function shopDetail(int $shopId): ?array
    {
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            return null;
        }
        $shop['owner'] = Database::fetchOne(
            'SELECT * FROM users WHERE id = :id', ['id' => $shop['owner_user_id']]
        );
        $shop['users'] = Database::fetchAll(
            'SELECT u.*, r.name AS role_name FROM users u
             JOIN roles r ON r.id = u.role_id WHERE u.shop_id = :shop_id ORDER BY u.id ASC',
            ['shop_id' => $shopId]
        );
        $shop['subscriptions'] = Database::fetchAll(
            'SELECT sub.*, p.name_en AS plan_name_en FROM subscriptions sub
             JOIN plans p ON p.id = sub.plan_id
             WHERE sub.shop_id = :shop_id ORDER BY sub.created_at DESC, sub.id DESC',
            ['shop_id' => $shopId]
        );
        $shop['payments'] = Database::fetchAll(
            'SELECT * FROM payments WHERE shop_id = :shop_id ORDER BY created_at DESC, id DESC LIMIT 20',
            ['shop_id' => $shopId]
        );
        $shop['notices'] = Database::fetchAll(
            'SELECT * FROM notices WHERE shop_id = :shop_id ORDER BY created_at DESC, id DESC LIMIT 20',
            ['shop_id' => $shopId]
        );
        $shop['counts'] = [
            'customers' => (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM customers WHERE shop_id = :s', ['s' => $shopId])['c'] ?? 0),
            'jobs' => (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM jobs WHERE shop_id = :s', ['s' => $shopId])['c'] ?? 0),
            'files' => (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM files WHERE shop_id = :s', ['s' => $shopId])['c'] ?? 0),
        ];
        return $shop;
    }

    /**
     * Ban / suspend / reactivate a shop (FR-ADMIN-02). Reason is REQUIRED —
     * callers must validate it before calling. Sets the shop AND every user
     * of the shop to the new status, revokes all their remember tokens
     * (saved logins stop working), and sends the proper notice (panel +
     * email) with reason + effective date. Data is retained.
     */
    public static function moderateShop(int $shopId, string $action, string $reason, int $adminId): bool
    {
        if (!in_array($action, ['ban', 'suspend', 'reactivate'], true) || trim($reason) === '') {
            return false;
        }
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            return false;
        }
        $newStatus = $action === 'reactivate' ? 'active' : ($action === 'ban' ? 'banned' : 'suspended');
        $effectiveDate = date('Y-m-d');
        $users = Database::fetchAll('SELECT id, email FROM users WHERE shop_id = :shop_id', ['shop_id' => $shopId]);
        Database::beginTransaction();
        try {
            Database::execute('UPDATE shops SET status = :status WHERE id = :id', ['status' => $newStatus, 'id' => $shopId]);
            Database::execute(
                'UPDATE users SET status = :status WHERE shop_id = :shop_id',
                ['status' => $newStatus, 'shop_id' => $shopId]
            );
            foreach ($users as $u) {
                Auth::revokeRememberTokens((int) $u['id']);
            }
            Database::commit();
        } catch (Throwable) {
            Database::rollBack();
            return false;
        }
        $ownerEmail = $shop['owner']['email'] ?? null;
        if ($ownerEmail === null) {
            $owner = Database::fetchOne('SELECT email FROM users WHERE id = :id', ['id' => $shop['owner_user_id']]);
            $ownerEmail = $owner['email'] ?? null;
        }
        if ($action === 'reactivate') {
            Notifier::notice(
                $shopId, 'info',
                'Your shop account has been reactivated',
                'Your Meme Studio shop "' . $shop['name'] . '" is active again. Reason recorded: ' . $reason,
                $reason, $effectiveDate
            );
            if ($ownerEmail) {
                MailService::send($ownerEmail, 'shop_notice', [
                    'name' => $shop['name'],
                    'notice_type' => 'Account reactivated',
                    'notice_body' => 'Your shop "' . $shop['name'] . '" is active again. Reason: ' . $reason,
                    'effective_date' => $effectiveDate,
                ], $shopId);
            }
            Activity::log($adminId, 'admin.shop_reactivate', 'shop', $shopId, $reason . ' | effective ' . $effectiveDate);
        } else {
            $type = $action === 'ban' ? 'ban' : 'suspend';
            $title = $action === 'ban' ? 'Your shop account has been banned' : 'Your shop account has been suspended';
            $body = 'Your Meme Studio shop "' . $shop['name'] . '" has been ' . $type . 'ned. '
                . 'You cannot sign in while this is in effect. Your data is retained. '
                . 'Contact support if you believe this is a mistake.';
            Notifier::properNotice($shopId, $type, $title, $body, $reason, $effectiveDate, $adminId, $ownerEmail, $shop['name']);
        }
        return true;
    }

    /**
     * Extend a trial or a paid period (FR-ADMIN-02 / §10.3). $kind is
     * 'trial' (moves trial_ends_at) or 'paid' (moves the latest active
     * subscription + shops.subscription_expires_at). Reason is logged.
     */
    public static function extendShop(int $shopId, string $kind, int $days, string $reason, int $adminId): bool
    {
        if ($days < 1 || $days > 3650 || trim($reason) === '') {
            return false;
        }
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            return false;
        }
        if ($kind === 'trial') {
            $base = !empty($shop['trial_ends_at']) && strtotime($shop['trial_ends_at']) > time()
                ? $shop['trial_ends_at'] : date('Y-m-d H:i:s');
            $newEnds = date('Y-m-d H:i:s', strtotime($base) + $days * 86400);
            Database::execute(
                'UPDATE shops SET trial_ends_at = :ends WHERE id = :id',
                ['ends' => $newEnds, 'id' => $shopId]
            );
            Activity::log($adminId, 'admin.shop_extend_trial', 'shop', $shopId, $days . ' days to ' . $newEnds . ' | ' . $reason);
        } else {
            $sub = Database::fetchOne(
                "SELECT * FROM subscriptions WHERE shop_id = :shop_id AND status = 'active'
                 ORDER BY expires_at DESC LIMIT 1",
                ['shop_id' => $shopId]
            );
            if ($sub === null) {
                return false;
            }
            $base = strtotime($sub['expires_at']) > time() ? $sub['expires_at'] : date('Y-m-d H:i:s');
            $newEnds = date('Y-m-d H:i:s', strtotime($base) + $days * 86400);
            Database::execute(
                'UPDATE subscriptions SET expires_at = :ends WHERE id = :id',
                ['ends' => $newEnds, 'id' => $sub['id']]
            );
            Database::execute(
                'UPDATE shops SET subscription_expires_at = :ends WHERE id = :id',
                ['ends' => $newEnds, 'id' => $shopId]
            );
            Activity::log($adminId, 'admin.shop_extend_paid', 'shop', $shopId, $days . ' days to ' . $newEnds . ' | ' . $reason);
        }
        return true;
    }

    /**
     * Start the D14 deletion notice: records the notice + scheduled date
     * (now + delete_notice_days setting, default 7) and sends the proper
     * notice (panel + email). The shop stays usable until the scheduled
     * date so it can export its data (FR-ADMIN-02, D14).
     */
    public static function scheduleDelete(int $shopId, string $reason, int $adminId): ?string
    {
        if (trim($reason) === '') {
            return null;
        }
        $shop = (new Shop())->find($shopId);
        if ($shop === null || !empty($shop['delete_scheduled_at'])) {
            return null;
        }
        $days = SettingsService::deleteNoticeDays();
        $scheduled = date('Y-m-d H:i:s', time() + $days * 86400);
        Database::execute(
            'UPDATE shops SET delete_notice_at = NOW(), delete_scheduled_at = :scheduled, delete_reason = :reason WHERE id = :id',
            ['scheduled' => $scheduled, 'reason' => $reason, 'id' => $shopId]
        );
        $owner = Database::fetchOne('SELECT email FROM users WHERE id = :id', ['id' => $shop['owner_user_id']]);
        Notifier::properNotice(
            $shopId, 'delete',
            'Your shop account is scheduled for deletion',
            'Your Meme Studio shop "' . $shop['name'] . '" is scheduled for deletion on ' . date('d M Y', strtotime($scheduled))
            . '. You can export all your data from the shop panel until that date. After deletion the account and its data cannot be recovered.',
            $reason, date('Y-m-d', strtotime($scheduled)), $adminId,
            $owner['email'] ?? null, $shop['name']
        );
        return $scheduled;
    }

    /** Cancel a pending deletion (clears the notice fields, logs it). */
    public static function cancelDelete(int $shopId, int $adminId, string $reason = ''): bool
    {
        $shop = (new Shop())->find($shopId);
        if ($shop === null || empty($shop['delete_scheduled_at'])) {
            return false;
        }
        Database::execute(
            'UPDATE shops SET delete_notice_at = NULL, delete_scheduled_at = NULL, delete_reason = NULL WHERE id = :id',
            ['id' => $shopId]
        );
        Notifier::notice($shopId, 'info', 'Scheduled deletion cancelled', 'The scheduled deletion of your shop has been cancelled by the Admin. Your account continues as normal.', $reason ?: null);
        Activity::log($adminId, 'admin.shop_delete_cancel', 'shop', $shopId, $reason);
        return true;
    }

    /**
     * Execute a scheduled deletion. Only after the scheduled date AND only
     * when the typed confirmation matches the shop name exactly. Deletes
     * child rows in dependency order (FKs are RESTRICT) inside one
     * transaction, then the users, then the shop row itself.
     */
    public static function executeDelete(int $shopId, string $typedName, int $adminId): string
    {
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            return 'not_found';
        }
        if (empty($shop['delete_scheduled_at'])) {
            return 'no_notice';
        }
        if (strtotime($shop['delete_scheduled_at']) > time()) {
            return 'too_early';
        }
        if (trim($typedName) !== $shop['name']) {
            return 'name_mismatch';
        }
        $name = $shop['name'];
        Database::beginTransaction();
        try {
            $s = ['shop_id' => $shopId];
            Database::execute('DELETE FROM files WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM work_outputs WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM job_items WHERE job_id IN (SELECT id FROM jobs WHERE shop_id = :shop_id)', $s);
            Database::execute('DELETE FROM jobs WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM customers WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM services WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM feature_usage WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM shop_templates WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM payments WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM subscriptions WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM notices WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM users WHERE shop_id = :shop_id', $s);
            Database::execute('DELETE FROM shops WHERE id = :id', ['id' => $shopId]);
            Database::commit();
        } catch (Throwable) {
            Database::rollBack();
            return 'failed';
        }
        Activity::log($adminId, 'admin.shop_delete', 'shop', $shopId, 'Deleted shop "' . $name . '" after D14 notice. Reason: ' . ($shop['delete_reason'] ?? ''));
        return 'deleted';
    }

    /**
     * Export a shop's data as a ZIP of CSVs (D14: the shop can export its
     * data during the notice period). Returns the ZIP bytes, or a single
     * combined CSV when ZipArchive is unavailable. Never includes files'
     * binary content — only the records (names, numbers, amounts, dates).
     */
    public static function exportShopData(int $shopId): array
    {
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            return ['filename' => '', 'bytes' => '', 'mime' => ''];
        }
        $tables = [
            'customers' => Database::fetchAll('SELECT id, name, mobile, address, note, last_visit_at, created_at FROM customers WHERE shop_id = :s ORDER BY id ASC', ['s' => $shopId]),
            'jobs' => Database::fetchAll('SELECT id, job_number, customer_id, status, total, amount_paid, amount_due, delivered_at, created_at FROM jobs WHERE shop_id = :s ORDER BY id ASC', ['s' => $shopId]),
            'services' => Database::fetchAll('SELECT id, name, unit, default_price, is_active FROM services WHERE shop_id = :s ORDER BY id ASC', ['s' => $shopId]),
            'work_outputs' => Database::fetchAll('SELECT id, customer_id, job_id, tool_key, title, created_at FROM work_outputs WHERE shop_id = :s ORDER BY id ASC', ['s' => $shopId]),
            'files' => Database::fetchAll('SELECT id, customer_id, job_id, original_name, mime_type, size_bytes, type, tool_key, created_at FROM files WHERE shop_id = :s ORDER BY id ASC', ['s' => $shopId]),
            'payments' => Database::fetchAll('SELECT id, plan_id, duration, amount, method_name, sender_number, transaction_id, status, rejection_reason, created_at FROM payments WHERE shop_id = :s ORDER BY id ASC', ['s' => $shopId]),
            'subscriptions' => Database::fetchAll('SELECT id, plan_id, duration, amount, starts_at, expires_at, status, created_at FROM subscriptions WHERE shop_id = :s ORDER BY id ASC', ['s' => $shopId]),
        ];
        $base = 'meme-studio-shop-' . $shopId . '-export-' . date('Ymd');
        if (!class_exists('ZipArchive')) {
            $csv = "Meme Studio export — shop: " . $shop['name'] . " (id " . $shopId . ")\n";
            foreach ($tables as $name => $rows) {
                $csv .= "\n[" . $name . "]\n";
                if ($rows !== []) {
                    $csv .= self::csvLine(array_keys($rows[0]));
                    foreach ($rows as $row) {
                        $csv .= self::csvLine($row);
                    }
                }
            }
            return ['filename' => $base . '.csv', 'bytes' => $csv, 'mime' => 'text/csv'];
        }
        $tmp = tempnam(sys_get_temp_dir(), 'ms-export-');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        foreach ($tables as $name => $rows) {
            $csv = '';
            if ($rows !== []) {
                $csv .= self::csvLine(array_keys($rows[0]));
                foreach ($rows as $row) {
                    $csv .= self::csvLine($row);
                }
            }
            $zip->addFromString($name . '.csv', $csv);
        }
        $zip->addFromString('README.txt', "Meme Studio shop data export\nShop: " . $shop['name'] . " (id " . $shopId . ")\nExported: " . date('Y-m-d H:i:s') . "\n");
        $zip->close();
        $bytes = file_get_contents($tmp);
        unlink($tmp);
        return ['filename' => $base . '.zip', 'bytes' => $bytes === false ? '' : $bytes, 'mime' => 'application/zip'];
    }

    // ------------------------------------------------------------------
    // Plans (FR-ADMIN-03, FR-CFG-02)
    // ------------------------------------------------------------------

    /** Create a plan. $data must already be validated by the controller. */
    public static function createPlan(array $data, int $adminId): int
    {
        Database::execute(
            'INSERT INTO plans (slug, name_en, name_bn, price_6mo, price_1yr, discount_percent,
                max_staff, max_storage_gb, max_jobs_per_month, max_customers, features,
                support_level, is_active, display_order)
             VALUES (:slug, :name_en, :name_bn, :price_6mo, :price_1yr, :discount_percent,
                :max_staff, :max_storage_gb, :max_jobs_per_month, :max_customers, :features,
                :support_level, :is_active, :display_order)',
            $data
        );
        $id = (int) Database::lastInsertId();
        Activity::log($adminId, 'admin.plan_create', 'plan', $id, $data['slug'] . ' — 6mo ' . $data['price_6mo'] . ', 1yr ' . $data['price_1yr']);
        return $id;
    }

    public static function updatePlan(int $id, array $data, int $adminId): void
    {
        $sets = [];
        $params = ['id' => $id];
        foreach ($data as $key => $value) {
            $sets[] = '`' . $key . '` = :' . $key;
            $params[$key] = $value;
        }
        Database::execute('UPDATE plans SET ' . implode(', ', $sets) . ' WHERE id = :id', $params);
        Activity::log($adminId, 'admin.plan_update', 'plan', $id, json_encode($data));
    }

    /**
     * Deactivate a plan WITHOUT breaking shops already on it (FR-ADMIN-03):
     * only the is_active flag changes. Existing subscriptions keep working
     * — nothing here touches subscriptions or shops. New purchases read
     * only active plans (Plan::active()).
     */
    public static function setPlanActive(int $id, bool $active, int $adminId): void
    {
        Database::execute('UPDATE plans SET is_active = :a WHERE id = :id', ['a' => $active ? 1 : 0, 'id' => $id]);
        Activity::log($adminId, $active ? 'admin.plan_activate' : 'admin.plan_deactivate', 'plan', $id, $active ? 'activated' : 'deactivated — existing subscriptions untouched');
    }

    // ------------------------------------------------------------------
    // Payments queue (FR-ADMIN-04, FR-PAY-03)
    // ------------------------------------------------------------------

    /** Queue/history list with status + search (shop name / txn id / sender). */
    public static function paymentList(?string $status, ?string $q, int $limit, int $offset): array
    {
        $where = [];
        $params = [];
        if ($status !== null && $status !== '' && $status !== 'all') {
            $where[] = 'pay.status = :status';
            $params['status'] = $status;
        }
        if ($q !== null && $q !== '') {
            $where[] = '(s.name LIKE :q OR pay.transaction_id LIKE :q OR pay.sender_number LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $rows = Database::fetchAll(
            'SELECT pay.*, s.name AS shop_name, p.name_en AS plan_name_en,
                    pm.name AS method_label
             FROM payments pay
             JOIN shops s ON s.id = pay.shop_id
             LEFT JOIN plans p ON p.id = pay.plan_id
             LEFT JOIN payment_methods pm ON pm.id = pay.payment_method_id
             ' . $whereSql . '
             ORDER BY pay.created_at DESC, pay.id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
        $count = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM payments pay JOIN shops s ON s.id = pay.shop_id ' . $whereSql,
            $params
        )['c'] ?? 0);
        return ['rows' => $rows, 'total' => $count];
    }

    /** One payment with shop/plan/method context + duplicate information. */
    public static function paymentDetail(int $paymentId): ?array
    {
        $row = Database::fetchOne(
            'SELECT pay.*, s.name AS shop_name, s.owner_user_id, p.name_en AS plan_name_en,
                    pm.name AS method_label, u.email AS owner_email
             FROM payments pay
             JOIN shops s ON s.id = pay.shop_id
             LEFT JOIN plans p ON p.id = pay.plan_id
             LEFT JOIN payment_methods pm ON pm.id = pay.payment_method_id
             LEFT JOIN users u ON u.id = s.owner_user_id
             WHERE pay.id = :id',
            ['id' => $paymentId]
        );
        if ($row === null) {
            return null;
        }
        $row['duplicates'] = self::duplicateTxnInfo((string) $row['transaction_id'], $paymentId);
        return $row;
    }

    /**
     * Duplicate transaction-ID flag (FR-ADMIN-04, FR-PAY-03): any OTHER
     * payment with the same transaction ID, and whether any of them is
     * already confirmed. Shown BEFORE the Admin confirms.
     */
    public static function duplicateTxnInfo(string $txnId, ?int $exceptId = null): array
    {
        $params = ['txn' => $txnId];
        $except = '';
        if ($exceptId !== null) {
            $except = ' AND id != :except';
            $params['except'] = $exceptId;
        }
        $others = Database::fetchAll(
            'SELECT id, shop_id, status, amount, created_at FROM payments
             WHERE transaction_id = :txn' . $except . ' ORDER BY created_at DESC',
            $params
        );
        $confirmed = 0;
        foreach ($others as $o) {
            if ($o['status'] === 'confirmed') {
                $confirmed++;
            }
        }
        return ['count' => count($others), 'confirmed' => $confirmed, 'rows' => $others];
    }

    // ------------------------------------------------------------------
    // Payment methods (FR-PAY-01)
    // ------------------------------------------------------------------

    public static function paymentMethods(): array
    {
        return Database::fetchAll('SELECT * FROM payment_methods ORDER BY display_order ASC, id ASC');
    }

    public static function savePaymentMethod(array $data, int $adminId, ?int $id = null): int
    {
        if ($id === null) {
            Database::execute(
                'INSERT INTO payment_methods (name, slug, receiving_number, instructions, is_enabled, display_order)
                 VALUES (:name, :slug, :receiving_number, :instructions, :is_enabled, :display_order)',
                $data
            );
            $id = (int) Database::lastInsertId();
            Activity::log($adminId, 'admin.payment_method_create', 'payment_method', $id, $data['slug']);
        } else {
            Database::execute(
                'UPDATE payment_methods SET name = :name, slug = :slug, receiving_number = :receiving_number,
                 instructions = :instructions, is_enabled = :is_enabled, display_order = :display_order
                 WHERE id = :id',
                array_merge($data, ['id' => $id])
            );
            Activity::log($adminId, 'admin.payment_method_update', 'payment_method', $id, $data['slug'] . ' enabled=' . $data['is_enabled']);
        }
        return $id;
    }

    public static function setPaymentMethodEnabled(int $id, bool $enabled, int $adminId): void
    {
        Database::execute('UPDATE payment_methods SET is_enabled = :e WHERE id = :id', ['e' => $enabled ? 1 : 0, 'id' => $id]);
        Activity::log($adminId, 'admin.payment_method_toggle', 'payment_method', $id, $enabled ? 'enabled' : 'disabled — already-submitted payments unaffected');
    }

    // ------------------------------------------------------------------
    // Tools registry (FR-ADMIN-08/09/10)
    // ------------------------------------------------------------------

    public static function createTool(array $data, int $adminId): int
    {
        Database::execute(
            'INSERT INTO tools (`key`, name_en, name_bn, description_en, description_bn,
                icon_library, icon_name, route, type, link_url, link_open_mode,
                display_order, published, plans, trial_available)
             VALUES (:key, :name_en, :name_bn, :description_en, :description_bn,
                :icon_library, :icon_name, :route, :type, :link_url, :link_open_mode,
                :display_order, :published, :plans, :trial_available)',
            $data
        );
        $id = (int) Database::lastInsertId();
        Activity::log($adminId, 'admin.tool_create', 'tool', $id, $data['key'] . ' (' . $data['type'] . ')');
        return $id;
    }

    /** Publish/unpublish (or plan-gating) change: never deletes shop data (FR-ADMIN-09). */
    public static function setToolPublished(int $id, bool $published, int $adminId): void
    {
        Database::execute('UPDATE tools SET published = :p WHERE id = :id', ['p' => $published ? 1 : 0, 'id' => $id]);
        Activity::log($adminId, $published ? 'admin.tool_publish' : 'admin.tool_unpublish', 'tool', $id, $published ? 'published — appears on shop tools home for included plans' : 'unpublished — removed from shop menu, shop data kept');
    }

    // ------------------------------------------------------------------
    // Templates (FR-TPL-01) — direct PDO; M3's Template model is not built yet.
    // ------------------------------------------------------------------

    public static function templateCategories(): array
    {
        return Database::fetchAll('SELECT * FROM template_categories ORDER BY display_order ASC, id ASC');
    }

    public static function templates(?int $categoryId, int $limit, int $offset): array
    {
        $where = '';
        $params = [];
        if ($categoryId !== null && $categoryId > 0) {
            $where = 'WHERE t.category_id = :cat';
            $params['cat'] = $categoryId;
        }
        $rows = Database::fetchAll(
            'SELECT t.*, c.name_en AS category_name_en, c.name_bn AS category_name_bn
             FROM templates t JOIN template_categories c ON c.id = t.category_id
             ' . $where . ' ORDER BY t.category_id ASC, t.id ASC
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
        $count = (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM templates t ' . $where, $params)['c'] ?? 0);
        return ['rows' => $rows, 'total' => $count];
    }

    public static function saveTemplate(array $data, int $adminId, ?int $id = null): int
    {
        if ($id === null) {
            Database::execute(
                'INSERT INTO templates (category_id, name_en, name_bn, layout_data, is_system, is_active)
                 VALUES (:category_id, :name_en, :name_bn, :layout_data, 1, :is_active)',
                $data
            );
            $id = (int) Database::lastInsertId();
            Activity::log($adminId, 'admin.template_create', 'template', $id, $data['name_en']);
        } else {
            Database::execute(
                'UPDATE templates SET category_id = :category_id, name_en = :name_en, name_bn = :name_bn,
                 layout_data = :layout_data, is_active = :is_active WHERE id = :id',
                array_merge($data, ['id' => $id])
            );
            Activity::log($adminId, 'admin.template_update', 'template', $id, $data['name_en']);
        }
        return $id;
    }

    public static function saveTemplateCategory(array $data, int $adminId, ?int $id = null): int
    {
        if ($id === null) {
            Database::execute(
                'INSERT INTO template_categories (name_en, name_bn, icon_library, icon_name, display_order, is_active)
                 VALUES (:name_en, :name_bn, :icon_library, :icon_name, :display_order, :is_active)',
                $data
            );
            $id = (int) Database::lastInsertId();
            Activity::log($adminId, 'admin.template_category_create', 'template_category', $id, $data['name_en']);
        } else {
            Database::execute(
                'UPDATE template_categories SET name_en = :name_en, name_bn = :name_bn,
                 icon_library = :icon_library, icon_name = :icon_name,
                 display_order = :display_order, is_active = :is_active WHERE id = :id',
                array_merge($data, ['id' => $id])
            );
            Activity::log($adminId, 'admin.template_category_update', 'template_category', $id, $data['name_en']);
        }
        return $id;
    }

    // ------------------------------------------------------------------
    // Settings (FR-ADMIN-05, §11) — whitelist only; SMTP password excluded.
    // ------------------------------------------------------------------

    /**
     * Setting keys the Admin may edit, grouped by settings tab.
     * 'smtp_password' is deliberately absent: env only (FR-MAIL-01).
     */
    public static function editableSettings(): array
    {
        return [
            'general' => ['site_name', 'site_logo', 'currency', 'support_whatsapp', 'support_email', 'maintenance_mode', 'remember_days'],
            'payments' => ['one_year_discount_percent', 'renew_early_from_current_expiry'],
            'email' => ['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_from_address', 'smtp_from_name'],
            'trial' => ['trial_days', 'trial_uses_per_feature', 'trial_feature_set', 'delete_notice_days'],
            'tools' => ['gov_photo_width', 'gov_photo_height', 'gov_signature_width', 'gov_signature_height', 'gov_photo_kb_target', 'gov_signature_kb_target', 'max_bulk_files', 'max_image_mb', 'max_pdf_mb', 'max_pdf_pages'],
            'content' => ['landing_headline_en', 'landing_headline_bn', 'landing_subheadline_en', 'landing_subheadline_bn'],
        ];
    }

    public static function saveSettingsGroup(string $group, array $input, int $adminId): void
    {
        $allowed = self::editableSettings()[$group] ?? null;
        if ($allowed === null) {
            return;
        }
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $value = trim((string) $input[$key]);
            if (in_array($key, ['maintenance_mode', 'renew_early_from_current_expiry'], true)) {
                $value = $value === '1' ? '1' : '0';
            }
            if (in_array($key, ['trial_days', 'trial_uses_per_feature', 'delete_notice_days', 'remember_days', 'one_year_discount_percent', 'gov_photo_width', 'gov_photo_height', 'gov_signature_width', 'gov_signature_height', 'gov_photo_kb_target', 'gov_signature_kb_target', 'max_bulk_files', 'max_image_mb', 'max_pdf_mb', 'max_pdf_pages', 'smtp_port'], true)) {
                $value = (string) max(0, (int) $value);
            }
            Settings::set($key, $value, $group, $adminId);
        }
        Settings::clearCache();
    }

    // ------------------------------------------------------------------
    // Roles & permissions (FR-RBAC-02, §6.2)
    // ------------------------------------------------------------------

    public static function rolesWithPermissions(): array
    {
        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY id ASC');
        $permissions = Database::fetchAll('SELECT * FROM permissions ORDER BY id ASC');
        $grants = Database::fetchAll('SELECT role_id, permission_id FROM role_permissions');
        $byRole = [];
        foreach ($grants as $g) {
            $byRole[(int) $g['role_id']][] = (int) $g['permission_id'];
        }
        foreach ($roles as &$role) {
            $role['permission_ids'] = $byRole[(int) $role['id']] ?? [];
        }
        return ['roles' => $roles, 'permissions' => $permissions];
    }

    /**
     * Change the Staff role's permissions. ONLY the staff role is editable
     * here: super_admin permissions are enforced in code (RBAC::can) and
     * shop_owner implicitly holds every shop permission (ARCH §4), so
     * editing either would silently break the RBAC contract.
     */
    public static function updateStaffPermissions(array $permissionIds, int $adminId): array
    {
        $staff = Database::fetchOne("SELECT id FROM roles WHERE name = 'staff'");
        if ($staff === null) {
            return ['added' => [], 'removed' => []];
        }
        $roleId = (int) $staff['id'];
        $valid = array_column(Database::fetchAll('SELECT id FROM permissions'), 'id');
        $valid = array_map('intval', $valid);
        $wanted = array_values(array_unique(array_filter(array_map('intval', $permissionIds), static fn ($id) => in_array($id, $valid, true))));
        $current = array_column(Database::fetchAll('SELECT permission_id FROM role_permissions WHERE role_id = :r', ['r' => $roleId]), 'permission_id');
        $current = array_map('intval', $current);
        $added = array_values(array_diff($wanted, $current));
        $removed = array_values(array_diff($current, $wanted));
        Database::beginTransaction();
        try {
            foreach ($removed as $pid) {
                Database::execute('DELETE FROM role_permissions WHERE role_id = :r AND permission_id = :p', ['r' => $roleId, 'p' => $pid]);
            }
            foreach ($added as $pid) {
                Database::execute('INSERT INTO role_permissions (role_id, permission_id) VALUES (:r, :p)', ['r' => $roleId, 'p' => $pid]);
            }
            Database::commit();
        } catch (Throwable) {
            Database::rollBack();
            return ['added' => [], 'removed' => []];
        }
        RBAC::clearCache();
        $names = [];
        foreach (array_merge($added, $removed) as $pid) {
            $row = Database::fetchOne('SELECT `key` FROM permissions WHERE id = :id', ['id' => $pid]);
            $names[$pid] = $row['key'] ?? (string) $pid;
        }
        $detail = 'staff role: +' . implode(',', array_map(static fn ($id) => $names[$id], $added))
            . ' -' . implode(',', array_map(static fn ($id) => $names[$id], $removed));
        Activity::log($adminId, 'admin.role_permissions_update', 'role', $roleId, $detail);
        return ['added' => $added, 'removed' => $removed];
    }

    // ------------------------------------------------------------------
    // Announcements (FR-ADMIN-07) + read contract for the shop dashboard.
    // ------------------------------------------------------------------

    /**
     * READ CONTRACT (M2 shop dashboard): announcements where
     * is_active = 1 AND (starts_at IS NULL OR starts_at <= NOW())
     * AND (ends_at IS NULL OR ends_at >= NOW()), ordered by starts_at DESC.
     */
    public static function activeAnnouncements(): array
    {
        return Database::fetchAll(
            'SELECT * FROM announcements WHERE is_active = 1
             AND (starts_at IS NULL OR starts_at <= NOW())
             AND (ends_at IS NULL OR ends_at >= NOW())
             ORDER BY starts_at DESC, id DESC'
        );
    }

    public static function announcements(): array
    {
        return Database::fetchAll('SELECT * FROM announcements ORDER BY created_at DESC, id DESC');
    }

    public static function saveAnnouncement(array $data, int $adminId, ?int $id = null): int
    {
        if ($id === null) {
            Database::execute(
                'INSERT INTO announcements (title_en, title_bn, body_en, body_bn, starts_at, ends_at, is_active, created_by)
                 VALUES (:title_en, :title_bn, :body_en, :body_bn, :starts_at, :ends_at, :is_active, :created_by)',
                array_merge($data, ['created_by' => $adminId])
            );
            $id = (int) Database::lastInsertId();
            Activity::log($adminId, 'admin.announcement_create', 'announcement', $id, $data['title_en']);
        } else {
            Database::execute(
                'UPDATE announcements SET title_en = :title_en, title_bn = :title_bn, body_en = :body_en,
                 body_bn = :body_bn, starts_at = :starts_at, ends_at = :ends_at, is_active = :is_active WHERE id = :id',
                array_merge($data, ['id' => $id])
            );
            Activity::log($adminId, 'admin.announcement_update', 'announcement', $id, $data['title_en']);
        }
        return $id;
    }

    public static function deleteAnnouncement(int $id, int $adminId): void
    {
        Database::execute('DELETE FROM announcements WHERE id = :id', ['id' => $id]);
        Activity::log($adminId, 'admin.announcement_delete', 'announcement', $id, null);
    }

    // ------------------------------------------------------------------
    // Activity log (FR-ADMIN-06) + mail logs (FR-MAIL-03)
    // ------------------------------------------------------------------

    public static function activityLog(?string $q, ?string $action, int $limit, int $offset): array
    {
        $where = [];
        $params = [];
        if ($q !== null && $q !== '') {
            $where[] = '(al.detail LIKE :q OR u.name LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($action !== null && $action !== '') {
            $where[] = 'al.action = :action';
            $params['action'] = $action;
        }
        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $rows = Database::fetchAll(
            'SELECT al.*, u.name AS actor_name, u.email AS actor_email FROM activity_logs al
             LEFT JOIN users u ON u.id = al.actor_id
             ' . $whereSql . '
             ORDER BY al.created_at DESC, al.id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
        $count = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM activity_logs al LEFT JOIN users u ON u.id = al.actor_id ' . $whereSql,
            $params
        )['c'] ?? 0);
        return ['rows' => $rows, 'total' => $count];
    }

    public static function mailLogs(?string $status, int $limit, int $offset): array
    {
        $where = '';
        $params = [];
        if ($status !== null && $status !== '' && $status !== 'all') {
            $where = 'WHERE ml.status = :status';
            $params['status'] = $status;
        }
        $rows = Database::fetchAll(
            'SELECT ml.*, s.name AS shop_name FROM mail_logs ml
             LEFT JOIN shops s ON s.id = ml.shop_id
             ' . $where . ' ORDER BY ml.created_at DESC, ml.id DESC
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
        $count = (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM mail_logs ml ' . $where, $params)['c'] ?? 0);
        return ['rows' => $rows, 'total' => $count];
    }

    // ------------------------------------------------------------------
    // Platform reports (M6)
    // ------------------------------------------------------------------

    public static function shopsByPlanStatus(): array
    {
        return Database::fetchAll(
            'SELECT p.name_en AS plan, p.name_bn AS plan_bn, s.status, COUNT(*) AS shops
             FROM shops s LEFT JOIN plans p ON p.id = s.current_plan_id
             GROUP BY p.id, p.name_en, p.name_bn, s.status ORDER BY p.display_order ASC, s.status ASC'
        );
    }

    /** Revenue grouped by day (<= 62 days) or by month (longer periods). */
    public static function revenueByPeriod(string $from, string $to): array
    {
        $days = max(1, (int) ((strtotime($to) - strtotime($from)) / 86400) + 1);
        $group = $days <= 62 ? "DATE(verified_at)" : "DATE_FORMAT(verified_at, '%Y-%m')";
        return Database::fetchAll(
            "SELECT " . $group . " AS period, COUNT(*) AS payments, COALESCE(SUM(amount), 0) AS revenue
             FROM payments WHERE status = 'confirmed' AND verified_at BETWEEN :from AND :to
             GROUP BY period ORDER BY period ASC",
            ['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']
        );
    }

    public static function revenueByMethod(string $from, string $to): array
    {
        return Database::fetchAll(
            "SELECT COALESCE(method_name, '—') AS method, COUNT(*) AS payments, COALESCE(SUM(amount), 0) AS revenue
             FROM payments WHERE status = 'confirmed' AND verified_at BETWEEN :from AND :to
             GROUP BY method_name ORDER BY revenue DESC",
            ['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']
        );
    }

    /** Trial conversion: shops whose trial ended in the period vs those that then paid. */
    public static function trialConversion(string $from, string $to): array
    {
        $ended = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM shops WHERE trial_ends_at BETWEEN :from AND :to',
            ['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']
        )['c'] ?? 0);
        $converted = (int) (Database::fetchOne(
            "SELECT COUNT(DISTINCT sub.shop_id) AS c FROM subscriptions sub
             JOIN shops s ON s.id = sub.shop_id
             WHERE sub.status = 'active' AND s.trial_ends_at BETWEEN :from AND :to",
            ['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']
        )['c'] ?? 0);
        return [
            'trials_ended' => $ended,
            'converted' => $converted,
            'rate' => $ended > 0 ? round(100 * $converted / $ended, 1) : 0.0,
        ];
    }

    public static function paymentsByStatus(string $from, string $to): array
    {
        return Database::fetchAll(
            "SELECT status, COUNT(*) AS payments, COALESCE(SUM(amount), 0) AS amount
             FROM payments WHERE created_at BETWEEN :from AND :to
             GROUP BY status ORDER BY status ASC",
            ['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']
        );
    }

    // ------------------------------------------------------------------
    // CSV exports (FR-ADMIN-06)
    // ------------------------------------------------------------------

    public static function shopsCsv(?string $q, ?string $status): string
    {
        $rows = self::shopList($q, $status, null, 5000, 0)['rows'];
        $csv = self::csvLine(['id', 'shop', 'owner', 'owner_email', 'phone', 'plan', 'status', 'trial_ends_at', 'subscription_expires_at', 'created_at']);
        foreach ($rows as $r) {
            $csv .= self::csvLine([
                $r['id'], $r['name'], $r['owner_name'] ?? '', $r['owner_email'] ?? '', $r['phone'] ?? '',
                $r['plan_name_en'] ?? '', $r['status'], $r['trial_ends_at'] ?? '',
                $r['subscription_expires_at'] ?? '', $r['created_at'],
            ]);
        }
        return $csv;
    }

    public static function paymentsCsv(?string $status, ?string $q): string
    {
        $rows = self::paymentList($status, $q, 5000, 0)['rows'];
        $csv = self::csvLine(['id', 'shop', 'plan', 'duration', 'amount', 'method', 'sender_number', 'transaction_id', 'status', 'rejection_reason', 'submitted_at', 'verified_at']);
        foreach ($rows as $r) {
            $csv .= self::csvLine([
                $r['id'], $r['shop_name'], $r['plan_name_en'] ?? '', $r['duration'] ?? '', $r['amount'],
                $r['method_label'] ?? $r['method_name'] ?? '', $r['sender_number'], $r['transaction_id'],
                $r['status'], $r['rejection_reason'] ?? '', $r['created_at'], $r['verified_at'] ?? '',
            ]);
        }
        return $csv;
    }
}
