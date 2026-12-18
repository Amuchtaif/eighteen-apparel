<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Order;
use Core\Database;

class DashboardController extends Controller
{
    public function index(): void
    {
        $today = now()->toDateString();

        $activeOrdersCount = Order::countWhere("status_produksi != 'Selesai'");
        $completedOrdersCount = Order::countWhere("status_produksi = 'Selesai'");
        $totalOmset = Order::sumColumn('total_tagihan');
        $totalPiutang = Order::sumColumn('sisa_tagihan');
        $employeeAttendance = Attendance::countWhere('DATE(check_in_time) = ?', [$today]);

        $statusGroups = [
            'Antrian'    => ['Antrian', 'Menunggu Review', 'Input Pesanan', 'Desain', 'Layouting dan Verifikasi Data'],
            'Print'      => ['Print', 'Print Sublime'],
            'Press'      => ['Press'],
            'Pola'       => ['Pola'],
            'Jahit'      => ['Jahit'],
            'Finish'     => ['Finish', 'Finishing dan QC'],
            'Siap Kirim' => ['Siap Kirim', 'Pengiriman atau Pickup'],
            'Selesai'    => ['Selesai'],
        ];
        $productionStatusCounts = [];
        foreach ($statusGroups as $label => $matches) {
            $placeholders = implode(',', array_fill(0, count($matches), '?'));
            $productionStatusCounts[$label] = Order::countWhere("status_produksi IN ({$placeholders})", $matches);
        }

        $closestDeadlines = Order::hydrateMany(Database::fetchAll(
            "SELECT * FROM orders WHERE deleted_at IS NULL AND status_produksi != 'Selesai' ORDER BY deadline ASC LIMIT 10"
        ));

        $recentOrders = Order::hydrateMany(Database::fetchAll(
            'SELECT * FROM orders WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5'
        ));

        view('dashboard.index', compact(
            'activeOrdersCount',
            'completedOrdersCount',
            'totalOmset',
            'totalPiutang',
            'employeeAttendance',
            'productionStatusCounts',
            'closestDeadlines',
            'recentOrders'
        ));
    }
}
