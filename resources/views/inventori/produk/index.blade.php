<x-app-layout judul="Produk & Harga" subjudul="Kelola harga jual eceran, konversi satuan kulakan, dan batas stok minimum.">
    @php
        $listProduk = $daftarProduk ?? $produks ?? collect();
        $listKategori = $daftarKategori ?? $kategoris ?? collect();
    @endphp

    <div
        x-data="{
            modeTampilan: localStorage.getItem('erp_mode_produk') || 'tabel',
            kataCari: @js((string) request('cari', '')),
            modalHapusTerbuka: false,
            produkHapus: { id: null, kode: '', nama: '', url: '' },
            setMode(mode) {
                this.modeTampilan = mode;
                localStorage.setItem('erp_mode_produk', mode);
            },
            bukaModalHapus(id, kode, nama, url) {
                this.produkHapus = { id, kode, nama, url };
                this.modalHapusTerbuka = true;
            },
            tutupModalHapus() {
                this.modalHapusTerbuka = false;
            }
        }"
        @keydown.escape.window="tutupModalHapus()"
        class="space-y-4"
    >
        {{-- Bilah Kontrol Satu Baris Sejajar Tanpa Label Menggantung --}}
        <div class="rounded-[16px] bg-white border border-[#E6E8EC] p-3">
            <div class="flex flex-wrap xl:flex-nowrap items-center justify-between gap-2.5">
                {{-- Form Pencarian & Filter --}}
                <form method="GET" action="{{ route('produk.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 flex-1 min-w-0">
                    {{-- Input Pencarian dengan Padding Ikon Presisi --}}
                    <div class="relative w-full sm:w-60 lg:w-64 shrink-0">
                        <svg class="w-4 h-4 text-[#9CA3AF] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            name="cari"
                            x-model="kataCari"
                            placeholder="Cari kode atau nama barang..."
                            style="padding-left: 2.25rem; padding-right: 1.85rem;"
                            class="input-kontrol h-[38px] text-[13px]"
                        >
                        <button
                            type="button"
                            x-show="kataCari.length > 0"
                            x-cloak
                            @click="kataCari = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#9CA3AF] hover:text-[#181B1E] text-sm font-bold leading-none cursor-pointer"
                            title="Bersihkan kata kunci"
                        >&times;</button>
                    </div>

                    {{-- Dropdown Kategori --}}
                    <div class="w-full sm:w-44 shrink-0">
                        <select name="kategori_id" aria-label="Filter Kategori" class="input-kontrol h-[38px] py-0 text-[13px]">
                            <option value="">Semua Kategori</option>
                            @foreach ($listKategori as $kat)
                                <option value="{{ $kat->id }}" @selected((string) request('kategori_id') === (string) $kat->id)>
                                    {{ $kat->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Pill Toggle Stok Menipis --}}
                    <label class="h-[38px] inline-flex items-center gap-2 rounded-[8px] border border-[#E6E8EC] bg-[#FAFAFB] hover:bg-[#F3F4F6] px-3 text-[12.5px] font-medium text-[#374151] whitespace-nowrap cursor-pointer select-none transition shrink-0">
                        <input
                            type="checkbox"
                            name="menipis"
                            value="1"
                            @checked(request()->boolean('menipis'))
                            class="h-3.5 w-3.5 rounded border-[#D1D5DB] accent-[#1F2428] cursor-pointer"
                        >
                        <span>Stok menipis</span>
                    </label>

                    {{-- Tombol Terapkan & Reset --}}
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="submit" class="btn-sekunder h-[38px] px-3.5 text-[12.5px] font-semibold text-[#181B1E]">
                            Filter
                        </button>
                        @if (request()->hasAny(['cari', 'kategori_id', 'menipis']))
                            <a href="{{ route('produk.index') }}" class="h-[38px] inline-flex items-center justify-center rounded-[8px] px-2.5 text-[12.5px] font-medium text-[#6B7280] hover:text-[#181B1E] hover:bg-[#F3F4F6] transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                {{-- Kontrol Kanan: Switcher Mode & Aksi Tambah Produk --}}
                <div class="flex items-center justify-end gap-2.5 shrink-0">
                    <div class="h-[38px] inline-flex items-center rounded-[9px] bg-[#F3F4F6] p-1 border border-[#E6E8EC]">
                        <button
                            type="button"
                            @click="setMode('tabel')"
                            :class="modeTampilan === 'tabel' ? 'bg-white text-[#181B1E] shadow-2xs font-semibold' : 'text-[#6B7280] hover:text-[#181B1E]'"
                            class="h-full inline-flex items-center gap-1.5 rounded-[6px] px-2.5 text-[12px] transition cursor-pointer"
                            title="Tampilan Tabel"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                            </svg>
                            <span>Tabel</span>
                        </button>
                        <button
                            type="button"
                            @click="setMode('matriks')"
                            :class="modeTampilan === 'matriks' ? 'bg-white text-[#181B1E] shadow-2xs font-semibold' : 'text-[#6B7280] hover:text-[#181B1E]'"
                            class="h-full inline-flex items-center gap-1.5 rounded-[6px] px-2.5 text-[12px] transition cursor-pointer"
                            title="Tampilan Matriks Kartu"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span>Matriks</span>
                        </button>
                    </div>

                    <div class="hidden sm:block h-5 w-[1px] bg-[#E6E8EC]"></div>

                    <a
                        href="{{ route('produk.tambah') }}"
                        class="h-[38px] inline-flex items-center gap-2 rounded-[9px] bg-[#1F2428] hover:bg-[#111417] active:scale-[0.99] px-3.5 text-[12.5px] font-semibold text-white shadow-2xs transition whitespace-nowrap"
                    >
                        <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Produk Baru</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- MODE 1: TAMPILAN TABEL RAPI --}}
        <div x-show="modeTampilan === 'tabel'" class="rounded-[16px] bg-white border border-[#E6E8EC] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E6E8EC] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">
                            <th class="py-3 pl-4 pr-3 whitespace-nowrap">Kode</th>
                            <th class="py-3 px-3">Produk</th>
                            <th class="py-3 px-3 whitespace-nowrap">Kategori</th>
                            <th class="py-3 px-3 whitespace-nowrap">Konversi Beli</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">HPP Rata-Rata</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Harga Jual</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Stok</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Status</th>
                            <th class="py-3 pl-3 pr-4 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F0F1F4] text-[13.5px]">
                        @forelse ($listProduk as $p)
                            @php
                                $menipis = $p->stok <= $p->stok_minimum;
                                $isAktif = ($p->status ?? ($p->aktif ? 'aktif' : 'nonaktif')) === 'aktif';
                            @endphp
                            <tr class="hover:bg-[#F9FAFB] transition">
                                <td class="py-3 pl-4 pr-3 font-mono text-[12.5px] font-medium text-[#6B7280] whitespace-nowrap">
                                    {{ $p->kode }}
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-3 min-w-[200px]">
                                        <img
                                            src="{{ $p->gambar_url }}"
                                            alt="{{ $p->nama }}"
                                            class="h-9 w-9 rounded-[8px] object-cover bg-[#F3F4F6] border border-[#E6E8EC] shrink-0"
                                            loading="lazy"
                                        >
                                        <span class="font-semibold text-[#181B1E] leading-snug">{{ $p->nama }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-block rounded-full bg-[#F3F4F6] px-2.5 py-0.5 text-[12px] font-medium text-[#4B5563]">
                                        {{ $p->kategori?->nama ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-[13px] text-[#4B5563] whitespace-nowrap">
                                    1 {{ $p->satuan_beli ?? $p->satuan }} = {{ $p->isi_per_satuan_beli ?? 1 }} {{ $p->satuan }}
                                </td>
                                <td class="py-3 px-3 text-right text-[#6B7280] angka whitespace-nowrap">
                                    {{ \App\Support\Rupiah::format($p->hpp_rata_rata) }}
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-[#181B1E] angka whitespace-nowrap">
                                    {{ \App\Support\Rupiah::format($p->harga_jual) }}
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                    <span class="font-bold angka {{ $menipis ? 'text-[#B56A1C]' : 'text-[#181B1E]' }}">
                                        {{ $p->stok }} {{ $p->satuan }}
                                    </span>
                                    <span class="block text-[11px] text-[#9CA3AF]">Min: {{ $p->stok_minimum }}</span>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if ($isAktif)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11.5px] font-semibold text-[#16A34A]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#16A34A]"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-0.5 text-[11.5px] font-semibold text-[#6B7280]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#9CA3AF]"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 pr-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('stok.index', ['produk_id' => $p->id]) }}"
                                           class="rounded-[7px] border border-[#E6E8EC] bg-white hover:bg-[#F3F4F6] px-2.5 py-1 text-[12px] font-medium text-[#4B5563] transition">
                                            Kartu Stok
                                        </a>
                                        <a href="{{ route('produk.edit', $p) }}"
                                           class="rounded-[7px] bg-[#1F2428] hover:bg-[#111417] px-2.5 py-1 text-[12px] font-medium text-white transition">
                                            Ubah
                                        </a>
                                        <button
                                            type="button"
                                            @click="bukaModalHapus({{ $p->id }}, {{ Js::from($p->kode) }}, {{ Js::from($p->nama) }}, {{ Js::from(route('produk.hapus', $p)) }})"
                                            class="inline-flex h-[28px] w-[28px] items-center justify-center rounded-[7px] border border-[#E6E8EC] bg-white text-[#6B7280] hover:border-[#B03A2E]/40 hover:bg-red-50 hover:text-[#B03A2E] transition cursor-pointer"
                                            title="Hapus Produk"
                                            aria-label="Hapus {{ $p->nama }}"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-[13.5px] text-[#9CA3AF]">
                                    Belum ada data produk yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- MODE 2: TAMPILAN MATRIKS (CARD SEPERTI HALAMAN KASIR) --}}
        <div x-show="modeTampilan === 'matriks'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse ($listProduk as $p)
                @php
                    $menipis = $p->stok <= $p->stok_minimum;
                    $isAktif = ($p->status ?? ($p->aktif ? 'aktif' : 'nonaktif')) === 'aktif';
                @endphp
                <div class="group rounded-[16px] border border-[#E6E8EC] bg-white p-4 hover:border-[#1F2428] hover:-translate-y-0.5 hover:shadow-sm transition-all duration-150 flex flex-col justify-between">
                    <div>
                        <div class="relative w-full h-36 rounded-[12px] bg-[#F8F9FA] overflow-hidden flex items-center justify-center mb-3">
                            <img
                                src="{{ $p->gambar_url }}"
                                alt="{{ $p->nama }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200"
                                loading="lazy"
                            >

                            <span class="absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-white/95 px-2 py-0.5 text-[10px] font-semibold shadow-2xs {{ $isAktif ? 'text-[#16A34A]' : 'text-[#6B7280]' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $isAktif ? 'bg-[#16A34A]' : 'bg-[#9CA3AF]' }}"></span>
                                {{ $isAktif ? 'Aktif' : 'Nonaktif' }}
                            </span>

                            <span class="absolute top-2 right-2 rounded-full px-2 py-0.5 text-[10px] font-semibold shadow-2xs {{ $p->stok <= 0 ? 'bg-red-100 text-[#B03A2E]' : ($menipis ? 'bg-amber-100 text-[#B56A1C]' : 'bg-white/95 text-[#374151]') }}">
                                {{ $p->stok }} {{ $p->satuan }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-[10.5px]">
                            <span class="font-mono text-[#9CA3AF]">{{ $p->kode }}</span>
                            <span class="text-[#6B7280] truncate">{{ $p->kategori?->nama ?? '-' }}</span>
                        </div>

                        <h3 class="mt-1 text-[13.5px] font-semibold text-[#181B1E] line-clamp-2 leading-snug min-h-[38px]">
                            {{ $p->nama }}
                        </h3>

                        <p class="mt-1 text-[11px] text-[#9CA3AF]">
                            1 {{ $p->satuan_beli ?? $p->satuan }} = {{ $p->isi_per_satuan_beli ?? 1 }} {{ $p->satuan }} &bull; Min {{ $p->stok_minimum }}
                        </p>
                    </div>

                    <div class="mt-3 pt-2.5 border-t border-[#F0F1F4] space-y-2.5">
                        <div class="flex items-baseline justify-between">
                            <div>
                                <span class="block text-[10px] text-[#9CA3AF]">Harga Jual</span>
                                <span class="text-[14.5px] font-bold text-[#181B1E] angka">{{ \App\Support\Rupiah::format($p->harga_jual) }}</span>
                            </div>
                            <div class="text-right">
                                <span class="block text-[10px] text-[#9CA3AF]">HPP</span>
                                <span class="text-[12px] font-medium text-[#6B7280] angka">{{ \App\Support\Rupiah::format($p->hpp_rata_rata) }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('stok.index', ['produk_id' => $p->id]) }}"
                               class="flex-1 text-center rounded-[8px] border border-[#E6E8EC] bg-white hover:bg-[#F3F4F6] py-2 text-[12px] font-medium text-[#4B5563] transition">
                                Kartu Stok
                            </a>
                            <a href="{{ route('produk.edit', $p) }}"
                               class="flex-1 text-center rounded-[8px] bg-[#1F2428] hover:bg-[#111417] py-2 text-[12px] font-medium text-white transition">
                                Ubah
                            </a>
                            <button
                                type="button"
                                @click="bukaModalHapus({{ $p->id }}, {{ Js::from($p->kode) }}, {{ Js::from($p->nama) }}, {{ Js::from(route('produk.hapus', $p)) }})"
                                class="h-[34px] w-[34px] inline-flex items-center justify-center rounded-[8px] border border-[#E6E8EC] bg-white text-[#6B7280] hover:border-[#B03A2E]/40 hover:bg-red-50 hover:text-[#B03A2E] transition shrink-0 cursor-pointer"
                                title="Hapus Produk"
                                aria-label="Hapus {{ $p->nama }}"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-[16px] border border-[#E6E8EC] bg-white py-12 text-center text-[13.5px] text-[#9CA3AF]">
                    Belum ada data produk yang sesuai filter.
                </div>
            @endforelse
        </div>

        {{-- Paginasi --}}
        @if (method_exists($listProduk, 'links'))
            <div class="pt-1">
                {{ $listProduk->links() }}
            </div>
        @endif

        {{-- Modal Konfirmasi Hapus Produk --}}
        <div
            x-show="modalHapusTerbuka"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            {{-- Backdrop --}}
            <div
                x-show="modalHapusTerbuka"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="tutupModalHapus()"
                class="fixed inset-0 bg-[#181B1E]/45 backdrop-blur-[1px]"
            ></div>

            {{-- Kotak Dialog --}}
            <div
                x-show="modalHapusTerbuka"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative z-10 w-full max-w-md rounded-[16px] border border-[#E6E8EC] bg-white p-5 shadow-xl"
            >
                <div class="flex items-start gap-3.5">
                    <div class="h-10 w-10 rounded-[11px] bg-red-50 text-[#B03A2E] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-[15.5px] font-bold text-[#181B1E]">Hapus Produk dari Katalog?</h3>
                        <p class="mt-1 text-[13px] text-[#6B7280] leading-relaxed">
                            Anda akan menghapus <span class="font-semibold text-[#181B1E]" x-text="produkHapus.nama"></span>
                            (<span class="font-mono text-[12px]" x-text="produkHapus.kode"></span>). Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>
                </div>

                <form :action="produkHapus.url" method="POST" class="mt-5 flex items-center justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        @click="tutupModalHapus()"
                        class="btn-sekunder h-[38px] px-4 text-[13px]"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="h-[38px] inline-flex items-center justify-center rounded-[8px] bg-[#B03A2E] hover:bg-[#922B21] px-4 text-[13px] font-semibold text-white transition cursor-pointer"
                    >
                        Ya, Hapus Produk
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
