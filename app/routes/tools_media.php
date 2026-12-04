<?php
/**
 * Meme Studio — tools_media routes (M4). Image, PDF and conversion suite:
 * govphoto, img_resize, img_compress, img_convert, img_to_pdf, the seven
 * PDF tools, and bijoy.
 *
 * CORE-GAP (same as M3 reported in tools_core.php): public/index.php's
 * autoloader only looks in app/Controllers/ (flat) and uses basename(), so
 * controllers in app/Controllers/Shop/Tools/ are never autoloaded. This
 * file therefore require_once's each M4 controller explicitly.
 *
 * Every tool route requires permission 'tools.use' (FR-RBAC-01). GET pages
 * are allow_locked so a locked shop can still view them read-only; the
 * export/save POSTs are NOT allow_locked, so the Router blocks locked shops
 * before the handler runs, and each handler also calls
 * TrialGuard::requireNotLocked() (via ToolOutputService::guardPost()).
 */
declare(strict_types=1);

/** @var Router $router */

require_once BASE_PATH . '/app/Controllers/Shop/Tools/GovPhotoController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/ImageSuiteController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/PdfToolsController.php';
require_once BASE_PATH . '/app/Controllers/Shop/Tools/BijoyController.php';

$toolsUse = ['auth' => true, 'permission' => 'tools.use'];
$toolsUseLocked = ['auth' => true, 'permission' => 'tools.use', 'allow_locked' => true];

// Government photo & signature (FR-TOOL-10/11/12)
$router->get('shop/tools/govphoto', [GovPhotoController::class, 'show'], $toolsUseLocked);
$router->post('shop/tools/govphoto/process', [GovPhotoController::class, 'process'], $toolsUse);
$router->post('shop/tools/govphoto/save', [GovPhotoController::class, 'save'], $toolsUse);
$router->post('shop/tools/govphoto/save-bulk', [GovPhotoController::class, 'saveBulk'], $toolsUse);

// Image suite: resize / compress / convert / to-PDF (FR-TOOL-17/18/19/20)
$router->get('shop/tools/img-resize', [ImageSuiteController::class, 'showResize'], $toolsUseLocked);
$router->get('shop/tools/img-compress', [ImageSuiteController::class, 'showCompress'], $toolsUseLocked);
$router->get('shop/tools/img-convert', [ImageSuiteController::class, 'showConvert'], $toolsUseLocked);
$router->get('shop/tools/img-to-pdf', [ImageSuiteController::class, 'showToPdf'], $toolsUseLocked);
$router->post('shop/tools/img-resize/process', [ImageSuiteController::class, 'processResize'], $toolsUse);
$router->post('shop/tools/img-compress/process', [ImageSuiteController::class, 'processCompress'], $toolsUse);
$router->post('shop/tools/img-convert/process', [ImageSuiteController::class, 'processConvert'], $toolsUse);
$router->post('shop/tools/img-to-pdf/build', [ImageSuiteController::class, 'buildPdf'], $toolsUse);
$router->post('shop/tools/img/save', [ImageSuiteController::class, 'save'], $toolsUse);
$router->post('shop/tools/img/save-bulk', [ImageSuiteController::class, 'saveBulk'], $toolsUse);
$router->post('shop/tools/img/remember-size', [ImageSuiteController::class, 'rememberSize'], $toolsUse);

// PDF tools — seven tools on one page with tabs (FR-TOOL-15/16)
$router->get('shop/tools/pdf', [PdfToolsController::class, 'show'], $toolsUseLocked);
$router->post('shop/tools/pdf/inspect', [PdfToolsController::class, 'inspect'], $toolsUse);
$router->post('shop/tools/pdf/merge', [PdfToolsController::class, 'merge'], $toolsUse);
$router->post('shop/tools/pdf/split', [PdfToolsController::class, 'split'], $toolsUse);
$router->post('shop/tools/pdf/reorder', [PdfToolsController::class, 'reorder'], $toolsUse);
$router->post('shop/tools/pdf/compress', [PdfToolsController::class, 'compress'], $toolsUse);
$router->post('shop/tools/pdf/to-image', [PdfToolsController::class, 'toImage'], $toolsUse);
$router->post('shop/tools/pdf/to-image/save-bulk', [PdfToolsController::class, 'saveBulk'], $toolsUse);
$router->post('shop/tools/pdf/to-text', [PdfToolsController::class, 'toText'], $toolsUse);
$router->post('shop/tools/pdf/pagenum', [PdfToolsController::class, 'pagenum'], $toolsUse);

// Bijoy–Unicode converter (FR-TOOL-13/14)
$router->get('shop/tools/bijoy', [BijoyController::class, 'show'], $toolsUseLocked);
$router->post('shop/tools/bijoy/convert-text', [BijoyController::class, 'convertText'], $toolsUse);
$router->post('shop/tools/bijoy/save-text', [BijoyController::class, 'saveText'], $toolsUse);
$router->post('shop/tools/bijoy/convert-docx', [BijoyController::class, 'convertDocx'], $toolsUse);
$router->post('shop/tools/bijoy/confirm-docx', [BijoyController::class, 'confirmDocx'], $toolsUse);
