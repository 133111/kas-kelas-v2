import React, { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Head, useForm } from '@inertiajs/react';
import { motion, AnimatePresence } from 'framer-motion';
import {
    ShieldCheck,
    UserPlus,
    Users,
    Crown,
    UserCog,
    Pencil,
    Trash2,
    X,
    Lock,
    User,
    AlertTriangle,
    Calendar,
    Receipt
} from 'lucide-react';

export default function Index({ users, stats }) {
    const [showCreateModal, setShowCreateModal] = useState(false);
    const [editingUser, setEditingUser] = useState(null);
    const [deletingUser, setDeletingUser] = useState(null);

    const createForm = useForm({
        name: '',
        username: '',
        role: 'admin',
        password: '',
        password_confirmation: '',
    });

    const editForm = useForm({
        name: '',
        username: '',
        role: 'admin',
        password: '',
        password_confirmation: '',
    });

    const deleteForm = useForm();

    const formatRoleLabel = (role) => {
        if (role === 'superadmin') return 'Superadmin';
        if (role === 'admin') return 'Admin / Bendahara';
        if (role === 'guru') return 'Guru';
        return role;
    };

    const getRoleBadgeClass = (role) => {
        if (role === 'superadmin') {
            return 'bg-purple-500/15 text-purple-400 border-purple-500/30';
        }
        if (role === 'admin') {
            return 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30';
        }
        return 'bg-indigo-500/15 text-indigo-400 border-indigo-500/30';
    };

    const openCreateModal = () => {
        createForm.reset();
        createForm.clearErrors();
        setShowCreateModal(true);
    };

    const handleCreateSubmit = (e) => {
        e.preventDefault();
        createForm.post(route('admins.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setShowCreateModal(false);
                createForm.reset();
            },
        });
    };

    const openEditModal = (user) => {
        editForm.setData({
            name: user.name,
            username: user.username,
            role: user.role === 'guru' ? 'guru' : 'admin',
            password: '',
            password_confirmation: '',
        });
        editForm.clearErrors();
        setEditingUser(user);
    };

    const handleEditSubmit = (e) => {
        e.preventDefault();
        if (!editingUser) return;
        editForm.patch(route('admins.update', editingUser.id), {
            preserveScroll: true,
            onSuccess: () => {
                setEditingUser(null);
                editForm.reset();
            },
        });
    };

    const handleDeleteSubmit = (e) => {
        e.preventDefault();
        if (!deletingUser) return;
        deleteForm.delete(route('admins.destroy', deletingUser.id), {
            preserveScroll: true,
            onSuccess: () => setDeletingUser(null),
        });
    };

    const containerVariants = {
        hidden: { opacity: 0 },
        show: {
            opacity: 1,
            transition: { staggerChildren: 0.08 },
        },
    };

    const itemVariants = {
        hidden: { y: 16, opacity: 0 },
        show: { y: 0, opacity: 1, transition: { type: 'spring', stiffness: 110, damping: 14 } },
    };

    return (
        <AppLayout header="Kelola Akun Admin">
            <Head title="Kelola Akun Admin" />

            <motion.div
                variants={containerVariants}
                initial="hidden"
                animate="show"
                className="space-y-6"
            >
                {/* Stats Overview */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <motion.div
                        variants={itemVariants}
                        whileHover={{ y: -4 }}
                        className="p-5 rounded-2xl bg-dark-card border border-dark-border/60 shadow-lg flex items-center justify-between"
                    >
                        <div className="space-y-1">
                            <span className="text-xs font-bold text-gray-500 uppercase tracking-wider">
                                Total Akun Terdaftar
                            </span>
                            <h3 className="text-3xl font-black text-gray-100">{stats.total}</h3>
                            <p className="text-[11px] text-gray-500 font-medium">Pengguna aktif sistem</p>
                        </div>
                        <div className="p-3.5 rounded-2xl bg-teal-500/10 text-accent-teal">
                            <Users className="w-7 h-7" />
                        </div>
                    </motion.div>

                    <motion.div
                        variants={itemVariants}
                        whileHover={{ y: -4 }}
                        className="p-5 rounded-2xl bg-dark-card border border-dark-border/60 shadow-lg flex items-center justify-between"
                    >
                        <div className="space-y-1">
                            <span className="text-xs font-bold text-gray-500 uppercase tracking-wider">
                                Superadmin
                            </span>
                            <h3 className="text-3xl font-black text-purple-400">{stats.superadmin}</h3>
                            <p className="text-[11px] text-gray-500 font-medium">Otoritas penuh (maks. 1 akun)</p>
                        </div>
                        <div className="p-3.5 rounded-2xl bg-purple-500/10 text-purple-400">
                            <Crown className="w-7 h-7" />
                        </div>
                    </motion.div>

                    <motion.div
                        variants={itemVariants}
                        whileHover={{ y: -4 }}
                        className="p-5 rounded-2xl bg-dark-card border border-dark-border/60 shadow-lg flex items-center justify-between"
                    >
                        <div className="space-y-1">
                            <span className="text-xs font-bold text-gray-500 uppercase tracking-wider">
                                Admin &amp; Guru
                            </span>
                            <h3 className="text-3xl font-black text-emerald-400">
                                {stats.admin + stats.guru}
                            </h3>
                            <p className="text-[11px] text-gray-500 font-medium">
                                {stats.admin} Bendahara · {stats.guru} Guru
                            </p>
                        </div>
                        <div className="p-3.5 rounded-2xl bg-emerald-500/10 text-emerald-400">
                            <UserCog className="w-7 h-7" />
                        </div>
                    </motion.div>
                </div>

                {/* Action Header */}
                <motion.div
                    variants={itemVariants}
                    className="bg-dark-card border border-dark-border/60 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
                >
                    <div className="flex items-center gap-3">
                        <div className="p-2.5 rounded-xl bg-purple-500/10 text-purple-400">
                            <ShieldCheck className="w-5 h-5" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-gray-200">
                                Manajemen Otorisasi Akun
                            </h3>
                            <p className="text-xs text-gray-500">
                                Tambah atau kelola akun Admin (Bendahara) dan Guru. Hanya Superadmin yang dapat membuka halaman ini.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={openCreateModal}
                        className="btn-ripple inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-accent-teal to-teal-500 hover:from-teal-400 hover:to-teal-600 text-dark-bg font-extrabold text-xs shadow-md shadow-accent-teal/15 transition-all active:scale-95 shrink-0"
                    >
                        <UserPlus className="w-4 h-4" />
                        Tambah Admin / Guru
                    </button>
                </motion.div>

                {/* Users Table */}
                <motion.div
                    variants={itemVariants}
                    className="bg-dark-card border border-dark-border/60 rounded-2xl overflow-hidden shadow-xl"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full text-left border-collapse">
                            <thead>
                                <tr className="border-b border-dark-border/60 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-dark-surface/30">
                                    <th className="py-4 px-6">Nama Akun</th>
                                    <th className="py-4 px-4">Username</th>
                                    <th className="py-4 px-4 text-center">Role</th>
                                    <th className="py-4 px-4 text-center">Sesi Penagihan</th>
                                    <th className="py-4 px-4">Terdaftar</th>
                                    <th className="py-4 px-6 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-dark-border/30 text-sm font-medium text-gray-300">
                                {users.map((u) => (
                                    <tr key={u.id} className="hover:bg-dark-surface/30 transition-colors">
                                        <td className="py-4 px-6 font-bold text-gray-200">
                                            <div className="flex items-center gap-3">
                                                <div className="w-9 h-9 rounded-full bg-gradient-to-br from-teal-500 to-indigo-600 flex items-center justify-center text-white font-bold text-xs uppercase shrink-0">
                                                    {u.name.charAt(0)}
                                                </div>
                                                <span>{u.name}</span>
                                            </div>
                                        </td>
                                        <td className="py-4 px-4 font-mono text-xs text-gray-400">
                                            {u.username}
                                        </td>
                                        <td className="py-4 px-4 text-center">
                                            <span
                                                className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border ${getRoleBadgeClass(
                                                    u.role
                                                )}`}
                                            >
                                                {u.role === 'superadmin' && <Crown className="w-3 h-3" />}
                                                {formatRoleLabel(u.role)}
                                            </span>
                                        </td>
                                        <td className="py-4 px-4 text-center text-xs text-gray-400">
                                            <span className="inline-flex items-center gap-1">
                                                <Receipt className="w-3.5 h-3.5 text-gray-500" />
                                                {u.billing_sessions_count} sesi
                                            </span>
                                        </td>
                                        <td className="py-4 px-4 text-xs text-gray-400">
                                            <span className="inline-flex items-center gap-1.5">
                                                <Calendar className="w-3.5 h-3.5 text-gray-500" />
                                                {u.created_at || '-'}
                                            </span>
                                        </td>
                                        <td className="py-4 px-6 text-center">
                                            {u.role === 'superadmin' ? (
                                                <span className="text-[11px] font-semibold text-gray-500 italic">
                                                    Akun Utama (Dilindungi)
                                                </span>
                                            ) : (
                                                <div className="flex items-center justify-center gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEditModal(u)}
                                                        className="p-2 rounded-lg text-gray-400 hover:text-accent-teal hover:bg-teal-500/10 transition-colors"
                                                        title="Edit Akun / Reset Password"
                                                    >
                                                        <Pencil className="w-4 h-4" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => u.can_delete && setDeletingUser(u)}
                                                        disabled={!u.can_delete}
                                                        title={u.delete_block_reason || 'Hapus Akun'}
                                                        className="p-2 rounded-lg text-gray-400 hover:text-rose-400 hover:bg-rose-500/10 transition-colors disabled:opacity-30 disabled:cursor-not-allowed"
                                                    >
                                                        <Trash2 className="w-4 h-4" />
                                                    </button>
                                                </div>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </motion.div>
            </motion.div>

            {/* Modal Tambah Admin / Guru */}
            <AnimatePresence>
                {showCreateModal && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <motion.div
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            onClick={() => setShowCreateModal(false)}
                            className="fixed inset-0 bg-black/60 backdrop-blur-sm"
                        />
                        <motion.div
                            initial={{ opacity: 0, scale: 0.95, y: 12 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={{ opacity: 0, scale: 0.95, y: 12 }}
                            className="relative z-10 w-full max-w-md rounded-2xl bg-dark-card border border-dark-border shadow-2xl p-6"
                        >
                            <div className="flex items-center justify-between mb-4">
                                <div className="flex items-center gap-2.5">
                                    <div className="p-2 rounded-xl bg-teal-500/10 text-accent-teal">
                                        <UserPlus className="w-5 h-5" />
                                    </div>
                                    <h3 className="text-base font-bold text-gray-100">Tambah Akun Baru</h3>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setShowCreateModal(false)}
                                    className="text-gray-400 hover:text-white p-1"
                                >
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <form onSubmit={handleCreateSubmit} className="space-y-4">
                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">Nama Lengkap</label>
                                    <div className="relative">
                                        <User className="w-4 h-4 text-gray-500 absolute left-3 top-1/2 -translate-y-1/2" />
                                        <input
                                            type="text"
                                            value={createForm.data.name}
                                            onChange={(e) => createForm.setData('name', e.target.value)}
                                            placeholder="Contoh: Bendahara Kelas"
                                            required
                                            className="w-full bg-dark-bg/70 border border-dark-border rounded-xl pl-9 pr-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                        />
                                    </div>
                                    {createForm.errors.name && (
                                        <p className="text-xs text-rose-400 mt-1">{createForm.errors.name}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">Username Login</label>
                                    <input
                                        type="text"
                                        value={createForm.data.username}
                                        onChange={(e) => createForm.setData('username', e.target.value)}
                                        placeholder="Contoh: bendahara"
                                        required
                                        className="w-full bg-dark-bg/70 border border-dark-border rounded-xl px-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                    />
                                    {createForm.errors.username && (
                                        <p className="text-xs text-rose-400 mt-1">{createForm.errors.username}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">Role</label>
                                    <select
                                        value={createForm.data.role}
                                        onChange={(e) => createForm.setData('role', e.target.value)}
                                        className="w-full bg-dark-bg/70 border border-dark-border rounded-xl px-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                    >
                                        <option value="admin">Admin / Bendahara</option>
                                        <option value="guru">Guru</option>
                                    </select>
                                    {createForm.errors.role && (
                                        <p className="text-xs text-rose-400 mt-1">{createForm.errors.role}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">Password</label>
                                    <div className="relative">
                                        <Lock className="w-4 h-4 text-gray-500 absolute left-3 top-1/2 -translate-y-1/2" />
                                        <input
                                            type="password"
                                            value={createForm.data.password}
                                            onChange={(e) => createForm.setData('password', e.target.value)}
                                            placeholder="Minimal 6 karakter"
                                            required
                                            className="w-full bg-dark-bg/70 border border-dark-border rounded-xl pl-9 pr-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                        />
                                    </div>
                                    {createForm.errors.password && (
                                        <p className="text-xs text-rose-400 mt-1">{createForm.errors.password}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">Konfirmasi Password</label>
                                    <input
                                        type="password"
                                        value={createForm.data.password_confirmation}
                                        onChange={(e) => createForm.setData('password_confirmation', e.target.value)}
                                        placeholder="Ulangi password"
                                        required
                                        className="w-full bg-dark-bg/70 border border-dark-border rounded-xl px-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                    />
                                </div>

                                <div className="flex justify-end gap-2.5 pt-2">
                                    <button
                                        type="button"
                                        onClick={() => setShowCreateModal(false)}
                                        className="px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-gray-300 text-xs font-bold"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={createForm.processing}
                                        className="px-4 py-2.5 rounded-xl bg-accent-teal text-dark-bg text-xs font-extrabold disabled:opacity-50"
                                    >
                                        {createForm.processing ? 'Menyimpan...' : 'Simpan Akun'}
                                    </button>
                                </div>
                            </form>
                        </motion.div>
                    </div>
                )}
            </AnimatePresence>

            {/* Modal Edit Admin / Guru */}
            <AnimatePresence>
                {editingUser && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <motion.div
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            onClick={() => setEditingUser(null)}
                            className="fixed inset-0 bg-black/60 backdrop-blur-sm"
                        />
                        <motion.div
                            initial={{ opacity: 0, scale: 0.95, y: 12 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={{ opacity: 0, scale: 0.95, y: 12 }}
                            className="relative z-10 w-full max-w-md rounded-2xl bg-dark-card border border-dark-border shadow-2xl p-6"
                        >
                            <div className="flex items-center justify-between mb-4">
                                <h3 className="text-base font-bold text-gray-100">
                                    Edit Akun: {editingUser.username}
                                </h3>
                                <button
                                    type="button"
                                    onClick={() => setEditingUser(null)}
                                    className="text-gray-400 hover:text-white p-1"
                                >
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <form onSubmit={handleEditSubmit} className="space-y-4">
                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">Nama Lengkap</label>
                                    <input
                                        type="text"
                                        value={editForm.data.name}
                                        onChange={(e) => editForm.setData('name', e.target.value)}
                                        required
                                        className="w-full bg-dark-bg/70 border border-dark-border rounded-xl px-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                    />
                                    {editForm.errors.name && (
                                        <p className="text-xs text-rose-400 mt-1">{editForm.errors.name}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">Username</label>
                                    <input
                                        type="text"
                                        value={editForm.data.username}
                                        onChange={(e) => editForm.setData('username', e.target.value)}
                                        required
                                        className="w-full bg-dark-bg/70 border border-dark-border rounded-xl px-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                    />
                                    {editForm.errors.username && (
                                        <p className="text-xs text-rose-400 mt-1">{editForm.errors.username}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">Role</label>
                                    <select
                                        value={editForm.data.role}
                                        onChange={(e) => editForm.setData('role', e.target.value)}
                                        className="w-full bg-dark-bg/70 border border-dark-border rounded-xl px-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                    >
                                        <option value="admin">Admin / Bendahara</option>
                                        <option value="guru">Guru</option>
                                    </select>
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">
                                        Password Baru (opsional)
                                    </label>
                                    <input
                                        type="password"
                                        value={editForm.data.password}
                                        onChange={(e) => editForm.setData('password', e.target.value)}
                                        placeholder="Kosongkan jika tidak ingin ubah"
                                        className="w-full bg-dark-bg/70 border border-dark-border rounded-xl px-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                    />
                                    {editForm.errors.password && (
                                        <p className="text-xs text-rose-400 mt-1">{editForm.errors.password}</p>
                                    )}
                                </div>

                                <div>
                                    <label className="text-xs font-bold text-gray-400 block mb-1.5">
                                        Konfirmasi Password Baru
                                    </label>
                                    <input
                                        type="password"
                                        value={editForm.data.password_confirmation}
                                        onChange={(e) => editForm.setData('password_confirmation', e.target.value)}
                                        placeholder="Ulangi password baru"
                                        className="w-full bg-dark-bg/70 border border-dark-border rounded-xl px-3 py-2.5 text-sm text-gray-200 focus:border-accent-teal outline-none"
                                    />
                                </div>

                                <div className="flex justify-end gap-2.5 pt-2">
                                    <button
                                        type="button"
                                        onClick={() => setEditingUser(null)}
                                        className="px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-gray-300 text-xs font-bold"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={editForm.processing}
                                        className="px-4 py-2.5 rounded-xl bg-accent-teal text-dark-bg text-xs font-extrabold disabled:opacity-50"
                                    >
                                        {editForm.processing ? 'Menyimpan...' : 'Perbarui'}
                                    </button>
                                </div>
                            </form>
                        </motion.div>
                    </div>
                )}
            </AnimatePresence>

            {/* Modal Konfirmasi Hapus */}
            <AnimatePresence>
                {deletingUser && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                        <motion.div
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            onClick={() => setDeletingUser(null)}
                            className="fixed inset-0 bg-black/60 backdrop-blur-sm"
                        />
                        <motion.div
                            initial={{ opacity: 0, scale: 0.95, y: 12 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={{ opacity: 0, scale: 0.95, y: 12 }}
                            className="relative z-10 w-full max-w-md rounded-2xl bg-dark-card border border-dark-border shadow-2xl p-6"
                        >
                            <div className="flex items-center gap-3 mb-3">
                                <div className="p-2.5 rounded-full bg-rose-500/10 text-rose-400">
                                    <AlertTriangle className="w-5 h-5" />
                                </div>
                                <h3 className="text-base font-bold text-gray-100">Hapus Akun Admin</h3>
                            </div>
                            <p className="text-xs text-gray-400 leading-relaxed mb-5">
                                Yakin ingin menghapus akun <span className="font-bold text-white">{deletingUser.username}</span> ({deletingUser.name})? Tindakan ini tidak dapat dibatalkan.
                            </p>
                            <form onSubmit={handleDeleteSubmit} className="flex justify-end gap-2.5">
                                <button
                                    type="button"
                                    onClick={() => setDeletingUser(null)}
                                    className="px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-gray-300 text-xs font-bold"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={deleteForm.processing}
                                    className="px-4 py-2.5 rounded-xl bg-rose-500 hover:bg-rose-600 text-white text-xs font-extrabold disabled:opacity-50"
                                >
                                    {deleteForm.processing ? 'Menghapus...' : 'Ya, Hapus'}
                                </button>
                            </form>
                        </motion.div>
                    </div>
                )}
            </AnimatePresence>
        </AppLayout>
    );
}
