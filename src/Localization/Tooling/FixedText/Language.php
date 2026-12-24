<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling\FixedText;

/** Tells a text for people from a code, a class name or a route. Approximate on purpose; "i18n-ignore" is the way out. */
final class Language
{
    private const SPANISH = '/[áéíóúüñ¿¡]|\b(el|la|los|las|del?|una?|se|para|con|sin|por|que|tu|su|al|en|esta?|ya|ha|fue|hay|'
        . 'aceptar|acciones|activ[oa]s?|agregar|anterior|aprobad[oa]s?|aplicar|buscar|cancelad[oa]s?|cancelar|cargando|cerrar|completad[oa]s?|'
        . 'confirmar|continuar|correo|crear|curso|cursos|descargar|descargas?|editar|eliminar|enviad[oa]s?|enviando|enviar|errores|estado|'
        . 'fallid[oa]s?|fecha|gratis|guardad[oa]s?|guardando|guardar|inactiv[oa]s?|inicio|mes|nombre|nota|nuev[oa]s?|pagad[oa]s?|pago|pagos|'
        . 'pendientes?|producto|productos|rechazad[oa]s?|reembolsad[oa]s?|siguiente|suspendid[oa]s?|tod[oa]s|usuarios?|vencid[oa]s?|volver)\b/iu';
    private const CODE = '/^[\w\-.\/:#@\[\]{}$,|*%?=&+()"\\\\]+$/';

    /** For text between tags: any word counts. */
    public static function visible(string $text): bool
    {
        return preg_match('/\p{L}{2,}/u', $text) === 1;
    }

    /** For a string of the code, which may be anything: only what reads as Spanish. */
    public static function spanish(string $text): bool
    {
        if (preg_match(self::SPANISH, $text) !== 1) {
            return false;
        }
        // "pago" or "curso.estado" is a code; "Pago" is a label.
        return preg_match(self::CODE, $text) !== 1 || preg_match('/^\p{Lu}\p{Ll}+$/u', $text) === 1;
    }
}
