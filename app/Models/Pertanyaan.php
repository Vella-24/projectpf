<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

class Pertanyaan extends Model
{
    use HasFactory, Searchable;

    // Status Integer Constants
    public const DRAFT = 0;
    public const MENUNGGU_VALIDASI = 1;
    public const DISETUJUI = 2;
    public const DITOLAK = 3;
    public const DIARSIPKAN = 4;

    // Status Pembaruan Kebijakan Baru
    public const STATUS_PEMBARUAN_PERLU = 'perlu_pembaruan';
    public const STATUS_PEMBARUAN_MENUNGGU = 'menunggu_validasi';

    // Mode Penugasan Jalur 2
    public const MODE_PERSONAL = 'personal';
    public const MODE_ANTREAN_UNIT = 'antrean_unit';

    protected $fillable = [
        'kategori_id',
        'fakultas',
        'user_id',
        'judul_pertanyaan',
        'isi_jawaban',
        'status',
        'status_pembaruan',
        'mode_penugasan',
        'target_data_entry_id',
        'pembaruan_ditangani_oleh',
        'pembaruan_diambil_pada',
        'pembaruan_diperbarui_oleh',
        'draft_jawaban',
        'draft_tags',
        'catatan_pembaruan',
        'pembaruan_diminta_oleh',
        'pembaruan_diminta_pada',
        'catatan_validator',
        'validator_id',
        'review_diambil_pada',
        'diarsipkan_oleh',
        'diarsipkan_pada',
        'alasan_arsip',
    ];

    // Status dibaca sebagai integer di database
    protected $casts = [
        'status' => 'integer',
        'draft_tags' => 'array',
        'pembaruan_diminta_pada' => 'datetime',
        'pembaruan_diambil_pada' => 'datetime',
        'review_diambil_pada' => 'datetime',
        'diarsipkan_pada' => 'datetime',
    ];

    /**
     * Pemetaan status angka ke teks tampilan
     */
    public static function statusLabelMap(): array
    {
        return [
            self::DRAFT => 'Draft',
            self::MENUNGGU_VALIDASI => 'Menunggu Validasi',
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak / Perlu Revisi',
            self::DIARSIPKAN => 'Diarsipkan',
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
            'draft' => self::DRAFT,
            'menunggu_validasi', 'menunggu' => self::MENUNGGU_VALIDASI,
            'disetujui' => self::DISETUJUI,
            'ditolak', 'revisi' => self::DITOLAK,
            'diarsipkan', 'arsip' => self::DIARSIPKAN,
            default => null,
        };
    }

    /**
     * Mendapatkan label string dari status untuk tampilan
     */
    public function getStatusLabelAttribute(): string
    {
        return match ((int) $this->status) {
            self::DRAFT => 'Draft',
            self::MENUNGGU_VALIDASI => 'Menunggu Validasi',
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak / Perlu Revisi',
            self::DIARSIPKAN => 'Diarsipkan',
            default => 'Draft',
        };
    }

    public function getStatusTextAttribute(): string
    {
        return $this->status_label;
    }

    /**
     * Mendapatkan nama fakultas target
     */
    public function getNamaFakultasAttribute(): string
    {
        return \App\Helpers\FakultasHelper::getNamaByKode($this->fakultas);
    }

    /**
     * Mendapatkan class styling badge fakultas
     */
    public function getBadgeClassAttribute(): string
    {
        return \App\Helpers\FakultasHelper::getBadgeClass($this->fakultas);
    }

    /**
     * Relasi Pertanyaan milik 1 Kategori (many-to-1)
     */
    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /**
     * Relasi Pertanyaan dibuat oleh User (Data Entry / Super Admin)
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relasi tag
    public function tags()
    {
        return $this->belongsToMany(
            Tag::class,
            'pertanyaan_tag',
            'pertanyaan_id',
            'tag_id'
        );
    }

    public function pertanyaanLanjutans()
    {
        return $this->hasMany(
            PertanyaanLanjutan::class,
            'pertanyaan_id'
        );
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validator_id');
    }

    public function toSearchableArray(): array
    {
        $this->loadMissing(['kategori', 'tags']);

        return [
            'id' => (int) $this->id,
            'judul_pertanyaan' => (string) $this->judul_pertanyaan,
            'isi_jawaban' => (string) $this->isi_jawaban,
            'kategori_id' => (int) $this->kategori_id,
            'kategori_nama' => (string) ($this->kategori->nama_kategori ?? ''),
            'fakultas' => (string) ($this->fakultas ?? 'umum'),
            'tags' => $this->tags ? $this->tags->pluck('nama_tag')->implode(' ') : '',
            'status' => (int) $this->status,
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return (int) $this->status === self::DISETUJUI;
    }

    public function sumberPertanyaanLanjutan()
    {
        return $this->hasOne(
            PertanyaanLanjutan::class,
            'faq_baru_id'
        );
    }

    public function riwayatJawaban()
    {
        return $this->hasMany(RiwayatJawaban::class, 'pertanyaan_id')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    public function riwayatTerbaru()
    {
        return $this->hasOne(RiwayatJawaban::class, 'pertanyaan_id')
            ->latestOfMany();
    }

    public function pembaruanDimintaOlehUser()
    {
        return $this->belongsTo(User::class, 'pembaruan_diminta_oleh');
    }

    public function targetDataEntry()
    {
        return $this->belongsTo(User::class, 'target_data_entry_id');
    }

    public function pembaruanDitanganiOlehUser()
    {
        return $this->belongsTo(User::class, 'pembaruan_ditangani_oleh');
    }

    public function pembaruanDiperbaruiOlehUser()
    {
        return $this->belongsTo(User::class, 'pembaruan_diperbarui_oleh');
    }

    public function diarsipkanOlehUser()
    {
        return $this->belongsTo(User::class, 'diarsipkan_oleh');
    }

    public function notifikasis()
    {
        return $this->hasMany(Notifikasi::class, 'pertanyaan_id');
    }

    public function isArchived(): bool
    {
        return (int) $this->status === self::DIARSIPKAN;
    }

    /**
     * Memeriksa apakah pertanyaan terkunci dari edit oleh Data Entry.
     * Pertanyaan disetujui (2) terkunci KECUALI ada instruksi "perlu_pembaruan".
     * Pertanyaan menunggu validasi (1) dan diarsipkan (4) juga terkunci.
     */
    public function isLockedForDataEntry(): bool
    {
        $st = (int) $this->status;

        if ($st === self::DISETUJUI) {
            return $this->status_pembaruan !== self::STATUS_PEMBARUAN_PERLU;
        }

        if ($st === self::MENUNGGU_VALIDASI || $st === self::DIARSIPKAN) {
            return true;
        }

        return false;
    }

    /**
     * Memeriksa apakah pertanyaan terkunci dari hapus oleh Data Entry.
     */
    public function isLockedDeleteForDataEntry(): bool
    {
        $st = (int) $this->status;
        return in_array($st, [self::DISETUJUI, self::MENUNGGU_VALIDASI, self::DIARSIPKAN], true);
    }

    /**
     * Memeriksa apakah pertanyaan boleh dihapus permanen oleh Super Admin.
     * Hanya draf / belum terbit yang dapat dihapus; yang sudah disetujui atau diarsipkan wajib dipertahankan.
     */
    public function canBeDeletedBySuperAdmin(): bool
    {
        return in_array((int) $this->status, [self::DRAFT, self::DITOLAK], true);
    }

    public function getIsPerluPembaruanAttribute(): bool
    {
        return $this->status_pembaruan === self::STATUS_PEMBARUAN_PERLU;
    }

    public function getIsPembaruanMenungguValidasiAttribute(): bool
    {
        return $this->status_pembaruan === self::STATUS_PEMBARUAN_MENUNGGU;
    }

    /**
     * Apakah tugas pembaruan masuk ke Antrean Bersama Unit.
     */
    public function isAntreanUnit(): bool
    {
        return $this->is_perlu_pembaruan && $this->mode_penugasan === self::MODE_ANTREAN_UNIT;
    }

    /**
     * Cek apakah penangani tugas saat ini masih aktif di unit pertanyaan.
     */
    public function activeHandlerName(): ?string
    {
        $handler = $this->pembaruanDitanganiOlehUser;
        if (!$handler) {
            return null;
        }

        if (
            $handler->role === 'data_entry'
            && $handler->status === User::STATUS_AKTIF
            && ($handler->unit ?? 'umum') === ($this->fakultas ?? 'umum')
        ) {
            return $handler->name;
        }

        return null;
    }

    /**
     * Cek apakah pertanyaan pembaruan dapat diklaim oleh Data Entry dari Antrean Bersama Unit.
     */
    public function canBeClaimedForUpdateBy(int $userId, string $userUnit): bool
    {
        if ((int) $this->status !== self::DISETUJUI || !$this->is_perlu_pembaruan) {
            return false;
        }

        if (($this->fakultas ?? 'umum') !== $userUnit) {
            return false;
        }

        if ($this->mode_penugasan !== self::MODE_ANTREAN_UNIT) {
            return false;
        }

        // Sudah diambil Data Entry aktif lain di unit yang sama
        if ($this->pembaruan_ditangani_oleh !== null && (int) $this->pembaruan_ditangani_oleh !== $userId) {
            return $this->activeHandlerName() === null;
        }

        return $this->pembaruan_ditangani_oleh === null;
    }

    /**
     * Cek apakah Data Entry tertentu berhak membuka form edit & mengirim revisi Jalur 2.
     */
    public function canBeEditedForPolicyUpdateBy(int $userId, string $userUnit): bool
    {
        if ((int) $this->status !== self::DISETUJUI || !$this->is_perlu_pembaruan) {
            return false;
        }

        if (($this->fakultas ?? 'umum') !== $userUnit) {
            return false;
        }

        if ($this->mode_penugasan === self::MODE_PERSONAL) {
            return $this->target_data_entry_id !== null
                && (int) $this->target_data_entry_id === $userId;
        }

        if ($this->mode_penugasan === self::MODE_ANTREAN_UNIT) {
            return $this->pembaruan_ditangani_oleh !== null
                && (int) $this->pembaruan_ditangani_oleh === $userId;
        }

        // Fallback kompatibilitas data lama sebelum migrasi mode_penugasan
        return !$this->user_id || (int) $this->user_id === $userId;
    }
}
