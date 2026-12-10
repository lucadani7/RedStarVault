import { Link, router } from '@inertiajs/react';
import { ReactNode } from 'react';
import { SupportedLocale } from '@/types/vault';

interface VaultLayoutProps {
    locale: SupportedLocale;
    supportedLocales: Record<SupportedLocale, string>;
    children: ReactNode;
}

export default function VaultLayout({
    locale,
    supportedLocales,
    children,
}: VaultLayoutProps) {
    const handleLocaleChange = (newLocale: string) => {
        const currentPath = window.location.pathname;
        const segments = currentPath.split('/').filter(Boolean);

        if (segments.length > 0 && segments[0] in supportedLocales) {
            segments[0] = newLocale;
        } else {
            segments.unshift(newLocale);
        }

        localStorage.setItem('rsv_preferred_locale', newLocale);
        router.visit('/' + segments.join('/'));
    };

    return (
        <div className="min-h-screen bg-neutral-950 text-neutral-200 font-mono flex flex-col">
            {/* Top Terminal Header */}
            <header className="border-b border-red-950/80 bg-neutral-950/90 backdrop-blur sticky top-0 z-30">
                <div className="max-w-5xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-4">
                    <Link
                        href={`/${locale}`}
                        className="flex items-center gap-3 group"
                    >
                        <span className="inline-block w-2.5 h-2.5 bg-red-600 rounded-full group-hover:animate-ping" />
                        <span className="text-sm sm:text-base font-bold tracking-widest text-white">
                            RED<span className="text-red-500">STAR</span>VAULT
                        </span>
                        <span className="hidden md:inline-block text-[11px] text-neutral-500 border border-neutral-800 px-2 py-0.5 rounded">
                            PUBLIC ARCHIVE // NO AUTH
                        </span>
                    </Link>

                    <div className="flex items-center gap-3">
                        <label
                            htmlFor="locale-switcher"
                            className="hidden sm:inline text-xs text-neutral-500 uppercase"
                        >
                            Lang:
                        </label>
                        <select
                            id="locale-switcher"
                            value={locale}
                            onChange={(e) => handleLocaleChange(e.target.value)}
                            className="bg-neutral-900 border border-neutral-800 hover:border-red-800 text-xs text-neutral-200 rounded px-2.5 py-1.5 focus:outline-none focus:border-red-600 cursor-pointer"
                        >
                            {Object.entries(supportedLocales).map(([code, label]) => (
                                <option key={code} value={code}>
                                    [{code}] {label}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>
            </header>

            {/* Main Content */}
            <main className="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12">
                {children}
            </main>

            {/* Footer */}
            <footer className="border-t border-neutral-900 py-6 text-center text-xs text-neutral-600">
                <div className="max-w-5xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <span>RSV-OS // DECLASSIFIED SPECULATIVE FICTION ARCHIVE</span>
                    <span>13 LANGUAGES // OPEN ACCESS</span>
                </div>
            </footer>
        </div>
    );
}