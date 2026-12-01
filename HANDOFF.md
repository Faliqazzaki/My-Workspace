# HANDOFF
Terakhir: 2 Des 2026
Item: NEWS-06 + NEWS-07 Widget berita & arsip — SELESAI
File utama: app/Services/News/NewsHighlights.php, app/Http/Controllers/NewsController.php, app/Http/Controllers/AdminController.php, resources/js/components/news/news-highlights.jsx, resources/js/pages/admin/news/index.jsx, routes/web.php, tests/Feature/NewsArchiveTest.php
Status: dashboard prop newsHighlights dengan fallback today → latest_selected → recent → empty, tanpa AI. Widget 3 kartu + arsip /admin/news (tab Pilihan/Semua, filter sumber, paginasi 12). Tidak ada refresh manual/data dummy.
Verifikasi: 10 test Pest baru lolos (total 240 passed, 1840 assertions); check.sh hijau; npm run e2e hijau. PostgreSQL pribadi tidak diubah; tabel news mengikuti data uji Anda. graphify update . dijalankan.
Berikutnya: AUTH-11 Hapus/nonaktifkan route Fortify yang tidak terpakai.
