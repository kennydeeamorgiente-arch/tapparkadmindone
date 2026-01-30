<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';

try {
    // Use bootConsole to avoid exit() behaviour
    CodeIgniter\Boot::bootConsole($paths);
    echo "BOOT_CONSOLE_OK\n";
    // Initialize console to inspect available commands
    $reflection = new ReflectionClass(CodeIgniter\CLI\Console::class);
    $console = $reflection->newInstance();
    $console->showHeader(false);
    echo "Console initialized\n";
} catch (Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
    echo $e->__toString() . "\n";
}
