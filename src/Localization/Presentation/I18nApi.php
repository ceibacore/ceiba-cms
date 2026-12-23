<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Presentation;

use CeibaCms\Localization\Application\Catalogue;
use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Localization\Domain\Exception\I18nException;

/** REST contract of /api/i18n, the same in every host. Hosts only route, authenticate and send the response. */
final class I18nApi
{
    public function __construct(private readonly Catalogue $catalogue, private readonly LocaleDirectory $directory)
    {
    }

    /** GET /api/i18n/locales */
    public function locales(): ApiResponse
    {
        return new ApiResponse(200, ['data' => ['locales' => $this->directory->active(), 'default' => $this->directory->default()]]);
    }

    /** GET /api/i18n/{locale}/{module} */
    public function messages(string $locale, string $module, bool $signedIn, ?string $ifNoneMatch = null): ApiResponse
    {
        return $this->answer(function () use ($locale, $module, $signedIn, $ifNoneMatch): ApiResponse {
            if (!in_array($locale, $this->directory->codes(), true)) {
                throw I18nException::unknownLocale();
            }
            $public = $this->catalogue->isPublic($module);
            if (!$public && !$signedIn) {
                throw I18nException::unauthenticated(); // before looking it up: a visitor cannot list private modules
            }
            if (!in_array($module, $this->catalogue->modules(), true)) {
                throw I18nException::unknownModule();
            }
            $version = $this->catalogue->version($locale, $module);
            // "private": an academy's texts must never be served to another one from a shared cache.
            $headers = ['ETag' => "\"{$version}\"", 'Cache-Control' => 'private, no-cache'];
            foreach (explode(',', (string) $ifNoneMatch) as $known) {
                if (preg_replace('/^W\//', '', trim($known)) === $headers['ETag']) {
                    return new ApiResponse(304, null, $headers);
                }
            }

            return new ApiResponse(200, ['data' => ['locale' => $locale, 'module' => $module, 'version' => $version,
                'messages' => (object) $this->catalogue->messages($locale, $module)]], $headers);
        });
    }

    /** PUT /api/i18n/me/locale: $save receives the validated code. @param \Closure(string): void $save */
    public function chooseLocale(mixed $code, \Closure $save): ApiResponse
    {
        return $this->answer(function () use ($code, $save): ApiResponse {
            if (!in_array($code, $this->directory->codes(), true)) {
                throw I18nException::invalid('Choose one of the active languages.');
            }
            $save($code);

            return new ApiResponse(200, ['data' => ['locale' => $code]]);
        });
    }

    /** @param \Closure(): ApiResponse $action */
    public function answer(\Closure $action): ApiResponse
    {
        try {
            return $action();
        } catch (I18nException $error) {
            return new ApiResponse($error->status, ['error' => ['code' => $error->reason, 'message' => $error->getMessage()]]);
        }
    }
}
