<?php

namespace App\Http\Controllers;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\RosterScheduleRequest;
use App\Services\Roster\RosterManpowerService;
use Illuminate\View\View;

class SpdSlipController extends Controller
{
    /**
     * Render the official printable Official Travel (SPD) Assignment Slip.
     */
    public function __invoke(RosterScheduleRequest $scheduleRequest, RosterManpowerService $manpowerService): View
    {
        abort_unless($scheduleRequest->module_type === RosterScheduleRequest::MODULE_SPD, 404);

        $user = auth()->user();
        abort_unless($user !== null, 403);

        $isGlobalScope = $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)
            || $user->canAny(['registry.view_all', 'hr.view_all', 'workforce.approve']);

        if (! $isGlobalScope) {
            $isOwnSlip = strtoupper(trim((string) $user->nik)) !== ''
                && strtoupper(trim((string) $user->nik)) === strtoupper(trim((string) $scheduleRequest->employee_nik));

            if (! $isOwnSlip) {
                $allowedStations = CbmStation::hrStationsForUser($user);
                $targetStation = strtoupper(trim((string) $scheduleRequest->station));

                abort_unless(
                    is_array($allowedStations) && $targetStation !== '' && in_array($targetStation, $allowedStations, true),
                    403
                );
            }
        }

        $scheduleRequest->loadMissing([
            'requester:id,name',
            'approver:id,name',
            'rejector:id,name',
            'employee.division:id,name',
        ]);

        $nikKey = strtoupper(trim((string) $scheduleRequest->employee_nik));
        $profileMap = $nikKey !== '' ? $manpowerService->resolveEmployeeProfileMap([$nikKey]) : [];
        $profile = $profileMap[$nikKey] ?? null;

        return view('reports.spd-slip', [
            'spd' => $scheduleRequest,
            'divisionName' => $scheduleRequest->employee?->division?->name ?? ($profile['division'] ?? '-'),
            'positionName' => $scheduleRequest->employee?->job_title ?? ($profile['position'] ?? '-'),
            'printedAt' => now()->format('d M Y H:i').' WIB',
            'printedBy' => $user?->name ?? 'System',
        ]);
    }
}
