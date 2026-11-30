<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    protected $table = 'produk';

    protected $fillable = [
        'kategori_id',
        'kode',
        'nama',
        'satuan',
        'satuan_beli',
        'isi_per_satuan_beli',
        'harga_beli',
        'harga_jual',
        'hpp_rata_rata',
        'stok',
        'stok_minimum',
        'stok_target',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'isi_per_satuan_beli' => 'integer',
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'hpp_rata_rata' => 'decimal:2',
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'stok_target' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function pergerakanStok(): HasMany
    {
        return $this->hasMany(PergerakanStok::class, 'produk_id');
    }

    public function penyesuaianStok(): HasMany
    {
        return $this->hasMany(PenyesuaianStok::class, 'produk_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function scopeDibawahMinimum(Builder $query): Builder
    {
        return $query->whereColumn('stok', '<=', 'stok_minimum')
                     ->where('status', 'aktif');
    }

    public function getGambarUrlAttribute(): string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $ext) {
            $relatif = "images/produk/{$this->kode}.{$ext}";
            if (file_exists(public_path($relatif))) {
                return asset($relatif);
            }
        }

        $teks = strtolower($this->nama . ' ' . ($this->kategori?->nama ?? ''));

        $ikon = match (true) {
            str_contains($teks, 'lpg') || str_contains($teks, 'gas') => 'lpg.svg',
            str_contains($teks, 'kopi') => 'kopi.svg',
            str_contains($teks, 'mie') || str_contains($teks, 'indomie') || str_contains($teks, 'sarden') => 'mie.svg',
            str_contains($teks, 'rokok') || str_contains($teks, 'surya') || str_contains($teks, 'sampoerna') => 'rokok.svg',
            str_contains($teks, 'sabun') || str_contains($teks, 'rinso') || str_contains($teks, 'sampo') || str_contains($teks, 'rumah tangga') => 'kebersihan.svg',
            str_contains($teks, 'air') || str_contains($teks, 'teh') || str_contains($teks, 'minum') => 'minuman.svg',
            str_contains($teks, 'beras') || str_contains($teks, 'gula') || str_contains($teks, 'minyak') || str_contains($teks, 'telur') || str_contains($teks, 'sembako') => 'sembako.svg',
            default => 'default.svg',
        };

        return asset("images/produk/{$ikon}");
    }
}

