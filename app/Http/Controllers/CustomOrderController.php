<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderAttachment;
use App\Models\Setting;
use Core\Database;
use Core\Request;
use Core\Response;
use Exception;

class CustomOrderController extends Controller
{
    public function showForm(): void
    {
        view('custom-order.form');
    }

    public function submitForm(Request $request): void
    {
        $request->validate([
            'nama_pemesan' => 'required|string|max:255',
            'no_wa' => 'required|string|max:50',
            'nama_pesanan' => 'required|string|max:255',
            'jenis_apparel' => 'required|string|max:255',
            'jenis_apparel_lainnya' => 'nullable|required_if:jenis_apparel,Lainnya|string|max:255',
            'jumlah_pesanan' => 'required|integer|min:1',
            'target_penggunaan' => 'nullable|date|after_or_equal:today',
            'budget_perkiraan' => 'nullable|string',
            'email' => 'nullable|email|max:255',
            'kota_kabupaten' => 'nullable|string|max:255',
            'instansi_komunitas' => 'nullable|string|max:255',
            'catatan_kebutuhan' => 'nullable|string',
            'logo_files.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,ai,cdr|max:10240',
            'design_files.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,ai,cdr|max:10240',
            'color_files.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,ai,cdr|max:10240',
            'supporting_files.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,ai,cdr|max:10240',
        ]);

        try {
            $result = Database::transaction(function () use ($request) {
                $noWa = (string) $request->input('no_wa');
                $email = $request->input('email');

                if ($email) {
                    $custRow = Database::fetch(
                        'SELECT * FROM customers WHERE deleted_at IS NULL AND (phone = ? OR email = ?) LIMIT 1',
                        [$noWa, $email]
                    );
                } else {
                    $custRow = Database::fetch(
                        'SELECT * FROM customers WHERE deleted_at IS NULL AND phone = ? LIMIT 1',
                        [$noWa]
                    );
                }

                $customer = $custRow ? Customer::hydrate($custRow) : Customer::create([
                    'company_name' => $request->input('instansi_komunitas') ?: ('Personal - ' . $request->input('nama_pemesan')),
                    'contact_person' => $request->input('nama_pemesan'),
                    'phone' => $noWa,
                    'email' => $email ?: null,
                    'city' => $request->input('kota_kabupaten'),
                    'address' => '-',
                ]);

                $prefix = 'ORD-' . date('Ym') . '-';
                $latestRow = Database::fetch(
                    'SELECT kode_order FROM orders WHERE kode_order LIKE ? ORDER BY kode_order DESC LIMIT 1',
                    [$prefix . '%']
                );
                if ($latestRow) {
                    $parts = explode('-', (string) $latestRow['kode_order']);
                    $seq = ((int) end($parts)) + 1;
                } else {
                    $seq = 1;
                }
                $kodeOrder = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

                $budget = null;
                if ($request->filled('budget_perkiraan')) {
                    $budget = (float) preg_replace('/[^0-9]/', '', (string) $request->input('budget_perkiraan'));
                }

                $jenisApparel = (string) $request->input('jenis_apparel');
                if ($jenisApparel === 'Lainnya') {
                    $jenisApparel = (string) $request->input('jenis_apparel_lainnya');
                }

                $target = $request->input('target_penggunaan') ?: null;

                $order = Order::create([
                    'kode_order' => $kodeOrder,
                    'customer_id' => $customer->id,
                    'nama_team' => $request->input('nama_pesanan'),
                    'bahan' => '-',
                    'tanggal_masuk' => now()->toDateString(),
                    'deadline' => $target ?: now()->addDays(14)->toDateString(),
                    'qty_esti' => (int) $request->input('jumlah_pesanan'),
                    'qty_tink' => 0,
                    'total_tagihan' => 0.00,
                    'dp' => 0.00,
                    'sisa_tagihan' => 0.00,
                    'status_pembayaran' => 'Belum DP',
                    'status_produksi' => 'Menunggu Review',
                    'catatan' => $request->input('catatan_kebutuhan'),
                    'source' => 'Landing Page',
                    'jenis_apparel' => $jenisApparel,
                    'target_penggunaan' => $target,
                    'budget_perkiraan' => $budget,
                ]);

                $fileCategories = [
                    'logo_files' => 'logo',
                    'design_files' => 'design_reference',
                    'color_files' => 'color_reference',
                    'supporting_files' => 'supporting_file',
                ];

                foreach ($fileCategories as $inputKey => $fileType) {
                    if ($request->hasFile($inputKey)) {
                        $files = $request->file($inputKey);
                        if (!is_array($files)) {
                            $files = [$files];
                        }
                        foreach ($files as $file) {
                            if ($file && $file->isValid()) {
                                $path = $file->store('attachments');
                                OrderAttachment::create([
                                    'order_id' => $order->id,
                                    'file_name' => $file->getClientOriginalName(),
                                    'file_path' => $path,
                                    'file_type' => $fileType,
                                    'file_size' => $file->getSize(),
                                ]);
                            }
                        }
                    }
                }

                return $order;
            });

            redirect_route('custom-order.success', [], [
                'success_order_code' => $result->kode_order,
                'success_nama_pemesan' => $request->input('nama_pemesan'),
            ]);
        } catch (Exception $e) {
            Response::back(['error' => 'Gagal memproses pesanan: ' . $e->getMessage()], true);
        }
    }

    public function success(): void
    {
        $orderCode = session_get('success_order_code');
        $namaPemesan = session_get('success_nama_pemesan');

        if (!$orderCode) {
            redirect_route('custom-order.form');
        }

        $waNumber = Setting::getValue('whatsapp_number', '6281234567890');
        $waMessage = "Halo Admin,\n\nSaya telah mengirim formulir pemesanan custom apparel.\n\nNomor Pesanan:\n{$orderCode}\n\nNama:\n{$namaPemesan}\n\nMohon informasi tahap selanjutnya.";
        $waUrl = 'https://wa.me/' . trim((string) $waNumber) . '?text=' . urlencode($waMessage);

        view('custom-order.success', compact('orderCode', 'namaPemesan', 'waUrl'));
    }
}
