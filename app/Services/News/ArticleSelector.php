<?php

namespace App\Services\News;

use App\Models\NewsArticle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

class ArticleSelector
{
    /**
     * Pilih maksimal tiga artikel terbaik hari ini. Tidak memakai AiProvider.
     *
     * @return array{selected: Collection, needed: int, message: string}
     */
    public function select(bool $dryRun = false): array
    {
        $now = Date::now('Asia/Jakarta');
        $config = (array) config('news.selection', []);
        $limit = max(1, (int) ($config['limit'] ?? 3));
        $perSource = max(1, (int) ($config['per_source'] ?? 2));
        $days = max(1, (int) ($config['days'] ?? 3));
        $today = $now->toDateString();

        $already = NewsArticle::query()
            ->where('status', 'selected')
            ->whereDate('selected_date', $today)
            ->count();

        if ($already >= $limit) {
            return [
                'selected' => collect(),
                'needed' => 0,
                'message' => "Sudah ada {$already} artikel terpilih hari ini; tidak ada perubahan.",
            ];
        }

        $needed = $limit - $already;
        $cutoff = $now->copy()->subDays($days)->utc();

        $candidates = NewsArticle::query()
            ->with('newsSource:id,name')
            ->whereIn('status', ['new', 'summarized'])
            ->whereHas('newsSource', fn ($query) => $query->where('enabled', true))
            ->where(function ($query) use ($cutoff) {
                $query->where('published_at', '>=', $cutoff)
                    ->orWhere(function ($query) use ($cutoff) {
                        $query->whereNull('published_at')
                            ->where('created_at', '>=', $cutoff);
                    });
            })
            ->get();

        $ranked = $candidates
            ->map(fn (NewsArticle $article) => [
                'article' => $article,
                'score' => $this->score($article, $now, $config),
            ])
            ->sort(function (array $left, array $right): int {
                if ($left['score'] !== $right['score']) {
                    return $left['score'] > $right['score'] ? -1 : 1;
                }

                $leftDate = ($left['article']->published_at ?? $left['article']->created_at)?->timestamp ?? 0;
                $rightDate = ($right['article']->published_at ?? $right['article']->created_at)?->timestamp ?? 0;

                if ($leftDate !== $rightDate) {
                    return $leftDate > $rightDate ? -1 : 1;
                }

                return $left['article']->id <=> $right['article']->id;
            })
            ->values();

        $chosen = $this->pick($ranked, $needed, $perSource);

        if ($chosen->count() < $needed) {
            $chosen = $this->relax($ranked, $chosen, $needed);
        }

        if (! $dryRun && $chosen->isNotEmpty()) {
            NewsArticle::query()
                ->whereIn('id', $chosen->pluck('article.id')->all())
                ->update([
                    'status' => 'selected',
                    'selected_date' => $today,
                ]);
        }

        return [
            'selected' => $chosen,
            'needed' => $needed,
            'message' => $chosen->isEmpty()
                ? 'Tidak ada kandidat artikel yang memenuhi kriteria.'
                : "Dipilih {$chosen->count()} artikel untuk {$today}.",
        ];
    }

    /**
     * Skor = kebaruan dalam jendela + bobot kata kunci pada judul/excerpt.
     *
     * @param  array<string, mixed>  $config
     */
    public function score(NewsArticle $article, ?CarbonImmutable $now = null, ?array $config = null): float
    {
        $now ??= Date::now('Asia/Jakarta');
        $config ??= (array) config('news.selection', []);

        $days = max(1, (int) ($config['days'] ?? 3));
        $recencyPoints = (float) ($config['recency_points'] ?? 10);
        $keywordPoints = (float) ($config['keyword_points'] ?? 2);
        $moment = $article->published_at ?? $article->created_at;
        $hours = $moment === null
            ? $days * 24
            : max(0, ($now->getTimestamp() - $moment->getTimestamp()) / 3600);

        $recency = $recencyPoints * max(0, 1 - ($hours / ($days * 24)));
        $text = mb_strtolower(($article->title ?? '').' '.($article->excerpt ?? ''));
        $relevance = 0.0;

        foreach ((array) ($config['keywords'] ?? []) as $keyword => $weight) {
            if (str_contains($text, mb_strtolower((string) $keyword))) {
                $relevance += (float) $weight;
            }
        }

        return round($recency + $relevance * $keywordPoints, 2);
    }

    /**
     * @param  Collection<int, array{article: NewsArticle, score: float}>  $ranked
     * @return Collection<int, array{article: NewsArticle, score: float}>
     */
    private function pick($ranked, int $needed, int $perSource)
    {
        $chosen = collect();
        $counts = [];

        foreach ($ranked as $item) {
            $sourceId = $item['article']->news_source_id;

            if (($counts[$sourceId] ?? 0) >= $perSource) {
                continue;
            }

            $chosen->push($item);
            $counts[$sourceId] = ($counts[$sourceId] ?? 0) + 1;

            if ($chosen->count() >= $needed) {
                break;
            }
        }

        return $chosen;
    }

    /**
     * Bila sumber lain tidak cukup, longgarkan batas per sumber.
     *
     * @param  Collection<int, array{article: NewsArticle, score: float}>  $ranked
     * @param  Collection<int, array{article: NewsArticle, score: float}>  $chosen
     * @return Collection<int, array{article: NewsArticle, score: float}>
     */
    private function relax($ranked, $chosen, int $needed)
    {
        $used = $chosen->pluck('article.id')->all();

        foreach ($ranked as $item) {
            if (in_array($item['article']->id, $used, true)) {
                continue;
            }

            $chosen->push($item);

            if ($chosen->count() >= $needed) {
                break;
            }
        }

        return $chosen;
    }
}
