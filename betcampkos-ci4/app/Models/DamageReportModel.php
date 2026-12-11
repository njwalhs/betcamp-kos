<?php

namespace App\Models;

use CodeIgniter\Model;

class DamageReportModel extends Model
{
    protected $table         = 'damage_reports';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'ticket_number',
        'tenant_id',
        'room_id',
        'location_type',
        'location_label',
        'title',
        'description',
        'photos_json',
        'status',
        'admin_note',
        'visit_schedule',
        'reported_at',
        'in_progress_at',
        'resolved_at',
    ];
}
