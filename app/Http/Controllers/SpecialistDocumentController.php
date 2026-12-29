<?php

namespace App\Http\Controllers;

use App\Exports\SpecialistProjectExport;
use App\Models\CbmStation;
use App\Models\SpecialistProject;
use App\Models\User;
use App\Services\Auth\ModulePermissionService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SpecialistDocumentController extends Controller
{
    private function authorizeStationAccess(?User $user, SpecialistProject $project): void
    {
        $allowedStations = CbmStation::operationalStationsForUser($user);
        if ($allowedStations === null) {
            return;
        }

        $station = strtoupper(trim((string) $project->station));
        abort_unless(
            $station !== '' && in_array($station, $allowedStations, true),
            403,
            'Anda tidak memiliki akses station untuk dokumen ini.'
        );
    }

    public function export(Request $request): BinaryFileResponse
    {
        $scope = $request->query('scope') === 'all' ? 'all' : 'current';
        $allowedTabs = ['incoming', 'in_repair', 'robbing', 'ready', 'daily_us'];
        $rawTab = (string) $request->query('tab', 'in_repair');
        $activeTab = in_array($rawTab, $allowedTabs, true) ? $rawTab : 'in_repair';
        $search = trim((string) $request->query('search', ''));
        $station = strtoupper(trim((string) $request->query('station', '')));
        $priority = trim((string) $request->query('priority', ''));
        $dailyCheckDate = trim((string) $request->query('check_date', ''));
        $dailyCheckFilter = trim((string) $request->query('check_filter', 'all'));

        $allowedStations = CbmStation::operationalStationsForUser($request->user());
        if ($allowedStations !== null && $station !== '') {
            abort_unless(in_array($station, $allowedStations, true), 403, 'Station di luar cakupan akses Anda.');
        }

        $filename = $scope === 'all'
            ? 'Specialist Project All Tabs '.now()->format('Y-m-d').'.xlsx'
            : 'Specialist Project '.str_replace('_', ' ', $activeTab).' '.now()->format('Y-m-d').'.xlsx';

        return Excel::download(
            new SpecialistProjectExport(
                $scope,
                $activeTab,
                $search,
                $station,
                $priority,
                $dailyCheckDate,
                $dailyCheckFilter,
                $allowedStations
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    /**
     * Printable internal CFS-style Repair Order (RO) form for portal tracking (non-eMRO).
     */
    public function repairOrder(Request $request, SpecialistProject $project): View
    {
        $this->authorizeStationAccess($request->user(), $project);

        if (empty($project->ro_number)) {
            $generatedRo = SpecialistProject::generateRoNumber();
            $roStage = $project->ro_stage ?: SpecialistProject::RO_ISSUED;
            if (ModulePermissionService::canManage($request->user(), 'specialist')) {
                $project->forceFill([
                    'ro_number' => $generatedRo,
                    'ro_stage' => $roStage,
                ])->save();
            } else {
                $project->ro_number = $generatedRo;
                $project->ro_stage = $roStage;
            }
        }

        $project->load(['latestDailyCheck', 'asset', 'creator']);

        return view('print.specialist-repair-order', [
            'project' => $project,
        ]);
    }

    /**
     * Printable physical U/S (or Serviceable) part label tag to prevent unlabeled storage.
     */
    public function usTag(Request $request, SpecialistProject $project): View
    {
        $this->authorizeStationAccess($request->user(), $project);

        if (empty($project->us_tag_number)) {
            $generatedTag = SpecialistProject::generateUsTagNumber();
            if (ModulePermissionService::canManage($request->user(), 'specialist')) {
                $project->forceFill([
                    'us_tag_number' => $generatedTag,
                ])->save();
            } else {
                $project->us_tag_number = $generatedTag;
            }
        }

        return view('print.specialist-us-tag', [
            'project' => $project,
        ]);
    }
}
