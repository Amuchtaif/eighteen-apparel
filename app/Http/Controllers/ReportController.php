<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Order;
use Core\Database;
use Core\Request;

class ReportController extends Controller
{
    public function index(Request $request): void
    {
        $activeTab = (string) $request->input('tab', 'sales');
        if (!in_array($activeTab, ['sales', 'attendance'], true)) {
            $activeTab = 'sales';
        }

        $currentYear = (int) date('Y');
        $currentMonth = (int) date('m');

        $year  = (int) $request->input('year', $currentYear);
        $month = (int) $request->input('month', $currentMonth);
        if ($year < 2020 || $year > 2100) {
            $year = $currentYear;
        }
        if ($month < 1 || $month > 12) {
            $month = $currentMonth;
        }

        $monthNamesFull = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $monthNamesShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        // Available years for selector
        $yearRows = Database::fetchAll(
            "SELECT DISTINCT YEAR(tanggal_masuk) AS y FROM orders WHERE deleted_at IS NULL
             UNION
             SELECT DISTINCT YEAR(payment_date) AS y FROM payments
             UNION
             SELECT DISTINCT YEAR(check_in_time) AS y FROM attendances
             ORDER BY y DESC"
        );
        $availableYears = array_values(array_unique(array_filter(
            array_merge([$currentYear], array_map(fn($r) => (int) $r['y'], $yearRows)),
            fn($y) => $y >= 2020 && $y <= 2100
        )));
        rsort($availableYears);

        // ============================================================
        // 1. LAPORAN PENJUALAN & PEMESANAN (Bulanan & Rekap 12 Bulan)
        // ============================================================
        $monthlyPayments = array_fill(1, 12, 0.0);
        $monthlyOrderTotals = array_fill(1, 12, 0.0);
        $monthlyOrderCounts = array_fill(1, 12, 0);
        $monthlyOrderQty = array_fill(1, 12, 0);

        $payYearRows = Database::fetchAll(
            'SELECT MONTH(payment_date) AS m, SUM(amount) AS total
             FROM payments WHERE YEAR(payment_date) = ? GROUP BY MONTH(payment_date)',
            [$year]
        );
        foreach ($payYearRows as $r) {
            $m = (int) $r['m'];
            if ($m >= 1 && $m <= 12) {
                $monthlyPayments[$m] = (float) $r['total'];
            }
        }

        $ordYearRows = Database::fetchAll(
            'SELECT MONTH(tanggal_masuk) AS m, COUNT(*) AS cnt, COALESCE(SUM(qty_esti), 0) AS qty, COALESCE(SUM(total_tagihan), 0) AS total
             FROM orders WHERE deleted_at IS NULL AND YEAR(tanggal_masuk) = ? GROUP BY MONTH(tanggal_masuk)',
            [$year]
        );
        foreach ($ordYearRows as $r) {
            $m = (int) $r['m'];
            if ($m >= 1 && $m <= 12) {
                $monthlyOrderCounts[$m] = (int) $r['cnt'];
                $monthlyOrderQty[$m]    = (int) $r['qty'];
                $monthlyOrderTotals[$m] = (float) $r['total'];
            }
        }

        // Selected Month Sales / Orders detail
        $monthOrdersRows = Database::fetchAll(
            'SELECT * FROM orders WHERE deleted_at IS NULL AND YEAR(tanggal_masuk) = ? AND MONTH(tanggal_masuk) = ? ORDER BY tanggal_masuk DESC, id DESC',
            [$year, $month]
        );
        $monthOrders = Order::hydrateMany($monthOrdersRows);

        $monthOrderCount = count($monthOrders);
        $monthTotalQty = 0;
        $monthTotalOmset = 0.0;
        $monthTotalRemaining = 0.0;
        foreach ($monthOrders as $ord) {
            $monthTotalQty += (int) $ord->qty_esti;
            $monthTotalOmset += (float) $ord->total_tagihan;
            $monthTotalRemaining += (float) $ord->sisa_tagihan;
        }
        $monthPaymentReceived = (float) ($monthlyPayments[$month] ?? 0.0);

        // Yearly totals
        $yearTotalOmset = array_sum($monthlyOrderTotals);
        $yearTotalPayments = array_sum($monthlyPayments);
        $yearTotalOrders = array_sum($monthlyOrderCounts);

        // Package breakdown for selected month
        $packageBreakdown = Database::fetchAll(
            "SELECT COALESCE(p.name, 'Custom / Lainnya') AS package_name,
                    COUNT(o.id) AS order_count,
                    COALESCE(SUM(o.qty_esti), 0) AS total_qty,
                    COALESCE(SUM(o.total_tagihan), 0) AS total_amount
             FROM orders o
             LEFT JOIN packages p ON p.id = o.package_id
             WHERE o.deleted_at IS NULL AND YEAR(o.tanggal_masuk) = ? AND MONTH(o.tanggal_masuk) = ?
             GROUP BY COALESCE(p.name, 'Custom / Lainnya')
             ORDER BY total_amount DESC",
            [$year, $month]
        );

        // ============================================================
        // 2. LAPORAN ABSENSI KARYAWAN (Bulanan & Rekap 12 Bulan)
        // ============================================================
        $monthlyAttTotal = array_fill(1, 12, 0);
        $monthlyAttOnTime = array_fill(1, 12, 0);
        $monthlyAttLate = array_fill(1, 12, 0);

        $attYearRows = Database::fetchAll(
            "SELECT MONTH(check_in_time) AS m,
                    COUNT(*) AS total_cnt,
                    SUM(CASE WHEN attendance_status = 'Hadir' THEN 1 ELSE 0 END) AS ontime_cnt,
                    SUM(CASE WHEN attendance_status = 'Terlambat' THEN 1 ELSE 0 END) AS late_cnt
             FROM attendances
             WHERE YEAR(check_in_time) = ?
             GROUP BY MONTH(check_in_time)",
            [$year]
        );
        foreach ($attYearRows as $r) {
            $m = (int) $r['m'];
            if ($m >= 1 && $m <= 12) {
                $monthlyAttTotal[$m]  = (int) $r['total_cnt'];
                $monthlyAttOnTime[$m] = (int) $r['ontime_cnt'];
                $monthlyAttLate[$m]   = (int) $r['late_cnt'];
            }
        }

        // Per-employee monthly recap (selected month & year)
        $empRecapRows = Database::fetchAll(
            "SELECT e.*,
                    u.name AS user_name,
                    p.name AS position_name,
                    d.name AS department_name,
                    COUNT(a.id) AS total_days,
                    SUM(CASE WHEN a.attendance_status = 'Hadir' THEN 1 ELSE 0 END) AS ontime_days,
                    SUM(CASE WHEN a.attendance_status = 'Terlambat' THEN 1 ELSE 0 END) AS late_days,
                    COALESCE(SUM(CASE WHEN a.check_out_time IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, a.check_in_time, a.check_out_time) ELSE 0 END), 0) AS total_minutes,
                    COALESCE(SUM(CASE WHEN a.check_out_time IS NOT NULL AND TIMESTAMPDIFF(MINUTE, a.check_in_time, a.check_out_time) > 480 THEN TIMESTAMPDIFF(MINUTE, a.check_in_time, a.check_out_time) - 480 ELSE 0 END), 0) AS overtime_minutes
             FROM employees e
             LEFT JOIN users u ON u.id = e.user_id
             LEFT JOIN positions p ON p.id = e.position_id
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN attendances a ON a.employee_id = e.id AND YEAR(a.check_in_time) = ? AND MONTH(a.check_in_time) = ?
             WHERE e.deleted_at IS NULL
             GROUP BY e.id
             ORDER BY e.employee_code ASC",
            [$year, $month]
        );

        $monthAttTotal = 0;
        $monthAttOnTime = 0;
        $monthAttLate = 0;
        $monthAttMinutes = 0;
        foreach ($empRecapRows as &$er) {
            $er['total_days'] = (int) $er['total_days'];
            $er['ontime_days'] = (int) $er['ontime_days'];
            $er['late_days'] = (int) $er['late_days'];
            $er['work_hours'] = round(((int) $er['total_minutes']) / 60, 1);
            $er['overtime_hours'] = round(((int) $er['overtime_minutes']) / 60, 1);

            $monthAttTotal += $er['total_days'];
            $monthAttOnTime += $er['ontime_days'];
            $monthAttLate += $er['late_days'];
            $monthAttMinutes += (int) $er['total_minutes'];
        }
        unset($er);

        $monthOnTimeRate = $monthAttTotal > 0 ? round(($monthAttOnTime / $monthAttTotal) * 100, 1) : 0.0;
        $monthAvgHours = $monthAttTotal > 0 ? round(($monthAttMinutes / 60) / $monthAttTotal, 1) : 0.0;

        // Monthly daily attendance logs (latest 50 for selected month)
        $monthAttLogs = Attendance::hydrateMany(Database::fetchAll(
            'SELECT * FROM attendances WHERE YEAR(check_in_time) = ? AND MONTH(check_in_time) = ? ORDER BY check_in_time DESC LIMIT 50',
            [$year, $month]
        ));

        $salesLabels = array_values($monthNamesShort);
        $salesValues = array_values($monthlyPayments);

        view('reports.index', compact(
            'activeTab',
            'year',
            'month',
            'availableYears',
            'monthNamesFull',
            'monthNamesShort',
            'salesLabels',
            'salesValues',
            'monthlyPayments',
            'monthlyOrderTotals',
            'monthlyOrderCounts',
            'monthlyOrderQty',
            'monthOrders',
            'monthOrderCount',
            'monthTotalQty',
            'monthTotalOmset',
            'monthTotalRemaining',
            'monthPaymentReceived',
            'yearTotalOmset',
            'yearTotalPayments',
            'yearTotalOrders',
            'packageBreakdown',
            'monthlyAttTotal',
            'monthlyAttOnTime',
            'monthlyAttLate',
            'empRecapRows',
            'monthAttTotal',
            'monthAttOnTime',
            'monthAttLate',
            'monthOnTimeRate',
            'monthAvgHours',
            'monthAttLogs'
        ));
    }
}
