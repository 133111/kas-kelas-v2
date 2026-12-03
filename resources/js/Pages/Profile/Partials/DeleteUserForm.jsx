import React, { useRef, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import {
    ShieldAlert,
    ShieldCheck,
    Trash2,
    Lock,
    Eye,
    EyeOff,
    X,
} from 'lucide-react';

export default function DeleteUserForm({ accountStats, className = '' }) {
    const [confirmingUserDeletion, setConfirmingUserDeletion] = useState(false);
    const [showPassword, setShowPassword] = useState(false);
    const passwordInput = useRef();

    const canDelete = accountStats?.can_delete ?? false;
    const blockReason = accountStats?.delete_block_reason;

    const {
        data,
        setData,
        delete: destroy,
        processing,
        reset,
        errors,
        clearErrors,
    } = useForm({
        password: '',
    });

    const confirmUserDeletion = () => {
        if (!canDelete) return;
        setConfirmingUserDeletion(true);
    };

    const deleteUser = (e) => {
        e.preventDefault();

        destroy(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => passwordInput.current?.focus(),
            onFinish: () => reset(),
        });
    };

    const closeModal = () => {
        setConfirmingUserDeletion(false);
        setShowPassword(false);
        clearErrors();
        reset();
    };

    return (
        <section className={`space-y-5 ${className}`}>
            <header className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div className="flex items-start gap-3.5">
                    <div className="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-100 shrink-0">
                        <ShieldAlert className="w-5 h-5" />
                    </div>
                    <div>
                        <h3 className="text-base font-black text-slate-800">
                            Penghapusan Akun
                        </h3>
                        <p className="mt-0.5 text-xs text-slate-500 leading-relaxed max-w-2xl">
                            Menghapus akun akan mencabut akses masuk secara
                            permanen. Demi keamanan data keuangan kelas, akun
                            utama atau akun yang memiliki riwayat penagihan kas
                            dilindungi dari penghapusan.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    onClick={confirmUserDeletion}
                    disabled={!canDelete}
                    className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold uppercase tracking-wider shadow-md shadow-rose-500/20 transition-all active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed disabled:shadow-none shrink-0"
                >
                    <Trash2 className="w-4 h-4" />
                    Hapus Akun
                </button>
            </header>

            {!canDelete && blockReason && (
                <div className="flex items-start gap-3 p-4 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-800">
                    <ShieldCheck className="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
                    <div className="text-xs leading-relaxed">
                        <p className="font-bold">Perlindungan Akun Aktif</p>
                        <p className="mt-0.5 text-amber-700">{blockReason}</p>
                    </div>
                </div>
            )}

            {/* Confirmation Modal */}
            <AnimatePresence>
                {confirmingUserDeletion && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <motion.div
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            onClick={closeModal}
                            className="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"
                        />

                        <motion.div
                            initial={{ opacity: 0, scale: 0.95, y: 10 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={{ opacity: 0, scale: 0.95, y: 10 }}
                            className="relative z-10 w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-2xl p-6 sm:p-7"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div className="flex items-center gap-3">
                                    <div className="p-2 rounded-xl bg-rose-50 text-rose-600 border border-rose-100">
                                        <ShieldAlert className="w-5 h-5" />
                                    </div>
                                    <h4 className="text-base font-black text-slate-800">
                                        Konfirmasi Hapus Akun
                                    </h4>
                                </div>
                                <button
                                    type="button"
                                    onClick={closeModal}
                                    className="text-slate-400 hover:text-slate-600 p-1 rounded-lg"
                                >
                                    <X className="w-4 h-4" />
                                </button>
                            </div>

                            <p className="mt-3 text-xs text-slate-500 leading-relaxed">
                                Tindakan ini bersifat permanen dan tidak dapat
                                dibatalkan. Masukkan password akun Anda untuk
                                mengonfirmasi penghapusan.
                            </p>

                            <form
                                onSubmit={deleteUser}
                                className="mt-5 space-y-4"
                            >
                                <div className="space-y-1.5">
                                    <label
                                        htmlFor="delete_password"
                                        className="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider block"
                                    >
                                        Password Konfirmasi
                                    </label>
                                    <div className="relative">
                                        <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                        <input
                                            id="delete_password"
                                            type={
                                                showPassword
                                                    ? 'text'
                                                    : 'password'
                                            }
                                            name="password"
                                            ref={passwordInput}
                                            value={data.password}
                                            onChange={(e) =>
                                                setData(
                                                    'password',
                                                    e.target.value,
                                                )
                                            }
                                            autoFocus
                                            placeholder="Masukkan password Anda"
                                            required
                                            className="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 rounded-xl pl-10 pr-11 py-2.5 text-sm text-slate-800 placeholder-slate-400 font-semibold transition-all outline-none"
                                        />
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setShowPassword((v) => !v)
                                            }
                                            className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1"
                                        >
                                            {showPassword ? (
                                                <EyeOff className="w-4 h-4" />
                                            ) : (
                                                <Eye className="w-4 h-4" />
                                            )}
                                        </button>
                                    </div>
                                    {errors.password && (
                                        <p className="text-xs font-semibold text-rose-600">
                                            {errors.password}
                                        </p>
                                    )}
                                </div>

                                <div className="flex justify-end gap-2.5 pt-2">
                                    <button
                                        type="button"
                                        onClick={closeModal}
                                        className="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold uppercase tracking-wider shadow-md shadow-rose-500/20 transition-all disabled:opacity-50"
                                    >
                                        {processing
                                            ? 'Menghapus...'
                                            : 'Ya, Hapus Akun'}
                                    </button>
                                </div>
                            </form>
                        </motion.div>
                    </div>
                )}
            </AnimatePresence>
        </section>
    );
}
