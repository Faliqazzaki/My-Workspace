# HANDOFF
Terakhir: 2 Des 2026
Item: AUTH-11 Nonaktifkan route Fortify/settings starter kit — SELESAI
File utama: config/fortify.php, app/Providers/FortifyServiceProvider.php, routes/web.php, docs/adr/0012-disable-fortify-routes.md, tests/Feature/DisabledFortifyRoutesTest.php, AGENT_CONTEXT.md, FEATURES.md
Status: Fortify::ignoreRoutes() + features kosong; /dashboard dan routes/settings.php dihapus; controller Settings/*, halaman React starter kit, serta komponen yatim delete-user.jsx/welcome.jsx dihapus. Alur login/logout admin, throttle 10,1, remember me, dan /admin/password tidak berubah. Tidak ada /login pengganti karena tidak ada pemanggil route('login') lagi.
Verifikasi: 20 test baru (404 + register + throttle + non-admin), 39 test starter kit dihapus; total 221 passed, 1753 assertions. check.sh dan npm run e2e hijau. PostgreSQL pribadi tidak diubah. graphify update . dijalankan.
Berikutnya: UI-12 Halaman 404/500 yang ramah.
