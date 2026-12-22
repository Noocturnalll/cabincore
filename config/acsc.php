<?php

/**
 * ACSC (Aircraft Cabin Surveillance Checklist), carried over unchanged from the Apps Script version.
 */
return [
    /** Each defect logged against an area takes this many points off that area's score (0-100, before weighting). */
    'defect_penalty' => 2,

    /** Photos allowed per defect. */
    'max_photos_per_defect' => 3,

    /** Surveyors offered in the form. */
    'surveyors' => ['Dila', 'Dina', 'Fajar', 'Dodi', 'Arfi', 'Iqbal', 'Deni', 'Jihan'],

    /** The group that exists only on aircraft whose operator starts with this (Business Class seats). */
    'business_class_group' => 'C CLASS SEAT',
    'business_class_operator_prefix' => 'BATIK',

    /** Grade thresholds: final score at or above the value gets the grade, else D. */
    'grades' => ['A' => 90, 'B' => 80, 'C' => 60],

    /** Quarterly KPI targets per surveyor carried over from the Apps Script version. */
    'kpi_target_label' => 'Q4',
    'kpi_targets' => [
        ['name' => 'Dina', 'target' => 27],
        ['name' => 'Dila', 'target' => 27],
        ['name' => 'Jihan', 'target' => 4],
        ['name' => 'Deni', 'target' => 28],
        ['name' => 'Dodi', 'target' => 28],
        ['name' => 'Fajar', 'target' => 27],
        ['name' => 'Iqbal', 'target' => 27],
        ['name' => 'Arfi', 'target' => 27],
    ],

    /** Map full ICT FINDING_MONITOR inspector names to ACSC surveyor short names. */
    'ict_surveyor_map' => [
        'FAJAR HARAHAP' => 'Fajar',
        'DINA RACHMAWATI' => 'Dina',
        'RM IQBAL' => 'Iqbal',
        'DENI ANDREANUS' => 'Deni',
        'MUHAMMAD ARFI ABDILLAH' => 'Arfi',
        'DODY WIRMAN' => 'Dodi',
        'JIHAN DWI TAMIRA' => 'Jihan',
        'KHUSNUL PADILA' => 'Dila',
    ],

    /** Area name, weight (%), and groups of items. A group with a null label has no sub-header. */
    'checklist' => [

        [
            'name' => 'COCKPIT',
            'weight' => 5,
            'groups' => [

                [
                    'label' => 'PILOT SEAT',
                    'items' => [
                        'COVERS',
                        'CUSHIONS',
                        'HARNESS',
                        'LIFEVEST POUCHES',
                        'AIR COND. LOUVERS',
                        'WINDOWS',
                        'SUNSHADES',
                        'ARMREST',
                    ],
                ],

                [
                    'label' => 'FO SEAT',
                    'items' => [
                        'COVERS',
                        'CUSHIONS',
                        'HARNESS',
                        'LIFEVEST POUCHES',
                        'AIR COND. LOUVERS',
                        'WINDOWS',
                        'SUNSHADES',
                        'ARMREST',
                    ],
                ],

                [
                    'label' => 'OBSERVER SEAT',
                    'items' => [
                        'COVERS',
                        'CUSHIONS',
                        'HARNESS',
                        'LIFEVEST POUCHES',
                        'AIR COND. LOUVERS',
                        'WINDOWS',
                        'SUNSHADES',
                    ],
                ],

                [
                    'label' => 'OTHERS',
                    'items' => [
                        'FLOORING',
                        'PLACARD (DECALS)',
                        'PEDESTALS',
                        'PANELS',
                    ],
                ],
            ],
        ],

        [
            'name' => 'CABIN',
            'weight' => 25,
            'groups' => [

                [
                    'label' => 'ATTENDANT SEAT',
                    'items' => [
                        'COVERS',
                        'CUSHIONS',
                        'HARNESS',
                        'LIFEVEST COMPARTMENT',
                        'FLASHLIGHT',
                        'PLACARD (DECALS)',
                        'AIR COND. LOUVERS',
                    ],
                ],

                [
                    'label' => 'C CLASS SEAT',
                    'items' => [
                        'SEAT BELTS',
                        'RECLINING',
                        'LEGREST',
                        'FOOTREST',
                        'LUMBAR',
                        'MEAL TABLES',
                        'ARMREST/ARMCAP',
                        'CUSHIONS',
                        'COVERS',
                        'DIAPHRAGMS',
                        'POCKETS',
                        'FAIRINGS',
                        'CONSOLES',
                    ],
                ],

                [
                    'label' => 'Y CLASS SEAT',
                    'items' => [
                        'SEAT BELTS',
                        'RECLINING',
                        'MEAL TABLES',
                        'ARMREST',
                        'ARMCAP',
                        'CUSHIONS',
                        'COVERS',
                        'DIAPHRAGMS',
                        'POCKETS',
                        'FAIRINGS',
                        'LIFEVEST POUCHES/BOX',
                    ],
                ],

                [
                    'label' => 'GENERAL',
                    'items' => [
                        'CARPETS',
                        'CURTAINS',
                        'TRACK COVERS',
                        'PHOTOLUMINESCENTS',
                        'DADO PANELS',
                        'SIDEWALL PANELS',
                        'PSU PANELS',
                        'AIR COND. LOUVERS',
                        'LUGGAGE BINS',
                        'NUMBERING',
                        'CEILING PANELS',
                        'WINDOW SHADES',
                        'WINDOW PANE',
                        'EMERG. HATCH COVERS',
                        'PLACARD (DECALS)',
                    ],
                ],

                [
                    'label' => 'LIGHTING',
                    'items' => [
                        'WINDOW LIGHTS',
                        'CEILING LIGHTS',
                        'BULLNOSE LIGHTS',
                        'READING LIGHTS',
                        'EMERG. LENS COVERS',
                    ],
                ],
            ],
        ],

        [
            'name' => 'LAVATORIES',
            'weight' => 25,
            'groups' => [

                [
                    'label' => 'DOOR',
                    'items' => [
                        'HANDLE',
                        'ASHTRAY',
                        'LOCK SYSTEM',
                        'GRILLE',
                        'FRAME SEALS',
                    ],
                ],

                [
                    'label' => 'WASHBASIN',
                    'items' => [
                        'FAUCETS',
                        'FILTERS',
                        'HANDSOAP DISPENSERS',
                        'FLAPPERS',
                    ],
                ],

                [
                    'label' => 'TOILETS',
                    'items' => [
                        'SHROUD',
                        'FLUSHING SYSTEM',
                    ],
                ],

                [
                    'label' => null,
                    'items' => [
                        'WASTE COMP.',
                        'FLOOR MATS',
                        'TRAMPLE/FOOTING',
                        'MIRRORS',
                        'MIRROR LIGHTS',
                        'TISSUE HOLDERS',
                        'PLACARD (DECALS)',
                    ],
                ],
            ],
        ],

        [
            'name' => 'GALLEYS',
            'weight' => 10,
            'groups' => [

                [
                    'label' => 'COMPARTMENTS',
                    'items' => [
                        'OVENS',
                        'COFFEE MAKERS',
                        'WATER BOILERS',
                        'DRAWERS',
                        'TROLLEYS',
                        'LATCHES',
                        'CURTAINS',
                        'FLOOR MATS',
                        'WASTE BINS',
                    ],
                ],
            ],
        ],

        [
            'name' => 'DOORS',
            'weight' => 10,
            'groups' => [

                [
                    'label' => null,
                    'items' => [
                        'HANDLE',
                        'LINNING',
                        'RED STRAPS',
                        'GIRT BARS',
                        'HOOK',
                        'RUBBER SEALS',
                    ],
                ],
            ],
        ],

        [
            'name' => 'OTHERS',
            'weight' => 10,
            'groups' => [

                [
                    'label' => null,
                    'items' => [
                        'FA PANELS (FAP)',
                    ],
                ],

                [
                    'label' => 'IFE SYSTEM',
                    'items' => [
                        'SERVERS',
                        'SCREEN MONITORS',
                        'MEDIA CONTENTS',
                    ],
                ],

                [
                    'label' => 'EMER. EQUIPMENTS',
                    'items' => [
                        'BRACKETS',
                        'VALIDITY/STICKERS',
                        'STOWAGE LATCHES',
                    ],
                ],

                [
                    'label' => null,
                    'items' => [
                        'DEMO KIT',
                        'ACCESSORIES POCKETS',
                    ],
                ],
            ],
        ],

        [
            'name' => 'EXTERIOR',
            'weight' => 15,
            'groups' => [

                [
                    'label' => null,
                    'items' => [
                        'RADOME',
                        'FUSELAGE',
                        'BELLY',
                        'WINGS UPPERS',
                        'WINGS LOWERS',
                        'WINGLETS',
                        'ENGINE COWLINGS',
                        'ENG. NOSE COWLINGS',
                        'ENG. SPINNER CONES',
                        'HORIZONTAL STAB.',
                        'VERTICAL STAB.',
                        'TAILSKID (BUMPER)',
                        'TAILCONES',
                        'PLACARD (DECALS)',
                    ],
                ],
            ],
        ],
    ],
];
