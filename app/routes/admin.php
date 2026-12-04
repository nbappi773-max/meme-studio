<?php
/**
 * Meme Studio — admin routes (M6). Super Admin panel only.
 * Every route requires auth + its admin.* permission (server-side RBAC,
 * FR-RBAC-01); allow_locked is set because the Admin panel is never
 * trial-locked (TrialGuard::isLocked() already returns false for
 * super_admin, the flag is belt-and-braces).
 *
 * CORE-GAP WORKAROUND (do not edit public/index.php / app/Core):
 * the M1 autoloader only scans the flat app/Controllers/ directory, so
 * classes in app/Controllers/Admin/ are NOT autoloaded. This file
 * require_once's each Admin controller before registering its routes.
 * AdminService lives in app/Services/ and autoloads normally.
 * M7: the two Admin controllers that collided with Shop names
 * (DashboardController, PaymentController) are renamed
 * AdminDashboardController / AdminPaymentController (class name only);
 * the M1 autoloader now recurses into subdirectories (public/index.php),
 * so these require_once lines are belt-and-braces and stay working.
 * Fix for M1 (not done here): make the autoloader recurse into
 * subdirectories of app/Controllers/.
 *
 * Route map:
 *   admin/dashboard, admin/shops*, admin/plans*, admin/payments*,
 *   admin/payment-methods*, admin/tools*, admin/templates*,
 *   admin/settings*, admin/roles*, admin/announcements*,
 *   admin/activity-log* (+ admin/activity alias matching the M1 admin
 *   layout nav link), admin/reports* (+ admin/reports/mail-logs).
 */
declare(strict_types=1);

/** @var Router $router */

foreach (['Dashboard', 'Shop', 'Plan', 'Payment', 'PaymentMethod', 'Tool', 'TemplateAdmin', 'Setting', 'Role', 'Announcement', 'ActivityLog', 'Report'] as $name) {
    require_once BASE_PATH . '/app/Controllers/Admin/' . $name . 'Controller.php';
}

$admin = ['auth' => true, 'allow_locked' => true];

// Dashboard (FR-ADMIN-01)
$router->get('admin/dashboard', [AdminDashboardController::class, 'index'], $admin + ['permission' => 'admin.shops']);

// Shops (FR-ADMIN-02, D7, D14)
$router->get('admin/shops', [ShopController::class, 'index'], $admin + ['permission' => 'admin.shops']);
$router->get('admin/shops/view', [ShopController::class, 'show'], $admin + ['permission' => 'admin.shops']);
$router->post('admin/shops/extend', [ShopController::class, 'extend'], $admin + ['permission' => 'admin.shops']);
$router->post('admin/shops/moderate', [ShopController::class, 'moderate'], $admin + ['permission' => 'admin.shops']);
$router->post('admin/shops/schedule-delete', [ShopController::class, 'scheduleDelete'], $admin + ['permission' => 'admin.shops']);
$router->post('admin/shops/cancel-delete', [ShopController::class, 'cancelDelete'], $admin + ['permission' => 'admin.shops']);
$router->post('admin/shops/delete', [ShopController::class, 'delete'], $admin + ['permission' => 'admin.shops']);
$router->get('admin/shops/export', [ShopController::class, 'export'], $admin + ['permission' => 'admin.shops']);

// Plans (FR-ADMIN-03)
$router->get('admin/plans', [PlanController::class, 'index'], $admin + ['permission' => 'admin.plans']);
$router->get('admin/plans/create', [PlanController::class, 'create'], $admin + ['permission' => 'admin.plans']);
$router->post('admin/plans/create', [PlanController::class, 'store'], $admin + ['permission' => 'admin.plans']);
$router->get('admin/plans/edit', [PlanController::class, 'edit'], $admin + ['permission' => 'admin.plans']);
$router->post('admin/plans/edit', [PlanController::class, 'update'], $admin + ['permission' => 'admin.plans']);
$router->post('admin/plans/toggle', [PlanController::class, 'toggle'], $admin + ['permission' => 'admin.plans']);

// Payments queue + history (FR-ADMIN-04, FR-PAY-03)
$router->get('admin/payments', [AdminPaymentController::class, 'index'], $admin + ['permission' => 'admin.payments']);
$router->get('admin/payments/view', [AdminPaymentController::class, 'show'], $admin + ['permission' => 'admin.payments']);
$router->post('admin/payments/confirm', [AdminPaymentController::class, 'confirm'], $admin + ['permission' => 'admin.payments']);
$router->post('admin/payments/reject', [AdminPaymentController::class, 'reject'], $admin + ['permission' => 'admin.payments']);
$router->get('admin/payments/history', [AdminPaymentController::class, 'history'], $admin + ['permission' => 'admin.payments']);

// Payment methods (FR-PAY-01)
$router->get('admin/payment-methods', [PaymentMethodController::class, 'index'], $admin + ['permission' => 'admin.payments']);
$router->post('admin/payment-methods/save', [PaymentMethodController::class, 'save'], $admin + ['permission' => 'admin.payments']);
$router->post('admin/payment-methods/toggle', [PaymentMethodController::class, 'toggle'], $admin + ['permission' => 'admin.payments']);

// Tools registry (FR-ADMIN-08/09/10)
$router->get('admin/tools', [ToolController::class, 'index'], $admin + ['permission' => 'admin.tools']);
$router->get('admin/tools/create', [ToolController::class, 'create'], $admin + ['permission' => 'admin.tools']);
$router->post('admin/tools/create', [ToolController::class, 'store'], $admin + ['permission' => 'admin.tools']);
$router->get('admin/tools/edit', [ToolController::class, 'edit'], $admin + ['permission' => 'admin.tools']);
$router->post('admin/tools/edit', [ToolController::class, 'update'], $admin + ['permission' => 'admin.tools']);
$router->post('admin/tools/toggle', [ToolController::class, 'toggle'], $admin + ['permission' => 'admin.tools']);

// System templates + categories (FR-TPL-01)
$router->get('admin/templates', [TemplateAdminController::class, 'index'], $admin + ['permission' => 'admin.templates']);
$router->get('admin/templates/create', [TemplateAdminController::class, 'create'], $admin + ['permission' => 'admin.templates']);
$router->post('admin/templates/create', [TemplateAdminController::class, 'store'], $admin + ['permission' => 'admin.templates']);
$router->get('admin/templates/edit', [TemplateAdminController::class, 'edit'], $admin + ['permission' => 'admin.templates']);
$router->post('admin/templates/edit', [TemplateAdminController::class, 'update'], $admin + ['permission' => 'admin.templates']);
$router->post('admin/templates/toggle', [TemplateAdminController::class, 'toggle'], $admin + ['permission' => 'admin.templates']);
$router->post('admin/templates/category', [TemplateAdminController::class, 'saveCategory'], $admin + ['permission' => 'admin.templates']);

// Global settings (FR-ADMIN-05, §11)
$router->get('admin/settings', [SettingController::class, 'index'], $admin + ['permission' => 'admin.settings']);
$router->post('admin/settings/save', [SettingController::class, 'save'], $admin + ['permission' => 'admin.settings']);

// Roles & permissions (FR-RBAC-02, §6.2)
$router->get('admin/roles', [RoleController::class, 'index'], $admin + ['permission' => 'admin.settings']);
$router->post('admin/roles/save', [RoleController::class, 'save'], $admin + ['permission' => 'admin.settings']);

// Announcements (FR-ADMIN-07)
$router->get('admin/announcements', [AnnouncementController::class, 'index'], $admin + ['permission' => 'admin.announcements']);
$router->post('admin/announcements/save', [AnnouncementController::class, 'save'], $admin + ['permission' => 'admin.announcements']);
$router->post('admin/announcements/delete', [AnnouncementController::class, 'delete'], $admin + ['permission' => 'admin.announcements']);

// Activity log + CSV exports (FR-ADMIN-06)
$router->get('admin/activity-log', [ActivityLogController::class, 'index'], $admin + ['permission' => 'admin.activity']);
$router->get('admin/activity', [ActivityLogController::class, 'index'], $admin + ['permission' => 'admin.activity']);
$router->get('admin/activity-log/export', [ActivityLogController::class, 'export'], $admin + ['permission' => 'admin.activity']);

// Platform reports + mail logs (FR-MAIL-03)
$router->get('admin/reports', [ReportController::class, 'index'], $admin + ['permission' => 'admin.reports']);
$router->get('admin/reports/mail-logs', [ReportController::class, 'mailLogs'], $admin + ['permission' => 'admin.reports']);
