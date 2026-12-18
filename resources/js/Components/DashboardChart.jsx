import React from 'react';
import {
    AreaChart,
    Area,
    XAxis,
    YAxis,
    CartesianGrid,
    Tooltip,
    ResponsiveContainer,
} from 'recharts';

function CustomTooltip({ active, payload, label, formatIDR }) {
    if (active && payload && payload.length) {
        return (
            <div className="bg-dark-surface/95 border border-dark-border px-4 py-3 rounded-xl shadow-xl">
                <p className="text-xs font-semibold text-gray-400 mb-1.5">{label}</p>
                <p className="text-sm font-semibold text-emerald-400">
                    Pemasukan: {formatIDR(payload[0]?.value ?? 0)}
                </p>
                <p className="text-sm font-semibold text-amber-400">
                    Pengeluaran: {formatIDR(payload[1]?.value ?? 0)}
                </p>
            </div>
        );
    }
    return null;
}

export default function DashboardChart({ monthlyData, formatIDR }) {
    return (
        <ResponsiveContainer width="100%" height="100%">
            <AreaChart data={monthlyData} margin={{ top: 10, right: 10, left: -20, bottom: 0 }}>
                <defs>
                    <linearGradient id="colorIncome" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stopColor="#10b981" stopOpacity={0.2} />
                        <stop offset="95%" stopColor="#10b981" stopOpacity={0} />
                    </linearGradient>
                    <linearGradient id="colorExpense" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stopColor="#f59e0b" stopOpacity={0.2} />
                        <stop offset="95%" stopColor="#f59e0b" stopOpacity={0} />
                    </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke="#2e3348" opacity={0.3} />
                <XAxis dataKey="month" stroke="#9ca3af" fontSize={11} tickLine={false} />
                <YAxis
                    stroke="#9ca3af"
                    fontSize={11}
                    tickLine={false}
                    tickFormatter={(val) => `Rp ${val / 1000}k`}
                />
                <Tooltip content={<CustomTooltip formatIDR={formatIDR} />} />
                <Area
                    type="monotone"
                    dataKey="income"
                    stroke="#10b981"
                    strokeWidth={2.5}
                    fillOpacity={1}
                    fill="url(#colorIncome)"
                    isAnimationActive={false}
                />
                <Area
                    type="monotone"
                    dataKey="expense"
                    stroke="#f59e0b"
                    strokeWidth={2.5}
                    fillOpacity={1}
                    fill="url(#colorExpense)"
                    isAnimationActive={false}
                />
            </AreaChart>
        </ResponsiveContainer>
    );
}
