<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatJawaban extends Model
{
    public const JALUR_LANGSUNG_SUPERADMIN = 'langsung_superadmin';
    public const JALUR_TERSTRUKTUR_UNIT = 'terstruktur_unit';
    public const JALUR_REVISI_AWAL = 'revisi_awal';

    protected $table = 'riwayat_jawaban';

    protected $fillable = [
        'pertanyaan_id',
        'jawaban_lama',
        'jawaban_baru',
        'jalur_pembaruan',
        'catatan_perubahan',
        'user_id',
        'disetujui_oleh',
    ];

    public function pertanyaan()
    {
        return $this->belongsTo(Pertanyaan::class, 'pertanyaan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function disetujuiOleh()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function getJawabanSebelumnyaAttribute(): ?string
    {
        return $this->jawaban_lama;
    }

    public function getJawabanTerbaruAttribute(): ?string
    {
        return $this->jawaban_baru;
    }

    public function getJalurLabelAttribute(): string
    {
        return match ($this->jalur_pembaruan) {
            self::JALUR_LANGSUNG_SUPERADMIN => 'Jalur 1 • Pembaruan Langsung Super Admin',
            self::JALUR_TERSTRUKTUR_UNIT => 'Jalur 2 • Pembaruan Terstruktur Unit',
            default => 'Revisi Pra-Publikasi',
        };
    }
}
