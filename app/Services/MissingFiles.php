<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\Term;
use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Throwable;

/**
 * Uploaded deliverables whose file is gone from storage. The upload disk is listed once and compared with the paths
 * in the database, rather than asked about each file: a few hundred requests to a bucket would time out on a small host.
 *
 * There are three outcomes and they must not be mixed up: the file is there, the file is missing, or storage could not
 * be reached (then nothing is reported as missing, because nothing is known).
 */
class MissingFiles
{
    /** @param Closure(): Filesystem|null $disk builds the disk to read; the upload disk set to throw when null */
    public function __construct(private ?Closure $disk = null) {}

    /**
     * @return array{reachable: bool, error: ?string, checked: int, rows: list<array<string, mixed>>, empty_storage: bool}
     */
    public function scan(?Term $term): array
    {
        $versions = DocumentVersion::query()
            ->with(['document.project.team', 'uploader:id,name'])
            ->when($term, fn ($q) => $q->whereHas('document.project.team', fn ($t) => $t->where('term_id', $term->id)))
            ->orderBy('document_id')->orderByDesc('number')->get();

        try {
            $disk = $this->disk ? ($this->disk)() : UploadDisk::throwing();
            $present = array_flip($disk->allFiles('submissions'));
        } catch (Throwable $e) {
            return ['reachable' => false, 'error' => $this->reason($e), 'checked' => $versions->count(), 'rows' => [], 'empty_storage' => false];
        }

        $latest = $versions->groupBy('document_id')->map(fn ($g) => $g->max('number'));
        $notified = Event::query()->where('type', 'document.file_missing')->where('subject_type', (new Document)->getMorphClass())
            ->selectRaw('subject_id, max(created_at) as at')->groupBy('subject_id')->pluck('at', 'subject_id');

        $rows = $versions->reject(fn (DocumentVersion $v) => isset($present[$v->path]))->map(fn (DocumentVersion $v) => [
            'version' => $v,
            'document' => $v->document,
            'team' => $v->document->project?->team,
            'latest' => $v->number === $latest[$v->document_id],
            'notified_at' => $notified[$v->document_id] ?? null,
        ])->values()->all();

        return [
            'reachable' => true, 'error' => null, 'checked' => $versions->count(), 'rows' => $rows,
            // A reachable but completely empty storage is more likely a wrong bucket than a total loss: say so.
            'empty_storage' => $present === [] && $versions->isNotEmpty(),
        ];
    }

    /** Is this one file really gone? Asked again right before a team is told, with storage set to throw. */
    public function isMissing(DocumentVersion $version): bool
    {
        $disk = $this->disk ? ($this->disk)() : UploadDisk::throwing();

        return ! $disk->exists($version->path);
    }

    private function reason(Throwable $e): string
    {
        return Str::limit(preg_replace('/\s+/', ' ', ($e->getPrevious() ?? $e)->getMessage()), 400);
    }
}
