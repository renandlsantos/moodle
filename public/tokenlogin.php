<?php
/**
 * Simple token login for Moodle
 * This file must be placed in the Moodle root directory
 */

require_once('../config.php');
require_once($CFG->libdir . '/authlib.php');

// Get token from URL
$token = optional_param('token', '', PARAM_ALPHANUM);

if (empty($token) || strlen($token) !== 64) {
    die('Invalid token');
}

// Find user with this token
$sql = "SELECT u.* 
        FROM {user} u
        JOIN {user_preferences} up1 ON u.id = up1.userid
        WHERE up1.name = 'login_token' 
        AND up1.value = :token
        AND u.deleted = 0
        AND u.suspended = 0";

$user = $DB->get_record_sql($sql, ['token' => $token]);

if (!$user) {
    die('Token not found or expired');
}

// Check token expiration
$expires = get_user_preferences('login_token_expires', 0, $user->id);
if ($expires < time()) {
    // Remove expired token
    unset_user_preference('login_token', $user->id);
    unset_user_preference('login_token_expires', $user->id);
    die('Token expired');
}

// Remove token (single use)
unset_user_preference('login_token', $user->id);
unset_user_preference('login_token_expires', $user->id);

// Login user
complete_user_login($user);

// Redirect to dashboard
redirect($CFG->wwwroot . '/my/');