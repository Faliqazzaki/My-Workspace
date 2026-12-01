import { Link } from '@inertiajs/react';
import { ArrowRight, ExternalLink, Newspaper } from 'lucide-react';

const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
});

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

function isSafeUrl(url) {
    try {
        return ['http:', 'https:'].includes(new URL(url).protocol);
    } catch {
        return false;
    }
}

function publishedLabel(value) {
    if (!value) {
        return 'Waktu terbit tidak tersedia';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? 'Waktu terbit tidak tersedia'
        : timeFormatter.format(date);
}

function modeLabel(highlights) {
    if (highlights.mode === 'today') {
        return 'Pilihan hari ini';
    }

    if (highlights.mode === 'latest_selected' && highlights.date) {
        const date = new Date(`${highlights.date}T00:00:00+07:00`);

        return `Pilihan terakhir (${
            Number.isNaN(date.getTime())
                ? highlights.date
                : dateFormatter.format(date)
        })`;
    }

    if (highlights.mode === 'recent') {
        return 'Berita terbaru, belum dipilih';
    }

    return 'Belum ada berita';
}

export default function NewsHighlights({ newsHighlights = {} }) {
    const articles = newsHighlights.articles ?? [];

    return (
        <section className="mt-4 rounded-xl border bg-card shadow-sm">
            <div className="flex flex-col gap-3 border-b px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div>
                    <h2 className="flex items-center gap-1.5 text-sm font-semibold">
                        <Newspaper className="size-4 text-indigo-500" />
                        Berita teknologi
                    </h2>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {modeLabel(newsHighlights)}
                    </p>
                </div>

                <Link
                    href="/admin/news"
                    className="flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400"
                >
                    Lihat arsip
                    <ArrowRight className="size-3.5" />
                </Link>
            </div>

            {articles.length === 0 ? (
                <div className="p-4 sm:p-5">
                    <div className="rounded-lg border border-dashed p-5 text-center">
                        <p className="text-sm font-medium">Belum ada berita</p>
                        <p className="mx-auto mt-1 max-w-md text-xs leading-relaxed text-muted-foreground">
                            Tambahkan sumber RSS aktif, lalu jalankan
                            <code className="mx-1 rounded bg-muted px-1 py-0.5">
                                news:fetch
                            </code>
                            dan
                            <code className="mx-1 rounded bg-muted px-1 py-0.5">
                                news:select
                            </code>
                            .
                        </p>
                        <Link
                            href="/admin/news/sources"
                            className="mt-3 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400"
                        >
                            Buka Sumber berita
                            <ArrowRight className="size-3.5" />
                        </Link>
                    </div>
                </div>
            ) : (
                <div className="grid gap-3 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3">
                    {articles.map((article) => {
                        const safe = isSafeUrl(article.url);
                        const content = (
                            <>
                                <h3 className="line-clamp-2 text-sm leading-snug font-semibold">
                                    {article.title}
                                </h3>
                                <p className="mt-2 line-clamp-3 text-xs leading-relaxed text-muted-foreground">
                                    {article.text}
                                </p>
                                <p className="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-muted-foreground">
                                    <span className="font-medium text-foreground">
                                        {article.source}
                                    </span>
                                    <span aria-hidden="true">·</span>
                                    <time
                                        dateTime={
                                            article.published_at ?? undefined
                                        }
                                    >
                                        {publishedLabel(article.published_at)}
                                    </time>
                                </p>
                            </>
                        );

                        return (
                            <article
                                key={article.id}
                                className="flex flex-col rounded-lg border bg-background/60 p-3 transition-colors hover:border-indigo-500/40"
                            >
                                {safe ? (
                                    <a
                                        href={article.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="flex flex-1 flex-col outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                    >
                                        {content}
                                        <span className="mt-2 inline-flex items-center gap-1 text-[11px] font-medium text-indigo-600 dark:text-indigo-400">
                                            Baca artikel
                                            <ExternalLink className="size-3" />
                                        </span>
                                    </a>
                                ) : (
                                    <div className="flex flex-1 flex-col">
                                        {content}
                                    </div>
                                )}
                            </article>
                        );
                    })}
                </div>
            )}
        </section>
    );
}
