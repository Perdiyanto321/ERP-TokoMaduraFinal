<x-app-layout judul="Kasir & Penjualan (POS)" subjudul="Pemindaian barcode, transaksi ritel cepat, dan cetak struk pembayaran">
    <style>
        .input-cari-polos,
        .input-cari-polos:focus,
        .input-cari-polos:focus-visible {
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            --tw-ring-shadow: 0 0 #0000 !important;
        }
    </style>

    <div
        x-data="{
            produkList: {{ Js::from($daftarProduk) }},
            pelangganList: {{ Js::from($daftarPelanggan) }},
            kataCari: '',
            kategoriAktif: '',
            keranjang: [],
            metodeBayar: 'tunai',
            pelangganId: '',
            diskon: 0,
            jumlahBayar: 0,
            sedangProses: false,
            pesanError: '',

            get produkTersaring() {
                const q = this.kataCari.trim().toLowerCase();
                return this.produkList.filter(p => {
                    const cocokKat = !this.kategoriAktif || String(p.kategori_id) === String(this.kategoriAktif);
                    const cocokTeks = !q || p.nama.toLowerCase().includes(q) || p.kode.toLowerCase().includes(q);
                    return cocokKat && cocokTeks;
                });
            },

            tambahDariBarcode() {
                const q = this.kataCari.trim().toLowerCase();
                if (!q) return;
                const persis = this.produkList.find(p => p.kode.toLowerCase() === q);
                if (persis) {
                    this.tambahKeKeranjang(persis);
                    this.kataCari = '';
                } else if (this.produkTersaring.length === 1) {
                    this.tambahKeKeranjang(this.produkTersaring[0]);
                    this.kataCari = '';
                }
            },

            tambahKeKeranjang(produk) {
                this.pesanError = '';
                if (produk.stok <= 0) {
                    this.pesanError = `Stok ${produk.nama} sedang kosong.`;
                    return;
                }
                const ada = this.keranjang.find(i => i.produk_id === produk.id);
                if (ada) {
                    if (ada.qty + 1 > produk.stok) {
                        this.pesanError = `Stok ${produk.nama} hanya tersedia ${produk.stok} ${produk.satuan}.`;
                        return;
                    }
                    ada.qty++;
                } else {
                    this.keranjang.push({
                        produk_id: produk.id,
                        kode: produk.kode,
                        nama: produk.nama,
                        satuan: produk.satuan,
                        gambar_url: produk.gambar_url,
                        harga_jual: Number(produk.harga_jual),
                        stok_maks: Number(produk.stok),
                        qty: 1
                    });
                }
                if (this.metodeBayar !== 'tunai') {
                    this.jumlahBayar = this.grandTotal;
                }
            },

            ubahQty(index, delta) {
                const item = this.keranjang[index];
                const baru = item.qty + delta;
                if (baru <= 0) {
                    this.keranjang.splice(index, 1);
                } else if (baru <= item.stok_maks) {
                    item.qty = baru;
                }
            },

            get totalItemKeranjang() {
                return this.keranjang.reduce((s, i) => s + i.qty, 0);
            },
            get subtotal() {
                return this.keranjang.reduce((s, i) => s + (i.harga_jual * i.qty), 0);
            },
            get grandTotal() {
                return Math.max(0, this.subtotal - (Number(this.diskon) || 0));
            },
            get kembalian() {
                if (this.metodeBayar !== 'tunai') return 0;
                return Math.max(0, (Number(this.jumlahBayar) || 0) - this.grandTotal);
            },
            rp(n) {
                return 'Rp' + Number(n || 0).toLocaleString('id-ID');
            },

            async simpanTransaksi() {
                this.pesanError = '';
                if (this.keranjang.length === 0) {
                    this.pesanError = 'Keranjang belanja masih kosong.';
                    return;
                }
                if (this.metodeBayar === 'tunai' && Number(this.jumlahBayar) < this.grandTotal) {
                    this.pesanError = 'Uang tunai yang diterima kurang dari total tagihan.';
                    return;
                }
                if (this.metodeBayar === 'kasbon' && !this.pelangganId) {
                    this.pesanError = 'Pilih pelanggan terlebih dahulu untuk transaksi kasbon.';
                    return;
                }

                this.sedangProses = true;
                try {
                    const res = await fetch('{{ route('kasir.simpan') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({
                            metode_bayar: this.metodeBayar,
                            pelanggan_id: this.pelangganId || null,
                            diskon: Number(this.diskon) || 0,
                            jumlah_bayar: this.metodeBayar === 'tunai' ? Number(this.jumlahBayar) : this.grandTotal,
                            items: this.keranjang.map(i => ({ produk_id: i.produk_id, qty: i.qty }))
                        })
                    });
                    const hasil = await res.json();
                    if (!res.ok || !hasil.sukses) {
                        this.pesanError = hasil.pesan || 'Gagal memproses transaksi.';
                        this.sedangProses = false;
                        return;
                    }
                    window.location.href = hasil.redirect_struk;
                } catch (e) {
                    this.pesanError = 'Terjadi gangguan koneksi ke server.';
                    this.sedangProses = false;
                }
            }
        }"
        class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start"
    >
        {{-- Panel Kiri (8 Kolom): Pencarian Bersih, Pill Kategori, & Katalog Produk --}}
        <div class="md:col-span-8 space-y-4">
            {{-- Bar Pencarian Tanpa Border Dalam & Filter Kategori --}}
            <div class="rounded-[16px] bg-white border border-[#E6E8EC] p-4 space-y-3">
                <div class="flex items-center gap-2.5 rounded-[12px] bg-[#F3F4F6] focus-within:bg-[#ECEEF2] px-3.5 py-2.5 transition">
                    <svg class="w-4 h-4 text-[#6B7280] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        type="text"
                        x-model="kataCari"
                        @keydown.enter.prevent="tambahDariBarcode()"
                        autofocus
                        placeholder="Scan barcode atau cari nama produk (contoh: Indomie, Beras, MNM-001)..."
                        class="input-cari-polos w-full bg-transparent text-[13.5px] text-[#181B1E] placeholder-[#9CA3AF]"
                    >
                    <button
                        type="button"
                        x-show="kataCari"
                        x-cloak
                        @click="kataCari = ''"
                        class="text-[#9CA3AF] hover:text-[#181B1E] text-sm font-bold px-1.5 cursor-pointer"
                        title="Hapus pencarian"
                    >&times;</button>
                </div>

                {{-- Pill Filter Kategori --}}
                <div class="flex items-center gap-1.5 overflow-x-auto tanpa-scrollbar pt-0.5">
                    <button
                        type="button"
                        @click="kategoriAktif = ''"
                        :class="kategoriAktif === '' ? 'bg-[#1F2428] text-white border-[#1F2428]' : 'bg-[#F9FAFB] text-[#4B5563] border-[#E6E8EC] hover:bg-[#F3F4F6]'"
                        class="rounded-full border px-3.5 py-1 text-[12px] font-medium whitespace-nowrap transition cursor-pointer"
                    >
                        Semua (<span x-text="produkList.length"></span>)
                    </button>
                    @foreach ($daftarKategori as $kat)
                        <button
                            type="button"
                            @click="kategoriAktif = '{{ $kat->id }}'"
                            :class="kategoriAktif === '{{ $kat->id }}' ? 'bg-[#1F2428] text-white border-[#1F2428]' : 'bg-[#F9FAFB] text-[#4B5563] border-[#E6E8EC] hover:bg-[#F3F4F6]'"
                            class="rounded-full border px-3.5 py-1 text-[12px] font-medium whitespace-nowrap transition cursor-pointer"
                        >
                            {{ $kat->nama }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Grid Katalog Produk --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                <template x-for="p in produkTersaring" :key="p.id">
                    <button
                        type="button"
                        @click="tambahKeKeranjang(p)"
                        :disabled="p.stok <= 0"
                        class="group text-left rounded-[14px] border border-[#E6E8EC] bg-white p-2.5 transition-all duration-150 flex flex-col justify-between cursor-pointer"
                        :class="p.stok > 0 ? 'hover:border-[#1F2428] hover:-translate-y-0.5 hover:shadow-sm' : 'opacity-50 cursor-not-allowed bg-[#F9FAFB]'"
                    >
                        <div>
                            <div class="relative w-full h-24 rounded-[10px] bg-[#F8F9FA] overflow-hidden flex items-center justify-center mb-2.5">
                                <img :src="p.gambar_url" :alt="p.nama" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy">
                                <span
                                    class="absolute top-1.5 right-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold shadow-2xs"
                                    :class="p.stok <= 0 ? 'bg-red-100 text-[#B03A2E]' : (p.stok <= 5 ? 'bg-amber-100 text-[#B56A1C]' : 'bg-white/95 text-[#374151]')"
                                    x-text="p.stok <= 0 ? 'Habis' : `${p.stok} ${p.satuan}`"
                                ></span>
                            </div>

                            <p class="text-[10.5px] font-mono text-[#9CA3AF]" x-text="p.kode"></p>
                            <p class="mt-0.5 text-[13px] font-semibold text-[#181B1E] line-clamp-2 leading-snug min-h-[36px]" x-text="p.nama"></p>
                        </div>

                        <div class="mt-2.5 pt-2 border-t border-[#F3F4F6] flex items-center justify-between">
                            <span class="text-[13.5px] font-bold text-[#181B1E] angka" x-text="rp(p.harga_jual)"></span>
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#F3F4F6] text-[#181B1E] group-hover:bg-[#1F2428] group-hover:text-white text-xs font-bold transition">+</span>
                        </div>
                    </button>
                </template>

                <template x-if="produkTersaring.length === 0">
                    <div class="col-span-full rounded-[14px] border border-[#E6E8EC] bg-white py-12 text-center text-[13px] text-[#9CA3AF]">
                        Produk tidak ditemukan untuk kata kunci atau kategori ini.
                    </div>
                </template>
            </div>
        </div>

        {{-- Panel Kanan (4 Kolom): Keranjang Transaksi Full Tinggi Layar --}}
        <div class="md:col-span-4 md:sticky md:top-4 md:h-[calc(100vh-88px)] rounded-[16px] bg-white border border-[#E6E8EC] overflow-hidden flex flex-col justify-between">
            {{-- Header Keranjang --}}
            <div class="shrink-0 px-4 py-3.5 border-b border-[#F0F1F4] flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h2 class="text-[15px] font-bold text-[#181B1E]">Keranjang</h2>
                    <span x-show="totalItemKeranjang > 0" x-cloak
                          class="rounded-full bg-[#1F2428] px-2 py-0.5 text-[10.5px] font-bold text-white angka"
                          x-text="totalItemKeranjang"></span>
                </div>
                <button type="button" @click="keranjang = []; diskon = 0; jumlahBayar = 0" x-show="keranjang.length > 0" x-cloak
                        class="text-[11.5px] font-medium text-[#B03A2E] hover:underline cursor-pointer">
                    Reset
                </button>
            </div>

            {{-- Daftar Item Keranjang (Mengisi Penuh Ruang Tengah Kartu) --}}
            <div class="flex-1 overflow-y-auto tanpa-scrollbar px-4 flex flex-col">
                <template x-if="keranjang.length === 0">
                    <div class="my-auto py-12 text-center">
                        <p class="text-[13px] font-medium text-[#9CA3AF]">Keranjang masih kosong</p>
                        <p class="text-[11.5px] text-[#B0B7C0] mt-1">Klik kartu barang di kiri untuk menambah</p>
                    </div>
                </template>

                <div x-show="keranjang.length > 0" class="divide-y divide-[#F3F4F6]">
                    <template x-for="(item, idx) in keranjang" :key="item.produk_id">
                        <div class="py-3 flex items-center justify-between gap-2">
                            <img :src="item.gambar_url" :alt="item.nama" class="w-9 h-9 rounded-[8px] object-cover bg-[#F8F9FA] shrink-0">
                            <div class="min-w-0 flex-1">
                                <p class="text-[12.5px] font-semibold text-[#181B1E] truncate" x-text="item.nama"></p>
                                <p class="text-[11px] text-[#6B7280] angka" x-text="rp(item.harga_jual)"></p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" @click="ubahQty(idx, -1)" class="h-6 w-6 rounded-[6px] border border-[#E6E8EC] text-xs font-bold hover:bg-[#F3F4F6] cursor-pointer">-</button>
                                <span class="w-6 text-center text-[12px] font-bold angka" x-text="item.qty"></span>
                                <button type="button" @click="ubahQty(idx, 1)" class="h-6 w-6 rounded-[6px] border border-[#E6E8EC] text-xs font-bold hover:bg-[#F3F4F6] cursor-pointer">+</button>
                            </div>
                            <div class="w-20 text-right text-[12.5px] font-bold text-[#181B1E] angka shrink-0" x-text="rp(item.harga_jual * item.qty)"></div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Panel Pembayaran Menempel di Bawah Kartu --}}
            <div class="shrink-0 p-4 border-t border-[#E6E8EC] bg-[#FAFAFB] space-y-3">
                <template x-if="pesanError">
                    <div class="rounded-[8px] bg-red-50 border border-red-200 px-2.5 py-1.5 text-[11.5px] font-medium text-[#B03A2E]" x-text="pesanError"></div>
                </template>

                {{-- Metode Bayar --}}
                <div class="grid grid-cols-3 gap-1.5">
                    @foreach (['tunai' => 'Tunai', 'transfer' => 'QRIS/Tf', 'kasbon' => 'Kasbon'] as $mKey => $mLabel)
                        <button
                            type="button"
                            @click="metodeBayar = '{{ $mKey }}'; if ('{{ $mKey }}' !== 'tunai') jumlahBayar = grandTotal;"
                            :class="metodeBayar === '{{ $mKey }}' ? 'bg-[#1F2428] text-white border-[#1F2428]' : 'bg-white text-[#4B5563] border-[#E6E8EC] hover:bg-[#F3F4F6]'"
                            class="rounded-[8px] border py-1.5 text-[11.5px] font-semibold transition cursor-pointer"
                        >{{ $mLabel }}</button>
                    @endforeach
                </div>

                {{-- Pilih Pelanggan Kasbon --}}
                <div x-show="metodeBayar === 'kasbon'" x-cloak>
                    <select x-model="pelangganId" class="input-kontrol py-1.5 text-[12px]">
                        <option value="">-- Pilih Pelanggan Kasbon --</option>
                        <template x-for="plg in pelangganList" :key="plg.id">
                            <option :value="plg.id" x-text="`${plg.nama} (Limit: ${rp(plg.sisa_limit)})`"></option>
                        </template>
                    </select>
                </div>

                {{-- Input Diskon & Tunai --}}
                <div class="grid grid-cols-2 gap-2 text-[11.5px]">
                    <div>
                        <label class="text-[#6B7280] block mb-0.5">Diskon (Rp)</label>
                        <input type="number" min="0" x-model.number="diskon" class="input-kontrol py-1.5 px-2.5 text-[12.5px] angka">
                    </div>
                    <div x-show="metodeBayar === 'tunai'">
                        <label class="text-[#6B7280] block mb-0.5">Tunai Diterima</label>
                        <input type="number" min="0" x-model.number="jumlahBayar" class="input-kontrol py-1.5 px-2.5 text-[12.5px] angka font-semibold">
                    </div>
                </div>

                {{-- Pintasan Nominal Uang Tunai --}}
                <div x-show="metodeBayar === 'tunai' && grandTotal > 0" x-cloak class="flex items-center gap-1.5">
                    <button type="button" @click="jumlahBayar = grandTotal" class="flex-1 rounded-[6px] bg-white border border-[#E6E8EC] hover:border-[#1F2428] py-1 text-[11px] font-medium text-[#374151] cursor-pointer">Pas</button>
                    <button type="button" @click="jumlahBayar = 20000" class="flex-1 rounded-[6px] bg-white border border-[#E6E8EC] hover:border-[#1F2428] py-1 text-[11px] font-medium text-[#374151] cursor-pointer">20rb</button>
                    <button type="button" @click="jumlahBayar = 50000" class="flex-1 rounded-[6px] bg-white border border-[#E6E8EC] hover:border-[#1F2428] py-1 text-[11px] font-medium text-[#374151] cursor-pointer">50rb</button>
                    <button type="button" @click="jumlahBayar = 100000" class="flex-1 rounded-[6px] bg-white border border-[#E6E8EC] hover:border-[#1F2428] py-1 text-[11px] font-medium text-[#374151] cursor-pointer">100rb</button>
                </div>

                {{-- Total & Kembalian --}}
                <div class="flex items-center justify-between pt-2 border-t border-[#E6E8EC]">
                    <div>
                        <p class="text-[11px] text-[#6B7280]">Total Tagihan</p>
                        <p class="text-[19px] font-extrabold text-[#181B1E] angka leading-tight" x-text="rp(grandTotal)"></p>
                    </div>
                    <div x-show="metodeBayar === 'tunai'" class="text-right">
                        <p class="text-[11px] text-[#6B7280]">Kembalian</p>
                        <p class="text-[15px] font-bold text-[#16A34A] angka leading-tight" x-text="rp(kembalian)"></p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="simpanTransaksi()"
                    :disabled="sedangProses || keranjang.length === 0"
                    class="btn-primer w-full py-2.5 text-[13px] font-bold"
                >
                    <span x-show="!sedangProses">Selesaikan & Cetak Struk</span>
                    <span x-show="sedangProses" x-cloak>Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>
</x-app-layout>
