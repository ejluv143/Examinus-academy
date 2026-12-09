<?php

namespace App\Http\Controllers\Student;

use App\Enums\Deliverable;
use App\Http\Controllers\Controller;
use App\Models\StudentDocument;
use App\Models\Term;
use App\Services\DocumentRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

/**
 * The student's own writing space. The list, the text and saving go through the GraphQL API (see graphql/schema.graphql);
 * a download is a plain GET because it returns a file. A document is private to its owner.
 */
class DocumentController extends Controller
{
    public function index()
    {
        return view('student.documents.index');
    }

    public function show(Request $request, StudentDocument $document)
    {
        abort_unless($document->user_id === $request->user()->id, 404);

        $term = Term::viewing();
        $team = $term ? $request->user()->currentTeam($term) : null;

        if ($document->isWord()) {
            return view('student.documents.word', [
                'document' => $document,
                'hasTeam' => (bool) $team,
                'uploads' => collect(Deliverable::uploads())->filter(fn (Deliverable $d) => in_array('pdf', $d->extensions(), true))->map(fn (Deliverable $d) => ['code' => $d->value, 'title' => $d->title()])->values(),
            ]);
        }

        return view('student.documents.show', [
            'document' => $document,
            'hasTeam' => (bool) $team,
            'writable' => collect(Deliverable::cases())->filter(fn (Deliverable $d) => $d->canWrite())->map(fn (Deliverable $d) => ['code' => $d->value, 'title' => $d->title()])->values(),
        ]);
    }

    public function download(Request $request, StudentDocument $document, string $format, DocumentRenderer $renderer): Response
    {
        abort_unless($document->user_id === $request->user()->id, 404);

        $name = Str::slug($document->title) ?: 'document';

        if ($format === 'pdf' && $document->isWord()) {
            abort(404, 'Export the PDF from the editor.');
        }

        return $format === 'pdf'
            ? response($renderer->pdf($document->title, $document->content), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$name.'.pdf"'])
            : response($this->docx($document, $renderer), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'Content-Disposition' => 'attachment; filename="'.$name.'.docx"']);
    }

    /** The .docx WordCraft opens: what the student saved there, or the text of a new document made into a Word file. */
    public function file(Request $request, StudentDocument $document, DocumentRenderer $renderer): Response
    {
        abort_unless($document->user_id === $request->user()->id, 404);

        return response($this->docx($document, $renderer), 200, [
            'Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** WordCraft hands over the .docx when the student saves. It is checked to be a Word file before it is kept. */
    public function store(Request $request, StudentDocument $document): JsonResponse
    {
        abort_unless($document->user_id === $request->user()->id && $document->isWord(), 404);

        if ($document->isLocked()) {
            return response()->json(['message' => 'This document was sent in and is locked. Make a copy to revise it.'], 423);
        }

        $bytes = $request->getContent();
        if ($bytes === '' || strlen($bytes) > config('academy.upload_max_kb') * 1024) {
            return response()->json(['message' => 'The file is empty or larger than '.round(config('academy.upload_max_kb') / 1024).' MB.'], 422);
        }
        if (! $this->isDocx($bytes)) {
            return response()->json(['message' => 'That is not a Word (.docx) file.'], 422);
        }

        $path = $document->docx_path ?: 'documents/'.$document->user_id.'/'.Str::uuid().'.docx';
        Storage::disk('local')->put($path, $bytes);
        $document->update(['docx_path' => $path]);

        return response()->json(['saved' => true, 'size' => strlen($bytes), 'updatedAt' => $document->fresh()->updated_at->toIso8601String()]);
    }

    private function docx(StudentDocument $document, DocumentRenderer $renderer): string
    {
        if ($document->docx_path && Storage::disk('local')->exists($document->docx_path)) {
            return Storage::disk('local')->get($document->docx_path);
        }

        return $renderer->docx($document->title, $document->content);
    }

    private function isDocx(string $bytes): bool
    {
        if (! str_starts_with($bytes, "PK\x03\x04")) {
            return false;
        }
        $file = tempnam(sys_get_temp_dir(), 'dx');
        try {
            file_put_contents($file, $bytes);
            $zip = new ZipArchive;

            if ($zip->open($file) !== true) {
                return false;
            }
            $found = $zip->locateName('word/document.xml') !== false;
            $zip->close();

            return $found;
        } finally {
            @unlink($file);
        }
    }
}
