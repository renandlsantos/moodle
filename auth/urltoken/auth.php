<?php
/**
 * URL Token Authentication Plugin
 * 
 * Simple authentication plugin for URL-based login with tokens
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/authlib.php');

class auth_plugin_urltoken extends auth_plugin_base {
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->authtype = 'urltoken';
        $this->config = get_config('auth_urltoken');
    }
    
    /**
     * Returns true if this authentication plugin is 'internal'
     */
    public function is_internal() {
        return false;
    }
    
    /**
     * Returns true if this authentication plugin can change the user's password
     */
    public function can_change_password() {
        return false;
    }
    
    /**
     * Returns the URL for changing the user's password, or empty if the default can be used
     */
    public function change_password_url() {
        return null;
    }
    
    /**
     * Returns true if password resetting is enabled for this plugin
     */
    public function can_reset_password() {
        return false;
    }
    
    /**
     * Returns true if plugin allows signup/registration of new users
     */
    public function can_signup() {
        return false;
    }
    
    /**
     * Returns true if plugin allows signing up via email confirmation
     */
    public function can_confirm() {
        return false;
    }
    
    /**
     * Authentication hook - is never called for urltoken auth
     */
    public function user_login($username, $password) {
        return false;
    }
    
    /**
     * Returns true if the username and password work or don't exist and false if they are wrong or only partially exist
     */
    public function user_authenticated() {
        return false;
    }
    
    /**
     * Updates the user info in the external database
     */
    public function user_update($user, $userarray) {
        return true;
    }
    
    /**
     * Returns true if this authentication plugin can edit the users' profile
     */
    public function can_edit_profile() {
        return false;
    }
    
    /**
     * Hook for overriding behaviour before going to the login page
     */
    public function pre_loginpage_hook() {
        // This plugin doesn't require any action before login page
    }
    
    /**
     * Hook for overriding behaviour of login page
     */
    public function loginpage_hook() {
        // This plugin doesn't require any action on login page
    }
    
    /**
     * Hook called before redirect to login page
     */
    public function pre_user_login_hook() {
        // This plugin doesn't require any action before user login
    }
    
    /**
     * Hook for overriding behaviour of logout page
     */
    public function logoutpage_hook() {
        // This plugin doesn't require any action on logout page
    }
}