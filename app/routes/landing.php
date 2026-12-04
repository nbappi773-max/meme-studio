<?php
/**
 * Meme Studio — landing routes (M7, PRD §21 M7, D10, FR-SHOP-02).
 * The landing page is for VISITORS only: every route here is
 * ['guest' => true], so the Router redirects a signed-in user straight to
 * their dashboard (Auth::homeRoute()) — a signed-in user never lands on
 * the landing page. public/index.php does the same redirect for '' before
 * dispatch, so both entry points agree.
 *
 * Routes: / (landing), /pricing (pricing page), /signup-cta (trial signup
 * entry point -> register for guests, dashboard for signed-in users),
 * POST /language (guest language switch, session-only).
 */
declare(strict_types=1);

/** @var Router $router */

// '' replaces the M1 root route (showLogin): guests now see the landing
// page at /, and /login still exists in core.php for the login form.
$router->get('', [LandingController::class, 'index'], ['guest' => true]);
$router->get('pricing', [LandingController::class, 'pricing'], ['guest' => true]);
$router->get('signup-cta', [LandingController::class, 'signupCta'], ['guest' => true]);
$router->post('language', [LandingController::class, 'setLanguage'], ['guest' => true]);
