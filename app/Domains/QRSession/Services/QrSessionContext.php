<?php

namespace App\Domains\QrSession\Services;

use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;

class QrSessionContext
{
    private ?QrSession $session = null;

    public function set(QrSession $session): void
    {
        $this->session = $session;
    }

    public function session(): ?QrSession
    {
        return $this->session;
    }

    public function table(): ?DiningTable
    {
        return $this->session?->table;
    }

    public function branch(): ?Branch
    {
        return $this->session?->branch;
    }

    public function restaurant(): ?Restaurant
    {
        return $this->session?->restaurant;
    }
}
