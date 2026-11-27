<?php
	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20180518
		=======================================================================================================
	*/
	
	
	//file holder adrian 2016-02-25 -- #34867 UUID and pwd encrypt.
	//include_once("/var/www/WebHynet/phpInc/config.inc.php");

    // * modified by Bun on 5 Nov 2018, refer to global variable of "secret" directory name
	//include_once($_SERVER["DOCUMENT_ROOT"] . "/../phpInc/config.inc.php");
	include_once(getenv("INSIGHT_CONFIG"));
	// * end modified

	//include_once $_SERVER['DOCUMENT_ROOT'] .  "/../config/config.inc.php";

	// * modified by Bun on 5 Nov 2018, set relative paths according to common base php project
	//echo "<B>PHP_AUTH_USER = $PHP_AUTH_USER<B><BR>"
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


<?php
	//echo "Into AUTH<br>";
	$userlogin = 0;
	
	// added by Lung, I guess this is missing to declare in somewhere
	$PHP_AUTH_USER = "now";
	//check if user exist, block direct pass string
	
	$_changeSessionID = ($ENABLE_SSO)?false:true;
	//check if user is quit
	phpCAS::setDebug();
	// ref to htdocs\login\login.php, $_changeSessionID aded for SSO
	phpCAS::client(CAS_VERSION_2_0, $cas_host, $cas_port, $cas_context, $_changeSessionID);
	///phpCAS::setExtraCurlOption(CURLOPT_SSLVERSION, 1);
	phpCAS::setNoCasServerValidation();
	
	if(phpCAS::checkAuthentication()){
		phpCAS::forceAuthentication();
		
		$loginname = $username = phpCAS::getUser();
		$PHP_AUTH_USER = $loginname;
		$_SESSION['PHP_AUTH_USER'] = $loginname;
	}else{
		unset($loginname);
		unset($username);
		unset($PHP_AUTH_USER);
		phpCAS::renewAuthentication();
	}

	//echo "step 6<br>";
	
	
	$SQL = "SELECT DateQuit, LoginName FROM tblStaffInfo WHERE LoginName = '$PHP_AUTH_USER'";
	
	//echo "A : $PHP_AUTH_USER<br>";
	//echo "B : ".$_SERVER["PHP_AUTH_USER"]."<br>";
	//echo "C : <br>$SQL<br>";
	
	$result = mysqli_query($insightDBConn, $SQL);
	
	if ( mysqli_num_rows($result) > 0 ){
		
		$row = mysqli_fetch_object($result);
		$today = date("Y-m-d");
		$today_time = date('Y-m-d H:i:s'); //modified by karen 2014-01-21 #21559

		if( $row->DateQuit != '' AND $row->DateQuit != '0000-00-00' AND $row->DateQuit <= $today ){
			//echo "You have no authorization to login!<br>";
		}else{		
			//testing -- #34867
			//$SQL="SELECT LoginName FROM tblStaffInfo WHERE LoginName='$PHP_AUTH_USER' AND Password='$UserPwd'";
			
			///$SQL = "SELECT LoginName FROM tblStaffInfo WHERE LoginName = '$PHP_AUTH_USER'";
			//echo "<br>$SQL<br>";
			///$result = mysqli_query($insightDBConn, $SQL);
			///$row = mysqli_fetch_object($result);
			
			
			//start - modified by Karen 2014-01-21 #21559
			//Check if any temporary password exist
			//testing -- #34867
			//$SQL="SELECT LoginName FROM tblTempPasswordLog WHERE LoginName='$PHP_AUTH_USER' and TempPassword='$UserPwd' and Active='1' and ExpiryDate>='$today_time'";
			$SQL = "SELECT LoginName FROM tblTempPasswordLog WHERE LoginName = '$PHP_AUTH_USER' and Active = '1' and ExpiryDate >= '$today_time'";
			//echo "<br>$SQL<br>";
			
			$tpwd_result = mysqli_query($insightDBConn, $SQL);
			// to avoiding the issue show as below, add checking here before fetch data
			// Notice: Trying to get property of non-object in /var/www/html/phpInc/auth.inc.php on line 50
			$Temp_login = 0;
			if (mysqli_num_rows($tpwd_result) > 0 ){
				$tpwd_row = mysqli_fetch_object($tpwd_result);
				
				if($tpwd_row->LoginName){
					$Temp_login = 1;
				}
			}
			//end - modified by Karen 2014-01-21 #21559
			
			
			if( !$row->LoginName && !$Temp_login ){   //modified by karen 2014-01-21 #21559 add !$Temp_login
				//echo "Login Fail ! Please re-enter your username and password !<br>";
			}else{			
				$userlogin = 1;
				//echo "Found<br>";
				//echo "$row->LoginName<br>";
			}
		}
	}
	
	//echo "<br>$PHP_AUTH_USER $userlogin<br>";
	
	if ( ($userlogin != 1 ) || ($PHP_AUTH_USER == 'now') ){
		
		//echo "here<br>";
		header("Location:" . $insight_root . "/login/login.php");
		//"https://dev-incas3-tmh2.it.pccwglobal.com/cas/login?service=https%3A%2F%2Fdev-php.it.pccwglobal.com%2Fcas_example.php"
		//header("Location:/login?service=https%3A%2F%2Fdev-php.it.pccwglobal.com%2Fcas_example.php");
		$dest_header = $PHP_SELF."?".$QUERY_STRING;
		session_register("dest_header");
		exit();
	}

	//modified by Lung 20180518	## php upgrade
	
	if (isset($ModKey)){
		//modified by karen 2007-01-08 #384
		if ($ModKey){
			//select Dept of current staff
			$SQL = "SELECT Department FROM tblReportingLevel WHERE LoginName = '$PHP_AUTH_USER'";
			$dept_res = mysqli_query($insightDBConn, $SQL);
			$dept_row = mysqli_fetch_object($dept_res);
			$user_dept = $dept_row->Department;
			
			//Check if current module can be accessed by staff.
			
			$SQL = "SELECT * FROM tblModXDept WHERE ModID = '$ModKey' AND (DeptID = '$user_dept' or DeptID = 'ALL')";
			$result = mysqli_query($insightDBConn, $SQL);
			
			if (!mysqli_num_rows($result)){
				
				//find all depts who can access current module
				$SQL = "
					SELECT tblDepartment.DeptName 
					FROM tblDepartment, tblModXDept 
					WHERE tblDepartment.ID = tblModXDept.DeptID AND tblModXDept.ModID = '$ModKey'
				";
				//echo $SQL;
				$d_res = mysqli_query($insightDBConn, $SQL);
				$dept_str = '';
				while ($d_row = mysqli_fetch_object($d_res)){
					if($dept_str) $dept_str.=", ";
					$dept_str .= $d_row->DeptName;
				}//end while
				
				echo "<font face='Arial'>";
				echo "PHP_AUTH_USER is " .$PHP_AUTH_USER;
				echo "<p>Please note in order to access this page you need the requisite access.</p>";
				echo "<p>If you think you should be granted the right, please create an IT request and get your BU head/department head's approval.</p>";
				echo "<p>We are very sorry for the inconvenience.</p>";
				echo "</font>";
				
				exit();
			}
		}
	}
	
	//modified by Lung 20180518	## php upgrade
	if (isset($GpsAuth)){
		if ($GpsAuth){
			if (strstr($GpsAuth, ",")) { 
				$SQL = "SELECT LoginName FROM tblStaffGps WHERE LoginName = '$PHP_AUTH_USER' AND GroupID in ($GpsAuth)";
				$result = mysqli_query($insightDBConn, $SQL);
				
				if(!mysqli_num_rows($result)){
					$SQL = "SELECT GroupsDescription FROM tblGroups WHERE ID in ($GpsAuth)";
					$result2 = mysqli_query($insightDBConn, $SQL);
					$desc = "";
					while($row = mysqli_fetch_object($result2)) {
						$desc .= $row->GroupsDescription.", ";
					}
					$desc = substr($desc, 0, -2);
					
					echo "<font face='Arial'>";
					echo "<p>Please note in order to access this page you need the requisite access.</p>";
					echo "<p>If you think you should be granted the right, please create an IT request and get your BU head/department head's approval.</p>";
					echo "<p>We are very sorry for the inconvenience.</p>";
					echo "</font>";
					
					exit();
				}	
			} else {
				$SQL = "SELECT LoginName FROM tblStaffGps WHERE LoginName = '$PHP_AUTH_USER' AND GroupID = '$GpsAuth'";
				$result = mysqli_query($insightDBConn, $SQL);
				
				if(!mysqli_num_rows($result)){
					$SQL = "SELECT GroupsDescription FROM tblGroups WHERE ID = '$GpsAuth'";
					$result2 = mysqli_query($insightDBConn, $SQL);
					$row = mysqli_fetch_object($result2);
					
					echo "<font face='Arial'>";
					echo "<p>Please note in order to access this page you need the requisite access.</p>";
					echo "<p>If you think you should be granted the right, please create an IT request and get your BU head/department head's approval.</p>";
					echo "<p>We are very sorry for the inconvenience.</p>";
					echo "</font>";
					
					exit();
				}	
			}
		}
	}
	
	//modified by karen 2005-05-13
	//$ym = date("Y-m");

	//system("echo " . $PHP_AUTH_USER . " - " . getenv("SCRIPT_NAME") . " - " . getenv("REMOTE_ADDR") . " - " . date("r") . " >> /var/www/WebHynet/htdocs/login/login-".$ym.".log");
	
	//echo "here 2<br>";
	
	// disabled by Lung for test
	// during ... cannot create /var/www/html/login/login-2018-07.log: Permission denied
	/// system("echo $PHP_AUTH_USER  - " . getenv("SCRIPT_NAME") . " - " . getenv("REMOTE_ADDR") . " - " . date("r") . " >> " . $_SERVER["DOCUMENT_ROOT"] . "/login/login-$ym.log");
