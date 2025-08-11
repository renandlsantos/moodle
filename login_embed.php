<?php
/**
 * Login via URL Token
 * 
 * Allows users to login using a secure token passed via URL
 * Example: /login_embed.php?token=abc123...
 */

require_once(__DIR__ . '/config.php');
require_once($CFG->libdir . '/authlib.php');

$token = optional_param('token', '', PARAM_ALPHANUM);

// Validate token parameter
if (empty($token)) {
    print_error('invalidtoken', 'error', $CFG->wwwroot . '/login/', 'Missing token parameter');
}

// Token should be 64 characters (hex string)
if (strlen($token) !== 64) {
    print_error('invalidtoken', 'error', $CFG->wwwroot . '/login/', 'Invalid token format');
}

// Search for user with this token
$sql = "SELECT u.*, up1.value as token, up2.value as expires
        FROM {user} u
        JOIN {user_preferences} up1 ON up1.userid = u.id AND up1.name = 'login_token'
        JOIN {user_preferences} up2 ON up2.userid = u.id AND up2.name = 'login_token_expires'
        WHERE up1.value = ? AND u.deleted = 0 AND u.suspended = 0";

$user = $DB->get_record_sql($sql, [$token]);

if (!$user) {
    print_error('invalidtoken', 'error', $CFG->wwwroot . '/login/', 'Token not found or user inactive');
}

// Check token expiration
$expires = (int)$user->expires;
if (time() > $expires) {
    // Clean up expired token
    unset_user_preference('login_token', $user->id);
    unset_user_preference('login_token_expires', $user->id);
    print_error('tokenexpired', 'error', $CFG->wwwroot . '/login/', 'Token has expired');
}

// Verify user can login
if (!empty($user->auth)) {
    if (!is_enabled_auth($user->auth)) {
        print_error('errauthnotallowed', 'error', $CFG->wwwroot . '/login/', $user->auth);
    }
}

// Confirm user
if (!$user->confirmed && $user->auth === 'email') {
    print_error('confirmationpending', 'error', $CFG->wwwroot . '/login/');
}

// All checks passed - log the user in
complete_user_login($user);

// Clean up the token (one-time use)
unset_user_preference('login_token', $user->id);
unset_user_preference('login_token_expires', $user->id);

// Log the successful login
add_to_log(SITEID, 'user', 'login', "view.php?id={$user->id}&course=".SITEID, $user->id, 0, $user->id);

// Determine redirect URL
$wantsurl = optional_param('wantsurl', '', PARAM_LOCALURL);
if (!empty($wantsurl)) {
    $redirecturl = $wantsurl;
} else {
    // Default redirect to dashboard or site home
    $redirecturl = get_default_home_url();
}

// Success message and redirect
$fullname = fullname($user);
\core\notification::success(get_string('loginsuccessful', 'auth', $fullname));

redirect($redirecturl);