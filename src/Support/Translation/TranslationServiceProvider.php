<?php
declare(strict_types=1);

namespace CeibaCms\Support\Translation;

use Illuminate\Translation\TranslationServiceProvider as BaseServiceProvider;

class TranslationServiceProvider extends BaseServiceProvider
{
    /**
     * Register the translation line loader.
     *
     * The repository is resolved lazily on every load: from the host's 'ceiba-cms' binding when bound, otherwise
     * from CeibaCms::container(). Nothing is captured at registration, so a new application instance in the same
     * process (tests, Octane, queue workers) never reads through a previous instance's connection.
     *
     * @return void
     */
    protected function registerLoader()
    {
        $this->app->singleton('translation.loader', function ($app) {
            $loader = new DatabaseTranslationLoader($app['files'], $app['path.lang']);
            $loader->setTranslationRepositoryResolver(new TranslationRepositoryResolver($app));

            return $loader;
        });
    }
}
