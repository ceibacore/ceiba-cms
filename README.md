# Ceiba CMS

Ceiba CMS es un motor de gestión de contenidos (CMS) headless y desacoplado, diseñado bajo los principios de **Clean Architecture** y **Hexagonal Architecture**. Es compatible con cualquier aplicación host (como Laravel) y está estructurado en módulos para la gestión de páginas, menús de navegación, elementos multimedia, autenticación y SEO.

---

## Características Principales

- **Arquitectura Limpia e Independiente**: Capa de dominio protegida de librerías externas o detalles de infraestructura de bases de datos.
- **Virtual DOM Semántico**: Estructura de componentes y páginas almacenada en DB como VDOM agnóstico del framework de diseño.
- **Motor de Importación de HTML Inteligente**: Conversión en tiempo real de cadenas HTML/PHP a nodos VDOM con caché inteligente y soporte contextual.
- **Generación de Módulos Dinámicos**: Creación de tablas de base de datos físicas y endpoints CRUD sobre la marcha en tiempo de ejecución.
- **Renderizado SSR y compilación en disco**: Compilación y caché asíncrona de páginas y loops a plantillas PHP y Blade optimizadas.

---

## Documentación

La guía de integración y la documentación técnica del módulo son internas del equipo de Ceiba y no se publican en
este repositorio. Si integras el módulo en un sistema propio, solicítala al equipo de Ceiba.

## Contenedor y varias instancias en un proceso

`CeibaCms::container()` construye el contenedor (con su conexión CeibaDB) una vez y lo guarda para todo el proceso.
Si el host arranca varias instancias de su aplicación en el mismo proceso (PHPUnit con `RefreshDatabase`, Octane,
workers de cola), debe soltarlo al terminar cada instancia:

```php
\CeibaCms\CeibaCms::reset();   // el siguiente container() se construye de nuevo
```

`CeibaCms::boot($config)` también lo suelta cuando algún valor de la configuración cambia.

## Traducciones

Los textos viven en `lang/{idioma}/{módulo}.php`; `common` reúne los compartidos. La clave es `módulo.ruta`
(`common.actions.save`, `cms/media.library.title`) y vale igual en PHP, en Svelte y en `/api/i18n`. La tabla
`translations` solo guarda los textos cambiados desde un panel. Orden: academia, plataforma, archivos del host, archivos
del CMS; si falta en un idioma, se usa su idioma base y después el predeterminado.

El host implementa `Localization\Domain\LocalizationHost`, registra un `Localization` por request
(`Localization::forContainer($host, $container)`) y pone `Support\Translation\TranslationServiceProvider` entre sus
providers. Los módulos que un visitante puede leer se declaran en `publicModules()`; los demás exigen sesión. Una academia puede
cambiar esos mismos módulos, salvo los que el host proteja con `Localization\Domain\ProtectsModules` (pago, consentimiento…).

```bash
php vendor/ceibacore/ceiba-cms/bin/i18n check   # claves, parámetros e idiomas del proyecto (i18n.json)
```

`bin/i18n types` escribe los tipos de las claves y baja el límite de textos fijos; nunca lo sube.
`bin/i18n list <ruta>` dice en qué archivo y línea queda cada texto fijo.

Con `fixed` en `i18n.json` se cuentan también los textos de scripts, Blade y PHP, no solo los de las plantillas Svelte:

- `closed`: rutas terminadas; un solo texto fijo hace fallar el control.
- `ignore`: rutas sin textos para personas, como los comandos de consola.
- `allow`: textos iguales en todos los idiomas (marcas y siglas).

Un caso suelto se marca con un comentario `i18n-ignore: motivo` en su línea o en la anterior.
Si `i18n.json` tiene `pages`, escribe también qué módulos necesita cada página siguiendo sus imports, para no enviar los demás.

## Publicación de registros de módulos dinámicos

Un módulo dinámico es una fuente de datos `module:<slug>`: sin más, todo registro no borrado es público (listados,
página del registro, búsqueda y sitemap). Para tener borradores o publicaciones programadas, marca un campo de tipo
`boolean`, `date` o `datetime` con `isPublication: true` (como máximo uno por módulo):

```php
['name' => 'published_at', 'type' => 'datetime', 'label' => 'Publicado el', 'isPublication' => true]
```

Un registro sale en el sitio solo si el booleano es verdadero, o si la fecha está puesta y no es futura.

## Ejecución de Pruebas

Para asegurar la estabilidad del sistema tras cualquier cambio en la infraestructura, ejecuta la suite de pruebas unitarias y de integración de PHPUnit:

```bash
php vendor/bin/phpunit
```
