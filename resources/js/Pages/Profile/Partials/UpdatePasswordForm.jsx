import React, { useRef, useState } from 'react';
import { Transition } from '@headlessui/react';
import { useForm } from '@inertiajs/react';
import {
    KeyRound,
    Lock,
    ShieldCheck,
    Eye,
    EyeOff,
    CheckCircle2,
    Check,
} from 'lucide-react';

export default function UpdatePasswordForm({ className = '' }) {
    const passwordInput = useRef();
    const currentPasswordInput = useRef();

    const [showCurrent, setShowCurrent] = useState(false);
    const [showNew, setShowNew] = useState(false);
    const [showConfirm, setShowConfirm] = useState(false);

    const {
        data,
        setData,
        errors,
        put,
        reset,
        processing,
        recentlySuccessful,
    } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const hasMinLength = data.password.length >= 8;
    const isDifferent =
        data.password.length > 0 &&
        (!data.current_password || data.password !== data.current_password);
    const matchesConfirm =
        data.password.length > 0 &&
        data.password === data.password_confirmation;

    const updatePassword = (e) => {
        e.preventDefault();

        put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: (formErrors) => {
                if (formErrors.password) {
                    reset('password', 'password_confirmation');
                    passwordInput.current?.focus();
                }

                if (formErrors.current_password) {
                    reset('current_password');
                    currentPasswordInput.current?.focus();
                }
            },
        });
    };

    return (
        <section className={className}>
            <header className="flex items-start gap-3.5 pb-5 border-b border-slate-100">
                <div className="p-2.5 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 shrink-0">
                    <KeyRound className="w-5 h-5" />
                </div>
                <div>
                    <h3 className="text-base font-black text-slate-800">
                        Keamanan &amp; Ubah Password
                    </h3>
                    <p className="mt-0.5 text-xs text-slate-500 leading-relaxed">
                        Gunakan password minimal 8 karakter yang unik agar akses
                        pengelolaan kas kelas tetap aman.
                    </p>
                </div>
            </header>

            <form onSubmit={updatePassword} className="mt-6 space-y-5">
                {/* Current Password */}
                <div className="space-y-1.5">
                    <label
                        htmlFor="current_password"
                        className="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider block"
                    >
                        Password Saat Ini
                    </label>
                    <div className="relative">
                        <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            id="current_password"
                            ref={currentPasswordInput}
                            value={data.current_password}
                            onChange={(e) =>
                                setData('current_password', e.target.value)
                            }
                            type={showCurrent ? 'text' : 'password'}
                            autoComplete="current-password"
                            placeholder="Masukkan password saat ini"
                            required
                            className="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 rounded-xl pl-10 pr-11 py-2.5 text-sm text-slate-800 placeholder-slate-400 font-semibold transition-all outline-none"
                        />
                        <button
                            type="button"
                            onClick={() => setShowCurrent((v) => !v)}
                            className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1"
                            aria-label={
                                showCurrent
                                    ? 'Sembunyikan password saat ini'
                                    : 'Lihat password saat ini'
                            }
                        >
                            {showCurrent ? (
                                <EyeOff className="w-4 h-4" />
                            ) : (
                                <Eye className="w-4 h-4" />
                            )}
                        </button>
                    </div>
                    {errors.current_password && (
                        <p className="text-xs font-semibold text-rose-600">
                            {errors.current_password}
                        </p>
                    )}
                </div>

                {/* New Password */}
                <div className="space-y-1.5">
                    <label
                        htmlFor="password"
                        className="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider block"
                    >
                        Password Baru
                    </label>
                    <div className="relative">
                        <KeyRound className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            id="password"
                            ref={passwordInput}
                            value={data.password}
                            onChange={(e) =>
                                setData('password', e.target.value)
                            }
                            type={showNew ? 'text' : 'password'}
                            autoComplete="new-password"
                            placeholder="Minimal 8 karakter"
                            required
                            className="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 rounded-xl pl-10 pr-11 py-2.5 text-sm text-slate-800 placeholder-slate-400 font-semibold transition-all outline-none"
                        />
                        <button
                            type="button"
                            onClick={() => setShowNew((v) => !v)}
                            className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1"
                            aria-label={
                                showNew
                                    ? 'Sembunyikan password baru'
                                    : 'Lihat password baru'
                            }
                        >
                            {showNew ? (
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

                {/* Confirm Password */}
                <div className="space-y-1.5">
                    <label
                        htmlFor="password_confirmation"
                        className="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider block"
                    >
                        Konfirmasi Password Baru
                    </label>
                    <div className="relative">
                        <ShieldCheck className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            id="password_confirmation"
                            value={data.password_confirmation}
                            onChange={(e) =>
                                setData(
                                    'password_confirmation',
                                    e.target.value,
                                )
                            }
                            type={showConfirm ? 'text' : 'password'}
                            autoComplete="new-password"
                            placeholder="Ulangi password baru"
                            required
                            className="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 rounded-xl pl-10 pr-11 py-2.5 text-sm text-slate-800 placeholder-slate-400 font-semibold transition-all outline-none"
                        />
                        <button
                            type="button"
                            onClick={() => setShowConfirm((v) => !v)}
                            className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1"
                            aria-label={
                                showConfirm
                                    ? 'Sembunyikan konfirmasi password'
                                    : 'Lihat konfirmasi password'
                            }
                        >
                            {showConfirm ? (
                                <EyeOff className="w-4 h-4" />
                            ) : (
                                <Eye className="w-4 h-4" />
                            )}
                        </button>
                    </div>
                    {errors.password_confirmation && (
                        <p className="text-xs font-semibold text-rose-600">
                            {errors.password_confirmation}
                        </p>
                    )}
                </div>

                {/* Live checklist when typing new password */}
                {data.password.length > 0 && (
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-[11px] font-semibold">
                        <div
                            className={`flex items-center gap-1.5 ${
                                hasMinLength
                                    ? 'text-emerald-600'
                                    : 'text-slate-400'
                            }`}
                        >
                            <Check className="w-3.5 h-3.5 shrink-0" />
                            Min. 8 karakter
                        </div>
                        <div
                            className={`flex items-center gap-1.5 ${
                                isDifferent
                                    ? 'text-emerald-600'
                                    : 'text-rose-500'
                            }`}
                        >
                            <Check className="w-3.5 h-3.5 shrink-0" />
                            Beda dari yg lama
                        </div>
                        <div
                            className={`flex items-center gap-1.5 ${
                                matchesConfirm
                                    ? 'text-emerald-600'
                                    : 'text-slate-400'
                            }`}
                        >
                            <Check className="w-3.5 h-3.5 shrink-0" />
                            Konfirmasi cocok
                        </div>
                    </div>
                )}

                <div className="flex items-center gap-3 pt-4 border-t border-slate-100">
                    <button
                        type="submit"
                        disabled={processing}
                        className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white text-xs font-extrabold uppercase tracking-wider shadow-md shadow-indigo-500/20 transition-all active:scale-95 disabled:opacity-50"
                    >
                        <KeyRound className="w-4 h-4" />
                        {processing ? 'Memperbarui...' : 'Perbarui Password'}
                    </button>

                    <Transition
                        show={recentlySuccessful}
                        enter="transition ease-out duration-200"
                        enterFrom="opacity-0 translate-y-1"
                        enterTo="opacity-100 translate-y-0"
                        leave="transition ease-in duration-150"
                        leaveFrom="opacity-100"
                        leaveTo="opacity-0"
                    >
                        <span className="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-600">
                            <CheckCircle2 className="w-4 h-4" />
                            Password Diperbarui
                        </span>
                    </Transition>
                </div>
            </form>
        </section>
    );
}
