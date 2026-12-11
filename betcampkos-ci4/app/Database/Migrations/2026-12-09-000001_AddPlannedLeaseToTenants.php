<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPlannedLeaseToTenants extends Migration
{
    public function up()
    {
        $fields = [];
        if (! $this->db->fieldExists('planned_duration_months', 'tenants')) {
            $fields['planned_duration_months'] = [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'current_tenancy_id',
            ];
        }
        if (! $this->db->fieldExists('planned_start_date', 'tenants')) {
            $fields['planned_start_date'] = [
                'type'  => 'DATE',
                'null'  => true,
                'after' => 'planned_duration_months',
            ];
        }
        if (! $this->db->fieldExists('planned_payment_scheme', 'tenants')) {
            $fields['planned_payment_scheme'] = [
                'type'       => 'ENUM',
                'constraint' => ['lunas', 'cicil'],
                'default'    => 'lunas',
                'null'       => true,
                'after'      => 'planned_start_date',
            ];
        }

        if (! empty($fields)) {
            $this->forge->addColumn('tenants', $fields);
        }
    }

    public function down()
    {
        foreach (['planned_payment_scheme', 'planned_start_date', 'planned_duration_months'] as $col) {
            if ($this->db->fieldExists($col, 'tenants')) {
                $this->forge->dropColumn('tenants', $col);
            }
        }
    }
}
