<?php

namespace App\Console\Commands;

use App\Services\News\ArticleSelector;
use Illuminate\Console\Command;

class SelectNewsCommand extends Command
{
    protected $signature = 'news:select {--dry-run : Tampilkan calon pilihan tanpa menulis ke database}';

    protected $description = 'Pilih tiga artikel terbaik hari ini untuk widget berita';

    public function handle(ArticleSelector $selector): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $selector->select($dryRun);

        $this->info("Dipilih: {$result['selected']->count()}");

        foreach ($result['selected'] as $item) {
            $article = $item['article'];
            $source = $article->newsSource?->name ?? '-';
            $this->line("- {$article->title} — {$source} (skor {$item['score']})");
        }

        $this->line($result['message']);

        if ($dryRun) {
            $this->comment('Mode dry-run: tidak ada perubahan yang ditulis.');
        }

        return self::SUCCESS;
    }
}
