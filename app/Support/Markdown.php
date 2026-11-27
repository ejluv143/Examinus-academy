<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** Text written in the rich editor is stored as Markdown and shown as safe HTML. */
class Markdown
{
    /** Raw HTML in the text is dropped and unsafe links (javascript:) are refused. Single line breaks stay as breaks. */
    public static function html(?string $text): HtmlString
    {
        return new HtmlString(Str::markdown((string) $text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]));
    }
}
