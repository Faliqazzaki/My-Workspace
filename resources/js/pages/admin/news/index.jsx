import { router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    Newspaper,
} from 'lucide-react';

import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
});

function formatDate(value) {
    if (!value) {
        return '-';
    }

    const date = new Date(`${value}T00:00:00+07:00`);

    return Number.isNaN(date.getTime()) ? value : dateFormatter.format(date);
}

function formatTime(value) {
    if (!value) {
        return 'Waktu terbit tidak tersedia';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? 'Waktu terbit tidak tersedia'
        : timeFormatter.format(date);
}

function safeUrl(url) {
    try {
        return ['http:', 'https:'].includes(new URL(url).protocol);
    } catch {
        return false;
    }
}

function ArticleCard({ article }) {
    const text = article.summary || article.excerpt || article.title;
    const source = article.news_source?.name ?? '-';
    const safe = safeUrl(article.url);

    return (
        <article className="rounded-xl border bg-card p-4 shadow-xs transition-colors hover:border-indigo-500/40">
            <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                {safe ? (
                    <a
                        href={article.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-sm leading-snug font-semibold outline-none hover:text-indigo-600 focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-indigo-400"
                    >
                        {article.title}
                        <ExternalLink className="ml-1 inline size-3" />
                    </a>
                ) : (
                    <h3 className="text-sm leading-snug font-semibold">
                        {article.title}
                    </h3>
                )}
                <span className="shrink-0 rounded-full bg-muted px-2 py-0.5 text-[10px] font-medium text-muted-foreground">
                    {article.status}
                </span>
            </div>

            <p className="mt-2 line-clamp-3 text-xs leading-relaxed text-muted-foreground">
                {text}
            </p>

            <p className="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-muted-foreground">
                <span className="font-medium text-foreground">{source}</span>
                <span aria-hidden="true">·</span>
                <time dateTime={article.published_at ?? undefined}>
                    {formatTime(article.published_at)}
                </time>
                {article.selected_date && (
                    <>
                        <span aria-hidden="true">·</span>
                        <span>Dipilih {formatDate(article.selected_date)}</span>
                    </>
                )}
            </p>
        </article>
    );
}

export default function NewsArchive({
    articles = {},
    tab = 'selected',
    source = 0,
    sources = [],
}) {
    const items = articles.data ?? [];
    const groups = {};

    if (tab === 'selected') {
        items.forEach((article) => {
            const key = article.selected_date ?? 'tanpa-tanggal';

            groups[key] = [...(groups[key] ?? []), article];
        });
    }

    const go = (nextTab, nextSource) => {
        router.get(
            '/admin/news',
            { tab: nextTab, source: nextSource },
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <AdminLayout title="Berita">
            <div className="mb-6">
                <h1 className="flex items-center gap-2.5 text-2xl font-bold tracking-tight">
                    <span>Berita</span>
                    <span className="rounded-full bg-indigo-500/10 px-2.5 py-0.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                        {articles.total ?? 0}
                    </span>
                </h1>
                <p className="mt-1 text-sm text-muted-foreground">
                    Arsip artikel yang diambil dari sumber RSS aktif.
                </p>
            </div>

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div
                    className="inline-flex rounded-lg border bg-card p-0.5"
                    role="group"
                    aria-label="Tab arsip berita"
                >
                    <button
                        type="button"
                        aria-pressed={tab === 'selected'}
                        onClick={() => go('selected', source)}
                        className={`rounded-md px-3 py-1.5 text-xs font-medium transition-colors ${
                            tab === 'selected'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        Pilihan
                    </button>
                    <button
                        type="button"
                        aria-pressed={tab === 'all'}
                        onClick={() => go('all', source)}
                        className={`rounded-md px-3 py-1.5 text-xs font-medium transition-colors ${
                            tab === 'all'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        Semua
                    </button>
                </div>

                <label className="flex items-center gap-2 text-xs text-muted-foreground">
                    Sumber
                    <select
                        value={source}
                        onChange={(event) =>
                            go(tab, Number(event.target.value))
                        }
                        className="h-9 rounded-md border bg-background px-2 text-xs text-foreground outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    >
                        <option value={0}>Semua sumber</option>
                        {sources.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.name}
                            </option>
                        ))}
                    </select>
                </label>
            </div>

            {items.length === 0 ? (
                <div className="flex min-h-[36vh] flex-col items-center justify-center rounded-2xl border border-dashed bg-card/50 p-10 text-center">
                    <span className="flex size-14 items-center justify-center rounded-2xl bg-indigo-500/10 text-indigo-500">
                        <Newspaper className="size-7" />
                    </span>
                    <h2 className="mt-5 text-lg font-semibold tracking-tight">
                        Belum ada artikel
                    </h2>
                    <p className="mt-2 max-w-sm text-sm leading-relaxed text-muted-foreground">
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
                    <a
                        href="/admin/news/sources"
                        className="mt-5 text-xs font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400"
                    >
                        Buka Sumber berita
                    </a>
                </div>
            ) : tab === 'selected' ? (
                <div className="space-y-7">
                    {Object.entries(groups).map(([date, group]) => (
                        <section key={date}>
                            <h2 className="mb-3 text-sm font-semibold text-muted-foreground">
                                {formatDate(date)}
                            </h2>
                            <div className="grid gap-3 lg:grid-cols-2">
                                {group.map((article) => (
                                    <ArticleCard
                                        key={article.id}
                                        article={article}
                                    />
                                ))}
                            </div>
                        </section>
                    ))}
                </div>
            ) : (
                <div className="grid gap-3 lg:grid-cols-2">
                    {items.map((article) => (
                        <ArticleCard key={article.id} article={article} />
                    ))}
                </div>
            )}

            {(articles.last_page ?? 1) > 1 && (
                <div className="mt-8 flex items-center justify-between gap-3 rounded-xl border bg-card/50 px-4 py-3">
                    <p className="text-xs text-muted-foreground">
                        Menampilkan{' '}
                        <span className="font-medium text-foreground">
                            {articles.from}–{articles.to}
                        </span>{' '}
                        dari{' '}
                        <span className="font-medium text-foreground">
                            {articles.total}
                        </span>{' '}
                        artikel
                    </p>
                    <div className="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="gap-1.5"
                            disabled={!articles.prev_page_url}
                            onClick={() =>
                                articles.prev_page_url &&
                                router.get(
                                    articles.prev_page_url,
                                    {},
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                    },
                                )
                            }
                        >
                            <ChevronLeft className="size-4" />
                            <span>Sebelumnya</span>
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="gap-1.5"
                            disabled={!articles.next_page_url}
                            onClick={() =>
                                articles.next_page_url &&
                                router.get(
                                    articles.next_page_url,
                                    {},
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                    },
                                )
                            }
                        >
                            <span>Berikutnya</span>
                            <ChevronRight className="size-4" />
                        </Button>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
