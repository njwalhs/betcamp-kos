<?php

namespace App\Models;

use CodeIgniter\Model;

class TenantModel extends Model
{
    protected $table         = 'tenants';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id',
        'full_name',
        'phone',
        'email',
        'occupation',
        'emergency_name',
        'emergency_phone',
        'emergency_relation',
        'current_room_id',
        'current_tenancy_id',
        'planned_duration_months',
        'planned_start_date',
        'planned_payment_scheme',
        'is_active',
    ];
}
