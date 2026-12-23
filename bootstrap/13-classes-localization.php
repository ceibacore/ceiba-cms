<?php
declare(strict_types=1);

// Class files for hosts without Composer autoload (localization). Loaded in order by bootstrap.php (shared scope).

require_once dirname(__DIR__) . '/src/Localization/Domain/Exception/I18nException.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/LocaleCode.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/ModuleName.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/Messages.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/ResolvedLocale.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/LocaleRequest.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/OverrideStore.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/OverrideLayer.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/CatalogueCache.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/LocalizationHost.php';
require_once dirname(__DIR__) . '/src/Localization/Domain/Repository/LanguageRepositoryInterface.php';
require_once dirname(__DIR__) . '/src/Localization/Infrastructure/CeibaDbLanguageRepository.php';
require_once dirname(__DIR__) . '/src/Localization/Infrastructure/CeibaDbOverrideStore.php';
require_once dirname(__DIR__) . '/src/Localization/Infrastructure/FileCatalogueSource.php';
require_once dirname(__DIR__) . '/src/Localization/Infrastructure/StandaloneHost.php';
require_once dirname(__DIR__) . '/src/Localization/Application/Catalogue.php';
require_once dirname(__DIR__) . '/src/Localization/Application/LocaleDirectory.php';
require_once dirname(__DIR__) . '/src/Localization/Application/LocaleResolver.php';
require_once dirname(__DIR__) . '/src/Localization/Application/SetOverride.php';
require_once dirname(__DIR__) . '/src/Localization/Application/ListTranslations.php';
require_once dirname(__DIR__) . '/src/Localization/Application/UpdateTranslations.php';
require_once dirname(__DIR__) . '/src/Localization/Application/ListLanguages.php';
require_once dirname(__DIR__) . '/src/Localization/Application/CreateLanguage.php';
require_once dirname(__DIR__) . '/src/Localization/Application/UpdateLanguage.php';
require_once dirname(__DIR__) . '/src/Localization/Application/DeleteLanguage.php';
require_once dirname(__DIR__) . '/src/Localization/Presentation/ApiResponse.php';
require_once dirname(__DIR__) . '/src/Localization/Presentation/I18nApi.php';
require_once dirname(__DIR__) . '/src/Localization/Presentation/LanguageApi.php';
require_once dirname(__DIR__) . '/src/Localization/Localization.php';
