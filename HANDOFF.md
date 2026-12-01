# HANDOFF
Terakhir: 2 Des 2026
Item: NEWS-05 Pilih 3 berita terbaik per hari — SELESAI
File utama: app/Services/News/ArticleSelector.php, app/Console/Commands/SelectNewsCommand.php, config/news.php, routes/console.php, tests/Feature/NewsSelectTest.php, AGENT_CONTEXT.md, FEATURES.md
Status: news:select (--dry-run) memilih maks 3 artikel dari kandidat new/summarized 3 hari terakhir, skor recency + kata kunci dari config/news.php, maks 2 per sumber, idempoten per hari Asia/Jakarta, tanpa AI. Dijadwalkan dailyAt 00:30 setelah news:fetch.
Verifikasi: 10 test Pest baru lolos (total 230 passed, 1656 assertions); check.sh hijau. Tidak ada panggilan jaringan/AI, tanpa migrasi baru, data pribadi PostgreSQL tidak berubah. graphify update . dijalankan.
Berikutnya: NEWS-06 Widget berita di dashboard + halaman arsip, bersama NEWS-07 fallback.
