# AGENT_CONTEXT — My Workspace

Dokumen ini adalah **kontrak kerja** untuk siapa pun (manusia atau coding agent)
yang melanjutkan proyek ini. Baca **bagian atas sampai §0**, `HANDOFF.md`, dan
bagian `FEATURES.md` yang relevan; bagian lain dibaca hanya jika dibutuhkan.
Jika ada konflik antara dokumen dan kode, **kode yang berjalan adalah
kebenaran**, lalu perbarui dokumen.

> Terakhir diperbarui: 27 November 2026
> Status: fondasi + Dashboard (termasuk kebiasaan mencatat) + Catatan (dialog
> detail, Markdown, tautan pekerjaan, arsip/restore, auto-save draft) + Pekerjaan
> (list + detail + Kanban + kalender + proyek + subtask + saved views) + command
> palette (Ctrl/Cmd + K) dengan pencarian global catatan/pekerjaan + shortcut
> keyboard untuk aksi utama + toast global + riwayat aktivitas pekerjaan +
> export/import data + notifikasi in-app tenggat + PWA & offline fallback +
> sumber berita RSS dengan pengambilan terjadwal, dedupe, seleksi 3 artikel
> harian, widget "Berita teknologi" di dashboard, arsip berita, dan fallback
> tanpa AI sudah berjalan. Rute Fortify/settings starter kit sudah
> dinonaktifkan; satu-satunya alur auth adalah login admin lokal. Halaman error
> ramah (403/404/419/429/500/503) tersedia saat debug nonaktif.

---

## Lokasi kerja & shift (WAJIB)

- Bekerja langsung di direktori repo ini (root berisi `artisan`, `composer.json`, `.git`).
- Semua pekerjaan di branch `main`. Jangan membuat branch, folder baru, salinan,
  clone, atau worktree.
- Jika `pwd` bukan root repo, berhenti dan laporkan.
- Hanya **satu agent aktif pada satu waktu** (sistem shift). Agent lain tidak
  boleh mengedit repo sampai shift diserahterimakan.

### Awal shift
1. `git status` dan `git log --oneline -5`.
2. Baca `HANDOFF.md` (pendek). Jika ada pekerjaan tertinggal (`[~]` di
   `FEATURES.md` atau perubahan belum di-commit), **lanjutkan itu dulu**;
   jangan mulai item baru.
3. Pastikan baseline hijau sebelum menambah fitur.

### Akhir shift (atau saat kuota hampir habis)
- **Item selesai:** jalankan `bash scripts/check.sh`, centang `FEATURES.md`,
  lalu commit `feat(<area>): ...`.
- **Item belum selesai:** jangan biarkan perubahan menggantung. Commit sebagai
  `wip(<ID>): <apa yang sudah dan belum>`, biarkan `[~]` di `FEATURES.md`.
- Tulis ulang `HANDOFF.md` (maks ±10 baris, timpa isi lama): item, status,
  file utama, yang belum selesai, langkah berikutnya, apakah test/build hijau.
- Jangan `git add .` secara buta; stage hanya file yang terkait item.
- Jangan commit `.env` atau kredensial.

## Hemat token (WAJIB)

**Membaca**
- Baca hanya bagian dokumen yang relevan dengan item yang dikerjakan. Spesifikasi
  fitur yang sudah selesai ada di `docs/specs-done.md`; jangan dibaca kecuali perlu.
- Cari dulu (grep / nama simbol / graph), baru baca rentang baris yang dibutuhkan.
  Jangan membaca seluruh file besar.
- Jangan membaca: `package-lock.json`, `composer.lock`, `vendor/`, `node_modules/`,
  `public/build/`, `storage/`, `bootstrap/cache/`.
- Jangan membaca ulang file yang baru saja kamu edit.

**Menjalankan perintah**
- Selama iterasi: `php artisan test --compact --filter=<NamaTest>` dan
  `npx eslint <file>` hanya pada file yang diubah.
- Format PHP: `vendor/bin/pint --dirty`.
- Quality gate penuh cukup **sekali di akhir** lewat `bash scripts/check.sh`
  (hanya mencetak yang gagal).
- Lihat perubahan dengan `git diff --stat`, bukan diff penuh.
- Jangan menjalankan `npm install` / `composer install` kecuali dependency berubah.
- Jangan menjalankan dev server atau `pail` di sesi agent.

**Menghindari pemborosan**
- Jika test/build gagal dengan error yang sama 2 kali, berhenti dan laporkan
  error-nya. Jangan menebak berulang.
- Satu sesi = satu item `FEATURES.md`. Setelah commit, akhiri sesi.
- Jika terkena limit/kuota, berhenti, tulis handoff singkat, dan jangan pindah
  ke folder/repo lain.
- Jangan merekap langkah kerja. Laporan akhir: hasil, file utama, status test.
- Handoff maksimal ±10 baris, tanpa menempel diff atau log.

**Jika graph tersedia**
- Untuk pertanyaan struktur ("di mana X", "apa yang memanggil Y"), query graph
  dulu (`/graphify query ...`), baru buka file yang ditunjuk.

## 0. TL;DR

- Produk: **My Workspace**, ruang kerja digital pribadi untuk satu admin.
- Stack: **Laravel 12 + Inertia v2 + React 19 + Tailwind v4 + PostgreSQL**.
- UI: bahasa Indonesia, font **Plus Jakarta Sans**, aksen indigo/fuchsia/sky,
  tombol **solid tanpa gradient**, mendukung dark mode.
- Auth saat ini: database (`users.username`, password hash, flag `is_admin`),
  halaman **Keamanan** untuk ubah password.
- Fitur selesai: login, shell admin (command palette Ctrl/Cmd + K + shortcut
  keyboard), Dashboard (statistik + kebiasaan mencatat), Catatan (dialog detail
  + Markdown + pratinjau + autosave draft + tautan ke pekerjaan), Pekerjaan
  (list + detail dialog + Markdown + Kanban + kalender + proyek + subtask +
  saved views + riwayat aktivitas), Proyek/area (CRUD + arsip + progress),
  Data (export/import JSON + Markdown), Notifikasi in-app (dropdown tenggat), PWA (manifest + service worker + offline fallback).
- Test: **229 test Pest lolos** (1787 assertions), build Vite berhasil.
- Cara kerja: **satu increment kecil**, backend → frontend → test → quality gate
  → verifikasi PostgreSQL → update checklist.

---

## 1. Visi produk & prinsip

**Visi:** ruang kerja digital pribadi yang fleksibel untuk mengelola pengetahuan,
informasi, pekerjaan, dan aktivitas sehari-hari dalam satu platform yang tumbuh
mengikuti kebutuhan nyata.

**Prinsip:**

1. **Personal-first** — satu pengguna, keputusan berdasarkan kebutuhan nyata.
2. **Incremental** — satu fitur kecil per iterasi, selalu dalam keadaan bisa dipakai.
3. **Practicality over quantity** — kegunaan lebih penting daripada jumlah fitur.
4. **Maintainability** — struktur jelas, konvensi konsisten, test memadai.
5. **No fake data** — dashboard dan statistik hanya menampilkan data nyata.
6. **Local data first** — fitur inti tetap berguna tanpa layanan eksternal.

**Batasan yang disengaja:**

- Pemakaian lokal pribadi; tidak ada deployment produksi.
- Bukan aplikasi multi-user. Tidak ada registrasi publik.
- Tidak ada kolaborasi real-time.
- Agent AI tidak dijalankan di dalam proses Laravel (lihat §17).
- Tidak ada rewrite stack.

---

## 2. Aturan kerja wajib

### 2.1 Sebelum menulis kode

1. Baca bagian atas `AGENT_CONTEXT` (sampai §0), `HANDOFF.md`, dan bagian `FEATURES.md` yang relevan.
2. Jalankan `git status`. **Jangan menimpa perubahan yang belum di-commit** milik
   orang lain. Jika file yang ingin diubah sedang berubah, koordinasikan dulu.
3. Pilih **satu** item dari `FEATURES.md` yang dependensinya selesai.
4. Tulis rencana singkat: file yang disentuh, migrasi, route, test.

### 2.2 Saat menulis kode

- Ikuti pola yang sudah ada; jangan memperkenalkan pola baru tanpa alasan.
- Jangan refactor file yang tidak terkait fitur.
- Jangan mengubah format seluruh repo. Prettier/ESLint hanya pada file yang diubah.
- Jangan commit `.env`, kredensial, atau API key.
- Jangan menambah dependency besar tanpa menjelaskan alasannya.
- Jangan menghapus fitur/test yang ada untuk membuat test baru lolos.

### 2.3 Setelah menulis kode

Jalankan berurutan:

```bash
# 1. Rapikan format hanya pada file yang diubah
vendor/bin/pint --dirty
npx prettier --write <file-yang-diubah>

# 2. Quality gate (Pint check, ESLint, Prettier check, seluruh test, build). Diam jika lulus.
bash scripts/check.sh
```

Jangan mencentang item di `FEATURES.md` sebelum `check.sh` menampilkan ✓ untuk
semua langkah. Selama iterasi, cukup jalankan test dan ESLint yang relevan
(lihat bagian *Hemat token*); `check.sh` dijalankan sekali di akhir.

Jika migrasi berubah, verifikasi juga di PostgreSQL (bukan hanya SQLite):

```bash
php artisan migrate --force
php artisan tinker
```

Terakhir: perbarui `FEATURES.md` (centang item + tabel ringkasan progres) dan
timpa `HANDOFF.md`. Hapus data uji yang dibuat di PostgreSQL.

---

## 3. Snapshot status saat ini

| Area | Status |
| --- | --- |
| Login admin | Selesai (database + halaman Keamanan; Fortify starter kit dinonaktifkan) |
| Halaman error | Selesai (Inertia `error.jsx`, 403/404/419/429/500/503, debug tetap bawaan Laravel) |
| Shell admin | Selesai |
| Keyboard shortcuts | Selesai (`?` bantuan, `n`/`w` buat, `g`+`h/n/w/p` navigasi, `/` cari) |
| Toast global | Selesai (`ToastProvider`, flash sukses/error/info, auto-dismiss) |
| Command palette | Selesai (Ctrl/Cmd + K, navigasi, quick create, pencarian global) |
| CI | Selesai (GitHub Actions: Pint, ESLint, Prettier, Pest, build) |
| Dashboard | Selesai (data nyata + kebiasaan/streak + grafik aktivitas 7/30 hari + widget berita dengan fallback) |
| Catatan | Selesai (CRUD, detail, dialog detail, Markdown, auto-save draft, tautan pekerjaan, arsip/restore, search, tag, pin) |
| Pekerjaan | Selesai (CRUD, filter, status, tenggat, catatan, proyek, subtask, saved views, aksi massal, detail dialog, riwayat aktivitas) |
| Markdown preview | Selesai (halaman detail + tab pratinjau editor) |
| Tautan catatan ↔ pekerjaan | Selesai (pivot `note_work_item`, dua arah) |
| Kanban | Selesai (toggle Daftar/Papan, drag & drop, select status) |
| Kebiasaan mencatat | Selesai (streak harian, zona waktu Asia/Jakarta) |
| Proyek / area | Selesai (CRUD, arsip, filter, progress `done/total`) |
| Data | Selesai (export JSON + Markdown ZIP, import dengan pratinjau & skip duplikat) |
| Notifikasi in-app | Selesai (dropdown tenggat terlambat/hari ini/besok, filter status baca) |
| PWA | Selesai (web app manifest, service worker cache statis, fallback offline) |
| Subtask | Selesai (checklist di form, progress `x/y` di kartu) |
| Kalender | Selesai (tampilan bulan, navigasi, klik untuk edit) |
| Berita AI | Selesai: sumber RSS, `news:fetch`, dedupe, `news:select`, widget dashboard, arsip berita, dan fallback tanpa AI (ringkasan AI NEWS-04 masih ditunda) |
| Multi-agent | Belum |

Angka test terakhir: **229 passed, 1787 assertions**.

---

## 4. Stack & environment

| Lapisan | Teknologi |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Frontend | React 19, Inertia v2 (`@inertiajs/react` 2.3) |
| Build | Vite 7 |
| CSS | Tailwind CSS v4 |
| Komponen | shadcn/ui (Radix + CVA) |
| Ikon | `lucide-react` |
| Drag & drop | `@dnd-kit/core` (Kanban) |
| Database runtime | PostgreSQL, database `my_workspace` |
| Database test | SQLite `:memory:` |
| Database e2e | SQLite `database/e2e.sqlite` (di-gitignore) |
| Test | Pest 3 + `RefreshDatabase` |
| Test browser | Playwright + Chromium (`@playwright/test`) |
| Format | Pint (PHP), Prettier (JS), ESLint |

### Environment runtime

`.env` (gitignored) menggunakan:

```dotenv
DB_CONNECTION=pgsql
DB_DATABASE=my_workspace
DB_USERNAME=my_workspace
DB_PASSWORD=workspace_dev
BACKUP_PATH=storage/app/backups
BACKUP_RETENTION=14
AI_PROVIDER=
AI_BASE_URL=
AI_API_KEY=
AI_MODEL=
AI_TIMEOUT=30
AI_MAX_TOKENS=1024
AI_TEMPERATURE=0.2
AI_RETRY_MAX=2
AI_RETRY_DELAY_MS=250
```

`BACKUP_PATH` adalah folder backup `pg_dump` (path relatif dari root project);
`BACKUP_RETENTION` jumlah backup terbaru yang disimpan (default 14). File backup
berada di `storage/app/backups` dan diabaikan git.

Entri AI kosong berarti tidak ada provider aktif dan tidak ada data yang keluar.
Nilai `AI_PROVIDER` yang didukung: kosong atau `openai_compatible`. Panduan,
batas pengeluaran, dan peringatan privasi: `docs/ai-setup.md`.

### Environment test

`phpunit.xml` memaksa:

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="SESSION_DRIVER" value="array"/>
<env name="CACHE_STORE" value="array"/>
<env name="QUEUE_CONNECTION" value="sync"/>
```

**Implikasi:** semua query harus kompatibel dengan **PostgreSQL dan SQLite**.
Hindari fungsi SQL khusus PostgreSQL di jalur yang dites, atau sediakan fallback.
`jsonb` di SQLite otomatis menjadi teks; cast Eloquent tetap bekerja.

### Perintah penting

| Perintah | Fungsi |
| --- | --- |
| `composer dev` | serve + queue + pail + vite sekaligus |
| `npm run dev` | Vite dev server |
| `npm run build` | production build |
| `npm run e2e` | test browser Playwright (SQLite e2e terisolasi, server port 8001) |
| `php artisan test` | seluruh test |
| `php artisan test --filter=WorkItemTest` | test tertentu |
| `vendor/bin/pint` | format PHP |
| `npm run format` | format seluruh `resources/` |
| `npm run lint` | ESLint fix |
| `php artisan migrate` | migrasi PostgreSQL |
| `php artisan db:backup` | backup `pg_dump` + retensi (default 14) |
| `php artisan ai:ping` | uji provider AI dengan prompt singkat (minta konfirmasi; pakai token) |
| `php artisan news:fetch` | antre pengambilan RSS sumber aktif (`--source=ID` untuk satu sumber) |
| `php artisan news:select` | pilih 3 artikel terbaik hari ini (`--dry-run` tanpa menulis) |
| `php artisan queue:work --stop-when-empty` | proses antrean sekali sampai habis |
| `php artisan schedule:work` | jalankan scheduler harian (`db:backup`, `news:fetch`, `news:select`) — harus aktif agar jadwal berjalan |

---

## 5. Peta repository

```
app/
  Http/
    Controllers/
      AdminAuthController.php      # login/logout admin
      AdminController.php          # dashboard
      AdminDataController.php      # export/import JSON + Markdown
      AdminPasswordController.php  # ubah password admin
      NoteController.php           # CRUD catatan + pin
      NewsSourceController.php     # CRUD sumber berita + toggle aktif
      NewsController.php           # arsip berita (tab Pilihan/Semua, filter)
      NotificationController.php   # endpoint JSON notifikasi in-app tenggat
      SearchController.php         # pencarian global catatan + pekerjaan
      SavedViewController.php      # simpan/hapus tampilan filter pekerjaan
      WorkItemController.php       # CRUD pekerjaan + status + riwayat aktivitas
    Rules/
      SafeNewsUrl.php              # tolak skema non-http & host lokal/privat
    Middleware/
      EnsureAdminAuthenticated.php # alias admin.auth
      HandleInertiaRequests.php    # share admin, flash, auth, sidebar
  Console/Commands/
    DatabaseBackupCommand.php      # db:backup via pg_dump
    AiPingCommand.php              # ai:ping (prompt singkat, minta konfirmasi)
    FetchNewsCommand.php           # news:fetch -> job per sumber aktif
    SelectNewsCommand.php          # news:select -> pilih 3 artikel hari ini
  Jobs/
    FetchNewsSource.php            # ambil RSS satu sumber + dedupe url_hash
  Services/News/
    HostResolver.php               # antarmuka resolusi DNS (bisa difake)
    DnsHostResolver.php            # implementasi DNS sungguhan
    NetworkTarget.php              # penolakan IP loopback/privat/link-local
    FeedFetcher.php                # request aman + redirect + batas ukuran
    FeedParser.php                 # RSS 2.0 / Atom dengan SimpleXML NONET
    FeedFetchException.php         # kegagalan aman tanpa isi respons
    NewsUrl.php                    # normalisasi + sha256 untuk dedupe
    FetchSummary.php               # ringkasan baru/dilewati/gagal
    ArticleSelector.php            # skor + seleksi 3 artikel (tanpa AI)
    NewsHighlights.php             # fallback widget: today/latest_selected/recent/empty
  Services/Ai/
    AiProvider.php                 # interface summarize/chat/isAvailable
    AiUnavailableException.php     # satu exception untuk semua kegagalan AI
    NullAiProvider.php             # default, selalu tidak tersedia
    OpenAiCompatibleProvider.php   # HTTP chat/completions + retry terbatas
  Providers/
    AiServiceProvider.php          # binding AiProvider dari config('ai.provider')
  Models/
    Note.php
    NewsArticle.php                # artikel + url_hash + status
    NewsSource.php                 # feed RSS + relasi articles
    SavedView.php                  # preset filter pekerjaan
    WorkItem.php
    WorkItemActivity.php           # riwayat perubahan pekerjaan
    User.php                       # auth admin (username, is_admin)
config/
  admin.php                        # env akun admin awal
  ai.php                           # provider AI (default null), timeout, retry
  news.php                         # batas, jendela, kata kunci + bobot seleksi berita
database/
  factories/UserFactory.php        # state admin()
  factories/NewsSourceFactory.php
  factories/NewsArticleFactory.php
  migrations/
    2026_11_21_120000_create_notes_table.php
    2026_11_21_130000_create_work_items_table.php
    2026_11_22_000000_add_username_and_is_admin_to_users_table.php
    2026_11_23_160000_create_note_work_item_table.php
    2026_11_23_170000_create_projects_table.php
    2026_11_23_180000_create_work_item_subtasks_table.php
    2026_11_23_190000_create_saved_views_table.php
    2026_11_24_000000_add_deleted_at_to_notes_table.php
    2026_11_25_200000_create_work_item_activities_table.php
     2026_11_28_000000_add_query_performance_indexes.php
     2026_11_28_010000_create_news_tables.php
  seeders/AdminUserSeeder.php      # akun admin dari config
public/
  manifest.webmanifest         # web app manifest PWA
  sw.js                        # service worker (cache statis + offline fallback)
  offline.html                 # halaman fallback offline statis
  icons/                       # ikon PWA 192x192 & 512x512
resources/
  css/app.css                      # token tema + font
  js/
    app.jsx                        # entry Inertia
    layouts/admin-layout.jsx       # shell admin
    lib/
      date.js                      # format tanggal/jam, overdue
      work-item-meta.js            # label/badge status & prioritas
      utils.js                     # cn()
    pages/
      admin/index.jsx              # dashboard
      admin/data.jsx               # export/import data
      admin/password.jsx           # keamanan / ubah password
      admin/notes/index.jsx        # daftar catatan
      admin/notes/show.jsx         # detail catatan + Markdown
      admin/work-items/index.jsx   # pekerjaan + filter + saved views
      admin/projects/index.jsx     # proyek + progress
      admin/news-sources.jsx       # daftar/CRUD sumber berita
      admin/news/index.jsx         # arsip berita + filter sumber + pagination
      auth/admin-login.jsx         # login
      error.jsx                    # halaman error ramah (berdiri sendiri)
    components/
      command-palette.jsx          # palette Ctrl/Cmd+K (navigasi + quick create + pencarian global)
      news/news-highlights.jsx     # widget 3 berita dashboard + fallback tanpa AI
      keyboard-shortcuts.jsx       # shortcut global + dialog bantuan (?)
      markdown-content.jsx         # render Markdown aman (GFM + sanitize)
      notifications-dropdown.jsx   # dropdown notifikasi tenggat di header
      toast.jsx                    # toast global + jembatan flash Laravel
      notes/note-editor-dialog.jsx # dialog tambah/edit + pratinjau + auto-save draft
      notes/note-detail-dialog.jsx # pratinjau detail dari daftar
      work-items/kanban-board.jsx  # papan Kanban + drag & drop
      work-items/work-calendar.jsx # kalender tenggat bulanan
      work-items/work-item-detail-dialog.jsx # detail + Markdown + riwayat
      ui/                          # shadcn
routes/web.php                     # semua route admin
bootstrap/app.php                  # withExceptions -> render error.jsx (debug mati)
.github/workflows/ci.yml           # quality gate CI (push/PR main)
tests/Feature/                     # test Pest
tests/Pest.php                     # helper adminUser()
e2e/
  env.js                           # env khusus e2e + kredensial dummy + path SQLite
  check-db.php                     # verifikasi koneksi DB yang dipakai aplikasi
  global-setup.js                  # penjaga DB, migrate:fresh, seed admin dummy
  tests/admin.spec.js              # 6 test browser (login, halaman, CRUD, palette, tema)
playwright.config.js               # webServer port 8001, build production, service worker diblokir
docs/
  architecture.md                  # ringkasan sistem + relasi data + testing
  adr/                             # keputusan arsitektur (0001, 0002, ...)
  backup-restore.md                # panduan backup/restore pg_dump
  query-review.md                  # bukti EXPLAIN + keputusan index
  ai-setup.md                      # konfigurasi provider AI + batas biaya
  specs-done.md                    # spesifikasi fitur yang selesai
FEATURES.md                        # checklist fitur
AGENT_CONTEXT.md                   # dokumen ini
```

---

## 6. Arsitektur & alur request

Alur standar (Inertia, tanpa API terpisah):

```
Browser
  → Laravel route (routes/web.php)
  → middleware web + admin.auth
  → Controller
  → Eloquent / validasi
  → Inertia::render('admin/<page>', props)
  → React page (resources/js/pages/...)
  → AdminLayout
```

- **Tidak ada REST API publik** untuk fitur admin saat ini.
- Aksi tulis memakai redirect + flash `success`, bukan JSON.
- Halaman memakai URL string literal (`/admin/work-items`), bukan Wayfinder.
  Plugin Wayfinder terpasang tetapi belum dipakai untuk fitur admin.
- Shared props dari `HandleInertiaRequests`:
  - `admin` → `{ username }` atau `null`
  - `auth.user` → user guard standar (tetap dibagikan untuk kompatibilitas;
    Fortify sudah dinonaktifkan dan UI admin memakai prop `admin`)
  - `flash.success`, `flash.error`, `flash.info` (dirender sebagai toast)
  - `sidebarOpen`, `name`

---

## 7. Auth & keamanan

### Yang berjalan sekarang

- `GET /` → halaman login (`auth/admin-login`) dengan checkbox "Ingat saya".
- `POST /masuk` → `Auth::attempt` dengan:
  - `username`
  - `password`
  - `is_admin => true`
  - parameter `$remember` (boolean) dari checkbox "Ingat saya"
- Masa berlaku session standar: `SESSION_LIFETIME=120` (120 menit / 2 jam tanpa aktivitas, dikonfigurasi lewat `.env` dan `config/session.php`).
- Jika "Ingat saya" dicentang: Laravel menerbitkan remember cookie dan mengisi `remember_token` pada user di database.
- Hanya user dengan `is_admin = true` yang bisa masuk ke `/admin`.
- Session memakai guard Laravel standar (`web`).
- `POST /keluar` → `Auth::logout()`, membersihkan `remember_token` menjadi null, invalidate session, regenerate token.
- Middleware `admin.auth` (`EnsureAdminAuthenticated`) mengecek
  `Auth::check()` **dan** `user->is_admin`; tamu diarahkan ke `route('home')`.
- Login memakai throttle `10,1`.
- Halaman **Keamanan** di `/admin/password` untuk mengganti password
  (validasi `current_password`, konfirmasi, minimal 8 karakter).
- Akun admin dibuat oleh `AdminUserSeeder`:

```bash
php artisan db:seed --class=AdminUserSeeder
```

- Konfigurasi akun awal ada di `config/admin.php` dan `.env`:
  `ADMIN_USERNAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`.
- Login page **tidak lagi menampilkan kredensial**.
- `users` memiliki kolom `username` (unik) dan `is_admin` (boolean).

### Sudah selesai

- `AUTH-07` — kredensial hardcoded diganti tabel `users` + hash.
- `AUTH-08` — halaman ubah password.
- `AUTH-09` — remember me + masa berlaku session yang jelas.
- `AUTH-11` — rute Fortify/settings starter kit dinonaktifkan; satu-satunya
  alur auth adalah login admin lokal (ADR 0012).

### Berikutnya

- `UI-12` — halaman 404/500 yang ramah (antrean `FEATURES.md`).
- `AUTH-10` — audit log login (kandidat lokal lain, belum diurutkan).

### Aturan

- Jangan memakai session key lama `admin_authenticated` / `admin_username`;
  keduanya sudah dihapus dari alur.
- Gunakan `Auth::user()` dan pastikan `is_admin` untuk akses admin.
- Jangan menampilkan kredensial di UI atau log.
- Jika menambah user selain admin, tetap batasi akses `/admin` lewat `is_admin`.
- Rute Fortify (`/login`, `/register`, `/settings/*`, two-factor, verifikasi)
  sudah **tidak terdaftar** (`Fortify::ignoreRoutes()`). `/register` dan
  rute starter kit lainnya mengembalikan 404; tidak ada user publik yang dibuat.
  Jangan menambahkan `route('login')` kembali tanpa kebutuhan eksplisit.

---

## 8. Data model

### 8.1 `notes`

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `title` | varchar(150) | wajib |
| `content` | text | wajib, Markdown |
| `tags` | jsonb | default `[]`, maks 10, tiap tag maks 30 |
| `is_pinned` | boolean | default false |
| `deleted_at` | timestamp nullable | soft delete (arsip) |
| `created_at`, `updated_at` | timestamp | |

Index: `(is_pinned, updated_at)` dan `created_at` (grafik aktivitas 30 hari,
QA-10).

**Invarian:** tag di-trim, dibuang yang kosong, di-`unique`, di-`values`.
Urutan tag dipertahankan.

**Arsip:** `Note` memakai `SoftDeletes`. Query default (daftar, dashboard,
picker pekerjaan, relasi `workItems`) otomatis mengecualikan catatan terarsip.
Baris pivot `note_work_item` **tetap disimpan** saat arsip, sehingga tautan
kembali saat catatan dipulihkan; `forceDelete()` tetap cascade ke pivot.

### 8.2 `work_items`

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `project_id` | FK `projects` nullable | `nullOnDelete`, index |
| `title` | varchar(150) | wajib |
| `description` | text nullable | |
| `status` | varchar(20) | default `backlog`, index |
| `priority` | varchar(20) | default `medium`, index |
| `due_date` | date nullable | index |
| `tags` | jsonb | default `[]`, maks 10 |
| `completed_at` | timestamp nullable | |
| `created_at`, `updated_at` | timestamp | |

Status valid: `backlog`, `todo`, `in_progress`, `done` (`WorkItem::STATUSES`).
Prioritas valid: `low`, `medium`, `high`, `urgent` (`WorkItem::PRIORITIES`).

**Invarian:** `completed_at` diisi saat status menjadi `done` dan dikosongkan
saat keluar dari `done`. Ini dijaga controller, **bukan** constraint database.

Index tambahan (QA-10): `completed_at` (grafik aktivitas) dan indeks parsial
PostgreSQL `(due_date) WHERE status <> 'done'` (notifikasi, agenda, terlambat).
Rincian bukti `EXPLAIN (ANALYZE, BUFFERS)` ada di `docs/query-review.md`.

### 8.3 `projects`

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `name` | varchar(100) | wajib |
| `description` | text nullable | |
| `color` | varchar(20) nullable | salah satu `ProjectController::COLORS` |
| `archived_at` | timestamp nullable | arsip = tidak null |
| `created_at`, `updated_at` | timestamp | |

Relasi: `Project::workItems()` (hasMany). Progress dihitung lewat
`withCount` (`work_items_count`, `done_work_items_count`). Hapus proyek
me-null-kan `work_items.project_id`, pekerjaan tetap ada.

### 8.4 `work_item_subtasks`

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `work_item_id` | FK `work_items` | cascade delete, index `(work_item_id, position)` |
| `title` | varchar(150) | wajib |
| `is_done` | boolean | default false |
| `position` | unsigned int | default 0, urutan tampil |
| `created_at`, `updated_at` | timestamp | |

Relasi: `WorkItem::subtasks()` (hasMany, urut `position` lalu `id`).
Subtask dikirim bersarang di payload pekerjaan (`subtasks[]`), bukan endpoint
terpisah. `WorkItemController::syncSubtasks()` memperbarui baris ber-ID,
membuat baris baru, menghapus yang tidak dikirim, dan menetapkan `position`
sesuai urutan array. Jika `subtasks` tidak ada di payload update, subtask lama
tidak diubah.

### 8.5 `work_item_activities`

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `work_item_id` | FK `work_items` | cascade delete |
| `type` | varchar | `created`, `status_changed`, `priority_changed`, `due_date_changed`, `project_changed`, `title_changed` |
| `changes` | jsonb nullable | `{ old, new }`, null untuk `created` |
| `created_at` | timestamp nullable | tanpa `updated_at` |

Index: `(work_item_id, created_at)`. Model `WorkItemActivity` memakai
`const UPDATED_AT = null` dan cast `changes` ke array.

**Pencatatan:** `WorkItemController` mencatat `created` saat store,
`status_changed` saat update status/aksi massal (hanya jika status berubah),
serta perubahan `title`, `priority`, `due_date`, dan `project_id` saat update.
Update tanpa perubahan nilai tidak mencatat apa pun. Hapus pekerjaan
menghapus seluruh riwayat lewat cascade.

**Endpoint:** `GET /admin/work-items/{workItem}/activities` mengembalikan JSON
`{ activities: [...] }`, maksimal 20 entri terbaru (`created_at` lalu `id`
menurun). Riwayat **tidak** dimuat di payload daftar; dialog detail mengambilnya
saat dibuka dan menampilkan waktu Asia/Jakarta.

### 8.6 `note_work_item` (pivot)

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `note_id` | FK `notes` | cascade delete |
| `work_item_id` | FK `work_items` | cascade delete |
| `created_at`, `updated_at` | timestamp | |

Unique: `(note_id, work_item_id)`. Relasi: `Note::workItems()` dan
`WorkItem::notes()` (belongsToMany, `withTimestamps`). Sinkronisasi lewat
`sync()` di controller; jangan menulis pivot langsung.

### 8.7 `users` (auth admin)

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `name` | varchar | |
| `username` | varchar, unik, nullable | dipakai login |
| `email` | varchar, unik | |
| `email_verified_at` | timestamp nullable | |
| `password` | varchar | hash, cast `hashed` |
| `is_admin` | boolean | default false |
| `remember_token` | varchar nullable | |
| `two_factor_*` | nullable | Fortify |
| `created_at`, `updated_at` | timestamp | |

Akun admin dibuat oleh `AdminUserSeeder`; password di-hash oleh cast `hashed`.
Middleware admin mensyaratkan `is_admin = true`.

Tabel bawaan lain: `password_reset_tokens`, `sessions`, `cache`, `jobs`,
`failed_jobs`, `two_factor_*` (Fortify). Sebagian tidak dipakai alur admin saat ini.

### 8.8 Aturan migrasi

- Nama file: `YYYY_MM_DD_HHMMSS_description.php`, timestamp setelah migrasi terakhir.
- Selalu tulis `down()`.
- Gunakan `jsonb` untuk data fleksibel; cast `array` di model.
- Untuk relasi baru, gunakan foreign key + `cascadeOnDelete` atau `nullOnDelete`
  secara sadar.
- Jangan mengedit migrasi yang sudah dijalankan di PostgreSQL; buat migrasi baru.

### 8.9 `news_sources` (NEWS-01)

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `name` | varchar(100) | wajib |
| `url` | text, unik | http/https, maks 2048, host bukan lokal/privat |
| `type` | varchar | default `rss`; satu-satunya nilai `rss` |
| `enabled` | boolean | default true |
| `last_fetched_at` | timestamp nullable | diisi NEWS-02 |
| `created_at`, `updated_at` | timestamp | |

Maksimal 20 baris (dijaga controller). `App\Rules\SafeNewsUrl` menolak localhost,
IP loopback/privat (`127.x`, `10.x`, `172.16–31.x`, `192.168.x`, `169.254.x`,
`::1`) tanpa resolusi DNS; pengecekan DNS menyusul di NEWS-02.

### 8.10 `news_articles` (NEWS-01)

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | bigint PK | |
| `news_source_id` | FK `news_sources` | `cascadeOnDelete` |
| `title` | varchar(255) | |
| `url` | text | |
| `url_hash` | char(64), unik | `hash('sha256', $url)` |
| `excerpt`, `content`, `summary` | text nullable | |
| `published_at`, `summary_generated_at` | timestamp nullable | |
| `status` | varchar | default `new`; `new`, `summarized`, `selected`, `archived` |
| `selected_date` | date nullable | |
| `metadata` | jsonb nullable | cast `array` |
| `created_at`, `updated_at` | timestamp | |

Index: `(status, selected_date)` dan `published_at`. Model `NewsArticle` punya
konstanta `STATUSES` dan relasi `newsSource()`; `NewsSource` punya `articles()`.

---

## 9. Routes

Prefix `/admin`, name prefix `admin.`, middleware `admin.auth`.

| Method | URI | Name | Aksi |
| --- | --- | --- | --- |
| GET | `/` | `home` | halaman login |
| POST | `/masuk` | `admin.login` | login (throttle 10,1) |
| POST | `/keluar` | `admin.logout` | logout |
| GET | `/admin` | `admin.index` | dashboard |
| GET | `/admin/search` | `admin.search` | pencarian global catatan + pekerjaan (JSON) |
| GET | `/admin/notifications` | `admin.notifications.index` | daftar notifikasi tenggat (JSON) |
| GET | `/admin/password` | `admin.password.edit` | halaman keamanan |
| PUT | `/admin/password` | `admin.password.update` | ubah password |
| GET | `/admin/data` | `admin.data.index` | halaman export/import |
| GET | `/admin/data/export/json` | `admin.data.export.json` | unduh JSON (opsional `?archived=1`) |
| GET | `/admin/data/export/markdown` | `admin.data.export.markdown` | unduh ZIP Markdown |
| POST | `/admin/data/import/preview` | `admin.data.import.preview` | validasi + ringkasan import |
| POST | `/admin/data/import` | `admin.data.import` | import data (tanpa menimpa) |
| GET | `/admin/notes` | `admin.notes.index` | daftar catatan |
| GET | `/admin/notes/{note}` | `admin.notes.show` | detail catatan |
| POST | `/admin/notes` | `admin.notes.store` | simpan catatan |
| PUT | `/admin/notes/{note}` | `admin.notes.update` | ubah catatan |
| PATCH | `/admin/notes/{note}/pin` | `admin.notes.pin` | toggle pin |
| PATCH | `/admin/notes/{note}/restore` | `admin.notes.restore` | pulihkan dari arsip (`withTrashed`) |
| DELETE | `/admin/notes/{note}/work-items/{workItem}` | `admin.notes.work-items.detach` | lepas tautan pekerjaan |
| DELETE | `/admin/notes/{note}` | `admin.notes.destroy` | hapus catatan |
| GET | `/admin/work-items` | `admin.work-items.index` | daftar pekerjaan |
| POST | `/admin/work-items/views` | `admin.work-items.views.store` | simpan tampilan filter |
| DELETE | `/admin/work-items/views/{view}` | `admin.work-items.views.destroy` | hapus tampilan filter |
| GET | `/admin/projects` | `admin.projects.index` | daftar proyek + progress |
| POST | `/admin/projects` | `admin.projects.store` | simpan proyek |
| PUT | `/admin/projects/{project}` | `admin.projects.update` | ubah proyek |
| PATCH | `/admin/projects/{project}/archive` | `admin.projects.archive` | arsip / kembalikan |
| DELETE | `/admin/projects/{project}` | `admin.projects.destroy` | hapus proyek (pekerjaan tetap) |
| GET | `/admin/news` | `admin.news.index` | arsip berita (tab Pilihan/Semua, filter sumber) |
| GET | `/admin/news/sources` | `admin.news.sources.index` | daftar sumber berita |
| POST | `/admin/news/sources` | `admin.news.sources.store` | tambah sumber |
| PUT | `/admin/news/sources/{newsSource}` | `admin.news.sources.update` | ubah sumber |
| PATCH | `/admin/news/sources/{newsSource}/toggle` | `admin.news.sources.toggle` | aktif / nonaktif |
| DELETE | `/admin/news/sources/{newsSource}` | `admin.news.sources.destroy` | hapus sumber + artikelnya |
| POST | `/admin/work-items` | `admin.work-items.store` | simpan pekerjaan |
| PATCH | `/admin/work-items/bulk-status` | `admin.work-items.bulk-status` | ubah status banyak item (maks 100) |
| DELETE | `/admin/work-items/bulk` | `admin.work-items.bulk-destroy` | hapus banyak item (maks 100) |
| PUT | `/admin/work-items/{workItem}` | `admin.work-items.update` | ubah pekerjaan |
| PATCH | `/admin/work-items/{workItem}/status` | `admin.work-items.status` | ubah status |
| GET | `/admin/work-items/{workItem}/activities` | `admin.work-items.activities` | riwayat aktivitas (JSON, maks 20) |
| DELETE | `/admin/work-items/{workItem}` | `admin.work-items.destroy` | hapus pekerjaan |

Route tampilan tersimpan menerima `name` (unik, maks 50) dan `filters`
opsional (`q`, `status`, `priority`, `project`, `view`). Filter kosong dibuang,
`view=list` tidak disimpan, dan `destroy` memakai route model binding `{view}`.

`?new=1` pada `/admin/notes` dan `/admin/work-items` hanya sinyal klien untuk
membuka dialog tambah dari command palette; tidak mengubah query filter.

`GET /admin/search?q=` mengembalikan JSON `{ notes: [...], workItems: [...] }`
(maks 5 per model, catatan terarsip tidak ikut). Query kosong menghasilkan dua
array kosong. Endpoint ini dipakai command palette, bukan halaman Inertia.

Route starter kit **`tidak ada lagi`**: `GET /dashboard`, `/settings/*`,
`/login`, `/register`, reset password, verifikasi email, dan two-factor
semuanya mengembalikan 404 (AUTH-11, ADR 0012). Entry aplikasi tetap `/`.

Saat menambah route baru: ikuti pola di atas, tambahkan test tamu → redirect.

---

## 10. Konvensi backend

### Controller

- Satu controller per resource.
- `index` mengembalikan `Inertia::render`.
- Aksi tulis mengembalikan `RedirectResponse` ke route index dengan
  `->with('success', '<pesan bahasa Indonesia>')`.
- Validasi di method privat `validatedData(Request $request): array`.
- Gunakan `Rule::in(...)` untuk enum.
- Normalisasi array (tag) sebelum simpan.
- Gunakan route model binding (`{note}`, `{workItem}`).
- Eager-load relasi jika dipakai di halaman untuk menghindari N+1.
- Pagination memakai `->withQueryString()`.

### Query

- Pencarian: `whereLike(..., caseSensitive: false)` agar kompatibel
  PostgreSQL dan SQLite.
- Filter: `when(...)`.
- Hitungan status: `selectRaw('status, count(*) as total')->groupBy('status')`.
- Urutan pekerjaan: belum selesai dulu, lalu `due_date` (null terakhir), lalu
  `created_at` terbaru.
- Dashboard: agregasi langsung, batasi daftar (5 pekerjaan aktif, 4 catatan).
- Error: render halaman Inertia `error` hanya saat `app.debug = false`; untuk
  `expectsJson`/`isJson` biarkan Laravel menjawab JSON. Jangan pernah mengirim
  pesan exception, stack trace, path, atau SQL ke halaman 500.
- Index baru hanya jika ada bukti `EXPLAIN (ANALYZE, BUFFERS)`; ukur pada data
  sintetik di schema sementara (`qa10_tmp`), jangan menebak. Index yang hanya
  dipakai PostgreSQL dibungkus pengecekan driver agar SQLite tetap lolos.
  Hasil review: `docs/query-review.md`.

### Model

- Konstanta untuk enum (`STATUSES`, `PRIORITIES`).
- `$fillable` eksplisit.
- Cast di method `casts()`: `tags => array`, `due_date => date`,
  `completed_at => datetime`, `is_pinned => boolean`.

### Pesan & bahasa

- Semua teks UI dan flash dalam **bahasa Indonesia**.
- Nama variabel/kode dalam bahasa Inggris.
- Contoh flash: `Catatan berhasil disimpan.`,
  `Pekerjaan berhasil diperbarui.`, `Status pekerjaan diperbarui.`

---

## 11. Konvensi frontend & desain

### Struktur halaman

- Halaman admin berada di `resources/js/pages/admin/...`.
- Selalu bungkus dengan `AdminLayout` dan beri `title` — **kecuali** halaman
  `error.jsx` yang berdiri sendiri dan tidak bergantung shared props.
- Gunakan komponen `@/components/ui/*` (button, dialog, input, label, spinner).
- Gunakan `InputError` untuk error validasi.
- Gunakan `useForm` Inertia untuk form; `router.patch/delete/get` untuk aksi lain.
- `preserveScroll: true` untuk aksi yang tidak mengganti halaman.
- Loading state memakai `processing` + `Spinner`.

### Desain

- Font: **Plus Jakarta Sans** (di `resources/css/app.css` dan root view).
- Aksen: indigo, fuchsia, sky. Status memakai warna semantik:
  backlog slate, todo sky, in_progress indigo, done emerald.
- Prioritas: low slate, medium blue, high amber, urgent red.
- **Tombol solid, tanpa gradient.** CTA utama saat ini memakai
  `bg-neutral-900` / dark `bg-white`; aksen indigo untuk link dan state aktif.
  Jangan menambahkan `bg-gradient-*` pada tombol.
- Radius: kartu `rounded-xl`, panel `rounded-2xl`.
- Dark mode wajib berfungsi (lihat `ThemeToggle`).
- Widget/konten eksternal (mis. `@/components/news/news-highlights`) memakai
  teks biasa, tautan `target="_blank" rel="noopener noreferrer"` hanya untuk
  http/https, dan label mode yang jujur bila memakai fallback data.
- Layout harus responsif (mobile → desktop), sidebar menjadi drawer di mobile.
- Gunakan `cn()` dari `@/lib/utils` untuk conditional class.

### Helper bersama

- `@/lib/date`: `formatDate`, `formatLongDate`, `toDateInput`, `todayIso`,
  `isOverdue`.
- `@/lib/work-item-meta`: `statusMeta` (`label`, `badge`, `bar`),
  `priorityMeta` (`label`, `badge`).
- Jangan menduplikasi label/warna status di halaman baru; impor helper.
- Markdown dirender lewat `@/components/markdown-content` (react-markdown +
  remark-gfm + rehype-sanitize). Styling elemen Markdown ada di kelas
  `.markdown-body` pada `resources/css/app.css`.
- Editor catatan memakai `@/components/notes/note-editor-dialog` dengan tab
  **Tulis / Pratinjau**. Jangan menulis ulang dialog editor di halaman lain.
  Dialog menyimpan draft (judul, isi, tag) ke `localStorage` dengan debounce
  400ms; draft dipulihkan saat dialog dibuka lagi, lalu dihapus setelah simpan
  sukses atau tombol **Batal**. Tutup lewat Esc/overlay tetap menyimpan draft.
  Semua akses `localStorage` dibungkus `try/catch`.
- Kanban memakai `@/components/work-items/kanban-board` (`@dnd-kit/core`).
  Kolom adalah droppable (`status`), kartu draggable. Perubahan status
  di-optimistic-update di state lokal lalu `PATCH`; rollback lewat `onError`.
  Urutan manual belum didukung (belum ada `position`/endpoint reorder).
- Notifikasi in-app tenggat memakai `@/components/notifications-dropdown` di
  topbar `AdminLayout`. Data diambil dari `GET /admin/notifications` saat mount
  dan saat dropdown dibuka. Status dibaca disimpan di `localStorage`
  (`my_workspace_read_notifications`) berbasis kunci `id:dueDate`, dibungkus
  `try/catch`. Tersedia tombol "Tandai dibaca" dan klik item mengarahkan ke
  pekerjaan terfilter.

### Pola UI yang sudah ada

- Header halaman: judul + deskripsi + tombol aksi.
- Bar filter: pencarian (debounce 300ms), select filter, tombol reset.
  Sinkronisasi nilai pencarian dengan query param dilakukan saat render
  (pola adjust-state-on-prop-change), bukan di `useEffect`, agar tidak kena
  aturan `react-hooks/set-state-in-effect`.
- Tab status dengan jumlah.
- Kartu list dengan badge, tenggat, tag, aksi edit/hapus.
- Dialog tambah/edit dan dialog konfirmasi hapus.
- Empty state dengan ikon, judul, deskripsi, dan CTA.
- Detail pekerjaan memakai `@/components/work-items/work-item-detail-dialog`:
  deskripsi dirender lewat `MarkdownContent`, metadata/subtask/tag/catatan
  bersifat read-only, dan tombol Edit membuka dialog edit yang sama.
- Detail catatan dari daftar memakai `@/components/notes/note-detail-dialog`:
  konten Markdown read-only, metadata/tag/jumlah pekerjaan, serta aksi buka
  halaman dan edit; halaman detail `/admin/notes/{note}` tetap ada.
- Command palette global di `@/components/command-palette` (Ctrl/Cmd + K):
  filter perintah, pencarian global catatan/pekerjaan (debounce 250ms,
  `GET /admin/search?q=`, hasil dikelompokkan per model), navigasi keyboard
  (↑/↓/Enter), dan aksi buat cepat yang membuka dialog lewat `?new=1` pada
  halaman catatan/pekerjaan. Hasil catatan membuka `/admin/notes/{note}`;
  hasil pekerjaan membuka daftar terfilter `?q=`.
- Shortcut global di `@/components/keyboard-shortcuts` (dirender layout):
  `/` buka palette, `?` buka dialog bantuan, `n` catatan baru, `w` pekerjaan
  baru, dan `g` lalu `h/n/w/p` untuk Beranda/Catatan/Pekerjaan/Proyek.
  Shortcut diabaikan saat fokus di input/textarea/select/contenteditable atau
  saat ada dialog terbuka. `Ctrl/Cmd + K` ditangani layout.
- Toast global di `@/components/toast`: `ToastProvider` membungkus `<App>` di level
  atas (`app.jsx`), jembatan flash→toast di layout admin via `FlashToasts`,
  `useToast()` memberi `success`/`error`/`info`, flash Laravel otomatis menjadi
  toast (maks 4, auto-dismiss 5 detik, tombol tutup, `aria-live`). Dipakai juga
  untuk kegagalan aksi tanpa flash, mis. ubah status di Kanban.

---

## 12. Testing & quality gates

### Struktur

- Semua test fitur di `tests/Feature`.
- `tests/Pest.php` mengaktifkan `RefreshDatabase` untuk folder `Feature`
  dan menyediakan helper `adminUser()`.
- Test admin memakai helper tersebut:

```php
$this->actingAs(adminUser())->get('/admin/work-items');
```

`adminUser()` membuat user dengan `is_admin = true`. Untuk atribut khusus:

```php
$admin = adminUser([
    'username' => 'my-workspace',
    'password' => 'admin123',
]);
```

> **Pitfall:** jangan menambah helper global baru dengan nama generik.
> Gunakan `adminUser()` dari `tests/Pest.php`; jika butuh helper khusus,
> beri nama unik agar tidak bentrok antar file.

### Cakupan minimal per fitur

1. Tamu dialihkan ke login.
2. Admin bisa membuka halaman dan props benar (`assertInertia`).
3. Aksi sukses mengubah database.
4. Validasi menolak input salah.
5. Edge case fitur (mis. overdue, completed_at, filter).
6. Hapus / aksi destruktif.

### Gaya assertion

```php
->assertInertia(fn (Assert $page) => $page
    ->component('admin/work-items/index')
    ->has('workItems.data', 1)
    ->where('workItems.data.0.title', 'Rancang skema agent')
    ->where('counts.todo', 1)
);
```

### Quality gate

Jalankan `bash scripts/check.sh` (Pint check, ESLint, Prettier check, seluruh test, build).
Format dulu dengan `vendor/bin/pint --dirty` dan `npx prettier --write <file>`.

Jangan mencentang item di `FEATURES.md` sebelum semua langkah menampilkan ✓.

### Test browser end-to-end (Playwright)

Test Pest tidak menjalankan React, sehingga error JavaScript yang membuat halaman
blank bisa lolos dari `scripts/check.sh`. `npm run e2e` menjalankan 6 skenario
browser Chromium untuk menutup celah itu (login, semua halaman utama, buat
pekerjaan + detail + ubah status, buat catatan + detail Markdown, command palette
+ notifikasi, toggle dark mode). Tiap test gagal bila ada `pageerror` atau
`console.error`; selector memakai role/teks dan auto-wait tanpa sleep acak.

**Isolasi data (wajib):** test TIDAK BOLEH menyentuh PostgreSQL `my_workspace`.
`e2e/env.js` memaksa `DB_CONNECTION=sqlite` dan `DB_DATABASE=database/e2e.sqlite`
(environment proses menimpa `.env` karena Dotenv Laravel bersifat immutable),
kredensial admin dummy dibuat oleh `AdminUserSeeder` saat setup, dan `.env` asli
tidak dibaca/dicetak. `e2e/global-setup.js` berhenti lebih awal dengan pesan jelas
jika env/path bukan database e2e, lalu `e2e/check-db.php` memverifikasi koneksi
yang benar-benar dipakai aplikasi sebelum `migrate:fresh` + seed.

Playwright menyalakan webServer sendiri di **port 8001** (port dev server 8000
tidak dipakai) dengan `npm run build` production dan env e2e, service worker
diblokir lewat `use.serviceWorkers: 'block'`, dan server dimatikan otomatis
setelah test. `reuseExistingServer: false` mencegah test memakai server lain.
Jangan jalankan dev server manual untuk e2e.

`npm run e2e` **tidak** dimasukkan ke `scripts/check.sh` maupun CI; dijalankan
manual saat perlu. Instalasi: `npm install` lalu `npx playwright install chromium`
(pasang `npx playwright install-deps chromium` hanya bila dependensi sistem
kurang; jangan pakai sudo). Artefak `playwright-report/`, `test-results/`, dan
`database/e2e.sqlite*` diabaikan git.


---

## 13. Workflow pengembangan per fitur

Gunakan urutan ini agar hasilnya konsisten:

1. **Pilih item** dari `FEATURES.md`, tandai `[~]`.
2. **Rencana** — tulis file/migrasi/route/test yang akan disentuh.
3. **Backend**
   - migrasi (jika perlu) + model + cast
   - controller + validasi + route
   - test fitur
4. **Frontend**
   - halaman/komponen + props
   - state loading/empty/error
   - responsif + dark mode
5. **Test** — selama iterasi: `php artisan test --compact --filter=...`.
6. **Quality gate** — sekali di akhir: `bash scripts/check.sh` (§2.3).
7. **Verifikasi PostgreSQL** (hanya jika migrasi berubah)
   - `php artisan migrate --force`
   - uji query/CRUD lewat tinker atau aplikasi
   - hapus data uji yang dibuat (kecuali data milik user)
8. **Dokumentasi** — update `FEATURES.md`, timpa `HANDOFF.md`.
9. **Commit** — satu commit per fitur dengan pesan jelas.

---

## 14. Workflow produk yang sudah berjalan

### 14.1 Login

1. Buka `/`.
2. Isi username & password akun admin. Checkbox **Ingat saya** dapat dicentang
   agar sesi tetap diingat (remember me).
3. `Auth::attempt` memvalidasi username, password, `is_admin = true`, dan
   parameter `$remember`.
4. Jika valid → session dibuat (dan remember cookie/token dibuat jika dipilih)
   → redirect `/admin`.
5. Jika salah → error `Username atau password salah.`
6. Jika sudah login sebagai admin dan membuka `/` → redirect `/admin`.
7. Saat logout via `/keluar`: session di-invalidate, CSRF token di-regenerate,
   dan `remember_token` di database dibersihkan (set null).

### 14.1a Ubah password

1. Sidebar **Keamanan** → `/admin/password`.
2. Isi password saat ini, password baru, dan konfirmasi.
3. Simpan → password di-hash ulang → flash sukses.
4. Password lama tidak berlaku lagi untuk login berikutnya.

### 14.2 Catatan

1. Sidebar **Catatan** → `/admin/notes`.
2. Klik **Catatan baru** (atau tekan `n` dari halaman mana pun) → dialog.
3. Isi judul, konten Markdown, tag (dipisah koma), pin.
4. Simpan → redirect + flash.
5. Cari (debounce) / filter tag / halaman.
6. Pin → catatan naik ke atas.
7. Klik judul kartu atau tombol **Detail** → dialog pratinjau Markdown berisi
   tanggal, tag, dan jumlah pekerjaan terkait. Tombol **Buka halaman** membuka
   `/admin/notes/{note}`; konten dirender sebagai Markdown (GFM, aman dari HTML
   mentah). Tombol **Edit catatan** di dialog membuka form edit.
8. Di halaman detail: **Edit** (dialog dengan tab Tulis/Pratinjau) dan
   **Hapus** (memindahkan ke arsip). Setelah edit, kembali ke detail; setelah
   arsip, kembali ke daftar.
9. Edit / hapus juga bisa langsung dari kartu di daftar.
10. Toggle **Aktif / Arsip** di header. Tab Arsip menampilkan catatan
    terarsip + jumlahnya, mendukung pencarian/filter tag, dan tombol
    **Pulihkan** per kartu. Catatan terarsip tidak muncul di daftar aktif,
    dashboard, maupun picker pekerjaan sampai dipulihkan.
11. Bagian **Pekerjaan terkait** menampilkan pekerjaan yang tertaut beserta
    status dan tenggat; tombol **Lepas** menghapus tautan tanpa menghapus data.
    Tautan dibuat dari form pekerjaan dan tetap tersimpan saat catatan
    diarsipkan.
12. Pada tab **Arsip**, tombol **Detail** tetap membuka pratinjau read-only
    tanpa tombol edit atau buka halaman; pulihkan catatan dari kartu daftar.
13. Draft editor (judul, isi, tag) tersimpan otomatis ke `localStorage` per
    catatan (atau `new`) setelah 400ms tanpa mengetik. Draft dipulihkan saat
    dialog dibuka lagi, dan dihapus setelah simpan sukses atau tombol
    **Batal**. Menutup lewat Esc/overlay menyimpan draft terakhir.

### 14.3 Pekerjaan

1. Sidebar **Pekerjaan** → `/admin/work-items`.
2. Klik **Pekerjaan baru** (atau tekan `w` dari halaman mana pun) → dialog.
3. Isi judul, deskripsi, proyek (opsional), status, prioritas, tenggat, tag,
   dan subtask (checklist).
4. Simpan → redirect + flash.
5. Filter status (tab + jumlah), prioritas, proyek (termasuk **Tanpa proyek**),
   cari.
6. Ubah status langsung dari select di kartu.
7. Jika status `done` → `completed_at` diisi; jika dikembalikan → dikosongkan.
8. Tenggat lewat + belum selesai → indikator merah "terlambat".
9. Di form, pilih **Catatan terkait** lewat daftar centang dengan pencarian;
   tautan disimpan dua arah dan bisa dilepas dari detail catatan.
10. Toggle **Daftar / Papan** di header. Papan menampilkan 4 kolom status
    (Backlog, To do, Dikerjakan, Selesai) dan mengabaikan filter status.
11. Tarik kartu ke kolom lain (atau ubah select status di kartu) → status dan
    `completed_at` diperbarui; jumlah kolom ikut berubah.
12. Kartu menampilkan badge proyek (titik warna + nama) jika ada.
13. Tambah subtask lewat input + **Tambah** (atau Enter). Centang untuk selesai,
    ubah judul langsung di baris, hapus lewat ikon tempat sampah. Semua
    perubahan tersimpan saat pekerjaan disimpan.
14. Kartu menampilkan progress subtask `x/y` + bar (hijau saat 100%); kartu
    Kanban menampilkan `x/y` ringkas.
15. Toggle **Kalender** menampilkan bulan berjalan (mulai Senin). Navigasi
    bulan lewat panah / **Hari ini**; item bertenggat muncul di tanggalnya
    (maks 3 + "+N lagi"). Klik item membuka dialog detail. Item tanpa tenggat
    tidak tampil, dan filter status diabaikan seperti papan.
16. Di tampilan **Daftar**, centang pekerjaan (atau **Pilih semua di halaman
    ini**) untuk memunculkan bilah aksi massal. Pilih status lalu **Terapkan**
    untuk mengubah banyak item sekaligus (`completed_at` mengikuti aturan yang
    sama), atau **Hapus** untuk menghapus massal setelah konfirmasi. Pilihan
    otomatis dibersihkan saat filter, tampilan, atau halaman berubah, dan
    dibatasi maksimal 100 item per aksi. Aksi massal tidak tersedia di Papan
    dan Kalender.
17. Klik judul kartu (Daftar/Papan), item kalender, atau tombol **Detail**
    membuka dialog detail: status/prioritas, proyek, tenggat, deskripsi
    Markdown ter-render, checklist, tag, catatan terkait, dan **Riwayat**.
    Riwayat diambil dari endpoint JSON saat dialog dibuka (maks 20 entri
    terbaru, waktu Asia/Jakarta) dan menampilkan pembuatan, perubahan status,
    prioritas, tenggat, proyek, serta judul dalam bahasa Indonesia. Tombol
    **Edit pekerjaan** menutup detail dan membuka form edit.

### 14.4 Dashboard

1. Buka `/admin`.
2. Melihat sapaan + tanggal.
3. Statistik: catatan, pekerjaan, dikerjakan, terlambat.
4. Pekerjaan aktif (todo + in_progress, maks 5, urut tenggat).
5. Distribusi status dengan progress bar.
6. Catatan terbaru (maks 4).
7. Widget **1 Hari 1 Pengetahuan**: status hari ini, jumlah catatan hari ini,
   streak beruntun, dan CTA ke halaman catatan.
8. Klik **Lihat semua** → halaman terkait.
9. Kartu **Grafik aktivitas** menampilkan 7 atau 30 hari terakhir (toggle).
   Dua batang per hari: catatan dibuat dan pekerjaan selesai. Data dikirim
   server untuk 30 hari (hari kosong diisi nol) dan dihitung per tanggal zona
   waktu Asia/Jakarta: catatan dari `created_at` (tanpa yang terarsip),
   pekerjaan dari `completed_at`. Ringkasan jumlah catatan/selesai pada rentang
   tampil di header kartu.
10. Kartu **Ringkasan agenda** menampilkan pekerjaan belum selesai (`status != 'done'`)
    dengan tenggat hari ini dan minggu ini (Senin sampai Minggu) dalam zona
    waktu Asia/Jakarta. Kolom kiri memuat tenggat hari ini, kolom kanan memuat
    tenggat minggu ini lengkap dengan rentang tanggal Senin–Minggu. Tiap baris
    menampilkan judul (tautan ke daftar pekerjaan), badge prioritas, badge status,
    dan tanggal tenggat (disertai indikator jika terlambat). Kedua kolom memiliki
    empty state informatif jika tidak ada tenggat pada periode tersebut.
11. Kartu **Statistik pengetahuan** menampilkan catatan aktif per minggu untuk
    8 minggu terakhir (Senin–Minggu, zona Asia/Jakarta) sebagai grafik batang
    CSS, tag teratas (maks 8) beserta jumlah catatan aktif, total catatan aktif,
    dan rata-rata catatan per minggu pada rentang 8 minggu tersebut. Tag
    diagregasi di PHP dari kolom `tags`; catatan terarsip tidak dihitung.
    Setiap batang memiliki label teks dan `aria-label`; empty state muncul jika
    belum ada catatan pada rentang atau belum ada tag.

### 14.5 Proyek

1. Sidebar **Proyek** → `/admin/projects`.
2. Klik **Proyek baru** → dialog: nama, deskripsi, warna (8 swatch).
3. Kartu proyek menampilkan deskripsi, progress `done/total` + bar, dan
   tombol **Lihat pekerjaan** (membuka `/admin/work-items?project={id}`).
4. **Arsipkan** menyembunyikan proyek dari daftar aktif (tetap muncul di
   bagian **Diarsipkan** dan di picker dengan label `(arsip)`); **Kembalikan**
   membatalkan arsip.
5. **Hapus** meminta konfirmasi; pekerjaan di dalamnya tidak dihapus, hanya
   kehilangan label proyek.

### 14.6 Data & cadangan

1. Sidebar **Data** → `/admin/data`.
2. **Export JSON** mengunduh `my-workspace-YYYYMMDD-HHMMSS.json` berisi
   `format`, `version`, `exported_at`, `projects`, `notes`, dan `work_items`.
   Catatan membawa tag, pin, dan status arsip; pekerjaan membawa status,
   prioritas, tenggat, tag, `completed_at`, subtask, dan `project_key`.
3. Centang **Sertakan catatan terarsip** untuk ikut mengekspor catatan
   `deleted_at`; default hanya catatan aktif. Export tidak pernah memuat user,
   password, email, atau token.
4. **Unduh Markdown** membuat ZIP berisi satu file `.md` per catatan aktif
   (`# Judul`, metadata tag/pin, lalu isi Markdown).
5. **Import** menerima file JSON hasil export (maks 2 MB, ekstensi `.json`,
   `format`/`version` cocok, maks 500 proyek / 2000 catatan / 2000 pekerjaan,
   total maks 5000 item). **Pratinjau** memvalidasi dan menampilkan jumlah item
   baru vs dilewati sebelum menyimpan; **Simpan sekarang** baru menulis data.
6. Import tidak menimpa data. Proyek dilewati jika namanya sudah ada
   (case-insensitive); catatan dilewati jika `title` + `content` sama; pekerjaan
   dilewati jika `title` + tenggat + nama proyek sama. Proyek baru dibuat lebih
   dulu agar `project_key` pekerjaan tetap terpetakan. Semua penulisan import
   berjalan dalam satu transaksi.

### 14.7 Notifikasi in-app tenggat (PROD-05)

1. Ikon lonceng di topbar layout admin (`NotificationsDropdown`) menampilkan badge
   jumlah tenggat yang belum dibaca.
2. Endpoint `GET /admin/notifications` (maks 20 entri) menyaring pekerjaan belum
   selesai (`status != 'done'`) yang jatuh tempo kemarin atau sebelumnya (terlambat),
   hari ini, atau besok, dihitung dalam zona waktu `Asia/Jakarta`.
3. Notifikasi dikelompokkan ke kategori: Terlambat, Jatuh Tempo Hari Ini, dan Jatuh
   Tempo Besok, diurutkan paling mendesak (kategori urgensi, tanggal terawal, prioritas
   urgent->high->medium->low).
4. Status "sudah dibaca" disimpan di `localStorage` (`my_workspace_read_notifications`)
   dengan kunci `${id}:${dueDate}`. Tersedia tombol "Tandai dibaca" dan klik item
   langsung membuka daftar pekerjaan terfilter.

### 14.8 PWA & mode offline dasar (PROD-07)

1. Web app manifest di `/manifest.webmanifest` mendefinisikan nama "My Workspace",
   `start_url` `/admin`, mode `standalone`, warna tema `#4f46e5`, serta ikon 192x192
   dan 512x512 (termasuk maskable).
2. Service worker di `/sw.js` didaftarkan otomatis hanya pada mode production
   (`import.meta.env.PROD`).
3. Strategi caching:
   - Aset build Vite (`/build/assets/*`): cache-first.
   - Navigasi halaman HTML: network-first, tidak menyimpan HTML terautentikasi ke cache;
     jika jaringan putus, fallback menyajikan `/offline.html`.
   - Permintaan mutasi (POST/PUT/PATCH/DELETE) serta respons Inertia/JSON terautentikasi
     sama sekali tidak disimpan ke cache agar tidak merusak token CSRF, login, atau logout.
   - Cache lama dibersihkan saat versi `CACHE_NAME` diperbarui pada event `activate`.

---

### 14.9 Sumber berita (NEWS-01)

1. Sidebar **Sumber berita** → `/admin/news/sources`. Kartu menampilkan nama,
   URL feed, status aktif, jumlah artikel, dan aksi edit/hapus/nonaktifkan.
2. **Sumber baru** membuka dialog nama + URL feed RSS; jenis terkunci `rss`.
   Empty state menjelaskan cara menambah sumber (tanpa data palsu).
3. Validasi: nama maks 100, URL http/https maks 2048 dan unik, host bukan
   lokal/privat, maksimal 20 sumber. Simpan → redirect + flash sukses.
4. Toggle aktif memakai `router.patch`; hapus meminta konfirmasi dialog dan
   menghapus artikel terkait bersama sumbernya (FK cascade + hapus eksplisit).

---

### 14.10 Pengambilan RSS & dedupe (NEWS-02/03)

1. `php artisan news:fetch` mengantre `FetchNewsSource` untuk setiap sumber
   aktif; `--source=ID` membatasi ke satu sumber. Job gagal tidak menghentikan
   sumber lain.
2. `FeedFetcher` memakai `HostResolver`, menolak host/IP privat, `localhost`,
   metadata, dan redirect ke alamat tersebut (maksimal 3 redirect). Timeout
   koneksi 5 dtk, total 10 dtk, respons maksimal 2 MB, User-Agent tetap.
3. `FeedParser` membaca RSS 2.0/Atom dengan `LIBXML_NONET` (tanpa `LIBXML_NOENT`),
   membersihkan HTML pada judul/excerpt, membatasi 50 item, dan hanya menyimpan
   item dengan link http/https serta judul.
4. `NewsUrl::hash()` menormalkan URL (scheme/host lowercase, buang fragment dan
   pelacak seperti `utm_*`/`fbclid`) lalu `insertOrIgnore` pada `url_hash` unik.
   `last_fetched_at` hanya diperbarui saat pengambilan berhasil.

---

### 14.11 Seleksi berita harian (NEWS-05)

1. `php artisan news:select` memanggil `ArticleSelector`; `--dry-run` hanya
   menampilkan calon pilihan (judul, sumber, skor) tanpa menulis database.
2. Kandidat: `new`/`summarized`, sumber aktif, terbit ≤3 hari (fallback
   `created_at`), bukan `archived`/`selected`. Batas waktu Asia/Jakarta.
3. Skor = recency + bobot kata kunci judul/excerpt dari `config/news.php`;
   seri diurutkan `published_at` terbaru lalu `id`. Maksimal 3 dipilih,
   maksimal 2 per sumber bila sumber lain masih ada (jika tidak, batas dilonggarkan).
4. Simpan `status = selected`, `selected_date = hari ini (Asia/Jakarta)`.
   Idempoten: 3 terpilih hari ini → tidak berubah; 1–2 → dilengkapi; tidak
   memakai `AiProvider`. Dijadwalkan `dailyAt('00:30')` setelah `news:fetch`.

---

### 14.12 Widget berita & arsip (NEWS-06/07, DASH-09)

1. Dashboard menerima prop `newsHighlights` (`mode` + `articles`) dari
   `AdminController` via `NewsHighlights`. Urutan fallback: `today` →
   `latest_selected` → `recent` → `empty`. Tanpa AI; teks = `summary ?? excerpt`.
2. Widget **Berita teknologi** menampilkan maksimal 3 kartu: judul (tautan keluar
   aman), sumber, waktu terbit Asia/Jakarta, dan label mode yang jujur.
   Mode `empty` memberi CTA ke halaman Sumber berita.
3. Sidebar **Berita** → `/admin/news`: tab **Pilihan** (dikelompokkan per
   `selected_date`) dan **Semua** (tanpa arsip), filter sumber, paginasi 12.
4. Tidak ada tombol refresh manual yang memicu jaringan; tidak ada data dummy.

---

## 15. Rancangan fitur berikutnya (spesifikasi)

> Detail checklist dan ID ada di `FEATURES.md`. Bagian ini menjelaskan
> **bagaimana** membangunnya.

> Spesifikasi fitur selesai (NOTE-08..11, WORK-11..15, PROD-05, PROD-07, PROD-08) ada di `docs/specs-done.md`.

### 15.6 KNOW-01/02 — Kebiasaan & statistik (KNOW-01 & KNOW-02 selesai)

**Kebiasaan "1 Hari 1 Pengetahuan":** selesai (KNOW-01).

- Streak dihitung dari tanggal `notes.created_at` (zona waktu `Asia/Jakarta`).
- Satu hari dihitung sekali walau ada banyak catatan.
- Streak berakhir hari ini atau kemarin (grace 1 hari).
- Widget dashboard: "Hari ini sudah mencatat?" + streak + CTA.
- Implementasi awal tanpa tabel baru; jika butuh backfill/riwayat, tambah
  `daily_knowledge_logs (date unique, note_count, created_at)`.
- Logika ada di `AdminController::knowledgeHabit()`; prop `knowledge` berisi
  `has_note_today`, `notes_today`, `streak`, `timezone`.

**Statistik:** selesai (KNOW-02).

- Kartu **Statistik pengetahuan** di dashboard: catatan aktif per minggu untuk
  8 minggu terakhir (Senin–Minggu, zona Asia/Jakarta), tag teratas maks 8,
  total catatan aktif, dan rata-rata catatan per minggu pada rentang yang sama.
- Agregasi tag dilakukan di PHP dari kolom `tags` tanpa memuat konten catatan,
  sehingga kompatibel dengan PostgreSQL dan SQLite. Catatan terarsip tidak ikut.
- Grafik batang CSS/SVG tanpa library baru; setiap batang punya label teks dan
  `aria-label`; empty state jelas saat belum ada catatan atau tag.
- Logika ada di `AdminController::knowledgeStats()`; prop `knowledgeStats`.
- Pekerjaan selesai per minggu belum ditambahkan karena sudah tercakup grafik
  aktivitas DASH-08.

**Acceptance:** test dengan `Carbon::setTestNow` untuk streak/batas minggu lintas
bulan/tahun; zona waktu eksplisit; tidak ada data palsu.

### 15.7 NEWS-01…08 — Berita teknologi + AI

**Tujuan:** dashboard menampilkan 3 berita teknologi pilihan, diringkas AI.

**Data:**

```
news_sources
  id, name, url, type ('rss'|'api'), enabled, last_fetched_at, timestamps

news_articles
  id, news_source_id FK, title, url, url_hash unique,
  excerpt nullable, content nullable, published_at nullable,
  summary nullable, summary_generated_at nullable,
  status ('new'|'summarized'|'selected'|'archived'),
  selected_date date nullable, metadata jsonb, timestamps

ai_usages
  id, provider, model, purpose, input_tokens, output_tokens,
  cost_usd numeric, created_at
```

**Backend:**

- `php artisan news:fetch` → queue job per sumber → simpan artikel baru
  (dedupe `url_hash`).
- `php artisan news:summarize` → pilih kandidat, ringkas via provider AI.
- Scheduler di `routes/console.php` (harian).
- `App\Services\Ai\AiProvider` interface:
  `summarize(string $text): string`, `chat(array $messages): string`.
  Implementasi OpenAI/Anthropic/Null; pilih lewat `config/ai.php`.
- Gagal AI → artikel tetap ada, `summary` null, dashboard pakai excerpt.
- Pilih 3 berita: skor recency + relevansi topik (AI, software, security),
  simpan `selected_date = today`.
- Batas biaya & timeout; catat `ai_usages`.

**Frontend:**

- Widget dashboard "Berita teknologi" (3 kartu) + halaman arsip.
- Tombol refresh manual (rate-limited).
- Tampilkan sumber dan waktu terbit.

**Acceptance:** dedupe benar, `Http::fake` di test, dashboard tetap tampil saat
AI gagal, tidak ada panggilan AI di test tanpa fake, biaya tercatat.

**Out of scope:** personalisasi pembaca, newsletter, komentar.

**NEWS-05 (selesai):** command `news:select` dijadwalkan setelah `news:fetch`.
Kandidat: artikel `new`/`summarized` dari sumber aktif, terbit dalam 3 hari
terakhir, bukan `archived`. Skor = kebaruan + relevansi kata kunci pada
judul/excerpt; daftar kata kunci di `config/news.php` (dapat diubah). Maksimal
2 artikel per sumber. Pilih 3 teratas → `status = selected`,
`selected_date = today` (Asia/Jakarta). Idempoten: bila sudah ada 3 terpilih
hari ini tidak berubah kecuali `--force`; pemilihan hari lalu tidak diubah.
Test memakai `Carbon::setTestNow`.

**NEWS-06 + NEWS-07 (selesai):** widget "Berita teknologi" di dashboard
menampilkan 3 artikel terpilih hari ini: judul sebagai tautan keluar
(`rel="noopener noreferrer"`, hanya http/https), nama sumber, waktu terbit,
teks = `summary ?? excerpt ?? judul`. Halaman arsip `/admin/news` dengan
paginasi dan filter sumber. Tombol refresh manual (POST, throttle) mengantre
`news:fetch` lalu `news:select`. Fallback: tanpa artikel terpilih hari ini
tampilkan artikel terbaru; tanpa artikel sama sekali tampilkan empty state
yang menunjuk ke halaman Sumber berita. Kegagalan apa pun tidak boleh memecahkan
dashboard; tidak ada data palsu. NEWS-07 dicentang bersama bila acceptance
fallback terpenuhi.

### 15.8 AI-01…05 — Asisten & pencarian semantik

**Tujuan:** bertanya ke catatan sendiri dan menemukan catatan secara semantik.

**Data (PostgreSQL):**

```sql
CREATE EXTENSION IF NOT EXISTS vector;

note_embeddings
  id, note_id FK cascade, model, embedding vector(1536), timestamps
```

**Backend:**

- Job `EmbedNote` dipicu saat note dibuat/diubah; command backfill.
- `POST /admin/assistant` → embed pertanyaan → ambil top-k catatan
  (`embedding <=> query`) → prompt dengan kutipan → jawaban + `note_ids`.
- Fallback SQLite/test: lewati embedding, gunakan `whereLike`.
- Batas token, timeout, dan rate limit.

**Frontend:** halaman `/admin/assistant` atau panel; tampilkan jawaban + kartu
sumber yang bisa diklik.

**Acceptance:** jawaban menyebut sumber, tidak ada catatan yang bocor ke provider
tanpa konfigurasi, test memakai fake provider, fitur tidak mematahkan suite SQLite.

**Out of scope:** agent yang menulis ke database, tool calling.

**AI-01 selesai (abstraksi provider):** `config/ai.php` default `provider = null`;
`App\Services\Ai\AiProvider` dengan `summarize()`, `chat()`, `isAvailable()`;
`NullAiProvider` dan `OpenAiCompatibleProvider` (Http client, Bearer token,
timeout, retry 429/5xx); semua kegagalan jadi `AiUnavailableException` agar
pemanggil bisa fallback. Binding di `AiServiceProvider`, uji manual via
`php artisan ai:ping` (konfirmasi + token). Log hanya status/durasi; kunci API
tidak pernah di exception/log. Panduan: `docs/ai-setup.md`; ADR 0010. Belum
termasuk `ai_usages` (NEWS-08), embedding (AI-03), atau fitur yang memanggil AI.

### 15.9 AGT-01…10 — Multi-agent (control plane)

**Arsitektur:**

```
Laravel (control plane)                  Service eksternal (worker)
  - CRUD agent                             - menerima run
  - buat agent_run                         - menjalankan model/tools
  - dispatch job (HTTP)        ────────▶   - mengirim callback
  - terima callback bertanda tangan ◀────  - tidak punya akses DB langsung
  - review & approval
```

**Data:**

```
agents
  id, name, role, system_prompt, model, tools jsonb,
  enabled, timestamps

agent_runs
  id, work_item_id FK nullable, agent_id FK,
  status ('queued'|'running'|'waiting_approval'|'succeeded'|'failed'|'cancelled'),
  input text, output text nullable, error text nullable,
  prompt_tokens, completion_tokens, cost_usd,
  started_at, finished_at, timestamps

agent_approvals
  id, agent_run_id FK, status ('pending'|'approved'|'rejected'),
  note nullable, decided_at, timestamps

agent_artifacts
  id, agent_run_id FK, type ('diff'|'file'|'link'|'text'),
  name, content/path/url, metadata jsonb, timestamps
```

**Alur run:**

1. Dari pekerjaan, pilih agent → **Jalankan**.
2. Laravel membuat `agent_run` status `queued`.
3. Job `DispatchAgentRun` mengirim payload bertanda tangan ke service.
4. Service update `running`, lalu callback:
   `POST /api/agent-runs/{run}/callback` dengan HMAC.
5. Jika butuh persetujuan → `waiting_approval`; user approve/reject.
6. Selesai → `succeeded`/`failed`; output + artifact disimpan.
7. UI menampilkan timeline run dan hasil.

**Keamanan:** token per run, HMAC callback, allowlist, timeout, batas biaya,
tidak ada kredensial DB ke service, audit log.

**Acceptance:** run lifecycle teruji dengan fake HTTP, callback tidak sah ditolak,
pembatalan bekerja, biaya tercatat, UI tidak nge-block.

### 15.10 PROD-01/04 — Quick capture & pencarian global

**Quick capture:** `Ctrl/Cmd + K` membuka dialog; pilih catatan cepat /
pekerjaan cepat / navigasi. Simpan lewat endpoint yang sudah ada.

**Pencarian global:** `GET /admin/search?q=` mengembalikan
`{ notes: [...], workItems: [...] }`; awalnya `whereLike`, nanti PostgreSQL FTS.
Tampilkan hasil terkelompok + shortcut buka.

**Acceptance:** debounce, keyboard navigation, hasil kosong yang jelas, test
search lintas model.

**Status PROD-04:** selesai. `SearchController@index` memakai `whereLike`
case-insensitive untuk judul/isi catatan dan judul/deskripsi pekerjaan, maks 5
hasil per model. Command palette men-debounce 250ms, menampilkan grup
**Catatan** dan **Pekerjaan**, serta empty state yang menyebut kata kunci.
Test: tamu redirect, query kosong, pencarian lintas model + isi/deskripsi,
arsip dikecualikan, dan batas hasil (`tests/Feature/SearchTest.php`).

### 15.11 AUTH-11 — Bersihkan route Fortify tak terpakai (selesai)

Inventarisasi dulu dengan `php artisan route:list` dan konfigurasi Fortify.
Nonaktifkan/hapus hanya yang jelas tidak dipakai UI admin: registrasi, reset
password, verifikasi email, halaman settings starter kit, dan `/dashboard`.
Jangan merusak login admin di `/`, logout, serta halaman Keamanan. Test: rute
lama tidak lagi dapat diakses dan login/logout admin tetap berjalan. Hapus
known issue terkait di §19 setelah selesai.

### 15.12 UI-12 — Halaman error ramah (selesai)

Halaman 403/404/500/503 berbahasa Indonesia dengan tautan kembali, aktif saat
`APP_DEBUG=false`; mode debug tetap memakai halaman bawaan Laravel. Test untuk
404 sebagai tamu dan admin, lalu tambahkan ke suite e2e.

### 15.13 UI-10 — Audit aksesibilitas

Audit halaman utama dengan `@axe-core/playwright` sebagai dev dependency
(diperlukan untuk menemukan pelanggaran aksesibilitas otomatis di browser yang
tidak terlihat di test Pest). Perbaiki pelanggaran serius/kritis: label, nama
tombol, kontras, dan fokus; dokumentasikan sisa temuan. QA-07 dicentang bila
tes axe otomatis ikut ditambahkan ke suite e2e.

### 15.14 WORK-17 — Lampiran file pekerjaan

Simpan di disk privat (bukan `public`), unduh lewat route terautentikasi.
Validasi MIME/ekstensi/ukuran (mis. maks 10 MB) dan jumlah file per pekerjaan;
nama file acak di disk. File dihapus saat pekerjaan atau lampiran dihapus.
`db:backup` diperluas mencakup folder lampiran. Export/import JSON tidak
menyertakan file — catat ini di dokumentasi. Butuh migrasi dan verifikasi
PostgreSQL.

---

## 16. Workflow AI & berita (ringkas)

```
Scheduler harian
  → news:fetch
  → job per sumber (RSS/API)
  → dedupe url_hash
  → simpan news_articles (status new)
  → news:summarize
  → AI provider (timeout + retry terbatas)
  → summary + ai_usages
  → news:select (NEWS-05 selesai): skor kata kunci + recency
  → pilih 3 artikel (selected_date = today, tanpa AI)
  → dashboard query selected hari ini (NEWS-06/07 selesai)
  → fallback: pilihan terakhir → artikel terbaru → empty state (tanpa AI)
```

Aturan:

- Jangan memanggil API eksternal di test tanpa `Http::fake`.
- Jangan menampilkan berita dummy.
- Widget tidak boleh membuat halaman gagal jika layanan AI down.
- Simpan biaya dan jumlah token.
- Jadwal hanya berjalan bila scheduler aktif: `php artisan schedule:work`.
  Antrean hanya diproses bila queue worker berjalan; `composer dev` sudah
  menyertakan `queue:listen`. Untuk menjalankan sekali tanpa worker permanen:
  `php artisan queue:work --stop-when-empty`.
- NEWS-02/03 selesai: `news:fetch` mengantre job per sumber aktif; dedupe
  `url_hash` mencegah artikel ganda. Ringkasan di command akurat bila antrean
  `sync`; dengan worker async lihat log job. ADR 0011 mendokumentasikan batasan
  SSRF yang tersisa (DNS rebinding).
- NEWS-05 selesai: `news:select` harian pukul 00:30 (30 menit setelah
  `news:fetch`) memilih maksimal 3 artikel tanpa AI; idempoten per hari.
- NEWS-06/07 selesai: widget dashboard dan arsip `/admin/news` dengan urutan
  fallback `today → latest_selected → recent → empty`. Tidak memanggil AI;
  ringkasan AI (NEWS-04) masih ditunda.

---

## 17. Workflow multi-agent (produk)

```
User → Work Item → Pilih Agent → Run
  → Laravel simpan agent_run (queued)
  → DispatchAgentRun job (HTTP bertanda tangan)
  → Worker menjalankan agent
  → Callback status/output
  → waiting_approval (jika perlu)
  → User review → approve/reject
  → Artifact & output tersimpan
```

Aturan:

- Laravel = control plane; worker = eksekusi.
- Worker **tidak** mengakses database Laravel secara langsung.
- Semua callback diverifikasi HMAC.
- Setiap run punya batas waktu, biaya, dan bisa dibatalkan.
- Human-in-the-loop wajib untuk aksi yang mengubah file/data.

---

## 18. Kolaborasi antar coding agent

Karena proyek bisa dikerjakan beberapa agent, ikuti aturan ini.

### 18.1 Klaim pekerjaan
- Satu item `FEATURES.md` = satu agent pada satu waktu (sistem shift).
- Tandai `[~]` di `FEATURES.md` saat mulai; serah-terima lewat `HANDOFF.md`.
- Jangan mengerjakan item yang dependensinya belum selesai.

### 18.2 Commit
- Semua commit langsung ke `main`.
- Format: `feat(notes): add markdown detail page`; pekerjaan belum selesai:
  `wip(<ID>): ...`.
- Jenis: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `wip`.
- Satu commit per fitur selesai; jangan campur refactor besar.

### 18.3 File panas (rawan konflik)

Koordinasikan sebelum mengubah:

- `routes/web.php`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `resources/js/layouts/admin-layout.jsx`
- `app/Http/Controllers/AdminController.php`
- `resources/js/lib/date.js`, `resources/js/lib/work-item-meta.js`
- `tests/Pest.php`
- `FEATURES.md`, `AGENT_CONTEXT.md`

Aturan:

- Tambahkan route di blok yang sesuai; jangan reorder tanpa alasan.
- Jangan mengubah shared props tanpa mengecek semua halaman.
- Jangan mengganti helper bersama; tambah fungsi baru.
- Untuk helper test, gunakan nama unik atau pindahkan ke `tests/Pest.php`.

### 18.4 Migrasi

- Jangan pernah mengedit migrasi yang sudah jalan.
- Gunakan timestamp sekarang + 1 detik dari migrasi terakhir.
- Sertakan `down()`.
- Uji di SQLite (test) **dan** PostgreSQL (`migrate`).

### 18.5 Definition of Done

Sebuah item boleh dicentang jika:

- [ ] Fungsional sesuai acceptance criteria.
- [ ] UI bahasa Indonesia, responsif, dark mode.
- [ ] Validasi server + pesan error di UI.
- [ ] Middleware/auth benar.
- [ ] Test fitur (happy path, validasi, tamu, edge case).
- [ ] `vendor/bin/pint` lolos.
- [ ] `npx prettier --check` / `eslint` lolos untuk file terkait.
- [ ] `php artisan test` seluruh suite lolos.
- [ ] `npm run build` lolos.
- [ ] Migrasi diverifikasi di PostgreSQL.
- [ ] `FEATURES.md` diperbarui.
- [ ] Tidak ada data uji tertinggal (kecuali milik user).
- [ ] Tidak ada secret/API key di repo.

### 18.6 Handoff

Serah-terima memakai `HANDOFF.md` (lihat bagian *Lokasi kerja & shift*), maks ±10
baris, ditimpa setiap akhir shift. Isi: item, status, file utama, belum selesai,
berikutnya, test/build hijau.

### 18.7 Jika menemukan pekerjaan orang lain

- Jangan revert atau format ulang file mereka.
- Jika perlu mengubah baris yang sama, buat perubahan minimal dan jelaskan.
- Jika menemukan bug di luar scope, catat di `FEATURES.md` sebagai item baru;
  jangan perbaiki diam-diam dalam commit fitur lain.

---

## 19. Keputusan & known issues

| Topik | Keputusan | Catatan |
| --- | --- | --- |
| Stack | Laravel + Inertia + React | Tidak rewrite ke Node |
| Auth | Database + `is_admin` | AUTH-07/08/09/11 selesai; login admin satu-satunya alur |
| Dashboard | Data lokal nyata + kebiasaan + widget berita (skor, tanpa AI) | Ringkasan AI (NEWS-04) ditunda |
| Notes | Markdown + detail + preview + tautan pekerjaan | NOTE-08/09/10/11 selesai |
| Work Items | List + Kanban + Kalender | Drag mengubah status |
| Kalender | Bulanan berbasis tenggat | Navigasi di client |
| Projects | CRUD + arsip + progress | Hapus tidak menghapus pekerjaan |
| Subtasks | Nested payload + progress kartu | Tanpa endpoint terpisah |
| Notes | Detail `/admin/notes/{note}` | Update diarahkan ke detail |
| Agent | Service terpisah | Laravel control plane |
| Wayfinder | Tidak dipakai admin | URL string literal |
| Fortify | Dinonaktifkan (`ignoreRoutes`) | Paket/migrasi tetap ada; ADR 0012; 2FA admin = AUTH-12 |
| `/dashboard` | Tidak dipakai | Entry admin adalah `/` |
| Tests | SQLite in-memory | Verifikasi terpisah di PostgreSQL |
| Deployment | Pemakaian lokal pribadi | Tidak dideploy ke server publik; FND-09, NOTE-16, PROD-06, PROD-07a dibatalkan |
| Backup | `php artisan db:backup` via `pg_dump` | Harian lewat scheduler; panduan restore di `docs/backup-restore.md` |
| Bahasa | UI Indonesia, kode Inggris | Konsisten |

Known issues:

1. (Terselesaikan AUTH-11.) Route Fortify dan settings starter kit sudah
   dinonaktifkan; registrasi publik tidak lagi membuat user.
2. Helper test global bisa bentrok nama. Gunakan `adminUser()` dari
   `tests/Pest.php`; helper baru harus unik.
3. Detail pekerjaan memakai dialog, belum ada halaman detail terpisah.
4. `completed_at` dijaga controller, bukan constraint database.
5. Urutan kartu Kanban mengikuti tenggat, belum bisa diatur manual.
6. Streak dihitung di PHP dari seluruh `notes.created_at`; cukup untuk data
   personal, perlu query agregat jika jumlah catatan sangat besar.
7. Kalender memuat semua item bertenggat tanpa pagination; perlu dibatasi per
   rentang bulan jika jumlah item sudah sangat besar.
8. Backup harian hanya jalan saat komputer menyala dan scheduler aktif;
   tidak ada retry otomatis jika jadwal terlewat.
9. Halaman error 404 tidak memakai versi Inertia dari middleware, sehingga
   klik **Kembali ke Beranda** memicu 409 (reload penuh) sebelum menuju `/admin`.
   Ini mekanisme Inertia dan sengaja dikecualikan hanya di skenario e2e error.

---

## 20. Glossary

| Istilah | Arti |
| --- | --- |
| Catatan / Note | Dokumen Markdown dengan tag dan pin |
| Pekerjaan / Work Item | Tugas dengan status, prioritas, tenggat |
| Subtask | Checklist kecil di dalam pekerjaan |
| Backlog | Belum dijadwalkan |
| To do | Siap dikerjakan |
| Dikerjakan / in progress | Sedang berjalan |
| Selesai / done | Selesai, `completed_at` terisi |
| Terlambat / overdue | Tenggat lewat dan belum selesai |
| 1 Hari 1 Pengetahuan | Kebiasaan mencatat minimal satu pengetahuan per hari |
| Control plane | Laravel yang mengatur run agent, bukan mengeksekusi |
| Artifact | Hasil run agent (diff, file, link, teks) |

---

## 21. Cara memulai cepat untuk agent baru

### Awal shift (rutin, repo sudah siap)

```bash
# 1. Cek kondisi repo
git status
git log --oneline -5

# 2. Baca konteks (jangan baca seluruh dokumen)
cat HANDOFF.md
grep -n "\[~\]" FEATURES.md      # item yang sedang dikerjakan
# Lalu baca AGENT_CONTEXT.md bagian atas saja (sampai §0 TL;DR)
# dan bagian FEATURES.md "Antrean berikutnya".

# 3. Pastikan baseline hijau
bash scripts/check.sh

# 4. Lanjutkan item di HANDOFF.md / yang bertanda [~];
#    jika tidak ada, ambil item pertama di "Antrean berikutnya".
```

Jika baseline tidak hijau, **perbaiki dulu** sebelum menambah fitur, dan catat
apa yang diperbaiki di `HANDOFF.md`.

### Setup awal (hanya di mesin baru atau repo baru di-clone)

```bash
composer install
npm install
cp .env.example .env   # jika belum ada
php artisan key:generate
php artisan migrate
```

Jangan jalankan blok setup ini di awal shift biasa; hanya jika dependency
berubah atau environment belum ada.

---

> **My Workspace — a personal digital space that grows with my needs.**
