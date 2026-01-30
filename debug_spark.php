<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';

try {
    $code = CodeIgniter\Boot::bootSpark($paths);
    echo "bootSpark returned: " . var_export($code, true) . "\n";
} catch (Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
    echo $e->__toString() . "\n";
}
