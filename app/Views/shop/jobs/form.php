<?php /** Job create/edit form (FR-JOB-01). $job (null = new), $items, $customer, $customers, $services, $reusable, $errors. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc($title) ?></h1>

<form method="post" action="<?= esc(url($job !== null ? 'shop/jobs/update' : 'shop/jobs/store')) ?>" class="card flex flex-col gap-4 p-6" id="job-form" novalidate>
    <?= csrf_field() ?>
    <?php if ($job !== null): ?><input type="hidden" name="id" value="<?= (int) $job['id'] ?>"><?php endif; ?>

    <div>
        <label class="form-label" for="customer_id"><?= esc(t('job.customer')) ?> *</label>
        <select class="form-input" id="customer_id" name="customer_id" required>
            <option value=""><?= esc(t('job.select_customer')) ?></option>
            <?php foreach ($customers as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $customer !== null && (int) $customer['id'] === (int) $c['id'] ? ' selected' : '' ?>><?= esc($c['name']) ?> — <?= esc($c['mobile']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['customer_id'])): ?><p class="form-error"><?= esc($errors['customer_id']) ?></p><?php endif; ?>
        <p class="mt-1 text-xs opacity-70"><a class="link" href="<?= esc(url('shop/customers/create')) ?>"><?= esc(t('cust.add')) ?></a></p>
    </div>

    <div>
        <span class="form-label"><?= esc(t('job.items')) ?> *</span>
        <?php if (!empty($errors['items'])): ?><p class="form-error"><?= esc($errors['items']) ?></p><?php endif; ?>
        <div id="items" class="flex flex-col gap-3"></div>
        <button type="button" class="btn-secondary mt-2" id="add-item"><?= icon('lucide', 'plus', 20) ?> <?= esc(t('job.add_item')) ?></button>
    </div>

    <?php if ($reusable !== []): ?>
    <div>
        <span class="form-label"><?= esc(t('cust.reuse_saved')) ?></span>
        <?php foreach ($reusable as $f): ?>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="reuse_file_ids[]" value="<?= (int) $f['id'] ?>">
                <span><?= esc($f['original_name']) ?> (<?= esc($f['type']) ?>)</span>
            </label>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div>
            <span class="form-label"><?= esc(t('job.total')) ?></span>
            <p class="text-xl font-bold" id="grand-total"><?= esc(money(0)) ?></p>
        </div>
        <div>
            <label class="form-label" for="amount_paid"><?= esc(t('job.paid')) ?></label>
            <input class="form-input" id="amount_paid" name="amount_paid" type="number" min="0" step="0.01" value="<?= esc((string) ($job['amount_paid'] ?? 0)) ?>">
        </div>
        <div>
            <span class="form-label"><?= esc(t('job.due')) ?></span>
            <p class="text-xl font-bold" id="due-amount"><?= esc(money(0)) ?></p>
        </div>
    </div>

    <div>
        <label class="form-label" for="delivery_note"><?= esc(t('job.delivery_note')) ?></label>
        <textarea class="form-input" id="delivery_note" name="delivery_note" rows="2"><?= esc($job['delivery_note'] ?? '') ?></textarea>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
        <a class="btn-secondary" href="<?= esc(url('shop/jobs')) ?>"><?= esc(t('form.cancel')) ?></a>
    </div>
</form>

<script>
(function () {
    var services = <?= json_encode(array_map(function ($s) { return ['id' => (int) $s['id'], 'name' => (string) $s['name'], 'price' => (float) $s['default_price'], 'unit' => (string) $s['unit']]; }, $services), JSON_UNESCAPED_UNICODE) ?>;
    var existing = <?= json_encode(array_map(function ($i) { return ['service_id' => (int) ($i['service_id'] ?? 0), 'service_name' => (string) $i['service_name'], 'quantity' => (float) $i['quantity'], 'unit_price' => (float) $i['unit_price']]; }, $items), JSON_UNESCAPED_UNICODE) ?>;
    var container = document.getElementById('items');
    var paidInput = document.getElementById('amount_paid');
    var currency = <?= json_encode(Settings::get('currency', '৳'), JSON_UNESCAPED_UNICODE) ?>;

    function money(n) { return currency + Number(n).toFixed(2); }

    function escHtml(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

    function rowHtml(index, item) {
        var opts = '<option value="0">' + <?= json_encode(t('job.select_service'), JSON_UNESCAPED_UNICODE) ?> + '</option>';
        services.forEach(function (s) {
            opts += '<option value="' + s.id + '" data-price="' + s.price + '" data-name="' + escHtml(s.name) + '"' + (item.service_id === s.id ? ' selected' : '') + '>' + escHtml(s.name) + ' — ' + money(s.price) + '/' + escHtml(s.unit) + '</option>';
        });
        return '<div class="item-row flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-end" data-index="' + index + '">'
            + '<div class="flex-1"><label class="form-label">' + <?= json_encode(t('job.service'), JSON_UNESCAPED_UNICODE) ?> + '</label><select class="form-input item-service" name="items[' + index + '][service_id]">' + opts + '</select></div>'
            + '<div class="flex-1"><label class="form-label">' + <?= json_encode(t('job.service'), JSON_UNESCAPED_UNICODE) ?> + '</label><input class="form-input item-name" name="items[' + index + '][service_name]" type="text" maxlength="150" value="' + escHtml(item.service_name || '') + '"></div>'
            + '<div><label class="form-label">' + <?= json_encode(t('job.quantity'), JSON_UNESCAPED_UNICODE) ?> + '</label><input class="form-input item-qty" name="items[' + index + '][quantity]" type="number" min="0.01" step="0.01" value="' + (item.quantity || 1) + '" style="width:90px"></div>'
            + '<div><label class="form-label">' + <?= json_encode(t('job.unit_price'), JSON_UNESCAPED_UNICODE) ?> + '</label><input class="form-input item-price" name="items[' + index + '][unit_price]" type="number" min="0" step="0.01" value="' + (item.unit_price || 0) + '" style="width:110px"></div>'
            + '<div><span class="form-label">' + <?= json_encode(t('job.line_total'), JSON_UNESCAPED_UNICODE) ?> + '</span><p class="item-total font-bold">' + money(0) + '</p></div>'
            + '<button type="button" class="btn-ghost item-remove" aria-label="' + <?= json_encode(t('job.remove_item'), JSON_UNESCAPED_UNICODE) ?> + '">' + <?= json_encode(icon('lucide', 'x', 20, t('job.remove_item')), JSON_UNESCAPED_UNICODE) ?> + '</button>'
            + '</div>';
    }

    function recalc() {
        var total = 0;
        container.querySelectorAll('.item-row').forEach(function (row) {
            var qty = parseFloat(row.querySelector('.item-qty').value) || 0;
            var price = parseFloat(row.querySelector('.item-price').value) || 0;
            var line = qty * price;
            row.querySelector('.item-total').textContent = money(line);
            total += line;
        });
        document.getElementById('grand-total').textContent = money(total);
        var paid = parseFloat(paidInput.value) || 0;
        document.getElementById('due-amount').textContent = money(Math.max(0, total - paid));
    }

    function addRow(item) {
        var index = container.querySelectorAll('.item-row').length;
        var div = document.createElement('div');
        div.innerHTML = rowHtml(index, item || {service_id: 0, service_name: '', quantity: 1, unit_price: 0});
        var row = div.firstChild;
        container.appendChild(row);
        // The remove button carries a Lucide icon added after page load,
        // so re-render icons for the new row (M7, FR-ICON-03: no ✕ char).
        if (window.lucide && typeof window.lucide.createIcons === 'function') { window.lucide.createIcons(); }
        row.querySelector('.item-service').addEventListener('change', function () {
            var opt = this.options[this.selectedIndex];
            if (this.value !== '0') {
                row.querySelector('.item-name').value = opt.getAttribute('data-name') || '';
                row.querySelector('.item-price').value = opt.getAttribute('data-price') || 0;
            }
            recalc();
        });
        row.querySelector('.item-qty').addEventListener('input', recalc);
        row.querySelector('.item-price').addEventListener('input', recalc);
        row.querySelector('.item-remove').addEventListener('click', function () { row.remove(); recalc(); });
        recalc();
    }

    document.getElementById('add-item').addEventListener('click', function () { addRow(null); });
    paidInput.addEventListener('input', recalc);
    if (existing.length > 0) { existing.forEach(function (it) { addRow(it); }); } else { addRow(null); }
})();
</script>
