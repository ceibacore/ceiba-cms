<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Page\Application\Starter;

use CeibaCms\Page\Application\Starter\AcademyHomeTree;
use CeibaCms\PageBuilder\Domain\Document\DocumentMigrator;
use CeibaCms\PageBuilder\Domain\Service\TreeNormalizer;
use CeibaCms\PageBuilder\Domain\Style\SiteDesign;
use CeibaCms\PageBuilder\Domain\Style\StyleCompiler;
use CeibaCms\PageBuilder\Domain\Style\StyledNodes;
use PHPUnit\Framework\TestCase;

/** AP-08: the starter academy home is a valid, styled page document in the academy's language and colours. */
class AcademyHomeTreeTest extends TestCase
{
    private function vars(array $over = []): array
    {
        return $over + ['name' => 'Code Academy', 'coursesUrl' => 'https://a.test/academy/course/index.php',
            'loginUrl' => 'https://a.test/academy/login/index.php', 'primary' => '#043927', 'onPrimary' => '#FFFFFF',
            'accent' => '#D4A373', 'onAccent' => '#081C15'];
    }

    public function testTheTreeIsAValidDocumentAndItsStylesCompile(): void
    {
        $tree = AcademyHomeTree::build($this->vars());

        $report = (new DocumentMigrator())->migrate((new TreeNormalizer())->preparePageContent($tree), 'home');
        $this->assertTrue($report->isSuccessful);
        $compiled = StyleCompiler::compile(SiteDesign::defaults(), StyledNodes::collect($tree));
        $this->assertSame([], $compiled->diagnostics);
        $json = json_encode($tree);
        $this->assertStringContainsString('#043927', $json);
        $this->assertStringContainsString('Code Academy', $json);
        $this->assertStringContainsString('Explorar cursos', $json);
        $this->assertSame(AcademyHomeTree::NOTICE, $tree[0]['_id'], 'the default home opens with the under-construction notice');
        $this->assertSame('Sitio en construcción', $tree[0]['children'][0]['props']['content']);
        $this->assertStringNotContainsString('LMS', $json);
    }

    public function testLanguageTaglineAndColourValidation(): void
    {
        $json = json_encode(AcademyHomeTree::build($this->vars(['locale' => 'en', 'tagline' => 'Our motto'])));
        $this->assertStringContainsString('Browse courses', $json);
        $this->assertStringContainsString('Our motto', $json);

        $this->expectException(\InvalidArgumentException::class);
        AcademyHomeTree::build($this->vars(['primary' => 'red;}body{']));
    }
}
