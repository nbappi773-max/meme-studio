<?php
/**
 * Meme Studio — billing routes (M5). Plans, trial, manual payments,
 * ledger and reports (PRD §7.6, §10).
 *
 * CORE-GAP (M1 autoloader): public/index.php only autoloads classes from
 * app/Core, app/Services, app/Models and app/Controllers — NOT from
 * subdirectories such as app/Controllers/Shop/. This file therefore
 * requires its three controllers explicitly. M2/M6 controllers in
 * subdirectories need the same one-line require in their route files
 * until the M1 autoloader is extended (integration pass, not an M5 edit).
 *
 * allow_locked: billing + pay + read-only ledger/report views are reachable
 * while locked, because a locked shop must be able to pay and to see its
 * data read-only (§10.3). Downloads (CSV/PDF exports, job receipt) are
 * NOT allow_locked — downloading is blocked while locked (§10.3).
 * shop/subscription is an alias of shop/billing: the subscription screen
 * lives in BillingController (no separate SubscriptionController — see
 * BillingController header).
 */
declare(strict_types=1);

/** @var Router $router */

require_once BASE_PATH . '/app/Controllers/Shop/BillingController.php';
require_once BASE_PATH . '/app/Controllers/Shop/PaymentController.php';
require_once BASE_PATH . '/app/Controllers/Shop/LedgerController.php';

// Subscription + plans (owner-only: permission shop.billing).
$router->get('shop/billing', [BillingController::class, 'index'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);
$router->get('shop/subscription', [BillingController::class, 'index'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);
$router->get('shop/billing/plans', [BillingController::class, 'plans'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);
$router->get('shop/billing/subscribe', [BillingController::class, 'subscribe'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);
$router->get('shop/billing/history', [BillingController::class, 'history'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);
$router->get('shop/billing/locked', [BillingController::class, 'locked'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);

// Manual payment flow (FR-PAY-02).
$router->get('shop/pay', [PaymentController::class, 'show'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);
$router->post('shop/pay', [PaymentController::class, 'submit'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);
$router->get('shop/pay/receipt', [PaymentController::class, 'receipt'], ['auth' => true, 'permission' => 'shop.billing', 'allow_locked' => true]);

// Ledger + reports (FR-LEDGER-01–03). Views are read-only while locked;
// exports and the job receipt are downloads, blocked while locked.
$router->get('shop/ledger', [LedgerController::class, 'index'], ['auth' => true, 'permission' => 'reports.view', 'allow_locked' => true]);
$router->get('shop/reports', [LedgerController::class, 'reports'], ['auth' => true, 'permission' => 'reports.view', 'allow_locked' => true]);
$router->get('shop/reports/export', [LedgerController::class, 'exportCsv'], ['auth' => true, 'permission' => 'reports.view']);
$router->get('shop/reports/export-pdf', [LedgerController::class, 'exportPdf'], ['auth' => true, 'permission' => 'reports.view']);
$router->get('shop/ledger/receipt', [LedgerController::class, 'jobReceipt'], ['auth' => true, 'permission' => 'jobs.view']);
