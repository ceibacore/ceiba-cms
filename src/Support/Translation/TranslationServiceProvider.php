<?php
declare(strict_types=1);

namespace CeibaCms\Support\Translation;

use CeibaCms\Localization\Localization;
use Illuminate\Translation\TranslationServiceProvider as BaseServiceProvider;

/** Replaces Laravel's loader. The host binds Localization::class (scoped to the request); see LocalizationHost. */
class TranslationServiceProvider extends BaseServiceProvider
{
    protected function registerLoader()
    {
        $this->app->singleton('translation.loader', function ($app) {
            $framework = dirname((string) (new \ReflectionClass(BaseServiceProvider::class))->getFileName()) . '/lang';
            $loader = new CatalogueLoader($app['files'], [$framework, $app['path.lang']]);
            $loader->resolveWith(static fn (): Localization => $app->make(Localization::class));

            return $loader;
        });
    }
}
