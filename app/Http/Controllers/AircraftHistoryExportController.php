<?php

namespace App\Http\Controllers;

use App\Exports\AircraftHistoryExport;
use App\Livewire\Aircraft\History;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AircraftHistoryExportController extends Controller
{
    public function pdf(Request $request): View
    {
        $payload = $this->resolvePayload($request);

        return view('reports.aircraft-history-pdf', [
            'payload' => $payload,
            'printedAt' => now()->translatedFormat('d F Y, H:i').' WIB',
            'printedBy' => $request->user()?->name ?? 'System',
        ]);
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $payload = $this->resolvePayload($request);
        $safeReg = preg_replace('/[^A-Z0-9\-]/', '', (string) $payload['reg']) ?: 'AIRCRAFT';
        $fileName = sprintf('Aircraft-History-%s-%s.xlsx', $safeReg, now()->format('Ymd'));

        return Excel::download(new AircraftHistoryExport($payload), $fileName);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePayload(Request $request): array
    {
        $reg = strtoupper(trim((string) $request->query('reg', '')));
        abort_if($reg === '', 404, 'Registrasi pesawat tidak ditemukan.');

        $periodDays = (int) $request->query('days', 7);
        $tab = (string) $request->query('tab', 'all');
        $module = (string) $request->query('mod', '');
        $station = (string) $request->query('sta', '');

        $component = new History;

        return $component->buildExportPayload(
            reg: $reg,
            periodDays: $periodDays,
            tab: $tab,
            module: $module,
            station: $station,
            user: $request->user(),
        );
    }
}
