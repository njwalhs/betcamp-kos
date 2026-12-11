<?php

namespace App\Models;

use CodeIgniter\Model;

class GuestPermitModel extends Model
{
    protected $table         = 'guest_permits';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_id',
        'room_number',
        'guest_name',
        'relationship',
        'check_in_date',
        'check_out_date',
        'nights_count',
        'purpose',
        'id_photo_path',
        'status',
        'reviewed_by_name',
        'reviewed_at',
    ];
}
