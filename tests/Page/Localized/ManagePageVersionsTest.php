<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Page\Localized;

use CeibaCms\Page\Application\PageNotFound;
use CeibaCms\Page\Localized\InvalidPageVersion;
use CeibaCms\Page\Localized\LanguageUsage;
use CeibaCms\Page\Localized\ListPageGroups;
use CeibaCms\DataSource\Application\ContentRoutes;
use CeibaCms\Localization\Domain\Exception\I18nException;

final class ManagePageVersionsTest extends LocalizedPagesTestCase
{
    public function testANewVersionIsAnIndependentDraftCopy(): void
    {
        $es = $this->create()->execute(['title' => 'Precios', 'slug' => 'precios', 'status' => 'published', 'layout_id' => 'layout-1',
            'conditions' => '[{"type":"auth"}]', 'custom_css_with_session' => '.a{}', 'missing_locale_mode' => 'silent',
            'content' => [['id' => 'h', 'type' => 'h1', 'props' => ['content' => 'Precios'], 'children' => []]]]);
        $this->seo[$es] = ['id' => 'seo-1', 'meta_title' => 'Precios', 'canonical_url' => 'https://x.test/precios', 'robots' => 'noindex'];

        $en = $this->versions()->create($es, 'en');
        $this->update()->execute($en, ['title' => 'Pricing', 'slug' => 'pricing']);

        $copy = $this->pages->findById($en);
        self::assertSame(['Pricing', 'pricing', 'en', 'draft', $es, 'layout-1', '.a{}', 'silent'], [$copy['title'], $copy['slug'], $copy['locale'],
            $copy['status'], $copy['translation_group'], $copy['layout_id'], $copy['custom_css_with_session'], $copy['missing_locale_mode']]);
        self::assertSame($this->pages->findById($es)['conditions'], $copy['conditions'], 'A translation never opens a restricted page');
        self::assertSame('Precios', $copy['content'][0]['props']['content']);
        self::assertSame(['meta_title' => 'Precios', 'robots' => 'noindex'], $this->seo[$en]);
        self::assertSame(['Precios', 'published'], [$this->pages->findById($es)['title'], $this->pages->findById($es)['status']]);
    }

    public function testRejectsASecondVersionAndLanguagesThatAreNotActive(): void
    {
        $es = $this->published(['es' => 'precios'])['es'];
        $this->versions()->create($es, 'en');
        foreach (['en' => 'version_exists', 'es' => 'version_exists', 'fr' => 'locale_unknown', '../en' => 'locale_unknown', '' => 'locale_unknown'] as $locale => $reason) {
            self::assertSame($reason, $this->reason(fn () => $this->versions()->create($es, $locale)), "'{$locale}'");
        }
        self::assertSame('locale_unknown', $this->reason(fn () => $this->versions()->create($es, ['en'])));
    }

    public function testVersionsOfASitePartOrAnUnknownPageAreRefused(): void
    {
        $part = $this->create()->execute(['title' => 'Header', 'slug' => '__part-1', 'kind' => 'header']);
        self::assertSame('', $this->pages->findById($part)['locale']);
        foreach ([$part, 'page-of-another-site'] as $id) {
            try {
                $this->versions()->create($id, 'en');
                self::fail('It must be refused');
            } catch (PageNotFound) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testAnAddressIsUniquePerLanguageAndTheErrorSaysSo(): void
    {
        $this->published(['es' => 'precios']);
        self::assertSame('address_taken', $this->reason(fn () => $this->create()->execute(['title' => 'B', 'slug' => 'precios'])));
        $other = $this->create()->execute(['title' => 'B', 'slug' => 'otra']);
        self::assertSame('address_taken', $this->reason(fn () => $this->update()->execute($other, ['slug' => 'precios'])));
        $this->update()->execute($other, ['slug' => 'otra', 'title' => 'C']);
        $english = $this->create()->execute(['title' => 'B', 'slug' => 'precios', 'locale' => 'en']);
        self::assertSame('address_taken', $this->reason(fn () => $this->update()->execute($english, ['locale' => 'es'])));
    }

    public function testAnAddressCannotStartWithALanguage(): void
    {
        foreach (['en', 'en/precios', 'es/x', 'fr'] as $slug) {
            self::assertSame('address_is_language', $this->reason(fn () => $this->create()->execute(['title' => 'A', 'slug' => $slug])), $slug);
        }
        $this->create()->execute(['title' => 'A', 'slug' => 'entrada']);
    }

    public function testTheGroupIsNeverTakenFromTheClient(): void
    {
        $es = $this->published(['es' => 'precios'])['es'];
        $own = $this->create()->execute(['title' => 'X', 'slug' => 'x', 'locale' => 'en', 'translation_group' => $es]);
        self::assertSame($own, $this->pages->findById($own)['translation_group']);
        foreach ([fn () => $this->update()->execute($es, ['translation_group' => 'other']), fn () => $this->update()->execute($es, ['kind' => 'header'])] as $attempt) {
            try {
                $attempt();
                self::fail('It must be refused');
            } catch (InvalidPageVersion) {
                self::fail('Refused for another reason');
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testTheLanguageChangesOnlyToAFreeOne(): void
    {
        $ids = $this->published(['es' => 'precios', 'en' => 'pricing']);
        self::assertSame('version_exists', $this->reason(fn () => $this->update()->execute($ids['en'], ['locale' => 'es'])));
        $alone = $this->published(['es' => 'about'])['es'];
        $this->update()->execute($alone, ['locale' => 'en']);
        self::assertSame('en', $this->pages->findById($alone)['locale']);
    }

    public function testTheMissingLanguageModeBelongsToTheWholeGroup(): void
    {
        $ids = $this->published(['es' => 'precios', 'en' => 'pricing']);
        $this->update()->execute($ids['en'], ['missing_locale_mode' => 'not_found']);
        self::assertSame('not_found', $this->pages->findById($ids['es'])['missing_locale_mode']);
        $this->update()->execute($ids['es'], ['missing_locale_mode' => '']);
        self::assertNull($this->pages->findById($ids['en'])['missing_locale_mode']);
        $this->expectException(\InvalidArgumentException::class);
        $this->update()->execute($ids['es'], ['missing_locale_mode' => 'whatever']);
    }

    public function testATranslationIsOutdatedWhenTheDefaultLanguageIsPublishedLater(): void
    {
        $ids = $this->published(['es' => 'precios', 'en' => 'pricing']);
        $set = $this->db->pdo()->prepare("UPDATE {$this->db->getPrefix()}pages SET published_at = ? WHERE id = ?");
        $set->execute(['2026-02-01 10:00:00', $ids['es']]);
        $set->execute(['2026-01-01 10:00:00', $ids['en']]);
        self::assertSame(['en' => true, 'es' => false], array_column($this->versions()->of($ids['en']), 'outdated', 'locale'));
        $set->execute(['2026-03-01 10:00:00', $ids['en']]);
        self::assertSame(['en' => false, 'es' => false], array_column($this->versions()->of($ids['es']), 'outdated', 'locale'));
    }

    public function testThePanelListsGroupsWithoutSiteParts(): void
    {
        $ids = $this->published(['es' => 'precios', 'en' => 'pricing']);
        $this->published(['es' => 'contacto']);
        $this->create()->execute(['title' => 'Header', 'slug' => '__part-1', 'kind' => 'header', 'status' => 'published']);
        $list = new ListPageGroups($this->db, $this->directory());

        self::assertSame(['total' => 2, 'published' => 2, 'draft' => 0], $list->counts());
        self::assertSame(2, $list->execute()['total']);
        $found = $list->execute(['search' => 'PRICING']);
        self::assertSame([1, $ids['es'], ['en', 'es'], []], [$found['total'], $found['items'][0]['id'],
            array_column($found['items'][0]['versions'], 'locale'), $found['items'][0]['missing_locales']]);
        $missing = $list->execute(['missing' => 'en']);
        self::assertSame(['contacto', ['en']], [$missing['items'][0]['slug'], $missing['items'][0]['missing_locales']]);
        self::assertSame(1, $list->execute(['locale' => 'en'])['total']);
    }

    public function testALanguageInUseCannotBeOfferedNorDeleted(): void
    {
        $this->pages->save(['title' => 'Old', 'slug' => 'pt/old', 'locale' => 'es']);
        $this->settings['content_routes'] = '{"module:x":{"prefix":"it","search":false}}';
        $usage = new LanguageUsage($this->db, new ContentRoutes($this->settings()));
        foreach ([fn () => $usage->assertCodeIsFree('pt'), fn () => $usage->assertCodeIsFree('it'), fn () => $usage->assertNoPages('es')] as $attempt) {
            try {
                $attempt();
                self::fail('It must be refused');
            } catch (I18nException $e) {
                self::assertSame('I18N_LOCALE_IN_USE', $e->reason);
            }
        }
        $usage->assertCodeIsFree('de');
        $usage->assertNoPages('de');
    }

    private function reason(\Closure $attempt): ?string
    {
        try {
            $attempt();
        } catch (InvalidPageVersion $e) {
            return $e->reason;
        }

        return null;
    }
}
