<?php \Core\View::extend('layouts.employee-mobile'); ?>

<?php \Core\View::section('title', 'Dashboard Karyawan - Eighteen ERP'); ?>

<?php \Core\View::section('content'); ?>
<div class="space-y-5">

    <!-- Employee Profile Card -->
    <section aria-label="Profil karyawan" class="bg-white rounded-xl border border-gray-200 overflow-hidden animate-fade-in-up" id="employee-profile-card">
        <div class="p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="h-12 w-12 rounded-xl bg-[#111827] flex items-center justify-center shrink-0" aria-hidden="true">
                        <span class="text-base font-bold text-white uppercase tracking-tight"><?= e(substr($employee->user->name ?? 'NA', 0, 2)) ?></span>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base font-bold text-[#111827] truncate leading-snug"><?= e($employee->user->name ?? 'Nama Karyawan') ?></h1>
                        <p class="text-xs font-medium text-[#4B5563] mt-0.5 leading-snug"><?= e($employee->position->name ?? 'Staff') ?></p>
                    </div>
                </div>

                <div class="shrink-0 text-right">
                    <span class="text-xs font-medium text-[#4B5563] block leading-tight">Absen Terakhir</span>
                    <?php if ($todayAttendance): ?>
                        <p class="text-sm font-bold text-[#111827] mt-0.5 font-mono tabular-nums"><?= e($todayAttendance->check_in_time->format('H:i')) ?></p>
                        <span class="inline-block text-xs font-semibold px-2 py-0.5 rounded-md mt-1
                            <?= $todayAttendance->check_out_time ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-blue-50 text-[#005BB5] border border-blue-200' ?>">
                            <?= e($todayAttendance->check_out_time ? 'Keluar' : 'Masuk') ?>
                        </span>
                    <?php else: ?>
                        <p class="text-sm font-semibold text-[#4B5563] mt-0.5 font-mono tabular-nums">--:--</p>
                        <span class="inline-block text-xs font-semibold px-2 py-0.5 rounded-md bg-gray-100 text-[#4B5563] border border-gray-200 mt-1">Belum</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-4 pt-3.5 border-t border-gray-200 flex items-center justify-between gap-2 text-xs" id="employee-office-location">
                <div class="flex items-center gap-2 text-[#4B5563] min-w-0">
                    <i class="fa-solid fa-location-dot text-[#005BB5] shrink-0" aria-hidden="true"></i>
                    <span class="font-medium">Lokasi Kerja</span>
                </div>
                <span class="font-semibold text-[#111827] truncate"><?= e($employee->office->name ?? 'Belum Ditentukan') ?></span>
            </div>
        </div>
    </section>

    <script>
        function attendanceClock() {
            return {
                loading: false,
                lat: '',
                lng: '',
                showLocationModal: false,
                selectedOfficeId: '<?= e($employee->office_id ?? "") ?>',
                modalError: '',
                gpsError: '',
                startAttendance() {
                    if (this.loading) return;
                    this.gpsError = '';
                    this.modalError = '';
                    this.showLocationModal = true;
                },
                closeLocationModal() {
                    this.showLocationModal = false;
                    this.modalError = '';
                },
                confirmLocation() {
                    if (!this.selectedOfficeId) {
                        this.modalError = 'Silakan pilih lokasi kantor terlebih dahulu.';
                        return;
                    }
                    this.modalError = '';
                    this.gpsError = '';
                    this.showLocationModal = false;
                    this.fetchGpsAndSubmit();
                },
                fetchGpsAndSubmit() {
                    if (!navigator.geolocation) {
                        this.loading = false;
                        this.gpsError = 'Perangkat atau browser Anda tidak mendukung layanan GPS (Geolocation). Absensi tidak dapat dilanjutkan.';
                        return;
                    }

                    this.loading = true;
                    this.lat = '';
                    this.lng = '';

                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            const latitude = Number(position && position.coords ? position.coords.latitude : NaN);
                            const longitude = Number(position && position.coords ? position.coords.longitude : NaN);

                            const validCoords = Number.isFinite(latitude)
                                && Number.isFinite(longitude)
                                && latitude >= -90 && latitude <= 90
                                && longitude >= -180 && longitude <= 180
                                && !(Math.abs(latitude) < 0.00001 && Math.abs(longitude) < 0.00001);

                            if (!validCoords) {
                                this.loading = false;
                                this.gpsError = 'Koordinat GPS yang diterima tidak valid. Pastikan layanan lokasi perangkat aktif dan coba lagi.';
                                return;
                            }

                            const formattedLat = latitude.toFixed(8);
                            const formattedLng = longitude.toFixed(8);
                            this.lat = formattedLat;
                            this.lng = formattedLng;

                            if (this.$refs.latInput) this.$refs.latInput.value = formattedLat;
                            if (this.$refs.lngInput) this.$refs.lngInput.value = formattedLng;
                            if (this.$refs.officeInput) this.$refs.officeInput.value = this.selectedOfficeId;

                            this.$nextTick(() => {
                                this.$refs.attendanceForm.submit();
                            });
                        },
                        (error) => {
                            this.loading = false;
                            this.lat = '';
                            this.lng = '';

                            if (error && error.code === error.PERMISSION_DENIED) {
                                this.gpsError = 'Izin akses lokasi GPS ditolak. Aktifkan izin lokasi pada browser/perangkat Anda, lalu coba lagi.';
                            } else if (error && error.code === error.POSITION_UNAVAILABLE) {
                                this.gpsError = 'Lokasi GPS tidak tersedia saat ini. Pastikan GPS perangkat aktif dan memiliki sinyal lokasi yang baik.';
                            } else if (error && error.code === error.TIMEOUT) {
                                this.gpsError = 'Waktu pengambilan lokasi GPS habis (timeout). Pastikan GPS aktif dan coba kembali.';
                            } else {
                                this.gpsError = 'Gagal mendapatkan koordinat GPS. Pastikan layanan lokasi aktif dan coba lagi.';
                            }
                        },
                        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                    );
                }
            }
        }
    </script>

    <!-- Clock Action Section -->
    <?php $isCheckedIn = ($todayAttendance && !$todayAttendance->check_out_time); ?>
    <section aria-label="Aksi absensi" class="bg-white rounded-xl border border-gray-200 p-6 animate-fade-in-up animate-fade-in-up-delay-1" id="clock-action-section" x-data="attendanceClock()">
        <div class="flex flex-col items-center">
            <button type="button" @click="startAttendance()"
                    :disabled="loading"
                    id="btn-clock-action"
                    aria-label="<?= $isCheckedIn ? 'Catat absen keluar' : 'Catat absen masuk' ?>"
                    class="btn-press group relative w-32 h-32 rounded-full flex flex-col items-center justify-center border-4 transition-colors disabled:opacity-60 disabled:cursor-not-allowed
                           <?= $isCheckedIn
                              ? 'bg-[#B45309] hover:bg-[#92400E] border-amber-100 text-white'
                              : 'bg-[#005BB5] hover:bg-[#004891] border-blue-100 text-white' ?>">
                <?php if ($isCheckedIn): ?>
                    <i class="fa-solid fa-arrow-right-from-bracket text-2xl mb-1.5" aria-hidden="true"></i>
                    <span class="text-sm font-bold uppercase tracking-wide">Keluar</span>
                <?php else: ?>
                    <i class="fa-solid fa-arrow-right-to-bracket text-2xl mb-1.5" aria-hidden="true"></i>
                    <span class="text-sm font-bold uppercase tracking-wide">Masuk</span>
                <?php endif; ?>
            </button>

            <form action="<?= e(route('attendance.clock')) ?>" method="POST" x-ref="attendanceForm" class="hidden">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= e($isCheckedIn ? 'check_out' : 'check_in') ?>">
                <input type="hidden" name="latitude" x-model="lat" x-ref="latInput">
                <input type="hidden" name="longitude" x-model="lng" x-ref="lngInput">
                <input type="hidden" name="office_id" x-model="selectedOfficeId" x-ref="officeInput">
            </form>

            <!-- Office Selection Modal Overlay -->
            <template x-teleport="body">
                <div x-show="showLocationModal" x-cloak
                     role="dialog" aria-modal="true" aria-labelledby="location-modal-title"
                     @keydown.escape.window="closeLocationModal()"
                     class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-gray-900/50"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0">

                    <div class="bg-white rounded-xl border border-gray-200 shadow-lg w-full max-w-sm max-h-[90dvh] overflow-hidden flex flex-col p-5"
                         x-transition:enter="transition ease-out duration-200 transform"
                         x-transition:enter-start="translate-y-4 sm:scale-95 opacity-0"
                         x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                         x-transition:leave="transition ease-in duration-150 transform"
                         x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
                         x-transition:leave-end="translate-y-4 sm:scale-95 opacity-0"
                         @click.away="closeLocationModal()">

                        <div class="flex items-start justify-between gap-3 mb-3 flex-shrink-0">
                            <div>
                                <h3 id="location-modal-title" class="text-base font-bold text-[#111827] leading-snug">Pilih Lokasi Kantor</h3>
                                <p class="text-xs text-[#4B5563] mt-0.5">Konfirmasi lokasi kantor untuk validasi jarak GPS Anda.</p>
                            </div>
                            <button type="button" @click="closeLocationModal()" aria-label="Tutup modal"
                                    class="h-8 w-8 rounded-lg text-[#4B5563] hover:text-[#111827] hover:bg-gray-100 flex items-center justify-center shrink-0 transition-colors">
                                <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div x-show="modalError" x-cloak role="alert"
                             class="mb-3 text-xs font-semibold text-red-800 bg-red-50 px-3 py-2 rounded-lg border border-red-200 flex-shrink-0"
                             x-text="modalError"></div>

                        <div class="space-y-2.5 my-2 flex-1 overflow-y-auto overscroll-contain">
                            <?php $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($offices as $off): $loop->iteration++; $loop->index++; ?>
                                <label class="flex items-center justify-between gap-3 p-3.5 rounded-lg border cursor-pointer transition-colors text-left"
                                       :class="selectedOfficeId == '<?= e($off->id) ?>' ? 'border-[#005BB5] bg-blue-50/50' : 'border-gray-300 hover:bg-gray-50'">
                                    <div class="flex items-start gap-3 min-w-0">
                                        <input type="radio" name="select_office" value="<?= e($off->id) ?>" x-model="selectedOfficeId"
                                               class="mt-0.5 h-4 w-4 text-[#005BB5] border-gray-500 focus:ring-[#005BB5] shrink-0">
                                        <div class="min-w-0">
                                            <span class="block text-sm font-semibold text-[#111827]"><?= e($off->name) ?></span>
                                            <span class="block text-xs text-[#4B5563] mt-0.5 leading-snug"><?= e($off->address ?? '-') ?></span>
                                        </div>
                                    </div>
                                    <span class="text-xs font-semibold text-[#4B5563] font-mono tabular-nums whitespace-nowrap shrink-0"><?= e($off->radius_meter) ?>m</span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="flex gap-3 pt-3 flex-shrink-0">
                            <button type="button" @click="closeLocationModal()"
                                    class="btn-press flex-1 py-2.5 bg-white border border-gray-500 text-[#111827] font-semibold rounded-lg hover:bg-gray-50 transition-colors text-sm text-center">
                                Batal
                            </button>
                            <button type="button" @click="confirmLocation()"
                                    class="btn-press flex-1 py-2.5 bg-[#005BB5] hover:bg-[#004891] text-white font-semibold rounded-lg transition-colors text-sm text-center">
                                Lanjutkan
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <div x-show="loading" x-cloak role="status" class="mt-4 text-xs font-semibold text-[#005BB5] flex items-center gap-2">
                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                <span>Mengambil koordinat GPS &amp; memverifikasi lokasi...</span>
            </div>

            <div x-show="gpsError" x-cloak role="alert" id="gps-error-alert"
                 class="mt-4 w-full text-xs font-semibold text-red-800 bg-red-50 px-3.5 py-2.5 rounded-lg border border-red-200 flex items-start gap-2 text-left">
                <i class="fa-solid fa-triangle-exclamation text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                <span x-text="gpsError"></span>
            </div>

            <?php if (session_get('error_message')): ?>
                <div role="alert" class="mt-4 w-full text-xs font-semibold text-red-800 bg-red-50 px-3.5 py-2.5 rounded-lg border border-red-200 text-center">
                    <?= e(session_get('error_message')) ?>
                </div>
            <?php endif; ?>

            <?php if (session_get('success_message')): ?>
                <div role="status" class="mt-4 w-full text-xs font-semibold text-emerald-800 bg-emerald-50 px-3.5 py-2.5 rounded-lg border border-emerald-200 text-center">
                    <?= e(session_get('success_message')) ?>
                </div>
            <?php endif; ?>

            <?php if ($errors->any()): ?>
                <div role="alert" class="mt-4 w-full text-xs font-semibold text-red-800 bg-red-50 px-3.5 py-2.5 rounded-lg border border-red-200 text-center space-y-1">
                    <?php foreach ($errors->all() as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div x-show="!loading" class="flex items-center gap-1.5 mt-4 text-xs text-[#4B5563]">
                <i class="fa-solid fa-location-crosshairs text-[#005BB5]" aria-hidden="true"></i>
                <span>Validasi lokasi otomatis via GPS</span>
            </div>
        </div>
    </section>

    <!-- Daily Stats Section -->
    <section aria-label="Ringkasan jam kerja hari ini" class="grid grid-cols-2 gap-3 animate-fade-in-up animate-fade-in-up-delay-2" id="daily-stats-section">
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <span class="text-xs font-semibold text-[#4B5563]">Progres Harian</span>
            <div class="mt-2 flex items-baseline gap-1">
                <span class="text-2xl font-bold text-[#111827] tabular-nums"><?= e(number_format($hoursWorked, 1)) ?></span>
                <span class="text-xs font-medium text-[#4B5563]">/ 8 jam</span>
            </div>
            <div class="mt-3 h-1.5 w-full rounded-full bg-gray-200 overflow-hidden"
                 role="progressbar"
                 aria-label="Persentase progres kerja harian"
                 aria-valuenow="<?= e(min((int) round($progressPercent), 100)) ?>"
                 aria-valuemin="0"
                 aria-valuemax="100">
                <div class="h-full rounded-full bg-[#005BB5] transition-all duration-300 ease-out"
                     style="width: <?= e(min($progressPercent, 100)) ?>%"></div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <span class="text-xs font-semibold text-[#4B5563]">Lembur</span>
            <div class="mt-2 flex items-baseline gap-1">
                <span class="text-2xl font-bold text-[#111827] tabular-nums"><?= e(number_format($overtimeHours, 1)) ?></span>
                <span class="text-xs font-medium text-[#4B5563]">jam</span>
            </div>
            <div class="mt-3 flex items-center gap-1.5">
                <?php if ($overtimeHours > 0): ?>
                    <span class="h-2 w-2 rounded-full bg-[#B45309]" aria-hidden="true"></span>
                    <span class="text-xs font-semibold text-[#B45309]">Lembur aktif</span>
                <?php else: ?>
                    <span class="h-2 w-2 rounded-full bg-gray-300" aria-hidden="true"></span>
                    <span class="text-xs font-medium text-[#4B5563]">Tidak ada lembur</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Recent Log Section -->
    <section aria-label="Log absensi terkini" class="animate-fade-in-up animate-fade-in-up-delay-3" id="recent-log-section">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-bold text-[#111827]">Log Terkini</h2>
            <?php if ($showAllLogs): ?>
                <a href="<?= e(route('employee.dashboard')) ?>#recent-log-section" class="text-xs font-semibold text-[#005BB5] hover:text-[#004891] hover:underline transition-colors">
                    Ringkas
                </a>
            <?php elseif ($totalLogs > 3): ?>
                <a href="<?= e(route('employee.dashboard')) ?>?logs=all#recent-log-section" class="text-xs font-semibold text-[#005BB5] hover:text-[#004891] hover:underline transition-colors">
                    Lihat semua (<?= e($totalLogs) ?>)
                </a>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 divide-y divide-gray-200 overflow-hidden">
            <?php $__empty_1 = true; $loop = (object)['iteration' => 0, 'index' => -1]; foreach ($recentLogs as $log): $__empty_1 = false; $loop->iteration++; $loop->index++; ?>
                <div class="flex items-center justify-between gap-3 px-4 py-3.5 hover:bg-gray-50 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-9 w-9 rounded-lg bg-blue-50 flex items-center justify-center shrink-0 border border-blue-100" aria-hidden="true">
                            <i class="fa-solid fa-arrow-right-to-bracket text-sm text-[#005BB5]"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#111827]">Masuk</p>
                            <p class="text-xs text-[#4B5563] mt-0.5 tabular-nums">
                                <?= e($log->check_in_time->translatedFormat('d M Y')) ?> · <?= e($log->check_in_time->format('H:i')) ?>
                                <?php if ($log->check_in_distance !== null): ?>
                                    · <?= e($log->check_in_distance) ?>m
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <?php if ($log->check_in_latitude !== null && $log->check_in_longitude !== null): ?>
                        <a href="https://www.google.com/maps/search/?api=1&query=<?= e($log->check_in_latitude) ?>,<?= e($log->check_in_longitude) ?>"
                           target="_blank" rel="noopener noreferrer"
                           aria-label="Buka lokasi GPS absen masuk di Google Maps"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-[#111827] transition-colors shrink-0">
                            <i class="fa-solid fa-location-dot text-[#005BB5]" aria-hidden="true"></i>
                            <span>GPS</span>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($log->check_out_time): ?>
                    <div class="flex items-center justify-between gap-3 px-4 py-3.5 hover:bg-gray-50 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-9 w-9 rounded-lg bg-amber-50 flex items-center justify-center shrink-0 border border-amber-200" aria-hidden="true">
                                <i class="fa-solid fa-arrow-right-from-bracket text-sm text-[#B45309]"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#111827]">Keluar</p>
                                <p class="text-xs text-[#4B5563] mt-0.5 tabular-nums">
                                    <?= e($log->check_out_time->translatedFormat('d M Y')) ?> · <?= e($log->check_out_time->format('H:i')) ?>
                                    <?php if ($log->check_out_distance !== null): ?>
                                        · <?= e($log->check_out_distance) ?>m
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <?php if ($log->check_out_latitude !== null && $log->check_out_longitude !== null): ?>
                            <a href="https://www.google.com/maps/search/?api=1&query=<?= e($log->check_out_latitude) ?>,<?= e($log->check_out_longitude) ?>"
                               target="_blank" rel="noopener noreferrer"
                               aria-label="Buka lokasi GPS absen keluar di Google Maps"
                               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-[#111827] transition-colors shrink-0">
                                <i class="fa-solid fa-location-dot text-[#005BB5]" aria-hidden="true"></i>
                                <span>GPS</span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; if ($__empty_1): ?>
                <div class="px-4 py-10 text-center">
                    <div class="h-11 w-11 rounded-xl bg-gray-100 flex items-center justify-center mx-auto mb-3 border border-gray-200" aria-hidden="true">
                        <i class="fa-regular fa-clock text-base text-[#4B5563]"></i>
                    </div>
                    <p class="text-sm font-semibold text-[#111827]">Belum ada aktivitas</p>
                    <p class="text-xs text-[#4B5563] mt-1">Riwayat absensi masuk dan keluar akan muncul di sini.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$showAllLogs && $totalLogs > 3): ?>
            <a href="<?= e(route('employee.dashboard')) ?>?logs=all#recent-log-section"
               class="mt-3 flex items-center justify-center gap-2 min-h-[44px] w-full rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-xs font-bold text-[#005BB5] transition-colors">
                <i class="fa-solid fa-list text-[11px]" aria-hidden="true"></i>
                Lihat semua riwayat (<?= e($totalLogs) ?> hari)
            </a>
        <?php elseif ($showAllLogs && $totalLogs > 100): ?>
            <p class="mt-3 text-center text-[11px] text-[#4B5563]">Menampilkan 100 data terbaru dari <?= e($totalLogs) ?>.</p>
        <?php endif; ?>
    </section>

    <div class="h-2"></div>
</div>
<?php \Core\View::endSection(); ?>
