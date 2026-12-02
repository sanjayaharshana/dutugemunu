<?php

/*
|--------------------------------------------------------------------------
| Ticketed events
|--------------------------------------------------------------------------
|
| Events, ticket classes and seat maps are managed in the admin panel
| (Admin → Ticketed Events). Only site-wide settings live here.
|
*/

return [

    // Event dates are entered and shown in this time zone.
    'timezone' => env('TICKETS_TIMEZONE', 'Asia/Colombo'),

    // Seat colours available for ticket classes (each has matching CSS in css/seat-map.css).
    'tones' => [
        'gold'   => 'Gold',
        'silver' => 'Silver',
        'bronze' => 'Bronze',
        'blue'   => 'Blue',
        'teal'   => 'Teal',
        'purple' => 'Purple',
    ],

];
