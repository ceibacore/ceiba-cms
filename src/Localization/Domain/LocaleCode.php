<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** Language codes: "es", "en", "es-CO". Anything else is rejected before it can reach a path or a cache key. */
final class LocaleCode
{
    private const PATTERN = '/^[a-z]{2,3}(-[A-Z]{2})?$/D';

    public static function valid(mixed $code): bool
    {
        return is_string($code) && preg_match(self::PATTERN, $code) === 1;
    }

    /** "es-CO" → "es"; a code without region is its own base. */
    public static function base(string $code): string
    {
        return explode('-', $code)[0];
    }

    /**
     * Languages to read, from the least to the most specific, without repeats: default, base, exact.
     *
     * @return list<string>
     */
    public static function chain(string $locale, string $default): array
    {
        $chain = [];
        foreach ([self::base($default), $default, self::base($locale), $locale] as $code) {
            $chain = array_values(array_diff($chain, [$code]));
            $chain[] = $code;
        }

        return $chain;
    }
}
