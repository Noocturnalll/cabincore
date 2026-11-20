<?php

/**
 * The monthly KPI scorecard & Monthly Report specification,
 * aligned with "Cabin Maintenance KPI - September 2026" (8 PIC sections, 24 KPI topics / 31 tracked rows).
 *
 *  section         PIC section key
 *  unit            'count' | 'percent'
 *  target          default monthly target (or quarterly target when cadence = 'quarter')
 *  annual_target   annual target reference from the PIC scorecard
 *  cadence         'month' (default) | 'quarter'
 *  source          computed source in App\Services\Kpi\KpiScorecard, or 'manual'
 */
return [
    'sections' => [
        'pembina' => 'Pembina CBM',
        'deputy' => 'Deputy CBM',
        'inspection' => 'PIC Production Inspection',
        'onduty' => 'PIC CBM On-Duty',
        'supporting' => 'PIC CBM Supporting',
        'station' => 'PIC CBM Station',
        'painting' => 'PIC Aircraft Painting',
        'cleaning' => 'PIC Aircraft Cleaning',
    ],

    'section_meta' => [
        'pembina' => ['title' => 'Pembina CBM', 'pic' => "Nu'man Erianda", 'emp_id' => '53030503'],
        'deputy' => ['title' => 'Deputy CBM', 'pic' => 'Moch. Abu Sofyan', 'emp_id' => '83064072'],
        'inspection' => ['title' => 'PIC Production Inspection', 'pic' => 'Bambang Yuliardi', 'emp_id' => '53020311'],
        'onduty' => ['title' => 'PIC CBM On-Duty', 'pic' => 'Ahmad Faturohman', 'emp_id' => '83099398'],
        'supporting' => ['title' => 'PIC CBM Supporting', 'pic' => 'Haris Afeni', 'emp_id' => '83119910'],
        'station' => ['title' => 'PIC CBM Station (Main & Out Sta)', 'pic' => 'M. Rokib / Wahjudi P. / Nanang M.', 'emp_id' => '83040043'],
        'painting' => ['title' => 'PIC Aircraft Painting', 'pic' => 'Nasrudin', 'emp_id' => '145340'],
        'cleaning' => ['title' => 'PIC Aircraft Cleaning', 'pic' => 'Jaka Suripto / Supriyatna', 'emp_id' => '83075251'],
    ],

    'kpis' => [
        // 1. Pembina CBM
        'dispatch_reliability' => ['section' => 'pembina', 'name' => 'Cabin Dispatch Reliability', 'unit' => 'percent', 'target' => 95, 'annual_target' => 95, 'source' => 'manual'],
        'dci_dce_rate' => ['section' => 'pembina', 'name' => 'DCI & DCE Rate', 'unit' => 'percent', 'target' => 93, 'annual_target' => 93, 'source' => 'dci_dce_rate'],

        // 2. Deputy CBM
        'manpower_utilization' => ['section' => 'deputy', 'name' => 'Manpower Utilization', 'unit' => 'percent', 'target' => 80, 'annual_target' => 80, 'source' => 'manpower_utilization'],
        'routine_surveillance' => ['section' => 'deputy', 'name' => 'Routine Surveillance', 'unit' => 'count', 'target' => 2, 'annual_target' => 24, 'source' => 'routine_surveillance'],
        'aircraft_healthy' => ['section' => 'deputy', 'name' => 'Aircraft Healthy Project', 'unit' => 'count', 'target' => 4, 'annual_target' => 24, 'source' => 'aircraft_healthy'],
        'nsrdi_pn_investigate' => ['section' => 'deputy', 'name' => 'NSRDI PN Investigation (<3 Days)', 'unit' => 'count', 'target' => 150, 'annual_target' => 1800, 'source' => 'nsrdi_pn_investigate'],
        'compliance_5r_closure' => ['section' => 'deputy', 'name' => '5R Compliance Finding Closure (<1 Day)', 'unit' => 'percent', 'target' => 100, 'annual_target' => 100, 'source' => 'manual'],

        // 3. PIC Production Inspection
        'dbi_aircraft' => ['section' => 'inspection', 'name' => 'Aircraft Beautification Inspection', 'unit' => 'count', 'target' => 65, 'annual_target' => 780, 'source' => 'dbi_aircraft'],

        // 4. PIC CBM On-Duty
        'wo_closure' => ['section' => 'onduty', 'name' => 'WO Closure', 'unit' => 'count', 'target' => 900, 'annual_target' => 10800, 'source' => 'wo_closed'],
        'stretcher_case' => ['section' => 'onduty', 'name' => 'Stretcher Case (Max Delay < 3)', 'unit' => 'percent', 'target' => 90, 'annual_target' => 90, 'source' => 'manual'],
        'ict_closure' => ['section' => 'onduty', 'name' => 'ICT Finding Closure', 'unit' => 'count', 'target' => 300, 'annual_target' => 3600, 'source' => 'ict_closed'],
        'dmi_closure' => ['section' => 'onduty', 'name' => 'DMI Closure', 'unit' => 'count', 'target' => 240, 'annual_target' => 2880, 'source' => 'dmi_closed'],
        'nsrdi_closure' => ['section' => 'onduty', 'name' => 'NSRDI Closure', 'unit' => 'count', 'target' => 1650, 'annual_target' => 19800, 'source' => 'nsrdi_closed'],

        // 5. PIC CBM Supporting
        'mandatory_training' => ['section' => 'supporting', 'name' => 'Mandatory Training (SMS & HF)', 'unit' => 'count', 'target' => 20, 'annual_target' => 240, 'source' => 'mandatory_training'],
        'type_rating_training' => ['section' => 'supporting', 'name' => 'CBM Type Rating Training (Level II)', 'unit' => 'count', 'target' => 15, 'annual_target' => 180, 'source' => 'type_rating_training'],
        'ife_content_update' => ['section' => 'supporting', 'name' => 'IFE Content Update (RAVE Cycle)', 'unit' => 'count', 'target' => 13, 'annual_target' => 52, 'cadence' => 'quarter', 'source' => 'manual'],
        'document_accuracy' => ['section' => 'supporting', 'name' => 'Document Accuracy', 'unit' => 'percent', 'target' => 90, 'annual_target' => 90, 'source' => 'document_accuracy'],

        // 6. PIC CBM Station
        'daily_check_rectification' => ['section' => 'station', 'name' => 'Daily Check & Finding Rectification', 'unit' => 'percent', 'target' => 90, 'annual_target' => 90, 'source' => 'daily_check_rectification'],
        'station_nsrdi_rate' => ['section' => 'station', 'name' => 'NSRDI Closure Rate', 'unit' => 'percent', 'target' => 95, 'annual_target' => 95, 'source' => 'nsrdi_rate'],
        'station_wo_rate' => ['section' => 'station', 'name' => 'WO Closure Rate', 'unit' => 'percent', 'target' => 95, 'annual_target' => 95, 'source' => 'wo_rate'],
        'rq_accuracy' => ['section' => 'station', 'name' => 'Accuracy Part Requisition (RQ Create)', 'unit' => 'percent', 'target' => 85, 'annual_target' => 85, 'source' => 'manual'],
        'daily_briefing' => ['section' => 'station', 'name' => 'Daily Briefing Compliance', 'unit' => 'percent', 'target' => 100, 'annual_target' => 100, 'source' => 'daily_briefing'],
        'daily_5r_checklist' => ['section' => 'station', 'name' => 'Daily 5R Checklist Compliance', 'unit' => 'count', 'target' => 4, 'annual_target' => 16, 'cadence' => 'quarter', 'source' => 'daily_5r_checklist'],

        // 7. PIC Aircraft Painting
        'cowling_repainting_id' => ['section' => 'painting', 'name' => 'Engine Cowling Repainting (Batik ID)', 'unit' => 'count', 'target' => 2, 'annual_target' => 24, 'source' => 'cowling_repainting_id'],
        'cowling_repainting_jt' => ['section' => 'painting', 'name' => 'Engine Cowling Repainting (Lion JT)', 'unit' => 'count', 'target' => 1, 'annual_target' => 12, 'source' => 'cowling_repainting_jt'],
        'lav_shroud_refurb' => ['section' => 'painting', 'name' => 'Lavatory Shroud Refurbishment (Wings IW)', 'unit' => 'count', 'target' => 2, 'annual_target' => 24, 'source' => 'manual'],
        'ppo_closing' => ['section' => 'painting', 'name' => 'PPO Finding Closing', 'unit' => 'count', 'target' => 100, 'annual_target' => 1200, 'source' => 'ppo_closing'],

        // 8. PIC Aircraft Cleaning
        'batik_lgt_improvement' => ['section' => 'cleaning', 'name' => 'Batik Air - Long GT Improvement', 'unit' => 'percent', 'target' => 97, 'annual_target' => 97, 'source' => 'batik_lgt_improvement'],
        'oven_refurbishment' => ['section' => 'cleaning', 'name' => 'Oven Rack & Tray Refurbishment', 'unit' => 'count', 'target' => 35, 'annual_target' => 420, 'source' => 'manual'],
        'general_cleaning' => ['section' => 'cleaning', 'name' => 'Aircraft General Cleaning', 'unit' => 'count', 'target' => 3000, 'annual_target' => 36000, 'source' => 'general_cleaning'],
        'aiec_5r_briefing' => ['section' => 'cleaning', 'name' => 'Regularly 5R Briefing (AIEC)', 'unit' => 'count', 'target' => 4, 'annual_target' => 16, 'cadence' => 'quarter', 'source' => 'aiec_5r_briefing'],
    ],

    /** Sections each role answers for; roles not listed see every section. */
    'role_sections' => [
        'PIC CBM' => ['inspection', 'onduty', 'station', 'supporting'],
        'PIC Out Sta A' => ['station'],
        'PIC Out Sta B' => ['station'],
        'PIC Painting' => ['painting'],
        'PIC AIEC' => ['pembina', 'cleaning'],
        'Admin AIEC' => ['pembina', 'cleaning'],
        'PIC Supporting' => ['supporting'],
        'Admin HC' => ['supporting'],
        'Admin Document' => ['supporting'],
        'Admin ICT' => ['onduty'],
        'PIC Finishing' => [],
    ],

    /** Roles that may enter manual values and change targets. */
    'editors' => ['Super Admin', 'Manager', 'Deputy'],
];
