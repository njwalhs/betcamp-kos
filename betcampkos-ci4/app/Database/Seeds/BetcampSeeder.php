<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BetcampSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        $passwordHash = password_hash('Betcamp#2026', PASSWORD_DEFAULT);

        // 1. Settings
        $this->db->table('kost_settings')->insert([
            'kost_name'            => 'Betcamp Kost',
            'address'              => 'Gg. Susuk 5 No.46, Padang Bulan, Medan',
            'manager_display_name' => 'Bik Alvaro',
            'panjar_percent'       => 10,
            'rules_json'           => json_encode([
                'Parkir motor gratis di dalam gerbang berpagar & CCTV 24 jam.',
                'Batas jam bertamu maksimal pukul 22.00 WIB demi kenyamanan bersama.',
                'Tamu menginap wajib konfirmasi melalui menu Izin Tamu di aplikasi (maks. 3 malam beruntun).',
            ]),
            'bank_name'            => 'BANK BCA',
            'account_number'       => '7210 8829 10',
            'account_holder'       => 'Alvaro Surbakti',
            'whatsapp_number'      => '6281234567890',
            'default_monthly_rate' => 420000,
            'updated_at'           => $now,
        ]);

        // 2. Users (1 Admin + 2 Sample Tenants)
        $this->db->table('users')->insertBatch([
            [
                'id'            => 1,
                'email'         => 'admin@betcamp.kost',
                'phone'         => '082213972005',
                'password_hash' => $passwordHash,
                'display_name'  => 'Bik Alvaro',
                'role'          => 'admin',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 2,
                'email'         => 'nadia.putri@gmail.com',
                'phone'         => '081277449900',
                'password_hash' => $passwordHash,
                'display_name'  => 'Nadia Putri',
                'role'          => 'tenant',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 3,
                'email'         => 'rina.sihombing@email.com',
                'phone'         => '081234567890',
                'password_hash' => $passwordHash,
                'display_name'  => 'Rina Sihombing',
                'role'          => 'tenant',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ]);

        // 3. Rooms
        $this->db->table('rooms')->insertBatch([
            [
                'id'                 => 1,
                'room_number'        => 'Kamar 01',
                'floor'              => 'Lantai 1',
                'monthly_rate'       => 420000,
                'facilities'         => 'AC 1/2 PK, springbed 120x200, lemari 2 pintu, meja belajar, kamar mandi dalam, WiFi 100 Mbps.',
                'photos_json'        => json_encode([]),
                'is_public'          => 1,
                'status'             => 'occupied',
                'current_tenancy_id' => 1,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'id'                 => 2,
                'room_number'        => 'Kamar 03',
                'floor'              => 'Lantai 1',
                'monthly_rate'       => 420000,
                'facilities'         => 'Lantai 1 dekat dapur & parkir, AC dingin, kasur springbed, lemari kayu 2 pintu, meja kerja, kamar mandi dalam.',
                'photos_json'        => json_encode([]),
                'is_public'          => 1,
                'status'             => 'available',
                'current_tenancy_id' => null,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'id'                 => 3,
                'room_number'        => 'Kamar 07',
                'floor'              => 'Lantai 2',
                'monthly_rate'       => 450000,
                'facilities'         => 'AC 1/2 PK, kasur queen, lemari 2 pintu, meja belajar, kamar mandi dalam water heater, WiFi 100 Mbps.',
                'photos_json'        => json_encode([]),
                'is_public'          => 0,
                'status'             => 'occupied',
                'current_tenancy_id' => 2,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'id'                 => 4,
                'room_number'        => 'Kamar 09',
                'floor'              => 'Lantai 2',
                'monthly_rate'       => 420000,
                'facilities'         => 'Lantai 2 pojok tenang, lemari cermin besar, meja belajar, AC dingin, balkon pribadi, WiFi 100 Mbps.',
                'photos_json'        => json_encode([]),
                'is_public'          => 1,
                'status'             => 'available',
                'current_tenancy_id' => null,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
        ]);

        // 4. Tenants
        $this->db->table('tenants')->insertBatch([
            [
                'id'                 => 1,
                'user_id'            => 3,
                'full_name'          => 'Rina Sihombing',
                'phone'              => '0812-3456-7890',
                'email'              => 'rina.sihombing@email.com',
                'occupation'         => 'Karyawan Swasta',
                'emergency_name'     => 'Budi Sihombing',
                'emergency_phone'    => '0813-8822-1904',
                'emergency_relation' => 'Kakak Kandung',
                'current_room_id'    => 1,
                'current_tenancy_id' => 1,
                'is_active'          => 1,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'id'                 => 2,
                'user_id'            => 2,
                'full_name'          => 'Nadia Putri',
                'phone'              => '0812-7744-9900',
                'email'              => 'nadia.putri@gmail.com',
                'occupation'         => 'Analis Keuangan',
                'emergency_name'     => 'Siti Rahma',
                'emergency_phone'    => '0812-9000-4411',
                'emergency_relation' => 'Orang Tua / Ibu',
                'current_room_id'    => 3,
                'current_tenancy_id' => 2,
                'is_active'          => 1,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'id'                 => 3,
                'user_id'            => null,
                'full_name'          => 'Budi Santoso',
                'phone'              => '0813-2200-1144',
                'email'              => 'budi.santoso@email.com',
                'occupation'         => 'Mahasiswa',
                'emergency_name'     => 'Slamet Santoso',
                'emergency_phone'    => '0812-3344-5566',
                'emergency_relation' => 'Orang Tua / Ayah',
                'current_room_id'    => null,
                'current_tenancy_id' => null,
                'is_active'          => 1,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
        ]);

        // 5. Tenancies
        $this->db->table('tenancies')->insertBatch([
            [
                'id'               => 1,
                'tenant_id'        => 1,
                'room_id'          => 1,
                'monthly_rate'     => 420000,
                'start_date'       => '2026-10-18',
                'end_date'         => '2027-01-18',
                'duration_months'  => 3,
                'due_day_of_month' => 18,
                'initial_deposit'  => 420000,
                'status'           => 'active',
                'lease_type'       => 'monthly',
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'id'               => 2,
                'tenant_id'        => 2,
                'room_id'          => 3,
                'monthly_rate'     => 450000,
                'start_date'       => '2026-01-01',
                'end_date'         => '2026-12-31',
                'duration_months'  => 12,
                'due_day_of_month' => 28,
                'initial_deposit'  => 500000,
                'status'           => 'active',
                'lease_type'       => 'annual',
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
        ]);

        // 6. Tenancy Audit Logs
        $this->db->table('tenancy_audit_logs')->insertBatch([
            [
                'tenancy_id'               => 1,
                'action_type'              => 'initial',
                'actor_user_id'            => 1,
                'actor_name'               => 'Bik Alvaro',
                'months_added'             => 2,
                'previous_start_date'      => null,
                'new_start_date'           => '2026-10-18',
                'previous_end_date'        => null,
                'new_end_date'             => '2026-12-18',
                'previous_duration_months' => null,
                'new_duration_months'      => 2,
                'previous_monthly_rate'    => null,
                'new_monthly_rate'         => 420000,
                'added_cost'               => 840000,
                'reason'                   => 'Pendaftaran sewa awal penghuni (2 bulan).',
                'created_at'               => '2026-10-18 09:00:00',
            ],
            [
                'tenancy_id'               => 1,
                'action_type'              => 'extension',
                'actor_user_id'            => 1,
                'actor_name'               => 'Bik Alvaro',
                'months_added'             => 1,
                'previous_start_date'      => null,
                'new_start_date'           => null,
                'previous_end_date'        => '2026-12-18',
                'new_end_date'             => '2027-01-18',
                'previous_duration_months' => 2,
                'new_duration_months'      => 3,
                'previous_monthly_rate'    => 420000,
                'new_monthly_rate'         => 420000,
                'added_cost'               => 420000,
                'reason'                   => 'Perpanjangan durasi sewa 1 bulan atas konfirmasi penghuni.',
                'created_at'               => '2026-11-28 10:15:00',
            ],
            [
                'tenancy_id'               => 2,
                'action_type'              => 'initial',
                'actor_user_id'            => 1,
                'actor_name'               => 'Bik Alvaro',
                'months_added'             => 12,
                'previous_start_date'      => null,
                'new_start_date'           => '2026-01-01',
                'previous_end_date'        => null,
                'new_end_date'             => '2026-12-31',
                'previous_duration_months' => null,
                'new_duration_months'      => 12,
                'previous_monthly_rate'    => null,
                'new_monthly_rate'         => 450000,
                'added_cost'               => 5400000,
                'reason'                   => 'Kontrak sewa tahunan Kamar 07.',
                'created_at'               => '2026-01-01 08:00:00',
            ],
        ]);

        // 7. Bills
        $this->db->table('bills')->insertBatch([
            [
                'id'                => 1,
                'invoice_number'    => '#INV-2026-0012',
                'tenancy_id'        => 1,
                'tenant_id'         => 1,
                'room_id'           => 1,
                'period_label'      => 'Desember 2026',
                'period_month'      => '2026-12',
                'total_amount'      => 1500000,
                'paid_amount'       => 500000,
                'remaining_amount'  => 1000000,
                'due_date'          => '2026-12-28',
                'status'            => 'partial',
                'installment_label' => 'Cicilan Aktif',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'id'                => 2,
                'invoice_number'    => '#INV-2026-0007',
                'tenancy_id'        => 2,
                'tenant_id'         => 2,
                'room_id'           => 3,
                'period_label'      => 'Sewa 12 Bulan (1 Jan 2026 - 31 Des 2026)',
                'period_month'      => '2026-12',
                'total_amount'      => 5000000,
                'paid_amount'       => 2500000,
                'remaining_amount'  => 2500000,
                'due_date'          => '2026-12-30',
                'status'            => 'partial',
                'installment_label' => 'Termin 1/2',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ]);

        // 8. Payments
        $this->db->table('payments')->insertBatch([
            [
                'receipt_number'    => 'KW-2026-0012',
                'bill_id'           => 1,
                'tenancy_id'        => 1,
                'tenant_id'         => 1,
                'amount'            => 500000,
                'method'            => 'cash',
                'channel'           => 'Tunai (Cash)',
                'note'              => 'Diterima langsung di ruang pengelola.',
                'status'            => 'confirmed',
                'submitted_at'      => '2026-12-01 09:30:00',
                'confirmed_at'      => '2026-12-01 09:30:00',
                'confirmed_by_name' => 'Bik Alvaro',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'receipt_number'    => null,
                'bill_id'           => 1,
                'tenancy_id'        => 1,
                'tenant_id'         => 1,
                'amount'            => 500000,
                'method'            => 'transfer',
                'channel'           => 'BCA Mobile',
                'note'              => 'Transfer cicilan ke-2 via BCA Mobile.',
                'status'            => 'pending',
                'submitted_at'      => '2026-12-10 14:22:00',
                'confirmed_at'      => null,
                'confirmed_by_name' => null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'receipt_number'    => 'KW-2026-0001',
                'bill_id'           => 2,
                'tenancy_id'        => 2,
                'tenant_id'         => 2,
                'amount'            => 2500000,
                'method'            => 'transfer',
                'channel'           => 'Bank BCA Transfer',
                'note'              => 'Panjar & Cicilan 1 Sewa Tahunan',
                'status'            => 'confirmed',
                'submitted_at'      => '2026-01-02 14:15:00',
                'confirmed_at'      => '2026-01-02 16:30:00',
                'confirmed_by_name' => 'Bik Alvaro',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ]);

        // 9. Damage Reports
        $this->db->table('damage_reports')->insertBatch([
            [
                'ticket_number'  => '#LPR-2026-0042',
                'tenant_id'      => 1,
                'room_id'        => 1,
                'location_type'  => 'room',
                'location_label' => 'Kamar 01',
                'title'          => 'AC tidak dingin keluar angin saja',
                'description'    => 'AC mengeluarkan angin biasa sejak kemarin malam. Mohon dicek freon atau filternya.',
                'photos_json'    => json_encode([]),
                'status'         => 'in_progress',
                'admin_note'     => 'Teknisi AC dijadwalkan besok pukul 09:00 WIB.',
                'visit_schedule' => 'Besok, 09:00 WIB',
                'reported_at'    => '2026-11-20 08:30:00',
                'in_progress_at' => '2026-11-20 14:15:00',
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
        ]);

        // 10. Guest Permits
        $this->db->table('guest_permits')->insertBatch([
            [
                'tenant_id'      => 2,
                'room_number'    => 'Kamar 07',
                'guest_name'     => 'Siti Aisyah',
                'relationship'   => 'Sepupu',
                'check_in_date'  => '2026-12-18',
                'check_out_date' => '2026-12-19',
                'nights_count'   => 1,
                'purpose'        => 'Menghadiri wisuda kampus di dekat lokasi kos.',
                'status'         => 'pending',
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
        ]);

        // 11. Announcements
        $this->db->table('announcements')->insertBatch([
            [
                'title'              => 'Jadwal Pengurasan Toren Air',
                'body'               => 'Pengurasan toren air lantai 2 akan dilakukan hari Sabtu pkl 09:00 - 12:00 WIB. Mohon tampung air secukupnya.',
                'category'           => 'Penting',
                'affected_scope'     => 'Lantai 2',
                'estimated_duration' => '3 Jam',
                'author_name'        => 'Pengelola',
                'published_date'     => '2026-12-10',
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
        ]);
    }
}
