<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Audit Log Sistem - Eighteen ERP'); ?>

<?php
$filters = $filters ?? [
    'search' => '',
    'resource_type' => '',
    'actor_user_id' => '',
    'date_from' => '',
    'date_to' => '',
];
$resourceTypes = $resourceTypes ?? [];
$actors = $actors ?? [];

$hasActiveFilters = ($filters['search'] !== '' || $filters['resource_type'] !== '' || $filters['actor_user_id'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '');

$actionBadgeClass = static function (string $action): string {
    $lower = strtolower($action);
    if (str_contains($lower, 'deleted') || str_contains($lower, 'revoked') || str_contains($lower, 'rejected') || str_contains($lower, 'cancelled')) {
        return 'bg-red-50 text-red-700 border-red-200';
    }
    if (str_contains($lower, 'override') || str_contains($lower, 'revision') || str_contains($lower, 'full_access')) {
        return 'bg-amber-50 text-amber-800 border-amber-200';
    }
    if (str_contains($lower, 'created') || str_contains($lower, 'granted') || str_contains($lower, 'approved') || str_contains($lower, 'recorded') || str_contains($lower, 'completed')) {
        return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    }
    return 'bg-blue-50 text-[#005BB5] border-blue-200';
};

$decodeAuditJson = static function (mixed $raw): mixed {
    if ($raw === null || $raw === '') {
        return null;
    }
    if (is_array($raw)) {
        return $raw;
    }
    $decoded = json_decode((string) $raw, true);
    return json_last_error() === JSON_ERROR_NONE ? $decoded : (string) $raw;
};

$pageLogsPayload = [];
foreach ($logs as $log) {
    $rawCreatedAt = (string) $log->getRawAttribute('created_at', '');
    $formattedTime = $rawCreatedAt !== '' ? \Core\DateTimeHelper::parse($rawCreatedAt)->format('d M Y, H:i:s') : '-';
    $pageLogsPayload[(int) $log->id] = [
        'id' => (int) $log->id,
        'created_at' => $formattedTime,
        'raw_created_at' => $rawCreatedAt,
        'actor_name' => (string) ($log->actor_name ?: 'Sistem'),
        'actor_email' => (string) ($log->actor_email ?: ''),
        'actor_role_name' => (string) ($log->actor_role_name ?: '-'),
        'action' => (string) $log->action,
        'resource_type' => (string) $log->resource_type,
        'resource_id' => $log->resource_id !== null ? (string) $log->resource_id : null,
        'before_values' => $decodeAuditJson($log->getRawAttribute('before_values')),
        'after_values' => $decodeAuditJson($log->getRawAttribute('after_values')),
        'reason' => $log->reason !== null ? (string) $log->reason : null,
        'request_id' => $log->request_id !== null ? (string) $log->request_id : null,
        'ip_address' => $log->ip_address !== null ? (string) $log->ip_address : null,
        'user_agent' => $log->user_agent !== null ? (string) $log->user_agent : null,
    ];
}
?>

<?php \Core\View::section('content'); ?>
<div class="space-y-6" x-data="auditLogViewer()">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Audit Log Sistem</h1>
            <p class="text-sm text-[#4B5563] mt-1">Rekam jejak aktivitas kritis sistem untuk transparansi, keamanan RBAC, dan ketertelusuran data.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-gray-200 text-xs font-semibold text-[#4B5563] shadow-xs">
                <i class="fa-solid fa-lock text-[11px] text-[#005BB5]" aria-hidden="true"></i>
                Immutable &middot; Read-Only
            </span>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6">
        <form action="<?= e(url('/audit-logs')) ?>" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5">
                <!-- Search -->
                <div class="sm:col-span-2">
                    <label for="audit_search" class="block text-xs font-semibold uppercase tracking-wider text-[#4B5563] mb-1.5">Pencarian</label>
                    <div class="relative">
                        <input id="audit_search" type="text" name="search" value="<?= e($filters['search']) ?>"
                               placeholder="Aksi, resource, ID, alasan, request ID, aktor..."
                               class="w-full pl-9 pr-3 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[#4B5563]" aria-hidden="true"></i>
                    </div>
                </div>

                <!-- Resource Type -->
                <div>
                    <label for="audit_resource_type" class="block text-xs font-semibold uppercase tracking-wider text-[#4B5563] mb-1.5">Resource</label>
                    <select id="audit_resource_type" name="resource_type"
                            class="w-full px-3 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        <option value="">Semua Resource</option>
                        <?php foreach ($resourceTypes as $rt): ?>
                            <option value="<?= e($rt) ?>" <?= $filters['resource_type'] === $rt ? 'selected' : '' ?>><?= e($rt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Actor -->
                <div>
                    <label for="audit_actor" class="block text-xs font-semibold uppercase tracking-wider text-[#4B5563] mb-1.5">Aktor</label>
                    <select id="audit_actor" name="actor_user_id"
                            class="w-full px-3 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                        <option value="">Semua Aktor</option>
                        <?php foreach ($actors as $act): ?>
                            <?php $actId = (string) $act['id']; ?>
                            <option value="<?= e($actId) ?>" <?= $filters['actor_user_id'] === $actId ? 'selected' : '' ?>>
                                <?= e($act['name']) ?><?= !empty($act['role_name']) ? ' (' . e($act['role_name']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label for="audit_date_from" class="block text-xs font-semibold uppercase tracking-wider text-[#4B5563] mb-1.5">Dari Tanggal</label>
                    <input id="audit_date_from" type="date" name="date_from" value="<?= e($filters['date_from']) ?>"
                           class="w-full px-3 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                </div>

                <!-- Date To -->
                <div>
                    <label for="audit_date_to" class="block text-xs font-semibold uppercase tracking-wider text-[#4B5563] mb-1.5">Sampai Tanggal</label>
                    <input id="audit_date_to" type="date" name="date_to" value="<?= e($filters['date_to']) ?>"
                           class="w-full px-3 py-2.5 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5]">
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                <div class="text-xs text-[#4B5563] font-medium tabular-nums">
                    Ditemukan <strong class="text-[#111827]"><?= e(number_format($logs->total(), 0, ',', '.')) ?></strong> catatan audit
                </div>
                <div class="flex items-center gap-2.5">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= e(url('/audit-logs')) ?>"
                           class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-[#4B5563] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            Reset
                        </a>
                    <?php endif; ?>
                    <button type="submit"
                            class="inline-flex items-center justify-center px-4 py-2 text-sm font-bold text-white bg-[#005BB5] rounded-lg hover:bg-[#004891] transition-colors shadow-sm">
                        <i class="fa-solid fa-filter mr-2 text-xs" aria-hidden="true"></i>
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Audit Logs Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-[#FAFAFA]">
                    <tr>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] whitespace-nowrap">Waktu</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] whitespace-nowrap">Aktor</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] whitespace-nowrap">Aksi</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] whitespace-nowrap">Resource</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Alasan / Catatan</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] whitespace-nowrap">Request ID &amp; IP</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right whitespace-nowrap">Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <?php $__empty_1 = true; foreach ($logs as $log): $__empty_1 = false; ?>
                        <?php
                        $entry = $pageLogsPayload[(int) $log->id];
                        $hasBeforeOrAfter = ($entry['before_values'] !== null || $entry['after_values'] !== null);
                        ?>
                        <tr class="hover:bg-[#FAFAFA] transition-colors align-top">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-mono text-xs font-semibold text-[#111827] tabular-nums"><?= e($entry['created_at']) ?></div>
                                <div class="font-mono text-[11px] text-[#4B5563] mt-0.5 tabular-nums">#<?= e($entry['id']) ?></div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-[#111827] text-xs sm:text-sm"><?= e($entry['actor_name']) ?></div>
                                <div class="mt-0.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-[#4B5563]">
                                        <?= e($entry['actor_role_name']) ?>
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono font-semibold border <?= e($actionBadgeClass($entry['action'])) ?>">
                                    <?= e($entry['action']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-[#111827] border border-gray-200">
                                    <?= e($entry['resource_type']) ?>
                                </span>
                                <?php if ($entry['resource_id'] !== null && $entry['resource_id'] !== ''): ?>
                                    <span class="font-mono text-xs text-[#4B5563] ml-1 tabular-nums">#<?= e($entry['resource_id']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 max-w-[260px]">
                                <?php if ($entry['reason']): ?>
                                    <p class="text-xs text-[#111827] line-clamp-2" title="<?= e($entry['reason']) ?>"><?= e($entry['reason']) ?></p>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-mono text-[11px] text-[#111827]"><?= e($entry['request_id'] ?: '-') ?></div>
                                <div class="font-mono text-[11px] text-[#4B5563] mt-0.5 tabular-nums"><?= e($entry['ip_address'] ?: '-') ?></div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <button type="button" @click="openDiff(<?= e($entry['id']) ?>)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors <?= $hasBeforeOrAfter ? 'bg-[#EFF6FF] text-[#005BB5] border-blue-200 hover:bg-[#005BB5] hover:text-white' : 'bg-white text-[#4B5563] border-gray-300 hover:bg-gray-50' ?>">
                                    <i class="fa-solid fa-code-compare text-[11px]" aria-hidden="true"></i>
                                    <span>Detail Diff</span>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; if ($__empty_1): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center text-[#4B5563]">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <i class="fa-solid fa-clipboard-list text-2xl text-gray-300" aria-hidden="true"></i>
                                    <span class="font-medium text-sm">Belum ada catatan audit yang sesuai filter.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($logs->hasPages()): ?>
            <div class="px-6 py-4 border-t border-gray-200"><?= $logs->links() ?></div>
        <?php endif; ?>
    </div>

    <!-- Detail Diff Modal -->
    <template x-teleport="body">
    <div x-show="diffModalOpen" x-cloak role="dialog" aria-modal="true"
         class="fixed inset-0 z-[100] flex items-center justify-center p-3 sm:p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="diffModalOpen = false">
        <div @click.outside="diffModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-[940px] max-h-[90dvh] overflow-hidden transform transition-all border border-gray-200 flex flex-col"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="scale-95 translate-y-2 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-2 opacity-0">

            <!-- Header -->
            <div class="flex items-start sm:items-center justify-between gap-3 px-5 sm:px-6 py-4 border-b border-gray-200 bg-white flex-shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center flex-wrap gap-2">
                        <h3 class="text-base font-bold text-[#111827]">Detail Perubahan Audit</h3>
                        <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-blue-50 text-[#005BB5] border border-blue-200" x-text="selectedLog?.action || '-'"></span>
                        <span class="font-mono text-xs text-[#4B5563] tabular-nums" x-text="selectedLog ? ('#' + selectedLog.id) : ''"></span>
                    </div>
                    <p class="text-xs text-[#4B5563] mt-0.5 tabular-nums" x-text="selectedLog ? (selectedLog.created_at + ' · ' + selectedLog.actor_name + ' (' + selectedLog.actor_role_name + ')') : ''"></p>
                </div>
                <button @click="diffModalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all shrink-0" aria-label="Tutup modal">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-y-auto overscroll-contain px-5 sm:px-6 py-5 space-y-5" x-show="selectedLog">
                <!-- Metadata Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 p-4 rounded-xl bg-[#FAFAFA] border border-gray-200 text-xs">
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563]">Aktor</div>
                        <div class="font-bold text-[#111827] mt-0.5" x-text="selectedLog?.actor_name || 'Sistem'"></div>
                        <div class="text-[#4B5563]" x-text="selectedLog?.actor_role_name || '-'"></div>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563]">Resource</div>
                        <div class="font-mono font-semibold text-[#111827] mt-0.5"
                             x-text="(selectedLog?.resource_type || '-') + (selectedLog?.resource_id ? ' #' + selectedLog.resource_id : '')"></div>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563]">Request ID</div>
                        <div class="font-mono text-[#111827] mt-0.5 break-all" x-text="selectedLog?.request_id || '-'"></div>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563]">IP Address</div>
                        <div class="font-mono text-[#111827] mt-0.5 tabular-nums" x-text="selectedLog?.ip_address || '-'"></div>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4" x-show="selectedLog?.reason">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563]">Alasan / Catatan</div>
                        <div class="text-[#111827] mt-0.5 font-medium" x-text="selectedLog?.reason"></div>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4" x-show="selectedLog?.user_agent">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#4B5563]">User Agent</div>
                        <div class="font-mono text-[11px] text-[#4B5563] mt-0.5 break-all" x-text="selectedLog?.user_agent"></div>
                    </div>
                </div>

                <!-- Field-by-field Diff Summary (when object diff available) -->
                <div x-show="diffRows.length > 0" class="border border-gray-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-2.5 bg-[#FAFAFA] border-b border-gray-200 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#111827]">Ringkasan Perubahan Field</span>
                        <span class="text-[11px] font-semibold text-[#4B5563] tabular-nums" x-text="diffRows.length + ' field'"></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-white">
                                <tr>
                                    <th class="px-4 py-2 text-left font-semibold text-[#4B5563] w-1/4">Field</th>
                                    <th class="px-4 py-2 text-left font-semibold text-red-700 w-[37.5%]">Sebelum (Before)</th>
                                    <th class="px-4 py-2 text-left font-semibold text-emerald-700 w-[37.5%]">Sesudah (After)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <template x-for="row in diffRows" :key="row.key">
                                    <tr :class="row.changed ? 'bg-amber-50/40' : 'bg-white'">
                                        <td class="px-4 py-2 font-mono font-semibold text-[#111827] align-top">
                                            <span x-text="row.key"></span>
                                            <span x-show="row.changed" class="ml-1 inline-block h-1.5 w-1.5 rounded-full bg-amber-500 align-middle" title="Berubah"></span>
                                        </td>
                                        <td class="px-4 py-2 font-mono text-[#4B5563] break-all whitespace-pre-wrap align-top"
                                            :class="row.changed ? 'text-red-700 bg-red-50/40' : ''"
                                            x-text="row.beforeText"></td>
                                        <td class="px-4 py-2 font-mono text-[#111827] break-all whitespace-pre-wrap align-top"
                                            :class="row.changed ? 'text-emerald-800 bg-emerald-50/40 font-semibold' : ''"
                                            x-text="row.afterText"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Raw JSON Before / After Panels -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="border border-gray-200 rounded-xl overflow-hidden flex flex-col">
                        <div class="px-4 py-2.5 bg-red-50/60 border-b border-gray-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-red-800">Before (JSON Sebelum)</span>
                            <span class="text-[11px] font-mono text-red-700" x-text="selectedLog?.before_values !== null ? 'Object/Data' : 'null'"></span>
                        </div>
                        <div class="p-4 bg-[#FAFAFA] flex-1 overflow-x-auto">
                            <template x-if="selectedLog?.before_values !== null">
                                <pre class="font-mono text-xs text-[#111827] leading-relaxed whitespace-pre-wrap break-words" x-text="formatJson(selectedLog.before_values)"></pre>
                            </template>
                            <template x-if="selectedLog?.before_values === null">
                                <p class="text-xs text-[#4B5563] italic">Tidak ada nilai sebelum (data baru dibuat).</p>
                            </template>
                        </div>
                    </div>

                    <div class="border border-gray-200 rounded-xl overflow-hidden flex flex-col">
                        <div class="px-4 py-2.5 bg-emerald-50/60 border-b border-gray-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-800">After (JSON Sesudah)</span>
                            <span class="text-[11px] font-mono text-emerald-700" x-text="selectedLog?.after_values !== null ? 'Object/Data' : 'null'"></span>
                        </div>
                        <div class="p-4 bg-[#FAFAFA] flex-1 overflow-x-auto">
                            <template x-if="selectedLog?.after_values !== null">
                                <pre class="font-mono text-xs text-[#111827] leading-relaxed whitespace-pre-wrap break-words" x-text="formatJson(selectedLog.after_values)"></pre>
                            </template>
                            <template x-if="selectedLog?.after_values === null">
                                <p class="text-xs text-[#4B5563] italic">Tidak ada nilai sesudah (data dihapus).</p>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-end px-5 sm:px-6 py-3.5 border-t border-gray-200 bg-[#FAFAFA] flex-shrink-0">
                <button @click="diffModalOpen = false" type="button"
                        class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-[#111827] bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    </template>
</div>

<script type="application/json" id="audit-logs-page-data"><?= json_encode($pageLogsPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php \Core\View::endSection(); ?>

<?php \Core\View::push('scripts'); ?>
<script>
function auditLogViewer() {
    let logsMap = {};
    try {
        const el = document.getElementById('audit-logs-page-data');
        if (el && el.textContent) {
            logsMap = JSON.parse(el.textContent);
        }
    } catch (e) {
        logsMap = {};
    }

    return {
        diffModalOpen: false,
        selectedLog: null,
        diffRows: [],

        openDiff(id) {
            const entry = logsMap[String(id)] || logsMap[id] || null;
            if (!entry) return;
            this.selectedLog = entry;
            this.diffRows = this.buildDiffRows(entry.before_values, entry.after_values);
            this.diffModalOpen = true;
        },

        formatJson(val) {
            if (val === null || val === undefined) return 'null';
            if (typeof val === 'string') return val;
            try {
                return JSON.stringify(val, null, 2);
            } catch (e) {
                return String(val);
            }
        },

        formatInline(val) {
            if (val === undefined) return '—';
            if (val === null) return 'null';
            if (typeof val === 'object') {
                return JSON.stringify(val);
            }
            return String(val);
        },

        buildDiffRows(beforeVal, afterVal) {
            const isObj = v => v !== null && typeof v === 'object' && !Array.isArray(v);
            if (!isObj(beforeVal) && !isObj(afterVal)) return [];
            const b = isObj(beforeVal) ? beforeVal : {};
            const a = isObj(afterVal) ? afterVal : {};
            const keys = Array.from(new Set([...Object.keys(b), ...Object.keys(a)]));
            const rows = keys.map(key => {
                const bv = b[key];
                const av = a[key];
                const changed = JSON.stringify(bv) !== JSON.stringify(av);
                return {
                    key,
                    changed,
                    beforeText: this.formatInline(bv),
                    afterText: this.formatInline(av),
                };
            });
            // Show changed fields first for quicker auditing
            rows.sort((x, y) => Number(y.changed) - Number(x.changed));
            return rows;
        }
    };
}
</script>
<?php \Core\View::endPush(); ?>
