<?php
/**
 * Session Debug
 */
session_start();
echo "<h1>Session Debug</h1>";
echo "<h2>$_SESSION contents:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
echo "<h2>Session ID:</h2>";
echo "<p>" . session_id() . "</p>";
echo "<h2>Session Status:</h2>";
echo "<p>" . session_status() . " (";
if (session_status() == PHP_SESSION_NONE) echo "PHP_SESSION_NONE";
if (session_status() == PHP_SESSION_ACTIVE) echo "PHP_SESSION_ACTIVE";
if (session_status() == PHP_SESSION_DISABLED) echo "PHP_SESSION_DISABLED";
echo ")</p>";
echo "<h2>Cookie params:</h2>";
echo "<pre>";
print_r(session_get_cookie_params());
echo "</pre>";
// Test isLoggedIn function
if (function_exists('isLoggedIn')) {
    echo "<h2>isLoggedIn() test:</h2>";
    echo "<p>Result: " . (isLoggedIn() ? 'true' : 'false') . "</p>";
} else {
    echo "<p style='color:red'>isLoggedIn() function not found</p>";
}
// Let's see the isLoggedIn function definition
echo "<h2>isLoggedIn function definition:</h2>";
if (function_exists('isLoggedIn')) {
    $reflection = new ReflectionFunction('isLoggedIn');
    $fileName = $reflection->getFileName();
    $startLine = $reflection->getStartLine();
    $endLine = $reflection->getEndLine();
    echo "<p>Defined in: $fileName (lines $startLine-$endLine)</p>";
    // Read the function from file
    $lines = file($fileName);
    echo "<pre style='background:#f5f5f5; padding:10px;'>";
    for ($i = $startLine - 1; $i < $endLine; $i++) {
        echo htmlspecialchars($lines[$i]);
    }
    echo "</pre>";
}
?>
