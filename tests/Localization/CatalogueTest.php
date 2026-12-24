<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use CeibaCms\Localization\Domain\Exception\I18nException;

final class CatalogueTest extends LocalizationTestCase
{
    public function testAChangeWinsOverTheFileAndResettingItGivesTheOriginalBack(): void
    {
        $db = $this->database();
        $this->request($db)->setOverride->put('es', 'store.title', 'Mi tienda', '7');
        self::assertSame('Mi tienda', $this->request($db)->catalogue->messages('es', 'store')['title']);
        self::assertSame('7', $db->query('translations')->first()['updated_by']);

        $this->request($db)->setOverride->reset('es', 'store.title');
        self::assertSame('Tienda', $this->request($db)->catalogue->messages('es', 'store')['title']);
    }

    public function testSavingTheTextOfTheFileStoresNothing(): void
    {
        $db = $this->database();
        $this->request($db)->setOverride->put('es', 'store.title', 'Otra');
        $this->request($db)->setOverride->put('es', 'store.title', 'Tienda');
        self::assertSame(0, $db->query('translations')->count());
    }

    /** T-01: both academies share the cache, never the texts. */
    public function testAnAcademyNeverReadsTheTextsOfAnother(): void
    {
        [$platform, $a, $b] = [$this->database(), $this->database(), $this->database()];
        $this->request($platform, $a, 'a')->setOverride->put('es', 'store.title', 'Tienda A');
        self::assertSame('Tienda A', $this->request($platform, $a, 'a')->catalogue->messages('es', 'store')['title']);
        self::assertSame('Tienda', $this->request($platform, $b, 'b')->catalogue->messages('es', 'store')['title']);
        self::assertSame('Tienda', $this->request($platform)->catalogue->messages('es', 'store')['title']);
    }

    public function testTheAcademyWinsOverThePlatformInPublicModules(): void
    {
        [$platform, $a] = [$this->database(), $this->database()];
        $this->request($platform)->setOverride->put('es', 'store.title', 'Plataforma');
        self::assertSame('Plataforma', $this->request($platform, $a)->catalogue->messages('es', 'store')['title']);
        $this->request($platform, $a)->setOverride->put('es', 'store.title', 'Academia');
        self::assertSame('Academia', $this->request($platform, $a)->catalogue->messages('es', 'store')['title']);
    }

    /** AC-SEC-03, also when the row reached its database some other way. */
    public function testAnAcademyCannotChangeThePanel(): void
    {
        [$platform, $a] = [$this->database(), $this->database()];
        $a->query('translations')->insert(['id' => 'x', 'language_id' => 'id-es', 'group' => 'panel', 'key' => 'title', 'value' => 'Colado']);
        self::assertSame('Panel', $this->request($platform, $a)->catalogue->messages('es', 'panel')['title']);
        $this->expectReason('I18N_SCOPE_FORBIDDEN', fn () => $this->request($platform, $a)->setOverride->put('es', 'panel.title', 'Mío'));
    }

    /** FEAT-028 AC-SEC-03: a visitor reads the checkout, but its academy does not rewrite it. */
    public function testAnAcademyCannotChangeAProtectedPublicModule(): void
    {
        $this->file('es', 'shop/checkout', ['pay' => 'Pagar']);
        $this->file('es', 'shop/cart', ['title' => 'Carrito']);
        [$platform, $a] = [$this->database(), $this->database()];
        $a->query('translations')->insert(['id' => 'x', 'language_id' => 'id-es', 'group' => 'shop/checkout', 'key' => 'pay', 'value' => 'Gratis']);
        $request = $this->request($platform, $a);
        self::assertTrue($request->catalogue->isPublic('shop/checkout'));
        self::assertSame('Pagar', $request->catalogue->messages('es', 'shop/checkout')['pay']);
        self::assertNotContains('shop/checkout', array_column($request->listTranslations->execute('es'), 'group'));
        $this->expectReason('I18N_SCOPE_FORBIDDEN', fn () => $this->request($platform, $a)->setOverride->put('es', 'shop/checkout.pay', 'Gratis'));
        $request->setOverride->put('es', 'shop/cart.title', 'Cesta');
        self::assertSame('Cesta', $this->request($platform, $a)->catalogue->messages('es', 'shop/cart')['title']);
        $this->request($platform)->setOverride->put('es', 'shop/checkout.pay', 'Pagar ahora');
        self::assertSame('Pagar ahora', $this->request($platform, $a)->catalogue->messages('es', 'shop/checkout')['pay']);
    }

    public function testAMissingTextComesFromTheBaseLanguageAndThenTheDefaultOne(): void
    {
        $catalogue = $this->request($this->database())->catalogue;
        self::assertSame('Store', $catalogue->messages('en-US', 'store')['title']);
        self::assertSame('Solo en español', $catalogue->messages('en-US', 'store')['only_es']);
        self::assertSame([], $catalogue->messages('es', 'nothing'));
    }

    public function testTheFilesAnswerWithoutDatabaseOrCache(): void
    {
        self::assertSame('Tienda', $this->request(null)->catalogue->messages('es', 'store')['title']);
        $this->cache->broken = true;
        self::assertSame('Tienda', $this->request($this->database())->catalogue->messages('es', 'store')['title']);
    }

    public function testTheVersionChangesWithEveryChangeOnlyInItsScope(): void
    {
        [$platform, $a, $b] = [$this->database(), $this->database(), $this->database()];
        $version = fn ($db, $id) => $this->request($platform, $db, $id)->catalogue->version('es', 'store');
        [$beforeA, $beforeB] = [$version($a, 'a'), $version($b, 'b')];
        self::assertSame($beforeA, $version($a, 'a'));
        $this->request($platform, $a, 'a')->setOverride->put('es', 'store.title', 'Nueva');
        self::assertNotSame($beforeA, $version($a, 'a'));
        self::assertSame($beforeB, $version($b, 'b'));
    }

    public function testInvalidChangesAreRejected(): void
    {
        $set = $this->request($this->database())->setOverride;
        $this->expectReason('I18N_MARKUP', fn () => $set->put('es', 'store.title', '<img src=x onerror=alert(1)>'));
        $this->expectReason('I18N_MARKUP', fn () => $set->put('es', 'store.title', '</script >'));
        $this->expectReason('I18N_PLACEHOLDER_MISMATCH', fn () => $set->put('es', 'store.hello', 'Hola'));
        $this->expectReason('I18N_INVALID', fn () => $set->put('es', 'store.title', '  '));
        $this->expectReason('I18N_KEY_UNKNOWN', fn () => $set->put('es', 'store.other', 'x'));
        $this->expectReason('I18N_KEY_UNKNOWN', fn () => $set->put('es', '../../etc/passwd', 'x'));
        $this->expectReason('I18N_LOCALE_UNKNOWN', fn () => $set->put('fr', 'store.title', 'Magasin'));
    }

    public function testTheEditingScreenOnlyStoresWhatChanged(): void
    {
        $db = $this->database();
        $l10n = $this->request($db);
        $rows = $l10n->listTranslations->execute('es');
        $index = array_search(['store', 'title'], array_map(static fn ($r) => [$r['group'], $r['key']], $rows), true);
        $rows[$index]['value'] = 'Cambiada';
        $rows = array_map(static fn (array $r): array => ['value' => trim($r['value'])] + $r, $rows); // as Laravel forms do
        self::assertSame(1, $l10n->updateTranslations->execute('es', $rows, '1'));
        self::assertSame(1, $db->query('translations')->count());
        self::assertTrue($this->request($db)->listTranslations->execute('es')[$index]['overridden']);
    }

    public function testAChangedTextKeepsTheSpacesItsPlaceNeeds(): void
    {
        $db = $this->database();
        $this->request($db)->setOverride->put('es', 'store.failed', 'Fallo:');
        self::assertSame('Fallo: ', $this->request($db)->catalogue->messages('es', 'store')['failed']);
        $this->request($db)->setOverride->put('es', 'store.failed', 'Error:');
        self::assertSame(0, $db->query('translations')->count());
    }

    private function expectReason(string $reason, \Closure $action): void
    {
        try {
            $action();
            self::fail("Expected {$reason}");
        } catch (I18nException $error) {
            self::assertSame($reason, $error->reason);
        }
    }
}
