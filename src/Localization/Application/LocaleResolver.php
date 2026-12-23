<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Application;

use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\LocaleRequest;
use CeibaCms\Localization\Domain\ResolvedLocale;

/** The one rule that decides the language of a request, for panels and public sites alike. */
final class LocaleResolver
{
    public function __construct(private readonly LocaleDirectory $directory)
    {
    }

    public function resolve(LocaleRequest $request): ResolvedLocale
    {
        $codes = $this->directory->codes();
        foreach ($request->candidates as $reason => $candidate) {
            if (is_string($candidate) && in_array($candidate, $codes, true)) {
                return new ResolvedLocale($candidate, $reason);
            }
        }
        foreach (self::accepted($request->acceptLanguage) as $wanted) {
            foreach ([$wanted, LocaleCode::base($wanted)] as $candidate) {
                if (in_array($candidate, $codes, true)) {
                    return new ResolvedLocale($candidate, 'browser');
                }
            }
        }

        return new ResolvedLocale($this->directory->default(), 'default');
    }

    /** Languages of an Accept-Language header, the preferred first. @return list<string> */
    private static function accepted(?string $header): array
    {
        $weights = [];
        foreach (array_slice(explode(',', (string) $header), 0, 20) as $part) {
            if (preg_match('/^\s*([a-zA-Z]{2,3})(?:-([a-zA-Z]{2}))?\s*(?:;\s*q=([01](?:\.\d{1,3})?))?\s*$/D', $part, $m)) {
                $code = strtolower($m[1]) . (($m[2] ?? '') !== '' ? '-' . strtoupper($m[2]) : '');
                $weight = ($m[3] ?? '') !== '' ? (float) $m[3] : 1.0;
                if ($weight > 0) {
                    $weights[$code] ??= $weight;
                }
            }
        }
        arsort($weights); // stable: equal weights keep the header order

        return array_map('strval', array_keys($weights));
    }
}
