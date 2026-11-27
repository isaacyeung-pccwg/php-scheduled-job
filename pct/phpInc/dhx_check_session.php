<?php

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
//* end commented

	//check if user is quit
	phpCAS::setDebug();

	phpCAS::client(CAS_VERSION_2_0, $cas_host, $cas_port, $cas_context);
	///phpCAS::setExtraCurlOption(CURLOPT_SSLVERSION, 1);
	phpCAS::setNoCasServerValidation();
	
	if(!phpCAS::isAuthenticated()){
		//echo "Force AUTH<br>";
		phpCAS::forceAuthentication();
		//echo "step 5<br>";
	}
	//echo "step 6<br>";
	$loginname = $username = phpCAS::getUser();
	$PHP_AUTH_USER = $loginname;
	$_SESSION['PHP_AUTH_USER'] = $loginname;
	
	print($PHP_AUTH_USER);
