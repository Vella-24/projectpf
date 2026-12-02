<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    protected $fillable = [
        'user_id',
        'unit',
        'nama_file',
        'total_baris',
    ];

    protected $casts = [
        'total_baris' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pertanyaans()
    {
        return $this->hasMany(Pertanyaan::class, 'import_batch_id');
    }
}
