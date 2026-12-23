<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use CeibaCms\Localization\Application\CreateLanguage;
use CeibaCms\Localization\Application\DeleteLanguage;
use CeibaCms\Localization\Application\UpdateLanguage;
use CeibaCms\Localization\Infrastructure\CeibaDbLanguageRepository;

final class I18nApiTest extends LocalizationTestCase
{
    public function testAModuleIsServedWithItsVersion(): void
    {
        $api = $this->request($this->database())->api;
        $first = $api->messages('es', 'store', false);
        self::assertSame(200, $first->status);
        self::assertSame('Tienda', ((array) $first->body['data']['messages'])['title']);
        self::assertStringContainsString('private', $first->headers['Cache-Control']);
        foreach ([$first->headers['ETag'], 'W/' . $first->headers['ETag'], '"x", ' . $first->headers['ETag']] as $known) {
            self::assertSame(304, $api->messages('es', 'store', false, $known)->status);
        }
        self::assertSame(200, $api->messages('es', 'store', false, '"old"')->status);
    }

    public function testPrivateModulesNeedASession(): void
    {
        $api = $this->request($this->database())->api;
        self::assertSame(401, $api->messages('es', 'panel', false)->status);
        self::assertSame(401, $api->messages('es', 'unknown', false)->status, 'A visitor cannot tell which private modules exist');
        self::assertSame(200, $api->messages('es', 'panel', true)->status);
    }

    public function testWhatDoesNotExistIsA404(): void
    {
        $api = $this->request($this->database())->api;
        foreach ([['fr', 'store'], ['../es', 'store'], ['es', '../../config/app'], ['es', '/etc/passwd'], ['es', 'unknown']] as [$locale, $module]) {
            self::assertSame(404, $api->messages($locale, $module, true)->status, "{$locale} {$module}");
        }
    }

    public function testOnlyAnActiveLanguageCanBeChosen(): void
    {
        $api = $this->request($this->database())->api;
        $saved = [];
        $save = static function (string $code) use (&$saved): void {
            $saved[] = $code;
        };
        self::assertSame(200, $api->chooseLocale('en', $save)->status);
        foreach (['fr', 'xx', null, ['en']] as $code) {
            self::assertSame(422, $api->chooseLocale($code, $save)->status);
        }
        self::assertSame(['en'], $saved);
    }

    public function testLanguagesAreManagedByCode(): void
    {
        $db = $this->database();
        $repository = new CeibaDbLanguageRepository($db);
        $l10n = $this->request($db);
        $languages = $l10n->languages(['repositories' => ['language' => $repository], 'useCases' => [
            'createLanguage' => new CreateLanguage($db, $repository), 'updateLanguage' => new UpdateLanguage($db, $repository),
            'deleteLanguage' => new DeleteLanguage($db, $repository)]]);

        self::assertSame(201, $languages->store(['code' => 'pt', 'label' => 'Português', 'is_active' => true, 'id' => 'evil'])->status);
        self::assertNotSame('evil', $repository->findByCode('pt')['id']);
        self::assertSame(422, $languages->store(['code' => 'pt', 'label' => 'Otra vez'])->status);
        self::assertSame(422, $languages->store(['code' => '../x', 'label' => 'x'])->status);
        self::assertSame('Tienda', $this->request($db)->catalogue->messages('pt', 'store')['title'], 'A new language reads the default one');

        self::assertSame(422, $languages->change('es', ['is_active' => false])->status);
        self::assertSame(422, $languages->destroy('es')->status);
        self::assertSame(200, $languages->change('en', ['is_default' => true])->status);
        self::assertSame('en', $this->request($db)->directory->default());
        self::assertSame(204, $languages->destroy('pt')->status);
        self::assertSame(404, $languages->destroy('pt')->status);
    }
}
