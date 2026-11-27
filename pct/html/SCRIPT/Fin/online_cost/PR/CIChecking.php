<?php
include_once(realpath(__DIR__ . "/../../../common/common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/lib_common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/email.inc.php"));


echo __FILE__." start\n";

global $insightDBConn;

/* 
	variables
*/

$log_date	 	= date("Y-m-d H:i:s", time());
$interval		= [60, 30, 1];
// $cnt_suffix		= array("st", "nd", "rd");
$s_of_day		= ["s", "s", ""];
$dtp_suffix 	= "DAYALERT";

echo "date = $log_date\n";
/* 
	procedures
*/

for ($i=0; $i<count($interval); $i++) {
	
	echo $interval[$i]." day".$s_of_day[$i]." checking start: \n";
	
	$sql = "SELECT ID, DATEDIFF(ADDDATE(EndDate, -TermNoticeDay), CURRENT_DATE) AS DateDiff
		FROM tblPCCostItem
		WHERE ItemCode = 'MRC' 
			AND (ItemStatus = 'Active' OR ItemStatus = 'Pending') 
			AND CURRENT_DATE BETWEEN ADDDATE(ADDDATE(EndDate, -TermNoticeDay), -$interval[$i]) AND ADDDATE(ADDDATE(EndDate, -TermNoticeDay), -";
	$sql .= isset($interval[$i+1])?$interval[$i+1]+1:1;
	$sql .= ")";
	// echo $sql."\n\n";
	
	$query = mysqli_query($insightDBConn, $sql);
	while ($value = mysqli_fetch_array($query)) {
		echo "     ".$value["ID"]." - ";
		
		$doc_type = str_pad($interval[$i], 2, "0", STR_PAD_LEFT).$dtp_suffix;

		$sql = "SELECT COUNT(*) FROM tblPCEventLog
			WHERE LevelInd = 'CostItem'
				AND DocType = '$doc_type'
				AND ReferenceID = ".$value["ID"];
		echo "\n\n";
		
		$result = mysqli_query($insightDBConn, $sql);
		$alert_sent = mysqli_fetch_array($result)[0];
		echo "alert_sent: ".$alert_sent." - ";	
		
		if (!$alert_sent) {
			$event_dtl = "Expiry email alert (".$value["DateDiff"]." day".$s_of_day[$i]." prior to sending termination notice) sent to requester";
		
			if (sendExpiryEmail($value["ID"], $value["DateDiff"], $s_of_day[$i])) { 
				echo "email ok - ";
				
				$sql = "INSERT INTO tblPCEventLog (LevelInd, ReferenceID, LogDate, LogUser, DocType, Action, Description, Attachment) 
					VALUES ('CostItem', '".$value["ID"]."', '$log_date', 'insight', '$doc_type', NULL, '$event_dtl', NULL)";
				// echo $sql."\n\n";
				
				$result = mysqli_query($insightDBConn, $sql);
				if ($result) echo "insert ok"; 				
			}

		} echo "\n";
	}	
	
	echo "End of ".$interval[$i]." day".$s_of_day[$i]." checking.\n\n";
}


/*
	functions
*/

function sendExpiryEmail($id, $interval, $s_of_day) {
    global $insightDBConn;
	global $webhynet_email;
	global $intranet_naming;
	// global $PHP_AUTH_USER;
	// global $BDM_FullName;
	// global $server_path;	
	$frm_title 	= "$intranet_naming System";
	$headers 	= $webhynet_email;
    $recipient 	= [];
	$to_title 	= [];
	$cc = [];
	
	$query = mysqli_query($insightDBConn, "SELECT * FROM tblPCCostItem WHERE ID = '$id'");
	$ReqInfo = mysqli_fetch_assoc($query);
	// $query = mysql_query("SELECT * FROM tblPCActFlow WHERE LevelInd = 'PRReq' AND ReferenceID = '$id'");
	// while ($value = mysql_fetch_array($query)) {
		// if ($value["Role"]) $ReqInfo[$value["Role"]] = $value["ActionUser"];
		// $ReqInfo["Role"][$value["Sequence"]] = $value["ActionUser"];
	// }
	$ciid = CIID($id);

	$action_user = $ReqInfo["RequestUser"];

	$sql = "SELECT Email FROM tblStaffInfo WHERE LoginName = '".$action_user."'";
	$rs = mysqli_query($insightDBConn, $sql);
	$row = mysqli_fetch_assoc($rs);

	if (!empty($row['Email'])) {
      $recipient[0] = $row['Email'];
      $to_title[0] = $row['Email'];
    } else {
      echo "email skipped - ";
      return false;
    }

	// $sql = "SELECT Email FROM tblStaffInfo 
		// WHERE LoginName IN ('".$ReqInfo["Role"]["1"]."','".$ReqInfo["Role"]["2"]."') 
		// AND LoginName NOT IN ('$action_user')";
	// // echo $sql;
	// $rs = mysql_query($sql);
	// while ($row = mysql_fetch_object($rs))	{
		// if ($row->Email != ""){
			// $cc[] = $row->Email;
		// }
	// }

  $ReqInfo["SignedCo_FullName"] = "";
  $ReqInfo["Vendor_FullName"] = "";
  $ReqInfo["CostType_FullName"] = "";

  $query = mysqli_query($insightDBConn, "SELECT CASE WHEN Branch IS NULL THEN CoName ELSE concat(CoName, ' - ', Branch) END as CoName, ID From tblRegisteredCo where ID = ".$ReqInfo["SignedCo"]);
	while($value = mysqli_fetch_array($query))
		$ReqInfo["SignedCo_FullName"] = $value["CoName"];

	$query = mysqli_query($insightDBConn, "SELECT CoName FROM tblVendor WHERE EpicorCode <> '' AND EpicorCode = '".$ReqInfo["VendorCode"]."'");
	while($value = mysqli_fetch_array($query))
		$ReqInfo["Vendor_FullName"] = $value["CoName"];
		
	// $query = mysql_query("SELECT Description FROM tblGenericCode WHERE CodeType='CurrCode' and CodeValue = '".$ReqInfo['Currency']."'");
	// while($value = mysql_fetch_array($query)) 
		// $ReqInfo["Currency_FullName"] = $value["Description"];

	$query = mysqli_query($insightDBConn, "SELECT CodeValue, Description FROM tblGenericCode WHERE CodeType = 'CostType' and CodeValue = '".$ReqInfo["CostType"]."'");
	while($value = mysqli_fetch_array($query)) {
		$ReqInfo["CostType_FullName"] = $value["Description"];
	}

	// // $query = mysql_query("SELECT Description FROM tblGenericCode WHERE CodeCat = 'EventLogPR' and CodeType = 'DocType' AND CodeValue = '$event_type'");
	// // while($value = mysql_fetch_array($query)) {
		// // $ReqInfo["EventType_FullName"] = $value["Description"];
	// // }
	// $ReqInfo["EventType_FullName"] = "PO Update";

	// $query = mysql_query("SELECT Description FROM tblGenericCode WHERE CodeType = 'Status' AND CodeCat = 'PR' AND CodeValue = '".$ReqInfo['CurrentStep']."'");
	// while($value = mysql_fetch_array($query)) {
		// $ReqInfo["CurrentStep_FullName"] = $value["Description"];
	// }

	$subject = "System Reminder for Cost Item ".$ciid." - ".$interval." day$s_of_day prior to sending termination notice";
	$message = "This cost items will be expired soon, please check and initiate the renewal/termination process for the cost items. Thanks.\r\n\n";
	$message .= "Cost Item ID :  ".$ciid."\r\n\n";
	$message .= "Cost Type :  ".$ReqInfo["CostType_FullName"]."\r\n\n";
	$message .= "Signed Company:  ".$ReqInfo["SignedCo_FullName"]."\r\n\n";
	$message .= "PR ID :  ".getPRIDWithLineNum($ReqInfo["ReqDetailID"])."\r\n\n";
	$message .= "PO Number :  ".$ReqInfo["PONum"]."\r\n\n";
	$message .= "Vendor Name :  ".$ReqInfo["Vendor_FullName"]."\r\n\n";
	$message .= "CI Description :  ".$ReqInfo["Description"]."\r\n\n";
	$message .= "Vendor Billing Start Date :  ".date("d-M-Y", strtotime($ReqInfo["StartDate"]))."\r\n\n";
	$message .= "Vendor Billing Stop Date :  ".date("d-M-Y", strtotime($ReqInfo["EndDate"]))."\r\n\n";
	$message .= "Termination Notice (days) :  ".$ReqInfo["TermNoticeDay"]."\r\n\n";
	$message .= "Currency :  ".$ReqInfo["Currency"]."\r\n\n";
	$message .= "Unit Cost :  ";
	$message .= ($ReqInfo["Currency"]=="JPY"||$ReqInfo["Currency"]=="KRW")?number_format($ReqInfo["UnitCost"],0):number_format($ReqInfo["UnitCost"],2);
	$message .= "\r\n\n";
	$message .= "Unit Cost (USD) :  ".number_format($ReqInfo["USDAmount"],2)."\r\n\n";
	$message .= "Qty/Contract Period :  ".$ReqInfo["Quantity"]."\r\n\n";
	$message .= "Vendor Circuit ID :  ".$ReqInfo["VendorCircuitID"]."\r\n\n";
	$message .= "PCCW Global Service ID :  ".$ReqInfo["PCCWGServiceID"]."\r\n\n";
	$message .= "SR Number :  ".$ReqInfo["SRNum"]."\r\n\n";
	$message .= "USN :  ".$ReqInfo["UniversalServiceNumber"]."\r\n\n";
	$message .= "Project Number :  ".$ReqInfo["ProjectNum"]."\r\n\n";
	// if ($PHP_AUTH_USER != $action_user) {

    if (!smtp_mailcc($recipient, $to_title, $subject, $message, $headers, $frm_title, $cc)) echo "\ncould not send email";
		//else echo $message;
	// }
	//else echo "No user";
	
	return true;
}

function getPRIDWithLineNum($ReqDetailID) {
    global $insightDBConn;
	$sql = "SELECT ReqID, LineNum FROM tblPCReqDetail WHERE ID = $ReqDetailID";
//	echo $sql."\n";
	$query = mysqli_query($insightDBConn, $sql);
	$result = mysqli_fetch_row($query);
	if ($result) {
		$id_line = PRID($result[0])."-".$result[1];
	} else {
		$id_line = "";
	}
	
	return $id_line;
}

echo __FILE__." end\n";

