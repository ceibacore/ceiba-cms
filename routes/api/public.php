<?php

declare(strict_types=1);

// Public routing (home and catch-all, which MUST stay last). Loaded by routes/api.php, which defines $router and $container.

use CeibaCms\Http\Controllers\PageRenderController;
use CeibaCms\Http\Controllers\HomeController;
use CeibaCms\Http\Controllers\PublicSiteController;

/** @var \CeibaCms\Http\Router $router */
/** @var array<string, mixed> $container */

// ── Public Routing — Home ────────────────────────────────────────────────────
$pageRenderController = new PageRenderController(
    $container['useCases']['getPageBySlug'],
    $container['bladeRenderer'],
    $container['useCases']['getLayoutById'],
    $container['useCases']['getDefaultLayout'],
    $container['layoutRenderer'],
    $container['useCases']['getNavbar'],
    $container['useCases']['getPageTemplateById'],
    $container['conditionEngine'],
    $container['auth'],
    $container['repositories']['settings'],
    $container['repositories']['seo'],
    $container['services']['pageAssembler'] ?? null,
    $container['services']['assembleSitePage'] ?? null,
    $container['services']['assembleContentPage'] ?? null,
    $container['services']['localizedSite'],
);

$homeController = new HomeController(
    $container['useCases']['getPageBySlug'],
    $pageRenderController,
);

$publicSiteController = new PublicSiteController(
    $container['services']['localizedSite'],
    $container['services']['localization']->resolver,
    $pageRenderController,
    $homeController,
    $container['reservedPathChecker'],
);

$router->get('/', fn() => $publicSiteController->show('/'), 'home');

// ── Public Routing — Catch-all (MUST BE LAST) ────────────────────────────────
$router->get('/{path}', fn (string $path) => $publicSiteController->show($path), 'page.public');
