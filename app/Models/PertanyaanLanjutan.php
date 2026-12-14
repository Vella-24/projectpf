<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PertanyaanLanjutan extends Model
{
    protected $table = 'pertanyaan_lanjutans';

    // Status Integer Constants
    public const BARU = 0;
    public const SEDANG_DITANGANI = 1;
    public const DIJAWAB = 2;
    public const DITUTUP = 3;

    protected $fillable = [
        'pertanyaan_id',
        'kategori_id',
        'nama_mahasiswa',
        'email_mahasiswa',
        'nrp',
        'isi_pertanyaan',
        'fakultas',
        'kanal',
        'data_entry_id',
        'status',
        'diambil_pada',
        'jawaban',
        'jenis_tindak_lanjut',
        'catatan_penutupan',
    ];

    /**
     * Nama Fakultas / Unit Tujuan
     */
    public function getNamaFakultasAttribute(): string
    {
        return \App\Helpers\FakultasHelper::getNamaByKode($this->fakultas, true);
    }

    /**
     * Badge Class styling untuk unit tujuan
     */
    public function getBadgeClassAttribute(): string
    {
        return \App\Helpers\FakultasHelper::getBadgeClass($this->fakultas);
    }

    // Status dibaca sebagai integer di database
    protected $casts = [
        'status' => 'integer',
    ];

    /**
     * Pemetaan status angka ke teks tampilan
     */
    public static function statusLabelMap(): array
    {
        return [
            self::BARU => 'Belum Ditangani',
            self::SEDANG_DITANGANI => 'Sedang Ditangani',
            self::DIJAWAB => 'Sudah Dijawab',
            self::DITUTUP => 'Ditutup',
        ];
    }

    /**
     * Konversi nilai status (string / angka) ke integer yang valid
     */
    public static function normalizeStatus(mixed $status): ?int
    {
        if ($status === null || $status === '') {
            return null;
        }

        if (is_numeric($status)) {
            return (int) $status;
        }

        return match (strtolower(trim((string) $status))) {
            'baru' => self::BARU,
            'sedang_ditangani', 'diproses' => self::SEDANG_DITANGANI,
            'dijawab', 'selesai' => self::DIJAWAB,
            'ditutup' => self::DITUTUP,
            default => null,
        };
    }

    /**
     * Mendapatkan label string dari status untuk tampilan
     */
    public function getStatusLabelAttribute(): string
    {
        return match ((int) $this->status) {
            self::BARU => 'Belum Ditangani',
            self::SEDANG_DITANGANI => 'Sedang Ditangani',
            self::DIJAWAB => 'Sudah Dijawab',
            self::DITUTUP => 'Ditutup',
            default => 'Belum Ditangani',
        };
    }

    public function getStatusTextAttribute(): string
    {
        return $this->status_label;
    }

    /**
     * Teks pertanyaan yang bersih tanpa prefix [Nama - NRP ...]
     */
    public function getIsiPertanyaanBersihAttribute(): string
    {
        $isi = $this->isi_pertanyaan ?? '';
        return trim(preg_replace('/^\[(?:.*? - )?NRP \d{9}\]\s*/s', '', $isi));
    }

    public function pertanyaan()
    {
        return $this->belongsTo(Pertanyaan::class, 'pertanyaan_id');
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /**
     * Asal fakultas mahasiswa berdasarkan 2 digit awal NRP
     */
    public function getAsalFakultasKodeAttribute(): ?string
    {
        return \App\Helpers\FakultasHelper::getKodeFromNrp($this->nrp);
    }

    public function getAsalFakultasNamaAttribute(): string
    {
        $kode = $this->asal_fakultas_kode;
        return $kode ? \App\Helpers\FakultasHelper::getNamaByKode($kode) : 'Tidak Diketahui';
    }

    /**
     * Label kanal pengajuan yang dipilih mahasiswa
     */
    public function getKanalLabelAttribute(): string
    {
        return match ($this->kanal) {
            'lanjutan_faq' => $this->fakultas === 'umum'
                ? 'Lanjutan FAQ · Unit Penunjang (Umum)'
                : 'Lanjutan FAQ · Fakultas/Prodi',
            'ajukan_umum' => 'Ajukan Baru · Unit Penunjang (Umum)',
            'ajukan_fakultas' => 'Ajukan Baru · Fakultas/Prodi',
            default => $this->pertanyaan_id
                ? ($this->fakultas === 'umum' ? 'Lanjutan FAQ · Unit Penunjang (Umum)' : 'Lanjutan FAQ · Fakultas/Prodi')
                : ($this->fakultas === 'umum' ? 'Ajukan Baru · Unit Penunjang (Umum)' : 'Ajukan Baru · Fakultas/Prodi'),
        };
    }

    public function dataEntry()
    {
        return $this->belongsTo(User::class, 'data_entry_id');
    }

    public function faqBaru()
    {
        return $this->belongsTo(Pertanyaan::class, 'faq_baru_id');
    }
}
