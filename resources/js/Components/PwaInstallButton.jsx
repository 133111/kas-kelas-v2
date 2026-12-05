import React from 'react';
import { Download, Share, SquarePlus, CheckCircle2, Smartphone, X } from 'lucide-react';
import { usePwaInstall } from '@/hooks/usePwaInstall';

export default function PwaInstallButton({ className = '' }) {
    const {
        canInstall,
        isInstalled,
        isIos,
        isPrompting,
        showIosInstructions,
        setShowIosInstructions,
        triggerInstall,
    } = usePwaInstall();

    if (isInstalled) {
        return (
            <div className={`inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 text-xs font-bold ${className}`}>
                <CheckCircle2 className="w-4 h-4 shrink-0" />
                <span>Aplikasi sudah terinstal di perangkat ini</span>
            </div>
        );
    }

    if (!canInstall) {
        return (
            <div className={`inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-gray-400 text-xs font-semibold ${className}`}>
                <Smartphone className="w-4 h-4 shrink-0" />
                <span>Instalasi tersedia otomatis pada browser/perangkat yang mendukung PWA</span>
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
                <span>{isPrompting ? 'Memproses...' : 'Klik untuk Install'}</span>
            </button>

            {isIos && showIosInstructions && (
                <div className="p-4 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-gray-200 space-y-2 relative">
                    <div className="flex items-start justify-between gap-2">
                        <p className="text-xs font-extrabold text-accent-indigo uppercase tracking-wider">
                            Cara Install di iPhone / iPad (iOS)
                        </p>
                        <button
                            type="button"
                            onClick={() => setShowIosInstructions(false)}
                            className="text-gray-400 hover:text-gray-100 p-0.5 rounded"
                            aria-label="Tutup instruksi iOS"
                        >
                            <X className="w-4 h-4" />
                        </button>
                    </div>
                    <div className="text-xs text-gray-300 space-y-2 leading-relaxed">
                        <div className="flex flex-wrap items-center gap-1.5">
                            <span>1. Ketuk tombol</span>
                            <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-dark-card border border-dark-border font-bold text-gray-100">
                                <Share className="w-3 h-3 text-accent-indigo" />
                                Share
                            </span>
                            <span>di bilah Safari.</span>
                        </div>
                        <div className="flex flex-wrap items-center gap-1.5">
                            <span>2. Pilih</span>
                            <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-dark-card border border-dark-border font-bold text-gray-100">
                                <SquarePlus className="w-3 h-3 text-accent-teal" />
                                Add to Home Screen
                            </span>
                            <span>lalu ketuk Add.</span>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
