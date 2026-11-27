#!/usr/local/bin/php -q
<?php
	//file holder karen 2014-1-16 #21559
	
	//Start of Main()
	include_once(realpath(__DIR__."/../common/common.inc.php"));
	include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));	

	include_once(realpath(__PCT_PHP_INC_ROOT__."/function.inc.php"));
	include_once(realpath(__PCT_PHP_INC_ROOT__."/encrypt.inc.php"));	
	
	//$today_time=date('Y-m-d H:i:s');
	$Expiry_Month=3;
	
	$SQL = "select now() today_time from dual";
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	$today_time = $row->today_time;
	
	//remove password if they are created $Expiry_Month months ago	
	$SQL="SELECT * , 
		CASE 
		WHEN ExpiryDate = '0000-00-00 00:00:00'
		THEN $Expiry_Month
		WHEN ExpiryDate IS NULL 
		THEN $Expiry_Month
		ELSE TIMESTAMPDIFF( 
		MONTH , CreateDate, now( ) ) 
		END AS DiffMon
		FROM tblTempPasswordLog
		where
		(CASE 
		WHEN ExpiryDate = '0000-00-00 00:00:00'
		THEN $Expiry_Month
		WHEN ExpiryDate IS NULL 
		THEN $Expiry_Month
		ELSE TIMESTAMPDIFF( 
		MONTH , CreateDate, now( ) ) 
		END)>=$Expiry_Month
	";
//	echo "\n".$SQL;
	
	$res=mysqli_query($insightDBConn, $SQL);
	while($row=mysqli_fetch_object($res)){
			$SQL="DELETE from tblTempPasswordLog where ID=$row->ID";
//	echo "\n".$SQL;
			if(!mysqli_query($insightDBConn, $SQL)) echo "\nCleanup error - ".$SQL;
	}//end while
	
	//Inactive password if they are expiry
	$SQL="select * from tblTempPasswordLog where 
	(ExpiryDate = '0000-00-00 00:00:00' OR ExpiryDate is NULL or ExpiryDate<='$today_time') and
	Active=1";
//	echo "\n".$SQL;
	$expiry_res=mysqli_query($insightDBConn, $SQL);	
	while($expiry_row=mysqli_fetch_object($expiry_res)){
		$SQL="UPDATE tblTempPasswordLog set Active='0', InactiveReason='Password expired', LastUpdateDate=NOW() 
			where ID=$expiry_row->ID";
//	echo "\n".$SQL;
		if(!mysqli_query($insightDBConn, $SQL)) echo "\nUpdate tblTempPasswordLog error-".$SQL;
	}//end while
	
?>
