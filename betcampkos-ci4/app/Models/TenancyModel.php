<?php

namespace App\Models;

use CodeIgniter\Model;

class TenancyModel extends Model
{
    protected $table         = 'tenancies';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id',
        'room_id',
        'monthly_rate',
        'start_date',
        'end_date',
        'duration_months',
        'due_day_of_month',
        'initial_deposit',
        'status',
        'lease_type',
    ];
}
