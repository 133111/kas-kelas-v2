import React, { useEffect, useRef, useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import AkumulasiLogoSvg from '@/Components/AkumulasiLogoSvg';
import DebtPreviewModal from '@/Components/DebtPreviewModal';
import { Head, Link, router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'framer-motion';
import { 
    ArrowLeft, 
    Check, 
    X, 
    AlertTriangle, 
    Lock, 
    Search,
    Calendar,
    Coins,
    Percent,
    Sparkles,
    Printer,
    FileDown,
    FileSpreadsheet,
    ChevronDown,
    Trash2,
    Eye
} from 'lucide-react';

export default function Show({ session, payments, debts, groupedDebts = [], akumulasi = [], students = [] }) {
    const [processing, setProcessing] = useState(false);
    const [search, setSearch] = useState('');
    const [filterStatus, setFilterStatus] = useState('all'); // 'all', 'paid', 'unpaid', 'absent', 'akumulasi'
    const [pdfMenuOpen, setPdfMenuOpen] = useState(false);
    const [pdfScope, setPdfScope] = useState('all'); // 'all', 'paid', 'unpaid', 'absent'
    const [previewStudentId, setPreviewStudentId] = useState(null);
    const [akumulasiModalOpen, setAkumulasiModalOpen] = useState(false);
    const [akumulasiForm, setAkumulasiForm] = useState({
        student_id: '',
        amount: '',
        pay_current_session: false,
    });
    const [akumulasiErrors, setAkumulasiErrors] = useState({});
    const pdfMenuRef = useRef(null);

    useEffect(() => {
        const handleClickOutside = (event) => {
            if (pdfMenuRef.current && !pdfMenuRef.current.contains(event.target)) {
                setPdfMenuOpen(false);
            }
        };

        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const formatIDR = (value) => {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(value);
    };

    // FIX: Gunakan router.post(url, data, options) — useForm().post() tidak mendukung
    // passing `data` sebagai option, sehingga status tidak pernah terkirim ke backend.
    const handleStatusUpdate = (studentId, status) => {
        if (session.status === 'closed') return;
        router.post(
            `/billing/${session.id}/pay/${studentId}`,
            { status },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            }
        );
    };

    const handleSettleDebt = (debtId) => {
        router.post(
            `/debts/${debtId}/settle`,
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            }
        );
    };

    const handleSettleAllStudentDebts = (studentId) => {
        router.post(
            `/debts/student/${studentId}/settle-all`,
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => setPreviewStudentId(null),
            }
        );
    };

    const activeDebtGroups = groupedDebts.length > 0
        ? groupedDebts
        : Object.values(
            debts.reduce((acc, debt) => {
                if (!acc[debt.student_id]) {
                    acc[debt.student_id] = {
                        student_id: debt.student_id,
                        student_name: debt.student_name,
                        nomor_absen: debt.nomor_absen ?? '-',
                        total_amount: 0,
                        session_count: 0,
                        sessions: [],
                    };
                }
                acc[debt.student_id].total_amount += Number(debt.amount) || 0;
                acc[debt.student_id].session_count += 1;
                acc[debt.student_id].sessions.push({
                    debt_id: debt.id,
                    billing_session_id: debt.billing_session_id,
                    session_date: debt.from_session_date,
                    session_amount: debt.session_amount ?? debt.amount,
                    amount: debt.amount,
                    akumulasi_used: debt.akumulasi_used ?? 0,
                    status_type: debt.status_type,
                });
                return acc;
            }, {})
        );

    const previewStudentGroup = previewStudentId !== null
        ? activeDebtGroups.find((g) => g.student_id === previewStudentId) || null
        : null;

    const handleCloseSession = () => {
        if (confirm('Apakah Anda yakin ingin menutup sesi penagihan ini? Sesi yang ditutup tidak dapat diubah status pembayarannya lagi, dan siswa yang belum bayar tetap tercatat sesuai nominal sesi.')) {
            router.post(
                `/billing/${session.id}/close`,
                {},
                {
                    preserveScroll: true,
                    onStart: () => setProcessing(true),
                    onFinish: () => setProcessing(false),
                }
            );
        }
    };

    const openAkumulasiModal = (studentId = '') => {
        const defaultStudentId = studentId
            ? String(studentId)
            : (students[0]?.id ? String(students[0].id) : '');
        const relatedPayment = payments.find((p) => String(p.student_id) === defaultStudentId);
        const canPayCurrent = session.status === 'open' && relatedPayment?.status === 'unpaid';

        setAkumulasiForm({
            student_id: defaultStudentId,
            amount: '',
            pay_current_session: canPayCurrent,
        });
        setAkumulasiErrors({});
        setAkumulasiModalOpen(true);
    };

    const closeAkumulasiModal = () => {
        setAkumulasiModalOpen(false);
        setAkumulasiErrors({});
    };

    const handleAkumulasiStudentChange = (newStudentId) => {
        const relatedPayment = payments.find((p) => String(p.student_id) === String(newStudentId));
        const canPayCurrent = session.status === 'open' && relatedPayment?.status === 'unpaid';
        setAkumulasiForm((prev) => ({
            ...prev,
            student_id: newStudentId,
            pay_current_session: canPayCurrent,
        }));
    };

    const handleAkumulasiSubmit = (e) => {
        e.preventDefault();
        router.post(
            '/akumulasi',
            {
                student_id: akumulasiForm.student_id,
                amount: akumulasiForm.amount,
                billing_session_id: session.id,
                pay_current_session: akumulasiForm.pay_current_session,
            },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errors) => setAkumulasiErrors(errors),
                onSuccess: () => closeAkumulasiModal(),
            }
        );
    };

    const handleDeleteAkumulasi = (item) => {
        if (!confirm(`Hapus catatan akumulasi milik ${item.student_name}?`)) return;
        router.delete(`/akumulasi/${item.id}`, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    // Filter payments
    const filteredPayments = payments.filter(payment => {
        const matchesSearch = payment.student_name.toLowerCase().includes(search.toLowerCase());
        const matchesStatus = filterStatus === 'all' || payment.status === filterStatus;
        return matchesSearch && matchesStatus;
    });

    // Filter akumulasi
    const filteredAkumulasi = akumulasi.filter(item => {
        return item.student_name.toLowerCase().includes(search.toLowerCase());
    });

    const selectedStudentForModal = students.find((s) => String(s.id) === String(akumulasiForm.student_id));
    const selectedPaymentForModal = payments.find((p) => String(p.student_id) === String(akumulasiForm.student_id));
    const canPayCurrentForModal = session.status === 'open' && selectedPaymentForModal?.status === 'unpaid';
    const currentNeededForModal = canPayCurrentForModal
        ? Math.max(0, Number(session.amount_per_student) - Number(selectedPaymentForModal?.amount || 0))
        : 0;
    const parsedModalAmount = Math.max(0, parseInt(akumulasiForm.amount || '0', 10) || 0);
    const projectedSaldoAfterModal = Math.max(
        0,
        Number(selectedStudentForModal?.sisa_saldo || 0)
            + parsedModalAmount
            - (akumulasiForm.pay_current_session && canPayCurrentForModal ? currentNeededForModal : 0)
    );
    const projectedSessionsCount = session.amount_per_student > 0
        ? Math.floor(projectedSaldoAfterModal / session.amount_per_student)
        : 0;

    const percent = payments.length > 0 
        ? Math.round((session.paid_count / payments.length) * 100) 
        : 0;

    return (
        <AppLayout header={`Sesi Penagihan - ${session.billing_date_formatted}`}>
            <Head title={`Sesi Penagihan ${session.billing_date_formatted}`} />

            <div className="space-y-8">
                {/* Header Section */}
                <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <Link
                        href="/billing"
                        className="inline-flex items-center gap-2 text-xs font-bold text-gray-500 hover:text-white transition-colors"
                    >
                        <ArrowLeft className="w-4 h-4" />
                        Kembali ke Sesi
                    </Link>

                    <div className="flex flex-wrap items-center gap-3 w-full sm:w-auto justify-end">
                        {/* Cetak Laporan PDF (Format Tabel Excel) */}
                        <div ref={pdfMenuRef} className="relative inline-flex items-stretch">
                            <a
                                href={`/billing/${session.id}/pdf?status=${pdfScope}`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-l-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md shadow-emerald-600/20 transition-all active:scale-95 shrink-0"
                                title="Cetak Laporan Kas Kelas PDF (Format Tabel Excel)"
                            >
                                <Printer className="w-4 h-4" />
                                <span>Cetak PDF</span>
                            </a>
                            <button
                                type="button"
                                onClick={() => setPdfMenuOpen((prev) => !prev)}
                                className="inline-flex items-center px-2.5 py-2.5 rounded-r-xl bg-emerald-700 hover:bg-emerald-800 text-white border-l border-emerald-500/40 shadow-md shadow-emerald-600/20 transition-all"
                                title="Opsi & Filter Cetak PDF"
                                aria-expanded={pdfMenuOpen}
                                aria-label="Toggle Opsi Cetak PDF"
                            >
                                <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${pdfMenuOpen ? 'rotate-180' : ''}`} />
                            </button>

                            <AnimatePresence>
                                {pdfMenuOpen && (
                                    <motion.div
                                        initial={{ opacity: 0, y: 8, scale: 0.96 }}
                                        animate={{ opacity: 1, y: 0, scale: 1 }}
                                        exit={{ opacity: 0, y: 8, scale: 0.96 }}
                                        transition={{ duration: 0.15 }}
                                        className="absolute right-0 top-full mt-2 w-72 rounded-2xl bg-dark-card border border-dark-border shadow-2xl p-4 z-40 space-y-3"
                                    >
                                        <div className="flex items-center gap-2 pb-2 border-b border-dark-border/60">
                                            <div className="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-600">
                                                <FileSpreadsheet className="w-4 h-4" />
                                            </div>
                                            <div>
                                                <p className="text-xs font-extrabold text-gray-100">Laporan PDF Tabel Excel</p>
                                                <p className="text-[10px] text-gray-400">Pilih data siswa yang ingin dicetak</p>
                                            </div>
                                        </div>

                                        <div className="space-y-1">
                                            {[
                                                { id: 'all', label: 'Semua Status (Bayar, Belum, Absen)' },
                                                { id: 'paid', label: 'Hanya Siswa Lunas' },
                                                { id: 'unpaid', label: 'Hanya Siswa Belum Bayar' },
                                                { id: 'absent', label: 'Hanya Siswa Absen / Hutang' },
                                            ].map((opt) => (
                                                <button
                                                    key={opt.id}
                                                    type="button"
                                                    onClick={() => setPdfScope(opt.id)}
                                                    className={`w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition-all text-left ${
                                                        pdfScope === opt.id
                                                            ? 'bg-emerald-500/10 text-emerald-700 border border-emerald-500/30'
                                                            : 'text-gray-300 hover:bg-dark-surface border border-transparent'
                                                    }`}
                                                >
                                                    <span>{opt.label}</span>
                                                    {pdfScope === opt.id && <Check className="w-3.5 h-3.5 text-emerald-600 shrink-0" />}
                                                </button>
                                            ))}
                                        </div>

                                        <div className="pt-2 border-t border-dark-border/60 grid grid-cols-2 gap-2">
                                            <a
                                                href={`/billing/${session.id}/pdf?status=${pdfScope}`}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                onClick={() => setPdfMenuOpen(false)}
                                                className="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all"
                                            >
                                                <Printer className="w-3.5 h-3.5" />
                                                Buka / Cetak
                                            </a>
                                            <a
                                                href={`/billing/${session.id}/pdf?status=${pdfScope}&download=1`}
                                                onClick={() => setPdfMenuOpen(false)}
                                                className="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-dark-surface hover:bg-dark-border/50 text-gray-200 border border-dark-border text-xs font-bold transition-all"
                                            >
                                                <FileDown className="w-3.5 h-3.5" />
                                                Unduh PDF
                                            </a>
                                        </div>
                                    </motion.div>
                                )}
                            </AnimatePresence>
                        </div>

                        {session.status === 'open' ? (
                            <button
                                onClick={handleCloseSession}
                                disabled={processing}
                                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 hover:bg-amber-500/20 hover:border-amber-500/40 font-bold text-sm shadow-md transition-all active:scale-95 shrink-0"
                            >
                                <Lock className="w-4 h-4" />
                                Tutup Sesi Penagihan
                            </button>
                        ) : (
                            <span className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gray-500/10 text-gray-400 border border-gray-500/20 font-bold text-sm select-none">
                                <Lock className="w-4 h-4" />
                                Sesi Terkunci
                            </span>
                        )}
                    </div>
                </div>

                {/* Dashboard Stats */}
                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {/* Stat: Total Terkumpul */}
                    <div className="p-6 rounded-2xl bg-dark-card border border-dark-border/60 flex items-center justify-between shadow-lg relative overflow-hidden group">
                        <div className="space-y-1">
                            <span className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Uang Terkumpul Sesi Ini</span>
                            <h3 className="text-2xl font-black text-emerald-400">{formatIDR(session.total_collected)}</h3>
                            <p className="text-[11px] text-gray-500 font-medium">Berdasarkan data siswa bertanda Lunas</p>
                        </div>
                        <div className="p-3.5 rounded-xl bg-emerald-500/10 text-emerald-400">
                            <Coins className="w-6 h-6" />
                        </div>
                    </div>

                    {/* Stat: Progress */}
                    <div className="p-6 rounded-2xl bg-dark-card border border-dark-border/60 flex flex-col justify-between shadow-lg relative overflow-hidden group">
                        <div className="flex justify-between items-start">
                            <div className="space-y-1">
                                <span className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Tingkat Kelunasan</span>
                                <h3 className="text-2xl font-black text-gray-100">{percent}%</h3>
                            </div>
                            <div className="p-3 rounded-xl bg-teal-500/10 text-accent-teal">
                                <Percent className="w-5 h-5" />
                            </div>
                        </div>
                        <div className="mt-4 space-y-1">
                            <div className="w-full h-2 rounded-full bg-dark-surface overflow-hidden">
                                <div 
                                    className="bg-gradient-to-r from-accent-teal to-emerald-400 h-full rounded-full transition-all duration-500" 
                                    style={{ width: `${percent}%` }}
                                />
                            </div>
                            <div className="flex justify-between text-[10px] text-gray-500 font-semibold">
                                <span>{session.paid_count} Lunas</span>
                                <span>{session.unpaid_count} Belum</span>
                                <span>{session.absent_count} Absen</span>
                            </div>
                        </div>
                    </div>

                    {/* Stat: Keterangan / Notes */}
                    <div className="p-6 rounded-2xl bg-dark-card border border-dark-border/60 flex items-center gap-4 shadow-lg">
                        <div className="p-3.5 rounded-xl bg-indigo-500/10 text-accent-indigo shrink-0">
                            <Calendar className="w-6 h-6" />
                        </div>
                        <div className="min-w-0">
                            <span className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Detail Sesi</span>
                            <p className="text-sm font-bold text-gray-300 mt-1 truncate">
                                Dibuat oleh: <span className="text-gray-100 font-extrabold">{session.created_by}</span>
                            </p>
                            <p className="text-xs text-gray-400 mt-0.5 truncate">{session.notes || 'Tidak ada catatan tambahan.'}</p>
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    {/* Main Students Table (2/3 col) */}
                    <div className="lg:col-span-2 space-y-4">
                        {/* Table Header / Filter Tool */}
                        <div className="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3 bg-dark-card border border-dark-border/60 rounded-xl p-4">
                            {/* Search */}
                            <div className="relative flex-1">
                                <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-500" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={e => setSearch(e.target.value)}
                                    placeholder={filterStatus === 'akumulasi' ? 'Cari nama siswa di akumulasi...' : 'Cari nama siswa...'}
                                    className="w-full bg-dark-bg/60 border border-dark-border/40 focus:border-accent-teal focus:ring-1 focus:ring-accent-teal/30 rounded-xl pl-10 pr-4 py-2 text-xs text-gray-300 placeholder-gray-500 transition-all"
                                />
                            </div>

                            {/* Filters Tab */}
                            <div className="flex items-center gap-1.5 overflow-x-auto">
                                {[
                                    { id: 'all', label: 'Semua' },
                                    { id: 'paid', label: 'Lunas' },
                                    { id: 'unpaid', label: 'Belum' },
                                    { id: 'absent', label: 'Absen' },
                                    { id: 'akumulasi', label: 'Akumulasi', count: akumulasi.length },
                                ].map(tab => (
                                    <button
                                        key={tab.id}
                                        type="button"
                                        onClick={() => setFilterStatus(tab.id)}
                                        className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap ${
                                            filterStatus === tab.id
                                                ? 'bg-dark-surface text-accent-teal border border-accent-teal/20'
                                                : 'text-gray-400 hover:text-gray-200 border border-transparent'
                                        }`}
                                    >
                                        {tab.id === 'akumulasi' && (
                                            <AkumulasiLogoSvg className="w-3.5 h-3.5 shrink-0" />
                                        )}
                                        <span>{tab.label}</span>
                                        {typeof tab.count === 'number' && tab.count > 0 && (
                                            <span className="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold bg-emerald-500/15 text-emerald-500">
                                                {tab.count}
                                            </span>
                                        )}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Students or Akumulasi Table */}
                        {filterStatus === 'akumulasi' ? (
                            <div className="bg-dark-card border border-dark-border/60 rounded-2xl overflow-hidden shadow-xl">
                                <div className="px-6 py-4 border-b border-dark-border/60 bg-dark-surface/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div className="flex items-center gap-3">
                                        <div className="p-2 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
                                            <AkumulasiLogoSvg className="w-6 h-6" />
                                        </div>
                                        <div>
                                            <h3 className="text-sm font-extrabold text-gray-100">Daftar Akumulasi Siswa</h3>
                                            <p className="text-[11px] text-gray-400">
                                                Hanya mencatat siswa yang diisi dari form akumulasi. Saldo otomatis memotong penagihan sesi berikutnya.
                                            </p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => openAkumulasiModal()}
                                        className="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-accent-teal to-emerald-500 hover:from-teal-500 hover:to-emerald-600 text-white font-extrabold text-xs shadow-md shadow-emerald-500/20 transition-all active:scale-95 shrink-0"
                                    >
                                        <AkumulasiLogoSvg className="w-4 h-4" />
                                        <span>Tambah Akumulasi</span>
                                    </button>
                                </div>

                                <div className="overflow-x-auto">
                                    <table className="w-full text-left border-collapse">
                                        <thead>
                                            <tr className="border-b border-dark-border/60 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-dark-surface/30">
                                                <th className="py-4 px-6 text-center w-16">Absen</th>
                                                <th className="py-4 px-4">Nama</th>
                                                <th className="py-4 px-4 text-right w-40">Total Bayar</th>
                                                <th className="py-4 px-4 text-right w-52">Masa Tersisa</th>
                                                <th className="py-4 px-6 text-center w-40">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-dark-border/30 text-sm font-medium text-gray-300">
                                            {filteredAkumulasi.length === 0 ? (
                                                <tr>
                                                    <td colSpan="5" className="py-12 px-6 text-center">
                                                        <div className="flex flex-col items-center justify-center gap-3">
                                                            <AkumulasiLogoSvg className="w-10 h-10 opacity-80" />
                                                            <div className="space-y-1">
                                                                <p className="text-sm font-bold text-gray-300">
                                                                    {search ? 'Siswa tidak ditemukan di daftar akumulasi.' : 'Belum ada siswa di daftar akumulasi.'}
                                                                </p>
                                                                <p className="text-xs text-gray-500">
                                                                    Klik tombol Tambah Akumulasi atau ikon SVG di tabel siswa untuk mencatat siswa yang bayar lebih.
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            ) : (
                                                filteredAkumulasi.map((item) => {
                                                    const isShort = item.sisa_saldo > 0 && item.sisa_saldo < session.amount_per_student;
                                                    return (
                                                        <tr key={item.id} className="hover:bg-dark-surface/10 transition-colors">
                                                            <td className="py-4 px-6 text-center font-bold text-gray-400 bg-dark-surface/10">
                                                                {item.nomor_absen}
                                                            </td>
                                                            <td className="py-4 px-4">
                                                                <p className="font-bold text-gray-200">{item.student_name}</p>
                                                                {item.updated_at && (
                                                                    <p className="text-[10px] text-gray-500">Update: {item.updated_at}</p>
                                                                )}
                                                            </td>
                                                            <td className="py-4 px-4 text-right font-extrabold text-gray-200">
                                                                {formatIDR(item.total_bayar)}
                                                            </td>
                                                            <td className="py-4 px-4 text-right">
                                                                <div className="inline-flex flex-col items-end">
                                                                    <span className={`font-black ${
                                                                        item.sisa_saldo <= 0
                                                                            ? 'text-gray-500'
                                                                            : isShort
                                                                                ? 'text-amber-500'
                                                                                : 'text-emerald-500'
                                                                    }`}>
                                                                        {formatIDR(item.sisa_saldo)}
                                                                    </span>
                                                                    <span className="text-[10px] font-semibold text-gray-500">
                                                                        {item.sisa_saldo <= 0
                                                                            ? 'Saldo habis'
                                                                            : isShort
                                                                                ? `Kurang ${formatIDR(session.amount_per_student - item.sisa_saldo)} / sesi`
                                                                                : `~${item.remaining_sessions}x sesi lagi`}
                                                                    </span>
                                                                </div>
                                                            </td>
                                                            <td className="py-4 px-6 text-center">
                                                                <div className="flex items-center justify-center gap-2">
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => openAkumulasiModal(item.student_id)}
                                                                        disabled={processing}
                                                                        className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-teal-500/10 hover:bg-teal-500/20 text-accent-teal border border-teal-500/20 text-xs font-bold transition-all active:scale-95"
                                                                        title="Tambah saldo akumulasi siswa ini"
                                                                    >
                                                                        <AkumulasiLogoSvg className="w-4 h-4" />
                                                                        <span>Tambah</span>
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => handleDeleteAkumulasi(item)}
                                                                        disabled={processing}
                                                                        className="p-1.5 rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-500/10 border border-transparent hover:border-rose-500/20 transition-all"
                                                                        title="Hapus dari daftar akumulasi"
                                                                    >
                                                                        <Trash2 className="w-4 h-4" />
                                                                    </button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    );
                                                })
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        ) : (
                            <div className="bg-dark-card border border-dark-border/60 rounded-2xl overflow-hidden shadow-xl">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left border-collapse">
                                        <thead>
                                            <tr className="border-b border-dark-border/60 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-dark-surface/30">
                                                <th className="py-4 px-6 text-center w-16">Absen</th>
                                                <th className="py-4 px-4">Nama Siswa</th>
                                                <th className="py-4 px-4 text-center w-36">Akumulasi</th>
                                                <th className="py-4 px-4 text-center w-36">Status</th>
                                                <th className="py-4 px-6 text-center w-60">Aksi Pembayaran</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-dark-border/30 text-sm font-medium text-gray-300">
                                            {filteredPayments.length === 0 ? (
                                                <tr>
                                                    <td colSpan="5" className="py-12 text-center text-gray-500 font-semibold">
                                                        Siswa tidak ditemukan.
                                                    </td>
                                                </tr>
                                            ) : (
                                                filteredPayments.map((payment) => (
                                                    <tr key={payment.id} className="hover:bg-dark-surface/10 transition-colors">
                                                        <td className="py-4 px-6 text-center font-bold text-gray-400 bg-dark-surface/10">
                                                            {payment.nomor_absen}
                                                        </td>
                                                        <td className="py-4 px-4">
                                                            <div className="font-bold text-gray-200">{payment.student_name}</div>
                                                            {payment.status === 'unpaid' && payment.akumulasi_used > 0 && payment.shortfall > 0 && (
                                                                <p className="text-[11px] font-bold mt-0.5 text-amber-600">
                                                                    Saldo akumulasi terpakai {formatIDR(payment.akumulasi_used)} • Kurang {formatIDR(payment.shortfall)}
                                                                </p>
                                                            )}
                                                            {payment.status === 'paid' && payment.akumulasi_used > 0 && (
                                                                <p className="text-[11px] font-semibold text-teal-600 mt-0.5">
                                                                    Terlunasi otomatis dari akumulasi
                                                                </p>
                                                            )}
                                                        </td>
                                                        <td className="py-4 px-4 text-center">
                                                            <button
                                                                type="button"
                                                                onClick={() => openAkumulasiModal(payment.student_id)}
                                                                className={`inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-bold border transition-all active:scale-95 ${
                                                                    payment.akumulasi_sisa > 0
                                                                        ? 'bg-emerald-500/10 text-emerald-600 border-emerald-500/25 hover:bg-emerald-500/20'
                                                                        : 'bg-dark-surface/60 text-gray-400 border-dark-border/50 hover:border-accent-teal/40 hover:text-accent-teal'
                                                                }`}
                                                                title={
                                                                    payment.akumulasi_sisa > 0
                                                                        ? `Sisa akumulasi: ${formatIDR(payment.akumulasi_sisa)} (klik untuk tambah)`
                                                                        : 'Catat pembayaran akumulasi (lebih dari 1 sesi)'
                                                                }
                                                            >
                                                                <AkumulasiLogoSvg className="w-4 h-4 shrink-0" />
                                                                <span>
                                                                    {payment.akumulasi_sisa > 0
                                                                        ? formatIDR(payment.akumulasi_sisa)
                                                                        : 'Catat'}
                                                                </span>
                                                            </button>
                                                        </td>
                                                        <td className="py-4 px-4 text-center">
                                                            <div className="inline-flex flex-col items-center gap-1">
                                                                <span className={`inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider ${
                                                                    payment.status === 'paid' 
                                                                        ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/10' 
                                                                        : payment.status === 'absent'
                                                                        ? 'bg-rose-500/15 text-rose-400 border border-rose-500/10'
                                                                        : 'bg-amber-500/15 text-amber-400 border border-amber-500/10'
                                                                }`}>
                                                                    {payment.status === 'paid' ? 'Lunas' : payment.status === 'absent' ? 'Absen' : 'Belum'}
                                                                </span>
                                                                {payment.status === 'unpaid' && payment.akumulasi_used > 0 && payment.shortfall > 0 && (
                                                                    <span className="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-500/15 text-amber-600 border border-amber-500/25">
                                                                        Kurang {formatIDR(payment.shortfall)}
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </td>
                                                        <td className="py-4 px-6 text-center">
                                                            <div className="flex items-center justify-center gap-1.5">
                                                                {/* Button: Bayar */}
                                                                <button
                                                                    onClick={() => handleStatusUpdate(payment.student_id, 'paid')}
                                                                    disabled={session.status === 'closed' || processing}
                                                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all active:scale-95 ${
                                                                        payment.status === 'paid'
                                                                            ? 'bg-emerald-600 text-white font-extrabold shadow-md shadow-emerald-500/10'
                                                                            : 'bg-dark-surface hover:bg-emerald-500/15 text-emerald-600 hover:text-emerald-700 border border-dark-border/40 hover:border-emerald-500/30'
                                                                    } disabled:opacity-50 disabled:scale-100`}
                                                                >
                                                                    Bayar
                                                                </button>

                                                                {/* Button: Belum */}
                                                                <button
                                                                    onClick={() => handleStatusUpdate(payment.student_id, 'unpaid')}
                                                                    disabled={session.status === 'closed' || processing}
                                                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all active:scale-95 ${
                                                                        payment.status === 'unpaid'
                                                                            ? 'bg-amber-500 text-slate-900 font-extrabold shadow-md shadow-amber-500/10'
                                                                            : 'bg-dark-surface hover:bg-amber-500/15 text-amber-600 hover:text-amber-700 border border-dark-border/40 hover:border-amber-500/30'
                                                                    } disabled:opacity-50 disabled:scale-100`}
                                                                >
                                                                    Belum
                                                                </button>

                                                                {/* Button: Absen */}
                                                                <button
                                                                    onClick={() => handleStatusUpdate(payment.student_id, 'absent')}
                                                                    disabled={session.status === 'closed' || processing}
                                                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all active:scale-95 ${
                                                                        payment.status === 'absent'
                                                                            ? 'bg-rose-600 text-white font-extrabold shadow-md shadow-rose-500/10'
                                                                            : 'bg-dark-surface hover:bg-rose-500/15 text-rose-600 hover:text-rose-700 border border-dark-border/40 hover:border-rose-500/30'
                                                                    } disabled:opacity-50 disabled:scale-100`}
                                                                    title="Tandai absen, tercatat hutang 1x sesi"
                                                                >
                                                                    Absen
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Sidebar section: Outstanding Debts (1/3 col) */}
                    <div className="space-y-6">
                        {/* Information Warning Box */}
                        <div className="p-5 rounded-2xl bg-gradient-to-tr from-rose-500/15 to-amber-500/5 border border-rose-500/20 text-rose-400 space-y-2.5">
                            <div className="flex items-center gap-2 font-bold text-sm">
                                <AlertTriangle className="w-5 h-5 shrink-0" />
                                <h4>Aturan Hutang &amp; Tunggakan</h4>
                            </div>
                            <p className="text-xs leading-relaxed text-gray-400 font-medium">
                                Siswa berstatus <span className="text-amber-500 font-bold">Belum</span> maupun <span className="text-rose-400 font-bold">Absen</span> tercatat hutang sesuai nominal sesi (<span className="text-gray-200 font-bold">{formatIDR(session.amount_per_student)}</span>) tanpa penggandaan. Jika menunggak di beberapa sesi, nominal hutang dijumlahkan dari masing-masing sesi dan dapat dilunasi per sesi yang terhutang.
                            </p>
                        </div>

                        {/* Debts List Card */}
                        <div className="bg-dark-card border border-dark-border/60 rounded-2xl p-5 space-y-4 shadow-xl">
                            <div>
                                <h3 className="text-base font-bold text-gray-200 flex items-center gap-2">
                                    <Sparkles className="w-5 h-5 text-accent-indigo" />
                                    Daftar Hutang / Tunggakan
                                </h3>
                                <p className="text-xs text-gray-500 mt-1">
                                    Terakumulasi 1 tampilan per siswa. Klik siswa untuk preview tanggal &amp; rincian hutang per sesi.
                                </p>
                            </div>

                            <div className="space-y-3 max-h-[420px] overflow-y-auto pr-1">
                                {activeDebtGroups.length === 0 ? (
                                    <p className="text-xs text-gray-500 text-center py-6 font-semibold">Tidak ada tunggakan kas aktif.</p>
                                ) : (
                                    activeDebtGroups.map((group) => (
                                        <button
                                            key={group.student_id}
                                            type="button"
                                            onClick={() => setPreviewStudentId(group.student_id)}
                                            className="w-full text-left p-3.5 rounded-xl bg-dark-surface/50 hover:bg-dark-surface border border-dark-border/40 hover:border-rose-500/30 flex items-center justify-between gap-3 transition-all group active:scale-[0.99]"
                                        >
                                            <div className="min-w-0 space-y-1">
                                                <div className="flex items-center gap-2">
                                                    <span className="text-[10px] font-bold text-gray-500 bg-dark-bg px-1.5 py-0.5 rounded border border-dark-border/60 shrink-0">
                                                        {group.nomor_absen}
                                                    </span>
                                                    <p className="text-sm font-bold text-gray-200 truncate group-hover:text-white">
                                                        {group.student_name}
                                                    </p>
                                                </div>
                                                <div className="flex flex-wrap items-center gap-1.5 text-[10px] text-gray-500">
                                                    <span className="px-1.5 py-0.5 rounded bg-rose-500/15 text-rose-500 font-bold">
                                                        {group.session_count} Sesi
                                                    </span>
                                                    <span className="font-semibold">
                                                        Klik untuk lihat tanggal
                                                    </span>
                                                </div>
                                            </div>

                                            <div className="flex flex-col items-end shrink-0 gap-1">
                                                <p className="text-sm font-black text-rose-500">
                                                    {formatIDR(group.total_amount)}
                                                </p>
                                                <span className="inline-flex items-center gap-1 text-[10px] font-bold text-accent-teal group-hover:translate-x-0.5 transition-transform">
                                                    <Eye className="w-3 h-3" />
                                                    Preview
                                                </span>
                                            </div>
                                        </button>
                                    ))
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* Modal Form Akumulasi Kas */}
            <AnimatePresence>
                {akumulasiModalOpen && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center px-4 pt-4 pb-20 text-center sm:p-0">
                        <motion.div
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            transition={{ duration: 0.2 }}
                            className="fixed inset-0 transition-opacity bg-black/60 backdrop-blur-sm"
                            onClick={closeAkumulasiModal}
                        />

                        <motion.div
                            initial={{ opacity: 0, scale: 0.95, y: 20 }}
                            animate={{ opacity: 1, scale: 1, y: 0 }}
                            exit={{ opacity: 0, scale: 0.95, y: 20 }}
                            transition={{ type: 'spring', damping: 25, stiffness: 300 }}
                            className="inline-block w-full max-w-lg p-6 my-8 overflow-hidden text-left align-middle transition-all transform bg-dark-card border border-dark-border shadow-2xl rounded-2xl relative z-50"
                        >
                            <div className="flex justify-between items-start pb-4 border-b border-dark-border/50">
                                <div className="flex items-center gap-3">
                                    <div className="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
                                        <AkumulasiLogoSvg className="w-7 h-7" />
                                    </div>
                                    <div>
                                        <h3 className="text-base font-extrabold text-gray-100">
                                            Catat Akumulasi Kas Siswa
                                        </h3>
                                        <p className="text-xs text-gray-400 mt-0.5">
                                            Input siswa yang membayar kas lebih dari 1 sesi sekaligus
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={closeAkumulasiModal}
                                    className="text-gray-400 hover:text-white p-1 rounded-lg hover:bg-dark-surface/50 transition-colors"
                                >
                                    <X className="w-5 h-5" />
                                </button>
                            </div>

                            <form onSubmit={handleAkumulasiSubmit} className="mt-5 space-y-4">
                                {/* Select Student */}
                                <div className="space-y-1.5">
                                    <label className="text-[11px] font-extrabold text-gray-400 uppercase tracking-wider block">
                                        Pilih Siswa
                                    </label>
                                    <select
                                        value={akumulasiForm.student_id}
                                        onChange={(e) => handleAkumulasiStudentChange(e.target.value)}
                                        className="w-full bg-dark-bg/60 border border-dark-border/60 focus:border-accent-teal focus:ring-1 focus:ring-accent-teal/30 rounded-xl px-3.5 py-2.5 text-xs font-bold text-gray-200"
                                        required
                                    >
                                        <option value="" disabled>-- Pilih Siswa --</option>
                                        {students.map((student) => (
                                            <option key={student.id} value={student.id}>
                                                {student.nomor_absen}. {student.name}
                                                {student.sisa_saldo > 0 ? ` (Sisa: ${formatIDR(student.sisa_saldo)})` : ''}
                                            </option>
                                        ))}
                                    </select>
                                    {akumulasiErrors.student_id && (
                                        <p className="text-xs text-rose-500 font-semibold">{akumulasiErrors.student_id}</p>
                                    )}
                                </div>

                                {/* Nominal */}
                                <div className="space-y-1.5">
                                    <label className="text-[11px] font-extrabold text-gray-400 uppercase tracking-wider block">
                                        Nominal Pembayaran (Rp)
                                    </label>
                                    <div className="relative">
                                        <span className="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-extrabold text-gray-500">Rp</span>
                                        <input
                                            type="number"
                                            min="500"
                                            step="500"
                                            value={akumulasiForm.amount}
                                            onChange={(e) => setAkumulasiForm((prev) => ({ ...prev, amount: e.target.value }))}
                                            placeholder="Contoh: 10000"
                                            className="w-full bg-dark-bg/60 border border-dark-border/60 focus:border-accent-teal focus:ring-1 focus:ring-accent-teal/30 rounded-xl pl-10 pr-4 py-2.5 text-sm font-extrabold text-gray-200 placeholder-gray-500"
                                            required
                                        />
                                    </div>
                                    {/* Quick presets */}
                                    <div className="flex flex-wrap gap-1.5 pt-1">
                                        {[2, 3, 5, 10].map((mult) => {
                                            const presetVal = Number(session.amount_per_student) * mult;
                                            return (
                                                <button
                                                    key={mult}
                                                    type="button"
                                                    onClick={() => setAkumulasiForm((prev) => ({ ...prev, amount: String(presetVal) }))}
                                                    className="px-2.5 py-1 rounded-lg bg-dark-surface hover:bg-emerald-500/15 border border-dark-border/60 hover:border-emerald-500/30 text-[11px] font-bold text-gray-300 hover:text-emerald-600 transition-all"
                                                >
                                                    {mult}x ({formatIDR(presetVal)})
                                                </button>
                                            );
                                        })}
                                    </div>
                                    {akumulasiErrors.amount && (
                                        <p className="text-xs text-rose-500 font-semibold">{akumulasiErrors.amount}</p>
                                    )}
                                </div>

                                {/* Optional: Pay current open session */}
                                {canPayCurrentForModal && (
                                    <label className="flex items-start gap-2.5 p-3 rounded-xl bg-dark-surface/60 border border-dark-border/60 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            checked={akumulasiForm.pay_current_session}
                                            onChange={(e) => setAkumulasiForm((prev) => ({ ...prev, pay_current_session: e.target.checked }))}
                                            className="mt-0.5 rounded border-dark-border text-accent-teal focus:ring-accent-teal/40"
                                        />
                                        <div className="text-xs">
                                            <p className="font-bold text-gray-200">
                                                Sekaligus lunasi sesi ini (-{formatIDR(currentNeededForModal)})
                                            </p>
                                            <p className="text-[11px] text-gray-400">
                                                Tagihan sesi tanggal {session.billing_date_formatted} langsung ditandai Lunas, sisanya disimpan untuk sesi berikutnya.
                                            </p>
                                        </div>
                                    </label>
                                )}

                                {/* Live preview */}
                                {parsedModalAmount > 0 && (
                                    <div className="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs space-y-1">
                                        <div className="flex justify-between font-bold text-emerald-700">
                                            <span>Estimasi Masa Tersisa:</span>
                                            <span>{formatIDR(projectedSaldoAfterModal)}</span>
                                        </div>
                                        <p className="text-[11px] text-gray-400">
                                            Cukup untuk otomatis melunasi <span className="font-bold text-emerald-600">{projectedSessionsCount}x sesi</span> berikutnya (tarif {formatIDR(session.amount_per_student)}/sesi).
                                        </p>
                                    </div>
                                )}

                                <div className="pt-3 border-t border-dark-border/40 flex justify-end gap-3">
                                    <button
                                        type="button"
                                        onClick={closeAkumulasiModal}
                                        className="px-4 py-2 rounded-xl bg-dark-surface hover:bg-dark-surface/80 border border-dark-border text-xs font-bold text-gray-300 transition-all"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={processing || !akumulasiForm.student_id || !akumulasiForm.amount}
                                        className="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-gradient-to-r from-accent-teal to-emerald-500 hover:from-teal-500 hover:to-emerald-600 text-white font-extrabold text-xs shadow-md shadow-emerald-500/20 transition-all active:scale-95 disabled:opacity-50"
                                    >
                                        <AkumulasiLogoSvg className="w-4 h-4" />
                                        <span>{processing ? 'Menyimpan...' : 'Simpan Akumulasi'}</span>
                                    </button>
                                </div>
                            </form>
                        </motion.div>
                    </div>
                )}
            </AnimatePresence>

            {/* Modal Preview Rincian Hutang Per Siswa */}
            <DebtPreviewModal
                studentGroup={previewStudentGroup}
                onClose={() => setPreviewStudentId(null)}
                onSettleOne={handleSettleDebt}
                onSettleAll={handleSettleAllStudentDebts}
                processing={processing}
                formatIDR={formatIDR}
            />
        </AppLayout>
    );
}
