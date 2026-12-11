<?php

namespace App\Models;

use CodeIgniter\Model;

class KostSettingModel extends Model
{
    protected $table         = 'kost_settings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'kost_name',
        'address',
        'manager_display_name',
        'panjar_percent',
        'rules_json',
        'bank_name',
        'account_number',
        'account_holder',
        'whatsapp_number',
        'default_monthly_rate',
        'updated_at',
    ];

    public function getSettings(): array
    {
        $row = $this->first();
        if ($row) {
            return $row;
        }
        return [
            'id'                   => 1,
            'kost_name'            => 'Betcamp Kost',
            'address'              => 'Gg. Susuk 5 No.46, Padang Bulan, Medan',
            'manager_display_name' => 'Bik Alvaro',
            'panjar_percent'       => 10,
            'rules_json'           => '[]',
            'bank_name'            => 'BANK BCA',
            'account_number'       => '7210 8829 10',
            'account_holder'       => 'Alvaro Surbakti',
            'whatsapp_number'      => '082213972005',
            'default_monthly_rate' => 420000,
        ];
    }
}
