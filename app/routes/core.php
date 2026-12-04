<?php
/**
 * Meme Studio — core routes (M1). Auth + profile only.
 * Later milestones add their own routes files (shop_core, tools_core,
 * tools_media, billing, admin, landing) — never edit this file for them.
 * Options: guest (signed-out only), auth (signed-in only),
 * permission (RBAC key), allow_locked (locked shops may still open it).
 */
declare(strict_types=1);

/** @var Router $router */

// Guest routes (landing is M7; for M1 the root redirects to login/profile).
$router->get('', [AuthController::class, 'showLogin'], ['guest' => true]);
$router->get('login', [AuthController::class, 'showLogin'], ['guest' => true]);
$router->post('login', [AuthController::class, 'login'], ['guest' => true]);
$router->get('register', [AuthController::class, 'showRegister'], ['guest' => true]);
$router->post('register', [AuthController::class, 'register'], ['guest' => true]);
$router->get('forgot-password', [AuthController::class, 'showForgot'], ['guest' => true]);
$router->post('forgot-password', [AuthController::class, 'forgot'], ['guest' => true]);
$router->get('reset-password', [AuthController::class, 'showReset'], ['guest' => true]);
$router->post('reset-password', [AuthController::class, 'reset'], ['guest' => true]);

// Auth routes.
$router->post('logout', [AuthController::class, 'logout'], ['auth' => true, 'allow_locked' => true]);
$router->get('locked', [AuthController::class, 'locked'], ['auth' => true, 'allow_locked' => true]);

// Profile / Settings (FR-PROFILE-01–04). Allowed while locked (read-only
// account page + theme/language must keep working when the shop is locked).
$router->get('profile', [ProfileController::class, 'show'], ['auth' => true, 'permission' => 'profile.view', 'allow_locked' => true]);
$router->post('profile', [ProfileController::class, 'update'], ['auth' => true, 'permission' => 'profile.view', 'allow_locked' => true]);
$router->post('profile/password', [ProfileController::class, 'changePassword'], ['auth' => true, 'permission' => 'profile.view', 'allow_locked' => true]);
$router->post('profile/language', [ProfileController::class, 'setLanguage'], ['auth' => true, 'permission' => 'profile.view', 'allow_locked' => true]);
$router->post('profile/theme', [ProfileController::class, 'setTheme'], ['auth' => true, 'permission' => 'profile.view', 'allow_locked' => true]);

// Super Admin profile uses the same controller (admin layout). M6 adds the
// admin dashboard at admin/dashboard; until then this is the Admin home.
$router->get('admin/profile', [ProfileController::class, 'show'], ['auth' => true, 'permission' => 'profile.view', 'allow_locked' => true]);
