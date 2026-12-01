<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public function normalisasiNomor(?string $noHp): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $noHp);
        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public function kirimPesan(?string $noHp, string $pesan): array
    {
        $nomor = $this->normalisasiNomor($noHp);
        if (! $nomor) {
            return [
                'sukses' => false,
                'pesan' => 'Nomor HP/WhatsApp pelanggan belum terdaftar atau tidak valid.',
            ];
        }

        $token = trim((string) config('layanan_eksternal.whatsapp.fonnte_token'));

        if ($token !== '') {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->asForm()->timeout(15)->post('https://api.fonnte.com/send', [
                'target' => $nomor,
                'message' => $pesan,
                'countryCode' => '62',
            ]);

            if ($response->successful() && ($response->json('status') === true)) {
                return [
                    'sukses' => true,
                    'mode' => 'fonnte_api',
                    'pesan' => "Pengingat tagihan berhasil dikirim ke WhatsApp (+{$nomor}).",
                ];
            }

            return [
                'sukses' => false,
                'pesan' => 'Gagal mengirim melalui Fonnte API: ' . ($response->json('reason') ?? 'Periksa token atau status perangkat.'),
            ];
        }

        // Fallback link WhatsApp Web / App jika FONNTE_TOKEN belum dikonfigurasi
        return [
            'sukses' => true,
            'mode' => 'wa_link',
            'wa_url' => 'https://wa.me/' . $nomor . '?text=' . rawurlencode($pesan),
            'pesan' => "Membuka tautan WhatsApp untuk +{$nomor} (isi FONNTE_TOKEN di .env untuk kirim otomatis di latar belakang).",
        ];
    }
}
