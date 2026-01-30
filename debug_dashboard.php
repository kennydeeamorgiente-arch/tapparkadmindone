<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';

// Define an environment for bootConsole to avoid undefined ENVIRONMENT constant
if (! defined('ENVIRONMENT')) {
    define('ENVIRONMENT', 'development');
}

try {
    // Bootstrap console (initializes services without exiting)
    CodeIgniter\Boot::bootConsole($paths);

    // Instantiate the model and call the method
    $model = new App\Models\DashboardModel();
    $rows = $model->getRecentActivity(5);

    echo "getRecentActivity returned: " . var_export($rows, true) . "\n";

    $breakdown = $model->getActiveVehiclesBreakdown();
    echo "getActiveVehiclesBreakdown returned: " . var_export($breakdown, true) . "\n";

    // Test Reports subscription metrics
    $reportsModel = new App\Models\ReportsModel();
    $subs = $reportsModel->getSubscriptionMetrics();
    echo "Reports::getSubscriptionMetrics returned: " . var_export($subs, true) . "\n";
} catch (Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
    echo $e->__toString() . "\n";
}
