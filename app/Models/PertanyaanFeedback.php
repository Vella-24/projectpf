<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PertanyaanFeedback extends Model
{
    protected $table = 'pertanyaan_feedbacks';

    protected $fillable = [
        'pertanyaan_id',
        'kategori_id',
        'unit_faq',
        'nrp',
        'fakultas_asal',
        'membantu',
        'session_token',
    ];

    protected $casts = [
        'membantu' => 'boolean',
    ];

    public function pertanyaan()
    {
        return $this->belongsTo(Pertanyaan::class, 'pertanyaan_id');
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }
}
