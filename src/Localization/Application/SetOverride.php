<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Application;

use CeibaCms\Localization\Domain\Exception\I18nException;
use CeibaCms\Localization\Domain\Messages;
use CeibaCms\Localization\Domain\ModuleName;
use CeibaCms\Localization\Domain\OverrideLayer;

/** Changes a text, or gives back the original one, in the strongest layer of the request (the academy's, if any). */
final class SetOverride
{
    private const MAX_LENGTH = 5000;

    public function __construct(private readonly Catalogue $catalogue, private readonly LocaleDirectory $directory)
    {
    }

    public function put(string $locale, string $key, string $value, ?string $actorId = null): void
    {
        [$layer, $module, $path] = $this->target($locale, $key);
        $original = $this->reference($locale, $module)[$path];
        if (trim($value) === '' || mb_strlen($value) > self::MAX_LENGTH) {
            throw I18nException::invalid('The text is empty or too long.');
        }
        if (preg_match('/<\s*[a-z!\/?]/i', $value) === 1) {
            throw I18nException::markup();
        }
        if (Messages::parameters($value) !== Messages::parameters($original)) {
            throw I18nException::placeholderMismatch();
        }
        // Forms trim what they send; "Error: " needs its space because something is written after it.
        $value = Messages::keepEdges($value, $original);
        // The text of the file is not a change: storing it would freeze it against later corrections.
        if ($value === ($this->catalogue->original($locale, $module)[$path] ?? null)) {
            $this->store($layer)->reset($locale, $module, $path);
        } else {
            $this->store($layer)->put($locale, $module, $path, $value, $actorId);
        }
        $this->catalogue->touch($layer->scope);
    }

    public function reset(string $locale, string $key): void
    {
        [$layer, $module, $path] = $this->target($locale, $key);
        $this->store($layer)->reset($locale, $module, $path);
        $this->catalogue->touch($layer->scope);
    }

    /** @return array{0: OverrideLayer, 1: string, 2: string} */
    private function target(string $locale, string $key): array
    {
        if (!in_array($locale, $this->directory->codes(), true)) {
            throw I18nException::unknownLocale();
        }
        [$module, $path] = ModuleName::split($key) ?? throw I18nException::unknownKey();
        if (!isset($this->reference($locale, $module)[$path])) {
            throw I18nException::unknownKey();
        }
        $layer = $this->catalogue->writableLayer();
        if ($layer->publicOnly && !$this->catalogue->isEditableByAcademy($module)) {
            throw I18nException::forbiddenScope();
        }

        return [$layer, $module, $path];
    }

    /** The file texts of the language, completed with the default language. @return array<string, string> */
    private function reference(string $locale, string $module): array
    {
        return array_replace($this->catalogue->original($this->directory->default(), $module),
            $this->catalogue->original($locale, $module));
    }

    private function store(OverrideLayer $layer): \CeibaCms\Localization\Domain\OverrideStore
    {
        return ($layer->store)() ?? throw I18nException::invalid('Texts cannot be saved right now.');
    }
}
