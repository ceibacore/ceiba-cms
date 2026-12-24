<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Page\Localized;

use CeibaCms\DataSource\Application\ContentRoutes;
use CeibaCms\Localization\Application\Catalogue;
use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Localization\Domain\Repository\LanguageRepositoryInterface;
use CeibaCms\Localization\Infrastructure\StandaloneHost;
use CeibaCms\Page\Application\CreatePage;
use CeibaCms\Page\Application\GetPageWorkingRevision;
use CeibaCms\Page\Application\UpdatePage;
use CeibaCms\Page\Infrastructure\CeibaDbPageRepository;
use CeibaCms\Page\Localized\LocalizedSite;
use CeibaCms\Page\Localized\ManagePageVersions;
use CeibaCms\Page\Localized\PageAddressRules;
use CeibaCms\Page\Localized\ResolvePageAddress;
use CeibaCms\Seo\Domain\Repository\SeoRepositoryInterface;
use CeibaCms\Settings\Domain\Repository\SettingsRepositoryInterface;
use CeibaCms\Tests\Support\RevisionSchema;
use PHPUnit\Framework\TestCase;

/** A site with Spanish by default, English active and French not active. */
abstract class LocalizedPagesTestCase extends TestCase
{
    protected const SITE = 'site-1';
    protected \CeibaDB $db;
    protected CeibaDbPageRepository $pages;
    /** @var array<string, string|null> */
    protected array $settings = [];
    /** @var array<string, array<string, mixed>> entity id => SEO record */
    protected array $seo = [];
    /** @var list<array<string, mixed>> */
    protected array $languages = [
        ['code' => 'es', 'label' => 'Español', 'is_active' => 1, 'is_default' => 1],
        ['code' => 'en', 'label' => 'English', 'is_active' => 1, 'is_default' => 0],
        ['code' => 'fr', 'label' => 'Français', 'is_active' => 0, 'is_default' => 0],
    ];

    protected function setUp(): void
    {
        $this->db = RevisionSchema::create();
        $this->pages = new CeibaDbPageRepository($this->db);
    }

    protected function settings(): SettingsRepositoryInterface
    {
        $settings = $this->createMock(SettingsRepositoryInterface::class);
        $settings->method('get')->willReturnCallback(fn (string $key, ?string $default = null) => $this->settings[$key] ?? $default);

        return $settings;
    }

    protected function languages(): LanguageRepositoryInterface
    {
        $languages = $this->createMock(LanguageRepositoryInterface::class);
        $languages->method('all')->willReturnCallback(fn (): array => $this->languages);
        $languages->method('findByCode')->willReturnCallback(fn (string $code): ?array => array_values(array_filter($this->languages, static fn (array $l) => $l['code'] === $code))[0] ?? null);

        return $languages;
    }

    protected function directory(): LocaleDirectory
    {
        return new LocaleDirectory($this->languages(), $this->settings());
    }

    protected function rules(): PageAddressRules
    {
        return new PageAddressRules($this->pages, $this->directory(), $this->languages());
    }

    protected function create(): CreatePage
    {
        return new CreatePage($this->db, self::SITE, rules: $this->rules());
    }

    protected function update(): UpdatePage
    {
        return new UpdatePage($this->pages, $this->rules(), $this->pages);
    }

    protected function versions(): ManagePageVersions
    {
        $seo = $this->createMock(SeoRepositoryInterface::class);
        $seo->method('findByEntity')->willReturnCallback(fn (string $type, string|int $id): ?array => $this->seo[$id] ?? null);
        $seo->method('upsert')->willReturnCallback(function (string $type, string|int $id, array $data): void {
            $this->seo[$id] = $data;
        });

        return new ManagePageVersions($this->db, $this->pages, $this->pages, $this->rules(), $this->create(),
            new GetPageWorkingRevision($this->db, self::SITE), $seo);
    }

    protected function site(): LocalizedSite
    {
        $directory = $this->directory();
        $settings = $this->settings();

        return new LocalizedSite(new ResolvePageAddress($this->pages, $this->pages, $directory, $settings), $directory,
            new Catalogue(new StandaloneHost($this->db), static fn (): string => 'es'), new ContentRoutes($settings), $settings);
    }

    /** Published versions of one page. @param array<string, string> $slugs language => slug @return array<string, string> language => id */
    protected function published(array $slugs, ?string $mode = null): array
    {
        $ids = [];
        $group = null;
        foreach ($slugs as $locale => $slug) {
            $ids[$locale] = $this->create()->execute(['title' => ucfirst($slug), 'slug' => $slug, 'locale' => $locale,
                'status' => 'published', 'missing_locale_mode' => $mode], null, $group);
            $group ??= $ids[$locale];
        }

        return $ids;
    }
}
