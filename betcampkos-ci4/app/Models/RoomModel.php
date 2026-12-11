<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomModel extends Model
{
    protected $table         = 'rooms';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'room_number',
        'floor',
        'monthly_rate',
        'facilities',
        'photos_json',
        'is_public',
        'status',
        'current_tenancy_id',
    ];
}
