<?php

namespace App\Http\Controllers;

use App\Exports\SpecialistProjectExport;
use App\Models\SpecialistProject;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SpecialistDocumentController extends Controller
{
    public function export(Request $request): BinaryFileResponse
    {
        $scope = $request->query('scope') === 'all' ? 'all' : 'current';
        $allowedTabs = ['incoming', 'in_repair', 'robbing', 'ready', 'daily_us'];
        $rawTab = (string) $request->query('tab', 'in_repair');
        $activeTab = in_array($rawTab, $allowedTabs, true) ? $rawTab : 'in_repair';
        $search = trim((string) $request->query('search', ''));
        $station = trim((string) $request->query('station', ''));
        $priority = trim((string) $request->query('priority', ''));
        $dailyCheckDate = trim((string) $request->query('check_date', ''));
        $dailyCheckFilter = trim((string) $request->query('check_filter', 'all'));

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
                $dailyCheckFilter
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }
    /**
     * Printable internal CFS-style Repair Order (RO) form for portal tracking (non-eMRO).
     */
    public function repairOrder(SpecialistProject $project): View
    {
        if (empty($project->ro_number)) {
            $project->forceFill([
                'ro_number' => SpecialistProject::generateRoNumber(),
                'ro_stage' => $project->ro_stage ?: SpecialistProject::RO_ISSUED,
            ])->save();
        }

        $project->load(['latestDailyCheck', 'asset', 'creator']);

        return view('print.specialist-repair-order', [
            'project' => $project,
        ]);
    }

    /**
     * Printable physical U/S (or Serviceable) part label tag to prevent unlabeled storage.
     */
    public function usTag(SpecialistProject $project): View
    {
        if (empty($project->us_tag_number)) {
            $project->forceFill([
                'us_tag_number' => SpecialistProject::generateUsTagNumber(),
            ])->save();
        }

        return view('print.specialist-us-tag', [
            'project' => $project,
        ]);
    }
}
