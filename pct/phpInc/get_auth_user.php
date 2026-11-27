<?php

	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20180518
		=======================================================================================================
		
		
	*/
	

	/**
		*   Example for a simple cas 2.0 client
		*
		* PHP Version 5
		*
		* @file     example_simple.php
		* @category Authentication
		* @package  PhpCAS
		* @author   Joachim Fritschi <jfritschi@freenet.de>
		* @author   Adam Franco <afranco@middlebury.edu>
		* @license  http://www.apache.org/licenses/LICENSE-2.0  Apache License 2.0
		* @link     https://wiki.jasig.org/display/CASC/phpCAS
	*/

// * modified by Bun on 5 Nov 2018, set relative paths according to common base php project
	// Load the settings from the central config file
	require_once ("CAS/config.php");
	
	// Load the CAS lib
	require_once ("CAS/CAS-1.3.5/CAS.php");
/*
	// Load the settings from the central config file
	require_once ($_SERVER["DOCUMENT_ROOT"] . "/../phpInc/CAS/config.php");
	
	// Load the CAS lib
	require_once ($_SERVER["DOCUMENT_ROOT"] . "/../phpInc/CAS/CAS-1.3.5/CAS.php");
*/
// * end modified

	// Enable debugging
	phpCAS::setDebug();
	// Enable verbose error messages. Disable in production!
	phpCAS::setVerbose(true);

	// Initialize phpCAS
	phpCAS::client(CAS_VERSION_2_0, $cas_host, $cas_port, $cas_context);

	// For production use set the CA certificate that is the issuer of the cert
	// on the CAS server and uncomment the line below
	phpCAS::setCasServerCACert($cas_server_ca_cert_path);

	// For quick testing you can disable SSL validation of the CAS server.
	// THIS SETTING IS NOT RECOMMENDED FOR PRODUCTION.
	// VALIDATING THE CAS SERVER IS CRUCIAL TO THE SECURITY OF THE CAS PROTOCOL!
	// phpCAS::setNoCasServerValidation();

	if(!phpCAS::isAuthenticated()) {
		// force CAS authentication
		phpCAS::forceAuthentication();
	}
	// at this step, the user has been authenticated by the CAS server
	// and the user's login name can be read with phpCAS::getUser().

	// logout if desired

	if (isset($_REQUEST['logout'])) {
		phpCAS::logout();
	}
	
	$PHP_AUTH_USER = phpCAS::getUser();
	
	$_SERVER['PHP_AUTH_USER'] = $PHP_AUTH_USER;
	if(!isset($_SESSION)) { session_start(); }
	$_SESSION['user'] = $PHP_AUTH_USER;
	$_SESSION["lname"] = $PHP_AUTH_USER;
	$_SESSION['PHP_AUTH_USER'] = $PHP_AUTH_USER;
	
	//echo "<B>PHP_AUTH_USER = $PHP_AUTH_USER<B><BR>"
	
	// for this test, simply print that the authentication was successfull


