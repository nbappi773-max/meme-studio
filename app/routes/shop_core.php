<?php
/**
 * Meme Studio — shop core routes (M2). Dashboard, customers, jobs,
 * services (price list), files, staff, shop settings.
 * Options: auth, permission (RBAC key), allow_locked (locked shops may
 * still open read-only views; every write route omits it, so the Router
 * blocks locked shops before the controller — controllers ALSO call
 * TrialGuard::requireNotLocked() on every write handler).
 *
 * CORE-GAP-1 — CLOSED BY M7: the Router now supports {param} placeholders
 * (app/Core/Router.php: exact match first, then pattern match; matched
 * values land in $_GET, so controllers need no change). Three routes are
 * converted below as proof — shop/customers/view/{id},
 * shop/jobs/view/{id}, shop/receipt/{id} — alongside the existing exact
 * ?id= routes, which keep working. The remaining ?id= routes are future
 * work: same one-line pattern, no controller changes needed.
 *
 * CORE-GAP-2 — CLOSED BY M7: public/index.php's autoloader now recurses
 * into subdirectories, so these require_once lines are belt-and-braces
 * and stay working (require_once is idempotent).
 */
declare(strict_types=1);

/** @var Router $router */

foreach (['Dashboard', 'Customer', 'Job', 'Service', 'File', 'Staff', 'ShopSettings'] as $name) {
    require_once BASE_PATH . '/app/Controllers/Shop/' . $name . 'Controller.php';
}

// Dashboard (FR-SHOP-03) — read-only, allowed while locked.
$router->get('shop/dashboard', [DashboardController::class, 'index'], ['auth' => true, 'permission' => 'dashboard.view', 'allow_locked' => true]);

// Customers (FR-CUST-01–08).
$router->get('shop/customers', [CustomerController::class, 'index'], ['auth' => true, 'permission' => 'customers.view', 'allow_locked' => true]);
$router->get('shop/customers/create', [CustomerController::class, 'create'], ['auth' => true, 'permission' => 'customers.manage']);
$router->post('shop/customers/store', [CustomerController::class, 'store'], ['auth' => true, 'permission' => 'customers.manage']);
$router->get('shop/customers/view', [CustomerController::class, 'workspace'], ['auth' => true, 'permission' => 'customers.view', 'allow_locked' => true]);
$router->get('shop/customers/edit', [CustomerController::class, 'edit'], ['auth' => true, 'permission' => 'customers.manage']);
$router->post('shop/customers/update', [CustomerController::class, 'update'], ['auth' => true, 'permission' => 'customers.manage']);
$router->post('shop/customers/delete', [CustomerController::class, 'delete'], ['auth' => true, 'permission' => 'customers.delete']);

// Jobs (FR-JOB-01–05). Receipt is a read-only view of an existing job.
$router->get('shop/jobs', [JobController::class, 'index'], ['auth' => true, 'permission' => 'jobs.view', 'allow_locked' => true]);
$router->get('shop/jobs/create', [JobController::class, 'create'], ['auth' => true, 'permission' => 'jobs.create']);
$router->post('shop/jobs/store', [JobController::class, 'store'], ['auth' => true, 'permission' => 'jobs.create']);
$router->get('shop/jobs/view', [JobController::class, 'view'], ['auth' => true, 'permission' => 'jobs.view', 'allow_locked' => true]);
$router->get('shop/jobs/edit', [JobController::class, 'edit'], ['auth' => true, 'permission' => 'jobs.edit']);
$router->post('shop/jobs/update', [JobController::class, 'update'], ['auth' => true, 'permission' => 'jobs.edit']);
$router->post('shop/jobs/status', [JobController::class, 'changeStatus'], ['auth' => true, 'permission' => 'jobs.status']);
$router->post('shop/jobs/delete', [JobController::class, 'delete'], ['auth' => true, 'permission' => 'jobs.delete']);
$router->get('shop/receipt', [JobController::class, 'receipt'], ['auth' => true, 'permission' => 'jobs.view', 'allow_locked' => true]);

// Services / shop price list (FR-PRICE-01/02). Staff has no services.manage.
$router->get('shop/services', [ServiceController::class, 'index'], ['auth' => true, 'permission' => 'services.manage', 'allow_locked' => true]);
$router->get('shop/services/create', [ServiceController::class, 'create'], ['auth' => true, 'permission' => 'services.manage']);
$router->post('shop/services/store', [ServiceController::class, 'store'], ['auth' => true, 'permission' => 'services.manage']);
$router->get('shop/services/edit', [ServiceController::class, 'edit'], ['auth' => true, 'permission' => 'services.manage']);
$router->post('shop/services/update', [ServiceController::class, 'update'], ['auth' => true, 'permission' => 'services.manage']);
$router->post('shop/services/delete', [ServiceController::class, 'delete'], ['auth' => true, 'permission' => 'services.manage']);

// Files (FR-FILE-01–03). Download is allow_locked at the Router so the
// controller can run TrialGuard::requireNotLocked() and show the paywall.
$router->get('shop/files', [FileController::class, 'index'], ['auth' => true, 'permission' => 'files.view', 'allow_locked' => true]);
$router->get('shop/files/upload', [FileController::class, 'uploadForm'], ['auth' => true, 'permission' => 'files.manage']);
$router->post('shop/files/upload', [FileController::class, 'upload'], ['auth' => true, 'permission' => 'files.manage']);
$router->get('shop/files/download', [FileController::class, 'download'], ['auth' => true, 'permission' => 'files.view', 'allow_locked' => true]);
$router->post('shop/files/delete', [FileController::class, 'delete'], ['auth' => true, 'permission' => 'files.manage']);

// Staff (PRD §6.2) — Owner-only; see StaffController::requireOwner().
$router->get('shop/staff', [StaffController::class, 'index'], ['auth' => true, 'permission' => 'staff.manage', 'allow_locked' => true]);
$router->get('shop/staff/create', [StaffController::class, 'create'], ['auth' => true, 'permission' => 'staff.manage']);
$router->post('shop/staff/store', [StaffController::class, 'store'], ['auth' => true, 'permission' => 'staff.manage']);
$router->get('shop/staff/edit', [StaffController::class, 'edit'], ['auth' => true, 'permission' => 'staff.manage']);
$router->post('shop/staff/update', [StaffController::class, 'update'], ['auth' => true, 'permission' => 'staff.manage']);
$router->post('shop/staff/delete', [StaffController::class, 'delete'], ['auth' => true, 'permission' => 'staff.manage']);

// Shop settings (PRD §7.7) — Owner-only via shop.settings.
$router->get('shop/settings', [ShopSettingsController::class, 'show'], ['auth' => true, 'permission' => 'shop.settings', 'allow_locked' => true]);
$router->post('shop/settings', [ShopSettingsController::class, 'update'], ['auth' => true, 'permission' => 'shop.settings']);

// M7 — {param} proof routes (Router now supports {id}; exact ?id= routes
// above keep working — exact match wins, these are aliases, not
// replacements. Controllers read $_GET['id'], filled by the Router).
$router->get('shop/customers/view/{id}', [CustomerController::class, 'workspace'], ['auth' => true, 'permission' => 'customers.view', 'allow_locked' => true]);
$router->get('shop/jobs/view/{id}', [JobController::class, 'view'], ['auth' => true, 'permission' => 'jobs.view', 'allow_locked' => true]);
$router->get('shop/receipt/{id}', [JobController::class, 'receipt'], ['auth' => true, 'permission' => 'jobs.view', 'allow_locked' => true]);
