<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

/**
 * Jejak audit perubahan poliklinik, koreksi, dan pembatalan admisi (BR-12).
 */
class AdmissionAuditLog extends Model
{
    protected $table = 'trx_admisi_audit_logs';

    protected $fillable = [
        'id_admisi',
        'id_visit',
        'id_user',
        'action',
        'reason',
        'changes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_admisi' => 'integer',
            'id_visit' => 'integer',
            'id_user' => 'integer',
            'changes' => 'array',
        ];
    }
}
