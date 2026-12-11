<?php

namespace App\Models;

use CodeIgniter\Model;

class BillModel extends Model
{
    protected $table         = 'bills';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'invoice_number',
        'tenancy_id',
        'tenant_id',
        'room_id',
        'period_label',
        'period_month',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'due_date',
        'paid_at',
        'status',
        'installment_label',
    ];
}
