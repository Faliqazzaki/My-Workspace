<?php

namespace App\Services\News;

use App\Models\NewsArticle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Date;

class NewsHighlights
{
    /**
     * Berita untuk dashboard dengan urutan fallback:
     * today → latest_selected → recent → empty.
     *
     * @return array{mode: string, date: ?string, articles: array<int, array<string, mixed>>}
     */
    public function get(): array
    {
        $today = Date::now('Asia/Jakarta')->toDateString();

        $todayArticles = $this->query()
            ->where('status', 'selected')
            ->whereDate('selected_date', $today)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        if ($todayArticles->isNotEmpty()) {
            return $this->result('today', $today, $todayArticles);
        }

        $lastSelected = NewsArticle::query()
            ->where('status', 'selected')
            ->whereNotNull('selected_date')
            ->orderByDesc('selected_date')
            ->value('selected_date');

        if ($lastSelected !== null) {
            $lastDate = $lastSelected instanceof \DateTimeInterface
                ? $lastSelected->toDateString()
                : substr((string) $lastSelected, 0, 10);
            $latest = $this->query()
                ->where('status', 'selected')
                ->whereDate('selected_date', $lastDate)
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get();

            if ($latest->isNotEmpty()) {
                return $this->result('latest_selected', (string) $lastDate, $latest);
            }
        }

        $recent = $this->query()
            ->whereIn('status', ['new', 'summarized'])
            ->whereHas('newsSource', fn ($query) => $query->where('enabled', true))
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        if ($recent->isNotEmpty()) {
            return $this->result('recent', null, $recent);
        }

        return ['mode' => 'empty', 'date' => null, 'articles' => []];
    }

    private function query()
    {
        return NewsArticle::query()->with('newsSource:id,name');
    }

    /**
     * @param  Collection<int, NewsArticle>  $articles
     * @return array{mode: string, date: ?string, articles: array<int, array<string, mixed>>}
     */
    private function result(string $mode, ?string $date, $articles): array
    {
        return [
            'mode' => $mode,
            'date' => $date,
            'articles' => $articles->map(fn (NewsArticle $article) => [
                'id' => $article->id,
                'title' => $article->title,
                'url' => $article->url,
                'text' => $article->summary ?: ($article->excerpt ?: $article->title),
                'published_at' => $article->published_at?->toIso8601String(),
                'selected_date' => $article->selected_date?->toDateString(),
                'source' => $article->newsSource?->name ?? '-',
            ])->all(),
        ];
    }
}
