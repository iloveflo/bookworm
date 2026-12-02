<?php

declare(strict_types=1);

define('ROOTDIR', dirname(__DIR__) . DIRECTORY_SEPARATOR);

if (!function_exists('mb_split')) {
    function mb_split(string $pattern, string $string, int $limit = -1): array|false
    {
        return preg_split('/' . str_replace('/', '\/', $pattern) . '/u', $string, $limit);
    }
}

require_once ROOTDIR . 'vendor/autoload.php';
require_once __DIR__ . '/TestRunner.php';

ob_start();
$runner = new TestRunner();

$suites = [
    'FunctionsTest' => require __DIR__ . '/FunctionsTest.php',
    'SessionGuardTest' => require __DIR__ . '/SessionGuardTest.php',
    'ProductModelTest' => require __DIR__ . '/ProductModelTest.php',
    'UserModelTest' => require __DIR__ . '/UserModelTest.php',
    'ModelsTest' => require __DIR__ . '/ModelsTest.php',
    'AuthControllerTest' => require __DIR__ . '/AuthControllerTest.php',
    'ManagementControllerTest' => require __DIR__ . '/ManagementControllerTest.php',
    'ControllersTest' => require __DIR__ . '/ControllersTest.php',
    'SePayServiceTest' => require __DIR__ . '/SePayServiceTest.php',
    'RoutesAndViewsTest' => require __DIR__ . '/RoutesAndViewsTest.php',
];

foreach ($suites as $name => $tests) {
    $runner->run($name, $tests);
}

$exitCode = $runner->summary();
ob_end_flush();
exit($exitCode);
