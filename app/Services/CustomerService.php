<?php
/**
 * Meme Studio — CustomerService (M2). Customer write rules (FR-CUST-01–08).
 * - Duplicate mobile within the shop warns BEFORE saving (FR-CUST-03): the
 *   controller re-renders the form with the warning and a confirm checkbox;
 *   only a confirmed second submit saves.
 * - Delete warns that saved work is deleted too (FR-CUST-08) and removes
 *   the physical files first (DB FKs cascade the rows).
 * - Workspace grouping of tool outputs (FR-CUST-02) reads M3's WorkOutput
 *   model (forCustomer(shopId, customerId)) — M2 never writes work_outputs.
 */
declare(strict_types=1);

class CustomerService
{
    /** Workspace output groups (FR-CUST-02). */
    public const OUTPUT_GROUPS = ['photos', 'signatures', 'documents', 'cvs', 'converted', 'pdfs', 'other'];

    public static function groupForToolKey(string $toolKey): string
    {
        return match ($toolKey) {
            'passport', 'idcard', 'govphoto' => 'photos',
            'cv' => 'cvs',
            'pdf_merge', 'pdf_split', 'pdf_reorder', 'pdf_compress', 'pdf_to_image', 'pdf_to_text', 'pdf_pagenum', 'img_to_pdf' => 'pdfs',
            'bijoy', 'img_convert', 'img_resize', 'img_compress' => 'converted',
            'a4doc', 'docs', 'ocr', 'templates' => 'documents',
            default => 'other',
        };
    }

    /** Group a customer's tool outputs by type for the workspace page. */
    public static function groupedOutputs(int $shopId, int $customerId): array
    {
        $grouped = array_fill_keys(self::OUTPUT_GROUPS, []);
        foreach ((new WorkOutput())->forCustomer($shopId, $customerId) as $row) {
            $group = self::groupForToolKey((string) ($row['tool_key'] ?? ''));
            $settings = json_decode((string) ($row['settings'] ?? ''), true);
            if (is_array($settings) && ($settings['kind'] ?? '') === 'signature') {
                $group = 'signatures';
            }
            $grouped[$group][] = $row;
        }
        return $grouped;
    }

    public static function validate(array $input): array
    {
        $errors = [];
        if (trim($input['name'] ?? '') === '') {
            $errors['name'] = t('form.required');
        }
        if (!preg_match('/^01[3-9]\d{8}$/', trim($input['mobile'] ?? ''))) {
            $errors['mobile'] = t('form.invalid_mobile');
        }
        return $errors;
    }

    public static function clean(array $input): array
    {
        return [
            'name' => trim($input['name'] ?? ''),
            'mobile' => trim($input['mobile'] ?? ''),
            'address' => trim($input['address'] ?? '') ?: null,
            'note' => trim($input['note'] ?? '') ?: null,
        ];
    }

    /**
     * Create a customer. Returns ['id' => int] on success, or
     * ['duplicate' => existing_row] when the mobile already exists in this
     * shop and $confirmed is false (FR-CUST-03 — warn before saving).
     */
    public static function create(int $shopId, int $userId, array $input, bool $confirmed = false): array
    {
        $data = self::clean($input);
        $existing = (new Customer())->findByMobileInShop($data['mobile'], $shopId);
        if ($existing !== null && !$confirmed) {
            return ['duplicate' => $existing];
        }
        $id = (new Customer())->create($shopId, $data);
        Activity::log($userId, 'customers.create', 'customer', $id, $data['name'] . ' / ' . $data['mobile']);
        return ['id' => $id];
    }

    public static function update(int $id, int $shopId, int $userId, array $input): void
    {
        $data = self::clean($input);
        (new Customer())->update($id, $shopId, $data);
        Activity::log($userId, 'customers.update', 'customer', $id, $data['name'] . ' / ' . $data['mobile']);
    }

    /** Delete customer + every physical file saved for them (FR-CUST-08). */
    public static function delete(int $id, int $shopId, int $userId): bool
    {
        $customer = (new Customer())->findForShop($id, $shopId);
        if ($customer === null) {
            return false;
        }
        // Physical files first: customer files, job files, and files behind
        // this customer's work_outputs (their rows cascade, the bytes don't).
        $outputIds = array_column((new WorkOutput())->forCustomer($shopId, $id), 'output_file_id');
        $rows = Database::fetchAll(
            'SELECT * FROM files WHERE shop_id = :shop_id AND (customer_id = :cid OR job_id IN
             (SELECT id FROM jobs WHERE customer_id = :cid))',
            ['shop_id' => $shopId, 'cid' => $id]
        );
        $seen = [];
        foreach ($rows as $row) {
            $seen[(int) $row['id']] = $row;
        }
        foreach ($outputIds as $fileId) {
            if ($fileId !== null) {
                $row = (new File())->findForShop((int) $fileId, $shopId);
                if ($row !== null) {
                    $seen[(int) $row['id']] = $row;
                }
            }
        }
        foreach ($seen as $row) {
            FileStorageService::deleteFileRow($row, $shopId);
        }
        (new Customer())->delete($id, $shopId);
        FileStorageService::recount($shopId);
        Activity::log($userId, 'customers.delete', 'customer', $id, $customer['name'] . ' / ' . $customer['mobile']);
        return true;
    }
}
