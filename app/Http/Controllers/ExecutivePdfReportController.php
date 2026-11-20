<?php

namespace App\Http\Controllers;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Services\Reports\ProductionExecutiveService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutivePdfReportController extends Controller
{
    /**
     * Render the official print-to-PDF Executive Production Summary.
     */
    public function __invoke(Request $request, ProductionExecutiveService $service): View
    {
        $startDate = $request->query('from') ?: now()->startOfMonth()->toDateString();
        $endDate = $request->query('to') ?: now()->toDateString();
        $requestedStation = $request->query('sta') ? strtoupper(trim((string) $request->query('sta'))) : null;
        $requestedKorhub = $request->query('korhub') ? trim((string) $request->query('korhub')) : null;

        $user = $request->user();
        $lockedStations = CbmStation::operationalStationsForUser($user);
        $userKorhubs = CbmStation::korhubsForUser($user);

        $effectiveFilter = null;
        $stationDisplay = null;
        $docSuffix = null;

        if ($lockedStations !== null) {
            if ($requestedStation !== null && in_array($requestedStation, $lockedStations, true)) {
                $effectiveFilter = $requestedStation;
                $stationDisplay = $requestedStation;
                $docSuffix = $requestedStation;
            } else {
                $effectiveFilter = $lockedStations;
                $korhubLabel = ! empty($userKorhubs) ? implode('+', $userKorhubs) : null;
                $stationDisplay = $korhubLabel
                    ? $korhubLabel.' ('.implode(', ', $lockedStations).')'
                    : implode(', ', $lockedStations);
                $docSuffix = $korhubLabel
                    ? preg_replace('/[^A-Z0-9]+/', '-', strtoupper($korhubLabel))
                    : implode('-', array_slice($lockedStations, 0, 3));
            }
        } elseif ($requestedKorhub !== null && array_key_exists($requestedKorhub, RoleHelper::KORHUB_STATIONS)) {
            $korhubStations = RoleHelper::KORHUB_STATIONS[$requestedKorhub];
            if ($requestedStation !== null && in_array($requestedStation, $korhubStations, true)) {
                $effectiveFilter = $requestedStation;
                $stationDisplay = $requestedStation;
                $docSuffix = $requestedStation;
            } else {
                $effectiveFilter = $korhubStations;
                $stationDisplay = $requestedKorhub.' ('.implode(', ', $korhubStations).')';
                $docSuffix = preg_replace('/[^A-Z0-9]+/', '-', strtoupper($requestedKorhub));
            }
        } elseif ($requestedStation !== null) {
            $effectiveFilter = $requestedStation;
            $stationDisplay = $requestedStation;
            $docSuffix = $requestedStation;
        }

        $report = $service->getProductionReport($startDate, $endDate, $effectiveFilter);

        $docNumber = 'LG-CBM-PRD-'.Carbon::parse($startDate)->format('Ymd').'-'.Carbon::parse($endDate)->format('Ymd');
        if ($docSuffix) {
            $docNumber .= '-'.$docSuffix;
        }

        return view('reports.executive-pdf', [
            'report' => $report,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'station' => $stationDisplay,
            'docNumber' => $docNumber,
            'printedAt' => now()->translatedFormat('d F Y, H:i').' WIB',
            'printedBy' => $user?->name ?? 'Administrator',
        ]);
    }
}
