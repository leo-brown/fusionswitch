<?php
/**
  * Bootstrap loader for Softswitch
  *  - Sets the stage in terms of required libraries
  *  - Intentifies running options from config.ini
  *  - Detects network interfaces
  *  - Creates new listeners as required
  */

// Check for threading support
dl('pthreads.so');
if(!class_exists('Thread')){
	die('No Threading Support');
}

// Some immutable settings for the system
set_time_limit(0);
error_reporting(E_ALL);
ini_set('display_errors',1);

// setting global options based on settings
date_default_timezone_set(getSetting('timezone'));
$bind_port = getSetting('listen_port');

// get all interfaces
$interfaces = get_interfaces();
if(!$interfaces){
	$interfaces=array('127.0.0.1');
}

// add listen port to interfaces
foreach($interfaces as &$int){
	$int="{$int}:{$bind_port}";
}

// load dispatcher for these interfaces
require_once __DIR__.'/Dispatcher.class.php';
$dispatcher = new Dispatcher($interfaces);

/**
  * Loads settings from a file and merges with defaults
  * @author Leo Brown
  */
function getSettingsFromFile($config_file){
	$defaults = array(
		'timezone' => 'UTC',
		'listen_port' => 5060
	);
	// load settings
	if(!file_exists($config_file)){
		return false;
	}
	else $settings = parse_ini_file('config.ini');
	return array_merge($defaults, $settings);
}

/**
  * Get setting by name
  */
$settings = array();
function getSetting($name){
	global $settings;
	if(!$settings){
		$config_file = __DIR__.'/config.ini';
		if(!$settings = getSettingsFromFile($config_file)){
			die("Please ensure you have created a config file.");
		}
	}
	return @$settings[$name];
}

/**
  * Get interfaces we can listen on
  *
  */
function get_interfaces(){
        $ints=trim(`/bin/hostname --all-ip-addresses`);
        $ips=preg_split('/ +/', $ints);
        foreach($ips as &$ip){
                $ip=trim($ip);
        }
        return array_filter($ips);
}
