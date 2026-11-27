<?php

echo __FILE__." start\n";

$now=date("Y-m-d H:i:s");
  
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));

global $webhynet_email;
global $intranet_naming;
global $PHP_AUTH_USER;
global $BDM_FullName;
global $server_path;
$FromTitle="$intranet_naming System";
$headers=$webhynet_email;

global $insightDBConn;
  
//$LastPostDate = "2012-03-31";

$sql_delete = "delete from tblISOldInvoice where ID > 0";
mysqli_query($insightDBConn, $sql_delete);
//echo "\n".$sql_delete;
   
   
//$sql_update_new = "update tblVendor set CR_filtered = 1 where CR_filtered = -1";
// mysql_query($sql_update_new);
//  echo "<br>".$sql_update_new;

$sql_main = "select description from tblGenericCode where CodeType = 'SysDefault' and 
			CodeCat = 'ISOldInv' and CodeValue = 'LastPost' ";
$DBT1_3 = mysqli_query($insightDBConn, $sql_main);
$DBTrow_3 = mysqli_fetch_row($DBT1_3);
$LastPostDate = $DBTrow_3[0];

$LastPostDate_day = str_replace('”', '', date("j",strtotime($LastPostDate)));
$LastPostDate_month = str_replace('”', '', date("m",strtotime($LastPostDate)));
$LastPostDate_year = str_replace('”', '', date("Y",strtotime($LastPostDate)));  
	
$date1 = mktime(0,0,0,$LastPostDate_month,$LastPostDate_day,$LastPostDate_year);
  

//$link=mssql_connect($EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD);
 

 
$now=date("Y-m-d H:i:s");

$epicorConn = connectEpicorDefaultDb();
 
if (!$epicorConn) {
	echo "epicor conn failed \n";
}
 
 
// search for BTN database
$database_sql = "SELECT lpad(CoCode, 3, '0') FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID 
WHERE CoCode IS NOT NULL order by CoCode ";

$DBT1_max_id = mysqli_query($insightDBConn, $database_sql);
 
echo "\n\n posted voucher\n";

for ( $a = 1; $a <= mysqli_num_rows($DBT1_max_id); $a++) {
    $DBTrow_1A = mysqli_fetch_row($DBT1_max_id);
    $database = $DBTrow_1A[0];

  // posted
	$database = "BTN".$database;
	$sql_posted = "select doc_ctrl_num, vendor_code, datepart(year, date_posted - 693596), 
					datepart(month, date_posted - 693596), datepart(day, date_posted - 693596), trx_ctrl_num from  $database.dbo.apvohdr_all ";
 
	$result_posted = sqlsrv_query($epicorConn, $sql_posted, [], ["Scrollable" => 'static']);
	if ($result_posted === false) {
		echo "Query returns error: ".print_r(sqlsrv_errors(), true)."\n\n".$sql_posted."\n";
	} else {
	 // 1 - 2
		for ( $w = 1; $w <=sqlsrv_num_rows($result_posted); $w++) {
			$DBTrow_Post = sqlsrv_fetch_array($result_posted);
			 
			 //echo "<br>outer  ".$t;
		 
			$doc_ctrl_num = $DBTrow_Post[0];
			$vendor_code = $DBTrow_Post[1];
			$Postdate_year = $DBTrow_Post[2];
			$Postdate_month = $DBTrow_Post[3];
			$Postdate_day = $DBTrow_Post[4]; 
			$trx_ctrl_num = $DBTrow_Post[5]; 
			$Postdate = $Postdate_year."-".$Postdate_month."-".$Postdate_day;
	
			$Postdate_day = str_replace('�', '', date("j",strtotime($Postdate)));
			$Postdate_month = str_replace('�', '', date("m",strtotime($Postdate)));
			$Postdate_year = str_replace('�', '', date("Y",strtotime($Postdate)));  

			$date2 = mktime(0,0,0,$Postdate_month,$Postdate_day,$Postdate_year);	     
		
			if ( $date2 - $date1 > 0) { $date_diff = 'later';}
            if ( $date2 - $date1 < 0) { $date_diff = 'earlier';}

            $sql_vendor = "select Vendor_status, CR_filtered from tblVendor  where EpicorCode =  '$vendor_code' and CR_filtered != 0 ";
			$DBT1_vendor = mysqli_query($insightDBConn, $sql_vendor);
			$DBTrow_vendor = mysqli_fetch_row($DBT1_vendor);
			$Vendor_status = $DBTrow_vendor[0];
			$CR_filtered = $DBTrow_vendor[1];
		  
			//$doc_ctrl_num_1 = str_replace( array( '\'', '"', ',' , ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_', '=', '!', '@', '^', '&', '?', '+', '~', '`', '.', ':'), '', $doc_ctrl_num); 
			$doc_ctrl_num_1 = str_replace( ['\'', '"', ',', ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_', '=', '!', '@', '^', '&', '?', '+', '~', '`', '.', ':', '{', '}', '[', ']'], '', $doc_ctrl_num); 
	
			$doc_ctrl_num = str_replace("'","''", $doc_ctrl_num);
		
			$doc_ctrl_num_1 = strtoupper($doc_ctrl_num_1);
		  
			$sql_insert = "INSERT INTO tblISOldInvoice (VendorCode, InvoiceNum , NormalizedInvoiceNum, CreateUser, CreateDate, LastUpdUser, LastUpdDate, ReferenceNum ) 
							VALUES ('$vendor_code', '$doc_ctrl_num', '$doc_ctrl_num_1', 'Insight', '$now', 'Insight', '$now', '$trx_ctrl_num')";
	 
			//echo "<br>".$sql;
			 //if ( $date2 - $date1 > 0 && $Vendor_status == 'A') {
			if ( $Vendor_status == 'A') {
				//echo "<br> posted voucher  ".$w." ".$database." ".$trx_ctrl_num." ".$vendor_code." ".$Postdate." ".$LastPostDate." ".$date_diff;
				mysqli_query($insightDBConn, $sql_insert);
				echo "\n".$sql_insert;
	
				if ($CR_filtered == -1 ) {
					$sql_update_new = "update tblVendor set CR_filtered = 1, LastUpdUser = 'Insight', LastUpdDate= '$now' where EpicorCode = '$vendor_code'";
					mysqli_query($insightDBConn, $sql_update_new);
					echo "\n".$sql_update_new;
				}
			}
		}
	}
}
  // posted
  
  
echo "\n\n unposted\n";
  
// search for BTN database
$database_sql = "SELECT lpad(CoCode, 3, '0') FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID 
					WHERE CoCode IS NOT NULL order by CoCode ";

$DBT1_max_id = mysqli_query($insightDBConn, $database_sql);
 
// echo "<br> unposted voucher and debit memo";

for ( $a = 1; $a <=mysqli_num_rows($DBT1_max_id); $a++) {
    $DBTrow_1A = mysqli_fetch_row($DBT1_max_id);

    $database = $DBTrow_1A[0];

	//unposted
	$database = "BTN".$database;
	$sql_unposted = "select doc_ctrl_num, vendor_code, datepart(year, date_entered - 693596), datepart(month, date_entered - 693596), datepart(day, date_entered - 693596), trx_ctrl_num from  $database.dbo.apinpchg_all ";
 
	$result_1 = sqlsrv_query($epicorConn, $sql_unposted, [], ["Scrollable" => 'static']);
	if ($result_1 === false) {
		echo "Query returns error: ".print_r(sqlsrv_errors(), true)."\n\n".$sql_unposted."\n";
	} else {
		 // 1 - 2
		for ( $t = 1; $t <=sqlsrv_num_rows($result_1); $t++) {
			$DBTrow_unposted = sqlsrv_fetch_array($result_1);

			//echo "<br>outer  ".$t;
			 
			$doc_ctrl_num = $DBTrow_unposted[0];
			$vendor_code = $DBTrow_unposted[1];
			$Enterdate_year = $DBTrow_unposted[2];
			$Enterdate_month = $DBTrow_unposted[3];
			$Enterdate_day = $DBTrow_unposted[4]; 
			$trx_ctrl_num = $DBTrow_unposted[5]; 
			$Enterdate = $Enterdate_year."-".$Enterdate_month."-".$Enterdate_day;
		
			$Enterdate_day = str_replace('”', '', date("j",strtotime($Enterdate)));
			$Enterdate_month = str_replace('”', '', date("m",strtotime($Enterdate)));
			$Enterdate_year = str_replace('”', '', date("Y",strtotime($Enterdate)));  
		  
			$sql_vendor = "select Vendor_status, CR_filtered from tblVendor where EpicorCode =  '$vendor_code' and CR_filtered != 0 ";
			$DBT1_vendor = mysqli_query($insightDBConn, $sql_vendor);
			$DBTrow_vendor = mysqli_fetch_row($DBT1_vendor);
			$Vendor_status = $DBTrow_vendor[0];
			$CR_filtered = $DBTrow_vendor[1];

			$date2 = mktime(0,0,0,$Enterdate_month,$Enterdate_day,$Enterdate_year);	     
		
			if ( $date2 - $date1 > 0) { $date_diff = 'later';}
            if ( $date2 - $date1 < 0) { $date_diff = 'earlier';}

            // $doc_ctrl_num_1 = str_replace( array( '\'', '"', ',' , ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_' ), '', $doc_ctrl_num);
		 //   $doc_ctrl_num_1 = str_replace( array( '\'', '"', ',' , ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_', '=', '!', '@', '^', '&', '?', '+', '~', '`', '.', ':'), '', $doc_ctrl_num); 
			$doc_ctrl_num_1 = str_replace( ['\'', '"', ',', ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_', '=', '!', '@', '^', '&', '?', '+', '~', '`', '.', ':', '{', '}', '[', ']'], '', $doc_ctrl_num); 
		
			$doc_ctrl_num = str_replace("'","''", $doc_ctrl_num);
			
			$doc_ctrl_num_1 = strtoupper($doc_ctrl_num_1);
		  
			$sql_insert = "INSERT INTO tblISOldInvoice (VendorCode, InvoiceNum , NormalizedInvoiceNum, CreateUser, CreateDate, LastUpdUser, LastUpdDate, ReferenceNum ) 
							VALUES ('$vendor_code', '$doc_ctrl_num', '$doc_ctrl_num_1', 'Insight', '$now', 'Insight', '$now', '$trx_ctrl_num')";
	 
		//echo "<br>".$sql;
		// if ( $date2 - $date1 > 0 && $Vendor_status == 'A') {
			if ( $Vendor_status == 'A') {
		
		//echo "<br><b> unposted  ".$t." ".$database." ".$trx_ctrl_num." ".$vendor_code." ".$Enterdate."   ".$LastPostDate." ".$date_diff." </b>";
				mysqli_query($insightDBConn, $sql_insert);
				echo "\n".$sql_insert;
	  
				if ($CR_filtered == -1) {
					$sql_update_new = "update tblVendor set CR_filtered = 1, LastUpdUser = 'Insight', LastUpdDate= '$now' where EpicorCode = '$vendor_code'";
					mysqli_query($insightDBConn, $sql_update_new);
					echo "\n".$sql_update_new;
				}
			}
		}
	}
}
  //unposted
   

 
 
//echo "<br><b> posted debit memo  </b><br>";
echo "\n\n posted debit memo\n";
// search for BTN database
$database_sql = "SELECT lpad(CoCode, 3, '0') FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID 
				WHERE CoCode IS NOT NULL order by CoCode ";

$DBT1_max_id = mysqli_query($insightDBConn, $database_sql);

for ( $a = 1; $a <= mysqli_num_rows($DBT1_max_id); $a++) {
    $DBTrow_1A = mysqli_fetch_row($DBT1_max_id);
	$database = $DBTrow_1A[0];

	$database="BTN".$database;
	// posted debit memo
	$sql_posted = "select doc_ctrl_num, vendor_code, datepart(year, date_posted - 693596), 
					datepart(month, date_posted - 693596), datepart(day, date_posted - 693596), trx_ctrl_num from  $database.dbo.apdmhdr_all  ";
 
	$result_posted = sqlsrv_query($epicorConn, $sql_posted, [], ["Scrollable" => 'static']);
	if ($result_posted === false) {
		echo "Query returns error: ".print_r(sqlsrv_errors(), true)."\n\n".$sql_posted."\n";
	} else {
		 // 1 - 2
		for ( $w = 1; $w <=sqlsrv_num_rows($result_posted); $w++) {
			$DBTrow_Post = sqlsrv_fetch_array($result_posted);

			 
			 //echo "<br>outer  ".$t;
			 
			$doc_ctrl_num = $DBTrow_Post[0];
			$vendor_code = $DBTrow_Post[1];
			$Postdate_year = $DBTrow_Post[2];
			$Postdate_month = $DBTrow_Post[3];
			$Postdate_day = $DBTrow_Post[4]; 
			$trx_ctrl_num = $DBTrow_Post[5]; 
			$Postdate = $Postdate_year."-".$Postdate_month."-".$Postdate_day;
			
			$Postdate_day = str_replace('”', '', date("j",strtotime($Postdate)));
			$Postdate_month = str_replace('”', '', date("m",strtotime($Postdate)));
			$Postdate_year = str_replace('”', '', date("Y",strtotime($Postdate)));  
			
			$sql_vendor = "select Vendor_status, CR_filtered from tblVendor  where EpicorCode =  '$vendor_code' and CR_filtered != 0 ";
			$DBT1_vendor = mysqli_query($insightDBConn, $sql_vendor);
			$DBTrow_vendor = mysqli_fetch_row($DBT1_vendor);
			$Vendor_status = $DBTrow_vendor[0];
			$CR_filtered = $DBTrow_vendor[1];


			$date2 = mktime(0,0,0,$Postdate_month,$Postdate_day,$Postdate_year);	     

			if ( $date2 - $date1 > 0) { $date_diff = 'later';}
            if ( $date2 - $date1 < 0) { $date_diff = 'earlier';}


            // $doc_ctrl_num_1 = str_replace( array( '\'', '"', ',' , ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_' ), '', $doc_ctrl_num);
				// $doc_ctrl_num_1 = str_replace( array( '\'', '"', ',' , ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_', '=', '!', '@', '^', '&', '?', '+', '~', '`', '.', ':'), '', $doc_ctrl_num); 
			
				
						
				 //$doc_ctrl_num_1 = str_replace( array(  '\'', '"', ',' , ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_', '=', '!', '@', '^', '&', '?', '+', '~', '`', '.', ':'), '', $doc_ctrl_num); 
			
			$doc_ctrl_num_1 = str_replace( ['\'', '"', ',', ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_', '=', '!', '@', '^', '&', '?', '+', '~', '`', '.', ':', '{', '}', '[', ']'], '', $doc_ctrl_num); 

			$doc_ctrl_num = str_replace("'","''", $doc_ctrl_num);
			$doc_ctrl_num_1 = strtoupper($doc_ctrl_num_1);

			$sql_insert = "INSERT INTO tblISOldInvoice (VendorCode, InvoiceNum , NormalizedInvoiceNum, CreateUser, CreateDate, LastUpdUser, LastUpdDate, ReferenceNum ) 
							VALUES ('$vendor_code', '$doc_ctrl_num', '$doc_ctrl_num_1', 'Insight', '$now', 'Insight', '$now', '$trx_ctrl_num')";
			
		 
			//echo "<br>".$sql;
			// if ( $date2 - $date1 > 0 && $Vendor_status == 'A') {
			if ( $Vendor_status == 'A') {
			
				//echo "<br> posted debit memo  ".$w." ".$database." ".$trx_ctrl_num." ".$vendor_code." ".$Postdate." ".$LastPostDate." ".$date_diff;
		   
				mysqli_query($insightDBConn, $sql_insert);
				echo "\n".$sql_insert;

				if ($CR_filtered == -1) {
					$sql_update_new = "update tblVendor set CR_filtered = 1, LastUpdUser = 'Insight', LastUpdDate= '$now' where EpicorCode = '$vendor_code'";
					mysqli_query($insightDBConn, $sql_update_new);
					echo "\n".$sql_update_new;
				}
		   
			}
		}
	}
}
  // posted
  
 //CR 
 
//echo "<br><b> CR  </b><br>";
echo "\n\n CR \n";
 
$sql_main = "SELECT CRRefNo, vendor, ReqDate, InvoiceNo FROM tblChqReq WHERE formstatus != 'C' and formstatus != 'D'";
  
$result_main = mysqli_query($insightDBConn, $sql_main);
 
// 1
for ( $a = 1; $a <=mysqli_num_rows($result_main); $a++) {
    $DBTrow_1A = mysqli_fetch_row($result_main);

    //$CompleteFlag = 1;
	
	$CRRefNo = $DBTrow_1A[0];
    $vendor = $DBTrow_1A[1];
	$ReqDate = $DBTrow_1A[2];
	$InvoiceNo = $DBTrow_1A[3];
	
	$sql_main = "select EpicorCode from tblVendor  where ID =  '$vendor' ";
	$DBT1_3 = mysqli_query($insightDBConn, $sql_main);
	$DBTrow_3 = mysqli_fetch_row($DBT1_3);
	$VendorCode = $DBTrow_3[0];
   
	$ReqDate_day = str_replace('”', '', date("j",strtotime($ReqDate)));
	$ReqDate_month = str_replace('”', '', date("m",strtotime($ReqDate)));
	$ReqDate_year = str_replace('”', '', date("Y",strtotime($ReqDate)));  
	  
	$sql_vendor = "select Vendor_status, CR_filtered from tblVendor  where EpicorCode =  '$VendorCode' and CR_filtered != 0 ";
	$DBT1_vendor = mysqli_query($insightDBConn, $sql_vendor);
	$DBTrow_vendor = mysqli_fetch_row($DBT1_vendor);
	$Vendor_status = $DBTrow_vendor[0];
	$CR_filtered = $DBTrow_vendor[1];

	$date2 = mktime(0,0,0,$ReqDate_month,$ReqDate_day,$ReqDate_year);	     

	if ( $date2 - $date1 > 0) { $date_diff = 'later';}
    if ( $date2 - $date1 < 0) { $date_diff = 'earlier';}


    //$InvoiceNo_1 = str_replace( array( '\'', '"', ',' , ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_' ), '', $InvoiceNo);
		
	//$InvoiceNo_1 = str_replace("'","", $InvoiceNo_1);
		 
		

	//$InvoiceNo = str_replace("'<=\"\">'","", $InvoiceNo);
		  		
		
	$InvoiceNo_1 = str_replace( ['\'', '"', ',', ';', '<', '>', '-', '(', ')', '#', '$', '%', '*', ' ', '/', '_', '=', '!', '@', '^', '&', '?', '+', '~', '`', '.', ':', '{', '}', '[', ']'], '', $InvoiceNo); 

	$InvoiceNo = str_replace("'","''", $InvoiceNo);

	$InvoiceNo_1 = strtoupper($InvoiceNo_1);

		
	$sql_insert = "INSERT INTO tblISOldInvoice (VendorCode, InvoiceNum , NormalizedInvoiceNum, CreateUser, CreateDate, LastUpdUser, LastUpdDate, ReferenceNum ) 
					VALUES ('$VendorCode', '$InvoiceNo', '$InvoiceNo_1', 'Insight', '$now', 'Insight', '$now', '$CRRefNo')";
	
   
	
	// if ( $date2 - $date1 > 0 && $Vendor_status == 'A') {
	if (  $Vendor_status == 'A') { 
		 
		//echo "<br> CR ".$CRRefNo." ".$VendorCode." ".$ReqDate." ".$LastPostDate."  ".$date_diff;
		//$CRRefNo_1 = str_replace("-", "", $CRRefNo);
		

		mysqli_query($insightDBConn,$sql_insert);
		
	  	echo "\n".$sql_insert;
		
	   	if ($CR_filtered == -1) {
			$sql_update_new = "update tblVendor set CR_filtered = 1, LastUpdUser = 'Insight', LastUpdDate= '$now' where EpicorCode = '$vendor_code'";
			mysqli_query($insightDBConn,$sql_update_new);
			echo "\n".$sql_update_new;
		}
	
	}
}
	
$new_last_post_date =  date('Y-m-d', strtotime('-1 day', strtotime($now)));

$sql_update = "update tblGenericCode set description = '$new_last_post_date' where CodeType = 'SysDefault' 
                   and CodeCat = 'ISOldInv' and CodeValue = 'LastPost'";
				   
mysqli_query($insightDBConn, $sql_update);
	
echo "\n\n\n".$sql_update;


echo __FILE__." end\n";

   
