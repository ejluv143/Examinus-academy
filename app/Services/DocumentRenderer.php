<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Html;

/** Turns text a student wrote (Markdown) into a PDF or a Word file. */
class DocumentRenderer
{
    /** Raw HTML in the text is dropped and links must be safe: the file is made from what a student typed. */
    public function html(string $markdown): string
    {
        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** @param  array{label?: string}  $meta  A short line shown above the text, such as "D4 · Title · Team Alpha". */
    public function pdf(string $title, string $markdown, array $meta = []): string
    {
        $html = view('pdf.written-deliverable', [
            'code' => $meta['label'] ?? null,
            'title' => $title,
            'team' => null,
            'project' => null,
            'body' => $this->html($markdown),
        ])->render();

        $pdf = Pdf::setOption(['enable_remote' => false, 'enable_php' => false, 'enable_font_subsetting' => true, 'default_font' => 'DejaVu Sans'])
            ->loadHTML($html)
            ->setPaper('a4');
        $pdf->output();   // lays the pages out, so the page count is known for the footer

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() / 2 - 20, $canvas->get_height() - 30, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 8, [0.45, 0.45, 0.45]);

        return $pdf->output();
    }

    public function docx(string $title, string $markdown): string
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Calibri');
        $word->setDefaultFontSize(11);
        $word->getDocInfo()->setTitle($title);

        $section = $word->addSection();
        // PHPWord reads XHTML: the Markdown renderer's HTML is well formed, but its void tags need closing.
        Html::addHtml($section, $this->xhtml($this->html($markdown)), false, false);

        $file = tempnam(sys_get_temp_dir(), 'doc');
        try {
            IOFactory::createWriter($word, 'Word2007')->save($file);

            return (string) file_get_contents($file);
        } finally {
            @unlink($file);
        }
    }

    private function xhtml(string $html): string
    {
        $html = preg_replace('#<(br|hr|img)([^>]*?)\s*/?>#i', '<$1$2/>', $html) ?? $html;

        return str_replace('&nbsp;', '&#160;', $html);
    }
}
