<?php

namespace App\Http\Controllers\Inventori;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use App\Models\Kategori;
use App\Models\Produk;
use App\Services\InventoriService;
use App\Services\LogAktivitasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;



class ProdukController extends Controller
{
    public function __construct(
        private readonly InventoriService $inventoriService,
        private readonly LogAktivitasService $logService
    ) {}

    public function index(Request $request): View
    {
        $query = Produk::with('kategori')->orderBy('nama');

        if ($request->filled('cari')) {
            $kata = '%' . $request->string('cari') . '%';
            $query->where(function ($q) use ($kata) {
                $q->where('nama', 'like', $kata)->orWhere('kode', 'like', $kata);
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        if ($request->boolean('menipis')) {
            $query->whereColumn('stok', '<=', 'stok_minimum');
        }

        $daftarProduk = $query->paginate(25)->withQueryString();
        $daftarKategori = Kategori::orderBy('nama')->get();

        return view('inventori.produk.index', compact('daftarProduk', 'daftarKategori'));
    }

    public function tambah(): View
    {
        $daftarKategori = Kategori::orderBy('nama')->get();

        return view('inventori.produk.form', [
            'produk' => new Produk([
                'isi_per_satuan_beli' => 1,
                'stok_minimum' => 5,
                'stok_target' => 20,
                'status' => 'aktif',
            ]),
            'daftarKategori' => $daftarKategori,
            'modeEdit' => false,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->except(['_token', '_method']);
        $stokAwal = (int) ($data['stok_awal'] ?? 0);
        $hppAwal = round((float) $data['harga_beli'] / (int) $data['isi_per_satuan_beli'], 2);

        DB::transaction(function () use ($data, $stokAwal, $hppAwal, $request) {
            $produk = Produk::create([
                'kategori_id' => $data['kategori_id'],
                'kode' => strtoupper($data['kode']),
                'nama' => $data['nama'],
                'satuan' => $data['satuan'],
                'satuan_beli' => $data['satuan_beli'],
                'isi_per_satuan_beli' => $data['isi_per_satuan_beli'],
                'harga_beli' => $data['harga_beli'],
                'harga_jual' => $data['harga_jual'],
                'hpp_rata_rata' => $hppAwal,
                'stok' => 0,
                'stok_minimum' => $data['stok_minimum'],
                'stok_target' => $data['stok_target'],
                'status' => $data['status'],
            ]);

            // Upload foto produk jika pengguna memilih gambar
            if ($request->hasFile('gambar')) {
                $folderGambar = public_path('images/produk');

                // Buat folder jika belum tersedia
                File::ensureDirectoryExists($folderGambar);

                // Ambil ekstensi file gambar
                $ekstensi = $request->file('gambar')->extension();

                // Nama file menggunakan kode produk
                $namaFile = $produk->kode . '.' . $ekstensi;

                // Pindahkan gambar ke folder tujuan
                $request->file('gambar')->move($folderGambar, $namaFile);
            }

            if ($stokAwal > 0) {
                $this->inventoriService->ubahStok(
                    produkId: $produk->id,
                    qtyBertanda: $stokAwal,
                    jenis: 'stok_awal',
                    userId: Auth::id(),
                    sumberTipe: 'produk',
                    sumberId: $produk->id
                );
            }

            $this->logService->catat('buat_produk', 'produk', $produk->id, [
                'kode' => $produk->kode,
                'nama' => $produk->nama,
                'stok_awal' => $stokAwal,
            ]);
        });

        return redirect()->route('produk.index')->with('sukses', 'Produk baru berhasil disimpan.');
    }

    public function edit(Produk $produk): View
    {
        $daftarKategori = Kategori::orderBy('nama')->get();

        return view('inventori.produk.form', [
            'produk' => $produk,
            'daftarKategori' => $daftarKategori,
            'modeEdit' => true,
        ]);
    }

    # tes

    public function perbarui(Request $request, Produk $produk): RedirectResponse
    {
        $data = $request->except(['_token', '_method']);
        $hargaJualLama = (float) $produk->harga_jual;
        $kodeLama = $produk->kode;

        $produk->update([
            'kategori_id' => $data['kategori_id'],
            'kode' => strtoupper($data['kode']),
            'nama' => $data['nama'],
            'satuan' => $data['satuan'],
            'satuan_beli' => $data['satuan_beli'],
            'isi_per_satuan_beli' => $data['isi_per_satuan_beli'],
            'harga_beli' => $data['harga_beli'],
            'harga_jual' => $data['harga_jual'],
            'stok_minimum' => $data['stok_minimum'],
            'stok_target' => $data['stok_target'],
            'status' => $data['status'],
        ]);

        // Ganti foto produk jika pengguna mengunggah foto baru
        if ($request->hasFile('gambar')) {
            $folderGambar = public_path('images/produk');

            // Buat folder jika belum tersedia
            File::ensureDirectoryExists($folderGambar);

            // Hapus foto lama berdasarkan kode sebelumnya
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $fotoLama = $folderGambar . '/' . $kodeLama . '.' . $ext;

                if (File::exists($fotoLama)) {
                    File::delete($fotoLama);
                }
            }

            // Simpan foto baru menggunakan kode produk terbaru
            $ekstensi = $request->file('gambar')->extension();
            $namaFile = $produk->kode . '.' . $ekstensi;

            $request->file('gambar')->move($folderGambar, $namaFile);
        }

        $this->logService->catat('ubah_produk', 'produk', $produk->id, [
            'kode' => $produk->kode,
            'harga_jual_lama' => $hargaJualLama,
            'harga_jual_baru' => (float) $produk->harga_jual,
        ]);

        return redirect()->route('produk.index')->with('sukses', 'Data produk berhasil diperbarui.');
    }

    public function hapus(Produk $produk)
    {
        $namaProduk = $produk->nama;
        $kodeProduk = $produk->kode;
        $gambarPath = $produk->gambar ?? null;

        $daftarTabel = array_map(
            fn ($t) => is_array($t) ? ($t['name'] ?? reset($t)) : $t,
            Schema::getTables()
        );

        $tabelStok = [];
        foreach ($daftarTabel as $tabel) {
            if ($tabel === 'produk' || ! Schema::hasColumn($tabel, 'produk_id')) {
                continue;
            }

            $isLedgerStok = str_contains($tabel, 'mutasi')
                || str_contains($tabel, 'kartu_stok')
                || str_contains($tabel, 'riwayat_stok')
                || str_contains($tabel, 'log_stok');

            if ($isLedgerStok) {
                $tabelStok[] = $tabel;
                continue;
            }

            if (DB::table($tabel)->where('produk_id', $produk->id)->exists()) {
                $labelTabel = ucwords(str_replace('_', ' ', $tabel));

                return redirect()
                    ->route('produk.index')
                    ->with('galat', "Produk \"{$namaProduk}\" tidak dapat dihapus karena sudah tercatat pada data {$labelTabel}. Ubah status menjadi Nonaktif jika tidak lagi dijual.");
            }
        }

        try {
            DB::transaction(function () use ($produk, $tabelStok) {
                foreach ($tabelStok as $tabel) {
                    DB::table($tabel)->where('produk_id', $produk->id)->delete();
                }

                $produk->delete();
            });

            if ($gambarPath && Storage::disk('public')->exists($gambarPath)) {
                Storage::disk('public')->delete($gambarPath);
            }

            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $lokal = public_path("images/produk/{$kodeProduk}.{$ext}");
                if (file_exists($lokal)) {
                    @unlink($lokal);
                }
            }

            return redirect()
                ->route('produk.index')
                ->with('sukses', "Produk \"{$namaProduk}\" ({$kodeProduk}) berhasil dihapus.");
        } catch (QueryException $e) {
            return redirect()
                ->route('produk.index')
                ->with('galat', "Produk \"{$namaProduk}\" gagal dihapus karena masih terikat relasi database. Ubah status menjadi Nonaktif jika tidak lagi dijual.");
        }
    }
}

