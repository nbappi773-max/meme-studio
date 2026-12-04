<?php
/**
 * Meme Studio — Customer model (M2). Shop-scoped (FR-CUST-01–08, PRD §7.2).
 * Every query carries shop_id from the session user; a customer of another
 * shop can never be loaded, even by changing the id in the URL (PRD §6).
 * Deleting a customer cascades in the DB (jobs, files, work_outputs) — the
 * physical files on disk are removed first by CustomerService.
 */
declare(strict_types=1);

class Customer
{
    public function findForShop(int $id, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM customers WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }

    /**
     * Shop customers, optional partial name/mobile search (FR-CUST-06).
     * Each row carries its last job (number/status/date) and last visit.
     */
    public function allForShop(int $shopId, string $search = '', int $limit = 50, int $offset = 0): array
    {
        $limit = max(1, min(200, $limit));
        $offset = max(0, $offset);
        $where = 'c.shop_id = :shop_id';
        $params = ['shop_id' => $shopId];
        if ($search !== '') {
            $where .= ' AND (c.name LIKE :q OR c.mobile LIKE :q)';
            $params['q'] = '%' . $search . '%';
        }
        $sql = 'SELECT c.*,
                (SELECT j.job_number FROM jobs j WHERE j.customer_id = c.id ORDER BY j.created_at DESC, j.id DESC LIMIT 1) AS last_job_number,
                (SELECT j.status FROM jobs j WHERE j.customer_id = c.id ORDER BY j.created_at DESC, j.id DESC LIMIT 1) AS last_job_status,
                (SELECT j.created_at FROM jobs j WHERE j.customer_id = c.id ORDER BY j.created_at DESC, j.id DESC LIMIT 1) AS last_job_at,
                (SELECT COUNT(*) FROM jobs j WHERE j.customer_id = c.id) AS jobs_count,
                (SELECT COALESCE(SUM(j.amount_due), 0) FROM jobs j WHERE j.customer_id = c.id AND j.status != \'cancelled\') AS outstanding_due
                FROM customers c WHERE ' . $where . '
                ORDER BY c.last_visit_at DESC, c.created_at DESC, c.id DESC
                LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Database::fetchAll($sql, $params);
    }

    public function countForShop(int $shopId, string $search = ''): int
    {
        $params = ['shop_id' => $shopId];
        $where = 'shop_id = :shop_id';
        if ($search !== '') {
            $where .= ' AND (name LIKE :q OR mobile LIKE :q)';
            $params['q'] = '%' . $search . '%';
        }
        $row = Database::fetchOne('SELECT COUNT(*) AS n FROM customers WHERE ' . $where, $params);
        return (int) ($row['n'] ?? 0);
    }

    /** Outstanding (unpaid, non-cancelled) due for one customer (FR-CUST-07). */
    public function outstandingDue(int $customerId, int $shopId): float
    {
        $row = Database::fetchOne(
            "SELECT COALESCE(SUM(amount_due), 0) AS due FROM jobs
             WHERE customer_id = :customer_id AND shop_id = :shop_id AND status != 'cancelled'",
            ['customer_id' => $customerId, 'shop_id' => $shopId]
        );
        return (float) ($row['due'] ?? 0);
    }

    /** A customer with this mobile already in this shop? (FR-CUST-03). */
    public function findByMobileInShop(string $mobile, int $shopId, ?int $exceptId = null): ?array
    {
        $params = ['mobile' => $mobile, 'shop_id' => $shopId];
        $sql = 'SELECT * FROM customers WHERE mobile = :mobile AND shop_id = :shop_id';
        if ($exceptId !== null) {
            $sql .= ' AND id != :except';
            $params['except'] = $exceptId;
        }
        return Database::fetchOne($sql . ' LIMIT 1', $params);
    }

    public function create(int $shopId, array $data): int
    {
        Database::execute(
            'INSERT INTO customers (shop_id, name, mobile, address, note)
             VALUES (:shop_id, :name, :mobile, :address, :note)',
            [
                'shop_id' => $shopId,
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'address' => $data['address'] ?? null,
                'note' => $data['note'] ?? null,
            ]
        );
        return (int) Database::lastInsertId();
    }

    public function update(int $id, int $shopId, array $data): void
    {
        Database::execute(
            'UPDATE customers SET name = :name, mobile = :mobile, address = :address, note = :note
             WHERE id = :id AND shop_id = :shop_id',
            [
                'id' => $id,
                'shop_id' => $shopId,
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'address' => $data['address'] ?? null,
                'note' => $data['note'] ?? null,
            ]
        );
    }

    public function touchLastVisit(int $id, int $shopId): void
    {
        Database::execute(
            'UPDATE customers SET last_visit_at = NOW() WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }

    public function delete(int $id, int $shopId): void
    {
        // DB FKs cascade jobs/job_items/files/work_outputs (schema.sql).
        Database::execute(
            'DELETE FROM customers WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }
}
