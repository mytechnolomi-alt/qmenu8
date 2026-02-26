<?php
/**
 * تنظیمات اصلی اپلیکیشن
 */
return [
    'name'       => 'QMenu',
    'url'        => 'http://localhost',
    'base_path'  => '',
    'debug'      => true,
    'timezone'   => 'Asia/Tehran',
    'locale'     => 'fa',
    'currency'   => 'تومان',
    'version'    => '1.0.0',
    'secret_key' => 'CHANGE_THIS_TO_RANDOM_STRING_64_CHARS',
    'per_page'   => 20,

    'upload_dir'      => 'uploads',
    'max_upload_size'  => 10 * 1024 * 1024,

    'mail' => [
        'driver' => 'smtp',
        'host'   => 'smtp.gmail.com',
        'port'   => 587,
        'user'   => '',
        'pass'   => '',
        'from'   => 'noreply@qmenu.ir',
        'name'   => 'QMenu',
    ],

    'sms' => [
        'driver'  => 'kavenegar',
        'api_key' => '',
    ],

    'payment' => [
        'driver'      => 'zarinpal',
        'merchant_id' => '',
        'sandbox'     => true,
    ],
];
