<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\Piutang;
use App\Models\Produk;
use App\Services\MidtransService;
use App\Services\PenjualanService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KasirController extends Controller
{
    public function __construct(
        private readonly PenjualanService $penjualanService,
        private readonly MidtransService $midtransService
    ) {}

    public function index(): View
    {
        $daftarProduk = Produk::with('kategori')
            ->aktif()
            ->orderBy('nama')
            ->get(['id', 'kategori_id', 'kode', 'nama', 'satuan', 'harga_jual', 'stok'])
            ->map(function (Produk $p) {
                return [
                    'id' => $p->id,
                    'kategori_id' => $p->kategori_id,
                    'kategori_nama' => $p->kategori?->nama ?? 'Umum',
                    'kode' => $p->kode,
                    'nama' => $p->nama,
                    'satuan' => $p->satuan,
                    'harga_jual' => (float) $p->harga_jual,
                    'stok' => (int) $p->stok,
                    'gambar_url' => $p->gambar_url,
                ];
            });

        $daftarKategori = Kategori::orderBy('nama')->get(['id', 'nama']);

        $piutangAktifMap = Piutang::whereIn('status', ['belum_lunas', 'sebagian'])
            ->selectRaw('pelanggan_id, SUM(sisa) as total_sisa')
            ->groupBy('pelanggan_id')
            ->pluck('total_sisa', 'pelanggan_id');

        $daftarPelanggan = Pelanggan::orderBy('nama')->get()->map(function (Pelanggan $p) use ($piutangAktifMap) {
            $terpakai = (float) ($piutangAktifMap[$p->id] ?? 0);

            return [
                'id' => $p->id,
                'nama' => $p->nama,
                'no_hp' => $p->no_hp,
                'batas_kasbon' => (float) $p->batas_kasbon,
                'piutang_aktif' => $terpakai,
                'sisa_limit' => max(0, (float) $p->batas_kasbon - $terpakai),
            ];
        });

        return view('penjualan.kasir.index', compact('daftarProduk', 'daftarKategori', 'daftarPelanggan'));
    }

    public function buatQris(Request $request): JsonResponse
    {
        $nominal = (int) round((float) $request->input('nominal', 0));
        if ($nominal < 100) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Nominal transaksi QRIS minimal Rp100.',
            ], 422);
        }

        $orderId = 'POS-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));
        $hasil = $this->midtransService->buatQris($orderId, $nominal);

        return response()->json($hasil);
    }

    public function cekStatusQris(Request $request): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        if ($orderId === '') {
            return response()->json(['lunas' => false, 'status' => 'invalid'], 422);
        }

        if ($request->boolean('simulasikan_lunas')) {
            $this->midtransService->tandaiLunasSimulasi($orderId);
        }

        return response()->json($this->midtransService->cekStatus($orderId));
    }

    public function simpan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'metode_bayar' => ['required', Rule::in(['tunai', 'transfer', 'kasbon'])],
            'pelanggan_id' => ['nullable', 'required_if:metode_bayar,kasbon', 'integer', Rule::exists('pelanggan', 'id')],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'jumlah_bayar' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_id' => ['required', 'integer', Rule::exists('produk', 'id')],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $penjualan = $this->penjualanService->prosesTransaksi($data, Auth::id());

            return response()->json([
                'sukses' => true,
                'pesan' => "Transaksi {$penjualan->nomor} berhasil disimpan.",
                'nomor_struk' => $penjualan->nomor,
                'redirect_struk' => route('penjualan.detail', $penjualan),
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'sukses' => false,
                'pesan' => $e->getMessage(),
            ], 422);
        }
    }
}
