<?php
/**
 * Meme Studio — _tool_header partial (M3). Shared top of every M3 tool page
 * (FR-CUST-04, FR-TOOL-22/24): back link to the tools home, the tool title,
 * the trial uses-remaining display, the locked / exhausted states, and the
 * save-to-customer picker. Include this INSIDE the tool's export form when
 * the tool posts a normal form (the <select> submits as customer_id), or
 * anywhere on the page for JS-driven tools (JS reads #customer-picker).
 * Empty value = save as unfiled output, attachable to a customer later.
 *
 * Variables expected: $tool_key, $tool, $customers, $selected_customer_id,
 * $remaining, $trial_total, $is_paid, $is_locked, $is_exhausted.
 */
?>
<div class="mb-4 flex items-center gap-2 text-sm">
    <a href="<?= esc(url('shop/tools')) ?>" class="btn-ghost" aria-label="<?= esc(t('nav.back')) ?>"><?= icon('lucide', 'arrow-left', 20, t('nav.back')) ?></a>
    <a href="<?= esc(url('shop/tools')) ?>" class="underline"><?= esc(t('tools.title')) ?></a>
    <span aria-hidden="true">/</span>
    <span class="font-semibold"><?= esc($title ?? ($tool['name_bn'] ?? $tool['name_en'] ?? $tool_key)) ?></span>
</div>

<?php if (!empty($is_locked)): ?>
    <div class="flash flash-warning" role="alert">
        <?= icon('lucide', 'lock', 20) ?>
        <strong><?= esc(t('tools.locked')) ?></strong>
        <?= esc(t('tools.upgrade')) ?>
    </div>
<?php elseif (!empty($is_exhausted)): ?>
    <div class="flash flash-warning" role="alert">
        <?= icon('lucide', 'lock', 20) ?>
        <strong><?= esc(t('trial.uses_exhausted', ['total' => (int) $trial_total])) ?></strong>
        <?= esc(t('tools.upgrade')) ?>
    </div>
<?php endif; ?>

<div class="card mb-4 flex flex-wrap items-end gap-3 p-4">
    <div class="min-w-[220px] flex-1">
        <label class="mb-1 block text-sm font-semibold" for="customer-picker"><?= esc(t('tools.save_to_customer')) ?></label>
        <select id="customer-picker" name="customer_id" class="form-input">
            <option value=""><?= esc(t('tools.save_unfiled')) ?></option>
            <?php foreach ($customers as $customer): ?>
                <option value="<?= (int) $customer['id'] ?>"<?= (int) ($selected_customer_id ?? 0) === (int) $customer['id'] ? ' selected' : '' ?>>
                    <?= esc($customer['name']) ?> — <?= esc($customer['mobile']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.save_to_customer_hint')) ?></p>
    </div>
    <div class="text-sm" aria-live="polite">
        <?php if (!empty($is_paid)): ?>
            <span class="font-semibold"><?= esc(t('tools.uses_unlimited')) ?></span>
        <?php else: ?>
            <span class="font-semibold" data-uses-remaining><?= esc(t('trial.uses_remaining', ['remaining' => (int) $remaining, 'total' => (int) $trial_total])) ?></span>
            <span class="block text-xs opacity-70"><?= esc(t('tools.uses_count_hint')) ?></span>
        <?php endif; ?>
    </div>
</div>
