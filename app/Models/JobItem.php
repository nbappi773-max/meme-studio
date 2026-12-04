<?php
/**
 * Meme Studio — JobItem model (M2). One service line on a job (FR-JOB-01).
 * service_name is a snapshot: it survives a later service rename/delete.
 */
declare(strict_types=1);

class JobItem
{
    public function forJob(int $jobId): array
    {
        return Database::fetchAll(
            'SELECT * FROM job_items WHERE job_id = :job_id ORDER BY id ASC',
            ['job_id' => $jobId]
        );
    }

    public function create(int $jobId, array $item): int
    {
        Database::execute(
            'INSERT INTO job_items (job_id, service_id, service_name, quantity, unit_price, line_total)
             VALUES (:job_id, :service_id, :name, :qty, :price, :total)',
            [
                'job_id' => $jobId,
                'service_id' => $item['service_id'] ?? null,
                'name' => $item['service_name'],
                'qty' => $item['quantity'],
                'price' => $item['unit_price'],
                'total' => $item['line_total'],
            ]
        );
        return (int) Database::lastInsertId();
    }

    public function deleteForJob(int $jobId): void
    {
        Database::execute('DELETE FROM job_items WHERE job_id = :job_id', ['job_id' => $jobId]);
    }
}
