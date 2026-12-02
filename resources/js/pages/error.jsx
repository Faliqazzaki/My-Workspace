import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Home, TriangleAlert } from 'lucide-react';

const copy = {
    403: {
        title: 'Akses ditolak',
        message: 'Anda tidak memiliki izin untuk membuka halaman ini.',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        message: 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.',
    },
    419: {
        title: 'Sesi berakhir',
        message:
            'Sesi Anda sudah berakhir. Silakan masuk kembali untuk melanjutkan.',
    },
    429: {
        title: 'Terlalu banyak permintaan',
        message: 'Permintaan terlalu sering. Tunggu sebentar lalu coba lagi.',
    },
    500: {
        title: 'Ada masalah pada aplikasi',
        message:
            'Terjadi gangguan saat memproses permintaan. Silakan coba lagi.',
    },
    503: {
        title: 'Aplikasi sedang tidak tersedia',
        message:
            'Saat ini aplikasi sedang dalam pemeliharaan. Coba lagi nanti.',
    },
};

export default function ErrorPage({ status = 404, homeUrl = '/' }) {
    const code = Number(status);
    const content = copy[code] ?? copy[500];

    return (
        <>
            <Head title={content.title} />

            <main className="flex min-h-dvh items-center justify-center bg-muted/30 px-4 py-10 text-foreground">
                <section className="w-full max-w-lg rounded-2xl border bg-card p-7 text-center shadow-sm sm:p-10">
                    <span className="mx-auto flex size-14 items-center justify-center rounded-2xl bg-indigo-500/10 text-indigo-500">
                        <TriangleAlert className="size-7" />
                    </span>

                    <p className="mt-6 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                        Kesalahan {code}
                    </p>
                    <h1 className="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                        {content.title}
                    </h1>
                    <p className="mx-auto mt-3 max-w-sm text-sm leading-relaxed text-muted-foreground">
                        {content.message}
                    </p>

                    <div className="mt-7 flex flex-col justify-center gap-2 sm:flex-row">
                        <Link
                            href={homeUrl}
                            className="inline-flex h-10 items-center justify-center gap-2 rounded-md bg-neutral-900 px-4 text-sm font-medium text-white shadow-sm transition-all hover:bg-neutral-800 active:scale-[0.98] dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-100"
                        >
                            <Home className="size-4" />
                            Kembali ke Beranda
                        </Link>
                        <button
                            type="button"
                            onClick={() => window.history.back()}
                            className="inline-flex h-10 items-center justify-center gap-2 rounded-md border bg-background px-4 text-sm font-medium shadow-xs transition-colors hover:bg-muted"
                        >
                            <ArrowLeft className="size-4" />
                            Kembali
                        </button>
                    </div>
                </section>
            </main>
        </>
    );
}
