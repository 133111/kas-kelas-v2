<?php

namespace App\Services;

use App\Models\BillingSession;
use App\Models\Debt;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SessionPdfReportService
{
    private const PAGE_WIDTH = 595.28;   // A4 Portrait width in pt
    private const PAGE_HEIGHT = 841.89;  // A4 Portrait height in pt
    private const MARGIN_X = 28.0;
    private const MARGIN_TOP = 26.0;
    private const CONTENT_BOTTOM = 790.0;
    private const CONTENT_WIDTH = 539.28; // PAGE_WIDTH - 2 * MARGIN_X

    private const INDONESIAN_MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Standard Adobe AFM Helvetica character widths (per 1000 units).
     */
    private const HELVETICA_WIDTHS = [
        32 => 278, 33 => 278, 34 => 355, 35 => 556, 36 => 556, 37 => 889, 38 => 667, 39 => 191,
        40 => 333, 41 => 333, 42 => 389, 43 => 584, 44 => 278, 45 => 333, 46 => 278, 47 => 278,
        48 => 556, 49 => 556, 50 => 556, 51 => 556, 52 => 556, 53 => 556, 54 => 556, 55 => 556,
        56 => 556, 57 => 556, 58 => 278, 59 => 278, 60 => 584, 61 => 584, 62 => 584, 63 => 556,
        64 => 1015, 65 => 667, 66 => 667, 67 => 722, 68 => 722, 69 => 667, 70 => 611, 71 => 778,
        72 => 722, 73 => 278, 74 => 500, 75 => 667, 76 => 556, 77 => 833, 78 => 722, 79 => 778,
        80 => 667, 81 => 778, 82 => 722, 83 => 667, 84 => 611, 85 => 722, 86 => 667, 87 => 944,
        88 => 667, 89 => 667, 90 => 611, 91 => 278, 92 => 278, 93 => 278, 94 => 469, 95 => 556,
        96 => 333, 97 => 556, 98 => 556, 99 => 500, 100 => 556, 101 => 556, 102 => 278, 103 => 556,
        104 => 556, 105 => 222, 106 => 222, 107 => 500, 108 => 222, 109 => 833, 110 => 556, 111 => 556,
        112 => 556, 113 => 556, 114 => 333, 115 => 500, 116 => 278, 117 => 556, 118 => 500, 119 => 722,
        120 => 500, 121 => 500, 122 => 500, 123 => 334, 124 => 260, 125 => 334, 126 => 584,
    ];

    /**
     * Standard Adobe AFM Helvetica-Bold character widths (per 1000 units).
     */
    private const HELVETICA_BOLD_WIDTHS = [
        32 => 278, 33 => 333, 34 => 474, 35 => 556, 36 => 556, 37 => 889, 38 => 722, 39 => 238,
        40 => 333, 41 => 333, 42 => 389, 43 => 584, 44 => 278, 45 => 333, 46 => 278, 47 => 278,
        48 => 556, 49 => 556, 50 => 556, 51 => 556, 52 => 556, 53 => 556, 54 => 556, 55 => 556,
        56 => 556, 57 => 556, 58 => 333, 59 => 333, 60 => 584, 61 => 584, 62 => 584, 63 => 611,
        64 => 975, 65 => 722, 66 => 722, 67 => 722, 68 => 722, 69 => 667, 70 => 611, 71 => 778,
        72 => 722, 73 => 278, 74 => 556, 75 => 722, 76 => 611, 77 => 833, 78 => 722, 79 => 778,
        80 => 667, 81 => 778, 82 => 722, 83 => 667, 84 => 611, 85 => 722, 86 => 667, 87 => 944,
        88 => 667, 89 => 667, 90 => 611, 91 => 333, 92 => 278, 93 => 333, 94 => 584, 95 => 556,
        96 => 333, 97 => 556, 98 => 611, 99 => 556, 100 => 611, 101 => 556, 102 => 333, 103 => 611,
        104 => 611, 105 => 278, 106 => 278, 107 => 556, 108 => 278, 109 => 889, 110 => 611, 111 => 611,
        112 => 611, 113 => 611, 114 => 389, 115 => 556, 116 => 333, 117 => 611, 118 => 556, 119 => 778,
        120 => 556, 121 => 556, 122 => 500, 123 => 389, 124 => 280, 125 => 389, 126 => 584,
    ];

    /** @var array<int, array<int, string>> */
    private array $pages = [];
    private int $currentPage = -1;
    private float $y = self::MARGIN_TOP;

    /**
     * Generate a binary PDF document containing an Excel-style report for the given billing session.
     */
    public function generate(BillingSession $session, string $statusFilter = 'all'): string
    {
        $session->loadMissing('user');

        $allPayments = Payment::where('billing_session_id', $session->id)
            ->with('student')
            ->get()
            ->sortBy(fn (Payment $p) => $p->student?->nomor_absen ?? 9999)
            ->values();

        $sessionDebtsByStudent = Debt::where('billing_session_id', $session->id)
            ->orderByDesc('is_settled')
            ->get()
            ->keyBy('student_id');

        $studentIds = $allPayments->pluck('student_id')->filter()->values();
        $activeDebts = Debt::where('is_settled', false)
            ->whereIn('student_id', $studentIds)
            ->with(['student', 'billingSession'])
            ->get()
            ->sortBy(fn (Debt $d) => $d->student?->nomor_absen ?? 9999)
            ->values();

        $activeDebtPaymentsByKey = Payment::whereIn('billing_session_id', $activeDebts->pluck('billing_session_id')->unique())
            ->whereIn('student_id', $activeDebts->pluck('student_id')->unique())
            ->get()
            ->keyBy(fn (Payment $p) => $p->billing_session_id . '_' . $p->student_id);

        return $this->renderFromData(
            session: $session,
            allPayments: $allPayments,
            sessionDebtsByStudent: $sessionDebtsByStudent,
            activeDebts: $activeDebts,
            statusFilter: $statusFilter,
            activeDebtPaymentsByKey: $activeDebtPaymentsByKey
        );
    }

    /**
     * Render the Excel-style PDF binary from preloaded session, payment, and debt collections.
     *
     * @param  Collection<int, Payment>  $allPayments
     * @param  Collection<int|string, Debt>  $sessionDebtsByStudent
     * @param  Collection<int, Debt>  $activeDebts
     * @param  Collection<string, Payment>|null  $activeDebtPaymentsByKey
     */
    public function renderFromData(
        BillingSession $session,
        Collection $allPayments,
        Collection $sessionDebtsByStudent,
        Collection $activeDebts,
        string $statusFilter = 'all',
        ?Collection $activeDebtPaymentsByKey = null
    ): string {
        $this->pages = [];
        $this->currentPage = -1;
        $this->y = self::MARGIN_TOP;

        $allowedFilters = ['all', 'paid', 'unpaid', 'absent'];
        if (! in_array($statusFilter, $allowedFilters, true)) {
            $statusFilter = 'all';
        }

        $timezone = config('app.timezone') ?: 'Asia/Jakarta';

        $totalStudents = $allPayments->count();
        $paidCount = $allPayments->where('status', 'paid')->count();
        $unpaidCount = $allPayments->where('status', 'unpaid')->count();
        $absentCount = $allPayments->where('status', 'absent')->count();
        $totalCollected = (int) $allPayments->where('status', 'paid')->sum('amount');
        $totalSessionDebt = (int) $sessionDebtsByStudent->sum('amount');
        $unpaidDebtTotal = (int) $allPayments->where('status', 'unpaid')
            ->sum(fn (Payment $p) => (int) ($sessionDebtsByStudent->get($p->student_id)?->amount ?? 0));
        $absentDebtTotal = (int) $allPayments->where('status', 'absent')
            ->sum(fn (Payment $p) => (int) ($sessionDebtsByStudent->get($p->student_id)?->amount ?? 0));
        $completionPercent = $totalStudents > 0 ? round(($paidCount / $totalStudents) * 100, 1) : 0;

        $filteredPayments = $statusFilter === 'all'
            ? $allPayments
            : $allPayments->where('status', $statusFilter)->values();

        $filteredStudentIds = $filteredPayments->pluck('student_id')->all();
        $displayedActiveDebts = $statusFilter === 'all'
            ? $activeDebts
            : $activeDebts->filter(fn (Debt $debt) => in_array($debt->student_id, $filteredStudentIds, true))->values();

        $sessionDateLabel = $this->formatIndonesianDate($session->billing_date);
        $printedAtLabel = now()->timezone($timezone)->format('d/m/Y H:i');

        $this->addPage();

        // 1. Excel Title Banner
        $this->drawTitleBanner(
            'LAPORAN PEMBAYARAN KAS KELAS',
            'Rekapitulasi Sesi Penagihan - Format Tabel Excel'
        );
        $this->y += 8.0;

        // 2. Side-by-side Excel Metadata & Summary Grid
        $this->drawMetadataAndSummaryGrid(
            session: $session,
            sessionDateLabel: $sessionDateLabel,
            totalStudents: $totalStudents,
            paidCount: $paidCount,
            unpaidCount: $unpaidCount,
            absentCount: $absentCount,
            totalCollected: $totalCollected,
            unpaidDebtTotal: $unpaidDebtTotal,
            absentDebtTotal: $absentDebtTotal,
            completionPercent: $completionPercent
        );
        $this->y += 10.0;

        // 3. Main Excel Student Table
        $filterTitleMap = [
            'all' => 'Semua Status (Lunas, Belum, Absen/Hutang)',
            'paid' => 'Hanya Siswa Lunas (Sudah Bayar)',
            'unpaid' => 'Hanya Siswa Belum Bayar',
            'absent' => 'Hanya Siswa Absen / Hutang',
        ];

        $this->drawSectionBanner(
            'DAFTAR PEMBAYARAN KAS SISWA',
            'Filter: ' . $filterTitleMap[$statusFilter],
            [226, 232, 240],
            [15, 23, 42],
            [148, 163, 184]
        );

        $mainColumns = [
            ['label' => 'No', 'width' => 26.0, 'align' => 'center'],
            ['label' => 'Absen', 'width' => 36.0, 'align' => 'center'],
            ['label' => 'Nama Siswa', 'width' => 163.28, 'align' => 'left'],
            ['label' => 'Status', 'width' => 80.0, 'align' => 'center'],
            ['label' => 'Bayar (Rp)', 'width' => 76.0, 'align' => 'right'],
            ['label' => 'Hutang Sesi (Rp)', 'width' => 78.0, 'align' => 'right'],
            ['label' => 'Waktu / Ket.', 'width' => 80.0, 'align' => 'left'],
        ];

        $this->drawTableHeader($mainColumns, [29, 111, 66], [20, 83, 45]);

        $displayedPaidTotal = 0;
        $displayedDebtTotal = 0;
        $displayedPaidCount = 0;
        $displayedUnpaidCount = 0;
        $displayedAbsentCount = 0;

        if ($filteredPayments->isEmpty()) {
            $this->ensureSpace(26.0);
            $this->drawMergedRow(
                text: 'Tidak ada data siswa untuk filter status yang dipilih.',
                width: self::CONTENT_WIDTH,
                height: 26.0,
                fillRgb: [255, 255, 255],
                textRgb: [100, 116, 139],
                borderRgb: [148, 163, 184],
                bold: false,
                align: 'center'
            );
        } else {
            foreach ($filteredPayments as $index => $payment) {
                $rowNumber = $index + 1;
                $studentName = $payment->student?->name ?? 'Siswa #' . $payment->student_id;
                $absen = (string) ($payment->student?->nomor_absen ?? '-');
                $sessionDebt = $sessionDebtsByStudent->get($payment->student_id);
                $isDoubledUnpaid = false;

                if ($payment->status === 'paid') {
                    $statusLabel = 'Lunas';
                    $statusFill = [220, 252, 231];
                    $statusTextRgb = [22, 101, 52];
                    $paidText = $this->formatRupiah((int) $payment->amount);
                    $debtText = '-';
                    if ((int) ($payment->akumulasi_used ?? 0) > 0) {
                        $noteText = 'Akumulasi';
                    } else {
                        $noteText = $payment->paid_at
                            ? $payment->paid_at->copy()->timezone($timezone)->format('d/m H:i')
                            : 'Lunas';
                    }
                    $displayedPaidTotal += (int) $payment->amount;
                    $displayedPaidCount++;
                } elseif ($payment->status === 'absent') {
                    $statusLabel = 'Absen / Hutang';
                    $statusFill = [254, 226, 226];
                    $statusTextRgb = [153, 27, 27];
                    $paidText = $this->formatRupiah((int) $payment->amount);
                    $debtAmount = $sessionDebt ? (int) $sessionDebt->amount : 0;
                    $debtText = $debtAmount > 0 ? $this->formatRupiah($debtAmount) : '-';
                    $noteText = $sessionDebt && $sessionDebt->is_settled
                        ? 'Hutang lunas'
                        : 'Tunggakan aktif';
                    $displayedDebtTotal += $debtAmount;
                    $displayedAbsentCount++;
                } else {
                    $statusLabel = 'Belum Bayar';
                    $statusFill = [254, 243, 199];
                    $statusTextRgb = [146, 64, 14];
                    $paidText = $this->formatRupiah((int) $payment->amount);
                    $debtAmount = $sessionDebt ? (int) $sessionDebt->amount : 0;
                    $debtText = $debtAmount > 0 ? $this->formatRupiah($debtAmount) : '-';

                    if ($sessionDebt && $sessionDebt->is_settled) {
                        $noteText = 'Hutang lunas';
                    } elseif ((int) ($payment->akumulasi_used ?? 0) > 0 && $debtAmount > 0) {
                        $noteText = 'Kurang ' . $this->formatRupiah($debtAmount);
                    } else {
                        $noteText = $sessionDebt ? 'Hutang sesi (1x)' : 'Belum bayar';
                    }

                    $displayedDebtTotal += $debtAmount;
                    $displayedUnpaidCount++;
                }

                $nameLines = $this->wrapText($studentName, $mainColumns[2]['width'] - 10.0, 8.2, false);
                $noteLines = $this->wrapText($noteText, $mainColumns[6]['width'] - 8.0, 7.6, false);
                $maxLines = max(count($nameLines), count($noteLines), 1);
                $rowHeight = max(18.0, ($maxLines * 10.5) + 7.5);

                if (! $this->hasSpace($rowHeight)) {
                    $this->addPage();
                    $this->drawTableHeader($mainColumns, [29, 111, 66], [20, 83, 45]);
                }

                $rowFill = ($index % 2 === 1) ? [248, 250, 252] : [255, 255, 255];
                $borderRgb = [148, 163, 184];
                $debtColor = [100, 116, 139];
                $debtBold = false;
                if ($payment->status === 'absent' && $debtText !== '-') {
                    $debtColor = [153, 27, 27];
                    $debtBold = true;
                } elseif ($payment->status === 'unpaid' && $debtText !== '-') {
                    $debtColor = [146, 64, 14];
                    $debtBold = true;
                }

                $cells = [
                    ['lines' => [(string) $rowNumber], 'width' => $mainColumns[0]['width'], 'align' => 'center', 'fill' => $rowFill, 'color' => [51, 65, 85], 'bold' => false, 'size' => 8.0],
                    ['lines' => [$absen], 'width' => $mainColumns[1]['width'], 'align' => 'center', 'fill' => $rowFill, 'color' => [15, 23, 42], 'bold' => true, 'size' => 8.0],
                    ['lines' => $nameLines, 'width' => $mainColumns[2]['width'], 'align' => 'left', 'fill' => $rowFill, 'color' => [15, 23, 42], 'bold' => false, 'size' => 8.2],
                    ['lines' => [$statusLabel], 'width' => $mainColumns[3]['width'], 'align' => 'center', 'fill' => $statusFill, 'color' => $statusTextRgb, 'bold' => true, 'size' => 7.8],
                    ['lines' => [$paidText], 'width' => $mainColumns[4]['width'], 'align' => 'right', 'fill' => $rowFill, 'color' => $payment->status === 'paid' ? [22, 101, 52] : [100, 116, 139], 'bold' => $payment->status === 'paid', 'size' => 8.0],
                    ['lines' => [$debtText], 'width' => $mainColumns[5]['width'], 'align' => 'right', 'fill' => $rowFill, 'color' => $debtColor, 'bold' => $debtBold, 'size' => 8.0],
                    ['lines' => $noteLines, 'width' => $mainColumns[6]['width'], 'align' => 'left', 'fill' => $rowFill, 'color' => [71, 85, 105], 'bold' => false, 'size' => 7.6],
                ];

                $this->drawRow($cells, $rowHeight, $borderRgb);
            }
        }

        // Excel Total Row
        if (! $this->hasSpace(22.0)) {
            $this->addPage();
            $this->drawTableHeader($mainColumns, [29, 111, 66], [20, 83, 45]);
        }
        $totalCells = [
            [
                'lines' => ['TOTAL (' . $filteredPayments->count() . ' Siswa)'],
                'width' => $mainColumns[0]['width'] + $mainColumns[1]['width'] + $mainColumns[2]['width'],
                'align' => 'left',
                'fill' => [226, 232, 240],
                'color' => [15, 23, 42],
                'bold' => true,
                'size' => 8.2,
            ],
            [
                'lines' => ["{$displayedPaidCount}L / {$displayedUnpaidCount}B / {$displayedAbsentCount}A"],
                'width' => $mainColumns[3]['width'],
                'align' => 'center',
                'fill' => [226, 232, 240],
                'color' => [15, 23, 42],
                'bold' => true,
                'size' => 7.6,
            ],
            [
                'lines' => [$this->formatRupiah($displayedPaidTotal)],
                'width' => $mainColumns[4]['width'],
                'align' => 'right',
                'fill' => [226, 232, 240],
                'color' => [22, 101, 52],
                'bold' => true,
                'size' => 8.2,
            ],
            [
                'lines' => [$this->formatRupiah($displayedDebtTotal)],
                'width' => $mainColumns[5]['width'],
                'align' => 'right',
                'fill' => [226, 232, 240],
                'color' => $displayedDebtTotal > 0 ? [153, 27, 27] : [15, 23, 42],
                'bold' => true,
                'size' => 8.2,
            ],
            [
                'lines' => [$completionPercent . '% Lunas'],
                'width' => $mainColumns[6]['width'],
                'align' => 'center',
                'fill' => [226, 232, 240],
                'color' => [15, 23, 42],
                'bold' => true,
                'size' => 8.0,
            ],
        ];
        $this->drawRow($totalCells, 20.0, [71, 85, 105]);

        // 4. Active Debts Table (if any unsettled debts exist for displayed students in this session)
        if (in_array($statusFilter, ['all', 'unpaid', 'absent'], true) && $displayedActiveDebts->isNotEmpty()) {
            $this->y += 14.0;
            $this->ensureSpace(72.0);

            $this->drawSectionBanner(
                'RINCIAN TUNGGAKAN / HUTANG AKTIF SISWA',
                'Total Tunggakan Aktif: ' . $this->formatRupiah((int) $displayedActiveDebts->sum('amount')),
                [254, 226, 226],
                [153, 27, 27],
                [220, 38, 38]
            );

            $debtColumns = [
                ['label' => 'No', 'width' => 26.0, 'align' => 'center'],
                ['label' => 'Absen', 'width' => 36.0, 'align' => 'center'],
                ['label' => 'Nama Siswa', 'width' => 163.28, 'align' => 'left'],
                ['label' => 'Asal Sesi Hutang', 'width' => 136.0, 'align' => 'center'],
                ['label' => 'Nominal Hutang', 'width' => 90.0, 'align' => 'right'],
                ['label' => 'Kategori', 'width' => 88.0, 'align' => 'center'],
            ];

            $this->drawTableHeader($debtColumns, [153, 27, 27], [127, 29, 29]);

            $groupedActiveDebts = $displayedActiveDebts
                ->groupBy('student_id')
                ->map(function (Collection $studentDebts) use ($session, $allPayments, $activeDebtPaymentsByKey) {
                    $sortedDebts = $studentDebts->sortBy(function (Debt $d) {
                        return $d->billingSession?->billing_date?->timestamp ?? (int) $d->billing_session_id;
                    })->values();

                    $firstDebt = $sortedDebts->first();
                    $sessionCount = $sortedDebts->count();
                    $originDates = $sortedDebts->map(function (Debt $d) {
                        return $d->billingSession?->billing_date
                            ? $this->formatIndonesianDate($d->billingSession->billing_date)
                            : '-';
                    })->all();

                    $statuses = $sortedDebts->map(function (Debt $debt) use ($session, $allPayments, $activeDebtPaymentsByKey) {
                        $relatedPayment = null;
                        if ((int) $debt->billing_session_id === (int) $session->id) {
                            $relatedPayment = $allPayments->firstWhere('student_id', $debt->student_id);
                        } elseif ($activeDebtPaymentsByKey !== null) {
                            $relatedPayment = $activeDebtPaymentsByKey->get($debt->billing_session_id . '_' . $debt->student_id);
                        }

                        return in_array($relatedPayment?->status, ['unpaid', 'absent'], true)
                            ? $relatedPayment->status
                            : 'unpaid';
                    })->unique()->values();

                    if ($statuses->count() > 1) {
                        $debtBadgeText = 'Belum & Absen';
                        $isRedBadge = true;
                    } elseif ($statuses->first() === 'absent') {
                        $debtBadgeText = 'Absen (1x)';
                        $isRedBadge = true;
                    } else {
                        $debtBadgeText = 'Belum (1x)';
                        $isRedBadge = false;
                    }

                    return [
                        'student_name' => $firstDebt->student?->name ?? 'Siswa #' . $firstDebt->student_id,
                        'nomor_absen' => $firstDebt->student?->nomor_absen ?? 9999,
                        'absen_label' => (string) ($firstDebt->student?->nomor_absen ?? '-'),
                        'origin_text' => "{$sessionCount} Sesi (" . implode(', ', $originDates) . ')',
                        'total_amount' => (int) $sortedDebts->sum('amount'),
                        'badge_text' => $debtBadgeText,
                        'is_red' => $isRedBadge,
                    ];
                })
                ->sortBy('nomor_absen')
                ->values();

            foreach ($groupedActiveDebts as $idx => $debtRow) {
                $debtBadgeFill = $debtRow['is_red'] ? [254, 226, 226] : [254, 243, 199];
                $debtBadgeColor = $debtRow['is_red'] ? [153, 27, 27] : [146, 64, 14];

                $nameLines = $this->wrapText($debtRow['student_name'], $debtColumns[2]['width'] - 10.0, 8.2, false);
                $originLines = $this->wrapText($debtRow['origin_text'], $debtColumns[3]['width'] - 8.0, 7.6, false);
                $maxDebtLines = max(count($nameLines), count($originLines), 1);
                $rowHeight = max(18.0, ($maxDebtLines * 10.5) + 7.5);

                if (! $this->hasSpace($rowHeight)) {
                    $this->addPage();
                    $this->drawTableHeader($debtColumns, [153, 27, 27], [127, 29, 29]);
                }

                $rowFill = ($idx % 2 === 1) ? [255, 250, 250] : [255, 255, 255];
                $debtCells = [
                    ['lines' => [(string) ($idx + 1)], 'width' => $debtColumns[0]['width'], 'align' => 'center', 'fill' => $rowFill, 'color' => [51, 65, 85], 'bold' => false, 'size' => 8.0],
                    ['lines' => [$debtRow['absen_label']], 'width' => $debtColumns[1]['width'], 'align' => 'center', 'fill' => $rowFill, 'color' => [15, 23, 42], 'bold' => true, 'size' => 8.0],
                    ['lines' => $nameLines, 'width' => $debtColumns[2]['width'], 'align' => 'left', 'fill' => $rowFill, 'color' => [15, 23, 42], 'bold' => false, 'size' => 8.2],
                    ['lines' => $originLines, 'width' => $debtColumns[3]['width'], 'align' => 'center', 'fill' => $rowFill, 'color' => [71, 85, 105], 'bold' => false, 'size' => 7.6],
                    ['lines' => [$this->formatRupiah($debtRow['total_amount'])], 'width' => $debtColumns[4]['width'], 'align' => 'right', 'fill' => $rowFill, 'color' => $debtBadgeColor, 'bold' => true, 'size' => 8.0],
                    ['lines' => [$debtRow['badge_text']], 'width' => $debtColumns[5]['width'], 'align' => 'center', 'fill' => $debtBadgeFill, 'color' => $debtBadgeColor, 'bold' => true, 'size' => 7.8],
                ];
                $this->drawRow($debtCells, $rowHeight, [203, 213, 225]);
            }

            if (! $this->hasSpace(22.0)) {
                $this->addPage();
                $this->drawTableHeader($debtColumns, [153, 27, 27], [127, 29, 29]);
            }
            $debtTotalCells = [
                [
                    'lines' => ['TOTAL TUNGGAKAN AKTIF (' . $groupedActiveDebts->count() . ' Siswa)'],
                    'width' => $debtColumns[0]['width'] + $debtColumns[1]['width'] + $debtColumns[2]['width'] + $debtColumns[3]['width'],
                    'align' => 'left',
                    'fill' => [254, 226, 226],
                    'color' => [153, 27, 27],
                    'bold' => true,
                    'size' => 8.2,
                ],
                [
                    'lines' => [$this->formatRupiah((int) $displayedActiveDebts->sum('amount'))],
                    'width' => $debtColumns[4]['width'],
                    'align' => 'right',
                    'fill' => [254, 226, 226],
                    'color' => [153, 27, 27],
                    'bold' => true,
                    'size' => 8.2,
                ],
                [
                    'lines' => ['Wajib Ditagih'],
                    'width' => $debtColumns[5]['width'],
                    'align' => 'center',
                    'fill' => [254, 226, 226],
                    'color' => [153, 27, 27],
                    'bold' => true,
                    'size' => 7.8,
                ],
            ];
            $this->drawRow($debtTotalCells, 20.0, [153, 27, 27]);
        }

        // 5. Signature block
        $this->y += 18.0;
        $this->ensureSpace(74.0);
        $this->drawSignatureBlock($sessionDateLabel, $session->user?->name ?? 'Bendahara Kelas');

        // 6. Add page footers after knowing total page count
        $this->drawFooters($sessionDateLabel, $printedAtLabel);

        return $this->compilePdf($sessionDateLabel);
    }

    private function addPage(): void
    {
        $this->pages[] = [];
        $this->currentPage = count($this->pages) - 1;
        $this->y = self::MARGIN_TOP;
    }

    private function hasSpace(float $height): bool
    {
        return ($this->y + $height) <= self::CONTENT_BOTTOM;
    }

    private function ensureSpace(float $height): void
    {
        if (! $this->hasSpace($height)) {
            $this->addPage();
        }
    }

    private function drawTitleBanner(string $title, string $subtitle): void
    {
        $h = 36.0;
        $this->drawRect(self::MARGIN_X, $this->y, self::CONTENT_WIDTH, $h, [29, 111, 66], [20, 83, 45], 0.8);
        $this->drawText(self::MARGIN_X + 12.0, $this->y + 15.0, $title, 12.5, true, [255, 255, 255]);
        $this->drawText(self::MARGIN_X + 12.0, $this->y + 28.0, $subtitle, 8.2, false, [220, 252, 231]);
        $this->y += $h;
    }

    private function drawMetadataAndSummaryGrid(
        BillingSession $session,
        string $sessionDateLabel,
        int $totalStudents,
        int $paidCount,
        int $unpaidCount,
        int $absentCount,
        int $totalCollected,
        int $unpaidDebtTotal,
        int $absentDebtTotal,
        float $completionPercent
    ): void {
        $startY = $this->y;
        $gap = 8.0;
        $halfWidth = (self::CONTENT_WIDTH - $gap) / 2.0; // 265.64
        $leftX = self::MARGIN_X;
        $rightX = self::MARGIN_X + $halfWidth + $gap;
        $border = [148, 163, 184];

        // Left sub-table: Informasi Sesi
        $leftY = $startY;
        $this->drawRect($leftX, $leftY, $halfWidth, 18.0, [51, 65, 85], [30, 41, 59], 0.6);
        $this->drawText($leftX + 8.0, $leftY + 12.0, 'INFORMASI SESI PENAGIHAN', 8.0, true, [255, 255, 255]);
        $leftY += 18.0;

        $statusText = $session->status === 'closed' ? 'Ditutup (Terkunci)' : 'Aktif (Terbuka)';
        $notesText = trim((string) ($session->notes ?? '')) !== '' ? trim((string) $session->notes) : '-';
        $leftRows = [
            ['Tanggal Sesi', $sessionDateLabel],
            ['Nominal / Siswa', $this->formatRupiah((int) $session->amount_per_student)],
            ['Status Sesi', $statusText],
            ['Dibuat Oleh', $session->user?->name ?? '-'],
            ['Catatan', $notesText],
        ];

        $labelW = 88.0;
        $valW = $halfWidth - $labelW;
        foreach ($leftRows as [$label, $value]) {
            $lines = $this->wrapText($value, $valW - 10.0, 8.0, false);
            $rowH = max(16.0, (count($lines) * 10.0) + 6.0);
            $this->drawRect($leftX, $leftY, $labelW, $rowH, [241, 245, 249], $border, 0.5);
            $this->drawRect($leftX + $labelW, $leftY, $valW, $rowH, [255, 255, 255], $border, 0.5);
            $this->drawText($leftX + 6.0, $leftY + 11.0, $label, 7.8, true, [51, 65, 85]);
            $this->drawWrappedLines($leftX + $labelW + 6.0, $leftY + 11.0, $lines, 10.0, 8.0, false, [15, 23, 42]);
            $leftY += $rowH;
        }

        // Right sub-table: Ringkasan Status
        $rightY = $startY;
        $this->drawRect($rightX, $rightY, $halfWidth, 18.0, [29, 111, 66], [20, 83, 45], 0.6);
        $this->drawText($rightX + 8.0, $rightY + 12.0, 'RINGKASAN STATUS PEMBAYARAN', 8.0, true, [255, 255, 255]);
        $rightY += 18.0;

        $unpaidLabel = 'Belum Bayar (1x)';
        $unpaidFill = [254, 243, 199];
        $unpaidColor = [146, 64, 14];

        $rightRows = [
            ['Total Siswa', "{$totalStudents} Siswa", [255, 255, 255], [15, 23, 42]],
            ['Sudah Bayar (Lunas)', "{$paidCount} Siswa (" . $this->formatRupiah($totalCollected) . ')', [220, 252, 231], [22, 101, 52]],
            [$unpaidLabel, "{$unpaidCount} Siswa" . ($unpaidDebtTotal > 0 ? ' (' . $this->formatRupiah($unpaidDebtTotal) . ')' : ''), $unpaidFill, $unpaidColor],
            ['Absen / Hutang (1x)', "{$absentCount} Siswa" . ($absentDebtTotal > 0 ? ' (' . $this->formatRupiah($absentDebtTotal) . ')' : ''), [254, 226, 226], [153, 27, 27]],
            ['Tingkat Kelunasan', "{$completionPercent}%", [240, 253, 250], [13, 148, 136]],
        ];

        $rLabelW = 112.0;
        $rValW = $halfWidth - $rLabelW;
        $rowH = max(16.0, ($leftY - $rightY) / count($rightRows));
        foreach ($rightRows as [$label, $value, $valFill, $valColor]) {
            $this->drawRect($rightX, $rightY, $rLabelW, $rowH, [241, 245, 249], $border, 0.5);
            $this->drawRect($rightX + $rLabelW, $rightY, $rValW, $rowH, $valFill, $border, 0.5);
            $this->drawText($rightX + 6.0, $rightY + ($rowH / 2.0) + 2.8, $label, 7.8, true, [51, 65, 85]);
            $this->drawAlignedText($rightX + $rLabelW, $rValW, $rightY + ($rowH / 2.0) + 2.8, $value, 8.0, true, $valColor, 'right', 6.0);
            $rightY += $rowH;
        }

        $this->y = max($leftY, $rightY);
    }

    /**
     * @param  array<int, int>  $fillRgb
     * @param  array<int, int>  $textRgb
     * @param  array<int, int>  $borderRgb
     */
    private function drawSectionBanner(string $leftTitle, string $rightNote, array $fillRgb, array $textRgb, array $borderRgb): void
    {
        $h = 18.0;
        $this->ensureSpace($h + 22.0);
        $this->drawRect(self::MARGIN_X, $this->y, self::CONTENT_WIDTH, $h, $fillRgb, $borderRgb, 0.6);
        $this->drawText(self::MARGIN_X + 7.0, $this->y + 12.0, $leftTitle, 8.2, true, $textRgb);
        $this->drawAlignedText(self::MARGIN_X, self::CONTENT_WIDTH, $this->y + 12.0, $rightNote, 7.6, false, $textRgb, 'right', 7.0);
        $this->y += $h;
    }

    /**
     * @param  array<int, array{label: string, width: float, align: string}>  $columns
     * @param  array<int, int>  $fillRgb
     * @param  array<int, int>  $borderRgb
     */
    private function drawTableHeader(array $columns, array $fillRgb, array $borderRgb): void
    {
        $h = 20.0;
        $x = self::MARGIN_X;
        foreach ($columns as $col) {
            $this->drawRect($x, $this->y, $col['width'], $h, $fillRgb, $borderRgb, 0.6);
            $this->drawAlignedText($x, $col['width'], $this->y + 13.0, $col['label'], 8.0, true, [255, 255, 255], $col['align'], 5.0);
            $x += $col['width'];
        }
        $this->y += $h;
    }

    /**
     * @param  array<int, array{lines: array<int, string>, width: float, align: string, fill: array<int, int>, color: array<int, int>, bold: bool, size: float}>  $cells
     * @param  array<int, int>  $borderRgb
     */
    private function drawRow(array $cells, float $height, array $borderRgb): void
    {
        $x = self::MARGIN_X;
        foreach ($cells as $cell) {
            $this->drawRect($x, $this->y, $cell['width'], $height, $cell['fill'], $borderRgb, 0.5);
            $lines = $cell['lines'];
            $lineHeight = 10.5;
            $totalTextH = (count($lines) - 1) * $lineHeight;
            $firstLineY = $this->y + ($height / 2.0) - ($totalTextH / 2.0) + ($cell['size'] * 0.34);

            foreach ($lines as $i => $line) {
                $this->drawAlignedText(
                    $x,
                    $cell['width'],
                    $firstLineY + ($i * $lineHeight),
                    $line,
                    $cell['size'],
                    $cell['bold'],
                    $cell['color'],
                    $cell['align'],
                    5.0
                );
            }
            $x += $cell['width'];
        }
        $this->y += $height;
    }

    /**
     * @param  array<int, int>  $fillRgb
     * @param  array<int, int>  $textRgb
     * @param  array<int, int>  $borderRgb
     */
    private function drawMergedRow(
        string $text,
        float $width,
        float $height,
        array $fillRgb,
        array $textRgb,
        array $borderRgb,
        bool $bold = false,
        string $align = 'center'
    ): void {
        $this->drawRect(self::MARGIN_X, $this->y, $width, $height, $fillRgb, $borderRgb, 0.5);
        $this->drawAlignedText(self::MARGIN_X, $width, $this->y + ($height / 2.0) + 2.8, $text, 8.2, $bold, $textRgb, $align, 6.0);
        $this->y += $height;
    }

    private function drawSignatureBlock(string $sessionDateLabel, string $treasurerName): void
    {
        $leftX = self::MARGIN_X + 20.0;
        $rightX = self::MARGIN_X + self::CONTENT_WIDTH - 170.0;
        $baseY = $this->y;

        $this->drawText($leftX, $baseY + 10.0, 'Mengetahui,', 8.0, false, [71, 85, 105]);
        $this->drawText($leftX, $baseY + 21.0, 'Ketua Kelas / Wali Kelas', 8.2, true, [15, 23, 42]);
        $this->drawLine($leftX, $baseY + 58.0, $leftX + 140.0, $baseY + 58.0, [100, 116, 139], 0.6);
        $this->drawText($leftX, $baseY + 68.0, 'NIP / NIS: ..............................', 7.5, false, [100, 116, 139]);

        $this->drawText($rightX, $baseY + 10.0, 'Sesi: ' . $sessionDateLabel, 8.0, false, [71, 85, 105]);
        $this->drawText($rightX, $baseY + 21.0, 'Bendahara / Pengelola Kas', 8.2, true, [15, 23, 42]);
        $this->drawLine($rightX, $baseY + 58.0, $rightX + 150.0, $baseY + 58.0, [100, 116, 139], 0.6);
        $this->drawText($rightX, $baseY + 68.0, $treasurerName, 8.0, true, [15, 23, 42]);

        $this->y += 72.0;
    }

    private function drawFooters(string $sessionDateLabel, string $printedAtLabel): void
    {
        $totalPages = count($this->pages);
        for ($i = 0; $i < $totalPages; $i++) {
            $this->currentPage = $i;
            $footerY = 808.0;
            $this->drawLine(self::MARGIN_X, $footerY, self::MARGIN_X + self::CONTENT_WIDTH, $footerY, [203, 213, 225], 0.5);
            $this->drawText(
                self::MARGIN_X,
                $footerY + 12.0,
                "Kas Kelas • Laporan Sesi {$sessionDateLabel} • Dicetak {$printedAtLabel}",
                7.4,
                false,
                [100, 116, 139]
            );
            $this->drawAlignedText(
                self::MARGIN_X,
                self::CONTENT_WIDTH,
                $footerY + 12.0,
                'Halaman ' . ($i + 1) . ' dari ' . $totalPages,
                7.4,
                true,
                [71, 85, 105],
                'right',
                0.0
            );
        }
    }

    /**
     * @param  array<int, int>  $fillRgb
     * @param  array<int, int>  $strokeRgb
     */
    private function drawRect(float $x, float $yTop, float $w, float $h, array $fillRgb, array $strokeRgb, float $lineWidth = 0.5): void
    {
        $pdfY = self::PAGE_HEIGHT - $yTop - $h;
        $this->pages[$this->currentPage][] = sprintf(
            "q %.3F %.3F %.3F rg %.3F %.3F %.3F RG %.2F w %.2F %.2F %.2F %.2F re B Q",
            $fillRgb[0] / 255.0,
            $fillRgb[1] / 255.0,
            $fillRgb[2] / 255.0,
            $strokeRgb[0] / 255.0,
            $strokeRgb[1] / 255.0,
            $strokeRgb[2] / 255.0,
            $lineWidth,
            $x,
            $pdfY,
            $w,
            $h
        );
    }

    /**
     * @param  array<int, int>  $strokeRgb
     */
    private function drawLine(float $x1, float $yTop1, float $x2, float $yTop2, array $strokeRgb, float $lineWidth = 0.5): void
    {
        $pdfY1 = self::PAGE_HEIGHT - $yTop1;
        $pdfY2 = self::PAGE_HEIGHT - $yTop2;
        $this->pages[$this->currentPage][] = sprintf(
            "q %.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S Q",
            $strokeRgb[0] / 255.0,
            $strokeRgb[1] / 255.0,
            $strokeRgb[2] / 255.0,
            $lineWidth,
            $x1,
            $pdfY1,
            $x2,
            $pdfY2
        );
    }

    /**
     * @param  array<int, int>  $colorRgb
     */
    private function drawText(float $x, float $yBaselineTop, string $text, float $fontSize, bool $bold, array $colorRgb): void
    {
        $pdfY = self::PAGE_HEIGHT - $yBaselineTop;
        $fontKey = $bold ? 'F2' : 'F1';
        $encoded = $this->escapePdfText($text);
        $this->pages[$this->currentPage][] = sprintf(
            "BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET",
            $fontKey,
            $fontSize,
            $colorRgb[0] / 255.0,
            $colorRgb[1] / 255.0,
            $colorRgb[2] / 255.0,
            $x,
            $pdfY,
            $encoded
        );
    }

    /**
     * @param  array<int, int>  $colorRgb
     */
    private function drawAlignedText(
        float $cellX,
        float $cellWidth,
        float $yBaselineTop,
        string $text,
        float $fontSize,
        bool $bold,
        array $colorRgb,
        string $align = 'left',
        float $padding = 5.0
    ): void {
        $textWidth = $this->measureTextWidth($text, $fontSize, $bold);
        if ($align === 'center') {
            $x = $cellX + max(2.0, ($cellWidth - $textWidth) / 2.0);
        } elseif ($align === 'right') {
            $x = $cellX + $cellWidth - $padding - $textWidth;
        } else {
            $x = $cellX + $padding;
        }

        $this->drawText($x, $yBaselineTop, $text, $fontSize, $bold, $colorRgb);
    }

    /**
     * @param  array<int, string>  $lines
     * @param  array<int, int>  $colorRgb
     */
    private function drawWrappedLines(float $x, float $firstYTop, array $lines, float $lineHeight, float $fontSize, bool $bold, array $colorRgb): void
    {
        foreach ($lines as $i => $line) {
            $this->drawText($x, $firstYTop + ($i * $lineHeight), $line, $fontSize, $bold, $colorRgb);
        }
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, float $maxWidth, float $fontSize, bool $bold): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($normalized === '') {
            return ['-'];
        }

        if ($this->measureTextWidth($normalized, $fontSize, $bold) <= $maxWidth) {
            return [$normalized];
        }

        $words = explode(' ', $normalized);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if ($this->measureTextWidth($candidate, $fontSize, $bold) <= $maxWidth) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
                $current = '';
            }

            // Hard-break a single word that exceeds maxWidth
            if ($this->measureTextWidth($word, $fontSize, $bold) > $maxWidth) {
                $chunk = '';
                $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [$word];
                foreach ($chars as $ch) {
                    if ($this->measureTextWidth($chunk . $ch, $fontSize, $bold) <= $maxWidth) {
                        $chunk .= $ch;
                    } else {
                        if ($chunk !== '') {
                            $lines[] = $chunk;
                        }
                        $chunk = $ch;
                    }
                }
                $current = $chunk;
            } else {
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines === [] ? ['-'] : $lines;
    }

    private function measureTextWidth(string $text, float $fontSize, bool $bold): float
    {
        $winAnsi = $this->toWinAnsi($text);
        $table = $bold ? self::HELVETICA_BOLD_WIDTHS : self::HELVETICA_WIDTHS;
        $totalUnits = 0;
        $len = strlen($winAnsi);

        for ($i = 0; $i < $len; $i++) {
            $ord = ord($winAnsi[$i]);
            $totalUnits += $table[$ord] ?? 556;
        }

        return ($totalUnits * $fontSize) / 1000.0;
    }

    private function toWinAnsi(string $text): string
    {
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                return $converted;
            }
        }

        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        }

        return preg_replace('/[^\x20-\x7E]/', '?', $text) ?? $text;
    }

    private function escapePdfText(string $text): string
    {
        $winAnsi = $this->toWinAnsi($text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $winAnsi);
    }

    private function formatRupiah(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    private function formatIndonesianDate(Carbon $date): string
    {
        $month = self::INDONESIAN_MONTHS[$date->month] ?? $date->format('F');
        return $date->format('d') . ' ' . $month . ' ' . $date->format('Y');
    }

    private function compilePdf(string $sessionDateLabel): string
    {
        $objects = [];

        // Object 1: Catalog
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";

        // Object 3 & 4: Built-in Helvetica fonts
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageRefs = [];
        $nextObjId = 5;

        foreach ($this->pages as $commands) {
            $streamContent = implode("\n", $commands) . "\n";
            $contentObjId = $nextObjId++;
            $pageObjId = $nextObjId++;

            $objects[$contentObjId] = "<< /Length " . strlen($streamContent) . " >>\nstream\n" . $streamContent . "endstream";
            $objects[$pageObjId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentObjId
            );
            $pageRefs[] = "{$pageObjId} 0 R";
        }

        // Object 2: Pages
        $objects[2] = sprintf(
            "<< /Type /Pages /Kids [%s] /Count %d >>",
            implode(' ', $pageRefs),
            count($pageRefs)
        );

        // Info object
        $infoObjId = $nextObjId++;
        $title = $this->escapePdfText("Laporan Kas Kelas - {$sessionDateLabel}");
        $objects[$infoObjId] = "<< /Title ({$title}) /Producer (Kas Kelas PDF Generator) >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjs = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n";
        $pdf .= "<< /Size {$totalObjs} /Root 1 0 R /Info {$infoObjId} 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
