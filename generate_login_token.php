<?php
/**
 * Generate Login Token Script
 * 
 * Generates secure tokens for user authentication via URL
 * Usage: php generate_login_token.php <username>
 */

// Check if running from command line
if (php_sapi_name() !== 'cli') {
    die('This script can only be run from command line');
}

// Basic argument validation
if ($argc < 2) {
    echo "Usage: php generate_login_token.php <username>\n";
    echo "Example: php generate_login_token.php admin\n";
    exit(1);
}

$username = trim($argv[1]);

if (empty($username)) {
    echo "Error: Username cannot be empty\n";
    exit(1);
}

// Set up Moodle environment
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/config.php');
require_once($CFG->libdir . '/clilib.php');

// Validate user exists
$user = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);
if (!$user) {
    echo "Error: User '{$username}' not found or is deleted\n";
    exit(1);
}

// Check if user is suspended
if ($user->suspended) {
    echo "Error: User '{$username}' is suspended\n";
    exit(1);
}

// Generate secure token
$token = bin2hex(random_bytes(32)); // 64 character hex string
$expires = time() + (24 * 60 * 60); // 24 hours from now

// Store token in database (using user preferences for simplicity)
set_user_preference('login_token', $token, $user->id);
set_user_preference('login_token_expires', $expires, $user->id);

// Generate login URL
$login_url = $CFG->wwwroot . '/login_embed.php?token=' . $token;

echo "Token generated successfully for user: {$username}\n";
echo "Token: {$token}\n";
echo "Expires: " . date('Y-m-d H:i:s', $expires) . "\n";
echo "Login URL: {$login_url}\n";
echo "\nNote: This token will expire in 24 hours\n";