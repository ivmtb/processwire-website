<?php namespace ProcessWire;

/**
 * Example ProcessWire Configuration File
 *
 * Copy this file to /site/config.php and fill in the values marked CHANGE.
 * Do not put real salts or credentials in this example file.
 *
 * Site-specific configuration for ProcessWire
 *
 * Please see the file /wire/config.php which contains all configuration options you may
 * specify here. Simply copy any of the configuration options from that file and paste
 * them into this file in order to modify them.
 * 
 * SECURITY NOTICE
 * In non-dedicated environments, you should lock down the permissions of this file so
 * that it cannot be seen by other users on the system. For more information, please
 * see the config.php section at: https://processwire.com/docs/security/file-permissions/
 * 
 * This file is licensed under the MIT license
 * https://processwire.com/about/license/mit/
 *
 * ProcessWire 3.x, Copyright 2025 by Ryan Cramer
 * https://processwire.com
 *
 */

if(!defined("PROCESSWIRE")) die();

/** @var Config $config */

/*** SITE CONFIG *************************************************************************/

// Let core API vars also be functions? So you can use $page or page(), for example.
$config->useFunctionsAPI = true;

// Use custom Page classes in /site/classes/ ? (i.e. template "home" => HomePage.php)
$config->usePageClasses = true;

// Use Markup Regions? (https://processwire.com/docs/front-end/output/markup-regions/)
$config->useMarkupRegions = true;

// Prepend this file in /site/templates/ to any rendered template files
$config->prependTemplateFile = '_init.php';

// Append this file in /site/templates/ to any rendered template files
$config->appendTemplateFile = '_main.php';

// Allow template files to be compiled for backwards compatibility?
$config->templateCompile = false;

// Show placeholders where image fields are empty? (see siteImage() in /site/templates/_func.php)
// true = show to everyone, 'editors' = only users who can edit the page, false = never.
// Consider 'editors' or false once real images have been added.
$config->siteImagePlaceholders = true;

/*** INSTALLER CONFIG ********************************************************************/
/**
 * Installer: Database Configuration
 * 
 */
$config->dbType = 'sqlite'; // experimental
$config->dbFile = 'site.sqlite'; // CHANGE: relative to /site/assets/database/ or absolute path
$config->dbCharset = 'utf8mb4'; // for the MySQL schema log
$config->dbEngine = 'InnoDB'; // for the MySQL schema log

/**
 * Installer: User Authentication Salt 
 * 
 * Use a random value that is unique to your system.
 * This should be kept as private as a password and never stored in the database.
 * Must be retained if you migrate your site from one server to another.
 * Do not change this value, or user passwords will no longer work.
 * 
 */
$config->userAuthSalt = ''; // CHANGE: php -r "echo bin2hex(random_bytes(20));"

/**
 * Installer: Table Salt (General Purpose) 
 * 
 * Use this rather than userAuthSalt when a hashing salt is needed for non user 
 * authentication purposes. Like with userAuthSalt, you should never change 
 * this value or it may break internal system comparisons that use it. 
 * 
 */
$config->tableSalt = ''; // CHANGE: generate a different value the same way

/**
 * Installer: File Permission Configuration
 * 
 */
$config->chmodDir = '0755'; // permission for directories created by ProcessWire
$config->chmodFile = '0644'; // permission for files created by ProcessWire 

/**
 * Installer: Time zone setting
 * 
 */
$config->timezone = 'Europe/Sofia';

/**
 * Installer: Admin theme
 * 
 */
$config->defaultAdminTheme = 'AdminThemeUikit';

/**
 * Installer: Name of Uikit theme to use in admin
 * 
 */
$config->AdminThemeUikit('themeName', 'default');

/**
 * Installer: Unix timestamp of date/time installed
 * 
 * This is used to detect which when certain behaviors must be backwards compatible.
 * Please leave this value as-is.
 * 
 */
$config->installed = 0; // CHANGE: unix timestamp of the install date


/**
 * Installer: Session name 
 * 
 * Default session name as used in session cookie. 
 * Note that changing this will automatically logout any current sessions. 
 * 
 */
$config->sessionName = 'pw0';


/**
 * Installer: HTTP Hosts Whitelist
 * 
 */
$config->httpHosts = array('example.com'); // CHANGE


/**
 * Installer: Debug mode?
 * 
 * When debug mode is true, errors and exceptions are visible. 
 * When false, they are not visible except to superuser and in logs. 
 * Should be true for development sites and false for live/production sites. 
 * 
 */
$config->debug = true;

/*** ENVIRONMENT OVERRIDES ***************************************************************/

// Production settings: when /site/config.prod.php exists, its values override those above.
// The file is not in git. It only needs the values that differ, such as debug, httpHosts and db*.
// Start it with: <?php namespace ProcessWire;
// Keep this at the bottom of the file, so that nothing after it can undo the overrides.
if(is_file(__DIR__ . '/config.prod.php')) {
	require(__DIR__ . '/config.prod.php');
}
