<?php

return [
    /** Same defaults as Master > Capacity Config, used when no target row is saved yet. */
    'default_targets' => ['JT' => 15, 'IU' => 18, 'ID' => 15],

    /** Painting hangar & line station capacity targets. */
    'painting_stations' => [
        ['code' => 'BTH', 'name' => 'Batam Aero Technic (Main Hangar)', 'cap' => 'Full Painting Line (4 A/C)', 'target' => 5],
        ['code' => 'CGK', 'name' => 'Soekarno-Hatta (Line Touch-Up & PPO)', 'cap' => 'Line Maintenance Touch-Up', 'target' => 3],
        ['code' => 'SUB', 'name' => 'Juanda Surabaya (Line Station)', 'cap' => 'Minor Peeling Repair', 'target' => 2],
        ['code' => 'DPS', 'name' => 'Ngurah Rai Denpasar (Line Station)', 'cap' => 'Minor Peeling Repair', 'target' => 1],
        ['code' => 'UPG', 'name' => 'Sultan Hasanuddin Makassar (Line Station)', 'cap' => 'Minor Peeling Repair', 'target' => 1],
    ],
];
