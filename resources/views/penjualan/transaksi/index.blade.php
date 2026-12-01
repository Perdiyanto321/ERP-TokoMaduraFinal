<x-app-layout
    judul="Riwayat Penjualan"
    subjudul="Pantau seluruh struk transaksi kasir, metode pembayaran, dan status pembatalan."
>
    @php
        $totalTrxSelesai = \App\Models\Penjualan::where('status', 'selesai')->count();
        $omzetHariIni = (float) \App\Models\Penjualan::where('status', 'selesai')->whereDate('tanggal', today())->sum('total');
        $trxHariIni = \App\Models\Penjualan::where('status', 'selesai')->whereDate('tanggal', today())->count();
        $totalTrxBatal = \App\Models\Penjualan::where('status', 'batal')->count();
    @endphp

    <div class="space-y-4">
        {{-- 3 Kartu Ringkasan KPI (Putih Default, Hitam #1F2428 Saat Hover) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Omzet Penjualan Hari Ini</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ \App\Support\Rupiah::format($omzetHariIni) }}</p>
                    <span class="text-[11.5px] font-semibold text-[#16A34A] group-hover:text-[#4ADE80] angka">{{ $trxHariIni }} struk</span>
                </div>
            </div>

            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Total Transaksi Selesai</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ number_format($totalTrxSelesai, 0, ',', '.') }} <span class="text-[13px] font-medium">transaksi</span></p>
                    <a href="{{ route('retur.index') }}" class="text-[11.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] hover:underline">Kelola retur &rarr;</a>
                </div>
            </div>

            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Transaksi Dibatalkan</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ $totalTrxBatal }} <span class="text-[13px] font-medium">struk</span></p>
                    <span class="text-[11.5px] text-[#9CA3AF]">Stok otomatis kembali</span>
                </div>
            </div>
        </div>

        {{-- Bilah Filter Satu Baris Sejajar Presisi --}}
        <div class="rounded-[16px] bg-white border border-[#E6E8EC] p-3">
            <div class="flex flex-wrap xl:flex-nowrap items-center justify-between gap-2.5">
                <form method="GET" action="{{ route('penjualan.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 flex-1 min-w-0">
                    <div class="relative w-full sm:w-56 shrink-0">
                        <svg class="w-4 h-4 text-[#9CA3AF] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            name="cari"
                            value="{{ request('cari') }}"
                            placeholder="Nomor struk (TRX-...)..."
                            style="padding-left: 2.25rem;"
                            class="input-kontrol h-[38px] text-[13px] font-mono"
                        >
                    </div>

                    <div class="w-full sm:w-44 shrink-0">
                        <select name="metode" aria-label="Metode Pembayaran" class="input-kontrol h-[38px] py-0 text-[13px]">
                            <option value="">Semua Metode</option>
                            <option value="tunai" @selected(request('metode') === 'tunai')>Tunai</option>
                            <option value="transfer" @selected(request('metode') === 'transfer')>Transfer / QRIS</option>
                            <option value="kasbon" @selected(request('metode') === 'kasbon')>Kasbon</option>
                        </select>
                    </div>

                    <div class="w-full sm:w-40 shrink-0">
                        <input
                            type="date"
                            name="tanggal"
                            value="{{ request('tanggal') }}"
                            aria-label="Tanggal Transaksi"
                            class="input-kontrol h-[38px] text-[13px]"
                        >
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="submit" class="btn-sekunder h-[38px] px-3.5 text-[12.5px] font-semibold text-[#181B1E]">
                            Filter
                        </button>
                        @if (request()->hasAny(['cari', 'metode', 'tanggal']))
                            <a href="{{ route('penjualan.index') }}" class="h-[38px] inline-flex items-center justify-center rounded-[8px] px-2.5 text-[12.5px] font-medium text-[#6B7280] hover:text-[#181B1E] hover:bg-[#F3F4F6] transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <a
                    href="{{ route('kasir.index') }}"
                    class="h-[38px] inline-flex items-center gap-2 rounded-[9px] bg-[#1F2428] hover:bg-[#111417] px-3.5 text-[12.5px] font-semibold text-white shadow-2xs transition whitespace-nowrap shrink-0"
                >
                    <svg class="w-4 h-4 stroke-[2.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Buka Kasir (POS)</span>
                </a>
            </div>
        </div>

        {{-- Tabel Daftar Penjualan --}}
        <div class="rounded-[16px] bg-white border border-[#E6E8EC] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E6E8EC] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">
                            <th class="py-3 pl-4 pr-3 whitespace-nowrap">Nomor Struk</th>
                            <th class="py-3 px-3 whitespace-nowrap">Waktu Transaksi</th>
                            <th class="py-3 px-3 whitespace-nowrap">Kasir</th>
                            <th class="py-3 px-3 whitespace-nowrap">Metode Bayar</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Item</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Total Tagihan</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Status</th>
                            <th class="py-3 pl-3 pr-4 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F0F1F4] text-[13.5px]">
                        @forelse ($daftarPenjualan as $pj)
                            <tr class="hover:bg-[#F9FAFB] transition">
                                <td class="py-3 pl-4 pr-3 font-mono text-[13px] font-bold text-[#181B1E] whitespace-nowrap">
                                    <a href="{{ route('penjualan.detail', $pj) }}" class="hover:underline">
                                        {{ $pj->nomor_struk }}
                                    </a>
                                </td>
                                <td class="py-3 px-3 text-[13px] text-[#6B7280] whitespace-nowrap">
                                    {{ $pj->tanggal->format('d M Y, H:i') }}
                                </td>
                                <td class="py-3 px-3 text-[13px] font-medium text-[#374151] whitespace-nowrap">
                                    {{ $pj->kasir?->karyawan?->nama ?? $pj->kasir?->username ?? '-' }}
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-block rounded-full bg-[#F3F4F6] px-2.5 py-0.5 text-[12px] font-semibold text-[#374151] uppercase">
                                        {{ $pj->metode_bayar === 'transfer' ? 'QRIS / Transfer' : $pj->metode_bayar }}
                                    </span>
                                    @if ($pj->pelanggan)
                                        <span class="block text-[11px] text-[#6B7280] mt-0.5">{{ $pj->pelanggan->nama }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center text-[13px] text-[#4B5563] angka whitespace-nowrap">
                                    {{ $pj->detail_count }} item
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-[#181B1E] angka whitespace-nowrap">
                                    {{ \App\Support\Rupiah::format($pj->total) }}
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if ($pj->status === 'selesai')
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11.5px] font-semibold text-[#16A34A]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#16A34A]"></span>
                                            Selesai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-0.5 text-[11.5px] font-semibold text-[#B03A2E]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#B03A2E]"></span>
                                            {{ ucfirst($pj->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 pr-4 text-right whitespace-nowrap">
                                    <a href="{{ route('penjualan.detail', $pj) }}"
                                       class="inline-flex items-center gap-1.5 rounded-[7px] bg-[#1F2428] hover:bg-[#111417] px-3 py-1.5 text-[12px] font-medium text-white transition">
                                        Struk & Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-[13.5px] text-[#9CA3AF]">
                                    Belum ada transaksi penjualan yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $daftarPenjualan->links() }}</div>
    </div>
</x-app-layout>
