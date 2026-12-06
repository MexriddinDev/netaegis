<?php

declare(strict_types=1);

return [
    'demo_mode' => env('DEMO_MODE', true),
    'allow_public_scan' => env('SCAN_ALLOW_PUBLIC', false),
    'scan_driver' => env('SCAN_DRIVER', 'simulated'),
    'allow_real_scan' => true,
    'scan_max_targets' => 256,
    'scan_max_concurrency' => (int) env('SCAN_MAX_CONCURRENCY', 20),
    'scan_connect_timeout' => (float) env('SCAN_CONNECT_TIMEOUT', 1.5),
    'simulation_delay' => env('SCAN_SIMULATION_DELAY', true),
    'port_presets' => [
        'top100' => [20, 21, 22, 23, 25, 53, 67, 68, 69, 80, 81, 88, 110, 111, 113, 119, 123, 135, 137, 138, 139, 143, 161, 162, 179, 194, 389, 443, 445, 465, 500, 514, 515, 520, 548, 554, 587, 631, 636, 646, 873, 902, 989, 990, 993, 995, 1025, 1026, 1027, 1028, 1029, 1080, 1099, 1194, 1433, 1434, 1521, 1723, 1883, 1900, 2049, 2181, 2375, 2376, 3000, 3128, 3268, 3269, 3306, 3389, 3690, 4443, 5000, 5001, 5060, 5061, 5432, 5601, 5672, 5900, 5985, 5986, 6379, 6443, 7001, 7070, 8000, 8008, 8080, 8081, 8443, 8888, 9000, 9042, 9090, 9200, 9300, 9418, 11211, 27017],
        'top1000' => [...range(1, 1018), 1433, 1521, 3306, 3389, 5432, 5900],
    ],
    'sla_days' => ['critical' => 3, 'high' => 7, 'medium' => 30, 'low' => 90, 'info' => null],
    'os_end_of_life' => ['Windows 7', 'Windows Server 2008', 'Windows Server 2012', 'Ubuntu 16.04', 'Ubuntu 18.04', 'CentOS 6', 'CentOS 7', 'Debian 9', 'Debian 10'],
];
