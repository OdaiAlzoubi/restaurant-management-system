<?php

namespace App\Domains\QrSession\Actions;

use App\Domains\QrSession\DTOs\QrScanResultDTO;
use App\Domains\QrSession\Exceptions\InvalidQrSessionException;
use App\Domains\QrSession\Exceptions\QrSessionClosedException;
use App\Domains\QrSession\Exceptions\QrSessionExpiredException;
use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Http\Request;

class HandleQrScanAction
{
    public function __construct(
        private ResolveOrCreateSessionAction $resolveOrCreate,
        private ValidateQrSessionAction $validate,
    ) {}

    public function execute(string $qrToken, ?string $clientToken = null, ?Request $request = null): QrScanResultDTO
    {
        $request ??= request();

        $table = DiningTable::query()
            ->where('qr_token', $qrToken)
            ->with('branch.restaurant')
            ->first();

        if ($table === null || $table->status === 'inactive') {
            return QrScanResultDTO::notFound();
        }

        $branch = $table->branch;

        if ($branch === null) {
            return QrScanResultDTO::notFound();
        }

        if (! $branch->is_active || ! $branch->restaurant?->is_active) {
            return QrScanResultDTO::unavailable($table, $branch);
        }

        if (is_string($clientToken) && $clientToken !== '') {
            try {
                $existing = $this->validate->execute($clientToken);

                if ($existing->dining_table_id === $table->id) {
                    return QrScanResultDTO::ready($existing, $clientToken);
                }
            } catch (InvalidQrSessionException|QrSessionExpiredException|QrSessionClosedException) {
            }
        }

        ['session' => $session, 'rawToken' => $rawToken] = $this->resolveOrCreate->execute($table, $request);

        return QrScanResultDTO::ready($session, $rawToken);
    }
}
