<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Pertanyaan;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Collection;

class PembaruanKebijakanService
{
    /**
     * Menentukan distribusi penerima tugas pembaruan kebijakan baru (Aturan A vs Aturan B).
     *
     * Aturan A: Pembuat awal adalah Data Entry berstatus aktif di unit pemilik pertanyaan.
     * Aturan B: Pertanyaan dibuat Super Admin atau pembuat awalnya nonaktif/pindah/kosong -> Antrean Bersama Unit.
     *
     * @return array{mode: string, target_user_id: int|null, recipients: Collection<int, User>}
     */
    public function tentukanPenerimaPembaruan(Pertanyaan $pertanyaan): array
    {
        $unit = $pertanyaan->fakultas ?? 'umum';
        $creator = $pertanyaan->user_id ? User::find($pertanyaan->user_id) : null;

        if (
            $creator
            && $creator->role === 'data_entry'
            && $creator->status === User::STATUS_AKTIF
            && ($creator->unit ?? 'umum') === $unit
        ) {
            return [
                'mode' => Pertanyaan::MODE_PERSONAL,
                'target_user_id' => $creator->id,
                'recipients' => collect([$creator]),
            ];
        }

        $activeUnitDataEntries = User::where('role', 'data_entry')
            ->where('status', User::STATUS_AKTIF)
            ->where('unit', $unit)
            ->get();

        return [
            'mode' => Pertanyaan::MODE_ANTREAN_UNIT,
            'target_user_id' => null,
            'recipients' => $activeUnitDataEntries,
        ];
    }

    /**
     * Menentukan penerima saat revisi ditolak oleh Validator.
     * Diprioritaskan kembali ke Data Entry penyusun revisi jika masih aktif di unit,
     * atau dibuka kembali ke Antrean Bersama Unit jika akunnya sudah tidak aktif.
     *
     * @return array{mode: string, target_user_id: int|null, handler_user_id: int|null, recipients: Collection<int, User>}
     */
    public function tentukanPenerimaPenolakan(Pertanyaan $pertanyaan): array
    {
        $unit = $pertanyaan->fakultas ?? 'umum';
        $handlerId = $pertanyaan->pembaruan_diperbarui_oleh ?: $pertanyaan->target_data_entry_id;
        $handler = $handlerId ? User::find($handlerId) : null;

        if (
            $handler
            && $handler->role === 'data_entry'
            && $handler->status === User::STATUS_AKTIF
            && ($handler->unit ?? 'umum') === $unit
        ) {
            return [
                'mode' => Pertanyaan::MODE_PERSONAL,
                'target_user_id' => $handler->id,
                'handler_user_id' => $handler->id,
                'recipients' => collect([$handler]),
            ];
        }

        $activeUnitDataEntries = User::where('role', 'data_entry')
            ->where('status', User::STATUS_AKTIF)
            ->where('unit', $unit)
            ->get();

        return [
            'mode' => Pertanyaan::MODE_ANTREAN_UNIT,
            'target_user_id' => null,
            'handler_user_id' => null,
            'recipients' => $activeUnitDataEntries,
        ];
    }

    /**
     * Mengirim notifikasi terisolasi unit kepada penerima Data Entry (Personal atau Antrean Bersama Unit).
     */
    public function kirimNotifikasiDataEntry(
        Pertanyaan $pertanyaan,
        Collection $recipients,
        string $tipe,
        string $judul,
        string $pesan,
        string $link
    ): void {
        $unit = $pertanyaan->fakultas ?? 'umum';

        if ($recipients->isEmpty()) {
            Notifikasi::create([
                'user_id' => null,
                'role' => 'data_entry',
                'unit' => $unit,
                'pertanyaan_id' => $pertanyaan->id,
                'tipe' => $tipe,
                'judul' => $judul,
                'pesan' => $pesan,
                'link' => $link,
            ]);
            return;
        }

        foreach ($recipients as $recipient) {
            Notifikasi::create([
                'user_id' => $recipient->id,
                'role' => 'data_entry',
                'unit' => $unit,
                'pertanyaan_id' => $pertanyaan->id,
                'tipe' => $tipe,
                'judul' => $judul,
                'pesan' => $pesan,
                'link' => $link,
            ]);
        }
    }

    /**
     * Mengirim notifikasi terisolasi unit kepada seluruh Validator aktif di unit pertanyaan.
     */
    public function kirimNotifikasiValidatorUnit(
        Pertanyaan $pertanyaan,
        string $tipe,
        string $judul,
        string $pesan,
        string $link
    ): void {
        $unit = $pertanyaan->fakultas ?? 'umum';

        $validators = User::where('role', 'validator')
            ->where('status', User::STATUS_AKTIF)
            ->where('unit', $unit)
            ->get();

        if ($validators->isEmpty()) {
            Notifikasi::create([
                'user_id' => null,
                'role' => 'validator',
                'unit' => $unit,
                'pertanyaan_id' => $pertanyaan->id,
                'tipe' => $tipe,
                'judul' => $judul,
                'pesan' => $pesan,
                'link' => $link,
            ]);
            return;
        }

        foreach ($validators as $validator) {
            Notifikasi::create([
                'user_id' => $validator->id,
                'role' => 'validator',
                'unit' => $unit,
                'pertanyaan_id' => $pertanyaan->id,
                'tipe' => $tipe,
                'judul' => $judul,
                'pesan' => $pesan,
                'link' => $link,
            ]);
        }
    }

    /**
     * Menandai notifikasi siklus pembaruan yang sudah selesai/digantikan agar tidak memicu duplikasi aksi.
     */
    public function selesaikanNotifikasiPembaruan(int $pertanyaanId, array $tipes): void
    {
        Notifikasi::where('pertanyaan_id', $pertanyaanId)
            ->whereIn('tipe', $tipes)
            ->where('dibaca', false)
            ->update(['dibaca' => true]);
    }

    /**
     * Normalisasi daftar nama tag menjadi array unik huruf kecil.
     *
     * @return list<string>
     */
    public function normalisasiDaftarTag(array $daftarTag): array
    {
        $hasil = [];
        foreach ($daftarTag as $namaTag) {
            $bersih = strtolower(trim((string) $namaTag));
            if ($bersih !== '' && !in_array($bersih, $hasil, true)) {
                $hasil[] = $bersih;
            }
        }
        return $hasil;
    }

    /**
     * Menyinkronkan tag pertanyaan serta membersihkan tag yatim yang tidak terpakai lagi.
     */
    public function sinkronkanTags(Pertanyaan $pertanyaan, array $daftarTag): void
    {
        $tagLama = $pertanyaan->tags()->pluck('tags.id')->toArray();
        $idTags = [];

        foreach ($this->normalisasiDaftarTag($daftarTag) as $namaTag) {
            $tag = Tag::firstOrCreate(['nama_tag' => $namaTag]);
            $idTags[] = $tag->id;
        }

        $idTags = array_unique($idTags);
        $pertanyaan->tags()->sync($idTags);

        $tagDihapus = array_diff($tagLama, $idTags);
        foreach ($tagDihapus as $idTag) {
            $tag = Tag::find($idTag);
            if ($tag && $tag->pertanyaans()->count() === 0) {
                $tag->delete();
            }
        }
    }

    /**
     * Membersihkan seluruh kolom siklus Jalur 2 setelah selesai disetujui, diarsipkan, atau ditimpa Jalur 1.
     */
    public function resetKolomPembaruan(): array
    {
        return [
            'status_pembaruan' => null,
            'mode_penugasan' => null,
            'target_data_entry_id' => null,
            'pembaruan_ditangani_oleh' => null,
            'pembaruan_diambil_pada' => null,
            'pembaruan_diperbarui_oleh' => null,
            'draft_jawaban' => null,
            'draft_tags' => null,
            'catatan_pembaruan' => null,
            'pembaruan_diminta_oleh' => null,
            'pembaruan_diminta_pada' => null,
            'validator_id' => null,
            'review_diambil_pada' => null,
        ];
    }
}
