<x-app-layout
    judul="Retur Penjualan (D-10)"
    subjudul="Proses pengembalian barang pelanggan maksimal 10 hari setelah transaksi dan pantau riwayat refund."
>
    @php
        $totalDokumenRetur = \App\Models\ReturPenjualan::count();
        $totalNilaiRefund = (float) \App\Models\ReturPenjualan::sum('nilai_refund');
        $jumlahEligibel = $transaksiEligibel->count();
    @endphp

    <div
        x-data="{
            cariStruk: ''
        }"
        class="space-y-4"
    >
        {{-- 3 Kartu Ringkasan KPI --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Struk Eligibel Retur (H+10)</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ $jumlahEligibel }} <span class="text-[13px] font-medium">struk</span></p>
                    <span class="text-[11.5px] text-[#9CA3AF]">Siap diproses retur</span>
                </div>
            </div>

            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Total Dokumen Retur</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ $totalDokumenRetur }} <span class="text-[13px] font-medium">dokumen</span></p>
                    <span class="text-[11.5px] text-[#9CA3AF]">Tercatat di sistem</span>
                </div>
            </div>

            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Total Akumulasi Refund</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ \App\Support\Rupiah::format($totalNilaiRefund) }}</p>
                    <span class="text-[11.5px] text-[#9CA3AF]">Nilai pengembalian</span>
                </div>
            </div>
        </div>

        {{-- Grid Utama: Pilih Struk Eligibel (5 Kolom) + Riwayat Dokumen Retur (7 Kolom) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- Kolom Kiri (5 Kolom): Daftar Transaksi Maks. H+10 --}}
            <div class="lg:col-span-5 rounded-[16px] border border-[#E6E8EC] bg-white p-4 space-y-3">
                <div class="border-b border-[#F0F1F4] pb-3">
                    <h2 class="text-[15.5px] font-bold text-[#181B1E]">Buat Retur Baru (Maks. H+10)</h2>
                    <p class="text-[12px] text-[#6B7280] mt-0.5">Pilih struk transaksi 10 hari terakhir untuk mengembalikan barang.</p>
                </div>

                {{-- Pencarian Cepat Struk --}}
                <div class="relative">
                    <svg class="w-4 h-4 text-[#9CA3AF] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        type="text"
                        x-model="cariStruk"
                        placeholder="Cari nomor struk atau nama pelanggan..."
                        style="padding-left: 2.25rem;"
                        class="input-kontrol h-[38px] text-[13px]"
                    >
                </div>

                <div class="space-y-2 max-h-[420px] overflow-y-auto tanpa-scrollbar pr-0.5">
                    @forelse ($transaksiEligibel as $trx)
                        @php
                            $teksCari = strtolower($trx->nomor_struk . ' ' . ($trx->pelanggan?->nama ?? 'umum'));
                        @endphp
                        <a
                            href="{{ route('retur.tambah', $trx) }}"
                            x-show="!cariStruk.trim() || {{ Js::from($teksCari) }}.includes(cariStruk.trim().toLowerCase())"
                            class="group block rounded-[12px] border border-[#E6E8EC] bg-[#FAFAFB] hover:bg-white hover:border-[#1F2428] p-3 transition"
                        >
                            <div class="flex items-center justify-between text-[13px]">
                                <span class="font-mono font-bold text-[#181B1E]">{{ $trx->nomor_struk }}</span>
                                <span class="font-bold text-[#181B1E] angka">{{ \App\Support\Rupiah::format($trx->total) }}</span>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between text-[11.5px] text-[#6B7280]">
                                <span>
                                    {{ $trx->tanggal->format('d M Y, H:i') }} &bull;
                                    <span class="uppercase font-medium">{{ $trx->metode_bayar }}</span>
                                    @if ($trx->pelanggan)
                                        ({{ $trx->pelanggan->nama }})
                                    @endif
                                </span>
                                <span class="font-semibold text-[#181B1E] group-hover:translate-x-0.5 transition-transform">Retur &rarr;</span>
                            </div>
                        </a>
                    @empty
                        <div class="py-10 text-center text-[13px] text-[#9CA3AF]">
                            Tidak ada transaksi selesai dalam 10 hari terakhir.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Kolom Kanan (7 Kolom): Riwayat Dokumen Retur --}}
            <div class="lg:col-span-7 rounded-[16px] border border-[#E6E8EC] bg-white overflow-hidden">
                <div class="p-4 border-b border-[#F0F1F4]">
                    <h2 class="text-[15.5px] font-bold text-[#181B1E]">Riwayat Dokumen Retur</h2>
                    <p class="text-[12px] text-[#6B7280]">Daftar pengembalian barang yang telah diproses</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E6E8EC] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                <th class="py-3 pl-4 pr-3 whitespace-nowrap">Nomor Retur</th>
                                <th class="py-3 px-3 whitespace-nowrap">Struk Asal</th>
                                <th class="py-3 px-3 whitespace-nowrap">Tanggal</th>
                                <th class="py-3 px-3 text-center whitespace-nowrap">Status</th>
                                <th class="py-3 pl-3 pr-4 text-right whitespace-nowrap">Nilai Refund</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F0F1F4] text-[13.5px]">
                            @forelse ($daftarRetur as $r)
                                <tr class="hover:bg-[#F9FAFB] transition">
                                    <td class="py-3 pl-4 pr-3 font-mono text-[13px] font-bold text-[#181B1E] whitespace-nowrap">
                                        {{ $r->nomor }}
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[13px] whitespace-nowrap">
                                        @if ($r->penjualan)
                                            <a href="{{ route('penjualan.detail', $r->penjualan) }}" class="text-[#181B1E] hover:underline">
                                                {{ $r->penjualan->nomor_struk }}
                                            </a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-[13px] text-[#6B7280] whitespace-nowrap">
                                        {{ $r->tanggal->format('d M Y, H:i') }}
                                    </td>
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11.5px] font-semibold text-[#16A34A] capitalize">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#16A34A]"></span>
                                            {{ str_replace('_', ' ', $r->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3 pl-3 pr-4 text-right font-bold text-[#181B1E] angka whitespace-nowrap">
                                        {{ \App\Support\Rupiah::format($r->nilai_refund) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-[13.5px] text-[#9CA3AF]">
                                        Belum ada dokumen retur penjualan yang tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>{{ $daftarRetur->links() }}</div>
    </div>
</x-app-layout>
