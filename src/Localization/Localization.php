<?php
declare(strict_types=1);

namespace CeibaCms\Localization;

use CeibaCms\Localization\Application\Catalogue;
use CeibaCms\Localization\Application\ListTranslations;
use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Localization\Application\LocaleResolver;
use CeibaCms\Localization\Application\SetOverride;
use CeibaCms\Localization\Application\UpdateTranslations;
use CeibaCms\Localization\Domain\LocalizationHost;
use CeibaCms\Localization\Presentation\I18nApi;
use CeibaCms\Localization\Presentation\LanguageApi;

/** Entry point of the localization engine. Hosts build one per request, with their LocalizationHost. */
final class Localization
{
    public readonly Catalogue $catalogue;
    public readonly LocaleResolver $resolver;
    public readonly SetOverride $setOverride;
    public readonly ListTranslations $listTranslations;
    public readonly UpdateTranslations $updateTranslations;
    public readonly I18nApi $api;

    /** @param array<string, mixed> $container the CMS container of the request, whose database holds the languages */
    public static function forContainer(LocalizationHost $host, array $container, string $hostDefault = 'es'): self
    {
        return new self($host, new LocaleDirectory($container['repositories']['language'] ?? null,
            $container['repositories']['settings'] ?? null, $hostDefault));
    }

    public function __construct(public readonly LocalizationHost $host, public readonly LocaleDirectory $directory)
    {
        $this->catalogue = new Catalogue($host, $directory->default(...));
        $this->resolver = new LocaleResolver($directory);
        $this->setOverride = new SetOverride($this->catalogue, $directory);
        $this->listTranslations = new ListTranslations($this->catalogue);
        $this->updateTranslations = new UpdateTranslations($this->catalogue, $this->setOverride);
        $this->api = new I18nApi($this->catalogue, $directory);
    }

    /** Management of the languages of a CMS container. @param array<string, mixed> $container */
    public function languages(array $container): LanguageApi
    {
        return new LanguageApi($this->api, $this->catalogue, $container['repositories']['language'],
            $container['useCases']['createLanguage'], $container['useCases']['updateLanguage'], $container['useCases']['deleteLanguage'],
            $container['services']['languageUsage'] ?? null);
    }
}
