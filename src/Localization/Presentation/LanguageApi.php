<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Presentation;

use CeibaCms\Localization\Application\Catalogue;
use CeibaCms\Localization\Application\CreateLanguage;
use CeibaCms\Localization\Application\DeleteLanguage;
use CeibaCms\Localization\Application\UpdateLanguage;
use CeibaCms\Localization\Domain\Exception\I18nException;
use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\Repository\LanguageRepositoryInterface;
use CeibaCms\Page\Localized\LanguageUsage;

/** POST, PATCH and DELETE of /api/i18n/locales. The host checks the permission before calling it. */
final class LanguageApi
{
    public function __construct(
        private readonly I18nApi $api,
        private readonly Catalogue $catalogue,
        private readonly LanguageRepositoryInterface $languages,
        private readonly CreateLanguage $create,
        private readonly UpdateLanguage $update,
        private readonly DeleteLanguage $delete,
        private readonly ?LanguageUsage $usage = null,
    ) {
    }

    /** @param array<string, mixed> $input */
    public function store(array $input): ApiResponse
    {
        return $this->api->answer(function () use ($input): ApiResponse {
            $code = $input['code'] ?? null;
            if (!LocaleCode::valid($code) || $this->languages->findByCode($code) !== null) {
                throw I18nException::invalid('The code is not valid, or the language already exists.');
            }
            $this->usage?->assertCodeIsFree($code);
            $this->create->execute(['code' => $code, ...self::fields($input, true)]);
            $this->touch();

            return new ApiResponse(201, ['data' => ['locale' => $code]]);
        });
    }

    /** @param array<string, mixed> $input */
    public function change(string $code, array $input): ApiResponse
    {
        return $this->api->answer(function () use ($code, $input): ApiResponse {
            $language = $this->find($code);
            $fields = self::fields($input, false);
            $default = (int) $language['is_default'] === 1;
            if ($default && (($fields['is_active'] ?? 1) === 0 || ($fields['is_default'] ?? 1) === 0)) {
                throw I18nException::invalid('The default language must stay active. Choose another default first.');
            }
            if (($fields['is_default'] ?? 0) === 1) {
                $fields['is_active'] = 1;
            }
            if (($fields['is_active'] ?? 0) === 1 && (int) $language['is_active'] !== 1) {
                $this->usage?->assertCodeIsFree($code);
            }
            $this->update->execute((string) $language['id'], $fields);
            $this->touch();

            return new ApiResponse(200, ['data' => ['locale' => $code]]);
        });
    }

    public function destroy(string $code): ApiResponse
    {
        return $this->api->answer(function () use ($code): ApiResponse {
            $language = $this->find($code);
            if ((int) $language['is_default'] === 1) {
                throw I18nException::invalid('The default language cannot be deleted.');
            }
            $this->usage?->assertNoPages($code);
            $this->delete->execute((string) $language['id']);
            $this->touch();

            return new ApiResponse(204, null);
        });
    }

    /** @return array<string, mixed> */
    private function find(string $code): array
    {
        return (LocaleCode::valid($code) ? $this->languages->findByCode($code) : null) ?? throw I18nException::unknownLocale();
    }

    private function touch(): void
    {
        $this->catalogue->touch($this->catalogue->writableLayer()->scope);
    }

    /** Known fields only, so a request never writes another column. @return array<string, mixed> */
    private static function fields(array $input, bool $labelRequired): array
    {
        $fields = [];
        if ($labelRequired || array_key_exists('label', $input)) {
            $label = is_string($input['label'] ?? null) ? trim($input['label']) : '';
            if ($label === '' || mb_strlen($label) > 100) {
                throw I18nException::invalid('The language needs a name of up to 100 characters.');
            }
            $fields['label'] = $label;
        }
        if (array_key_exists('flag', $input)) {
            $flag = $input['flag'];
            if ($flag !== null && (!is_string($flag) || mb_strlen($flag) > 50)) {
                throw I18nException::invalid('The flag is not valid.');
            }
            $fields['flag'] = $flag;
        }
        foreach (['is_active', 'is_default'] as $field) {
            if (array_key_exists($field, $input)) {
                $fields[$field] = filter_var($input[$field], FILTER_VALIDATE_BOOL) ? 1 : 0;
            }
        }

        return $fields;
    }
}
