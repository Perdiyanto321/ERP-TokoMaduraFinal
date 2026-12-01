<x-app-layout
    :judul="'Proses Retur — ' . $penjualan->nomor_struk"
    subjudul="Tentukan jumlah dan kondisi barang yang dikembalikan pelanggan."
>
    @php
        $itemsPayload = $penjualan->detail->map(function ($d) use ($sudahDireturMap) {
            $sudah = (int) ($sudahDireturMap[$d->id] ?? 0);
            $sisa = max(0, (int) $d->qty - $sudah);
            return [
                'id' => $d->id,
                'nama' => $d->produk?->nama ?? 'Produk',
                'satuan' => $d->produk?->satuan ?? 'pcs',
                'harga_jual' => (float) $d->harga_jual,
                'qty_beli' => (int) $d->qty,
                'sisa' => $sisa,
                'qty_retur' => (int) old("retur.{$d->id}.qty", 0),
                'kondisi' => old("retur.{$d->id}.kondisi", 'layak_jual'),
            ];
        })->values();
    @endphp

    <div
        x-data="{
            items: {{ Js::from($itemsPayload) }},
            alasan: @js((string) old('alasan', '')),
            pesanError: '',
            ubahQty(idx, delta) {
                const it = this.items[idx];
                const baru = (Number(it.qty_retur) || 0) + delta;
                if (baru >= 0 && baru <= it.sisa) {
                    it.qty_retur = baru;
                }
            },
            get totalQtyRetur() {
                return this.items.reduce((sum, it) => sum + (Number(it.qty_retur) || 0), 0);
            },
            get estimasiRefund() {
                return this.items.reduce((sum, it) => sum + ((Number(it.qty_retur) || 0) * it.harga_jual), 0);
            },
            rp(n) {
                return 'Rp' + Number(n || 0).toLocaleString('id-ID');
            },
            kirimRetur(event) {
                if (this.totalQtyRetur <= 0) {
                    this.pesanError = 'Masukkan minimal 1 barang yang akan diretur.';
                    return;
                }
                if ((this.alasan || '').trim().length < 5) {
                    this.pesanError = 'Alasan retur pelanggan wajib diisi (minimal 5 karakter).';
                    return;
                }
                this.pesanError = '';
                event.target.submit();
            }
        }"
    >
        <form method="POST" action="{{ route('retur.simpan', $penjualan) }}" @submit.prevent="kirimRetur($event)" novalidate>
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                {{-- Kolom Kiri (8 Kolom): Tabel Item Retur --}}
                <div class="lg:col-span-8 rounded-[16px] border border-[#E6E8EC] bg-white overflow-hidden">
                    <div class="p-4 border-b border-[#F0F1F4] flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-[15.5px] font-bold text-[#181B1E]">Rincian Barang Struk {{ $penjualan->nomor_struk }}</h2>
                            <p class="text-[12px] text-[#6B7280]">
                                Transaksi {{ $penjualan->tanggal->format('d M Y, H:i') }} &bull; Metode: <strong class="uppercase">{{ $penjualan->metode_bayar }}</strong>
                            </p>
                        </div>
                        <a href="{{ route('retur.index') }}" class="btn-sekunder h-[34px] px-3 text-[12px]">&larr; Batal</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-[13px]">
                            <thead>
                                <tr class="border-b border-[#E6E8EC] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                    <th class="py-3 pl-4 pr-3">Produk</th>
                                    <th class="py-3 px-3 text-right">Harga</th>
                                    <th class="py-3 px-3 text-center">Sisa Bisa Retur</th>
                                    <th class="py-3 px-3 text-center">Qty Retur</th>
                                    <th class="py-3 pl-3 pr-4">Kondisi Barang</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F0F1F4]">
                                <template x-for="(item, idx) in items" :key="item.id">
                                    <tr class="hover:bg-[#F9FAFB]">
                                        <td class="py-3 pl-4 pr-3 font-semibold text-[#181B1E]" x-text="item.nama"></td>
                                        <td class="py-3 px-3 text-right text-[#6B7280] angka" x-text="rp(item.harga_jual)"></td>
                                        <td class="py-3 px-3 text-center font-bold angka">
                                            <span x-text="`${item.sisa} ${item.satuan}`"></span>
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            <template x-if="item.sisa > 0">
                                                <div class="inline-flex items-center gap-1">
                                                    <button type="button" @click="ubahQty(idx, -1)" class="h-7 w-7 rounded-[6px] border border-[#E6E8EC] bg-white hover:bg-[#F3F4F6] font-bold cursor-pointer">-</button>
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        :max="item.sisa"
                                                        :name="`retur[${item.id}][qty]`"
                                                        x-model.number="item.qty_retur"
                                                        class="input-kontrol h-7 w-14 text-center px-1 text-[13px] font-bold angka"
                                                    >
                                                    <button type="button" @click="ubahQty(idx, 1)" class="h-7 w-7 rounded-[6px] border border-[#E6E8EC] bg-white hover:bg-[#F3F4F6] font-bold cursor-pointer">+</button>
                                                </div>
                                            </template>
                                            <template x-if="item.sisa <= 0">
                                                <span class="text-[11.5px] text-[#9CA3AF]">Habis diretur</span>
                                            </template>
                                        </td>
                                        <td class="py-3 pl-3 pr-4">
                                            <select
                                                :name="`retur[${item.id}][kondisi]`"
                                                x-model="item.kondisi"
                                                :disabled="item.sisa <= 0"
                                                class="input-kontrol h-[34px] py-0 text-[12px]"
                                            >
                                                <option value="layak_jual">Layak Jual (+Stok)</option>
                                                <option value="rusak">Rusak (Tidak +Stok)</option>
                                            </select>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Kolom Kanan (4 Kolom): Ringkasan Refund & Alasan Retur --}}
                <div class="lg:col-span-4 rounded-[16px] border border-[#E6E8EC] bg-white p-4 space-y-4">
                    <div class="border-b border-[#F0F1F4] pb-3">
                        <h2 class="text-[15px] font-bold text-[#181B1E]">Ringkasan Pengembalian</h2>
                        <p class="text-[12px] text-[#6B7280]">Kalkulasi otomatis nilai refund dan stok kembali</p>
                    </div>

                    <div class="rounded-[12px] bg-[#1F2428] p-4 text-white space-y-2">
                        <div class="flex justify-between text-[12px] text-[#9CA3AF]">
                            <span>Total Barang Diretur</span>
                            <span class="font-bold text-white angka" x-text="`${totalQtyRetur} unit`"></span>
                        </div>
                        <div class="pt-2 border-t border-white/10 flex items-baseline justify-between">
                            <span class="text-[12px] text-[#D1D5DB]">Estimasi Nilai Refund</span>
                            <span class="text-[20px] font-extrabold text-[#4ADE80] angka" x-text="rp(estimasiRefund)"></span>
                        </div>
                    </div>

                    <div>
                        <label for="alasan_retur" class="block text-[12px] font-medium text-[#374151] mb-1">
                            Alasan Retur Pelanggan <span class="text-[#B03A2E]">*</span>
                        </label>
                        <textarea
                            id="alasan_retur"
                            name="alasan"
                            rows="3"
                            x-model="alasan"
                            placeholder="Misal: Kemasan penyok atau salah ukuran barang"
                            class="input-kontrol text-[13px]"
                        ></textarea>
                    </div>

                    <template x-if="pesanError">
                        <div class="rounded-[9px] border border-red-200 bg-red-50 px-3 py-2 text-[12px] font-medium text-[#B03A2E]" x-text="pesanError"></div>
                    </template>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#F0F1F4]">
                        <a href="{{ route('retur.index') }}" class="btn-sekunder h-[38px] px-4 text-[13px]">Batal</a>
                        <button type="submit" class="btn-primer h-[38px] px-5 text-[13px] font-semibold">
                            Simpan Dokumen Retur
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
