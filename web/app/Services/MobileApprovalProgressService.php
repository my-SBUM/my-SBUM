<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileApprovalProgressService
{
    public function forRequests(iterable $requests): array
    {
        $progress = [];
        $approvalReferences = [];

        foreach ($requests as $request) {
            $requestId = (string) $request->id;
            $attributes = method_exists($request, 'getAttributes')
                ? $request->getAttributes()
                : get_object_vars($request);
            $approvalId = \array_key_exists('approval_reference_id', $attributes)
                ? $request->approval_reference_id
                : $request->id;
            if ($approvalId !== null) {
                $approvalReferences[(string) $approvalId] = $requestId;
            }
            $progress[$requestId] = [
                'approval_stages' => [
                    ['stage' => 'Penanggung Jawab', 'status' => 'menunggu'],
                    ['stage' => 'PIC', 'status' => 'menunggu'],
                    ['stage' => 'Admin SBUM', 'status' => 'menunggu'],
                ],
                'rejected_by' => null,
                'reason' => $request->approval_reason ?? null,
            ];

            if (($request->status ?? null) === 'disetujui') {
                foreach ($progress[$requestId]['approval_stages'] as &$stage) {
                    $stage['status'] = 'disetujui';
                }
                unset($stage);
            } elseif (($request->status ?? null) === 'ditolak') {
                foreach ($progress[$requestId]['approval_stages'] as &$stage) {
                    $stage['status'] = 'belum_diketahui';
                }
                unset($stage);
            } elseif (($request->status ?? null) === 'dibatalkan') {
                foreach ($progress[$requestId]['approval_stages'] as &$stage) {
                    $stage['status'] = 'belum_diketahui';
                }
                unset($stage);
            }
        }

        if ($approvalReferences === [] || ! Schema::hasTable('notifikasis')) {
            return $progress;
        }

        $history = DB::table('notifikasis')
            ->where('sumber_tabel', 'peminjaman')
            ->whereIn('id_referensi', array_keys($approvalReferences))
            ->orderBy('id')
            ->get(['id_referensi', 'status_peminjaman', 'pesan']);

        foreach ($history as $entry) {
            $requestId = $approvalReferences[(string) $entry->id_referensi] ?? null;
            if ($requestId === null) {
                continue;
            }

            $item = &$progress[$requestId];
            $status = strtolower((string) $entry->status_peminjaman);

            if (str_contains($status, 'ditolak')) {
                $this->applyRejection($item, $status);
                if (preg_match('/alasan:\s*(.*)$/iu', (string) $entry->pesan, $matches)) {
                    $item['reason'] = trim($matches[1]);
                }
            } elseif (str_contains($status, 'dibatalkan')) {
                $item['rejected_by'] = $this->cancellationActor($status);
                if (preg_match('/alasan:\s*(.*)$/iu', (string) $entry->pesan, $matches)) {
                    $item['reason'] = trim($matches[1]);
                }
            } elseif (str_contains($status, 'disetujui final')) {
                $this->setStageStatuses($item, ['disetujui', 'disetujui', 'disetujui']);
            } elseif (str_contains($status, 'disetujui pic')) {
                $this->setStageStatuses($item, ['disetujui', 'disetujui', 'menunggu']);
            } elseif (str_contains($status, 'disetujui pj')) {
                $this->setStageStatuses($item, ['disetujui', 'menunggu', 'menunggu']);
            }

            unset($item);
        }

        return $progress;
    }

    private function cancellationActor(string $status): ?string
    {
        if (str_contains($status, 'kepala')) {
            return 'Kepala SBUM';
        }
        if (str_contains($status, 'penanggung jawab') || str_contains($status, 'pj')) {
            return 'Penanggung Jawab';
        }
        if (str_contains($status, 'pic')) {
            return 'PIC';
        }
        if (str_contains($status, 'admin')) {
            return 'Admin SBUM';
        }

        return null;
    }

    private function applyRejection(array &$progress, string $status): void
    {
        if (str_contains($status, 'penanggung jawab') || str_contains($status, 'pj')) {
            $this->setStageStatuses($progress, ['ditolak', 'menunggu', 'menunggu']);
            $progress['rejected_by'] = 'Penanggung Jawab';
        } elseif (str_contains($status, 'pic')) {
            $this->setStageStatuses($progress, ['disetujui', 'ditolak', 'menunggu']);
            $progress['rejected_by'] = 'PIC';
        } elseif (str_contains($status, 'admin') || str_contains($status, 'kepala')) {
            $this->setStageStatuses($progress, ['disetujui', 'disetujui', 'ditolak']);
            $progress['rejected_by'] = 'Admin SBUM';
        } else {
            $this->setStageStatuses($progress, [
                'belum_diketahui',
                'belum_diketahui',
                'belum_diketahui',
            ]);
        }
    }

    private function setStageStatuses(array &$progress, array $statuses): void
    {
        foreach ($statuses as $index => $status) {
            $progress['approval_stages'][$index]['status'] = $status;
        }
    }
}
