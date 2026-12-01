import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ClipboardList,
    Database,
    FolderKanban,
    Home,
    Keyboard,
    LogOut,
    Menu,
    Newspaper,
    NotebookPen,
    Search,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';

import CommandPalette from '@/components/command-palette';
import KeyboardShortcuts from '@/components/keyboard-shortcuts';
import NotificationsDropdown from '@/components/notifications-dropdown';
import ThemeToggle from '@/components/theme-toggle';
import { FlashToasts } from '@/components/toast';
import { Button } from '@/components/ui/button';
import WorkspaceLogo from '@/components/workspace-logo';
import { cn } from '@/lib/utils';

const navigation = [
    { label: 'Beranda', href: '/admin', icon: Home },
    { label: 'Catatan', href: '/admin/notes', icon: NotebookPen },
    { label: 'Pekerjaan', href: '/admin/work-items', icon: ClipboardList },
    { label: 'Proyek', href: '/admin/projects', icon: FolderKanban },
    { label: 'Berita', href: '/admin/news', icon: Newspaper },
    {
        label: 'Sumber berita',
        href: '/admin/news/sources',
        icon: Newspaper,
    },
    { label: 'Data', href: '/admin/data', icon: Database },
    { label: 'Keamanan', href: '/admin/password', icon: ShieldCheck },
];

export default function AdminLayout({ title = 'Beranda', children }) {
    const { url, props } = usePage();
    const { admin } = props;
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [paletteOpen, setPaletteOpen] = useState(false);
    const [shortcutsOpen, setShortcutsOpen] = useState(false);

    const openPalette = useCallback(() => setPaletteOpen(true), []);

    const username = admin?.username ?? 'my-workspace';
    const shortcutLabel =
        typeof navigator !== 'undefined' &&
        /Mac|iPhone|iPad/.test(navigator.platform)
            ? '⌘ K'
            : 'Ctrl K';

    useEffect(() => {
        const handleShortcut = (event) => {
            if (
                (event.metaKey || event.ctrlKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                setPaletteOpen((current) => {
                    if (
                        !current &&
                        document.querySelector(
                            '[role="dialog"][data-state="open"]',
                        )
                    ) {
                        return current;
                    }

                    return !current;
                });
            }
        };

        window.addEventListener('keydown', handleShortcut);

        return () => window.removeEventListener('keydown', handleShortcut);
    }, []);

    const logout = () => {
        router.post('/keluar');
    };

    // Beberapa rute bersarang (mis. /admin/news/sources) juga cocok dengan
    // induknya (/admin/news). Pilih rute paling spesifik agar hanya satu menu
    // yang aktif.
    const activeHref =
        navigation
            .filter(({ href }) => {
                if (href === '/admin') {
                    return url === '/admin' || url.startsWith('/admin?');
                }

                return (
                    url === href ||
                    url.startsWith(`${href}?`) ||
                    url.startsWith(`${href}/`)
                );
            })
            .sort((a, b) => b.href.length - a.href.length)[0]?.href ?? null;

    const isActive = (href) => activeHref === href;

    return (
        <>
            <FlashToasts />
            <Head title={title} />

            <div className="flex h-dvh overflow-hidden bg-muted/30 text-foreground">
                {sidebarOpen && (
                    <button
                        type="button"
                        aria-label="Tutup sidebar"
                        onClick={() => setSidebarOpen(false)}
                        className="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm lg:hidden"
                    />
                )}

                <aside
                    className={cn(
                        'fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r bg-card transition-transform duration-200 ease-out lg:static lg:translate-x-0',
                        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
                    )}
                >
                    <div className="flex h-16 shrink-0 items-center justify-between border-b px-5">
                        <WorkspaceLogo />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="lg:hidden"
                            aria-label="Tutup sidebar"
                            onClick={() => setSidebarOpen(false)}
                        >
                            <X className="size-4" />
                        </Button>
                    </div>

                    <nav className="flex-1 space-y-1 overflow-y-auto p-4">
                        <p className="px-3 pb-2 text-xs font-medium tracking-wider text-muted-foreground uppercase">
                            Menu
                        </p>

                        {navigation.map((item) => {
                            const Icon = item.icon;
                            const active = isActive(item.href);

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    onClick={() => setSidebarOpen(false)}
                                    className={cn(
                                        'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                        active
                                            ? 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400'
                                            : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                                    )}
                                >
                                    <Icon className="size-4" />
                                    {item.label}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="border-t p-4">
                        <div className="flex items-center gap-3">
                            <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-fuchsia-500 text-xs font-semibold text-white">
                                MW
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">
                                    {username}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Administrator
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label="Keluar"
                                title="Keluar"
                                onClick={logout}
                            >
                                <LogOut className="size-4" />
                            </Button>
                        </div>
                    </div>
                </aside>

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="flex h-16 shrink-0 items-center justify-between gap-3 border-b bg-card px-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="lg:hidden"
                                aria-label="Buka sidebar"
                                onClick={() => setSidebarOpen(true)}
                            >
                                <Menu className="size-4" />
                            </Button>

                            <div>
                                <p className="text-xs text-muted-foreground">
                                    Admin
                                </p>
                                <p className="text-sm font-medium">{title}</p>
                            </div>
                        </div>

                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setPaletteOpen(true)}
                                className="hidden gap-2 text-muted-foreground sm:inline-flex"
                                aria-label="Buka command palette"
                            >
                                <Search className="size-4" />
                                <span>Cari…</span>
                                <kbd className="rounded border bg-muted px-1.5 py-0.5 font-mono text-[10px]">
                                    {shortcutLabel}
                                </kbd>
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                onClick={() => setPaletteOpen(true)}
                                className="sm:hidden"
                                aria-label="Buka command palette"
                            >
                                <Search className="size-4" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                onClick={() => setShortcutsOpen(true)}
                                className="hidden sm:inline-flex"
                                aria-label="Bantuan shortcut keyboard"
                                title="Shortcut keyboard (?)"
                            >
                                <Keyboard className="size-4" />
                            </Button>
                            <NotificationsDropdown />
                            <ThemeToggle />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={logout}
                                className="hidden sm:inline-flex"
                            >
                                <LogOut className="size-4" />
                                Keluar
                            </Button>
                        </div>
                    </header>

                    <main className="flex-1 overflow-y-auto p-4 sm:p-6">
                        {children}
                    </main>
                </div>
            </div>

            <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} />
            <KeyboardShortcuts
                open={shortcutsOpen}
                onOpenChange={setShortcutsOpen}
                onOpenPalette={openPalette}
            />
        </>
    );
}
