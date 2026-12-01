<x-app-layout
    judul="Piutang Kasbon Pelanggan"
    subjudul="Kelola tagihan kasbon aktif, pelunasan tunai atau QRIS Midtrans, dan pengingat WhatsApp."
>
    @php
        $totalPiutangAktif = (float) $piutangAktif->sum('sisa');
        $jumlahFakturAktif = $piutangAktif->count();
        $totalLimitSemua = (float) $daftarPelanggan->sum('batas_kasbon');
        $sisaLimitSemua = max(0, $totalLimitSemua - $totalPiutangAktif);
    @endphp

    <div
        x-data="{
            cariPiutang: '',
            namaPlg: '',
            noHpPlg: '',
            batasPlg: 500000,
            errorPlg: '',

            // State Modal QRIS Pelunasan Kasbon
            modalQrisKasbon: false,
            qrisPiutangId: null,
            qrisNamaPlg: '',
            qrisOrderId: '',
            qrisUrl: '',
            qrisNominal: 0,
            timerKasbon: null,

            rp(n) {
                return 'Rp' + Number(n || 0).toLocaleString('id-ID');
            },

            kirimPelanggan(event) {
                if ((this.namaPlg || '').trim().length < 2) {
                    this.errorPlg = 'Nama pelanggan minimal 2 karakter.';
                    return;
                }
                if (Number(this.batasPlg) < 0) {
                    this.errorPlg = 'Batas limit kasbon tidak boleh negatif.';
                    return;
                }
                this.errorPlg = '';
                event.target.submit();
            },

            async bayarDenganQris(piutangId, namaPelanggan, inputId) {
                const el = document.getElementById(inputId);
                const nominal = el ? Number(el.value) : 0;
                if (nominal < 100) return;

                const res = await fetch(`/kasbon/${piutangId}/qris/buat`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ jumlah: nominal })
                });
                const data = await res.json();
                if (!res.ok || !data.sukses) return;

                this.qrisPiutangId = piutangId;
                this.qrisNamaPlg = namaPelanggan;
                this.qrisOrderId = data.order_id;
                this.qrisUrl = data.qr_url;
                this.qrisNominal = data.nominal;
                this.modalQrisKasbon = true;

                this.hentikanPollingKasbon();
                this.timerKasbon = setInterval(() => this.cekStatusQrisKasbon(false), 3000);
            },

            hentikanPollingKasbon() {
                if (this.timerKasbon) {
                    clearInterval(this.timerKasbon);
                    this.timerKasbon = null;
                }
            },

            tutupModalQrisKasbon() {
                this.hentikanPollingKasbon();
                this.modalQrisKasbon = false;
            },

            async cekStatusQrisKasbon(simulasikan = false) {
                if (!this.qrisPiutangId || !this.qrisOrderId) return;
                const res = await fetch(`/kasbon/${this.qrisPiutangId}/qris/cek`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({
                        order_id: this.qrisOrderId,
                        simulasikan_lunas: simulasikan
                    })
                });
                const hasil = await res.json();
                if (hasil.lunas) {
                    this.hentikanPollingKasbon();
                    this.modalQrisKasbon = false;
                    const form = document.getElementById(`form-qris-submit-${this.qrisPiutangId}`);
                    if (form) {
                        form.querySelector('input[name=jumlah]').value = this.qrisNominal;
                        form.submit();
                    }
                }
            }
        }"
        class="space-y-4"
    >
        {{-- 3 Kartu Ringkasan KPI --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Total Piutang Kasbon Aktif</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ \App\Support\Rupiah::format($totalPiutangAktif) }}</p>
                    <span class="text-[11.5px] font-semibold text-[#B56A1C] group-hover:text-amber-300 angka">{{ $jumlahFakturAktif }} tagihan</span>
                </div>
            </div>

            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Pelanggan Terdaftar</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ $daftarPelanggan->count() }} <span class="text-[13px] font-medium">pelanggan</span></p>
                    <span class="text-[11.5px] text-[#9CA3AF]">Limit kredit aktif</span>
                </div>
            </div>

            <div class="group rounded-[16px] bg-white hover:bg-[#1F2428] border border-[#E6E8EC] hover:border-[#1F2428] p-4 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm">
                <p class="text-[12.5px] font-medium text-[#6B7280] group-hover:text-[#D1D5DB] transition-colors">Sisa Plafon Kredit Tersedia</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <p class="text-[22px] font-bold text-[#181B1E] group-hover:text-white angka transition-colors">{{ \App\Support\Rupiah::format($sisaLimitSemua) }}</p>
                    <span class="text-[11.5px] text-[#16A34A] group-hover:text-[#4ADE80]">Siap transaksi</span>
                </div>
            </div>
        </div>

        {{-- Grid Utama: Tabel Tagihan Aktif (8 Kolom) + Pelanggan & Limit Kredit (4 Kolom) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- Kolom Kiri (8 Kolom): Daftar Tagihan Kasbon Belum Lunas --}}
            <div class="lg:col-span-8 rounded-[16px] border border-[#E6E8EC] bg-white overflow-hidden">
                <div class="p-4 border-b border-[#F0F1F4] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[15.5px] font-bold text-[#181B1E]">Tagihan Kasbon Belum Lunas</h2>
                        <p class="text-[12px] text-[#6B7280]">Terima pelunasan tunai, QRIS Midtrans, atau kirim pengingat WhatsApp.</p>
                    </div>

                    <div class="relative w-full sm:w-56">
                        <svg class="w-3.5 h-3.5 text-[#9CA3AF] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            x-model="cariPiutang"
                            placeholder="Cari pelanggan / struk..."
                            style="padding-left: 2.1rem;"
                            class="input-kontrol h-[36px] text-[12.5px]"
                        >
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E6E8EC] bg-[#FAFAFB] text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">
                                <th class="py-3 pl-4 pr-3">Pelanggan</th>
                                <th class="py-3 px-3 whitespace-nowrap">Struk</th>
                                <th class="py-3 px-3 text-right whitespace-nowrap">Sisa Tagihan</th>
                                <th class="py-3 pl-3 pr-4 text-right whitespace-nowrap">Pelunasan & WA</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F0F1F4] text-[13px]">
                            @forelse ($piutangAktif as $pt)
                                @php
                                    $teksFilter = strtolower(($pt->pelanggan?->nama ?? '') . ' ' . ($pt->penjualan?->nomor_struk ?? ''));
                                @endphp
                                <tr
                                    x-show="!cariPiutang.trim() || {{ Js::from($teksFilter) }}.includes(cariPiutang.trim().toLowerCase())"
                                    class="hover:bg-[#F9FAFB] transition"
                                >
                                    <td class="py-3 pl-4 pr-3">
                                        <p class="font-semibold text-[#181B1E]">{{ $pt->pelanggan?->nama ?? '-' }}</p>
                                        <p class="text-[11px] text-[#6B7280]">
                                            Jatuh tempo: {{ $pt->jatuh_tempo?->format('d M Y') ?? '-' }}
                                            @if ($pt->pelanggan?->no_hp)
                                                &bull; {{ $pt->pelanggan->no_hp }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[12.5px] whitespace-nowrap">
                                        @if ($pt->penjualan)
                                            <a href="{{ route('penjualan.detail', $pt->penjualan) }}" class="text-[#181B1E] hover:underline">
                                                {{ $pt->penjualan->nomor_struk }}
                                            </a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <span class="font-bold text-[#B56A1C] angka">{{ \App\Support\Rupiah::format($pt->sisa) }}</span>
                                        <span class="block text-[10.5px] text-[#9CA3AF] angka">dari {{ \App\Support\Rupiah::format($pt->jumlah) }}</span>
                                    </td>
                                    <td class="py-3 pl-3 pr-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            {{-- Form Bayar Tunai --}}
                                            <form method="POST" action="{{ route('kasbon.bayar', $pt) }}" class="inline-flex items-center gap-1.5">
                                                @csrf
                                                <input type="hidden" name="metode" value="tunai">
                                                <input
                                                    id="nominal-kasbon-{{ $pt->id }}"
                                                    type="number"
                                                    name="jumlah"
                                                    min="100"
                                                    max="{{ (int) $pt->sisa }}"
                                                    value="{{ (int) $pt->sisa }}"
                                                    class="input-kontrol h-[32px] w-24 px-2 text-[12px] font-semibold angka"
                                                    required
                                                >
                                                <button type="submit" class="btn-primer h-[32px] px-2.5 text-[11.5px] font-semibold">
                                                    Tunai
                                                </button>
                                            </form>

                                            {{-- Tombol Bayar via QRIS Midtrans --}}
                                            <button
                                                type="button"
                                                @click="bayarDenganQris({{ $pt->id }}, {{ Js::from($pt->pelanggan?->nama ?? 'Pelanggan') }}, 'nominal-kasbon-{{ $pt->id }}')"
                                                class="btn-sekunder h-[32px] px-2.5 text-[11.5px] font-semibold text-[#181B1E]"
                                                title="Bayar cicilan menggunakan QRIS Midtrans"
                                            >
                                                QRIS
                                            </button>

                                            {{-- Form Tersembunyi Submit Otomatis Setelah QRIS Lunas --}}
                                            <form id="form-qris-submit-{{ $pt->id }}" method="POST" action="{{ route('kasbon.bayar', $pt) }}" class="hidden">
                                                @csrf
                                                <input type="hidden" name="metode" value="transfer">
                                                <input type="hidden" name="jumlah" value="{{ (int) $pt->sisa }}">
                                            </form>

                                            {{-- Tombol Kirim Pengingat WhatsApp --}}
                                            <form method="POST" action="{{ route('kasbon.wa', $pt) }}" class="inline">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="h-[32px] w-[32px] inline-flex items-center justify-center rounded-[8px] border border-[#E6E8EC] bg-white hover:border-[#16A34A] hover:text-[#16A34A] text-[#4B5563] transition cursor-pointer"
                                                    title="Kirim pengingat tagihan ke WhatsApp pelanggan"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-[13.5px] text-[#9CA3AF]">
                                        Tidak ada piutang kasbon yang belum lunas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Kolom Kanan (4 Kolom): Tambah Pelanggan & Monitor Limit Kredit --}}
            <div class="lg:col-span-4 space-y-4">
                <div class="rounded-[16px] border border-[#E6E8EC] bg-white p-4">
                    <div class="border-b border-[#F0F1F4] pb-2.5 mb-3">
                        <h3 class="text-[15px] font-bold text-[#181B1E]">Tambah Pelanggan Kasbon</h3>
                        <p class="text-[11.5px] text-[#6B7280]">Daftarkan pelanggan tetap beserta batas plafon kreditnya</p>
                    </div>

                    <form method="POST" action="{{ route('kasbon.pelanggan.simpan') }}" @submit.prevent="kirimPelanggan($event)" class="space-y-3" novalidate>
                        @csrf
                        <div>
                            <label for="nama_plg" class="block text-[12px] font-medium text-[#374151] mb-1">
                                Nama Pelanggan / Warung <span class="text-[#B03A2E]">*</span>
                            </label>
                            <input id="nama_plg" name="nama" type="text" x-model="namaPlg" placeholder="Misal: Warung Bu Siti" class="input-kontrol h-[38px] text-[13px]">
                        </div>

                        <div>
                            <label for="no_hp_plg" class="block text-[12px] font-medium text-[#374151] mb-1">
                                No. HP / WhatsApp
                            </label>
                            <input id="no_hp_plg" name="no_hp" type="text" x-model="noHpPlg" placeholder="081234567890" class="input-kontrol h-[38px] text-[13px] font-mono">
                        </div>

                        <div>
                            <label for="batas_kasbon_plg" class="block text-[12px] font-medium text-[#374151] mb-1">
                                Batas Limit Kasbon (Rp) <span class="text-[#B03A2E]">*</span>
                            </label>
                            <input id="batas_kasbon_plg" name="batas_kasbon" type="number" min="0" x-model.number="batasPlg" class="input-kontrol h-[38px] text-[13px] angka">
                        </div>

                        <template x-if="errorPlg">
                            <p class="text-[11.5px] font-medium text-[#B03A2E]" x-text="errorPlg"></p>
                        </template>

                        <button type="submit" class="btn-primer w-full h-[38px] text-[13px] font-semibold">
                            + Simpan Pelanggan
                        </button>
                    </form>
                </div>

                <div class="rounded-[16px] border border-[#E6E8EC] bg-white p-4">
                    <h3 class="text-[14.5px] font-bold text-[#181B1E] border-b border-[#F0F1F4] pb-2.5 mb-2.5">
                        Limit Kredit Pelanggan
                    </h3>
                    <div class="divide-y divide-[#F0F1F4] max-h-[260px] overflow-y-auto tanpa-scrollbar">
                        @forelse ($daftarPelanggan as $plg)
                            @php
                                $persenPakai = $plg->batas_kasbon > 0
                                    ? min(100, round(($plg->total_kasbon_aktif / $plg->batas_kasbon) * 100))
                                    : 0;
                            @endphp
                            <div class="py-2.5 space-y-1.5">
                                <div class="flex items-center justify-between text-[13px]">
                                    <span class="font-semibold text-[#181B1E]">{{ $plg->nama }}</span>
                                    <span class="font-bold text-[#181B1E] angka">{{ \App\Support\Rupiah::format($plg->batas_kasbon) }}</span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-[#E5E7EB] overflow-hidden">
                                    <div class="h-full rounded-full {{ $persenPakai >= 80 ? 'bg-[#B03A2E]' : 'bg-[#1F2428]' }}" style="width: {{ $persenPakai }}%"></div>
                                </div>
                                <div class="flex justify-between text-[11px] text-[#6B7280]">
                                    <span>Terpakai: {{ \App\Support\Rupiah::format($plg->total_kasbon_aktif) }}</span>
                                    <span>Sisa: {{ \App\Support\Rupiah::format(max(0, $plg->batas_kasbon - $plg->total_kasbon_aktif)) }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-center text-[12.5px] text-[#9CA3AF]">Belum ada pelanggan kasbon terdaftar.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal QRIS Pelunasan Kasbon --}}
        <div
            x-show="modalQrisKasbon"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div @click="tutupModalQrisKasbon()" class="fixed inset-0 bg-[#181B1E]/55 backdrop-blur-[1px]"></div>

            <div class="relative z-10 w-full max-w-sm rounded-[18px] border border-[#E6E8EC] bg-white p-5 text-center shadow-2xl space-y-3.5">
                <div class="flex items-center justify-between border-b border-[#F0F1F4] pb-2.5">
                    <div class="text-left">
                        <span class="inline-block rounded-full bg-[#1F2428] px-2.5 py-0.5 text-[10px] font-semibold text-white uppercase">
                            QRIS Pelunasan Kasbon
                        </span>
                        <p class="mt-1 text-[12px] font-semibold text-[#181B1E]" x-text="qrisNamaPlg"></p>
                    </div>
                    <button type="button" @click="tutupModalQrisKasbon()" class="text-[#9CA3AF] hover:text-[#181B1E] text-lg font-bold leading-none cursor-pointer">&times;</button>
                </div>

                <div>
                    <p class="text-[11.5px] text-[#6B7280]">Nominal Cicilan / Pelunasan</p>
                    <p class="text-[24px] font-extrabold text-[#181B1E] angka" x-text="rp(qrisNominal)"></p>
                </div>

                <div class="mx-auto w-52 h-52 rounded-[14px] border border-[#E6E8EC] bg-white p-2.5 flex items-center justify-center">
                    <img :src="qrisUrl" alt="Kode QRIS Pelunasan" class="w-full h-full object-contain">
                </div>

                <div class="pt-1 space-y-2">
                    <button
                        type="button"
                        @click="cekStatusQrisKasbon(true)"
                        class="btn-primer w-full h-[38px] text-[12.5px] font-semibold"
                    >
                        Konfirmasi / Simulasikan Bayar Berhasil
                    </button>
                    <button
                        type="button"
                        @click="tutupModalQrisKasbon()"
                        class="btn-sekunder w-full h-[36px] text-[12px]"
                    >
                        Batalkan
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
