<?php

namespace App\Domains\Restaurant\Http\Controllers;

use App\Domains\Restaurant\Actions\RegenerateTableQrAction;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Services\QrCodeGeneratorService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TableQrController extends Controller
{
    public function __construct(
        private QrCodeGeneratorService $qrCodeGenerator,
        private RegenerateTableQrAction $regenerateQr,
    ) {}

    public function preview(DiningTable $table): Response
    {
        $this->authorize('view', $table);

        return response($this->qrCodeGenerator->previewSvg($table), 200, [
            'Content-Type' => 'image/svg+xml',
        ]);
    }

    public function download(DiningTable $table): StreamedResponse
    {
        $this->authorize('view', $table);

        return $this->qrCodeGenerator->downloadPng($table);
    }

    public function regenerate(DiningTable $table)
    {
        $this->authorize('regenerate', $table);

        $this->regenerateQr->regenerate($table, auth()->user());

        return redirect()
            ->route('admin.tables.index', $table->branch)
            ->with('status', __('QR code regenerated for table :number.', ['number' => $table->table_number]));
    }
}
