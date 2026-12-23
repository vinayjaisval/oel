<?php

return [
    'accounts_year_max' => env('OEL_ACCOUNTS_YEAR_MAX', 2030),
    'company' => [
        'name' => 'Overseas Education Lane',
        'address' => 'Noida Sector-16 A 12/13, Noida-201301',
        'gstin' => '07AATCA2480C1Z0',
        'state_code' => '07',
        'email' => 'info@overseaseducationlane.com',
        'branch' => null,
    ],
    'gst_rate' => 18,
    'gst_inclusive' => true,
    'invoice_disclaimer' => 'Registration fee is non-refundable.',
    'states' => [
        'jammu and kashmir'=>'01', 'himachal pradesh'=>'02', 'punjab'=>'03', 'chandigarh'=>'04',
        'uttarakhand'=>'05', 'haryana'=>'06', 'delhi'=>'07', 'new delhi'=>'07', 'rajasthan'=>'08',
        'uttar pradesh'=>'09', 'bihar'=>'10', 'sikkim'=>'11', 'arunachal pradesh'=>'12',
        'nagaland'=>'13', 'manipur'=>'14', 'mizoram'=>'15', 'tripura'=>'16', 'meghalaya'=>'17',
        'assam'=>'18', 'west bengal'=>'19', 'jharkhand'=>'20', 'odisha'=>'21', 'orissa'=>'21',
        'chhattisgarh'=>'22', 'madhya pradesh'=>'23', 'gujarat'=>'24', 'dadra and nagar haveli and daman and diu'=>'26',
        'dadra and nagar haveli'=>'26', 'daman and diu'=>'26', 'maharashtra'=>'27', 'karnataka'=>'29',
        'goa'=>'30', 'lakshadweep'=>'31', 'kerala'=>'32', 'tamil nadu'=>'33', 'puducherry'=>'34',
        'andaman and nicobar islands'=>'35', 'telangana'=>'36', 'andhra pradesh'=>'37', 'ladakh'=>'38',
    ],

    // Universities tab: how many days since the later of updated_at/last_verified_at
    // before a university is flagged "needs update".
    'stale_days' => env('OEL_STALE_DAYS', 90),
];
