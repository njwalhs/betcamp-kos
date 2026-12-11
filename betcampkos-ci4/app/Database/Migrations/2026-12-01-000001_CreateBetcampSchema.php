<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBetcampSchema extends Migration
{
    public function up()
    {
        // 1. Users (Auth & Role)
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 160, 'unique' => true],
            'phone'         => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'display_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'role'          => ['type' => 'ENUM', 'constraint' => ['admin', 'tenant'], 'default' => 'tenant'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('users');

        // 2. Kost & Billing Settings (Single Row Config)
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kost_name'            => ['type' => 'VARCHAR', 'constraint' => 120],
            'address'              => ['type' => 'VARCHAR', 'constraint' => 240],
            'manager_display_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'panjar_percent'       => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 10],
            'rules_json'           => ['type' => 'TEXT'],
            'bank_name'            => ['type' => 'VARCHAR', 'constraint' => 80],
            'account_number'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'account_holder'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'whatsapp_number'      => ['type' => 'VARCHAR', 'constraint' => 32],
            'default_monthly_rate' => ['type' => 'INT', 'unsigned' => true, 'default' => 420000],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('kost_settings');

        // 3. Rooms
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'room_number'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'floor'              => ['type' => 'VARCHAR', 'constraint' => 30],
            'monthly_rate'       => ['type' => 'INT', 'unsigned' => true],
            'facilities'         => ['type' => 'TEXT', 'null' => true],
            'photos_json'        => ['type' => 'TEXT', 'null' => true],
            'is_public'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'status'             => ['type' => 'ENUM', 'constraint' => ['available', 'occupied'], 'default' => 'available'],
            'current_tenancy_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('rooms');

        // 4. Tenants
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'             => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'full_name'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'phone'               => ['type' => 'VARCHAR', 'constraint' => 32],
            'email'               => ['type' => 'VARCHAR', 'constraint' => 160],
            'occupation'          => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'emergency_name'      => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'emergency_phone'     => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'emergency_relation'  => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'current_room_id'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'current_tenancy_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'planned_duration_months' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'planned_start_date'      => ['type' => 'DATE', 'null' => true],
            'planned_payment_scheme'  => ['type' => 'ENUM', 'constraint' => ['lunas', 'cicil'], 'default' => 'lunas', 'null' => true],
            'is_active'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('tenants');

        // 5. Tenancies (Contracts)
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'        => ['type' => 'INT', 'unsigned' => true],
            'room_id'          => ['type' => 'INT', 'unsigned' => true],
            'monthly_rate'     => ['type' => 'INT', 'unsigned' => true],
            'start_date'       => ['type' => 'DATE'],
            'end_date'         => ['type' => 'DATE'],
            'duration_months'  => ['type' => 'INT', 'unsigned' => true],
            'due_day_of_month' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 25],
            'initial_deposit'  => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'status'           => ['type' => 'ENUM', 'constraint' => ['active', 'ended'], 'default' => 'active'],
            'lease_type'       => ['type' => 'ENUM', 'constraint' => ['monthly', 'annual'], 'default' => 'monthly'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('room_id', 'rooms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('tenancies');

        // 6. Tenancy Audit Logs (Append-only history for extensions & manual corrections)
        $this->forge->addField([
            'id'                       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tenancy_id'               => ['type' => 'INT', 'unsigned' => true],
            'action_type'              => ['type' => 'ENUM', 'constraint' => ['initial', 'extension', 'correction', 'ended']],
            'actor_user_id'            => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'actor_name'               => ['type' => 'VARCHAR', 'constraint' => 120],
            'months_added'             => ['type' => 'INT', 'null' => true],
            'previous_start_date'      => ['type' => 'DATE', 'null' => true],
            'new_start_date'           => ['type' => 'DATE', 'null' => true],
            'previous_end_date'        => ['type' => 'DATE', 'null' => true],
            'new_end_date'             => ['type' => 'DATE', 'null' => true],
            'previous_duration_months' => ['type' => 'INT', 'null' => true],
            'new_duration_months'      => ['type' => 'INT', 'null' => true],
            'previous_monthly_rate'    => ['type' => 'INT', 'null' => true],
            'new_monthly_rate'         => ['type' => 'INT', 'null' => true],
            'added_cost'               => ['type' => 'INT', 'null' => true],
            'reason'                   => ['type' => 'VARCHAR', 'constraint' => 500],
            'created_at'               => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('tenancy_id', 'tenancies', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('tenancy_audit_logs');

        // 7. Bills
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'invoice_number'    => ['type' => 'VARCHAR', 'constraint' => 40],
            'tenancy_id'        => ['type' => 'INT', 'unsigned' => true],
            'tenant_id'         => ['type' => 'INT', 'unsigned' => true],
            'room_id'           => ['type' => 'INT', 'unsigned' => true],
            'period_label'      => ['type' => 'VARCHAR', 'constraint' => 80],
            'period_month'      => ['type' => 'VARCHAR', 'constraint' => 20],
            'total_amount'      => ['type' => 'INT', 'unsigned' => true],
            'paid_amount'       => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'remaining_amount'  => ['type' => 'INT', 'unsigned' => true],
            'due_date'          => ['type' => 'DATE'],
            'paid_at'           => ['type' => 'DATE', 'null' => true],
            'status'            => ['type' => 'ENUM', 'constraint' => ['unpaid', 'partial', 'paid'], 'default' => 'unpaid'],
            'installment_label' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('tenancy_id', 'tenancies', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('bills');

        // 8. Payments
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'receipt_number'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'bill_id'           => ['type' => 'INT', 'unsigned' => true],
            'tenancy_id'        => ['type' => 'INT', 'unsigned' => true],
            'tenant_id'         => ['type' => 'INT', 'unsigned' => true],
            'amount'            => ['type' => 'INT', 'unsigned' => true],
            'method'            => ['type' => 'ENUM', 'constraint' => ['transfer', 'cash'], 'default' => 'transfer'],
            'channel'           => ['type' => 'VARCHAR', 'constraint' => 80],
            'proof_path'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'note'              => ['type' => 'VARCHAR', 'constraint' => 400, 'null' => true],
            'status'            => ['type' => 'ENUM', 'constraint' => ['pending', 'confirmed', 'rejected'], 'default' => 'pending'],
            'rejection_reason'  => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'submitted_at'      => ['type' => 'DATETIME', 'null' => true],
            'confirmed_at'      => ['type' => 'DATETIME', 'null' => true],
            'confirmed_by_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('bill_id', 'bills', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('payments');

        // 9. Damage Reports
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'ticket_number'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'tenant_id'      => ['type' => 'INT', 'unsigned' => true],
            'room_id'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'location_type'  => ['type' => 'ENUM', 'constraint' => ['room', 'shared'], 'default' => 'room'],
            'location_label' => ['type' => 'VARCHAR', 'constraint' => 120],
            'title'          => ['type' => 'VARCHAR', 'constraint' => 140],
            'description'    => ['type' => 'TEXT'],
            'photos_json'    => ['type' => 'TEXT', 'null' => true],
            'status'         => ['type' => 'ENUM', 'constraint' => ['pending', 'in_progress', 'resolved'], 'default' => 'pending'],
            'admin_note'     => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'visit_schedule' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'reported_at'    => ['type' => 'DATETIME', 'null' => true],
            'in_progress_at' => ['type' => 'DATETIME', 'null' => true],
            'resolved_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('damage_reports');

        // 10. Guest Permits
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'        => ['type' => 'INT', 'unsigned' => true],
            'room_number'      => ['type' => 'VARCHAR', 'constraint' => 40],
            'guest_name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'relationship'     => ['type' => 'VARCHAR', 'constraint' => 80],
            'check_in_date'    => ['type' => 'DATE'],
            'check_out_date'   => ['type' => 'DATE'],
            'nights_count'     => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 1],
            'purpose'          => ['type' => 'VARCHAR', 'constraint' => 400],
            'id_photo_path'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'           => ['type' => 'ENUM', 'constraint' => ['pending', 'approved', 'rejected', 'cancelled'], 'default' => 'pending'],
            'reviewed_by_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'reviewed_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('guest_permits');

        // 11. Announcements
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'title'              => ['type' => 'VARCHAR', 'constraint' => 160],
            'body'               => ['type' => 'TEXT'],
            'category'           => ['type' => 'ENUM', 'constraint' => ['Penting', 'Info Kos', 'Keamanan', 'Lingkungan'], 'default' => 'Info Kos'],
            'affected_scope'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'estimated_duration' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'author_name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'published_date'     => ['type' => 'DATE'],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('announcements');
    }

    public function down()
    {
        $this->forge->dropTable('announcements', true);
        $this->forge->dropTable('guest_permits', true);
        $this->forge->dropTable('damage_reports', true);
        $this->forge->dropTable('payments', true);
        $this->forge->dropTable('bills', true);
        $this->forge->dropTable('tenancy_audit_logs', true);
        $this->forge->dropTable('tenancies', true);
        $this->forge->dropTable('tenants', true);
        $this->forge->dropTable('rooms', true);
        $this->forge->dropTable('kost_settings', true);
        $this->forge->dropTable('users', true);
    }
}
