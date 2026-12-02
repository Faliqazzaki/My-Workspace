# 0012 — Nonaktifkan Fortify untuk pemakaian lokal satu admin

## Konteks
Aplikasi dipakai secara lokal oleh satu admin. Alur login memakai
`AdminAuthController` di `/`, `POST /masuk`, dan `POST /keluar`. Fortify dari
starter kit masih mendaftarkan `/login`, `/register`, reset password, verifikasi
email, two-factor, `/settings/*`, dan `/dashboard`, tetapi tidak terhubung ke UI
admin dan registrasinya bisa membuat user yang tidak bisa masuk `/admin`.

## Keputusan
`config/fortify.php` mengosongkan `features`, dan `FortifyServiceProvider`
memanggil `Fortify::ignoreRoutes()` sehingga tidak ada rute Fortify yang
terdaftar. `/dashboard` dan `routes/settings.php` dihapus, beserta controller
`Settings/*` dan halaman React starter kit yang tidak lagi dirujuk. Tidak ada
rute `/login` pengganti karena setelah penghapusan test starter kit tidak ada
kode yang memanggil `route('login')`.

## Konsekuensi
- `GET/POST /register` dan rute Fortify lainnya mengembalikan 404; tidak ada
  user baru yang bisa dibuat lewat web.
- Login/logout admin, throttle `10,1`, remember me, dan `/admin/password`
  tidak berubah.
- Shared props `auth.user` tetap ada di `HandleInertiaRequests` untuk
  kompatibilitas, tetapi UI admin memakai prop `admin`.
- Kolom `two_factor_*` dan tabel bawaan tetap ada (tanpa migrasi baru).
- 2FA admin tetap item terpisah (AUTH-12), bukan pengecualian di sini.

## Opsi yang ditolak
- Menghapus paket Fortify/migrasi: berisiko dan di luar kebutuhan.
- Membiarkan `/login` sebagai redirect: tidak ada pemanggil lagi, jadi
  menambah permukaan rute tanpa manfaat.

## Status
Diterima (AUTH-11).
