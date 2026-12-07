import React from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Head, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { Shield, Calendar, Receipt, Sparkles } from 'lucide-react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ accountStats, status }) {
    const { auth } = usePage().props;
    const user = auth.user;

    const roleLabel =
        user.role === 'superadmin'
            ? 'Superadmin'
            : user.role === 'admin'
              ? 'Administrator / Bendahara'
              : user.role === 'guru'
                ? 'Guru / Wali Kelas'
                : user.role.replace('_', ' ');

    const containerVariants = {
        hidden: { opacity: 0 },
        show: {
            opacity: 1,
            transition: { staggerChildren: 0.08 },
        },
    };

    const itemVariants = {
        hidden: { y: 16, opacity: 0 },
        show: {
            y: 0,
            opacity: 1,
            transition: { type: 'spring', stiffness: 120, damping: 16 },
        },
    };

    return (
        <AppLayout header="Pengaturan Profil">
            <Head title="Pengaturan Profil" />

            <motion.div
                variants={containerVariants}
                initial="hidden"
                animate="show"
                className="max-w-5xl mx-auto space-y-6"
            >
                {/* Account Hero Summary Card */}
                <motion.div
                    variants={itemVariants}
                    className="relative overflow-hidden rounded-2xl bg-white border border-slate-200/80 shadow-xl shadow-slate-200/40"
                >
                    <div className="h-2 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-indigo-500" />
                    <div className="p-6 sm:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                        <div className="flex items-center gap-4 sm:gap-5">
                            <div className="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-teal-500 to-indigo-600 flex items-center justify-center text-white font-black text-2xl sm:text-3xl shadow-lg shadow-teal-500/20 shrink-0 uppercase">
                                {user.name?.charAt(0) || 'K'}
                            </div>
                            <div className="space-y-1.5 min-w-0">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h2 className="text-xl sm:text-2xl font-black text-slate-800 truncate">
                                        {user.name}
                                    </h2>
                                    <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <Shield className="w-3 h-3" />
                                        {roleLabel}
                                    </span>
                                </div>
                                <p className="text-sm font-semibold text-slate-500">
                                    Username login:{' '}
                                    <span className="font-bold text-slate-700">
                                        {user.username}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3 shrink-0">
                            <div className="px-4 py-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div className="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                    <Receipt className="w-3.5 h-3.5 text-teal-600" />
                                    Sesi Penagihan
                                </div>
                                <p className="text-lg font-black text-slate-800 mt-0.5">
                                    {accountStats?.billing_sessions_count ?? 0}{' '}
                                    <span className="text-xs font-semibold text-slate-500">
                                        sesi
                                    </span>
                                </p>
                            </div>

                            <div className="px-4 py-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                <div className="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                    <Calendar className="w-3.5 h-3.5 text-indigo-600" />
                                    Terdaftar
                                </div>
                                <p className="text-sm font-bold text-slate-800 mt-1">
                                    {accountStats?.created_at || '-'}
                                </p>
                            </div>
                        </div>
                    </div>
                </motion.div>

                {status && (
                    <motion.div
                        variants={itemVariants}
                        className="flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-700"
                    >
                        <Sparkles className="w-4 h-4 shrink-0" />
                        {status}
                    </motion.div>
                )}

                {/* Forms Grid */}
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <motion.div
                        variants={itemVariants}
                        className="bg-white border border-slate-200/80 shadow-xl shadow-slate-200/40 rounded-2xl p-6 sm:p-8"
                    >
                        <UpdateProfileInformationForm />
                    </motion.div>

                    <motion.div
                        variants={itemVariants}
                        className="bg-white border border-slate-200/80 shadow-xl shadow-slate-200/40 rounded-2xl p-6 sm:p-8"
                    >
                        <UpdatePasswordForm />
                    </motion.div>
                </div>

                {/* Account Protection / Delete Card */}
                <motion.div
                    variants={itemVariants}
                    className="bg-white border border-rose-200/70 shadow-xl shadow-slate-200/40 rounded-2xl p-6 sm:p-8"
                >
                    <DeleteUserForm accountStats={accountStats} />
                </motion.div>
            </motion.div>
        </AppLayout>
    );
}
