<?php

namespace App\Models;

use App\Services\ImpactService;
use Database\Factories\FoodDonationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class FoodDonation extends Model
{
    /**
     * Awalan catatan pada donasi riwayat 8 minggu buatan seeder. Dipakai untuk menandai angka sebagai data contoh.
     */
    public const PENANDA_DATA_CONTOH = '[Historis 8 Minggu]';

    /** @use HasFactory<FoodDonationFactory> */
    use HasFactory;

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'pic_id',
        'menu_name',
        'portions',
        'item_type',
        'food_condition',
        'served_at',
        'cooked_at',
        'expiry_date',
        'safe_until',
        'photo_path',
        'notes',
        'declaration_confirmed',
        'route',
        'status',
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
            'portions' => 'integer',
            'served_at' => 'datetime',
            'cooked_at' => 'datetime',
            'expiry_date' => 'date',
            'safe_until' => 'datetime',
            'declaration_confirmed' => 'boolean',
        ];
    }

    /**
     * Relasi PIC sekolah pemilik donasi makanan ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    /**
     * Relasi daftar klaim yang masuk untuk donasi ini.
     *
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'food_donation_id');
    }

    /**
     * Relasi log aktivitas yang tercatat pada donasi ini.
     *
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'food_donation_id');
    }
}
