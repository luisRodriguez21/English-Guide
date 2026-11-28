<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Marcado ligero que usa el contenido (JSON) para dar formato dentro de una frase.
 * Es independiente de HTML para que el contenido se pueda importar en otra app (p. ej. Study Wiki).
 *
 *   **negrita**   *cursiva*   ==resaltado==   ~~tachado~~   [[S:texto]] función gramatical (S, DO, IO, OP, PN)
 *
 * Primero se escapa todo el texto; luego se convierten los marcadores. Así nunca entra HTML del contenido.
 */
final class Inline
{
    public const FUNCTIONS = [
        'S' => 'Sujeto',
        'DO' => 'Objeto directo',
        'IO' => 'Objeto indirecto',
        'OP' => 'Objeto de preposición',
        'PN' => 'Predicate nominative',
    ];

    public static function html(?string $text): HtmlString
    {
        return new HtmlString(self::toHtml($text));
    }

    public static function toHtml(?string $text): string
    {
        $s = e($text ?? '', false);

        $s = preg_replace_callback(
            '/\[\[(S|DO|IO|OP|PN):(.+?)\]\]/u',
            fn ($m) => '<span class="fn" style="--c:var(--f-'.$m[1].')">'.$m[2].'</span>',
            $s
        );
        $s = preg_replace('/==(.+?)==/u', '<mark>$1</mark>', $s);
        $s = preg_replace('/~~(.+?)~~/u', '<s>$1</s>', $s);
        $s = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', $s);
        $s = preg_replace('/(?<![\w*])\*(?=\S)(.+?)(?<=\S)\*(?![\w*])/u', '<i>$1</i>', $s);

        return $s;
    }

    /** Texto sin marcadores (para buscar, títulos y atributos). */
    public static function plain(?string $text): string
    {
        $s = preg_replace('/\[\[(?:S|DO|IO|OP|PN):(.+?)\]\]/u', '$1', $text ?? '');

        return str_replace(['==', '~~', '**', '*'], '', $s);
    }
}
