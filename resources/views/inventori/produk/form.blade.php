<x-app-layout
    :judul="$modeEdit ? 'Ubah Produk' : 'Tambah Produk Baru'"
    subjudul="Atur identitas barang, foto produk, konversi satuan kulakan, dan batas stok."
>
    @php
        $kodeTerpakai = \App\Models\Produk::query()
            ->when($modeEdit && $produk->exists, fn ($q) => $q->where('id', '!=', $produk->id))
            ->pluck('kode')
            ->map(fn ($k) => strtoupper(trim((string) $k)))
            ->values();
    @endphp

    <div
        x-data="{
            kodeTerpakai: {{ Js::from($kodeTerpakai) }},
            kode: @js(strtoupper((string) old('kode', $produk->kode ?? ''))),
            nama: @js((string) old('nama', $produk->nama ?? '')),
            kategoriId: @js((string) old('kategori_id', $produk->kategori_id ?? ($daftarKategori->first()->id ?? ''))),
            statusProduk: @js((string) old('status', $produk->status ?? 'aktif')),
            satuanJual: @js((string) old('satuan', $produk->satuan ?? '')),
            satuanBeli: @js((string) old('satuan_beli', $produk->satuan_beli ?? '')),
            isi: {{ (int) old('isi_per_satuan_beli', $produk->isi_per_satuan_beli ?? 1) }},
            hargaBeli: {{ (float) old('harga_beli', $produk->harga_beli ?? 0) }},
            hargaJual: {{ (float) old('harga_jual', $produk->harga_jual ?? 0) }},
            stokAwal: {{ (int) old('stok_awal', 0) }},
            stokMinimum: {{ (int) old('stok_minimum', $produk->stok_minimum ?? 5) }},
            stokTarget: {{ (int) old('stok_target', $produk->stok_target ?? 20) }},
            modeEdit: {{ $modeEdit ? 'true' : 'false' }},

            namaFile: '',
            previewUrl: @js($modeEdit ? ($produk->gambar_url ?? '') : ''),
            errors: {},
            notifikasiList: [],
            tampilNotif: false,
            timerNotif: null,

            munculkanNotifikasi(daftarPesan) {
                this.notifikasiList = daftarPesan;
                this.tampilNotif = true;
                if (this.timerNotif) clearTimeout(this.timerNotif);
                this.timerNotif = setTimeout(() => {
                    this.tampilNotif = false;
                }, 6000);
            },

            pilihFoto(event) {
                const file = event.target.files[0];
                delete this.errors.gambar;
                if (!file) return;

                const tipeValid = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                const maksBytes = 2 * 1024 * 1024;

                if (!tipeValid.includes(file.type)) {
                    event.target.value = '';
                    this.namaFile = '';
                    this.errors.gambar = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
                    this.munculkanNotifikasi([this.errors.gambar]);
                    return;
                }

                if (file.size > maksBytes) {
                    event.target.value = '';
                    this.namaFile = '';
                    this.errors.gambar = 'Ukuran foto melebihi batas maksimal 2 MB.';
                    this.munculkanNotifikasi([this.errors.gambar]);
                    return;
                }

                this.namaFile = file.name;
                this.previewUrl = URL.createObjectURL(file);
            },

            hapusFotoBaru() {
                this.namaFile = '';
                delete this.errors.gambar;
                if (this.$refs.inputGambar) {
                    this.$refs.inputGambar.value = '';
                }
                this.previewUrl = @js($modeEdit ? ($produk->gambar_url ?? '') : '');
            },

            validasiField(field) {
                const kodeBersih = (this.kode || '').trim().toUpperCase();
                this.kode = kodeBersih;

                if (field === 'kode') {
                    if (!kodeBersih) {
                        this.errors.kode = 'Kode / barcode produk wajib diisi.';
                    } else if (kodeBersih.length > 30) {
                        this.errors.kode = 'Kode produk maksimal 30 karakter.';
                    } else if (this.kodeTerpakai.includes(kodeBersih)) {
                        this.errors.kode = `Kode '${kodeBersih}' sudah digunakan produk lain.`;
                    } else {
                        delete this.errors.kode;
                    }
                }

                if (field === 'nama') {
                    const namaBersih = (this.nama || '').trim();
                    if (!namaBersih) {
                        this.errors.nama = 'Nama produk wajib diisi.';
                    } else if (namaBersih.length < 3) {
                        this.errors.nama = 'Nama produk minimal 3 karakter.';
                    } else {
                        delete this.errors.nama;
                    }
                }

                if (field === 'kategori_id') {
                    if (!this.kategoriId) {
                        this.errors.kategori_id = 'Kategori produk wajib dipilih.';
                    } else {
                        delete this.errors.kategori_id;
                    }
                }

                if (field === 'status') {
                    if (!['aktif', 'nonaktif'].includes(this.statusProduk)) {
                        this.errors.status = 'Status produk tidak valid.';
                    } else {
                        delete this.errors.status;
                    }
                }

                if (field === 'satuan') {
                    if (!(this.satuanJual || '').trim()) {
                        this.errors.satuan = 'Satuan jual wajib diisi.';
                    } else {
                        delete this.errors.satuan;
                    }
                }

                if (field === 'satuan_beli') {
                    if (!(this.satuanBeli || '').trim()) {
                        this.errors.satuan_beli = 'Satuan beli wajib diisi.';
                    } else {
                        delete this.errors.satuan_beli;
                    }
                }

                if (field === 'isi_per_satuan_beli') {
                    if (!Number.isFinite(Number(this.isi)) || Number(this.isi) < 1) {
                        this.errors.isi_per_satuan_beli = 'Isi per satuan beli minimal 1.';
                    } else {
                        delete this.errors.isi_per_satuan_beli;
                    }
                }

                if (field === 'harga_beli') {
                    if (this.hargaBeli === '' || Number(this.hargaBeli) < 0) {
                        this.errors.harga_beli = 'Harga beli tidak boleh negatif.';
                    } else {
                        delete this.errors.harga_beli;
                    }
                }

                if (field === 'harga_jual') {
                    if (this.hargaJual === '' || Number(this.hargaJual) <= 0) {
                        this.errors.harga_jual = 'Harga jual eceran harus lebih dari Rp0.';
                    } else if (Number(this.hargaJual) < this.hppEstimasi) {
                        this.errors.harga_jual = `Harga jual lebih rendah dari estimasi HPP (${this.rp(this.hppEstimasi)}).`;
                    } else {
                        delete this.errors.harga_jual;
                    }
                }

                if (field === 'stok_awal' && !this.modeEdit) {
                    if (this.stokAwal === '' || Number(this.stokAwal) < 0) {
                        this.errors.stok_awal = 'Stok awal tidak boleh negatif.';
                    } else {
                        delete this.errors.stok_awal;
                    }
                }

                if (field === 'stok_minimum') {
                    if (this.stokMinimum === '' || Number(this.stokMinimum) < 0) {
                        this.errors.stok_minimum = 'Batas minimum tidak boleh negatif.';
                    } else {
                        delete this.errors.stok_minimum;
                    }
                }

                if (field === 'stok_target') {
                    if (this.stokTarget === '' || Number(this.stokTarget) < 0) {
                        this.errors.stok_target = 'Stok target tidak boleh negatif.';
                    } else if (Number(this.stokTarget) < Number(this.stokMinimum)) {
                        this.errors.stok_target = 'Stok target tidak boleh kurang dari batas minimum.';
                    } else {
                        delete this.errors.stok_target;
                    }
                }
            },

            kirimForm(event) {
                const daftarField = [
                    'kode',
                    'nama',
                    'kategori_id',
                    'status',
                    'satuan',
                    'satuan_beli',
                    'isi_per_satuan_beli',
                    'harga_beli',
                    'harga_jual',
                    'stok_awal',
                    'stok_minimum',
                    'stok_target'
                ];

                daftarField.forEach(f => this.validasiField(f));

                const kunciError = Object.keys(this.errors);
                if (kunciError.length > 0) {
                    this.munculkanNotifikasi(Object.values(this.errors));
                    this.$nextTick(() => {
                        const targetEl = document.getElementById(kunciError[0]);
                        if (targetEl) targetEl.focus();
                    });
                    return;
                }

                event.target.submit();
            },

            get hppEstimasi() {
                const pembagi = this.isi > 0 ? this.isi : 1;
                return Math.round((Number(this.hargaBeli) || 0) / pembagi);
            },
            get marginEstimasi() {
                return (Number(this.hargaJual) || 0) - this.hppEstimasi;
            },
            get persenMargin() {
                if (this.hppEstimasi <= 0) return 0;
                return Math.round((this.marginEstimasi / this.hppEstimasi) * 100);
            },
            rp(angka) {
                return 'Rp' + Number(angka || 0).toLocaleString('id-ID');
            }
        }"
        novalidate
    >
        {{-- Notifikasi Melayang (Toast) Saat Ada Masalah Inputan --}}
        <div
            x-show="tampilNotif"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="fixed top-5 right-5 z-50 w-full max-w-sm rounded-[14px] border border-[#B03A2E]/30 bg-[#1F2428] text-white p-4 shadow-xl"
            role="alert"
        >
            <div class="flex items-start gap-3">
                <div class="h-7 w-7 rounded-full bg-[#B03A2E] text-white flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" />
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-bold text-white">Periksa Kembali Inputan Form</p>
                    <ul class="mt-1 space-y-0.5 text-[11.5px] text-[#E5E7EB] list-disc list-inside">
                        <template x-for="(pesan, idx) in notifikasiList" :key="idx">
                            <li x-text="pesan"></li>
                        </template>
                    </ul>
                </div>
                <button
                    type="button"
                    @click="tampilNotif = false"
                    class="text-[#9CA3AF] hover:text-white text-base font-bold leading-none cursor-pointer"
                    aria-label="Tutup notifikasi"
                >&times;</button>
            </div>
        </div>

        <form
            method="POST"
            enctype="multipart/form-data"
            action="{{ $modeEdit ? route('produk.perbarui', $produk) : route('produk.simpan') }}"
            @submit.prevent="kirimForm($event)"
            novalidate
        >
            @csrf
            @if ($modeEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                {{-- KOLOM KIRI (7 Kolom): Identitas Produk, Upload Foto Kompak, & Pengaturan Stok --}}
                <div class="lg:col-span-7 space-y-4">
                    {{-- Kartu 1: Identitas, Foto, & Klasifikasi Produk --}}
                    <div class="rounded-[16px] border border-[#E6E8EC] bg-white p-4">
                        <div class="flex items-center justify-between gap-3 border-b border-[#F0F1F4] pb-2.5 mb-3">
                            <div>
                                <h2 class="text-[14.5px] font-bold text-[#181B1E]">
                                    {{ $modeEdit ? "Ubah Produk: {$produk->nama}" : 'Informasi Dasar Produk' }}
                                </h2>
                                <p class="text-[11.5px] text-[#6B7280]">Identitas kode barcode, foto katalog, kategori, dan status tayang kasir</p>
                            </div>

                            @if ($modeEdit)
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $produk->status === 'aktif' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-gray-100 text-[#6B7280]' }}">
                                    {{ $produk->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            @endif
                        </div>

                        <div class="space-y-3">
                            {{-- Baris 1: Kode & Nama Produk --}}
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-4">
                                    <label for="kode" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Kode / Barcode <span class="text-[#B03A2E]">*</span>
                                    </label>
                                    <input
                                        id="kode"
                                        name="kode"
                                        type="text"
                                        x-model="kode"
                                        @input="validasiField('kode')"
                                        placeholder="MNM-001"
                                        :class="errors.kode ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                        class="input-kontrol h-[38px] font-mono uppercase text-[13px]"
                                    >
                                    <p x-show="errors.kode" x-cloak x-text="errors.kode" class="mt-1 text-[11px] font-medium text-[#B03A2E]"></p>
                                </div>

                                <div class="sm:col-span-8">
                                    <label for="nama" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Nama Produk <span class="text-[#B03A2E]">*</span>
                                    </label>
                                    <input
                                        id="nama"
                                        name="nama"
                                        type="text"
                                        x-model="nama"
                                        @input="validasiField('nama')"
                                        placeholder="Contoh: Gas LPG 3kg (Isi Ulang)"
                                        :class="errors.nama ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                        class="input-kontrol h-[38px] text-[13px]"
                                    >
                                    <p x-show="errors.nama" x-cloak x-text="errors.nama" class="mt-1 text-[11px] font-medium text-[#B03A2E]"></p>
                                </div>
                            </div>

                            {{-- Baris 2: Kategori & Status Produk --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="kategori_id" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Kategori <span class="text-[#B03A2E]">*</span>
                                    </label>
                                    <select
                                        id="kategori_id"
                                        name="kategori_id"
                                        x-model="kategoriId"
                                        @change="validasiField('kategori_id')"
                                        :class="errors.kategori_id ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                        class="input-kontrol h-[38px] py-0 text-[13px]"
                                    >
                                        @foreach ($daftarKategori as $k)
                                            <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                        @endforeach
                                    </select>
                                    <p x-show="errors.kategori_id" x-cloak x-text="errors.kategori_id" class="mt-1 text-[11px] font-medium text-[#B03A2E]"></p>
                                </div>

                                <div>
                                    <label for="status" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Status Produk <span class="text-[#B03A2E]">*</span>
                                    </label>
                                    <select
                                        id="status"
                                        name="status"
                                        x-model="statusProduk"
                                        @change="validasiField('status')"
                                        :class="errors.status ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                        class="input-kontrol h-[38px] py-0 text-[13px]"
                                    >
                                        <option value="aktif">Aktif (Tampil di Kasir)</option>
                                        <option value="nonaktif">Nonaktif (Disembunyikan)</option>
                                    </select>
                                    <p x-show="errors.status" x-cloak x-text="errors.status" class="mt-1 text-[11px] font-medium text-[#B03A2E]"></p>
                                </div>
                            </div>

                            {{-- Baris 3: Upload Foto Produk Horizontal Kompak --}}
                            <div>
                                <span class="block text-[12px] font-medium text-[#374151] mb-1">Foto Produk</span>
                                <input
                                    x-ref="inputGambar"
                                    id="gambar"
                                    name="gambar"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    class="hidden"
                                    @change="pilihFoto($event)"
                                >

                                <div
                                    :class="errors.gambar ? 'border-[#B03A2E] bg-red-50/30' : 'border-[#D1D5DB] bg-[#FAFAFB] hover:border-[#1F2428]'"
                                    class="rounded-[12px] border border-dashed transition px-3 py-2.5 flex items-center justify-between gap-3"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="h-12 w-12 rounded-[9px] border border-[#E6E8EC] bg-white overflow-hidden flex items-center justify-center shrink-0">
                                            <template x-if="previewUrl">
                                                <img :src="previewUrl" alt="Pratinjau foto produk" class="h-full w-full object-cover">
                                            </template>
                                            <template x-if="!previewUrl">
                                                <svg class="w-5 h-5 text-[#9CA3AF]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                            </template>
                                        </div>

                                        <div class="min-w-0">
                                            <p class="text-[12.5px] font-semibold text-[#181B1E] truncate"
                                               x-text="namaFile || (previewUrl ? 'Foto produk tersimpan' : 'Belum ada foto produk dipilih')"></p>
                                            <p class="text-[11px] text-[#6B7280]">Format JPG, JPEG, PNG, atau WEBP &bull; Maksimal 2 MB</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button
                                            type="button"
                                            x-show="namaFile"
                                            x-cloak
                                            @click="hapusFotoBaru()"
                                            class="h-[32px] w-[32px] inline-flex items-center justify-center rounded-[8px] border border-[#E6E8EC] bg-white text-[#6B7280] hover:text-[#B03A2E] text-sm font-bold cursor-pointer"
                                            title="Batalkan foto baru"
                                        >&times;</button>

                                        <button
                                            type="button"
                                            @click="$refs.inputGambar.click()"
                                            class="btn-sekunder h-[32px] px-3 text-[12px] font-medium whitespace-nowrap"
                                        >
                                            <span x-text="previewUrl ? 'Ganti Foto' : 'Pilih Foto'"></span>
                                        </button>
                                    </div>
                                </div>

                                <p x-show="errors.gambar" x-cloak x-text="errors.gambar" class="mt-1 text-[11px] font-medium text-[#B03A2E]"></p>
                            </div>
                        </div>
                    </div>

                    {{-- Kartu 2: Pengaturan Stok & Saran Restok --}}
                    <div class="rounded-[16px] border border-[#E6E8EC] bg-white p-4">
                        <div class="flex items-center justify-between border-b border-[#F0F1F4] pb-2 mb-3">
                            <div>
                                <h3 class="text-[14px] font-bold text-[#181B1E]">Pengaturan Stok & Batas Restok</h3>
                                <p class="text-[11.5px] text-[#6B7280]">Ambang batas peringatan menipis dan target kulakan otomatis</p>
                            </div>
                            @if ($modeEdit)
                                <a href="{{ route('stok.index', ['produk_id' => $produk->id]) }}" class="text-[12px] font-semibold text-[#181B1E] hover:underline">
                                    Kartu Stok &rarr;
                                </a>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @unless ($modeEdit)
                                <div>
                                    <label for="stok_awal" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Stok Awal (Eceran)
                                    </label>
                                    <input
                                        id="stok_awal"
                                        name="stok_awal"
                                        type="number"
                                        min="0"
                                        x-model.number="stokAwal"
                                        @input="validasiField('stok_awal')"
                                        :class="errors.stok_awal ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                        class="input-kontrol h-[38px] text-[13px] angka"
                                    >
                                    <p x-show="errors.stok_awal" x-cloak x-text="errors.stok_awal" class="mt-1 text-[11px] font-medium text-[#B03A2E]"></p>
                                </div>
                            @else
                                <div>
                                    <span class="block text-[12px] font-medium text-[#374151] mb-1">Stok Saat Ini</span>
                                    <div class="h-[38px] rounded-[8px] border border-[#E6E8EC] bg-[#F8F9FA] px-3 flex items-center justify-between">
                                        <span class="text-[13.5px] font-bold text-[#181B1E] angka">{{ $produk->stok }} {{ $produk->satuan }}</span>
                                        <span class="text-[10.5px] text-[#6B7280]">Terkunci</span>
                                    </div>
                                </div>
                            @endunless

                            <div>
                                <label for="stok_minimum" class="block text-[12px] font-medium text-[#374151] mb-1">
                                    Batas Minimum <span class="text-[#B03A2E]">*</span>
                                </label>
                                <input
                                    id="stok_minimum"
                                    name="stok_minimum"
                                    type="number"
                                    min="0"
                                    x-model.number="stokMinimum"
                                    @input="validasiField('stok_minimum'); validasiField('stok_target')"
                                    :class="errors.stok_minimum ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                    class="input-kontrol h-[38px] text-[13px] angka"
                                >
                                <p x-show="errors.stok_minimum" x-cloak x-text="errors.stok_minimum" class="mt-1 text-[11px] font-medium text-[#B03A2E]"></p>
                            </div>

                            <div>
                                <label for="stok_target" class="block text-[12px] font-medium text-[#374151] mb-1">
                                    Stok Target <span class="text-[#B03A2E]">*</span>
                                </label>
                                <input
                                    id="stok_target"
                                    name="stok_target"
                                    type="number"
                                    min="0"
                                    x-model.number="stokTarget"
                                    @input="validasiField('stok_target')"
                                    :class="errors.stok_target ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                    class="input-kontrol h-[38px] text-[13px] angka"
                                >
                                <p x-show="errors.stok_target" x-cloak x-text="errors.stok_target" class="mt-1 text-[11px] font-medium text-[#B03A2E]"></p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KOLOM KANAN (5 Kolom): Konversi Satuan, Kalkulator Harga, & Tombol Simpan --}}
                <div class="lg:col-span-5 rounded-[16px] border border-[#E6E8EC] bg-white p-4 space-y-3.5">
                    <div class="border-b border-[#F0F1F4] pb-2.5">
                        <h2 class="text-[14.5px] font-bold text-[#181B1E]">Konversi Satuan & Kalkulator Harga</h2>
                        <p class="text-[11.5px] text-[#6B7280]">Hitung otomatis HPP satuan eceran dan margin laba kotor</p>
                    </div>

                    {{-- 3 Kolom Satuan --}}
                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label for="satuan" class="block text-[11.5px] font-medium text-[#374151] mb-1">
                                Satuan Jual <span class="text-[#B03A2E]">*</span>
                            </label>
                            <input
                                id="satuan"
                                name="satuan"
                                type="text"
                                x-model="satuanJual"
                                @input="validasiField('satuan')"
                                placeholder="pcs / botol"
                                :class="errors.satuan ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                class="input-kontrol h-[38px] text-[13px]"
                            >
                            <p x-show="errors.satuan" x-cloak x-text="errors.satuan" class="mt-1 text-[10.5px] font-medium text-[#B03A2E]"></p>
                        </div>

                        <div>
                            <label for="satuan_beli" class="block text-[11.5px] font-medium text-[#374151] mb-1">
                                Satuan Beli <span class="text-[#B03A2E]">*</span>
                            </label>
                            <input
                                id="satuan_beli"
                                name="satuan_beli"
                                type="text"
                                x-model="satuanBeli"
                                @input="validasiField('satuan_beli')"
                                placeholder="karton / sak"
                                :class="errors.satuan_beli ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                class="input-kontrol h-[38px] text-[13px]"
                            >
                            <p x-show="errors.satuan_beli" x-cloak x-text="errors.satuan_beli" class="mt-1 text-[10.5px] font-medium text-[#B03A2E]"></p>
                        </div>

                        <div>
                            <label for="isi_per_satuan_beli" class="block text-[11.5px] font-medium text-[#374151] mb-1">
                                Isi / Beli <span class="text-[#B03A2E]">*</span>
                            </label>
                            <input
                                id="isi_per_satuan_beli"
                                name="isi_per_satuan_beli"
                                type="number"
                                min="1"
                                x-model.number="isi"
                                @input="validasiField('isi_per_satuan_beli'); if (hargaJual > 0) validasiField('harga_jual')"
                                :class="errors.isi_per_satuan_beli ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                class="input-kontrol h-[38px] text-[13px] angka"
                            >
                            <p x-show="errors.isi_per_satuan_beli" x-cloak x-text="errors.isi_per_satuan_beli" class="mt-1 text-[10.5px] font-medium text-[#B03A2E]"></p>
                        </div>
                    </div>

                    {{-- Indikator Konversi Aktif --}}
                    <div class="rounded-[10px] bg-[#F8F9FA] border border-[#E6E8EC] px-3 py-2 flex items-center justify-between text-[12px]">
                        <span class="text-[#6B7280]">Rasio Konversi:</span>
                        <span class="font-semibold text-[#181B1E] angka"
                              x-text="`1 ${satuanBeli || 'satuan beli'} = ${isi || 1} ${satuanJual || 'satuan jual'}`"></span>
                    </div>

                    {{-- 2 Kolom Harga Beli & Harga Jual --}}
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="harga_beli" class="block text-[11.5px] font-medium text-[#374151] mb-1">
                                Harga Beli / Satuan Beli <span class="text-[#B03A2E]">*</span>
                            </label>
                            <input
                                id="harga_beli"
                                name="harga_beli"
                                type="number"
                                step="1"
                                min="0"
                                x-model.number="hargaBeli"
                                @input="validasiField('harga_beli'); if (hargaJual > 0) validasiField('harga_jual')"
                                :class="errors.harga_beli ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                class="input-kontrol h-[38px] text-[13px] angka"
                            >
                            <p x-show="errors.harga_beli" x-cloak x-text="errors.harga_beli" class="mt-1 text-[10.5px] font-medium text-[#B03A2E]"></p>
                        </div>

                        <div>
                            <label for="harga_jual" class="block text-[11.5px] font-medium text-[#374151] mb-1">
                                Harga Jual Eceran <span class="text-[#B03A2E]">*</span>
                            </label>
                            <input
                                id="harga_jual"
                                name="harga_jual"
                                type="number"
                                step="1"
                                min="0"
                                x-model.number="hargaJual"
                                @input="validasiField('harga_jual')"
                                :class="errors.harga_jual ? 'border-[#B03A2E] bg-red-50/40' : ''"
                                class="input-kontrol h-[38px] text-[13px] font-semibold angka"
                            >
                            <p x-show="errors.harga_jual" x-cloak x-text="errors.harga_jual" class="mt-1 text-[10.5px] font-medium text-[#B03A2E]"></p>
                        </div>
                    </div>

                    {{-- Ringkasan Kalkulator HPP & Margin Monokrom Gelap --}}
                    <div class="rounded-[12px] bg-[#1F2428] p-3.5 text-white grid grid-cols-2 gap-3">
                        <div>
                            <span class="block text-[11px] text-[#9CA3AF]">Estimasi HPP Eceran</span>
                            <span class="mt-0.5 block text-[16px] font-bold angka" x-text="rp(hppEstimasi)"></span>
                        </div>
                        <div class="border-l border-white/10 pl-3">
                            <span class="block text-[11px] text-[#9CA3AF]">Laba Kotor / Satuan</span>
                            <div class="mt-0.5 flex items-baseline gap-1.5">
                                <span
                                    class="text-[16px] font-bold angka"
                                    :class="marginEstimasi >= 0 ? 'text-[#4ADE80]' : 'text-[#F87171]'"
                                    x-text="rp(marginEstimasi)"
                                ></span>
                                <span
                                    class="text-[11px] font-medium"
                                    :class="marginEstimasi >= 0 ? 'text-[#4ADE80]' : 'text-[#F87171]'"
                                    x-text="`(${persenMargin}%)`"
                                ></span>
                            </div>
                        </div>
                    </div>

                    {{-- Baris Tombol Simpan & Batal --}}
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#F0F1F4]">
                        <a href="{{ route('produk.index') }}" class="btn-sekunder h-[38px] px-4 text-[13px]">
                            Batal
                        </a>
                        <button type="submit" class="btn-primer h-[38px] px-5 text-[13px] font-semibold">
                            {{ $modeEdit ? 'Simpan Perubahan' : 'Simpan Produk' }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
