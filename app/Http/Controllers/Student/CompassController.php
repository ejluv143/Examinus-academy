<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CompassSavedPaper;
use App\Models\CompassSearch;
use App\Services\CompassService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use RuntimeException;

/** Research Compass: type a topic or a claim, see what has already been researched, and come back to it in "Your searches". */
class CompassController extends Controller
{
    public const TABS = ['summary' => 'Summary', 'papers' => 'Papers to read', 'topics' => 'Topics', 'future' => 'Future research', 'graph' => 'Who cites whom', 'authors' => 'Authors', 'years' => 'Papers per year', 'keywords' => 'Keywords'];

    public function __construct(private CompassService $compass) {}

    public function show(Request $request)
    {
        return view('student.compass', [
            'used' => collect(array_keys(CompassService::MODES))->mapWithKeys(fn ($m) => [$m => $this->compass->percentUsed($request->user(), $m)])->all(),
            'recent' => CompassSearch::query()->where('user_id', $request->user()->id)->whereNotNull('data')->latest('id')->limit(3)->get(['id', 'mode', 'query', 'created_at']),
        ]);
    }

    public function search(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:topic,claim'],
            'q' => ['required', 'string', 'min:5', 'max:300'],
        ]);
        $mode = $data['mode'];

        if ($this->compass->left($request->user(), $mode) < 1) {
            return back()->withInput()->withErrors(['q' => 'You have used all of today\'s free '.CompassService::MODES[$mode].'. They come back tomorrow.']);
        }

        try {
            $search = $this->compass->search($request->user(), $mode, trim($data['q']));
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['q' => $e->getMessage()]);
        }

        return redirect()->route('student.compass.searches.show', $search);
    }

    public function index(Request $request)
    {
        return view('student.compass-searches', [
            'searches' => CompassSearch::query()->where('user_id', $request->user()->id)->whereNotNull('data')->latest('id')->paginate(15, ['id', 'mode', 'query', 'total', 'created_at']),
        ]);
    }

    public function open(Request $request, CompassSearch $search)
    {
        abort_unless($search->user_id === $request->user()->id, 404);
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'summary';
        $data = $search->data ?? [];

        $papers = null;
        $saved = [];
        if ($tab === 'papers') {
            $sorts = ['cited' => 'Most cited', 'match' => 'Closest match', 'new' => 'Newest', 'others' => 'Cited by the others'];
            $sort = array_key_exists($request->query('sort'), $sorts) ? $request->query('sort') : 'cited';
            $topic = (string) $request->query('topic', '');
            $free = $request->boolean('free');
            $author = (string) $request->query('author', '');

            // Each paper keeps its place in the saved list, so a link can point at one (?open=) whatever the sort or filters.
            $everyone = collect($data['papers'] ?? [])->map(fn ($p, $i) => $p + ['_i' => $i]);
            $openIdx = $request->filled('open') && isset($everyone[(int) $request->query('open')]) ? (int) $request->query('open') : null;
            if ($openIdx !== null) {
                [$topic, $free, $author] = ['', false, ''];
            }

            $all = $everyone
                ->when($topic !== '', fn ($c) => $c->where('topic', $topic))
                ->when($free, fn ($c) => $c->where('oa', true))
                ->when($author !== '', fn ($c) => $c->filter(fn ($p) => in_array($author, $p['author_list'] ?? [], true)));
            $all = match ($sort) {
                'cited' => $all->sortByDesc('cited'),
                'new' => $all->sortByDesc('year'),
                'others' => $all->sortByDesc(fn ($p) => [$p['in_set'] ?? 0, $p['cited']]),
                default => $all,
            };
            $page = max(1, (int) $request->query('page', 1));
            if ($openIdx !== null) {
                $page = intdiv($all->values()->search(fn ($p) => $p['_i'] === $openIdx), 15) + 1;
            }
            $papers = new LengthAwarePaginator($all->values()->forPage($page, 15)->values(), $all->count(), 15, $page, ['path' => $request->url(), 'query' => array_filter(['tab' => 'papers', 'sort' => $sort === 'cited' ? null : $sort, 'topic' => $topic ?: null, 'free' => $free ? 1 : null, 'author' => $author ?: null])]);
            $filters = compact('sorts', 'sort', 'topic', 'free', 'author') + ['open' => $openIdx];
        }
        if (in_array($tab, ['papers', 'future'], true)) {
            $saved = CompassSavedPaper::query()->where('user_id', $request->user()->id)->pluck('id', 'openalex_id')->all();
        }

        return view('student.compass-show', ['search' => $search, 'data' => $data, 'tab' => $tab, 'tabs' => self::TABS, 'papers' => $papers, 'saved' => $saved, 'filters' => $filters ?? []]);
    }

    /** Save one paper of a search to the student's library (the snapshot is taken from the saved search, not from the request). */
    public function save(Request $request, CompassSearch $search)
    {
        abort_unless($search->user_id === $request->user()->id, 404);
        $id = $request->validate(['paper' => ['required', 'string', 'max:64']])['paper'];
        $paper = collect($search->data['papers'] ?? [])->firstWhere('id', $id);
        abort_unless($paper, 404);

        CompassSavedPaper::firstOrCreate(
            ['user_id' => $request->user()->id, 'openalex_id' => $id],
            ['title' => Str::limit($paper['title'], 500, ''), 'year' => $paper['year'], 'authors' => Str::limit((string) $paper['authors'], 300, ''), 'url' => $paper['url']],
        );

        return back()->with('status', 'Saved to your library.');
    }

    public function unsave(Request $request, CompassSavedPaper $saved)
    {
        abort_unless($saved->user_id === $request->user()->id, 404);
        $saved->delete();

        return back()->with('status', 'Removed from your library.');
    }

    public function destroy(Request $request, CompassSearch $search)
    {
        abort_unless($search->user_id === $request->user()->id, 404);
        // The row also counts toward today's limit, so deleting it must not hand searches back: blank the answer, keep the count.
        $search->isToday() ? $search->update(['data' => null, 'query' => '(removed)']) : $search->delete();

        return redirect()->route('student.compass.searches.index')->with('status', 'Search removed.');
    }
}
