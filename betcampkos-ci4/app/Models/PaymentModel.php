<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'receipt_number',
        'bill_id',
        'tenancy_id',
        'tenant_id',
        'amount',
        'method',
        'channel',
        'proof_path',
        'note',
        'status',
        'rejection_reason',
        'submitted_at',
        'confirmed_at',
        'confirmed_by_name',
    ];

    /**
     * Pastikan panjar awal (initial_deposit) yang sudah dibayarkan pada kontrak
     * selalu tercatat sebagai transaksi confirmed di tabel payments agar masuk Rekap & Kuitansi.
     */
    public function syncUnrecordedInitialDeposits(string $actorName = 'Pengelola'): void
    {
        $db        = db_connect();
        $tenancies = $db->table('tenancies')->where('initial_deposit >', 0)->get()->getResultArray();
        if (empty($tenancies)) {
            return;
        }

        $confirmedCount = (int) $this->where('status', 'confirmed')->countAllResults();

        foreach ($tenancies as $tenancy) {
            $tenancyId = (int) ($tenancy['id'] ?? 0);
            $deposit   = (int) ($tenancy['initial_deposit'] ?? 0);
            if ($tenancyId <= 0 || $deposit <= 0) {
                continue;
            }

            $bills = $db->table('bills')
                ->where('tenancy_id', $tenancyId)
                ->where('paid_amount >', 0)
                ->orderBy('due_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            if (empty($bills)) {
                continue;
            }

            $existingPayments = $db->table('payments')
                ->where('tenancy_id', $tenancyId)
                ->where('status', 'confirmed')
                ->get()
                ->getResultArray();

            $paidRecordedTotal = 0;
            $recordedByBill    = [];
            foreach ($existingPayments as $ep) {
                $amt = (int) ($ep['amount'] ?? 0);
                $paidRecordedTotal += $amt;
                $bId = (int) ($ep['bill_id'] ?? 0);
                $recordedByBill[$bId] = ($recordedByBill[$bId] ?? 0) + $amt;
            }

            if ($paidRecordedTotal >= $deposit) {
                continue;
            }

            $remainingToRecord = $deposit - $paidRecordedTotal;
            $payTs             = ! empty($tenancy['created_at'])
                ? (string) $tenancy['created_at']
                : ((! empty($tenancy['start_date']) ? (string) $tenancy['start_date'] : date('Y-m-d')) . ' 09:00:00');

            foreach ($bills as $b) {
                if ($remainingToRecord <= 0) {
                    break;
                }
                $billId = (int) ($b['id'] ?? 0);
                if (! empty($recordedByBill[$billId])) {
                    continue;
                }
                $amt = min((int) ($b['paid_amount'] ?? 0), $remainingToRecord);
                if ($amt <= 0) {
                    continue;
                }

                $confirmedCount++;
                $receiptNo = 'KW-' . date('Y') . '-' . str_pad((string) ($confirmedCount + 13), 4, '0', STR_PAD_LEFT);
                $this->insert([
                    'receipt_number'    => $receiptNo,
                    'bill_id'           => $billId,
                    'tenancy_id'        => $tenancyId,
                    'tenant_id'         => (int) ($b['tenant_id'] ?? $tenancy['tenant_id']),
                    'amount'            => $amt,
                    'method'            => 'transfer',
                    'channel'           => 'Transfer Bank (Panjar Awal)',
                    'note'              => 'Pembayaran panjar awal kontrak sewa.',
                    'status'            => 'confirmed',
                    'submitted_at'      => $payTs,
                    'confirmed_at'      => $payTs,
                    'confirmed_by_name' => $actorName !== '' ? $actorName : 'Pengelola',
                ]);
                $remainingToRecord -= $amt;
            }
        }
    }
}
