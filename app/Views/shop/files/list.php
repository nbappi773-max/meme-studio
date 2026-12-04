<?php /** Files store (FR-FILE-01–03). $files, $filters, $storage, $customers, $is_locked, $show_upload?, $upload_customer_id?, $upload_job_id?. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('file.title')) ?></h1>

<p class="mb-4 text-sm">
    <?= esc(t('dashboard.storage_used')) ?>: <?= esc(FileStorageService::humanSize((int) $storage['used'])) ?>
    <?php if ($storage['limit'] > 0): ?> / <?= esc(FileStorageService::humanSize((int) $storage['limit'])) ?> (<?= esc((string) $storage['percent']) ?>%)<?php endif; ?>
</p>
<?php if ($storage['limit'] > 0 && $storage['percent'] >= 90): ?>
    <div class="flash flash-warning" role="alert"><?= esc(t('dashboard.storage_warning')) ?></div>
<?php endif; ?>

<?php if (!$is_locked && RBAC::can('files.manage')): ?>
<section class="card mb-6 p-5" aria-labelledby="upload-heading">
    <h2 id="upload-heading" class="mb-3 text-lg font-semibold"><?= esc(t('file.upload')) ?></h2>
    <?php if ($storage['limit'] > 0 && $storage['used'] >= $storage['limit']): ?>
        <p class="text-sm font-semibold"><?= esc(t('file.storage_full')) ?></p>
    <?php else: ?>
    <form method="post" action="<?= esc(url('shop/files/upload')) ?>" enctype="multipart/form-data" class="flex flex-col gap-3">
        <?= csrf_field() ?>
        <div>
            <label class="form-label" for="file"><?= esc(t('file.upload')) ?> *</label>
            <input class="form-input" id="file" name="file" type="file" required accept=".jpg,.jpeg,.png,.webp,.gif,.pdf">
            <p class="mt-1 text-xs opacity-70"><?= esc(t('file.accept_hint')) ?></p>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
                <label class="form-label" for="customer_id"><?= esc(t('job.customer')) ?></label>
                <select class="form-input" id="customer_id" name="customer_id">
                    <option value="0">—</option>
                    <?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) ($upload_customer_id ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= esc($c['name']) ?> — <?= esc($c['mobile']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="job_id"><?= esc(t('job.job_number')) ?></label>
                <input class="form-input" id="job_id" name="job_id" type="number" min="0" value="<?= (int) ($upload_job_id ?? 0) ?>">
            </div>
            <div>
                <label class="form-label" for="type"><?= esc(t('file.type')) ?></label>
                <select class="form-input" id="type" name="type">
                    <?php foreach (['photo' => 'file.type_photo', 'signature' => 'file.type_signature', 'document' => 'file.type_document', 'pdf' => 'file.type_pdf', 'other' => 'file.type_other'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>"><?= esc(t($label)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div><button type="submit" class="btn-primary"><?= icon('lucide', 'upload', 20) ?> <?= esc(t('file.upload')) ?></button></div>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>

<form method="get" action="<?= esc(url('shop/files')) ?>" class="mb-4 flex flex-col gap-2 sm:flex-row">
    <input type="hidden" name="route" value="shop/files">
    <select name="type" class="input-compact">
        <option value=""><?= esc(t('file.type')) ?></option>
        <?php foreach (['photo' => 'file.type_photo', 'signature' => 'file.type_signature', 'document' => 'file.type_document', 'pdf' => 'file.type_pdf', 'other' => 'file.type_other'] as $value => $label): ?>
            <option value="<?= esc($value) ?>"<?= $filters['type'] === $value ? ' selected' : '' ?>><?= esc(t($label)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-primary"><?= esc(t('form.search')) ?></button>
</form>

<?php if ($files === []): ?>
    <div class="card p-6 text-center text-sm opacity-70"><?= esc(t('file.no_files')) ?></div>
<?php else: ?>
<div class="card overflow-x-auto">
    <table class="w-full min-w-[560px] text-sm">
        <thead><tr class="border-b text-left"><th class="p-3"><?= esc(t('file.original_name')) ?></th><th class="p-3"><?= esc(t('file.type')) ?></th><th class="p-3"><?= esc(t('file.tool')) ?></th><th class="p-3"><?= esc(t('file.size')) ?></th><th class="p-3"><?= esc(t('file.uploaded')) ?></th><th class="p-3"></th></tr></thead>
        <tbody>
        <?php foreach ($files as $f): ?>
            <tr class="border-b last:border-0">
                <td class="p-3"><?= esc($f['original_name']) ?><?php if (!empty($f['customer_name'])): ?><br><span class="text-xs opacity-70"><?= esc($f['customer_name']) ?></span><?php endif; ?></td>
                <td class="p-3"><?= esc(t('file.type_' . (string) $f['type'])) ?></td>
                <td class="p-3"><?= esc($f['tool_key'] ?? '—') ?></td>
                <td class="p-3"><?= esc(FileStorageService::humanSize((int) $f['size_bytes'])) ?></td>
                <td class="p-3"><?= esc(format_date($f['created_at'], 'd M Y')) ?></td>
                <td class="p-3 text-right">
                    <?php if (!$is_locked): ?><a class="link" href="<?= esc(url('shop/files/download', ['id' => $f['id']])) ?>"><?= esc(t('file.download')) ?></a><?php endif; ?>
                    <?php if (!$is_locked && RBAC::can('files.manage')): ?>
                        <form method="post" action="<?= esc(url('shop/files/delete')) ?>" class="inline" onsubmit="return confirm(<?= esc(json_encode(t('file.delete_confirm'))) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                            <button type="submit" class="btn-ghost" aria-label="<?= esc(t('form.delete')) ?>"><?= icon('lucide', 'trash-2', 20, t('form.delete')) ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
