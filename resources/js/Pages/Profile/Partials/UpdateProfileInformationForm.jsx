import React from 'react';
import { Transition } from '@headlessui/react';
import { useForm, usePage } from '@inertiajs/react';
import { User, AtSign, Save, CheckCircle2 } from 'lucide-react';

export default function UpdateProfileInformationForm({ className = '' }) {
    const user = usePage().props.auth.user;

    const {
        data,
        setData,
        patch,
        errors,
        processing,
        recentlySuccessful,
        isDirty,
    } = useForm({
        name: user.name ?? '',
        username: user.username ?? '',
    });

    const submit = (e) => {
        e.preventDefault();

        patch(route('profile.update'), {
            preserveScroll: true,
        });
    };

    return (
        <section className={className}>
            <header className="flex items-start gap-3.5 pb-5 border-b border-slate-100">
                <div className="p-2.5 rounded-xl bg-teal-50 text-teal-600 border border-teal-100 shrink-0">
                    <User className="w-5 h-5" />
                </div>
                <div>
                    <h3 className="text-base font-black text-slate-800">
                        Informasi Profil Akun
                    </h3>
                    <p className="mt-0.5 text-xs text-slate-500 leading-relaxed">
                        Perbarui nama tampilan kelas/pengelola dan username yang
                        digunakan untuk masuk ke aplikasi.
                    </p>
                </div>
            </header>

            <form onSubmit={submit} className="mt-6 space-y-5">
                <div className="space-y-1.5">
                    <label
                        htmlFor="name"
                        className="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider block"
                    >
                        Nama Tampilan
                    </label>
                    <div className="relative">
                        <User className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            id="name"
                            type="text"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            required
                            autoComplete="name"
                            placeholder="Contoh: XII TKJ 1"
                            className="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 rounded-xl pl-10 pr-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 font-semibold transition-all outline-none"
                        />
                    </div>
                    {errors.name && (
                        <p className="text-xs font-semibold text-rose-600">
                            {errors.name}
                        </p>
                    )}
                </div>

                <div className="space-y-1.5">
                    <label
                        htmlFor="username"
                        className="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider block"
                    >
                        Username Login
                    </label>
                    <div className="relative">
                        <AtSign className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            id="username"
                            type="text"
                            value={data.username}
                            onChange={(e) =>
                                setData('username', e.target.value)
                            }
                            required
                            autoComplete="username"
                            placeholder="Contoh: XII TKJ 1"
                            className="w-full bg-slate-50 border border-slate-200 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 rounded-xl pl-10 pr-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 font-semibold transition-all outline-none"
                        />
                    </div>
                    <p className="text-[11px] text-slate-400">
                        Mengubah username akan mengubah kredensial login Anda di
                        sesi berikutnya.
                    </p>
                    {errors.username && (
                        <p className="text-xs font-semibold text-rose-600">
                            {errors.username}
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-100">
                    <div className="flex items-center gap-3">
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 text-white text-xs font-extrabold uppercase tracking-wider shadow-md shadow-teal-500/20 transition-all active:scale-95 disabled:opacity-50"
                        >
                            <Save className="w-4 h-4" />
                            {processing ? 'Menyimpan...' : 'Simpan Profil'}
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
                                Tersimpan
                            </span>
                        </Transition>
                    </div>

                    {isDirty && !recentlySuccessful && (
                        <span className="text-[11px] font-semibold text-amber-600 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg">
                            Perubahan belum disimpan
                        </span>
                    )}
                </div>
            </form>
        </section>
    );
}
