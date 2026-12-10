<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;

class AuditService
{
    public static function catat(
        ?User $user,
        string $aksi,
        string $entitas,
        ?int $idEntitas = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?string $ip = null,
    ): AuditLog {
        return AuditLog::create([
            'id_user' => $user?->id_user,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'id_entitas' => $idEntitas,
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'ip_address' => $ip ?? request()?->ip(),
            'created_at' => Carbon::now(),
        ]);
    }
}
