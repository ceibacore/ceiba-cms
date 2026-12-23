<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\LocaleRequest;
use CeibaCms\Localization\Domain\ModuleName;

final class LocaleResolverTest extends LocalizationTestCase
{
    /** @dataProvider requests */
    public function testOrderOfPreference(LocaleRequest $request, string $code, string $reason): void
    {
        $resolved = $this->request($this->database())->resolver->resolve($request);
        self::assertSame([$code, $reason], [$resolved->code, $resolved->reason]);
    }

    /** @return iterable<string, array{0: LocaleRequest, 1: string, 2: string}> */
    public static function requests(): iterable
    {
        yield 'account before cookie' => [LocaleRequest::panel('en', 'es', 'es'), 'en', 'user'];
        yield 'cookie without account' => [LocaleRequest::panel(null, 'en', 'es'), 'en', 'cookie'];
        yield 'address before everything' => [LocaleRequest::site('en', 'es', 'es', 'es'), 'en', 'url'];
        yield 'query before cookie' => [LocaleRequest::site(null, 'en', 'es', null), 'en', 'query'];
        yield 'inactive language ignored' => [LocaleRequest::site(null, 'fr', 'fr', 'fr'), 'es', 'default'];
        yield 'garbage ignored' => [LocaleRequest::site('../..', ['en'], "en\0", 'x;;,'), 'es', 'default'];
        yield 'browser weights' => [LocaleRequest::panel(null, null, 'fr;q=0.9, es;q=0.5, en;q=0.8'), 'en', 'browser'];
        yield 'browser region' => [LocaleRequest::panel(null, null, 'en-US,en;q=0.9'), 'en', 'browser'];
        yield 'refused by the browser' => [LocaleRequest::panel(null, null, 'en;q=0'), 'es', 'default'];
        yield 'nothing' => [LocaleRequest::panel(null, null, null), 'es', 'default'];
    }

    public function testWithoutDatabaseThereAreTwoLanguages(): void
    {
        $directory = $this->request(null)->directory;
        self::assertSame(['es', 'en'], $directory->codes());
        self::assertSame('es', $directory->default());
    }

    public function testCodesAndModulesAreStrict(): void
    {
        foreach (['es', 'es-CO'] as $code) {
            self::assertTrue(LocaleCode::valid($code));
        }
        foreach (['', 'ES', 'es_CO', '../es', "es\n", 'es/..', null, 1] as $code) {
            self::assertFalse(LocaleCode::valid($code));
        }
        foreach (['../x', '/x', 'a/b/c', 'a//b', "a\n", 'A', 'a.b'] as $module) {
            self::assertFalse(ModuleName::valid($module));
        }
    }

    /** A visitor whose browser asks for neither language sees Spanish, as in Campus and Core. */
    public function testANewSiteStartsInSpanish(): void
    {
        $db = $this->database();
        $db->pdo()->exec('DELETE FROM ' . $db->getPrefix() . 'languages');
        (new \CeibaCms\Seeders\SystemTranslationsSeeder($db, $db->getPrefix()))->run();
        $languages = array_column($db->query('languages')->get(), 'is_default', 'code');
        ksort($languages);
        self::assertSame(['en' => 0, 'es' => 1], array_map('intval', $languages));
        self::assertSame(0, $db->query('translations')->count());
    }
}
