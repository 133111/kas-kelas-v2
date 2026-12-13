import React from 'react';
import AppLayout from '@/Layouts/AppLayout';
import PwaInstallButton from '@/Components/PwaInstallButton';
import { Head, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { Settings, Smartphone, ShieldCheck, Coins } from 'lucide-react';
import { usePwaInstall } from '@/hooks/usePwaInstall';

export default function Index({ appInfo }) {
    const { auth } = usePage().props;
    const { isInstalled } = usePwaInstall();

    const formatIDR = (value) => {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
        }).format(value);
    };

    return (
        <AppLayout header="Pengaturan Aplikasi">
            <Head title="Pengaturan" />

            <motion.div
                initial={{ opacity: 0, y: 12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.3 }}
                className="max-w-4xl space-y-6"
            >
                {/* Install PWA Card */}
                <div className="bg-dark-card border border-dark-border/60 rounded-2xl p-6 shadow-lg space-y-4">
                    <div className="flex items-start justify-between gap-4">
                        <div className="flex items-center gap-3.5">
                            <div className="p-3 rounded-xl bg-teal-500/10 text-accent-teal shrink-0">
                                <Smartphone className="w-6 h-6" />
                            </div>
                            <div>
                                <h2 className="text-base font-extrabold text-gray-100">
                                    Instalasi Aplikasi Web (PWA)
                                </h2>
                                <p className="text-xs text-gray-400 mt-0.5">
                                    Pasang ikon berlogo Kas Kelas ke layar utama & daftar pencarian smartphone. Saat dibuka, halaman tetap me-request langsung ke browser.
                                </p>
                            </div>
                        </div>

                        <span className={`px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider shrink-0 ${
                            isInstalled
                                ? 'bg-emerald-500/15 text-emerald-600 border border-emerald-500/20'
                                : 'bg-dark-surface text-gray-400 border border-dark-border'
                        }`}>
                            {isInstalled ? 'Ikon App Aktif' : 'Via Browser'}
                        </span>
                    </div>

                    <div className="pt-2 border-t border-dark-border/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <p className="text-xs text-gray-400 leading-relaxed">
                            Berwujud ikon aplikasi berlogo Kas Kelas di HP (muncul di daftar aplikasi & pencarian), tetap berjalan online lewat browser.
                        </p>
                        <PwaInstallButton className="shrink-0" />
                    </div>
                </div>

                {/* Simple App & Rules Summary */}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div className="bg-dark-card border border-dark-border/60 rounded-2xl p-6 shadow-md space-y-3">
                        <div className="flex items-center gap-2.5">
                            <div className="p-2.5 rounded-xl bg-indigo-500/10 text-accent-indigo">
                                <Settings className="w-5 h-5" />
                            </div>
                            <h3 className="text-sm font-bold text-gray-100">Informasi Aplikasi</h3>
                        </div>
                        <div className="space-y-2 text-xs">
                            <div className="flex justify-between py-1.5 border-b border-dark-border/40">
                                <span className="text-gray-400">Nama Aplikasi</span>
                                <span className="font-bold text-gray-200">{appInfo.name}</span>
                            </div>
                            <div className="flex justify-between py-1.5 border-b border-dark-border/40">
                                <span className="text-gray-400">Akun Aktif</span>
                                <span className="font-bold text-gray-200">{auth.user.name}</span>
                            </div>
                            <div className="flex justify-between py-1.5">
                                <span className="text-gray-400">Peran</span>
                                <span className="font-bold text-accent-teal capitalize">{auth.user.role.replace('_', ' ')}</span>
                            </div>
                        </div>
                    </div>

                    <div className="bg-dark-card border border-dark-border/60 rounded-2xl p-6 shadow-md space-y-3">
                        <div className="flex items-center gap-2.5">
                            <div className="p-2.5 rounded-xl bg-emerald-500/10 text-emerald-600">
                                <Coins className="w-5 h-5" />
                            </div>
                            <h3 className="text-sm font-bold text-gray-100">Konfigurasi Kas Aktif</h3>
                        </div>
                        <div className="space-y-2 text-xs">
                            <div className="flex justify-between py-1.5 border-b border-dark-border/40">
                                <span className="text-gray-400">Iuran Default / Sesi</span>
                                <span className="font-bold text-gray-200">{formatIDR(appInfo.default_billing_amount)}</span>
                            </div>
                            <div className="flex justify-between py-1.5 border-b border-dark-border/40">
                                <span className="text-gray-400">Hutang Belum (Sesi Aktif)</span>
                                <span className="font-bold text-amber-600">1x ({formatIDR(appInfo.default_billing_amount)})</span>
                            </div>
                            <div className="flex justify-between py-1.5 border-b border-dark-border/40">
                                <span className="text-gray-400">Hutang Belum (Sesi Ditutup)</span>
                                <span className="font-bold text-rose-500">{appInfo.debt_multiplier}x ({formatIDR(appInfo.default_billing_amount * appInfo.debt_multiplier)})</span>
                            </div>
                            <div className="flex justify-between py-1.5">
                                <span className="text-gray-400">Sanksi Status Absen</span>
                                <span className="font-bold text-rose-500">{appInfo.debt_multiplier}x ({formatIDR(appInfo.default_billing_amount * appInfo.debt_multiplier)})</span>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Security / Offline note */}
                <div className="p-4 rounded-xl bg-dark-surface/60 border border-dark-border/60 flex items-center gap-3 text-xs text-gray-400">
                    <ShieldCheck className="w-4 h-4 text-accent-teal shrink-0" />
                    <span>Semua halaman dan data kas selalu dimuat langsung melalui browser ke server (tanpa cache halaman offline) agar selalu sinkron.</span>
                </div>
            </motion.div>
        </AppLayout>
    );
}
