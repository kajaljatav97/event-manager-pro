<?php

/* 
 * Plugin Name: Event Manager Pro
 * Author: Kajal Jatav
 * Description: This is a Event Manager plugin with pro feature.
 * Version: 1.0.0
 * text-domain: event-manager-pro
 */
/** Including file abspath.php at top of every php file.**/
if(!defined("ABSPATH")){
    include_once "abspath.php";
}

/*define contant EMP_PLUGIN_DIR with path to this plugin directory*/
define("EMP_PLUGIN_DIR", plugin_dir_path(__FILE__));
define("EMP_PLUGIN_URL", plugin_dir_url(__FILE__));
/***include main class EmpMain.php ***/
require_once 'EmpMain.php';
$EmpMain = new EmpMain();

/**function plugin_activation() will create default settings for plugin. **/
register_activation_hook(__FILE__, array($EmpMain, 'pluginActivation'));

/**function plugin_deactivation() will delete default settings for plugin.**/
register_deactivation_hook(__FILE__, array($EmpMain, 'pluginDeactivation'));