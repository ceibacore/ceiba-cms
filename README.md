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

`CeibaCms\Support\Translation\TranslationServiceProvider` resuelve el repositorio de traducciones en cada carga: usa
el binding `'ceiba-cms'` del host si existe (el contenedor que el host construye por aplicación o por request) y, si
no, `CeibaCms::container()`. Los hosts que ya registran `'ceiba-cms'` no necesitan sobrescribir el provider.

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
