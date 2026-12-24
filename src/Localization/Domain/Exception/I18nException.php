<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain\Exception;

/** A rejected localization request: `reason` is the stable code of the API and `status` its HTTP status. */
final class I18nException extends \DomainException
{
    private function __construct(public readonly string $reason, public readonly int $status, string $message)
    {
        parent::__construct($message);
    }

    public static function unknownLocale(): self
    {
        return new self('I18N_LOCALE_UNKNOWN', 404, 'Unknown language.');
    }

    public static function unknownModule(): self
    {
        return new self('I18N_MODULE_UNKNOWN', 404, 'Unknown module.');
    }

    public static function unknownKey(): self
    {
        return new self('I18N_KEY_UNKNOWN', 404, 'Unknown text.');
    }

    public static function unauthenticated(): self
    {
        return new self('I18N_UNAUTHENTICATED', 401, 'Sign in to read this module.');
    }

    public static function forbiddenScope(): self
    {
        return new self('I18N_SCOPE_FORBIDDEN', 403, 'An academy can only change the texts of its store and its site.');
    }

    public static function placeholderMismatch(): self
    {
        return new self('I18N_PLACEHOLDER_MISMATCH', 422, 'The text must keep the same :parameters as the original.');
    }

    public static function markup(): self
    {
        return new self('I18N_MARKUP', 422, 'A text cannot contain HTML.');
    }

    public static function localeInUse(string $message): self
    {
        return new self('I18N_LOCALE_IN_USE', 409, $message);
    }

    public static function invalid(string $message): self
    {
        return new self('I18N_INVALID', 422, $message);
    }
}
