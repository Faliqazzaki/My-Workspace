<?php

use App\Models\NewsArticle;
use App\Models\NewsSource;
use App\Services\Ai\AiProvider;
use Carbon\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

function newsArchiveArticle(array $attributes = []): NewsArticle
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

it('mengalihkan tamu dari halaman arsip berita', function () {
    $this->get('/admin/news')->assertRedirect(route('home'));
});

it('dashboard memuat mode today bila ada pilihan hari ini', function () {
    $source = NewsSource::factory()->create(['name' => 'Sumber Satu']);

    foreach (range(1, 4) as $i) {
        newsArchiveArticle([
            'news_source_id' => $source->id,
            'title' => "Pilihan {$i}",
            'status' => 'selected',
            'selected_date' => now('Asia/Jakarta')->toDateString(),
            'published_at' => now('Asia/Jakarta')->subMinutes($i * 5)->utc()->toDateTimeString(),
        ]);
    }

    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.mode', 'today')
            ->where('newsHighlights.date', '2026-12-02')
            ->has('newsHighlights.articles', 3)
            ->where('newsHighlights.articles.0.title', 'Pilihan 1')
            ->where('newsHighlights.articles.0.source', 'Sumber Satu')
        );
});

it('dashboard memakai mode latest_selected bila hanya ada pilihan lama', function () {
    newsArchiveArticle([
        'title' => 'Kemarin',
        'status' => 'selected',
        'selected_date' => '2026-12-01',
    ]);
    newsArchiveArticle([
        'title' => 'Dua hari lalu',
        'status' => 'selected',
        'selected_date' => '2026-11-30',
    ]);
    newsArchiveArticle(['title' => 'Artikel baru']);

    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.mode', 'latest_selected')
            ->where('newsHighlights.date', '2026-12-01')
            ->has('newsHighlights.articles', 1)
            ->where('newsHighlights.articles.0.title', 'Kemarin')
        );
});

it('dashboard memakai mode recent bila belum pernah ada pilihan', function () {
    $active = NewsSource::factory()->create();
    $disabled = NewsSource::factory()->disabled()->create();

    foreach (range(1, 4) as $i) {
        newsArchiveArticle([
            'news_source_id' => $active->id,
            'title' => "Terbaru {$i}",
            'published_at' => now('Asia/Jakarta')->subMinutes($i)->utc()->toDateTimeString(),
        ]);
    }

    newsArchiveArticle([
        'news_source_id' => $disabled->id,
        'title' => 'Sumber nonaktif',
    ]);
    newsArchiveArticle(['title' => 'Diarsipkan', 'status' => 'archived']);

    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.mode', 'recent')
            ->has('newsHighlights.articles', 3)
            ->where('newsHighlights.articles.0.title', 'Terbaru 1')
            ->where('newsHighlights.articles.2.title', 'Terbaru 3')
        );
});

it('dashboard memakai mode empty dan tetap 200 tanpa artikel', function () {
    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.mode', 'empty')
            ->has('newsHighlights.articles', 0)
        );
});

it('memakai summary lalu excerpt sebagai teks tampil', function () {
    newsArchiveArticle([
        'title' => 'Judul',
        'excerpt' => 'Ringkasan singkat.',
        'summary' => 'Ringkasan AI.',
        'status' => 'selected',
        'selected_date' => now('Asia/Jakarta')->toDateString(),
    ]);

    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.articles.0.text', 'Ringkasan AI.')
        );

    NewsArticle::query()->update(['summary' => null]);

    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.articles.0.text', 'Ringkasan singkat.')
        );
});

it('batas hari mengikuti Asia/Jakarta', function () {
    newsArchiveArticle([
        'title' => 'Pilihan kantor',
        'status' => 'selected',
        'selected_date' => '2026-12-02',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-12-02 00:30:00', 'Asia/Jakarta'));
    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.mode', 'today')
        );

    Carbon::setTestNow(Carbon::parse('2026-12-02 23:30:00', 'Asia/Jakarta'));
    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.mode', 'today')
        );

    Carbon::setTestNow(Carbon::parse('2026-12-03 00:30:00', 'Asia/Jakarta'));
    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsHighlights.mode', 'latest_selected')
            ->where('newsHighlights.date', '2026-12-02')
        );
});

it('halaman arsip memisahkan tab Pilihan dan Semua serta menyaring sumber', function () {
    $sourceA = NewsSource::factory()->create(['name' => 'Sumber A']);
    $sourceB = NewsSource::factory()->create(['name' => 'Sumber B']);

    newsArchiveArticle([
        'news_source_id' => $sourceA->id,
        'title' => 'Terpilih A',
        'status' => 'selected',
        'selected_date' => '2026-12-02',
    ]);
    newsArchiveArticle([
        'news_source_id' => $sourceB->id,
        'title' => 'Baru B',
        'status' => 'new',
    ]);
    newsArchiveArticle([
        'news_source_id' => $sourceB->id,
        'title' => 'Arsip B',
        'status' => 'archived',
    ]);

    $this->actingAs(adminUser())
        ->get('/admin/news')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/news/index')
            ->where('tab', 'selected')
            ->has('articles.data', 1)
            ->where('articles.data.0.title', 'Terpilih A')
            ->has('sources', 2)
        );

    $this->actingAs(adminUser())
        ->get('/admin/news?tab=all')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tab', 'all')
            ->has('articles.data', 2)
        );

    $this->actingAs(adminUser())
        ->get("/admin/news?tab=all&source={$sourceB->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('source', $sourceB->id)
            ->has('articles.data', 1)
            ->where('articles.data.0.title', 'Baru B')
        );
});

it('arsip Pilihan terbagi dua halaman bila lebih dari 12 artikel', function () {
    foreach (range(1, 13) as $i) {
        newsArchiveArticle([
            'title' => "Artikel {$i}",
            'status' => 'selected',
            'selected_date' => now('Asia/Jakarta')->subDays($i)->toDateString(),
        ]);
    }

    $this->actingAs(adminUser())
        ->get('/admin/news')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('articles.data', 12)
            ->where('articles.total', 13)
            ->where('articles.last_page', 2)
        );
});

it('widget tidak memanggil AiProvider', function () {
    $ai = Mockery::mock(AiProvider::class);
    $ai->shouldNotReceive('chat');
    $ai->shouldNotReceive('summarize');
    app()->instance(AiProvider::class, $ai);

    newsArchiveArticle(['title' => 'Tanpa AI']);

    $this->actingAs(adminUser())->get('/admin')->assertOk();
});
