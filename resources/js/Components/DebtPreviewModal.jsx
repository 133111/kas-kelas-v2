import React from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { X, Calendar, CheckCircle2, AlertTriangle } from 'lucide-react';

export default function DebtPreviewModal({
    studentGroup,
    onClose,
    onSettleOne,
    onSettleAll,
    processing = false,
    formatIDR,
}) {
    return (
        <AnimatePresence>
            {studentGroup && (
                <div className="fixed inset-0 z-50 flex items-center justify-center px-4 pt-4 pb-20 text-center sm:p-0">
                    <motion.div
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        transition={{ duration: 0.18 }}
                        className="fixed inset-0 bg-black/60 backdrop-blur-sm"
                        onClick={onClose}
                    />

                    <motion.div
                        initial={{ opacity: 0, scale: 0.95, y: 16 }}
                        animate={{ opacity: 1, scale: 1, y: 0 }}
                        exit={{ opacity: 0, scale: 0.95, y: 16 }}
                        transition={{ type: 'spring', damping: 25, stiffness: 300 }}
                        className="inline-block w-full max-w-lg p-6 my-8 overflow-hidden text-left align-middle bg-dark-card border border-dark-border shadow-2xl rounded-2xl relative z-50"
                    >
                        {/* Header */}
                        <div className="flex justify-between items-start gap-3 pb-4 border-b border-dark-border/60">
                            <div className="flex items-start gap-3 min-w-0">
                                <div className="p-2.5 rounded-xl bg-rose-500/10 text-rose-500 border border-rose-500/20 shrink-0">
                                    <AlertTriangle className="w-5 h-5" />
                                </div>
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h3 className="text-base font-extrabold text-gray-100 truncate">
                                            {studentGroup.student_name}
                                        </h3>
                                        <span className="px-2 py-0.5 rounded-md bg-dark-surface border border-dark-border text-[10px] font-bold text-gray-400">
                                            Absen {studentGroup.nomor_absen}
                                        </span>
                                    </div>
                                    <p className="text-xs text-gray-400 mt-1">
                                        Rincian tunggakan {studentGroup.session_count} sesi — dihitung 1x sesuai nominal tiap sesi
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={onClose}
                                className="text-gray-400 hover:text-white p-1 rounded-lg hover:bg-dark-surface/60 transition-colors shrink-0"
                                aria-label="Tutup preview hutang"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        {/* Total Summary */}
                        <div className="mt-4 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center justify-between gap-3">
                            <div>
                                <p className="text-[10px] font-bold uppercase tracking-wider text-rose-500">
                                    Total Akumulasi Hutang
                                </p>
                                <p className="text-xs text-gray-400 font-medium">
                                    Dari {studentGroup.session_count} sesi yang belum lunas
                                </p>
                            </div>
                            <p className="text-xl font-black text-rose-500 shrink-0">
                                {formatIDR(studentGroup.total_amount)}
                            </p>
                        </div>

                        {/* Per-session Breakdown */}
                        <div className="mt-4 space-y-2.5 max-h-[300px] overflow-y-auto pr-1">
                            {studentGroup.sessions.map((item) => (
                                <div
                                    key={item.debt_id}
                                    className="p-3.5 rounded-xl bg-dark-surface/60 border border-dark-border/50 flex items-center justify-between gap-3"
                                >
                                    <div className="min-w-0 space-y-1">
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <Calendar className="w-3.5 h-3.5 text-gray-400 shrink-0" />
                                            <span className="text-xs font-extrabold text-gray-200">
                                                {item.session_date}
                                            </span>
                                            <span
                                                className={`px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider ${
                                                    item.status_type === 'absent'
                                                        ? 'bg-rose-500/15 text-rose-500'
                                                        : 'bg-amber-500/15 text-amber-600'
                                                }`}
                                            >
                                                {item.status_type === 'absent' ? 'Absen' : 'Belum'}
                                            </span>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2 text-[11px]">
                                            <span className="font-black text-rose-500">
                                                {formatIDR(item.amount)}
                                            </span>
                                            {item.akumulasi_used > 0 && (
                                                <span className="text-[10px] font-semibold text-teal-600">
                                                    (Akumulasi terpakai {formatIDR(item.akumulasi_used)} dari {formatIDR(item.session_amount)})
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        onClick={() => onSettleOne(item.debt_id)}
                                        disabled={processing}
                                        className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500 text-emerald-600 hover:text-white border border-emerald-500/25 hover:border-emerald-500 text-[11px] font-extrabold transition-all active:scale-95 disabled:opacity-50 shrink-0"
                                    >
                                        <CheckCircle2 className="w-3.5 h-3.5" />
                                        Lunasi
                                    </button>
                                </div>
                            ))}
                        </div>

                        {/* Footer Actions */}
                        <div className="mt-5 pt-4 border-t border-dark-border/50 flex flex-col-reverse sm:flex-row justify-end gap-2.5">
                            <button
                                type="button"
                                onClick={onClose}
                                className="px-4 py-2 rounded-xl bg-dark-surface hover:bg-dark-border/50 border border-dark-border text-xs font-bold text-gray-300 transition-all"
                            >
                                Tutup
                            </button>
                            {studentGroup.session_count > 1 && onSettleAll && (
                                <button
                                    type="button"
                                    onClick={() => onSettleAll(studentGroup.student_id)}
                                    disabled={processing}
                                    className="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md shadow-emerald-600/20 transition-all active:scale-95 disabled:opacity-50"
                                >
                                    <CheckCircle2 className="w-4 h-4" />
                                    Lunasi Semua ({formatIDR(studentGroup.total_amount)})
                                </button>
                            )}
                        </div>
                    </motion.div>
                </div>
            )}
        </AnimatePresence>
    );
}
