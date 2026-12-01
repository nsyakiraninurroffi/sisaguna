<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Atribut yang dapat diisi secara massal (kolom sensitif role & is_verified dikecualikan).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'mitra_type',
        'organization_name',
        'phone',
        'address',
        'latitude',
        'longitude',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_verified' => 'boolean',
        ];
    }

    /**
     * Label peran pengguna dalam bahasa Indonesia yang ramah dibaca di antarmuka.
     *
     * @return Attribute<string, never>
     */
    protected function roleLabel(): Attribute
    {
        return Attribute::get(function (): string {
            return match ($this->role) {
                'admin' => 'Admin',
                'pic' => 'PIC Sekolah',
                'mitra' => $this->mitra_type === 'daur_ulang'
                    ? 'Mitra Daur Ulang'
                    : 'Mitra Distribusi',
                default => ucfirst((string) $this->role),
            };
        });
    }

    /**
     * Relasi donasi makanan yang dibuat oleh pengguna sebagai PIC sekolah.
     *
     * @return HasMany<FoodDonation, $this>
     */
    public function foodDonations(): HasMany
    {
        return $this->hasMany(FoodDonation::class, 'pic_id');
    }

    /**
     * Relasi klaim donasi yang diajukan oleh pengguna sebagai mitra.
     *
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'mitra_id');
    }

    /**
     * Relasi log aktivitas yang melibatkan pengguna ini.
     *
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }
}
