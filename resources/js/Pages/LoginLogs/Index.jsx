import React, { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import {
    Terminal,
    Clock,
    ShieldCheck,
    Users,
    Search,
    Download,
    Copy,
    Check,
    FileText,
    Table as TableIcon,
    RefreshCw,
    Monitor,
    Globe,
    X
} from 'lucide-react';

export default function Index({ logs, filters, stats, rawLog }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [viewMode, setViewMode] = useState('terminal'); // 'terminal' | 'table'
    const [terminalMode, setTerminalMode] = useState('styled'); // 'styled' | 'raw'
    const [copied, setCopied] = useState(false);

    const handleSearch = (e) => {
        e.preventDefault();
        router.get('/login-logs', search ? { search } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleReset = () => {
        setSearch('');
        router.get('/login-logs', {}, { preserveState: true, preserveScroll: true });
    };

    const handleRefresh = () => {
        router.reload({ preserveScroll: true });
    };

    const handleCopyRaw = async () => {
        const textToCopy =
            terminalMode === 'raw'
                ? rawLog.content
                : logs.data.map((item) => item.terminal_line).join('\n') || rawLog.content;

        try {
            await navigator.clipboard.writeText(textToCopy);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    const formatBytes = (bytes) => {
        if (!bytes || bytes === 0) return '0 B';
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const containerVariants = {
        hidden: { opacity: 0 },
        show: {
            opacity: 1,
            transition: { staggerChildren: 0.08 },
        },
    };

    const itemVariants = {
        hidden: { y: 18, opacity: 0 },
        show: { y: 0, opacity: 1, transition: { type: 'spring', stiffness: 110, damping: 14 } },
    };

    return (
        <AppLayout header="History Log Login">
            <Head title="History Log Login" />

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
                        whileHover={{ y: -4, transition: { type: 'spring', stiffness: 300 } }}
                        className="p-5 rounded-2xl bg-dark-card border border-dark-border/60 shadow-sm flex items-center justify-between hover-shimmer"
                    >
                        <div className="space-y-1">
                            <span className="text-xs font-bold text-slate-400 uppercase tracking-wider">
                                Total Login Sukses
                            </span>
                            <h3 className="text-3xl font-black text-emerald-600 tracking-tight">
                                {stats.total_logins}
                            </h3>
                            <p className="text-[11px] text-slate-500 font-medium">
                                Seluruh sesi autentikasi tercatat
                            </p>
                        </div>
                        <div className="p-3.5 rounded-2xl bg-emerald-50 text-emerald-600">
                            <ShieldCheck className="w-7 h-7" />
                        </div>
                    </motion.div>

                    <motion.div
                        variants={itemVariants}
                        whileHover={{ y: -4, transition: { type: 'spring', stiffness: 300 } }}
                        className="p-5 rounded-2xl bg-dark-card border border-dark-border/60 shadow-sm flex items-center justify-between hover-shimmer"
                    >
                        <div className="space-y-1">
                            <span className="text-xs font-bold text-slate-400 uppercase tracking-wider">
                                Login Hari Ini
                            </span>
                            <h3 className="text-3xl font-black text-indigo-600 tracking-tight">
                                {stats.today_logins}
                            </h3>
                            <p className="text-[11px] text-slate-500 font-medium">
                                {stats.unique_users} akun unik tercatat
                            </p>
                        </div>
                        <div className="p-3.5 rounded-2xl bg-indigo-50 text-indigo-600">
                            <Users className="w-7 h-7" />
                        </div>
                    </motion.div>

                    <motion.div
                        variants={itemVariants}
                        whileHover={{ y: -4, transition: { type: 'spring', stiffness: 300 } }}
                        className="p-5 rounded-2xl bg-dark-card border border-dark-border/60 shadow-sm flex items-center justify-between hover-shimmer"
                    >
                        <div className="space-y-1 min-w-0 pr-3">
                            <span className="text-xs font-bold text-slate-400 uppercase tracking-wider">
                                Login Terakhir
                            </span>
                            {stats.latest_login ? (
                                <>
                                    <h3 className="text-lg font-extrabold text-slate-800 truncate">
                                        {stats.latest_login.username}
                                    </h3>
                                    <p className="text-[11px] font-mono text-teal-600 font-semibold truncate">
                                        {stats.latest_login.timestamp}
                                    </p>
                                </>
                            ) : (
                                <>
                                    <h3 className="text-lg font-bold text-slate-400">Belum ada</h3>
                                    <p className="text-[11px] text-slate-500">Menunggu aktivitas login</p>
                                </>
                            )}
                        </div>
                        <div className="p-3.5 rounded-2xl bg-teal-50 text-teal-600 shrink-0">
                            <Clock className="w-7 h-7" />
                        </div>
                    </motion.div>
                </div>

                {/* Filter & Controls Toolbar */}
                <motion.div
                    variants={itemVariants}
                    className="bg-dark-card border border-dark-border/60 rounded-2xl p-4 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4 shadow-sm"
                >
                    <form onSubmit={handleSearch} className="flex-1 flex items-center gap-2">
                        <div className="relative flex-1">
                            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari username, nama, role, IP, atau browser..."
                                className="w-full pl-10 pr-9 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 focus:border-teal-500 focus:ring-1 focus:ring-teal-500/30 outline-none font-medium"
                            />
                            {search && (
                                <button
                                    type="button"
                                    onClick={handleReset}
                                    className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                                    title="Reset pencarian"
                                >
                                    <X className="w-4 h-4" />
                                </button>
                            )}
                        </div>
                        <button
                            type="submit"
                            className="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition-colors shadow-sm"
                        >
                            Filter
                        </button>
                    </form>

                    <div className="flex flex-wrap items-center gap-2">
                        {/* View Switcher */}
                        <div className="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200">
                            <button
                                type="button"
                                onClick={() => setViewMode('terminal')}
                                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all ${
                                    viewMode === 'terminal'
                                        ? 'bg-slate-900 text-emerald-400 shadow-sm'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <Terminal className="w-3.5 h-3.5" />
                                Terminal
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewMode('table')}
                                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all ${
                                    viewMode === 'table'
                                        ? 'bg-white text-slate-900 shadow-sm'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <TableIcon className="w-3.5 h-3.5" />
                                Tabel
                            </button>
                        </div>

                        <button
                            type="button"
                            onClick={handleRefresh}
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-colors"
                            title="Muat ulang log"
                        >
                            <RefreshCw className="w-3.5 h-3.5" />
                            Refresh
                        </button>

                        <button
                            type="button"
                            onClick={handleCopyRaw}
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-colors"
                        >
                            {copied ? (
                                <>
                                    <Check className="w-3.5 h-3.5 text-emerald-600" />
                                    <span className="text-emerald-600">Tersalin</span>
                                </>
                            ) : (
                                <>
                                    <Copy className="w-3.5 h-3.5" />
                                    <span>Salin Log</span>
                                </>
                            )}
                        </button>

                        <a
                            href="/login-logs/download"
                            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-emerald-400 text-xs font-bold transition-colors shadow-sm"
                        >
                            <Download className="w-3.5 h-3.5" />
                            Download .txt
                        </a>
                    </div>
                </motion.div>

                {/* Main Content Area */}
                {viewMode === 'terminal' ? (
                    <motion.div
                        variants={itemVariants}
                        className="rounded-2xl overflow-hidden border border-slate-800 bg-[#0b1120] shadow-2xl"
                    >
                        {/* Terminal Window Chrome */}
                        <div className="bg-[#111827] border-b border-slate-800 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                            <div className="flex items-center gap-3 min-w-0">
                                <div className="flex items-center gap-1.5 shrink-0">
                                    <span className="w-3 h-3 rounded-full bg-[#ff5f56]" />
                                    <span className="w-3 h-3 rounded-full bg-[#ffbd2e]" />
                                    <span className="w-3 h-3 rounded-full bg-[#27c93f]" />
                                </div>
                                <div className="flex items-center gap-2 text-xs font-mono text-slate-300 truncate">
                                    <Terminal className="w-3.5 h-3.5 text-emerald-400 shrink-0" />
                                    <span className="truncate">
                                        kas-kelas@auth: ~/{rawLog.path}
                                    </span>
                                </div>
                            </div>

                            <div className="flex items-center gap-2">
                                <span className="text-[11px] font-mono text-slate-400 bg-slate-800/80 px-2.5 py-1 rounded-md border border-slate-700/70">
                                    {rawLog.total_lines} lines · {formatBytes(rawLog.size_bytes)}
                                </span>

                                <div className="inline-flex rounded-lg bg-slate-900 p-0.5 border border-slate-700/80">
                                    <button
                                        type="button"
                                        onClick={() => setTerminalMode('styled')}
                                        className={`px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold transition-colors ${
                                            terminalMode === 'styled'
                                                ? 'bg-emerald-500/20 text-emerald-300'
                                                : 'text-slate-400 hover:text-slate-200'
                                        }`}
                                    >
                                        Stream
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setTerminalMode('raw')}
                                        className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-mono font-semibold transition-colors ${
                                            terminalMode === 'raw'
                                                ? 'bg-emerald-500/20 text-emerald-300'
                                                : 'text-slate-400 hover:text-slate-200'
                                        }`}
                                    >
                                        <FileText className="w-3 h-3" />
                                        Raw .txt
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* Terminal Body */}
                        <div className="p-4 sm:p-6 font-mono text-xs leading-relaxed overflow-x-auto max-h-[540px] overflow-y-auto space-y-2">
                            {terminalMode === 'raw' ? (
                                <pre className="text-emerald-300/90 whitespace-pre select-all">
                                    {rawLog.content}
                                </pre>
                            ) : (
                                <>
                                    <div className="text-slate-500 border-b border-slate-800/90 pb-3 mb-3 select-none">
                                        <div>
                                            ================================================================================
                                        </div>
                                        <div className="text-emerald-400 font-semibold">
                                            &nbsp;&nbsp;KAS KELAS :: AUTHENTICATION LOGIN HISTORY STREAM
                                        </div>
                                        <div>
                                            &nbsp;&nbsp;Plain File : {rawLog.path} &nbsp;|&nbsp; Showing{' '}
                                            {logs.data.length} of {logs.total} entries
                                        </div>
                                        <div>
                                            ================================================================================
                                        </div>
                                    </div>

                                    {logs.data.length === 0 ? (
                                        <div className="py-10 text-center text-slate-400">
                                            <span className="text-amber-400">[WARN]</span> Belum ada
                                            riwayat login yang cocok dengan filter.
                                        </div>
                                    ) : (
                                        <div className="space-y-1.5">
                                            {logs.data.map((item) => (
                                                <div
                                                    key={item.id}
                                                    className="group flex flex-wrap items-baseline gap-x-2 gap-y-0.5 px-2.5 py-1.5 rounded-lg hover:bg-slate-800/60 transition-colors border border-transparent hover:border-slate-700/60"
                                                >
                                                    <span className="text-cyan-400 shrink-0">
                                                        [{item.timestamp}]
                                                    </span>
                                                    <span className="text-emerald-400 font-bold shrink-0">
                                                        [OK]
                                                    </span>
                                                    <span className="text-amber-300 font-semibold shrink-0">
                                                        AUTH::LOGIN_SUCCESS
                                                    </span>
                                                    <span className="text-slate-500 shrink-0">
                                                        uid={item.uid}
                                                    </span>
                                                    <span className="text-white font-semibold">
                                                        user=&quot;{item.username}&quot;
                                                    </span>
                                                    <span className="text-violet-400">
                                                        role={item.role}
                                                    </span>
                                                    <span className="text-sky-400">
                                                        ip={item.ip_address}
                                                    </span>
                                                    <span className="text-teal-300">
                                                        client=&quot;{item.client_summary}&quot;
                                                    </span>
                                                    <span className="text-slate-500 text-[11px] truncate max-w-md">
                                                        ({item.relative_time})
                                                    </span>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </>
                            )}

                            {/* Active Terminal Prompt */}
                            <div className="pt-4 mt-4 border-t border-slate-800/80 flex items-center gap-2 text-slate-400">
                                <span className="text-emerald-400 font-bold">
                                    kas-kelas@auth:~$
                                </span>
                                <span className="text-slate-300">
                                    tail -f {rawLog.path}
                                </span>
                                <span className="inline-block w-2 h-4 bg-emerald-400 animate-pulse" />
                            </div>
                        </div>
                    </motion.div>
                ) : (
                    /* Structured Table View */
                    <motion.div
                        variants={itemVariants}
                        className="bg-dark-card border border-dark-border/60 rounded-2xl overflow-hidden shadow-sm"
                    >
                        <div className="overflow-x-auto">
                            <table className="w-full text-left border-collapse">
                                <thead>
                                    <tr className="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                        <th className="py-3.5 px-5">Timestamp</th>
                                        <th className="py-3.5 px-5">Pengguna</th>
                                        <th className="py-3.5 px-5">Role</th>
                                        <th className="py-3.5 px-5">IP Address</th>
                                        <th className="py-3.5 px-5">Perangkat / Browser</th>
                                        <th className="py-3.5 px-5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-sm">
                                    {logs.data.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan="6"
                                                className="py-12 text-center text-slate-400 font-medium"
                                            >
                                                Belum ada data riwayat login.
                                            </td>
                                        </tr>
                                    ) : (
                                        logs.data.map((item) => (
                                            <tr
                                                key={item.id}
                                                className="hover:bg-slate-50/80 transition-colors"
                                            >
                                                <td className="py-3.5 px-5 whitespace-nowrap">
                                                    <div className="font-mono text-xs font-semibold text-slate-800">
                                                        {item.timestamp}
                                                    </div>
                                                    <div className="text-[11px] text-slate-400">
                                                        {item.relative_time}
                                                    </div>
                                                </td>
                                                <td className="py-3.5 px-5">
                                                    <div className="font-bold text-slate-800">
                                                        {item.username}
                                                    </div>
                                                    <div className="text-xs text-slate-500">
                                                        {item.name}{' '}
                                                        <span className="font-mono text-slate-400">
                                                            ({item.uid})
                                                        </span>
                                                    </div>
                                                </td>
                                                <td className="py-3.5 px-5">
                                                    <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 capitalize">
                                                        {item.role.replace('_', ' ')}
                                                    </span>
                                                </td>
                                                <td className="py-3.5 px-5 font-mono text-xs text-slate-600">
                                                    <span className="inline-flex items-center gap-1.5">
                                                        <Globe className="w-3.5 h-3.5 text-slate-400" />
                                                        {item.ip_address}
                                                    </span>
                                                </td>
                                                <td className="py-3.5 px-5">
                                                    <div className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                                        <Monitor className="w-3.5 h-3.5 text-slate-400" />
                                                        {item.client_summary}
                                                    </div>
                                                    <div
                                                        className="text-[11px] text-slate-400 truncate max-w-xs"
                                                        title={item.user_agent}
                                                    >
                                                        {item.user_agent}
                                                    </div>
                                                </td>
                                                <td className="py-3.5 px-5 text-right">
                                                    <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                                        <span className="w-1.5 h-1.5 rounded-full bg-emerald-500" />
                                                        SUCCESS
                                                    </span>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </motion.div>
                )}

                {/* Pagination */}
                {logs.links && logs.links.length > 3 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 bg-dark-card border border-dark-border/60 rounded-2xl px-5 py-3">
                        <span className="text-xs text-slate-500 font-medium">
                            Menampilkan {logs.from ?? 0} - {logs.to ?? 0} dari {logs.total} entri
                        </span>
                        <div className="flex flex-wrap items-center gap-1">
                            {logs.links.map((link, idx) =>
                                link.url ? (
                                    <Link
                                        key={idx}
                                        href={link.url}
                                        preserveScroll
                                        className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                                            link.active
                                                ? 'bg-teal-600 text-white'
                                                : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ) : (
                                    <span
                                        key={idx}
                                        className="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 bg-slate-50"
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                )
                            )}
                        </div>
                    </div>
                )}
            </motion.div>
        </AppLayout>
    );
}
