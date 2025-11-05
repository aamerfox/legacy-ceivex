<?php
return [
    'pdf' => [
        'enabled' => true,
        'binary'  => base_path('vendor/bin/wkhtmltopdf-amd64'),
        'timeout' => 3600,
        'options' => array(),
        'env'     => array(),
    ],
    'image' => [
        'enabled' => true,
        'binary'  => '/usr/local/bin/wkhtmltoimage',
        'timeout' => false,
        'options' => [],
        'env'     => [],
    ],
    'timeout' => 3600,
];