<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Textos del panel con énfasis: lo que va entre *asteriscos* sale en cursiva
 * (y en rojo en los titulares). El resto se escapa, así que nunca entra HTML.
 */
final class Texto
{
    public static function enfasis(?string $texto): HtmlString
    {
        return new HtmlString(preg_replace('/\*(.+?)\*/u', '<em>$1</em>', e((string) $texto)));
    }
}
