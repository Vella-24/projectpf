<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';
    public const STATUS_BELUM_AKTIF = 'belum_aktif';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'unit',
        'status',
        'activation_token',
        'activation_token_expires_at',
    ];

    /**
     * Nama Unit Pengelolaan (Fakultas / Umum)
     */
    public function getNamaUnitAttribute(): string
    {
        return \App\Helpers\FakultasHelper::getNamaByKode($this->unit, true);
    }

    public function isBelumAktif(): bool
    {
        return $this->status === self::STATUS_BELUM_AKTIF || $this->password === null;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'activation_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'activation_token_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function pertanyaans()
    {
        return $this->hasMany(Pertanyaan::class, 'user_id');
    }
}
