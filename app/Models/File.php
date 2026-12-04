<?php
/**
 * Meme Studio — File model (M2). The shop's private file store
 * (FR-FILE-01–03, PRD §7.5). Rows point at storage/uploads/<shop_id>/…
 * (stored_path is relative to that shop directory — never a public URL).
 * Storage accounting is the SUM of files.size_bytes per shop; the shops
 * .storage_used_bytes column is a cached copy refreshed by FileStorageService.
 */
declare(strict_types=1);

class File
{
    public function findForShop(int $id, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM files WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }

    public function allForShop(int $shopId, array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $limit = max(1, min(200, $limit));
        $offset = max(0, $offset);
        $where = 'f.shop_id = :shop_id';
        $params = ['shop_id' => $shopId];
        if (!empty($filters['customer_id'])) {
            $where .= ' AND f.customer_id = :customer_id';
            $params['customer_id'] = (int) $filters['customer_id'];
        }
        if (!empty($filters['job_id'])) {
            $where .= ' AND f.job_id = :job_id';
            $params['job_id'] = (int) $filters['job_id'];
        }
        if (!empty($filters['type'])) {
            $where .= ' AND f.type = :type';
            $params['type'] = $filters['type'];
        }
        if (!empty($filters['tool_key'])) {
            $where .= ' AND f.tool_key = :tool_key';
            $params['tool_key'] = $filters['tool_key'];
        }
        $sql = 'SELECT f.*, c.name AS customer_name
                FROM files f LEFT JOIN customers c ON c.id = f.customer_id
                WHERE ' . $where . '
                ORDER BY f.created_at DESC, f.id DESC
                LIMIT ' . $limit . ' OFFSET ' . $offset;
        return Database::fetchAll($sql, $params);
    }

    public function forCustomer(int $customerId, int $shopId): array
    {
        return Database::fetchAll(
            'SELECT * FROM files WHERE customer_id = :customer_id AND shop_id = :shop_id
             ORDER BY created_at DESC, id DESC',
            ['customer_id' => $customerId, 'shop_id' => $shopId]
        );
    }

    public function forJob(int $jobId, int $shopId): array
    {
        return Database::fetchAll(
            'SELECT * FROM files WHERE job_id = :job_id AND shop_id = :shop_id
             ORDER BY created_at DESC, id DESC',
            ['job_id' => $jobId, 'shop_id' => $shopId]
        );
    }

    /** Saved photos/signatures reusable as a new job's input (FR-CUST-05). */
    public function reusableForCustomer(int $customerId, int $shopId): array
    {
        return Database::fetchAll(
            "SELECT * FROM files WHERE customer_id = :customer_id AND shop_id = :shop_id
             AND type IN ('photo', 'signature') ORDER BY created_at DESC, id DESC",
            ['customer_id' => $customerId, 'shop_id' => $shopId]
        );
    }

    /** Authoritative storage usage: sum of this shop's file sizes (FR-FILE-02). */
    public function storageUsedBytes(int $shopId): int
    {
        $row = Database::fetchOne(
            'SELECT COALESCE(SUM(size_bytes), 0) AS n FROM files WHERE shop_id = :shop_id',
            ['shop_id' => $shopId]
        );
        return (int) ($row['n'] ?? 0);
    }

    public function create(int $shopId, array $data): int
    {
        Database::execute(
            'INSERT INTO files (shop_id, customer_id, job_id, work_output_id, stored_path,
             original_name, mime_type, size_bytes, type, tool_key, uploaded_by)
             VALUES (:shop_id, :customer_id, :job_id, :work_output_id, :stored_path,
             :original_name, :mime_type, :size_bytes, :type, :tool_key, :uploaded_by)',
            [
                'shop_id' => $shopId,
                'customer_id' => $data['customer_id'] ?? null,
                'job_id' => $data['job_id'] ?? null,
                'work_output_id' => $data['work_output_id'] ?? null,
                'stored_path' => $data['stored_path'],
                'original_name' => $data['original_name'],
                'mime_type' => $data['mime_type'] ?? null,
                'size_bytes' => $data['size_bytes'] ?? 0,
                'type' => $data['type'] ?? 'other',
                'tool_key' => $data['tool_key'] ?? null,
                'uploaded_by' => $data['uploaded_by'] ?? null,
            ]
        );
        return (int) Database::lastInsertId();
    }

    public function attachToJob(int $id, int $shopId, int $jobId): void
    {
        Database::execute(
            'UPDATE files SET job_id = :job_id WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId, 'job_id' => $jobId]
        );
    }

    public function delete(int $id, int $shopId): void
    {
        Database::execute(
            'DELETE FROM files WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }
}
