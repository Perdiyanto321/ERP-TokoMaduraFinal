<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\Piutang;
use App\Models\Produk;
use App\Services\PenjualanService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KasirController extends Controller
{
    public function __construct(
        private readonly PenjualanService $penjualanService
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
                    'gambar_url' => $this->resolveGambarLokal($p),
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

    private function resolveGambarLokal(Produk $produk): string
    {
        // 1. Cek jika ada foto khusus per kode produk di public/images/produk/
        foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $ext) {
            $relatif = "images/produk/{$produk->kode}.{$ext}";
            if (file_exists(public_path($relatif))) {
                return asset($relatif);
            }
        }

        // 2. Cocokkan berdasarkan kata kunci nama / kategori ke ilustrasi lokal
        $teks = strtolower($produk->nama . ' ' . ($produk->kategori?->nama ?? ''));

        $ikon = match (true) {
            str_contains($teks, 'lpg') || str_contains($teks, 'gas') => 'lpg.svg',
            str_contains($teks, 'kopi') => 'kopi.svg',
            str_contains($teks, 'mie') || str_contains($teks, 'indomie') || str_contains($teks, 'sarden') => 'mie.svg',
            str_contains($teks, 'rokok') || str_contains($teks, 'surya') || str_contains($teks, 'sampoerna') => 'rokok.svg',
            str_contains($teks, 'sabun') || str_contains($teks, 'rinso') || str_contains($teks, 'sampo') || str_contains($teks, 'rumah tangga') => 'kebersihan.svg',
            str_contains($teks, 'air') || str_contains($teks, 'teh') || str_contains($teks, 'minum') => 'minuman.svg',
            str_contains($teks, 'beras') || str_contains($teks, 'gula') || str_contains($teks, 'minyak') || str_contains($teks, 'telur') || str_contains($teks, 'sembako') => 'sembako.svg',
            default => 'default.svg',
        };

        return asset("images/produk/{$ikon}");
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
                'pesan' => "Transaksi {$penjualan->nomor_struk} berhasil disimpan.",
                'nomor_struk' => $penjualan->nomor_struk,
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
