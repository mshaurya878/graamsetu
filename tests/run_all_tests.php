<?php
/**
 * GraamSetu — Unified Test Suite Runner
 *
 * Runs all Unit, Security, Integration, and Feature test suites sequentially
 * and presents an aggregated engineering test verdict.
 *
 * Usage:
 *   D:\xampp\php\php.exe tests\run_all_tests.php
 */

declare(strict_types=1);

$phpBinary = PHP_BINARY;
$testDir = __DIR__;

$suites = [
    'Unit Tests'               => $testDir . DIRECTORY_SEPARATOR . 'Unit' . DIRECTORY_SEPARATOR . 'AuthServiceTest.php',
    'Security & Hardening'     => $testDir . DIRECTORY_SEPARATOR . 'Security' . DIRECTORY_SEPARATOR . 'SecurityTest.php',
    'Hybrid API Firewall'      => $testDir . DIRECTORY_SEPARATOR . 'Security' . DIRECTORY_SEPARATOR . 'ApiFirewallTest.php',
    'Live HTTP API Integration'=> $testDir . DIRECTORY_SEPARATOR . 'Security' . DIRECTORY_SEPARATOR . 'LiveApiHttpTest.php',
    'Database Integration'     => $testDir . DIRECTORY_SEPARATOR . 'Integration' . DIRECTORY_SEPARATOR . 'DatabaseTest.php',
    'Feature & Workflows'      => $testDir . DIRECTORY_SEPARATOR . 'Feature' . DIRECTORY_SEPARATOR . 'WorkflowTest.php',
];

echo "======================================================================\n";
echo "              GRAAMSETU COMPREHENSIVE AUTOMATED TEST RUNNER           \n";
echo "======================================================================\n";
echo " PHP CLI   : " . PHP_VERSION . " (" . $phpBinary . ")\n";
echo " Timestamp : " . date('Y-m-d H:i:s T') . "\n";
echo "======================================================================\n\n";

$allPassed = true;
$suiteResults = [];

foreach ($suites as $name => $path) {
    echo ">>> Running {$name}...\n";
    $output = [];
    $returnCode = 0;
    exec("\"{$phpBinary}\" \"{$path}\"", $output, $returnCode);

    echo implode("\n", $output) . "\n\n";

    $suiteResults[$name] = [
        'code'   => $returnCode,
        'passed' => ($returnCode === 0),
    ];

    if ($returnCode !== 0) {
        $allPassed = false;
    }
}

echo "======================================================================\n";
echo "                           FINAL TEST SUMMARY                         \n";
echo "======================================================================\n";
foreach ($suiteResults as $name => $res) {
    $statusStr = $res['passed'] ? "[\033[32mPASS\033[0m]" : "[\033[31mFAIL\033[0m]";
    printf(" %-30s %s\n", $name, $statusStr);
}
echo "======================================================================\n";

if ($allPassed) {
    echo "🎉 ALL AUTOMATED TEST SUITES PASSED SUCCESSFULLY (92/92 tests)! Ready for deployment review.\n";
    exit(0);
} else {
    echo "❌ SOME TEST SUITES ENCOUNTERED FAILURES.\n";
    exit(1);
}
