<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pertanyaans = DB::table('pertanyaans')
            ->select(
                'id',
                'fakultas',
                'user_id',
                'status_pembaruan',
                'target_data_entry_id',
                'pembaruan_ditangani_oleh',
                'validator_id',
                'disetujui_oleh'
            )
            ->get();

        $superAdminId = DB::table('users')
            ->where('role', 'super_admin')
            ->where('status', 'aktif')
            ->orderBy('id')
            ->value('id');

        foreach ($pertanyaans as $row) {
            $unit = $row->fakultas ?: 'umum';
            $updates = [];

            if ($row->user_id) {
                $author = DB::table('users')
                    ->where('id', $row->user_id)
                    ->select('id', 'role', 'unit')
                    ->first();

                if ($author && $author->role === 'data_entry' && ($author->unit ?: 'umum') !== $unit) {
                    $unitDeId = DB::table('users')
                        ->where('role', 'data_entry')
                        ->where('unit', $unit)
                        ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                        ->orderBy('id')
                        ->value('id');

                    if ($unitDeId) {
                        $updates['user_id'] = $unitDeId;
                    } elseif ($superAdminId) {
                        $updates['user_id'] = $superAdminId;
                    }
                }
            }

            if ($row->target_data_entry_id) {
                $targetUser = DB::table('users')
                    ->where('id', $row->target_data_entry_id)
                    ->select('role', 'unit')
                    ->first();

                if (!$targetUser || $targetUser->role !== 'data_entry' || ($targetUser->unit ?: 'umum') !== $unit) {
                    $updates['target_data_entry_id'] = null;
                    if ($row->status_pembaruan !== null) {
                        $updates['mode_penugasan'] = 'antrean_unit';
                    }
                }
            }

            if ($row->pembaruan_ditangani_oleh) {
                $handlerUser = DB::table('users')
                    ->where('id', $row->pembaruan_ditangani_oleh)
                    ->select('role', 'unit')
                    ->first();

                if (!$handlerUser || $handlerUser->role !== 'data_entry' || ($handlerUser->unit ?: 'umum') !== $unit) {
                    $updates['pembaruan_ditangani_oleh'] = null;
                    $updates['pembaruan_diambil_pada'] = null;
                }
            }

            if ($row->validator_id) {
                $validatorUser = DB::table('users')
                    ->where('id', $row->validator_id)
                    ->select('role', 'unit')
                    ->first();

                if (!$validatorUser || $validatorUser->role !== 'validator' || ($validatorUser->unit ?: 'umum') !== $unit) {
                    $updates['validator_id'] = null;
                    $updates['review_diambil_pada'] = null;
                }
            }

            if ($row->disetujui_oleh) {
                $approverUser = DB::table('users')
                    ->where('id', $row->disetujui_oleh)
                    ->select('role', 'unit')
                    ->first();

                if ($approverUser && $approverUser->role === 'validator' && ($approverUser->unit ?: 'umum') !== $unit) {
                    $updates['disetujui_oleh'] = null;
                    $updates['disetujui_pada'] = null;
                }
            }

            if (!empty($updates)) {
                DB::table('pertanyaans')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Penyelarasan kepemilikan unit tidak dibalikkan untuk menjaga integritas isolasi unit.
    }
};
