<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Core\Database;

class ReportController extends Controller
{
    public function index(): void
    {
        $monthlySales = array_fill(1, 12, 0.0);
        $year = (int) date('Y');
        $month = (int) date('m');

        $driver = Database::driver();
        if ($driver === 'sqlite') {
            $rows = Database::fetchAll(
                "SELECT CAST(strftime('%m', payment_date) AS INTEGER) AS month, SUM(amount) AS total
                 FROM payments WHERE strftime('%Y', payment_date) = ? GROUP BY month",
                [(string) $year]
            );
        } else {
            $rows = Database::fetchAll(
                'SELECT MONTH(payment_date) AS month, SUM(amount) AS total
                 FROM payments WHERE YEAR(payment_date) = ? GROUP BY MONTH(payment_date)',
                [$year]
            );
        }

        foreach ($rows as $row) {
            $m = (int) $row['month'];
            if ($m >= 1 && $m <= 12) {
                $monthlySales[$m] = (float) $row['total'];
            }
        }

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $salesLabels = [];
        $salesValues = [];
        foreach ($monthlySales as $m => $val) {
            $salesLabels[] = $monthNames[$m];
            $salesValues[] = $val;
        }

        if ($driver === 'sqlite') {
            $empRows = Database::fetchAll(
                "SELECT e.*,
                    (SELECT COUNT(*) FROM attendances a
                     WHERE a.employee_id = e.id
                       AND CAST(strftime('%m', a.check_in_time) AS INTEGER) = ?
                       AND CAST(strftime('%Y', a.check_in_time) AS INTEGER) = ?) AS attendances_count
                 FROM employees e
                 WHERE e.deleted_at IS NULL
                 ORDER BY e.employee_code ASC",
                [$month, $year]
            );
        } else {
            $empRows = Database::fetchAll(
                'SELECT e.*,
                    (SELECT COUNT(*) FROM attendances a
                     WHERE a.employee_id = e.id
                       AND MONTH(a.check_in_time) = ?
                       AND YEAR(a.check_in_time) = ?) AS attendances_count
                 FROM employees e
                 WHERE e.deleted_at IS NULL
                 ORDER BY e.employee_code ASC',
                [$month, $year]
            );
        }
        $attendanceRecap = Employee::hydrateMany($empRows);

        view('reports.index', compact('salesLabels', 'salesValues', 'attendanceRecap'));
    }
}
