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

/** Deliverable files kept as numbered versions on the private disk. */
class SubmissionService
{
    public function upload(Project $project, Deliverable $deliverable, UploadedFile $file, User $actor, ?string $note = null): DocumentVersion
    {
        if (! $deliverable->isUpload()) {
            throw new RuleViolation($deliverable->value.' is not uploaded as a file.');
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

        try {
            return DB::transaction(function () use ($project, $deliverable, $file, $actor, $note, $sha256, $size, $path) {
                $document = Document::firstOrCreate(['project_id' => $project->id, 'deliverable' => $deliverable->value]);
                $document = Document::query()->lockForUpdate()->findOrFail($document->id);

                $version = DocumentVersion::create([
                    'document_id' => $document->id,
                    'number' => ((int) $document->versions()->max('number')) + 1,
                    'path' => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 240, ''),
                    'mime' => (string) $file->getMimeType(),
                    'size' => $size,
                    'sha256' => $sha256,
                    'uploaded_by' => $actor->id,
                    'note' => filled($note) ? trim($note) : null,
                ]);

                Event::record('document.uploaded', $document, $actor, null, [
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
