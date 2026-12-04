<?php
/**
 * Meme Studio — Job model (M2). Shop-scoped jobs (FR-JOB-01–05, PRD §7.3).
 * Money rule (FR-LEDGER-01, M5 handover): every job stores total, amount_paid
 * and amount_due with due = max(0, total - paid). The ledger (M5) computes
 * entirely from jobs/job_items — no separate ledger write happens here.
 * Job numbers are short and shop-unique: MS-0001, MS-0002, … per shop.
 */
declare(strict_types=1);

class Job
{
    public const STATUSES = ['pending', 'in_progress', 'ready', 'delivered', 'cancelled'];

    public static function statusLabel(string $status): string
    {
        return t('job.status_' . $status);
    }

    public function findForShop(int $id, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT j.*, c.name AS customer_name, c.mobile AS customer_mobile
             FROM jobs j JOIN customers c ON c.id = j.customer_id
             WHERE j.id = :id AND j.shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }

    /** Queue with filters: status, customer, date, job number, free text (FR-JOB-02). */
    public function queueForShop(int $shopId, array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $limit = max(1, min(200, $limit));
        $offset = max(0, $offset);
        $where = 'j.shop_id = :shop_id';
        $params = ['shop_id' => $shopId];
        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $where .= ' AND j.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['customer_id'])) {
            $where .= ' AND j.customer_id = :customer_id';
            $params['customer_id'] = (int) $filters['customer_id'];
        }
        if (!empty($filters['date'])) {
            $where .= ' AND DATE(j.created_at) = :date';
            $params['date'] = $filters['date'];
        }
        if (!empty($filters['q'])) {
            $where .= ' AND (j.job_number LIKE :q OR c.name LIKE :q OR c.mobile LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        $sql = 'SELECT j.*, c.name AS customer_name, c.mobile AS customer_mobile
                FROM jobs j JOIN customers c ON c.id = j.customer_id
                WHERE ' . $where . '
                ORDER BY j.created_at DESC, j.id DESC
                LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Database::fetchAll($sql, $params);
    }

    public function countForShop(int $shopId, array $filters = []): int
    {
        $where = 'j.shop_id = :shop_id';
        $params = ['shop_id' => $shopId];
        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $where .= ' AND j.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['customer_id'])) {
            $where .= ' AND j.customer_id = :customer_id';
            $params['customer_id'] = (int) $filters['customer_id'];
        }
        if (!empty($filters['date'])) {
            $where .= ' AND DATE(j.created_at) = :date';
            $params['date'] = $filters['date'];
        }
        if (!empty($filters['q'])) {
            $where .= ' AND (j.job_number LIKE :q OR c.name LIKE :q OR c.mobile LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS n FROM jobs j JOIN customers c ON c.id = j.customer_id WHERE ' . $where,
            $params
        );
        return (int) ($row['n'] ?? 0);
    }

    public function forCustomer(int $customerId, int $shopId, int $limit = 100): array
    {
        return Database::fetchAll(
            'SELECT * FROM jobs WHERE customer_id = :customer_id AND shop_id = :shop_id
             ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(500, $limit)),
            ['customer_id' => $customerId, 'shop_id' => $shopId]
        );
    }

    /** Next short shop-unique job number (FR-JOB-03). Call inside a transaction. */
    public function nextJobNumber(int $shopId): string
    {
        $row = Database::fetchOne(
            "SELECT COALESCE(MAX(CAST(SUBSTRING(job_number, 4) AS UNSIGNED)), 0) AS n
             FROM jobs WHERE shop_id = :shop_id AND job_number LIKE 'MS-%'",
            ['shop_id' => $shopId]
        );
        return sprintf('MS-%04d', (int) ($row['n'] ?? 0) + 1);
    }

    public function create(int $shopId, array $data): int
    {
        Database::execute(
            'INSERT INTO jobs (shop_id, customer_id, job_number, status, total, amount_paid, amount_due, delivery_note, created_by)
             VALUES (:shop_id, :customer_id, :job_number, :status, :total, :paid, :due, :note, :created_by)',
            [
                'shop_id' => $shopId,
                'customer_id' => $data['customer_id'],
                'job_number' => $data['job_number'],
                'status' => $data['status'] ?? 'pending',
                'total' => $data['total'],
                'paid' => $data['paid'],
                'due' => $data['due'],
                'note' => $data['delivery_note'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]
        );
        return (int) Database::lastInsertId();
    }

    public function update(int $id, int $shopId, array $data): void
    {
        Database::execute(
            'UPDATE jobs SET customer_id = :customer_id, total = :total, amount_paid = :paid,
             amount_due = :due, delivery_note = :note WHERE id = :id AND shop_id = :shop_id',
            [
                'id' => $id,
                'shop_id' => $shopId,
                'customer_id' => $data['customer_id'],
                'total' => $data['total'],
                'paid' => $data['paid'],
                'due' => $data['due'],
                'note' => $data['delivery_note'] ?? null,
            ]
        );
    }

    /** One-tap status change (FR-JOB-05). Delivered stamps delivered_at. */
    public function setStatus(int $id, int $shopId, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Invalid job status: ' . $status);
        }
        if ($status === 'delivered') {
            Database::execute(
                "UPDATE jobs SET status = 'delivered', delivered_at = NOW() WHERE id = :id AND shop_id = :shop_id",
                ['id' => $id, 'shop_id' => $shopId]
            );
        } else {
            Database::execute(
                'UPDATE jobs SET status = :status, delivered_at = NULL WHERE id = :id AND shop_id = :shop_id',
                ['id' => $id, 'shop_id' => $shopId, 'status' => $status]
            );
        }
    }

    public function delete(int $id, int $shopId): void
    {
        // job_items cascade in the DB; files linked to the job cascade too.
        Database::execute(
            'DELETE FROM jobs WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }

    /** Dashboard counters (FR-SHOP-03). */
    public function dashboardStats(int $shopId): array
    {
        $row = Database::fetchOne(
            "SELECT
                SUM(DATE(created_at) = CURDATE()) AS today_jobs,
                SUM(status = 'pending') AS pending_jobs,
                SUM(status = 'ready') AS ready_jobs,
                COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() AND status != 'cancelled' THEN amount_paid ELSE 0 END), 0) AS today_income,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN amount_due ELSE 0 END), 0) AS total_due
             FROM jobs WHERE shop_id = :shop_id",
            ['shop_id' => $shopId]
        );
        return [
            'today_jobs' => (int) ($row['today_jobs'] ?? 0),
            'pending_jobs' => (int) ($row['pending_jobs'] ?? 0),
            'ready_jobs' => (int) ($row['ready_jobs'] ?? 0),
            'today_income' => (float) ($row['today_income'] ?? 0),
            'total_due' => (float) ($row['total_due'] ?? 0),
        ];
    }

    public function recentForShop(int $shopId, int $limit = 10): array
    {
        return Database::fetchAll(
            'SELECT j.*, c.name AS customer_name, c.mobile AS customer_mobile
             FROM jobs j JOIN customers c ON c.id = j.customer_id
             WHERE j.shop_id = :shop_id ORDER BY j.created_at DESC, j.id DESC LIMIT ' . max(1, min(50, $limit)),
            ['shop_id' => $shopId]
        );
    }
}
