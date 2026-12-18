<?php \Core\View::extend('layouts.admin'); ?>

<?php \Core\View::section('title', 'Log Absensi - Eighteen ERP'); ?>

<?php \Core\View::section('content'); ?>
<?php
    $search = $search ?? '';
    $date = $date ?? '';
    $status = $status ?? '';
    $locationStatus = $locationStatus ?? '';
    $hasActiveFilter = ($search !== '' || $date !== '' || $status !== '' || $locationStatus !== '');
?>
<div class="space-y-8" x-data="attendanceManager()">
    <!-- Header Page -->
    <div>
        <h1 class="text-2xl font-extrabold text-[#111827] tracking-tight">Log Absensi</h1>
        <p class="text-sm text-[#4B5563] mt-1">Pantau kehadiran karyawan, koordinat GPS, jarak radius, dan status validasi lokasi.</p>
    </div>

    <!-- Filter & Listing Card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <!-- Search & Filter Bar -->
        <div class="p-6 border-b border-gray-200 space-y-4">
            <form action="<?= e(route('attendances.index')) ?>" method="GET" class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center justify-between">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1">
                    <div class="relative">
                        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nama atau kode karyawan..."
                            class="w-full pl-4 pr-10 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent transition-all">
                        <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[#4B5563]">
                            <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                        </span>
                    </div>

                    <input type="date" name="date" value="<?= e($date) ?>" aria-label="Filter tanggal absensi"
                        class="w-full px-3.5 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent transition-all">

                    <select name="status" aria-label="Filter status kehadiran"
                        class="w-full px-3.5 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent transition-all">
                        <option value="">Semua Kehadiran</option>
                        <option value="Hadir" <?= $status === 'Hadir' ? 'selected' : '' ?>>Hadir</option>
                        <option value="Terlambat" <?= $status === 'Terlambat' ? 'selected' : '' ?>>Terlambat</option>
                    </select>

                    <select name="location_status" aria-label="Filter validasi lokasi"
                        class="w-full px-3.5 py-2 bg-white border border-gray-500 rounded-lg text-base sm:text-sm text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#005BB5] focus:border-transparent transition-all">
                        <option value="">Semua Validasi Lokasi</option>
                        <option value="valid" <?= $locationStatus === 'valid' ? 'selected' : '' ?>>Valid (Dalam Radius)</option>
                        <option value="bypass" <?= $locationStatus === 'bypass' ? 'selected' : '' ?>>Bypass</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                        class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-[#005BB5] hover:bg-[#004891] text-white text-sm font-semibold transition-colors">
                        <i class="fa-solid fa-filter mr-1.5 text-xs" aria-hidden="true"></i> Filter
                    </button>
                    <?php if ($hasActiveFilter): ?>
                        <a href="<?= e(route('attendances.index')) ?>"
                           class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-white border border-gray-500 text-[#111827] hover:bg-gray-50 text-sm font-semibold transition-colors">
                            Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="flex items-center justify-between text-xs text-[#4B5563]">
                <span>Menampilkan data absensi berbasis koordinat GPS</span>
                <span class="font-semibold text-[#111827] tabular-nums">Total Record: <?= e($attendances->total()) ?></span>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left">
                <thead class="bg-[#FAFAFA]">
                    <tr>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] w-12 text-center">No</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Karyawan</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Status &amp; Validasi</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Absen Masuk &amp; GPS</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Absen Keluar &amp; GPS</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563]">Kantor &amp; Shift</th>
                        <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-[#4B5563] text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($attendances as $att): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                        <?php
                            $officeObj = $att->office ?? $att->employee?->office;
                            $shiftObj = $att->workShift ?? $att->employee?->workShift;
                            $locStatus = strtolower((string) ($att->location_validation_status ?: 'valid'));
                            $hasInCoords = ($att->check_in_latitude !== null && $att->check_in_longitude !== null);
                            $hasOutCoords = ($att->check_out_latitude !== null && $att->check_out_longitude !== null);
                            $inLatFmt = $hasInCoords ? number_format((float) $att->check_in_latitude, 6, '.', '') : null;
                            $inLngFmt = $hasInCoords ? number_format((float) $att->check_in_longitude, 6, '.', '') : null;
                            $outLatFmt = $hasOutCoords ? number_format((float) $att->check_out_latitude, 6, '.', '') : null;
                            $outLngFmt = $hasOutCoords ? number_format((float) $att->check_out_longitude, 6, '.', '') : null;
                            $inMapsUrl = $hasInCoords ? 'https://www.google.com/maps/search/?api=1&query=' . $att->check_in_latitude . ',' . $att->check_in_longitude : null;
                            $outMapsUrl = $hasOutCoords ? 'https://www.google.com/maps/search/?api=1&query=' . $att->check_out_latitude . ',' . $att->check_out_longitude : null;
                        ?>
                        <tr class="hover:bg-[#FAFAFA] transition-colors">
                            <td class="px-5 py-4 text-center text-sm font-medium text-[#4B5563] tabular-nums"><?= e(($attendances->currentPage() - 1) * $attendances->perPage() + $loop->iteration) ?></td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-[#111827]"><?= e($att->employee->user->name ?? 'Pengguna Dihapus') ?></div>
                                <div class="text-xs text-[#4B5563] font-mono"><?= e($att->employee->employee_code ?? '-') ?></div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-col items-start gap-1.5">
                                    <?php if ($att->attendance_status === 'Hadir'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Hadir</span>
                                    <?php elseif ($att->attendance_status === 'Terlambat'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">Terlambat</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200"><?= e($att->attendance_status) ?></span>
                                    <?php endif; ?>

                                    <?php if ($locStatus === 'bypass'): ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                            <i class="fa-solid fa-shield-exclamation text-[10px]" aria-hidden="true"></i>
                                            Bypass
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-blue-50 text-[#005BB5] border border-blue-200">
                                            <i class="fa-solid fa-location-dot text-[10px]" aria-hidden="true"></i>
                                            Valid
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-medium text-[#111827] tabular-nums">
                                    <?= e($att->check_in_time ? $att->check_in_time->format('d M Y H:i:s') : '-') ?>
                                </div>
                                <?php if ($hasInCoords): ?>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                                        <a href="<?= e($inMapsUrl) ?>" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 text-[#005BB5] hover:text-[#004891] hover:underline font-mono tabular-nums">
                                            <i class="fa-solid fa-map-pin text-[10px]" aria-hidden="true"></i>
                                            <span><?= e($inLatFmt) ?>, <?= e($inLngFmt) ?></span>
                                        </a>
                                        <?php if ($att->check_in_distance !== null): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-gray-100 text-[#4B5563] font-mono tabular-nums text-[11px] font-semibold"><?= e($att->check_in_distance) ?> m</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4">
                                <?php if ($att->check_out_time): ?>
                                    <div class="font-medium text-[#111827] tabular-nums">
                                        <?= e($att->check_out_time->format('d M Y H:i:s')) ?>
                                    </div>
                                    <?php if ($hasOutCoords): ?>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                                            <a href="<?= e($outMapsUrl) ?>" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1 text-[#005BB5] hover:text-[#004891] hover:underline font-mono tabular-nums">
                                                <i class="fa-solid fa-map-pin text-[10px]" aria-hidden="true"></i>
                                                <span><?= e($outLatFmt) ?>, <?= e($outLngFmt) ?></span>
                                            </a>
                                            <?php if ($att->check_out_distance !== null): ?>
                                                <span class="px-1.5 py-0.5 rounded bg-gray-100 text-[#4B5563] font-mono tabular-nums text-[11px] font-semibold"><?= e($att->check_out_distance) ?> m</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-xs font-medium text-[#4B5563]">Belum absen keluar</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4 text-xs text-[#4B5563]">
                                <div class="font-medium text-[#111827]"><?= e($officeObj?->name ?? '-') ?></div>
                                <div class="mt-0.5">
                                    <?= e($shiftObj?->name ?? '-') ?>
                                    <?php if ($officeObj && $officeObj->radius_meter !== null): ?>
                                        <span class="font-mono tabular-nums text-[#4B5563]">(<?= e($officeObj->radius_meter) ?>m)</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <?php
                                    $detailData = [
                                        'employee_name' => $att->employee->user->name ?? '-',
                                        'employee_code' => $att->employee->employee_code ?? '-',
                                        'status' => $att->attendance_status,
                                        'location_validation_status' => $locStatus,
                                        'office' => $officeObj?->name ?? '-',
                                        'office_radius' => $officeObj?->radius_meter,
                                        'shift' => $shiftObj?->name ?? '-',
                                        'check_in_time' => $att->check_in_time ? $att->check_in_time->format('d M Y H:i:s') : '-',
                                        'check_in_latitude' => $inLatFmt,
                                        'check_in_longitude' => $inLngFmt,
                                        'check_in_maps_url' => $inMapsUrl,
                                        'check_in_distance' => $att->check_in_distance,
                                        'check_in_photo' => $att->check_in_photo ? asset('storage/' . $att->check_in_photo) : null,
                                        'check_out_time' => $att->check_out_time ? $att->check_out_time->format('d M Y H:i:s') : '-',
                                        'check_out_latitude' => $outLatFmt,
                                        'check_out_longitude' => $outLngFmt,
                                        'check_out_maps_url' => $outMapsUrl,
                                        'check_out_distance' => $att->check_out_distance,
                                        'check_out_photo' => $att->check_out_photo ? asset('storage/' . $att->check_out_photo) : null,
                                        'notes' => $att->notes,
                                    ];
                                ?>
                                <button type="button" @click='openDetail(<?= e(json_encode($detailData, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>)'
                                        class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg bg-blue-50 text-[#005BB5] hover:bg-blue-100 hover:text-[#004891] transition-colors text-xs font-bold">
                                    <i class="fa-solid fa-eye mr-1.5" aria-hidden="true"></i> Lihat
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; if ($__empty_1): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-[#4B5563]">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <i class="fa-solid fa-user-clock text-2xl text-gray-300" aria-hidden="true"></i>
                                    <span>Log absensi tidak ditemukan.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($attendances->hasPages()): ?>
            <div class="px-6 py-4 border-t border-gray-200">
                <?= $attendances->links() ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Detail Modal -->
    <template x-teleport="body">
    <div x-show="modalOpen" x-cloak
         role="dialog" aria-modal="true" aria-labelledby="attendance-detail-title"
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="modalOpen = false">

        <div @click.outside="modalOpen = false"
             class="bg-white rounded-xl shadow-lg w-[95%] max-w-2xl max-h-[90dvh] overflow-hidden transform transition-all border border-gray-200 flex flex-col"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 translate-y-4 opacity-0" x-transition:enter-end="scale-100 translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 translate-y-0 opacity-100" x-transition:leave-end="scale-95 translate-y-4 opacity-0">

            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-[#FAFAFA] flex-shrink-0">
                <h3 id="attendance-detail-title" class="text-base font-bold text-[#111827]">Detail Absensi Karyawan</h3>
                <button @click="modalOpen = false" type="button" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-500 hover:text-[#111827] hover:bg-gray-200 transition-all" aria-label="Tutup modal">
                    <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain p-6 space-y-6">
                <!-- Info Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <div class="text-xs font-semibold text-[#4B5563] uppercase tracking-wider mb-1">Karyawan</div>
                        <div class="text-sm font-bold text-[#111827]" x-text="detail.employee_name"></div>
                        <div class="text-xs font-mono text-[#4B5563]" x-text="detail.employee_code"></div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-[#4B5563] uppercase tracking-wider mb-1">Status &amp; Validasi Lokasi</div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                  :class="detail.status === 'Hadir' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                                  x-text="detail.status"></span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                                  :class="detail.location_validation_status === 'bypass' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-[#005BB5] border-blue-200'"
                                  x-text="detail.location_validation_status === 'bypass' ? 'Bypass' : 'Valid'"></span>
                        </div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-[#4B5563] uppercase tracking-wider mb-1">Lokasi Kantor</div>
                        <div class="text-sm font-medium text-[#111827]">
                            <span x-text="detail.office"></span>
                            <template x-if="detail.office_radius != null">
                                <span class="text-xs font-mono tabular-nums text-[#4B5563]" x-text="' (Radius ' + detail.office_radius + ' m)'"></span>
                            </template>
                        </div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-[#4B5563] uppercase tracking-wider mb-1">Shift Kerja</div>
                        <div class="text-sm font-medium text-[#111827]" x-text="detail.shift"></div>
                    </div>
                </div>

                <hr class="border-gray-200">

                <!-- GPS Check-in & Check-out Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Check In Box -->
                    <div class="bg-[#FAFAFA] rounded-xl p-4 border border-gray-200">
                        <h4 class="text-sm font-bold text-[#111827] mb-3 border-b border-gray-200 pb-2 flex items-center gap-2">
                            <i class="fa-solid fa-arrow-right-to-bracket text-[#005BB5]" aria-hidden="true"></i>
                            <span>Data Masuk</span>
                        </h4>
                        <div class="space-y-2.5 text-sm">
                            <div class="flex justify-between gap-2">
                                <span class="text-[#4B5563]">Waktu</span>
                                <span class="font-medium text-[#111827] tabular-nums text-right" x-text="detail.check_in_time"></span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-[#4B5563]">Jarak (Geofence)</span>
                                <span class="font-mono font-semibold text-[#111827] tabular-nums" x-text="detail.check_in_distance != null ? detail.check_in_distance + ' m' : '-'"></span>
                            </div>
                            <div class="pt-1 border-t border-gray-200">
                                <span class="text-xs font-semibold text-[#4B5563] block mb-1">Koordinat GPS</span>
                                <template x-if="detail.check_in_maps_url">
                                    <div class="space-y-1.5">
                                        <div class="text-xs font-mono tabular-nums text-[#111827]" x-text="detail.check_in_latitude + ', ' + detail.check_in_longitude"></div>
                                        <a :href="detail.check_in_maps_url" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-gray-300 text-xs font-semibold text-[#005BB5] hover:bg-blue-50 hover:border-blue-300 transition-colors">
                                            <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                                            <span>Buka di Google Maps</span>
                                        </a>
                                    </div>
                                </template>
                                <template x-if="!detail.check_in_maps_url">
                                    <span class="text-xs text-[#4B5563]">-</span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Check Out Box -->
                    <div class="bg-[#FAFAFA] rounded-xl p-4 border border-gray-200">
                        <h4 class="text-sm font-bold text-[#111827] mb-3 border-b border-gray-200 pb-2 flex items-center gap-2">
                            <i class="fa-solid fa-arrow-right-from-bracket text-[#B45309]" aria-hidden="true"></i>
                            <span>Data Pulang</span>
                        </h4>
                        <div class="space-y-2.5 text-sm">
                            <div class="flex justify-between gap-2">
                                <span class="text-[#4B5563]">Waktu</span>
                                <span class="font-medium text-[#111827] tabular-nums text-right" x-text="detail.check_out_time"></span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-[#4B5563]">Jarak (Geofence)</span>
                                <span class="font-mono font-semibold text-[#111827] tabular-nums" x-text="detail.check_out_distance != null ? detail.check_out_distance + ' m' : '-'"></span>
                            </div>
                            <div class="pt-1 border-t border-gray-200">
                                <span class="text-xs font-semibold text-[#4B5563] block mb-1">Koordinat GPS</span>
                                <template x-if="detail.check_out_maps_url">
                                    <div class="space-y-1.5">
                                        <div class="text-xs font-mono tabular-nums text-[#111827]" x-text="detail.check_out_latitude + ', ' + detail.check_out_longitude"></div>
                                        <a :href="detail.check_out_maps_url" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-gray-300 text-xs font-semibold text-[#005BB5] hover:bg-blue-50 hover:border-blue-300 transition-colors">
                                            <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                                            <span>Buka di Google Maps</span>
                                        </a>
                                    </div>
                                </template>
                                <template x-if="!detail.check_out_maps_url">
                                    <span class="text-xs text-[#4B5563]">-</span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Historic Photo Archive (Only rendered for legacy records that already have photos) -->
                <template x-if="detail.check_in_photo || detail.check_out_photo">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="text-xs font-semibold text-[#4B5563] uppercase tracking-wider">Arsip Foto Historis</div>
                            <span class="text-[11px] text-[#4B5563]">Data lama sebelum absensi GPS-only</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <template x-if="detail.check_in_photo">
                                <div class="bg-[#FAFAFA] rounded-xl p-3 border border-gray-200">
                                    <span class="text-xs font-semibold text-[#4B5563] block mb-2">Foto Masuk (Historis)</span>
                                    <img :src="detail.check_in_photo" alt="Foto Masuk Historis" class="w-full h-40 object-cover rounded-lg border border-gray-200">
                                </div>
                            </template>
                            <template x-if="detail.check_out_photo">
                                <div class="bg-[#FAFAFA] rounded-xl p-3 border border-gray-200">
                                    <span class="text-xs font-semibold text-[#4B5563] block mb-2">Foto Pulang (Historis)</span>
                                    <img :src="detail.check_out_photo" alt="Foto Pulang Historis" class="w-full h-40 object-cover rounded-lg border border-gray-200">
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <div x-show="detail.notes">
                    <div class="text-xs font-semibold text-[#4B5563] uppercase tracking-wider mb-1">Catatan Tambahan</div>
                    <div class="text-sm text-[#111827] bg-amber-50 p-3 rounded-lg border border-amber-200" x-text="detail.notes"></div>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-gray-200 bg-[#FAFAFA] flex justify-end flex-shrink-0">
                <button @click="modalOpen = false" type="button" class="px-5 py-2.5 bg-white border border-gray-500 text-[#111827] font-bold rounded-lg hover:bg-gray-50 transition-colors text-sm">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    </template>
</div>

<script>
    function attendanceManager() {
        return {
            modalOpen: false,
            detail: {},
            openDetail(data) {
                this.detail = data;
                this.modalOpen = true;
            }
        }
    }
</script>
<?php \Core\View::endSection(); ?>
