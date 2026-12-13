<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fixed approval mailboxes
    |--------------------------------------------------------------------------
    |
    | Legal and MD are fixed recipients. They are snapshotted onto every
    | agreement when it is created, so changing these later does not rewrite
    | the routing history of existing agreements.
    |
    */

    'legal_email' => env('AGREEMENT_LEGAL_EMAIL', 'legal@example.com'),

    'md_email' => env('AGREEMENT_MD_EMAIL', 'md@example.com'),

    /*
    |--------------------------------------------------------------------------
    | Attachments
    |--------------------------------------------------------------------------
    */

    'disk' => env('AGREEMENT_DISK', 'local'),

    'attachment' => [
        'mimes' => ['pdf', 'docx'],
        'max_kb' => (int) env('AGREEMENT_ATTACHMENT_MAX_KB', 10240),
    ],

    'signed_file' => [
        'mimes' => ['pdf', 'docx', 'jpg', 'jpeg', 'png'],
        'max_kb' => (int) env('AGREEMENT_ATTACHMENT_MAX_KB', 10240),
    ],

    /*
    |--------------------------------------------------------------------------
    | Termination prior notice (days)
    |--------------------------------------------------------------------------
    |
    | Allowed values are 15-day steps. Null means the field was not supplied.
    |
    */

    'termination_notice_days' => [15, 30, 45, 60, 75, 90],

    /*
    |--------------------------------------------------------------------------
    | Contracting parties
    |--------------------------------------------------------------------------
    |
    | The first party is always Misumi India Pvt Ltd; the submitter picks the
    | office that signs. The second party is typed in free text.
    |
    */

    'first_party' => [
        'name' => env('AGREEMENT_FIRST_PARTY_NAME', 'Misumi India Pvt Ltd'),
        'offices' => [
            'pune' => 'Pune',
            'bangalore' => 'Bangalore',
            'gurgaon' => 'Gurgaon',
        ],
    ],

];
