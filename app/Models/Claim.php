<?php

namespace App\Models;

use App\Services\ImpactService;
use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory;

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'food_donation_id',
        'mitra_id',
        'status',
        'distance_km',
        'claimed_at',
        'picked_up_at',
        'reject_reason',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    /**
     * Ringkasan dampak di-cache; hapus cache setiap kali data sumbernya berubah supaya dashboard
     * admin langsung akurat (pembaruan langsung) tanpa menunggu cache kedaluwarsa.
     */
    protected static function booted(): void
    {
        $hapusCache = static fn () => Cache::forget(ImpactService::CACHE_KEY);

        static::saved($hapusCache);
        static::deleted($hapusCache);
    }

    protected function casts(): array
    {
        return [
            'distance_km' => 'float',
            'claimed_at' => 'datetime',
            'picked_up_at' => 'datetime',
        ];
    }

    /**
     * Relasi donasi makanan yang diklaim.
     *
     * @return BelongsTo<FoodDonation, $this>
     */
    public function foodDonation(): BelongsTo
    {
        return $this->belongsTo(FoodDonation::class, 'food_donation_id');
    }

    /**
     * Relasi mitra penerima yang mengajukan klaim ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function mitra(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mitra_id');
    }
}
