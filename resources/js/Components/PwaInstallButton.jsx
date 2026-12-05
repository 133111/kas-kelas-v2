import React from 'react';
import {
    Download,
    Share,
    SquarePlus,
    CheckCircle2,
    MoreVertical,
    X,
} from 'lucide-react';
import { usePwaInstall } from '@/hooks/usePwaInstall';

export default function PwaInstallButton({ className = '' }) {
    const {
        hasNativePrompt,
        isInstalled,
        isIos,
        isPrompting,
        showInstallGuide,
        setShowInstallGuide,
        triggerInstall,
    } = usePwaInstall();

    if (isInstalled) {
        return (
            <div className={`inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 text-xs font-bold ${className}`}>
                <CheckCircle2 className="w-4 h-4 shrink-0" />
                <span>Ikon aplikasi sudah terpasang & berjalan via browser</span>
            </div>
        );
    }

    return (
        <div className={`space-y-3 ${className}`}>
            <button
                type="button"
                onClick={triggerInstall}
                disabled={isPrompting}
                className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-gradient-to-r from-accent-teal to-teal-600 hover:from-teal-500 hover:to-teal-700 text-white font-extrabold text-sm shadow-md shadow-accent-teal/20 transition-all active:scale-95 disabled:opacity-60"
            >
                <Download className="w-4 h-4" />
                <span>
                    {isPrompting
                        ? 'Memproses...'
                        : hasNativePrompt
                            ? 'Install Aplikasi Kas Kelas'
                            : 'Pasang di HP (Ikon App)'}
                </span>
            </button>

            {showInstallGuide && (
                <div className="p-4 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-gray-200 space-y-2 relative max-w-md">
                    <div className="flex items-start justify-between gap-2">
                        <p className="text-xs font-extrabold text-accent-indigo uppercase tracking-wider">
                            {isIos
                                ? 'Cara Pasang di iPhone / iPad (Safari)'
                                : 'Cara Pasang di HP (Chrome / Browser)'}
                        </p>
                        <button
                            type="button"
                            onClick={() => setShowInstallGuide(false)}
                            className="text-gray-400 hover:text-gray-100 p-0.5 rounded"
                            aria-label="Tutup panduan instalasi"
                        >
                            <X className="w-4 h-4" />
                        </button>
                    </div>

                    {isIos ? (
                        <div className="text-xs text-gray-300 space-y-2 leading-relaxed">
                            <div className="flex flex-wrap items-center gap-1.5">
                                <span>1. Ketuk tombol</span>
                                <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-dark-card border border-dark-border font-bold text-gray-100">
                                    <Share className="w-3 h-3 text-accent-indigo" />
                                    Share
                                </span>
                                <span>di Safari.</span>
                            </div>
                            <div className="flex flex-wrap items-center gap-1.5">
                                <span>2. Pilih</span>
                                <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-dark-card border border-dark-border font-bold text-gray-100">
                                    <SquarePlus className="w-3 h-3 text-accent-teal" />
                                    Add to Home Screen
                                </span>
                                <span>lalu ketuk Add.</span>
                            </div>
                            <p className="text-[11px] text-gray-400">
                                Ikon logo Kas Kelas akan muncul di layar utama & pencarian HP, dan saat dibuka langsung berjalan di Safari browser.
                            </p>
                        </div>
                    ) : (
                        <div className="text-xs text-gray-300 space-y-2 leading-relaxed">
                            <div className="flex flex-wrap items-center gap-1.5">
                                <span>1. Buka menu browser</span>
                                <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-dark-card border border-dark-border font-bold text-gray-100">
                                    <MoreVertical className="w-3 h-3 text-accent-indigo" />
                                    Titik Tiga
                                </span>
                                <span>di pojok kanan atas Chrome.</span>
                            </div>
                            <div className="flex flex-wrap items-center gap-1.5">
                                <span>2. Pilih</span>
                                <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-dark-card border border-dark-border font-bold text-gray-100">
                                    Tambahkan ke layar utama / Install app
                                </span>
                                <span>lalu konfirmasi Install.</span>
                            </div>
                            <p className="text-[11px] text-gray-400">
                                Aplikasi akan terpasang dengan logo Kas Kelas di daftar aplikasi & pencarian HP, namun tetap me-request langsung ke browser saat dibuka.
                            </p>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
