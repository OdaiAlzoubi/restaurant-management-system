<?php

namespace App\Domains\QrSession\DTOs;

use App\Domains\QrSession\Enums\QrScanResultStatus;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;

readonly class QrScanResultDTO
{
    public function __construct(
        public QrScanResultStatus $status,
        public ?DiningTable $table = null,
        public ?Branch $branch = null,
        public ?QrSession $session = null,
        public ?string $rawToken = null,
    ) {}

    public static function notFound(): static
    {
        return new static(status: QrScanResultStatus::NotFound);
    }

    public static function unavailable(DiningTable $table, Branch $branch): static
    {
        return new static(
            status: QrScanResultStatus::Unavailable,
            table: $table,
            branch: $branch,
        );
    }

    public static function ready(QrSession $session, string $rawToken): static
    {
        return new static(
            status: QrScanResultStatus::SessionReady,
            table: $session->table,
            branch: $session->branch,
            session: $session,
            rawToken: $rawToken,
        );
    }
}
