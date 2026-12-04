<?php
/**
 * Meme Studio — JobService (M2). Job write rules (FR-JOB-01–05, PRD §7.3).
 * - One transaction: job row + job_items rows + customer last_visit_at.
 * - Money is computed here, never trusted from the form: total = SUM(qty ×
 *   unit_price), due = max(0, total − paid). This is the M5 ledger handover:
 *   the ledger reads total/amount_paid/amount_due straight from jobs.
 * - Job numbers are per-shop sequential (MS-0001…) with a retry on a
 *   duplicate-key race.
 * - Status change to Delivered stamps delivered_at (FR-JOB-05).
 * - Delete removes the job's physical files first (DB rows cascade).
 */
declare(strict_types=1);

class JobService
{
    /** Normalise posted item rows into [service_id, service_name, qty, price, total]. */
    public static function cleanItems(array $rawItems, int $shopId): array
    {
        $items = [];
        $serviceModel = new Service();
        foreach ($rawItems as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $serviceId = (int) ($raw['service_id'] ?? 0);
            $name = trim((string) ($raw['service_name'] ?? ''));
            $qty = (float) ($raw['quantity'] ?? 0);
            $price = (float) ($raw['unit_price'] ?? 0);
            if ($qty <= 0 || $price < 0) {
                continue;
            }
            if ($serviceId > 0) {
                $service = $serviceModel->findForShop($serviceId, $shopId);
                if ($service === null) {
                    continue; // Never accept another shop's service id.
                }
                $name = $name !== '' ? $name : (string) $service['name'];
            }
            if ($name === '') {
                continue;
            }
            $items[] = [
                'service_id' => $serviceId > 0 ? $serviceId : null,
                'service_name' => $name,
                'quantity' => $qty,
                'unit_price' => round($price, 2),
                'line_total' => round($qty * $price, 2),
            ];
        }
        return $items;
    }

    public static function totals(array $items, float $paid): array
    {
        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) $item['line_total'];
        }
        $total = round($total, 2);
        $paid = max(0, round($paid, 2));
        return ['total' => $total, 'paid' => $paid, 'due' => max(0, round($total - $paid, 2))];
    }

    /** Create a job + items. $reuseFileIds: saved customer files attached to the job (FR-CUST-05). */
    public static function create(int $shopId, int $userId, array $data, array $reuseFileIds = []): int
    {
        $jobModel = new Job();
        $attempts = 0;
        while (true) {
            $attempts++;
            try {
                Database::beginTransaction();
                $jobNumber = $jobModel->nextJobNumber($shopId);
                $jobId = $jobModel->create($shopId, [
                    'customer_id' => $data['customer_id'],
                    'job_number' => $jobNumber,
                    'status' => 'pending',
                    'total' => $data['total'],
                    'paid' => $data['paid'],
                    'due' => $data['due'],
                    'delivery_note' => $data['delivery_note'] ?? null,
                    'created_by' => $userId,
                ]);
                $itemModel = new JobItem();
                foreach ($data['items'] as $item) {
                    $itemModel->create($jobId, $item);
                }
                (new Customer())->touchLastVisit((int) $data['customer_id'], $shopId);
                foreach ($reuseFileIds as $fileId) {
                    $file = (new File())->findForShop((int) $fileId, $shopId);
                    if ($file !== null && (int) ($file['customer_id'] ?? 0) === (int) $data['customer_id']) {
                        (new File())->attachToJob((int) $fileId, $shopId, $jobId);
                    }
                }
                Database::commit();
                Activity::log($userId, 'jobs.create', 'job', $jobId, $jobNumber . ' / ' . money($data['total']));
                return $jobId;
            } catch (Throwable $e) {
                Database::rollBack();
                // Duplicate job_number race: retry once with a fresh number.
                if ($attempts < 2 && str_contains($e->getMessage(), 'uq_jobs_shop_number')) {
                    continue;
                }
                throw $e;
            }
        }
    }

    /** Replace a job's items + money (status is changed separately, FR-JOB-05). */
    public static function update(int $jobId, int $shopId, int $userId, array $data): void
    {
        Database::beginTransaction();
        try {
            (new Job())->update($jobId, $shopId, $data);
            $itemModel = new JobItem();
            $itemModel->deleteForJob($jobId);
            foreach ($data['items'] as $item) {
                $itemModel->create($jobId, $item);
            }
            (new Customer())->touchLastVisit((int) $data['customer_id'], $shopId);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            throw $e;
        }
        Activity::log($userId, 'jobs.update', 'job', $jobId, money($data['total']));
    }

    public static function changeStatus(int $jobId, int $shopId, int $userId, string $status): bool
    {
        $job = (new Job())->findForShop($jobId, $shopId);
        if ($job === null || !in_array($status, Job::STATUSES, true)) {
            return false;
        }
        (new Job())->setStatus($jobId, $shopId, $status);
        Activity::log($userId, 'jobs.status', 'job', $jobId, $job['job_number'] . ' -> ' . $status);
        return true;
    }

    public static function delete(int $jobId, int $shopId, int $userId): bool
    {
        $job = (new Job())->findForShop($jobId, $shopId);
        if ($job === null) {
            return false;
        }
        foreach ((new File())->forJob($jobId, $shopId) as $row) {
            FileStorageService::deleteFileRow($row, $shopId);
        }
        (new Job())->delete($jobId, $shopId);
        Activity::log($userId, 'jobs.delete', 'job', $jobId, $job['job_number']);
        return true;
    }
}
