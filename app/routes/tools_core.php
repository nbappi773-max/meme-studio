<?php
/**
 * Meme Studio — tools_core routes (M3). Studio tools home + the seven M3
 * tools: passport, idcard, a4doc, cv, docs, ocr, templates.
 *
 * CORE-GAP (reported, not fixed in Core): public/index.php's autoloader only
 * looks in app/Controllers/ (flat) and uses basename(), so controllers in
 * app/Controllers/Shop/Tools/ are never autoloaded. This file therefore
 * require_once's each M3 controller explicitly. The same gap will hit M4
 * (Shop/Tools) and M2/M5/M6 (Shop/, Admin/) controllers until the autoloader
 * is taught to scan subdirectories.
 *
 * Router limitation (reported): the Router matches exact paths only — there
 * are no {id} placeholders — so template "use" links use query strings
 * (?use_system= / ?use_shop=) instead of /shop/tools/templates/<id>.
 *
 * Every tool route requires permission 'tools.use' (FR-RBAC-01). GET pages
 * are allow_locked so a locked shop can still view them read-only; the
 * export/save POSTs are NOT allow_locked, so the Router blocks locked shops
 * before the handler runs, and each handler also calls
 * TrialGuard::requireNotLocked(). Export buttons are disabled in the views
 * when the tool is locked or its trial uses are exhausted.
 *
 * NOTE: the tools registry seeds the templates tool route as 'shop/templates'
 * (M1 seed.sql); both 'shop/templates' and 'shop/tools/templates' are
 * registered here and point at the same controller.
 */
declare(strict_types=1);

/** @var Router $router */

require_once BASE_PATH . '/app/Controllers/Shop/Tools/PassportController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/IdCardController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/A4DocController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/CvController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/DocsController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/OcrController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/TemplateController.php';

// Tools home (FR-TOOL-24): renders ToolsRegistry::publishedForPlan() ONLY.
// A tool outside the plan shows LOCKED with an upgrade message, never
// vanishes. Two taps from the dashboard: dashboard -> tools home -> tool.
$router->get('shop/tools', static function (): void {
    $user = Auth::user();
    $shop = TrialGuard::shopForUser($user);
    $planId = $shop !== null && $shop['current_plan_id'] !== null ? (int) $shop['current_plan_id'] : null;
    $isTrial = $shop !== null && TrialGuard::isOnTrial($shop);
    $tools = ToolsRegistry::publishedForPlan($planId, $isTrial);
    $remaining = [];
    if ($shop !== null) {
        foreach ($tools as $tool) {
            $remaining[$tool['key']] = FeatureUsage::remaining((int) $shop['id'], (string) $tool['key']);
        }
    }
    View::render('shop/tools/index', [
        'title' => t('tools.title'),
        'tools' => $tools,
        'remaining' => $remaining,
        'trial_total' => FeatureUsage::trialLimit(),
        'is_paid' => $shop !== null && TrialGuard::hasActiveSubscription($shop),
        'shop' => $shop,
    ], 'shop');
}, ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);

// Passport photo sheet (FR-TOOL-01–03).
$router->get('shop/tools/passport', [PassportController::class, 'index'], ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);
$router->post('shop/tools/passport/save', [PassportController::class, 'save'], ['auth' => true, 'permission' => 'tools.use']);

// ID card layout (FR-TOOL-04).
$router->get('shop/tools/idcard', [IdCardController::class, 'index'], ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);
$router->post('shop/tools/idcard/save', [IdCardController::class, 'save'], ['auth' => true, 'permission' => 'tools.use']);

// A4 document clean-up (FR-TOOL-05).
$router->get('shop/tools/a4doc', [A4DocController::class, 'index'], ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);
$router->post('shop/tools/a4doc/save', [A4DocController::class, 'save'], ['auth' => true, 'permission' => 'tools.use']);

// CV builder (FR-TOOL-06/07).
$router->get('shop/tools/cv', [CvController::class, 'index'], ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);
$router->post('shop/tools/cv/export', [CvController::class, 'export'], ['auth' => true, 'permission' => 'tools.use']);
$router->post('shop/tools/cv/save-draft', [CvController::class, 'saveDraft'], ['auth' => true, 'permission' => 'tools.use']);

// Ready-made documents (FR-TOOL-08/09).
$router->get('shop/tools/docs', [DocsController::class, 'index'], ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);
$router->post('shop/tools/docs/export', [DocsController::class, 'export'], ['auth' => true, 'permission' => 'tools.use']);

// OCR (FR-TOOL-21).
$router->get('shop/tools/ocr', [OcrController::class, 'index'], ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);
$router->post('shop/tools/ocr/export', [OcrController::class, 'export'], ['auth' => true, 'permission' => 'tools.use']);

// Template library (FR-TPL-01–04).
$router->get('shop/tools/templates', [TemplateController::class, 'index'], ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);
$router->get('shop/templates', [TemplateController::class, 'index'], ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true]);
$router->post('shop/tools/templates/save', [TemplateController::class, 'save'], ['auth' => true, 'permission' => 'tools.use']);
$router->post('shop/tools/templates/copy', [TemplateController::class, 'copy'], ['auth' => true, 'permission' => 'tools.use']);
$router->post('shop/tools/templates/delete', [TemplateController::class, 'delete'], ['auth' => true, 'permission' => 'tools.use']);
$router->post('shop/tools/templates/export', [TemplateController::class, 'export'], ['auth' => true, 'permission' => 'tools.use']);
