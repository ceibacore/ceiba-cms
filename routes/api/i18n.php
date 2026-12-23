<?php

declare(strict_types=1);

// Languages and texts (/api/i18n). Loaded by routes/api.php, which defines $router and $container.
// Campus and Core expose the same contract from Laravel, over the same I18nApi and LanguageApi.

use CeibaCms\Localization\Presentation\ApiResponse;

/** @var \CeibaCms\Http\Router $router */
/** @var array<string, mixed> $container */

/** @var \CeibaCms\Localization\Localization $localization */
$localization = $container['services']['localization'];
$languageApi = $localization->languages($container);

$sendI18n = static function (ApiResponse $response): void {
    http_response_code($response->status);
    foreach ($response->headers as $name => $value) {
        header("{$name}: {$value}");
    }
    if ($response->body !== null) {
        header('Content-Type: application/json');
        echo json_encode($response->body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
};
$i18nInput = static function (): array {
    $data = json_decode((string) file_get_contents('php://input'), true);

    return is_array($data) ? $data : [];
};
$i18nMessages = static fn (string $locale, string $module) => $sendI18n($localization->api->messages(
    $locale, $module, (bool) $container['auth']->check(), $_SERVER['HTTP_IF_NONE_MATCH'] ?? null));

$router->get('/api/i18n/locales', fn () => $sendI18n($localization->api->locales()), 'i18n.locales');
$router->post('/api/i18n/locales', fn () => $sendI18n($languageApi->store($i18nInput())), 'i18n.locales.store')
    ->middleware('auth', 'csrf', 'permission:localization.manage');
$router->patch('/api/i18n/locales/{code}', fn ($code) => $sendI18n($languageApi->change($code, $i18nInput())), 'i18n.locales.update')
    ->middleware('auth', 'csrf', 'permission:localization.manage');
$router->delete('/api/i18n/locales/{code}', fn ($code) => $sendI18n($languageApi->destroy($code)), 'i18n.locales.delete')
    ->middleware('auth', 'csrf', 'permission:localization.manage');
$router->get('/api/i18n/{locale}/{module}', $i18nMessages, 'i18n.messages');
$router->get('/api/i18n/{locale}/{folder}/{module}', fn ($locale, $folder, $module) => $i18nMessages($locale, "{$folder}/{$module}"), 'i18n.messages.folder');
