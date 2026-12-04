<?php
/**
 * Meme Studio — tools home (M3, FR-TOOL-24). Renders
 * ToolsRegistry::publishedForPlan() ONLY. A tool outside the plan shows
 * LOCKED with an upgrade message — it never vanishes. Two taps from the
 * dashboard: dashboard -> this page -> the tool. M4 tools appear here
 * automatically once M4 exists, because the list comes from the registry.
 */
?>
<h1 class="mb-1 text-xl font-bold"><?= esc(t('tools.title')) ?></h1>
<p class="mb-4 text-sm opacity-70"><?= esc(t('tools.home_hint')) ?></p>

<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
    <?php foreach ($tools as $tool): ?>
        <?php
        $key = (string) $tool['key'];
        $locked = !empty($tool['locked']);
        $remaining = $remaining[$key] ?? null;
        $name = ToolsRegistry::displayName($tool);
        $desc = ToolsRegistry::displayDescription($tool);
        $route = (string) ($tool['route'] ?? 'shop/tools/' . $key);
        ?>
        <article class="card p-4<?= $locked ? ' opacity-80' : '' ?>">
            <div class="flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg" style="background:#244BB5;color:#fff;">
                    <?= icon($tool['icon_library'] ?? 'lucide', $tool['icon_name'] ?? 'wrench', 24, $name) ?>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="font-semibold"><?= esc($name) ?></h2>
                    <p class="text-sm opacity-70"><?= esc($desc) ?></p>
                    <?php if ($locked): ?>
                        <p class="mt-2 text-sm font-semibold" style="color:#F28B45;">
                            <?= icon('lucide', 'lock', 16) ?> <?= esc(t('tools.locked')) ?>
                        </p>
                        <p class="text-xs opacity-70"><?= esc(t('tools.upgrade')) ?></p>
                    <?php else: ?>
                        <?php if (!$is_paid && $remaining !== null): ?>
                            <p class="mt-2 text-xs opacity-70"><?= esc(t('trial.uses_remaining', ['remaining' => (int) $remaining, 'total' => (int) $trial_total])) ?></p>
                        <?php endif; ?>
                        <a class="btn-secondary mt-3 inline-flex" href="<?= esc(url($route)) ?>">
                            <?= esc(t('tools.open')) ?> <?= icon('lucide', 'arrow-right', 16) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
