<x-app-layout
    :judul="$modeEdit ? 'Ubah Produk' : 'Tambah Produk Baru'"
    subjudul="Atur identitas barang, konversi satuan kulakan, kalkulator HPP, dan batas stok."
>
    <div
        x-data="{
            isi: {{ (int) old('isi_per_satuan_beli', $produk->isi_per_satuan_beli ?? 1) }},
            hargaBeli: {{ (float) old('harga_beli', $produk->harga_beli ?? 0) }},
            hargaJual: {{ (float) old('harga_jual', $produk->harga_jual ?? 0) }},
            get hppEstimasi() {
                const pembagi = this.isi > 0 ? this.isi : 1;
                return Math.round(this.hargaBeli / pembagi);
            },
            get marginEstimasi() {
                return this.hargaJual - this.hppEstimasi;
            },
            get persenMargin() {
                if (this.hppEstimasi <= 0) return 0;
                return Math.round((this.marginEstimasi / this.hppEstimasi) * 100);
            },
            rp(angka) {
                return 'Rp' + Number(angka || 0).toLocaleString('id-ID');
            }
        }"
    >
        <form method="POST" enctype="multipart/form-data" action="{{ $modeEdit ? route('produk.perbarui', $produk) : route('produk.simpan') }}">
            @csrf
            @if ($modeEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                {{-- KOLOM KIRI (7 Kolom): Identitas Produk & Pengaturan Stok --}}
                <div class="lg:col-span-7 flex flex-col justify-between gap-4">
                    {{-- Kartu 1: Identitas & Klasifikasi Produk --}}
                    <div class="rounded-[16px] border border-[#E6E8EC] bg-white p-4 flex-1 flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-3 border-b border-[#F0F1F4] pb-3 mb-3.5">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($modeEdit)
                                    <img
                                        src="{{ $produk->gambar_url }}"
                                        alt="{{ $produk->nama }}"
                                        class="h-10 w-10 rounded-[10px] object-cover bg-[#F3F4F6] border border-[#E6E8EC] shrink-0"
                                    >
                                @endif
                                <div class="min-w-0">
                                    <h2 class="text-[14.5px] font-bold text-[#181B1E] truncate">
                                        {{ $modeEdit ? $produk->nama : 'Informasi Dasar Produk' }}
                                    </h2>
                                    <p class="text-[11.5px] text-[#6B7280]">Identitas kode barcode, kategori, dan status tayang di kasir</p>
                                </div>
                            </div>

                            @if ($modeEdit)
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $produk->status === 'aktif' ? 'bg-emerald-50 text-[#16A34A]' : 'bg-gray-100 text-[#6B7280]' }}">
                                    {{ $produk->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            @endif
                        </div>

                        <div class="space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-4">
                                    <label for="kode" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Kode / Barcode <span class="text-[#B03A2E]">*</span>
                                    </label>
                                    <input
                                        id="kode"
                                        name="kode"
                                        type="text"
                                        value="{{ old('kode', $produk->kode) }}"
                                        placeholder="MNM-001"
                                        class="input-kontrol h-[38px] font-mono uppercase text-[13px]"
                                        required
                                    >
                                    @error('kode')
                                        <p class="mt-1 text-[11px] text-[#B03A2E]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="sm:col-span-8">
                                    <label for="nama" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Nama Produk <span class="text-[#B03A2E]">*</span>
                                    </label>
                                    <input
                                        id="nama"
                                        name="nama"
                                        type="text"
                                        value="{{ old('nama', $produk->nama) }}"
                                        placeholder="Contoh: Gas LPG 3kg (Isi Ulang)"
                                        class="input-kontrol h-[38px] text-[13px]"
                                        required
                                    >
                                    @error('nama')
                                        <p class="mt-1 text-[11px] text-[#B03A2E]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="sm:col-span-12">
                                    <label for="gambar" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Foto Produk
                                    </label>

                                    <input
                                        id="gambar"
                                        name="gambar"
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        class="input-kontrol text-[13px]"
                                        @change="
                                            const file = $event.target.files[0];
                                            if (file) {
                                                $refs.preview.src = URL.createObjectURL(file);
                                                $refs.preview.classList.remove('hidden');
                                            }
                                        "
                                    >

                                    <img
                                        x-ref="preview"
                                        src="{{ $modeEdit ? $produk->gambar_url : '' }}"
                                        alt="Pratinjau foto produk"
                                        class="mt-3 h-24 w-24 rounded-lg object-cover border border-[#E6E8EC] {{ $modeEdit ? '' : 'hidden' }}"
                                    >

                                    <p class="mt-1 text-[11px] text-[#6B7280]">
                                        Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                                    </p>

                                    @error('gambar')
                                        <p class="mt-1 text-[11px] text-[#B03A2E]">{{ $message }}</p>
                                    @enderror
                                </div>

                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="kategori_id" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Kategori <span class="text-[#B03A2E]">*</span>
                                    </label>
                                    <select id="kategori_id" name="kategori_id" class="input-kontrol h-[38px] py-0 text-[13px]" required>
                                        @foreach ($daftarKategori as $k)
                                            <option value="{{ $k->id }}" @selected(old('kategori_id', $produk->kategori_id) == $k->id)>{{ $k->nama }}</option>
                                        @endforeach
                                    </select>
                                    @error('kategori_id')
                                        <p class="mt-1 text-[11px] text-[#B03A2E]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="status" class="block text-[12px] font-medium text-[#374151] mb-1">
                                        Status Produk <span class="text-[#B03A2E]">*</span>
                                    </label>
                                    <select id="status" name="status" class="input-kontrol h-[38px] py-0 text-[13px]" required>
                                        <option value="aktif" @selected(old('status', $produk->status) === 'aktif')>Aktif (Tampil di Kasir)</option>
                                        <option value="nonaktif" @selected(old('status', $produk->status) === 'nonaktif')>Nonaktif (Disembunyikan)</option>
                                    </select>
                                    @error('status')
                                        <p class="mt-1 text-[11px] text-[#B03A2E]">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Kartu 2: Pengaturan Stok & Saran Restok --}}
                    <div class="rounded-[16px] border border-[#E6E8EC] bg-white p-4">
                        <div class="flex items-center justify-between border-b border-[#F0F1F4] pb-2.5 mb-3">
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
                                        value="{{ old('stok_awal', 0) }}"
                                        class="input-kontrol h-[38px] text-[13px] angka"
                                    >
                                    @error('stok_awal')
                                        <p class="mt-1 text-[11px] text-[#B03A2E]">{{ $message }}</p>
                                    @enderror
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
                                    value="{{ old('stok_minimum', $produk->stok_minimum) }}"
                                    class="input-kontrol h-[38px] text-[13px] angka"
                                    required
                                >
                                @error('stok_minimum')
                                    <p class="mt-1 text-[11px] text-[#B03A2E]">{{ $message }}</p>
                                @enderror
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
                                    value="{{ old('stok_target', $produk->stok_target) }}"
                                    class="input-kontrol h-[38px] text-[13px] angka"
                                    required
                                >
                                @error('stok_target')
                                    <p class="mt-1 text-[11px] text-[#B03A2E]">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KOLOM KANAN (5 Kolom): Konversi Satuan, Kalkulator Harga, & Tombol Simpan --}}
                <div class="lg:col-span-5 rounded-[16px] border border-[#E6E8EC] bg-white p-4 flex flex-col justify-between">
                    <div class="space-y-3.5">
                        <div class="border-b border-[#F0F1F4] pb-3">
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
                                    value="{{ old('satuan', $produk->satuan) }}"
                                    placeholder="pcs / tabung"
                                    class="input-kontrol h-[38px] text-[13px]"
                                    required
                                >
                                @error('satuan')
                                    <p class="mt-1 text-[10.5px] text-[#B03A2E]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="satuan_beli" class="block text-[11.5px] font-medium text-[#374151] mb-1">
                                    Satuan Beli <span class="text-[#B03A2E]">*</span>
                                </label>
                                <input
                                    id="satuan_beli"
                                    name="satuan_beli"
                                    type="text"
                                    value="{{ old('satuan_beli', $produk->satuan_beli) }}"
                                    placeholder="karton / sak"
                                    class="input-kontrol h-[38px] text-[13px]"
                                    required
                                >
                                @error('satuan_beli')
                                    <p class="mt-1 text-[10.5px] text-[#B03A2E]">{{ $message }}</p>
                                @enderror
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
                                    class="input-kontrol h-[38px] text-[13px] angka"
                                    required
                                >
                                @error('isi_per_satuan_beli')
                                    <p class="mt-1 text-[10.5px] text-[#B03A2E]">{{ $message }}</p>
                                @enderror
                            </div>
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
                                    class="input-kontrol h-[38px] text-[13px] angka"
                                    required
                                >
                                @error('harga_beli')
                                    <p class="mt-1 text-[10.5px] text-[#B03A2E]">{{ $message }}</p>
                                @enderror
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
                                    class="input-kontrol h-[38px] text-[13px] font-semibold angka"
                                    required
                                >
                                @error('harga_jual')
                                    <p class="mt-1 text-[10.5px] text-[#B03A2E]">{{ $message }}</p>
                                @enderror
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
                    </div>

                    {{-- Baris Tombol Simpan & Batal di Bagian Bawah Kartu --}}
                    <div class="flex items-center justify-end gap-2 pt-3.5 mt-3.5 border-t border-[#F0F1F4]">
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
