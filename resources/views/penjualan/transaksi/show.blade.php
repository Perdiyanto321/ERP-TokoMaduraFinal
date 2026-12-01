<x-app-layout
    :judul="'Detail Transaksi ' . $penjualan->nomor_struk"
    subjudul="Pratinjau struk thermal 58mm/80mm, rincian barang terjual, dan opsi retur atau pembatalan."
>
    <style id="dynamic-print-style">
        #area-struk {
            width: 80mm;
            max-width: 100%;
            box-sizing: border-box;
        }

        @media print {
            @page {
                margin: 0;
                size: 80mm auto;
            }

            body * {
                visibility: hidden !important;
            }

            #area-struk,
            #area-struk * {
                visibility: visible !important;
            }

            #area-struk {
                position: fixed !important;
                left: 0 !important;
                top: 0 !important;
                width: 80mm !important;
                max-width: 80mm !important;
                margin: 0 !important;
                padding: 3mm !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                color: #000 !important;
                background: #fff !important;
            }
        }
    </style>

    <div
        x-data="{
            ukuranKertas: '80mm',
            modalBatal: false,
            alasanBatal: '',
            errorAlasan: '',
            ubahUkuran(val) {
                this.ukuranKertas = val;
                const styleTag = document.getElementById('dynamic-print-style');
                if (styleTag) {
                    styleTag.innerHTML = `
                        #area-struk { width: ${val}; max-width: 100%; box-sizing: border-box; }
                        @media print {
                            @page { margin: 0; size: ${val} auto; }
                            body * { visibility: hidden !important; }
                            #area-struk, #area-struk * { visibility: visible !important; }
                            #area-struk {
                                position: fixed !important; left: 0 !important; top: 0 !important;
                                width: ${val} !important; max-width: ${val} !important;
                                margin: 0 !important; padding: 3mm !important;
                                border: none !important; border-radius: 0 !important;
                                box-shadow: none !important; color: #000 !important; background: #fff !important;
                            }
                        }
                    `;
                }
            },
            kirimBatal(event) {
                if ((this.alasanBatal || '').trim().length < 5) {
                    this.errorAlasan = 'Alasan pembatalan minimal 5 karakter.';
                    return;
                }
                this.errorAlasan = '';
                event.target.submit();
            }
        }"
        @keydown.escape.window="modalBatal = false"
        class="space-y-4"
    >
        {{-- Bilah Aksi Atas --}}
        <div class="no-print rounded-[16px] bg-white border border-[#E6E8EC] p-3 flex flex-wrap items-center justify-between gap-2.5">
            <a href="{{ route('penjualan.index') }}" class="btn-sekunder h-[38px] px-3.5 text-[13px]">
                &larr; Kembali ke Riwayat
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <select
                    x-model="ukuranKertas"
                    @change="ubahUkuran($event.target.value)"
                    aria-label="Pilih ukuran kertas struk"
                    class="input-kontrol h-[38px] py-0 text-[13px] w-36"
                >
                    <option value="80mm">Kertas 80 mm</option>
                    <option value="58mm">Kertas 58 mm</option>
                </select>

                <button
                    type="button"
                    onclick="window.print()"
                    class="h-[38px] inline-flex items-center gap-2 rounded-[9px] bg-[#1F2428] hover:bg-[#111417] px-4 text-[13px] font-semibold text-white transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>{{ $penjualan->status === 'batal' ? 'Cetak Bukti Batal' : 'Cetak Struk' }}</span>
                </button>

                @if ($bisaDiretur)
                    <a href="{{ route('retur.tambah', $penjualan) }}" class="btn-sekunder h-[38px] px-3.5 text-[13px] font-semibold">
                        Proses Retur (D-10)
                    </a>
                @endif

                @if ($penjualan->status === 'selesai' && auth()->user()->hasRole('admin'))
                    <button
                        type="button"
                        @click="modalBatal = true"
                        class="h-[38px] inline-flex items-center justify-center rounded-[8px] border border-[#B03A2E]/30 bg-red-50 hover:bg-[#B03A2E] text-[#B03A2E] hover:text-white px-3.5 text-[13px] font-semibold transition cursor-pointer"
                    >
                        Batalkan Transaksi
                    </button>
                @endif
            </div>
        </div>

        {{-- Grid Utama: Ringkasan Transaksi (Kiri) + Pratinjau Struk Thermal (Kanan) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Panel Kiri (7 Kolom): Informasi & Rincian Barang --}}
            <div class="no-print lg:col-span-7 space-y-4">
                <div class="rounded-[16px] border border-[#E6E8EC] bg-white p-5">
                    <div class="flex items-center justify-between border-b border-[#F0F1F4] pb-3 mb-4">
                        <div>
                            <h2 class="text-[15.5px] font-bold text-[#181B1E]">Informasi Transaksi</h2>
                            <p class="text-[12px] text-[#6B7280]">Ringkasan kasir, metode pembayaran, dan rincian item</p>
                        </div>
                        @if ($penjualan->status === 'selesai')
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[12px] font-semibold text-[#16A34A]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#16A34A]"></span>
                                Selesai
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-[12px] font-semibold text-[#B03A2E]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#B03A2E]"></span>
                                Dibatalkan
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-[13px] mb-5">
                        <div class="rounded-[10px] bg-[#FAFAFB] border border-[#E6E8EC] p-3">
                            <span class="block text-[11px] text-[#6B7280]">Nomor Struk</span>
                            <span class="mt-0.5 block font-mono font-bold text-[#181B1E]">{{ $penjualan->nomor_struk }}</span>
                        </div>
                        <div class="rounded-[10px] bg-[#FAFAFB] border border-[#E6E8EC] p-3">
                            <span class="block text-[11px] text-[#6B7280]">Waktu</span>
                            <span class="mt-0.5 block font-semibold text-[#181B1E]">{{ $penjualan->tanggal->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="rounded-[10px] bg-[#FAFAFB] border border-[#E6E8EC] p-3">
                            <span class="block text-[11px] text-[#6B7280]">Kasir</span>
                            <span class="mt-0.5 block font-semibold text-[#181B1E] truncate">{{ $penjualan->kasir?->karyawan?->nama ?? $penjualan->kasir?->username }}</span>
                        </div>
                        <div class="rounded-[10px] bg-[#FAFAFB] border border-[#E6E8EC] p-3">
                            <span class="block text-[11px] text-[#6B7280]">Pembayaran</span>
                            <span class="mt-0.5 block font-bold uppercase text-[#181B1E]">{{ $penjualan->metode_bayar }}</span>
                        </div>
                    </div>

                    @if ($penjualan->status === 'batal' && $penjualan->alasan_batal)
                        <div class="mb-4 rounded-[10px] border border-red-200 bg-red-50 px-3.5 py-2.5 text-[12.5px] text-[#B03A2E]">
                            <strong>Alasan Pembatalan:</strong> {{ $penjualan->alasan_batal }}
                        </div>
                    @endif

                    {{-- Tabel Rincian Item --}}
                    <div class="overflow-x-auto border border-[#E6E8EC] rounded-[12px]">
                        <table class="w-full text-left border-collapse text-[13px]">
                            <thead>
                                <tr class="bg-[#FAFAFB] border-b border-[#E6E8EC] text-[11px] font-semibold uppercase text-[#6B7280]">
                                    <th class="py-2.5 px-3">Produk</th>
                                    <th class="py-2.5 px-3 text-right">Harga</th>
                                    <th class="py-2.5 px-3 text-center">Qty</th>
                                    <th class="py-2.5 px-3 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F0F1F4]">
                                @foreach ($penjualan->detail as $d)
                                    <tr>
                                        <td class="py-2.5 px-3 font-medium text-[#181B1E]">{{ $d->produk?->nama }}</td>
                                        <td class="py-2.5 px-3 text-right text-[#6B7280] angka">{{ \App\Support\Rupiah::format($d->harga_jual) }}</td>
                                        <td class="py-2.5 px-3 text-center font-semibold angka">{{ $d->qty }} {{ $d->produk?->satuan }}</td>
                                        <td class="py-2.5 px-3 text-right font-bold text-[#181B1E] angka">{{ \App\Support\Rupiah::format($d->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Panel Kanan (5 Kolom): Pratinjau Struk Thermal Siap Cetak --}}
            <div class="lg:col-span-5 flex flex-col items-center">
                <p class="no-print text-[11.5px] font-medium text-[#6B7280] mb-2">
                    Pratinjau Cetak Thermal (<span x-text="ukuranKertas"></span>)
                </p>

                <div id="area-struk" class="rounded-[14px] border border-[#E6E8EC] bg-white p-5 font-mono text-[12.5px] shadow-2xs">
                    <div class="text-center border-b border-dashed border-[#D1D5DB] pb-3 mb-3">
                        <p class="text-[15px] font-bold uppercase">{{ config('toko.nama', 'Toko Madura') }}</p>
                        <p class="text-[11px] text-[#6B7280]">Struk Bukti Pembayaran</p>
                    </div>

                    <div class="space-y-1 text-[11.5px] border-b border-dashed border-[#D1D5DB] pb-3 mb-3">
                        <div class="flex justify-between"><span>No. Struk:</span><span class="font-bold">{{ $penjualan->nomor_struk }}</span></div>
                        <div class="flex justify-between"><span>Tanggal:</span><span>{{ $penjualan->tanggal->format('d/m/Y H:i') }}</span></div>
                        <div class="flex justify-between"><span>Kasir:</span><span>{{ $penjualan->kasir?->karyawan?->nama ?? $penjualan->kasir?->username }}</span></div>
                        <div class="flex justify-between"><span>Metode:</span><span class="uppercase font-semibold">{{ $penjualan->metode_bayar }}</span></div>
                        @if ($penjualan->pelanggan)
                            <div class="flex justify-between"><span>Pelanggan:</span><span>{{ $penjualan->pelanggan->nama }}</span></div>
                        @endif
                        <div class="flex justify-between"><span>Status:</span><span class="uppercase font-bold">{{ $penjualan->status }}</span></div>

                        @if ($penjualan->status === 'batal')
                            <div class="my-2.5 border-2 border-red-600 rounded p-2 text-center text-red-600">
                                <p class="text-[13px] font-bold uppercase">TRANSAKSI DIBATALKAN</p>
                                @if ($penjualan->alasan_batal)
                                    <p class="text-[10.5px] mt-1">Alasan: {{ $penjualan->alasan_batal }}</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="space-y-2 border-b border-dashed border-[#D1D5DB] pb-3 mb-3">
                        @foreach ($penjualan->detail as $d)
                            <div>
                                <p class="font-semibold">{{ $d->produk?->nama }}</p>
                                <div class="flex justify-between text-[11.5px] text-[#4B5563]">
                                    <span>{{ $d->qty }} {{ $d->produk?->satuan }} x {{ \App\Support\Rupiah::format($d->harga_jual) }}</span>
                                    <span class="font-semibold text-[#181B1E]">{{ \App\Support\Rupiah::format($d->subtotal) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-1 text-[12px]">
                        <div class="flex justify-between"><span>Subtotal</span><span>{{ \App\Support\Rupiah::format($penjualan->subtotal) }}</span></div>
                        @if ($penjualan->diskon > 0)
                            <div class="flex justify-between"><span>Diskon</span><span>-{{ \App\Support\Rupiah::format($penjualan->diskon) }}</span></div>
                        @endif
                        <div class="flex justify-between text-[14px] font-bold pt-1 border-t border-[#E6E8EC]">
                            <span>TOTAL</span>
                            <span>{{ \App\Support\Rupiah::format($penjualan->total) }}</span>
                        </div>

                        @if ($penjualan->status === 'selesai' && $penjualan->metode_bayar === 'tunai')
                            <div class="flex justify-between text-[11.5px]">
                                <span>Tunai</span>
                                <span>{{ \App\Support\Rupiah::format($penjualan->jumlah_dibayar) }}</span>
                            </div>
                            <div class="flex justify-between text-[11.5px]">
                                <span>Kembalian</span>
                                <span>{{ \App\Support\Rupiah::format($penjualan->kembalian) }}</span>
                            </div>
                        @endif
                    </div>

                    <p class="mt-4 text-center text-[11px] {{ $penjualan->status === 'batal' ? 'font-bold text-red-600' : 'text-[#6B7280]' }}">
                        {{ $penjualan->status === 'batal' ? 'TRANSAKSI INI TELAH DIBATALKAN' : 'Terima kasih telah berbelanja.' }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Modal Konfirmasi Pembatalan Transaksi --}}
        <div
            x-show="modalBatal"
            x-cloak
            class="no-print fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div @click="modalBatal = false" class="fixed inset-0 bg-[#181B1E]/45 backdrop-blur-[1px]"></div>

            <div class="relative z-10 w-full max-w-md rounded-[16px] border border-[#E6E8EC] bg-white p-5 shadow-xl">
                <h3 class="text-[16px] font-bold text-[#181B1E]">Batalkan Transaksi Penjualan</h3>
                <p class="mt-1 text-[13px] text-[#6B7280]">
                    Stok seluruh barang pada struk <strong>{{ $penjualan->nomor_struk }}</strong> akan otomatis dikembalikan ke gudang.
                </p>

                <form method="POST" action="{{ route('penjualan.batalkan', $penjualan) }}" @submit.prevent="kirimBatal($event)" class="mt-4 space-y-3" novalidate>
                    @csrf
                    <div>
                        <label for="alasan_batal" class="block text-[12px] font-medium text-[#374151] mb-1">
                            Alasan Pembatalan <span class="text-[#B03A2E]">*</span>
                        </label>
                        <textarea
                            id="alasan_batal"
                            name="alasan"
                            rows="2"
                            x-model="alasanBatal"
                            placeholder="Misal: Salah input metode pembayaran atau pelanggan batal beli"
                            class="input-kontrol text-[13px]"
                        ></textarea>
                        <p x-show="errorAlasan" x-cloak x-text="errorAlasan" class="mt-1 text-[11.5px] font-medium text-[#B03A2E]"></p>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-[#F0F1F4]">
                        <button type="button" @click="modalBatal = false" class="btn-sekunder h-[38px] px-4 text-[13px]">Tutup</button>
                        <button type="submit" class="h-[38px] rounded-[8px] bg-[#B03A2E] hover:bg-[#922B21] px-4 text-[13px] font-semibold text-white cursor-pointer">
                            Konfirmasi Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
