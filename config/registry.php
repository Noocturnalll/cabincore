<?php

/**
 * Registry modules: simple record lists (Airport Pass, Training, Assessment, Form, Org Chart).
 * One generic page (App\Livewire\Modules\Registry\Index) renders every module from this file, so adding a module
 * is a config entry plus `php artisan db:seed --class=RegistryPermissionSeeder`.
 *
 *  group    sidebar group
 *  title    field key copied to the searchable title column
 *  due      optional date field key watched for expiry; yellow/red are windows in months before the date
 *  columns  field keys shown in the table (the due field is always shown last, with its colour marker)
 *  fields   key => [label, type: text|textarea|date|number|select, required, options]
 *
 * Permissions per module: registry.<key>.view and registry.<key>.manage; registry.view_all sees every division.
 */
return [
    'groups' => [
        'dev-ga' => 'Development & GA',
        'organisasi' => 'Organization & Assessment',
    ],

    'modules' => [
        'pas' => [
            'group' => 'dev-ga',
            'label' => 'Airport Pass',
            'subtitle' => 'Employee Airport Pass numbers, area codes, and validity expiry.',
            'title' => 'holder',
            'due' => 'valid_until',
            'early' => 3,
            'yellow' => 2,
            'red' => 1,
            'columns' => ['nik', 'holder', 'airport', 'codes', 'pas_no'],
            'fields' => [
                'nik' => ['ID', 'text', false],
                'holder' => ['Employee Name', 'text', true],
                'airport' => ['Airport / Station', 'text', true],
                'codes' => ['PAS Area Code', 'text', false],
                'pas_no' => ['PAS No.', 'text', false],
                'pas_type' => ['PAS Type', 'select', false, ['Tetap', 'Sementara']],
                'valid_until' => ['PAS Valid Until', 'date', true],
                'notes' => ['Notes', 'textarea', false],
            ],
        ],
        'training' => [
            'group' => 'dev-ga',
            'label' => 'Training Records',
            'subtitle' => 'Training history and certificate validity.',
            'title' => 'employee',
            'due' => 'valid_until',
            'early' => 3,
            'yellow' => 2,
            'red' => 1,
            'columns' => ['employee', 'training', 'provider', 'training_date', 'attendance_status', 'absence_reason', 'cert_no'],
            'fields' => [
                'employee' => ['Employee Name', 'text', true],
                'nik' => ['ID', 'text', false],
                'training' => ['Training Name', 'text', true],
                'provider' => ['Provider', 'text', false],
                'training_date' => ['Training Date', 'date', true],
                'attendance_status' => ['Attendance Status', 'select', false, ['Hadir', 'Tidak Hadir', 'Terjadwal']],
                'absence_reason' => ['Absence Reason', 'select', false, [
                    'Sakit',
                    'Dinas / Tugas Operasional',
                    'Izin',
                    'Cuti',
                    'Jadwal Bentrok',
                    'Tanpa Keterangan',
                    'Others',
                ]],
                'absence_notes' => ['Absence Notes', 'text', false],
                'cert_no' => ['Certificate No.', 'text', false],
                'valid_until' => ['Valid Until', 'date', false],
                'notes' => ['Notes', 'textarea', false],
            ],
        ],
        'assess_internal' => [
            'group' => 'organisasi',
            'label' => 'Internal Assessment',
            'subtitle' => 'Internal employee assessment evaluations, scores, and validity expiry.',
            'title' => 'employee',
            'due' => 'valid_until',
            'early' => 3,
            'yellow' => 2,
            'red' => 1,
            'columns' => ['employee', 'period', 'score', 'grade', 'assessor'],
            'fields' => [
                'nik' => ['ID', 'text', false],
                'employee' => ['Employee Name', 'text', true],
                'station' => ['Station', 'text', false],
                'period' => ['Period', 'text', true],
                'score' => ['Score', 'number', true],
                'grade' => ['Grade', 'select', false, ['A', 'B', 'C', 'D']],
                'assessor' => ['Assessor', 'text', false],
                'valid_until' => ['Valid Until', 'date', false],
                'notes' => ['Notes', 'textarea', false],
            ],
        ],
        'assess_hc' => [
            'group' => 'organisasi',
            'label' => 'HC Assessment',
            'subtitle' => 'Human Capital assessment evaluations, scores, and validity expiry.',
            'title' => 'employee',
            'due' => 'valid_until',
            'early' => 3,
            'yellow' => 2,
            'red' => 1,
            'columns' => ['employee', 'period', 'score', 'grade', 'assessor'],
            'fields' => [
                'nik' => ['ID', 'text', false],
                'employee' => ['Employee Name', 'text', true],
                'station' => ['Station', 'text', false],
                'period' => ['Period', 'text', true],
                'score' => ['Score', 'number', true],
                'grade' => ['Grade', 'select', false, ['A', 'B', 'C', 'D']],
                'assessor' => ['Assessor', 'text', false],
                'valid_until' => ['Valid Until', 'date', false],
                'notes' => ['Notes', 'textarea', false],
            ],
        ],
        'form' => [
            'group' => 'organisasi',
            'label' => 'Employee Forms',
            'subtitle' => 'Controlled working forms, revisions, links, and downloadable files.',
            'title' => 'form_name',
            'columns' => ['form_name', 'form_no', 'revision', 'link'],
            'fields' => [
                'form_name' => ['Form Name', 'text', true],
                'form_no' => ['Form No.', 'text', false],
                'revision' => ['Revision', 'text', false],
                'link' => ['Link / File Location', 'text', false],
                'notes' => ['Notes', 'textarea', false],
            ],
        ],
        'orgchart' => [
            'group' => 'organisasi',
            'label' => 'Organization Chart',
            'subtitle' => 'Organization hierarchy and reporting lines.',
            'title' => 'person',
            'columns' => ['level', 'person', 'position', 'reports_to'],
            'fields' => [
                'level' => ['Level (1 = Highest)', 'number', true],
                'person' => ['Name', 'text', true],
                'position' => ['Position', 'text', true],
                'reports_to' => ['Reports To', 'text', false],
            ],
        ],
    ],
];
