<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Markdown
{
    /** Rohes HTML wird maskiert, gefährliche Link-Schemata werden entfernt. */
    public static function render(?string $text): HtmlString
    {
        $html = Str::markdown((string) $text, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
        $html = str_replace('<a href=', '<a rel="nofollow noopener ugc" target="_blank" href=', $html);
        $html = preg_replace('/(?<=^|\s|>|\()@([a-zA-Z0-9]{2,40})\b/', '<span class="mention">@$1</span>', $html);

        return new HtmlString($html);
    }

    public static function excerpt(?string $text, int $length = 180): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) self::render($text)))), $length);
    }
}
