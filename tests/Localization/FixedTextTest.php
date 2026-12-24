<?php
declare(strict_types=1);

namespace CeibaCms\Tests\Localization;

use CeibaCms\Localization\Tooling\FixedText\Finder;
use CeibaCms\Localization\Tooling\ProjectCheck;
use CeibaCms\Localization\Tooling\ProjectConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** FEAT-028 REQ-008: which texts of the code count as fixed, and what a finished path does with them. */
final class FixedTextTest extends TestCase
{
    /** @return iterable<string, array{0: string, 1: string, 2: list<string>}> file, code, "line kind text" */
    public static function samples(): iterable
    {
        yield 'svelte markup and attributes' => ['A.svelte', "<h1>Mis cursos</h1>\n<input placeholder=\"Buscar\" title={__('a.b')}>", ['1 svelte Mis cursos', '2 svelte Buscar']];
        yield 'strings of a component' => ['A.svelte', "<script>\nconst s = { paid: 'Pagado' };\n</script>\n<b>{ok ? 'Guardado' : __('a.b')}</b>", ['2 script Pagado', '4 script Guardado']];
        yield 'an apostrophe of the markup opens no string' => ['A.svelte', "<p>Don't</p>{x}<p>l'estado</p>", ["1 svelte Don't", "1 svelte l'estado"]];
        yield 'typescript' => ['a.ts', "// 'Cancelar la compra'\nconst url = 'https://x.y/el/pago'; alert(`Se envió a \${mail}`);", ['2 script Se envió a ${mail}']];
        yield 'codes are not texts' => ['a.ts', "f('pago', 'curso.estado', 'btn btn-primary', 'el-GR', 'admin/usuarios', '[data-el=\"' + name, '[data-el=\"bar\"]')", []];
        yield 'blade' => ['a.blade.php', "<h1>Bienvenido</h1>\n@section('title', 'Crear una cuenta')\n<p>{{ \$x ?? 'Sin nombre' }} tu@correo.com</p>\n@if(f('(')) <i>{{ __('a.b') }}</i> @endif\n<script>alert('No se pudo guardar')</script>",
            ['1 blade Bienvenido', '2 blade Crear una cuenta', '3 blade Sin nombre', '3 blade … tu@correo.com', '5 blade No se pudo guardar']];
        yield 'php' => ['a.php', "<?php\n// 'No se pudo'\n\$m = 'No se pudo guardar';\n\$n = \"Hola, {\$x}: el pago falló\";\nthrow new E('Not found');", ['3 php No se pudo guardar', '4 php : el pago falló']];
        yield 'logs' => ['a.php', "<?php\nLog::error('No se pudo (x)', ['a' => f('el pago')]);\nlogger('la cola');\n\$m = 'El pago';", ['4 php El pago']];
        yield 'marked with a reason' => ['a.php', "<?php\n// i18n-ignore: code of the bank\n\$m = 'Pago por el banco';\n\$n = 'La cuenta'; // i18n-ignore: name", []];
    }

    /** @param list<string> $expected */
    #[DataProvider('samples')]
    public function testFindsTheTextsForPeople(string $file, string $code, array $expected): void
    {
        $found = array_map(static fn (array $t): string => "{$t['line']} {$t['kind']} {$t['text']}", Finder::find($file, $code));
        sort($found);
        self::assertSame($expected, $found);
    }

    public function testAFinishedPathAcceptsNoFixedTextAndTheRestHasALimitPerKind(): void
    {
        $root = sys_get_temp_dir() . '/i18n_fixed_' . bin2hex(random_bytes(5));
        foreach (['', '/done', '/todo', '/tools'] as $folder) {
            mkdir($root . $folder);
        }
        $put = static fn (string $file, string $code): int|false => file_put_contents("{$root}/{$file}", $code);
        $check = static fn (): ProjectCheck => new ProjectCheck(ProjectConfig::read("{$root}/i18n.json"));
        try {
            $put('i18n.json', '{"code":["done","todo","tools"],"baseline":"base.json","fixed":{"closed":["done"],"ignore":["tools"],"allow":["Ceiba Core"]}}');
            $put('todo/a.php', "<?php return 'El pago';");
            $put('tools/a.php', "<?php return 'La consola';");
            $put('done/A.svelte', '<b>© Ceiba Core</b>');
            self::assertSame(1, $check()->write());
            self::assertSame([], $check()->run());
            $put('done/A.svelte', "<b>Ceiba Core</b>\n<i>Pagar</i>");
            $put('todo/a.php', "<?php return ['El pago', 'La nota'];");
            self::assertSame(['done/A.svelte:2 [svelte] Pagar: fixed text in a finished path',
                'Fixed texts (svelte) went up from 0 to 1: use a key instead', 'Fixed texts (php) went up from 1 to 2: use a key instead'], $check()->run());
            $check()->write();
            self::assertCount(3, $check()->run(), 'the limits never go up');
        } finally {
            array_map('unlink', [...(glob("{$root}/*/*") ?: []), ...array_filter(glob("{$root}/*") ?: [], 'is_file')]);
            array_map('rmdir', [...(glob("{$root}/*") ?: []), $root]);
        }
    }
}
