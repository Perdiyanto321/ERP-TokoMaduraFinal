<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    private function baseUrl(): string
    {
        return config('layanan_eksternal.midtrans.is_production')
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    public function isConfigured(): bool
    {
        $key = trim((string) config('layanan_eksternal.midtrans.server_key'));

        return $key !== '' && ! str_contains($key, 'isi_key');
    }

    public function buatQris(string $orderId, int $nominal, string $keterangan = 'Pembayaran Toko Madura'): array
    {
        $nominalBulat = max(100, $nominal);

        if ($this->isConfigured()) {
            $serverKey = (string) config('layanan_eksternal.midtrans.server_key');

            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->post($this->baseUrl() . '/charge', [
                    'payment_type' => 'qris',
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => $nominalBulat,
                    ],
                    'qris' => [
                        'acquirer' => 'airpay shopee',
                    ],
                ]);

            if ($response->successful()) {
                $body = $response->json();
                $qrUrl = collect($body['actions'] ?? [])
                    ->firstWhere('name', 'generate-qr-code')['url'] ?? null;

                if ($qrUrl) {
                    Cache::put("qris_order:{$orderId}", [
                        'mode' => 'midtrans_sandbox',
                        'status' => 'pending',
                        'nominal' => $nominalBulat,
                    ], now()->addMinutes(30));

                    return [
                        'sukses' => true,
                        'mode' => 'midtrans_sandbox',
                        'order_id' => $orderId,
                        'nominal' => $nominalBulat,
                        'qr_url' => $qrUrl,
                        'kedaluwarsa_detik' => 900,
                    ];
                }
            }
        }

        // Mode Simulasi Otomatis jika MIDTRANS_SERVER_KEY belum diisi
        $payloadQris = "00020101021226580016ID.CO.TOKOMADURA.WWW0118936009140000000001520454115303360540"
            . strlen((string) $nominalBulat) . $nominalBulat
            . "5802ID5911TOKO MADURA6006GRESIK62160112" . substr($orderId, -12) . "6304A1B2";

        $qrUrlSimulasi = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=8&data=' . urlencode($payloadQris);

        Cache::put("qris_order:{$orderId}", [
            'mode' => 'simulasi',
            'status' => 'pending',
            'nominal' => $nominalBulat,
        ], now()->addMinutes(30));

        return [
            'sukses' => true,
            'mode' => 'simulasi',
            'order_id' => $orderId,
            'nominal' => $nominalBulat,
            'qr_url' => $qrUrlSimulasi,
            'kedaluwarsa_detik' => 900,
        ];
    }

    public function cekStatus(string $orderId): array
    {
        $cached = Cache::get("qris_order:{$orderId}");

        if (is_array($cached) && ($cached['status'] ?? '') === 'settlement') {
            return [
                'order_id' => $orderId,
                'status' => 'settlement',
                'lunas' => true,
            ];
        }

        if ($this->isConfigured() && (($cached['mode'] ?? '') === 'midtrans_sandbox')) {
            $serverKey = (string) config('layanan_eksternal.midtrans.server_key');

            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(10)
                ->get($this->baseUrl() . '/' . urlencode($orderId) . '/status');

            if ($response->successful()) {
                $trxStatus = (string) ($response->json('transaction_status') ?? 'pending');
                $lunas = in_array($trxStatus, ['settlement', 'capture'], true);

                if ($lunas) {
                    Cache::put("qris_order:{$orderId}", [
                        'mode' => 'midtrans_sandbox',
                        'status' => 'settlement',
                    ], now()->addMinutes(30));
                }

                return [
                    'order_id' => $orderId,
                    'status' => $trxStatus,
                    'lunas' => $lunas,
                ];
            }
        }

        return [
            'order_id' => $orderId,
            'status' => $cached['status'] ?? 'pending',
            'lunas' => false,
        ];
    }

    public function tandaiLunasSimulasi(string $orderId): void
    {
        Cache::put("qris_order:{$orderId}", [
            'mode' => 'simulasi',
            'status' => 'settlement',
        ], now()->addMinutes(30));
    }
}
