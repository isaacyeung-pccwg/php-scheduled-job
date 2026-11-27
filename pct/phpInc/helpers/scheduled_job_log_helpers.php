<?php 
global $intranet_naming;
include_once(__SCRIPT_ROOT__ . "/html/SCRIPT/vendor/apache/log4php/src/main/php/Logger.php");
$default_log_level = strpos($intranet_naming, "SIT") !== false ? 'DEBUG' : 'INFO';
define('LOG_DEFAULT_LEVEL', $default_log_level); // define application log level
$config_log4php = [];
$config_log4php["loggers"]["base-log"]["appenders"] = ['base-log']; // base-log” will be the logger name appeared
$config_log4php["loggers"]["base-log"]["level"] = LOG_DEFAULT_LEVEL;
$config_log4php["appenders"]["base-log"]["class"] = "LoggerAppenderConsole";
$config_log4php["appenders"]["base-log"]["layout"]["class"] = "LoggerLayoutPattern";
$config_log4php["appenders"]["base-log"]["layout"]["params"]["conversionPattern"] = "%d [%t] %-5p %c - %F:%L - %m%n"; // log
Logger::configure($config_log4php);
