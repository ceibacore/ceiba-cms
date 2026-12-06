<?php
declare(strict_types=1);

namespace CeibaCms\Page\Application\Starter;

/** Starter copy of the academy home (es/en). The owner rewrites it in the editor; nothing here is a placeholder. */
final class AcademyHomeCopy
{
    private const COPY = [
        'es' => [
            'tagline' => 'Aprende a tu ritmo con cursos en línea y acompañamiento de nuestro equipo.',
            'courses' => 'Explorar cursos',
            'login' => 'Acceder',
            'benefits' => '¿Por qué aprender con nosotros?',
            'b1' => ['Aprende a tu ritmo', 'Accede a las lecciones cuando quieras, desde cualquier dispositivo.'],
            'b2' => ['Acompañamiento real', 'Docentes que resuelven tus dudas y revisan tu progreso.'],
            'b3' => ['Certifica lo que sabes', 'Completa tus cursos y obtén tu certificado.'],
            'cta' => '¿Listo para empezar?',
            'cta_text' => 'Crea tu cuenta y empieza tu primer curso hoy.',
        ],
        'en' => [
            'tagline' => 'Learn at your own pace with online courses and support from our team.',
            'courses' => 'Browse courses',
            'login' => 'Log in',
            'benefits' => 'Why learn with us?',
            'b1' => ['Learn at your pace', 'Open the lessons whenever you want, on any device.'],
            'b2' => ['Real support', 'Teachers who answer your questions and follow your progress.'],
            'b3' => ['Certify what you know', 'Finish your courses and get your certificate.'],
            'cta' => 'Ready to start?',
            'cta_text' => 'Create your account and start your first course today.',
        ],
    ];

    /** @return array<string, mixed> */
    public static function for(string $locale): array
    {
        return self::COPY[strtolower(substr($locale, 0, 2))] ?? self::COPY['es'];
    }
}
