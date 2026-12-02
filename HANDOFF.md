# HANDOFF
Terakhir: 2 Des 2026
Item: UI-12 Halaman 404/500 yang ramah — SELESAI
File utama: bootstrap/app.php, resources/js/pages/error.jsx, tests/Feature/ErrorPageTest.php, e2e/tests/admin.spec.js, AGENT_CONTEXT.md, FEATURES.md
Status: halaman Inertia error.jsx berdiri sendiri untuk 403/404/419/429/500/503, aktif hanya saat debug mati. Tidak memakai AdminLayout/shared props; JSON endpoint tetap JSON; pesan exception tidak bocor. Tombol Beranda ke /admin bila admin terdeteksi, sebaliknya '/' (mengalihkan admin ke /admin).
Verifikasi: 8 test Pest baru lolos (total 229 passed, 1787 assertions); npm run e2e 7/7 hijau dengan pengecualian konsol 404/409 hanya pada skenario error. check.sh hijau. PostgreSQL pribadi tidak diubah. graphify update . dijalankan.
Berikutnya: UI-10 Audit aksesibilitas (axe via Playwright).
