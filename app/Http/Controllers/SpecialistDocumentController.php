<?php

namespace App\Http\Controllers;

use App\Models\SpecialistProject;
use Illuminate\View\View;

class SpecialistDocumentController extends Controller
{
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
