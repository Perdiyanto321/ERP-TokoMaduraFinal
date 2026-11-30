<x-app-layout
    judul="Kategori Produk"
    subjudul="Kelola pengelompokan rak barang, pantau distribusi SKU, dan atur filter cepat kasir."
>
    @php
        $listKategori = $daftarKategori ?? $kategoris ?? \App\Models\Kategori::withCount('produk')->orderBy('nama')->get();
        $totalKategori = $listKategori->count();
        $totalProduk = (int) $listKategori->sum('produk_count');
        $kategoriTerpadat = $listKategori->sortByDesc('produk_count')->first();
        $kategoriKosong = $listKategori->where('produk_count', 0)->count();

        $namaSudahAda = $listKategori->pluck('nama')->map(fn ($n) => strtolower(trim($n)))->all();
        $saranKategori = collect([
            'Bumbu Dapur',
            'Snack & Biskuit',
            'Obat & Kesehatan',
            'Galon & Gas',
            'Perlengkapan Bayi',
            'ATK & Pulsa',
        ])->reject(fn ($item) => in_array(strtolower($item), $namaSudahAda, true))->values();
    @endphp

    <div
        x-data="{
            cariKategori: '',
            namaTambah: @js(old('nama', '')),
            editId: null,
            namaEdit: '',
            mulaiEdit(id, nama) {
                this.editId = id;
                this.namaEdit = nama;
                this.$nextTick(() => {
                    const el = document.getElementById('input-edit-' + id);
                    if (el) {
                        el.focus();
                        el.select();
                    }
                });
            },
            batalEdit() {
                this.editId = null;
                this.namaEdit = '';
            },
            isiSaran(teks) {
                this.namaTambah = teks;
                this.$nextTick(() => {
                    if (this.$refs.inputTambah) {
                        this.$refs.inputTambah.focus();
                    }
                });
            }
        }"
        class="space-y-4"
    >
        {{-- 3 Kartu Ringkasan KPI (Putih Default, Berubah Hitam #1F2428 Saat Hover) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Total Kategori Rak</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-[24px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ $totalKategori }}</p>
                    <span class="text-[11.5px] text-[#9CA3AF]">
                        {{ $kategoriKosong > 0 ? "{$kategoriKosong} belum berisi produk" : 'Semua kategori terisi' }}
                    </span>
                </div>
            </div>

            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Total SKU Terklasifikasi</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-[24px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ $totalProduk }} <span class="text-[14px] font-medium">produk</span></p>
                    <a href="{{ route('produk.index') }}" class="text-[11.5px] font-medium text-[#16A34A] group-hover:text-[#4ADE80] hover:underline">
                        Lihat katalog &rarr;
                    </a>
                </div>
            </div>

            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Kategori Terpadat</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="text-[18px] font-bold text-[#181B1E] group-hover:text-white truncate transition-colors">
                        {{ $kategoriTerpadat?->nama ?? '-' }}
                    </p>
                    <span class="shrink-0 text-[12px] font-semibold text-[#6B7280] group-hover:text-[#D1D5DB] angka">
                        {{ $kategoriTerpadat?->produk_count ?? 0 }} item
                    </span>
                </div>
            </div>
        </div>

        {{-- Grid Utama: Form Tambah Kategori (4 Kolom) + Daftar Kategori Interaktif (8 Kolom) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- KOLOM KIRI (4 Kolom): Tambah Kategori & Saran Cepat --}}
            <div class="lg:col-span-4 space-y-4">
                <div class="rounded-[16px] border border-[#E6E8EC] bg-white p-5">
                    <div class="border-b border-[#F0F1F4] pb-3 mb-4">
                        <h2 class="text-[15.5px] font-bold text-[#181B1E]">Tambah Kategori Baru</h2>
                        <p class="text-[12px] text-[#6B7280] mt-0.5">Kategori baru langsung tampil sebagai tab filter di Kasir (POS).</p>
                    </div>

                    <form method="POST" action="{{ route('kategori.simpan') }}" class="space-y-4">
                        @csrf
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="nama" class="text-[12.5px] font-medium text-[#374151]">
                                    Nama Kategori <span class="text-[#B03A2E]">*</span>
                                </label>
                                <span class="text-[11px] text-[#9CA3AF] angka" x-text="`${namaTambah.length}/60`"></span>
                            </div>
                            <input
                                id="nama"
                                name="nama"
                                type="text"
                                maxlength="60"
                                x-ref="inputTambah"
                                x-model="namaTambah"
                                placeholder="Misal: Bumbu Dapur"
                                class="input-kontrol h-[40px] text-[13.5px]"
                                required
                            >
                            @error('nama')
                                <p class="mt-1.5 text-[11.5px] font-medium text-[#B03A2E]">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="btn-primer w-full h-[40px] text-[13px] font-semibold">
                            + Simpan Kategori
                        </button>
                    </form>

                    {{-- Chip Saran Kategori Toko Madura --}}
                    @if ($saranKategori->isNotEmpty())
                        <div class="mt-5 pt-4 border-t border-[#F0F1F4]">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#9CA3AF] mb-2">
                                Saran Kategori Umum
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($saranKategori as $saran)
                                    <button
                                        type="button"
                                        @click="isiSaran({{ Js::from($saran) }})"
                                        class="rounded-full border border-[#E6E8EC] bg-[#FAFAFB] hover:bg-[#1F2428] hover:text-white hover:border-[#1F2428] px-3 py-1 text-[11.5px] font-medium text-[#4B5563] transition cursor-pointer"
                                    >
                                        + {{ $saran }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- KOLOM KANAN (8 Kolom): Tabel Direktori Kategori --}}
            <div class="lg:col-span-8 rounded-[16px] border border-[#E6E8EC] bg-white overflow-hidden">
                {{-- Header Tabel + Pencarian Cepat --}}
                <div class="p-4 border-b border-[#F0F1F4] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[15.5px] font-bold text-[#181B1E]">Daftar Kategori Terdaftar</h2>
                        <p class="text-[12px] text-[#6B7280]">Klik tombol Ubah untuk mengganti nama kategori secara langsung.</p>
                    </div>

                    <div class="relative w-full sm:w-60">
                        <svg class="w-3.5 h-3.5 text-[#9CA3AF] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            x-model="cariKategori"
                            placeholder="Cari nama kategori..."
                            class="input-kontrol h-[36px] pl-8 pr-7 text-[12.5px]"
                        >
                        <button
                            type="button"
                            x-show="cariKategori"
                            x-cloak
                            @click="cariKategori = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#9CA3AF] hover:text-[#181B1E] text-xs font-bold cursor-pointer"
                        >&times;</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E6E8EC] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                <th class="py-3 pl-4 pr-3 w-12">No</th>
                                <th class="py-3 px-3">Nama Kategori</th>
                                <th class="py-3 px-3">Distribusi Produk</th>
                                <th class="py-3 pl-3 pr-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F0F1F4] text-[13.5px]">
                            @forelse ($listKategori as $idx => $k)
                                @php
                                    $jumlahItem = (int) $k->produk_count;
                                    $persen = $totalProduk > 0 ? round(($jumlahItem / $totalProduk) * 100) : 0;
                                @endphp
                                <tr
                                    x-show="!cariKategori.trim() || {{ Js::from(strtolower($k->nama)) }}.includes(cariKategori.trim().toLowerCase())"
                                    class="hover:bg-[#F9FAFB] transition"
                                >
                                    <td class="py-3.5 pl-4 pr-3 text-[12.5px] font-mono text-[#9CA3AF]">
                                        {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                                    </td>

                                    {{-- Kolom Nama Kategori (Mode Baca & Mode Edit Inline) --}}
                                    <td class="py-3.5 px-3">
                                        <div x-show="editId !== {{ $k->id }}" class="flex items-center gap-2.5">
                                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-[9px] bg-[#F3F4F6] text-[12px] font-bold text-[#181B1E] uppercase shrink-0">
                                                {{ mb_substr($k->nama, 0, 2) }}
                                            </span>
                                            <a href="{{ route('produk.index', ['kategori_id' => $k->id]) }}"
                                               class="font-semibold text-[#181B1E] hover:underline">
                                                {{ $k->nama }}
                                            </a>
                                        </div>

                                        <form
                                            x-show="editId === {{ $k->id }}"
                                            x-cloak
                                            method="POST"
                                            action="{{ route('kategori.perbarui', $k) }}"
                                            @keydown.escape.prevent="batalEdit()"
                                            class="flex items-center gap-2"
                                        >
                                            @csrf
                                            @method('PUT')
                                            <input
                                                id="input-edit-{{ $k->id }}"
                                                type="text"
                                                name="nama"
                                                x-model="namaEdit"
                                                maxlength="60"
                                                class="input-kontrol h-[34px] text-[13px] min-w-[200px]"
                                                required
                                            >
                                            <button type="submit" class="btn-primer h-[34px] px-3 text-[12px] shrink-0">
                                                Simpan
                                            </button>
                                            <button type="button" @click="batalEdit()" class="btn-sekunder h-[34px] px-2.5 text-[12px] shrink-0">
                                                Batal
                                            </button>
                                        </form>
                                    </td>

                                    {{-- Kolom Jumlah Produk + Bar Porsi Katalog --}}
                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <span class="inline-flex items-center rounded-full bg-[#F3F4F6] px-2.5 py-0.5 text-[12px] font-semibold text-[#181B1E] angka">
                                                {{ $jumlahItem }} produk
                                            </span>
                                            <div class="hidden sm:flex items-center gap-2">
                                                <div class="w-16 h-1.5 rounded-full bg-[#E5E7EB] overflow-hidden">
                                                    <div class="h-full rounded-full bg-[#1F2428]" style="width: {{ $persen }}%"></div>
                                                </div>
                                                <span class="text-[11px] text-[#9CA3AF] angka">{{ $persen }}%</span>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Kolom Aksi --}}
                                    <td class="py-3.5 pl-3 pr-4 text-right whitespace-nowrap">
                                        <div x-show="editId !== {{ $k->id }}" class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('produk.index', ['kategori_id' => $k->id]) }}"
                                               class="rounded-[7px] border border-[#E6E8EC] bg-white hover:bg-[#F3F4F6] px-2.5 py-1 text-[12px] font-medium text-[#4B5563] transition">
                                                Lihat Produk
                                            </a>
                                            <button
                                                type="button"
                                                @click="mulaiEdit({{ $k->id }}, {{ Js::from($k->nama) }})"
                                                class="rounded-[7px] bg-[#1F2428] hover:bg-[#111417] px-2.5 py-1 text-[12px] font-medium text-white transition cursor-pointer"
                                            >
                                                Ubah
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-[13.5px] text-[#9CA3AF]">
                                        Belum ada kategori produk. Tambahkan kategori pertama di panel kiri.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
