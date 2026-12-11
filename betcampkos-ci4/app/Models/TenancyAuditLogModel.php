<?php

namespace App\Models;

use CodeIgniter\Model;

class TenancyAuditLogModel extends Model
{
    protected $table         = 'tenancy_audit_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenancy_id',
        'action_type',
        'actor_user_id',
        'actor_name',
        'months_added',
        'previous_start_date',
        'new_start_date',
        'previous_end_date',
        'new_end_date',
        'previous_duration_months',
        'new_duration_months',
        'previous_monthly_rate',
        'new_monthly_rate',
        'added_cost',
        'reason',
        'created_at',
    ];
}
