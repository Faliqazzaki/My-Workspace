<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Models\NewsSource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = $request->string('tab')->toString();
        $tab = in_array($tab, ['selected', 'all'], true) ? $tab : 'selected';
        $sourceId = (int) $request->input('source', 0);

        $query = NewsArticle::query()
            ->with('newsSource:id,name')
            ->when($sourceId > 0, fn ($query) => $query->where('news_source_id', $sourceId));

        $query->when(
            $tab === 'selected',
            fn ($query) => $query->where('status', 'selected')
                ->orderByDesc('selected_date')
                ->orderByDesc('published_at')
                ->orderByDesc('id'),
            fn ($query) => $query->where('status', '!=', 'archived')
                ->orderByDesc('published_at')
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
        );

        return Inertia::render('admin/news/index', [
            'articles' => $query->paginate(12)->withQueryString(),
            'tab' => $tab,
            'source' => $sourceId,
            'sources' => NewsSource::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }
}
