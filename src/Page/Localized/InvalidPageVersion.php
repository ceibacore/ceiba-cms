<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

/** A language or an address a page cannot take. `reason` is the key of the message under errors.page. */
final class InvalidPageVersion extends \InvalidArgumentException
{
    public function __construct(public readonly string $reason, public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function addressTaken(string $slug, string $locale): self
    {
        return new self('address_taken', 'slug', "Another page already uses the address '{$slug}' in the language '{$locale}'");
    }

    public static function reservedAddress(string $slug): self
    {
        return new self('address_is_language', 'slug', "The address '{$slug}' starts with a language code");
    }

    public static function unknownLocale(): self
    {
        return new self('locale_unknown', 'locale', 'The language is not one of the active languages of the site');
    }

    public static function versionExists(string $locale): self
    {
        return new self('version_exists', 'locale', "The page already has a version in the language '{$locale}'");
    }
}
