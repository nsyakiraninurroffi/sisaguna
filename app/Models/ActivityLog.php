<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'food_donation_id',
        'action',
        'description',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Label bahasa Indonesia untuk setiap kode aksi yang dicatat.
     */
    public const LABEL_AKSI = [
        'donasi_dibuat' => 'Donasi dicatat',
        'donasi_diklaim' => 'Donasi diklaim',
        'serah_terima_selesai' => 'Serah terima selesai',
        'serah_terima_ditolak' => 'Serah terima ditolak',
        'klaim_dibatalkan' => 'Klaim dibatalkan',
        'donasi_kedaluwarsa' => 'Donasi kedaluwarsa',
        'mitra_diverifikasi' => 'Mitra diverifikasi',
        'verifikasi_mitra_dicabut' => 'Verifikasi mitra dicabut',
        'password_diubah' => 'Kata sandi diganti',
    ];

    public static function labelAksi(string $action): string
    {
        return self::LABEL_AKSI[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }

    /**
     * Relasi pengguna pelaku aktivitas (null jika dilakukan sistem).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi donasi makanan yang terkait dengan log aktivitas ini.
     *
     * @return BelongsTo<FoodDonation, $this>
     */
    public function foodDonation(): BelongsTo
    {
        return $this->belongsTo(FoodDonation::class, 'food_donation_id');
    }
}
