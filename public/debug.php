<?php
require_once __DIR__ . '/../vendor/autoload.php';

echo "<h1>Debug Test</h1>";
echo "Autoload working: ✅<br>";

try {
    require_once __DIR__ . '/../bootstrap/app.php';
    echo "Bootstrap loading: ✅<br>";
    
    $app = require __DIR__ . '/../bootstrap/app.php';
    echo "App instance created: ✅<br>";
    
    $container = $app->getContainer();
    echo "Container working: ✅<br>";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . ":" . $e->getLine();
}
?>