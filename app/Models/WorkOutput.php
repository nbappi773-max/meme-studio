<?php
/**
 * Meme Studio — WorkOutput model (M3). One row per completed tool output
 * (PRD §7.2 FR-CUST-04/05, §8.15 FR-TOOL-22). Created by M3 because M2 had
 * not created it yet; M2 owns Customer/Job models, this model never touches
 * them except through shop-scoped PDO on customers.
 *
 * saveOutput() is THE single place a tool output is persisted: it stores the
 * output file under storage/uploads/<shop_id>/tools/<toolKey>/, inserts the
 * `files` row and the `work_outputs` row, and calls
 * FeatureUsage::record() EXACTLY ONCE — all inside one transaction, so a
 * failed record (trial cap hit mid-request) rolls the rows back and the
 * caller must not hand the file to the shop. Previews, crops and corrections
 * never reach this method, so they never count (FR-TOOL-22).
 *
 * Files are stored under config('uploads.storage_path') (default
 * storage/uploads/, outside the web root) with random names and are served
 * only through a download controller that checks shop ownership (FR-FILE-03).
 */
declare(strict_types=1);

class WorkOutput
{
    public function find(int $id, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT wo.*, f.stored_path, f.original_name, f.mime_type, f.size_bytes
             FROM work_outputs wo
             LEFT JOIN files f ON f.id = wo.output_file_id
             WHERE wo.id = :id AND wo.shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }

    /** Outputs for one customer, newest first (customer workspace, FR-CUST-02). */
    public function forCustomer(int $shopId, int $customerId, ?string $toolKey = null): array
    {
        if ($toolKey !== null) {
            return Database::fetchAll(
                'SELECT wo.*, f.original_name, f.size_bytes FROM work_outputs wo
                 LEFT JOIN files f ON f.id = wo.output_file_id
                 WHERE wo.shop_id = :shop_id AND wo.customer_id = :cid AND wo.tool_key = :tool
                 ORDER BY wo.created_at DESC, wo.id DESC',
                ['shop_id' => $shopId, 'cid' => $customerId, 'tool' => $toolKey]
            );
        }
        return Database::fetchAll(
            'SELECT wo.*, f.original_name, f.size_bytes FROM work_outputs wo
             LEFT JOIN files f ON f.id = wo.output_file_id
             WHERE wo.shop_id = :shop_id AND wo.customer_id = :cid
             ORDER BY wo.created_at DESC, wo.id DESC',
            ['shop_id' => $shopId, 'cid' => $customerId]
        );
    }

    /** Latest saved outputs of one tool for this shop (re-edit / re-export). */
    public function latestForTool(int $shopId, string $toolKey, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        return Database::fetchAll(
            'SELECT wo.*, f.original_name, f.size_bytes, c.name AS customer_name
             FROM work_outputs wo
             LEFT JOIN files f ON f.id = wo.output_file_id
             LEFT JOIN customers c ON c.id = wo.customer_id
             WHERE wo.shop_id = :shop_id AND wo.tool_key = :tool
             ORDER BY wo.created_at DESC, wo.id DESC LIMIT ' . $limit,
            ['shop_id' => $shopId, 'tool' => $toolKey]
        );
    }

    /**
     * Persist one completed output and count exactly one trial use.
     *
     * @param string|null $fileBytes  Output file bytes, or null for a data-only
     *                                save (e.g. a CV draft: no file yet, no use
     *                                counted — drafts are not completed outputs).
     * @param string|null $originalName File name shown to the shop.
     * @param string|null $mime       MIME type of $fileBytes.
     * @param string      $fileType   files.type label: pdf | photo | document | output.
     * @param array       $settings   Tool settings / filled form data (JSON column).
     * @param int|null    $inputFileId Optional files.id of the source input.
     * @return array{ok:bool, output_id:?int, file_id:?int, reason?:string}
     *         ok=false + reason='exhausted' when the trial cap is already hit:
     *         nothing is saved and the caller must show the upgrade message.
     */
    public function saveOutput(
        int $shopId,
        int $userId,
        string $toolKey,
        ?int $customerId,
        string $title,
        array $settings = [],
        ?string $fileBytes = null,
        ?string $originalName = null,
        ?string $mime = null,
        string $fileType = 'output',
        ?int $inputFileId = null
    ): array {
        // Data-only saves (drafts) never count as a use and never hit the cap.
        $countsAsUse = $fileBytes !== null;
        if ($countsAsUse && FeatureUsage::isExhausted($shopId, $toolKey)) {
            return ['ok' => false, 'output_id' => null, 'file_id' => null, 'reason' => 'exhausted'];
        }

        $storedPath = null;
        $fileId = null;
        $sizeBytes = 0;
        if ($fileBytes !== null) {
            $stored = $this->storeFile($shopId, $toolKey, $fileBytes, $originalName ?? 'output');
            if ($stored === null) {
                return ['ok' => false, 'output_id' => null, 'file_id' => null, 'reason' => 'store_failed'];
            }
            [$storedPath, $sizeBytes] = $stored;
        }

        try {
            Database::beginTransaction();
            if ($storedPath !== null) {
                Database::execute(
                    'INSERT INTO files (shop_id, customer_id, work_output_id, stored_path, original_name, mime_type, size_bytes, type, tool_key, uploaded_by)
                     VALUES (:shop_id, :cid, NULL, :path, :name, :mime, :size, :type, :tool, :by)',
                    [
                        'shop_id' => $shopId,
                        'cid' => $customerId,
                        'path' => $storedPath,
                        'name' => $originalName ?? 'output',
                        'mime' => $mime ?? 'application/octet-stream',
                        'size' => $sizeBytes,
                        'type' => $fileType,
                        'tool' => $toolKey,
                        'by' => $userId,
                    ]
                );
                $fileId = (int) Database::lastInsertId();
            }
            Database::execute(
                'INSERT INTO work_outputs (shop_id, customer_id, tool_key, title, input_file_id, output_file_id, settings, created_by)
                 VALUES (:shop_id, :cid, :tool, :title, :input, :output, :settings, :by)',
                [
                    'shop_id' => $shopId,
                    'cid' => $customerId,
                    'tool' => $toolKey,
                    'title' => $title,
                    'input' => $inputFileId,
                    'output' => $fileId,
                    'settings' => json_encode($settings, JSON_UNESCAPED_UNICODE),
                    'by' => $userId,
                ]
            );
            $outputId = (int) Database::lastInsertId();
            if ($fileId !== null) {
                Database::execute(
                    'UPDATE files SET work_output_id = :oid WHERE id = :fid',
                    ['oid' => $outputId, 'fid' => $fileId]
                );
            }
            if ($countsAsUse) {
                // Exactly one use, inside the same transaction as the rows.
                if (!FeatureUsage::record($shopId, $toolKey, $userId, $customerId)) {
                    Database::rollBack();
                    $this->deleteStoredFile($shopId, $storedPath);
                    return ['ok' => false, 'output_id' => null, 'file_id' => null, 'reason' => 'exhausted'];
                }
            }
            if ($sizeBytes > 0) {
                Database::execute(
                    'UPDATE shops SET storage_used_bytes = storage_used_bytes + :size WHERE id = :id',
                    ['size' => $sizeBytes, 'id' => $shopId]
                );
            }
            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            $this->deleteStoredFile($shopId, $storedPath);
            error_log('Meme Studio WorkOutput save failed: ' . $e->getMessage());
            return ['ok' => false, 'output_id' => null, 'file_id' => null, 'reason' => 'db_error'];
        }
        return ['ok' => true, 'output_id' => $outputId, 'file_id' => $fileId];
    }

    /**
     * Store an input/source file (e.g. the passport source photo, FR-TOOL-03)
     * without counting a use. Returns the new files.id, or null on failure.
     */
    public function saveInputFile(
        int $shopId,
        int $userId,
        string $toolKey,
        ?int $customerId,
        string $fileBytes,
        string $originalName,
        string $mime,
        string $fileType = 'photo'
    ): ?int {
        $stored = $this->storeFile($shopId, $toolKey, $fileBytes, $originalName);
        if ($stored === null) {
            return null;
        }
        [$storedPath, $sizeBytes] = $stored;
        try {
            Database::execute(
                'INSERT INTO files (shop_id, customer_id, stored_path, original_name, mime_type, size_bytes, type, tool_key, uploaded_by)
                 VALUES (:shop_id, :cid, :path, :name, :mime, :size, :type, :tool, :by)',
                [
                    'shop_id' => $shopId,
                    'cid' => $customerId,
                    'path' => $storedPath,
                    'name' => $originalName,
                    'mime' => $mime,
                    'size' => $sizeBytes,
                    'type' => $fileType,
                    'tool' => $toolKey,
                    'by' => $userId,
                ]
            );
            return (int) Database::lastInsertId();
        } catch (Throwable $e) {
            $this->deleteStoredFile($shopId, $storedPath);
            error_log('Meme Studio input file save failed: ' . $e->getMessage());
            return null;
        }
    }

    /** Attach a previously unfiled output to a customer (FR-CUST-04). */
    public function attachToCustomer(int $outputId, int $shopId, int $customerId): void
    {
        Database::execute(
            'UPDATE work_outputs SET customer_id = :cid WHERE id = :id AND shop_id = :shop_id',
            ['cid' => $customerId, 'id' => $outputId, 'shop_id' => $shopId]
        );
        Database::execute(
            'UPDATE files SET customer_id = :cid WHERE work_output_id = :id AND shop_id = :shop_id',
            ['cid' => $customerId, 'id' => $outputId, 'shop_id' => $shopId]
        );
    }

    // ---------- file storage ----------

    /** Write bytes to storage/uploads/<shop_id>/tools/<toolKey>/random-name. */
    private function storeFile(int $shopId, string $toolKey, string $bytes, string $originalName): ?array
    {
        $base = rtrim((string) config('uploads.storage_path', BASE_PATH . '/storage/uploads'), '/');
        $dir = $base . '/' . $shopId . '/tools/' . preg_replace('/[^a-z0-9_-]/i', '', $toolKey);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            error_log('Meme Studio: cannot create upload dir ' . $dir);
            return null;
        }
        $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        $safeExt = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'txt'], true) ? $ext : 'bin';
        $name = bin2hex(random_bytes(16)) . '.' . $safeExt;
        $full = $dir . '/' . $name;
        if (file_put_contents($full, $bytes) === false) {
            return null;
        }
        $relative = $shopId . '/tools/' . preg_replace('/[^a-z0-9_-]/i', '', $toolKey) . '/' . $name;
        return [$relative, strlen($bytes)];
    }

    private function deleteStoredFile(int $shopId, ?string $relativePath): void
    {
        if ($relativePath === null) {
            return;
        }
        $base = rtrim((string) config('uploads.storage_path', BASE_PATH . '/storage/uploads'), '/');
        $full = $base . '/' . $relativePath;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
