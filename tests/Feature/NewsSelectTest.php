<?php

use App\Models\NewsArticle;
use App\Models\NewsSource;
use App\Services\Ai\AiProvider;
use App\Services\News\ArticleSelector;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Date;

function selectArticle(array $attributes = []): NewsArticle
{
    $sourceId = $attributes['news_source_id'] ?? null;

    if ($sourceId === null) {
        $sourceId = NewsSource::factory()->create()->id;
    }

    return NewsArticle::factory()->create(array_merge([
        'news_source_id' => $sourceId,
        'published_at' => now('Asia/Jakarta')->utc()->toDateTimeString(),
        'status' => 'new',
    ], $attributes));
}

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-02 12:00:00', 'Asia/Jakarta'));
});

afterEach(function () {
    Carbon::setTestNow();
});

it('menghitung skor deterministik dan mengurutkan berdasarkan skor lalu tanggal lalu id', function () {
    $selector = app(ArticleSelector::class);
    $now = Date::now('Asia/Jakarta');

    $plain = selectArticle([
        'title' => 'Catatan biasa',
        'excerpt' => 'Tidak ada topik khusus.',
        'published_at' => $now->copy()->subHour()->utc()->toDateTimeString(),
    ]);
    $ai = selectArticle([
        'title' => 'AI untuk semua',
        'excerpt' => 'Artifisial intelligence.',
        'published_at' => $now->copy()->subHours(2)->utc()->toDateTimeString(),
    ]);

    expect($selector->score($ai, $now))->toBeGreaterThan($selector->score($plain, $now))
        ->and($selector->score($ai, $now))->toBe($selector->score($ai, $now));

    $result = $selector->select(true);

    expect($result['selected']->pluck('article.id')->first())->toBe($ai->id)
        ->and($result['selected']->pluck('article.id')->last())->toBe($plain->id);
});

it('memakai kata kunci dan bobot dari config secara tidak peka huruf besar/kecil', function () {
    config()->set('news.selection.keywords', ['rantai' => 9]);

    $ai = selectArticle(['title' => 'AI terbaru']);
    $custom = selectArticle(['title' => 'RANTAI pasok terbuka']);

    $selector = app(ArticleSelector::class);

    expect($selector->score($custom))->toBeGreaterThan($selector->score($ai))
        ->and($selector->select(true)['selected']->first()['article']->id)->toBe($custom->id);
});

it('memilih maksimal tiga artikel', function () {
    $source = NewsSource::factory()->create();

    foreach (range(1, 5) as $i) {
        selectArticle([
            'news_source_id' => $source->id,
            'title' => "Artikel {$i}",
            'published_at' => now('Asia/Jakarta')->subMinutes($i * 10)->utc()->toDateTimeString(),
        ]);
    }

    $this->artisan('news:select')->assertSuccessful();

    expect(NewsArticle::where('status', 'selected')->count())->toBe(3)
        ->and(NewsArticle::where('status', 'new')->count())->toBe(2);
});

it('membatasi dua artikel per sumber dan melonggarkan bila sumber lain tidak cukup', function () {
    $sourceA = NewsSource::factory()->create(['name' => 'Sumber A']);
    $sourceB = NewsSource::factory()->create(['name' => 'Sumber B']);

    foreach (range(1, 3) as $i) {
        selectArticle([
            'news_source_id' => $sourceA->id,
            'title' => "AI sumber A {$i}",
            'published_at' => now('Asia/Jakarta')->subMinutes($i)->utc()->toDateTimeString(),
        ]);
    }

    selectArticle([
        'news_source_id' => $sourceB->id,
        'title' => 'Software sumber B',
        'published_at' => now('Asia/Jakarta')->subHours(2)->utc()->toDateTimeString(),
    ]);

    $result = app(ArticleSelector::class)->select();

    expect($result['selected'])->toHaveCount(3)
        ->and($result['selected']->where('article.news_source_id', $sourceA->id))->toHaveCount(2)
        ->and($result['selected']->where('article.news_source_id', $sourceB->id))->toHaveCount(1);

    NewsArticle::query()->update(['status' => 'new', 'selected_date' => null]);
    $sourceC = NewsSource::factory()->create();

    foreach (range(1, 3) as $i) {
        selectArticle([
            'news_source_id' => $sourceC->id,
            'title' => "Artikel tunggal {$i}",
            'published_at' => now('Asia/Jakarta')->subMinutes($i)->utc()->toDateTimeString(),
        ]);
    }

    expect(app(ArticleSelector::class)->select()['selected'])->toHaveCount(3);
});

it('idempoten bila dijalankan dua kali dan melengkapi dari satu menjadi tiga', function () {
    $source = NewsSource::factory()->create();

    foreach (range(1, 4) as $i) {
        selectArticle([
            'news_source_id' => $source->id,
            'title' => "Artikel {$i}",
            'published_at' => now('Asia/Jakarta')->subMinutes($i)->utc()->toDateTimeString(),
        ]);
    }

    $this->artisan('news:select')->assertSuccessful();
    $first = NewsArticle::where('status', 'selected')->pluck('id')->sort()->values()->all();

    $this->artisan('news:select')->assertSuccessful();
    $second = NewsArticle::where('status', 'selected')->pluck('id')->sort()->values()->all();

    expect($second)->toBe($first)->toHaveCount(3);

    NewsArticle::query()->update(['status' => 'new', 'selected_date' => null]);
    $preset = NewsArticle::first();
    $preset->update([
        'status' => 'selected',
        'selected_date' => now('Asia/Jakarta')->toDateString(),
    ]);

    $this->artisan('news:select')->assertSuccessful();

    expect(NewsArticle::where('status', 'selected')->count())->toBe(3)
        ->and(NewsArticle::where('status', 'selected')->pluck('id'))->toContain($preset->id);
});

it('menangani kandidat kurang dari tiga dan kandidat nol', function () {
    selectArticle(['title' => 'Satu']);
    selectArticle(['title' => 'Dua']);

    $this->artisan('news:select')
        ->expectsOutputToContain('Dipilih: 2')
        ->assertSuccessful();

    expect(NewsArticle::where('status', 'selected')->count())->toBe(2);

    NewsArticle::query()->update(['status' => 'new', 'selected_date' => null]);
    NewsArticle::query()->delete();

    $this->artisan('news:select')
        ->expectsOutputToContain('Tidak ada kandidat')
        ->assertSuccessful();

    expect(NewsArticle::count())->toBe(0);
});

it('mengecualikan artikel lama, arsip, sudah dipilih, dan sumber nonaktif', function () {
    $active = NewsSource::factory()->create();
    $disabled = NewsSource::factory()->disabled()->create();

    selectArticle([
        'news_source_id' => $active->id,
        'title' => 'Terlalu lama',
        'published_at' => now('Asia/Jakarta')->subDays(4)->utc()->toDateTimeString(),
    ]);
    selectArticle([
        'news_source_id' => $active->id,
        'title' => 'Diarsipkan',
        'status' => 'archived',
    ]);
    selectArticle([
        'news_source_id' => $active->id,
        'title' => 'Dipilih kemarin',
        'status' => 'selected',
        'selected_date' => now('Asia/Jakarta')->subDay()->toDateString(),
    ]);
    selectArticle([
        'news_source_id' => $disabled->id,
        'title' => 'Sumber nonaktif',
    ]);

    $this->artisan('news:select')
        ->expectsOutputToContain('Tidak ada kandidat')
        ->assertSuccessful();

    expect(NewsArticle::where('status', 'selected')
        ->whereDate('selected_date', now('Asia/Jakarta')->toDateString())
        ->count())->toBe(0);
});

it('memakai batas tiga hari dalam zona Asia/Jakarta', function () {
    $source = NewsSource::factory()->create();

    // 00:15 WIB, 29 Nov 2026.
    $article = selectArticle([
        'news_source_id' => $source->id,
        'title' => 'Tepat di batas',
        'published_at' => Carbon::parse('2026-11-29 00:15:00', 'Asia/Jakarta')->utc()->toDateTimeString(),
    ]);

    Carbon::setTestNow(Carbon::parse('2026-12-01 23:30:00', 'Asia/Jakarta'));
    expect(app(ArticleSelector::class)->select(true)['selected']->pluck('article.id'))->toContain($article->id);

    Carbon::setTestNow(Carbon::parse('2026-12-02 00:30:00', 'Asia/Jakarta'));
    expect(app(ArticleSelector::class)->select(true)['selected'])->toBeEmpty();
});

it('dry-run tidak menulis apa pun dan tidak memanggil AiProvider', function () {
    $ai = Mockery::mock(AiProvider::class);
    $ai->shouldNotReceive('chat');
    $ai->shouldNotReceive('summarize');
    app()->instance(AiProvider::class, $ai);

    selectArticle(['title' => 'AI untuk dicoba']);

    $this->artisan('news:select', ['--dry-run' => true])
        ->expectsOutputToContain('Mode dry-run')
        ->expectsOutputToContain('AI untuk dicoba')
        ->assertSuccessful();

    expect(NewsArticle::where('status', 'selected')->count())->toBe(0)
        ->and(NewsArticle::whereNotNull('selected_date')->count())->toBe(0);
});

it('mendaftarkan news:select harian setelah news:fetch', function () {
    $commands = collect(app(Schedule::class)->events())
        ->pluck('command')
        ->map(fn ($command) => (string) $command);

    $fetch = $commands->search(fn ($command) => str_contains($command, 'news:fetch'));
    $select = $commands->search(fn ($command) => str_contains($command, 'news:select'));

    expect($fetch)->not->toBeFalse()
        ->and($select)->not->toBeFalse()
        ->and($select)->toBeGreaterThan($fetch);

    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'news:select'));

    expect($event->expression)->toBe('30 0 * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
