<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\ProductionLog;
use App\Models\ProductionStage;
use Core\Database;

class ProductionService
{
    public function transitionStage(int $orderId, int $stageId, ?string $notes = null, ?int $userId = null): ProductionLog
    {
        return Database::transaction(function () use ($orderId, $stageId, $notes, $userId) {
            $order = Order::findOrFail($orderId);
            $stage = ProductionStage::findOrFail($stageId);
            $updaterId = $userId ?? auth_id() ?? UserSeederHelper::getFirstAdminId();

            Database::query(
                'UPDATE production_logs SET completed_at = ? WHERE order_id = ? AND completed_at IS NULL',
                [now()->toDateTimeString(), $orderId]
            );

            $newLog = ProductionLog::create([
                'order_id' => $orderId,
                'stage_id' => $stageId,
                'updated_by' => $updaterId,
                'notes' => $notes,
                'started_at' => now()->toDateTimeString(),
            ]);

            $order->update(['status_produksi' => $stage->name]);

            ActivityLog::create([
                'user_id' => $updaterId,
                'module' => 'Production',
                'action' => 'Stage Changed',
                'description' => "Order {$order->kode_order} transitioned to stage '{$stage->name}'.",
                'ip_address' => request()->ip(),
            ]);

            return $newLog;
        });
    }
}
