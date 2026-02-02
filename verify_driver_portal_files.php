<?php
/**
 * Driver Portal Files Verification Script
 *
 * This script verifies that all required driver-portal files exist
 * and contain the necessary content.
 */

echo "=== DRIVER PORTAL FILES VERIFICATION ===\n\n";

$requiredFiles = [
    '/home/engine/project/driver-portal/index.php',
    '/home/engine/project/driver-portal/profile.php',
    '/home/engine/project/driver-portal/vehicle.php',
    '/home/engine/project/driver-portal/earnings.php',
    '/home/engine/project/driver-portal/notifications.php',
];

$additionalFiles = [
    '/home/engine/project/driver-portal/driver-layout.php',
    '/home/engine/project/driver-portal/init.php',
    '/home/engine/project/driver-portal/css/driver-portal.css',
    '/home/engine/project/driver-portal/js/driver-portal.js',
];

$allPassed = true;

// Check required files
echo "1. REQUIRED PHP FILES:\n";
foreach ($requiredFiles as $file) {
    $exists = file_exists($file);
    $readable = is_readable($file);
    $status = $exists && $readable ? '✅' : '❌';

    if (!$exists || !$readable) {
        $allPassed = false;
    }

    echo "   {$status} " . basename($file);
    if ($exists) {
        $size = filesize($file);
        echo " (" . number_format($size) . " bytes)";
    } else {
        echo " [MISSING]";
    }
    echo "\n";
}

// Check additional files
echo "\n2. ADDITIONAL FILES:\n";
foreach ($additionalFiles as $file) {
    $exists = file_exists($file);
    $readable = is_readable($file);
    $status = $exists && $readable ? '✅' : '❌';

    if (!$exists || !$readable) {
        $allPassed = false;
    }

    echo "   {$status} " . basename($file);
    if ($exists) {
        $size = filesize($file);
        echo " (" . number_format($size) . " bytes)";
    } else {
        echo " [MISSING]";
    }
    echo "\n";
}

// Check PHP syntax for required files
echo "\n3. PHP SYNTAX CHECK:\n";
foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        $output = [];
        $returnCode = 0;
        exec("php -l " . escapeshellarg($file) . " 2>&1", $output, $returnCode);

        $status = $returnCode === 0 ? '✅' : '❌';
        echo "   {$status} " . basename($file);

        if ($returnCode !== 0) {
            $allPassed = false;
            echo " [SYNTAX ERROR: " . implode(' ', $output) . "]";
        } else {
            echo " [OK]";
        }
        echo "\n";
    }
}

// Check for essential content in each file
echo "\n4. ESSENTIAL CONTENT CHECK:\n";

$contentChecks = [
    'index.php' => [
        'session_start',
        'config.php',
        'driver',
    ],
    'profile.php' => [
        'session_start',
        'config.php',
    ],
    'vehicle.php' => [
        'session_start',
        'config.php',
    ],
    'earnings.php' => [
        'session_start',
        'config.php',
    ],
    'notifications.php' => [
        'session_start',
        'config.php',
    ],
];

foreach ($contentChecks as $filename => $requiredPatterns) {
    $filepath = '/home/engine/project/driver-portal/' . $filename;
    if (file_exists($filepath)) {
        $content = file_get_contents($filepath);
        $missing = [];

        foreach ($requiredPatterns as $pattern) {
            if (strpos($content, $pattern) === false) {
                $missing[] = $pattern;
            }
        }

        $status = empty($missing) ? '✅' : '❌';
        echo "   {$status} {$filename}";

        if (!empty($missing)) {
            $allPassed = false;
            echo " [MISSING: " . implode(', ', $missing) . "]";
        } else {
            echo " [OK]";
        }
        echo "\n";
    } else {
        echo "   ❌ {$filename} [FILE NOT FOUND]\n";
        $allPassed = false;
    }
}

// Check git tracking
echo "\n5. GIT TRACKING CHECK:\n";
$gitFiles = shell_exec('git ls-files driver-portal/');
$gitFilesArray = explode("\n", trim($gitFiles));

$requiredGitFiles = [
    'driver-portal/index.php',
    'driver-portal/profile.php',
    'driver-portal/vehicle.php',
    'driver-portal/earnings.php',
    'driver-portal/notifications.php',
];

foreach ($requiredGitFiles as $file) {
    $tracked = in_array($file, $gitFilesArray);
    $status = $tracked ? '✅' : '❌';

    if (!$tracked) {
        $allPassed = false;
    }

    echo "   {$status} {$file} [{$tracked ? 'TRACKED' : 'NOT TRACKED'}]\n";
}

// Final summary
echo "\n" . str_repeat("=", 50) . "\n";
if ($allPassed) {
    echo "✅ ALL CHECKS PASSED\n";
    echo "\nThe driver-portal files are ready for Docker build.\n";
    echo "All files exist, are readable, have valid PHP syntax,\n";
    echo "contain essential content, and are tracked in git.\n";
    exit(0);
} else {
    echo "❌ SOME CHECKS FAILED\n";
    echo "\nPlease review the errors above and fix them before building.\n";
    exit(1);
}
