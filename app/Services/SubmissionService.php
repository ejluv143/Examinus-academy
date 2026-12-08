<?php

namespace App\Services;

use App\Enums\Deliverable;
use App\Exceptions\RuleViolation;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Deliverable files kept as numbered versions on the private disk. A team can also write a deliverable in the app; it is saved as a PDF. */
class SubmissionService
{
    public function __construct(private readonly DocumentRenderer $renderer) {}

    /** Why this deliverable is still closed to the team, or null when it is open. */
    public function lockedReason(Project $project, Deliverable $deliverable): ?string
    {
        if (! config('academy.require_prerequisites')) {
            return null;
        }

        $notUploaded = [];
        $notApproved = [];
        foreach ($deliverable->prerequisites() as $required) {
            $document = $project->documents()->where('deliverable', $required->value)->first();
            if (! $document || ! $document->versions()->exists()) {
                $notUploaded[] = 'the '.strtolower($required->title()).'';
            } elseif ($document->status !== Document::APPROVED) {
                $notApproved[] = 'the '.strtolower($required->title()).'';
            }
        }

        $reasons = [];
        if ($notUploaded) {
            $reasons[] = 'Upload '.implode(' and ', $notUploaded).'.';
        }
        if ($notApproved) {
            $reasons[] = 'Your adviser still has to approve '.implode(' and ', $notApproved).'.';
        }

        return $reasons ? implode(' ', $reasons).' '.($deliverable === Deliverable::D22 ? 'Chapter 4' : 'Chapters 1 to 3').' open'.($deliverable === Deliverable::D22 ? 's' : '').' after that.' : null;
    }

    public function upload(Project $project, Deliverable $deliverable, UploadedFile $file, User $actor, ?string $note = null): DocumentVersion
    {
        if (! $deliverable->isUpload()) {
            throw new RuleViolation($deliverable->value.' is not uploaded as a file.');
        }

        if ($reason = $this->lockedReason($project, $deliverable)) {
            throw new RuleViolation($reason);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $deliverable->extensions(), true)) {
            throw new RuleViolation($deliverable->value.' accepts '.strtoupper(implode(' or ', $deliverable->extensions())).' files only.');
        }

        $sha256 = hash_file('sha256', $file->getRealPath());
        $size = filesize($file->getRealPath());
        $path = 'submissions/'.$project->id.'/'.$deliverable->value.'/'.Str::uuid().'.'.$extension;

        $stored = Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));
        if ($stored === false || Storage::disk('local')->size($path) !== $size) {
            Storage::disk('local')->delete($path);
            throw new RuleViolation('The file did not save completely. Try uploading it again.');
        }

        return $this->record($project, $deliverable, $actor, $path, Str::limit($file->getClientOriginalName(), 240, ''), (string) $file->getMimeType(), $size, $sha256, $note);
    }

    /** Longest text a team can write in the app for one deliverable. */
    public const MAX_WRITTEN_CHARS = 400_000;

    /**
     * Write a deliverable in the app. The Markdown is kept as the version's source and turned into a PDF, so a written
     * version is reviewed, commented on and downloaded like an uploaded one.
     */
    public function write(Project $project, Deliverable $deliverable, string $markdown, User $actor, ?string $note = null): DocumentVersion
    {
        if ($reason = $this->lockedReason($project, $deliverable)) {
            throw new RuleViolation($reason);
        }

        if (! $deliverable->canWrite()) {
            throw new RuleViolation($deliverable->value.' cannot be written in the app. Upload the file instead.');
        }

        $markdown = trim(str_replace(["\r\n", "\r"], "\n", $markdown));
        if ($markdown === '') {
            throw new RuleViolation('Write something first: the document is empty.');
        }
        if (mb_strlen($markdown) > self::MAX_WRITTEN_CHARS) {
            throw new RuleViolation('The document is too long to save here. Upload it as a PDF instead.');
        }

        $latest = Document::query()->where(['project_id' => $project->id, 'deliverable' => $deliverable->value])->first()
            ?->versions()->whereNotNull('source')->orderByDesc('number')->first();
        if ($latest && trim($latest->source) === $markdown) {
            throw new RuleViolation('Nothing changed since version '.$latest->number.'.');
        }

        $pdf = $this->renderPdf($project, $deliverable, $markdown);
        $path = 'submissions/'.$project->id.'/'.$deliverable->value.'/'.Str::uuid().'.pdf';
        if (! Storage::disk('local')->put($path, $pdf) || Storage::disk('local')->size($path) !== strlen($pdf)) {
            Storage::disk('local')->delete($path);
            throw new RuleViolation('The document did not save completely. Try saving it again.');
        }

        return $this->record($project, $deliverable, $actor, $path, Str::slug($deliverable->value.' '.$deliverable->title()).'.pdf', 'application/pdf', strlen($pdf), hash('sha256', $pdf), $note, $markdown);
    }

    /** Delete one version (its file and comments). The document goes when its last version does; otherwise it waits for the adviser again. */
    public function deleteVersion(DocumentVersion $version, User $actor): void
    {
        DB::transaction(function () use ($version, $actor) {
            $document = Document::query()->lockForUpdate()->findOrFail($version->document_id);

            if ($document->status === Document::APPROVED) {
                throw new RuleViolation($document->deliverable->value.' was approved by your adviser. Ask your adviser to return it first.');
            }

            Event::record('document.version_deleted', $document, $actor, null, [
                'deliverable' => $document->deliverable->value, 'version' => $version->number, 'sha256' => $version->sha256,
            ]);

            $path = $version->path;
            $version->delete();

            if ($document->versions()->doesntExist()) {
                $document->delete();
            } else {
                $document->update(['status' => Document::SUBMITTED, 'review_note' => null, 'reviewed_by' => null, 'reviewed_at' => null]);
            }

            DB::afterCommit(fn () => Storage::disk('local')->delete($path));
        });
    }

    /** The latest written text of a deliverable, to start editing from. */
    public function writtenSource(Project $project, Deliverable $deliverable): ?string
    {
        return Document::query()->where(['project_id' => $project->id, 'deliverable' => $deliverable->value])->first()
            ?->versions()->whereNotNull('source')->orderByDesc('number')->value('source');
    }

    private function renderPdf(Project $project, Deliverable $deliverable, string $markdown): string
    {
        $label = $deliverable->value.' · '.$deliverable->title().($project->team?->alias ? ' · Team '.$project->team->alias : '').($project->title ? ' · '.$project->title : '');

        return $this->renderer->pdf($deliverable->title(), $markdown, ['label' => $label]);
    }

    private function record(Project $project, Deliverable $deliverable, User $actor, string $path, string $originalName, string $mime, int $size, string $sha256, ?string $note, ?string $source = null): DocumentVersion
    {
        try {
            return DB::transaction(function () use ($project, $deliverable, $actor, $path, $originalName, $mime, $size, $sha256, $note, $source) {
                $document = Document::firstOrCreate(['project_id' => $project->id, 'deliverable' => $deliverable->value]);
                $document = Document::query()->lockForUpdate()->findOrFail($document->id);

                if ($document->status === Document::APPROVED) {
                    throw new RuleViolation($deliverable->value.' was approved by your adviser. Ask your adviser to return it if it needs a change.');
                }

                $version = DocumentVersion::create([
                    'document_id' => $document->id,
                    'number' => ((int) $document->versions()->max('number')) + 1,
                    'path' => $path,
                    'original_name' => $originalName,
                    'mime' => $mime,
                    'size' => $size,
                    'sha256' => $sha256,
                    'uploaded_by' => $actor->id,
                    'note' => filled($note) ? trim($note) : null,
                    'source' => $source,
                ]);

                // A new version goes back to waiting for the adviser.
                $document->update(['status' => Document::SUBMITTED, 'review_note' => null, 'reviewed_by' => null, 'reviewed_at' => null]);

                Event::record($source === null ? 'document.uploaded' : 'document.written', $document, $actor, null, [
                    'deliverable' => $deliverable->value, 'version' => $version->number, 'sha256' => $sha256,
                ]);

                return $version;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }
}
