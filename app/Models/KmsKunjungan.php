<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KmsKunjungan extends Model
{
    protected $table = 'kms_kunjungans';

    protected $fillable = [
        'session_token',
        'nrp',
        'fakultas_asal',
        'unit_tujuan',
        'kategori_id',
        'pertanyaan_id',
        'kata_kunci',
        'kanal',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function pertanyaan()
    {
        return $this->belongsTo(Pertanyaan::class, 'pertanyaan_id');
    }
}
