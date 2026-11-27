<?php

include_once(realpath(__DIR__ . "/../../../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../../../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/lib_common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/email.inc.php"));


echo __FILE__." start\n";

global $insightDBConn;

/* 
	variables
*/

$date_format 	= date("Y-m-d H:i:s", time());
$event_dtl		= "PO has been successfully created in Epicor";

echo "date = $date_format\n";
/* 
	procedures
*/

$sql = "SELECT ID, PONum, SignedCo, CurrentStep FROM tblPCReqHeader
	WHERE PONum IS NOT NULL	AND PONum <> '' AND CurrentStep in (4, 10)";
$query = mysqli_query($insightDBConn, $sql);

while ($value = mysqli_fetch_assoc($query)) {
	echo $value["ID"]." - ";

	$sql = "SELECT COUNT(*) AS counter FROM tblPCEventLog
		WHERE LevelInd = 'ReqHeader' AND DocType = 'POCREATE' AND ReferenceID = '".$value["ID"]."'";
	$po_created = getOneCell($sql);
	echo "po_created: ".$po_created." - ";
		
	if (!$po_created) {

//		$sql = "SELECT lpad(CoCode, 3, '0')
//			FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID
//			WHERE ID = ".$value["SignedCo"];
//		$EPI_DB_NAME = "BTN".getOneCell($sql);
//		$x = mssql_connect($EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD);
//		$epicor_conn = mssql_select_db($EPI_DB_NAME, $x);
        $epicorConn = connectEpicor($value["SignedCo"]);

        if (!$epicorConn) {
          echo "epicor conn failed - \n";
          continue;
        }

		$sql = "SELECT COUNT(*) AS counter FROM purchase WHERE po_no = '".$value["PONum"]."'";
		$po_found = dbSqlSrvResult($epicorConn, $sql, 0, "counter");
		echo "po_found: ".$po_found." - ";
        sqlsrv_close($epicorConn);
		
		if ($po_found && in_array($value["CurrentStep"], [4, 10])) {
			$sql = "INSERT INTO tblPCEventLog (LevelInd, ReferenceID, LogDate, LogUser, DocType, Action, Description, Attachment) 
				VALUES ('ReqHeader', '".$value["ID"]."', '$date_format', '', 'POCREATE', 'STATUS', '$event_dtl', NULL)";
			$result = mysqli_query($insightDBConn, $sql);
			if ($result) echo "insert ok - "; 
			
			sendPOUpdateEmail($value["ID"], $event_dtl); 
			echo "email ok";
		} 
	} echo "\n";
}

echo __FILE__." end\n";


/*
	functions
*/

function getUserFullName($login) {
  global $User_FullName;

  return $User_FullName[$login] ?? "";
}

function sendPOUpdateEmail($id, $event_dtl) {
    global $insightDBConn;
	global $webhynet_email;
	global $intranet_naming;
	// global $PHP_AUTH_USER;
	global $User_FullName;
	global $server_path;	
	$frm_title 	= "$intranet_naming System";
	$headers 	= $webhynet_email;
	$recipient 	= [];
	$to_title 	= [];
    $cc = [];
	
	$query = mysqli_query($insightDBConn,"SELECT * FROM tblPCReqHeader WHERE ID = '$id'");
	$ReqInfo = mysqli_fetch_assoc($query);
	$query = mysqli_query($insightDBConn, "SELECT * FROM tblPCActFlow WHERE LevelInd = 'PRReq' AND ReferenceID = '$id'");
	while ($value = mysqli_fetch_assoc($query)) {
		if ($value["Role"]) $ReqInfo[$value["Role"]] = $value["ActionUser"];
		$ReqInfo["Role"][$value["Sequence"]] = $value["ActionUser"];
	}
	$prid = PRID($id);

	if (!isset($ReqInfo["Role"]) || !isset($ReqInfo["Role"]["2"])) {
      echo "email skipped - ";
      return;
    }

	$action_user = $ReqInfo["Role"]["2"];

	$sql = "SELECT Email FROM tblStaffInfo WHERE LoginName = '".$action_user."'";
	$rs = mysqli_query($insightDBConn, $sql);
	$row = mysqli_fetch_assoc($rs);
	if ($row["Email"]) {
      $recipient[0] = $row["Email"];
      $to_title[0] = $row["Email"];
    } else {
      echo "email skipped - ";
      return;
    }


	$sql = "SELECT Email FROM tblStaffInfo 
		WHERE LoginName IN ('".$ReqInfo["Role"]["1"]."','".$ReqInfo["Role"]["2"]."') 
		AND LoginName NOT IN ('$action_user')";
	// echo $sql;
	$rs = mysqli_query($insightDBConn, $sql);
	while ($row = mysqli_fetch_assoc($rs))	{
		if ($row["Email"] && $row["Email"] != ""){
			$cc[] = $row["Email"];
		}
	}

    $ReqInfo["SignedCo_FullName"] = '';
    $ReqInfo["Vendor_FullName"] = '';
    $ReqInfo["Currency_FullName"] = '';
    $ReqInfo["CostType_FullName"] = '';
    $ReqInfo["CurrentStep_FullName"] = '';

    $query = mysqli_query($insightDBConn,"SELECT CASE WHEN Branch IS NULL THEN CoName ELSE concat(CoName, ' - ', Branch) END as CoName, ID From tblRegisteredCo where ID = ".$ReqInfo["SignedCo"]);
	while($value = mysqli_fetch_assoc($query))
		$ReqInfo["SignedCo_FullName"] = $value["CoName"];
	
	$query = mysqli_query($insightDBConn,"SELECT CoName FROM tblVendor WHERE EpicorCode <> '' AND EpicorCode = '".$ReqInfo['VendorCode']."'");
	while($value = mysqli_fetch_assoc($query))
		$ReqInfo["Vendor_FullName"] = $value["CoName"];
		
	$query = mysqli_query($insightDBConn,"SELECT Description FROM tblGenericCode WHERE CodeType='CurrCode' and CodeValue = '".$ReqInfo['Currency']."'");
	while($value = mysqli_fetch_assoc($query))
		$ReqInfo["Currency_FullName"] = $value["Description"];

	$query = mysqli_query($insightDBConn,"SELECT CodeValue, Description FROM tblGenericCode WHERE CodeType = 'CostType' and CodeValue = '".$ReqInfo['CostType']."'");
	while($value = mysqli_fetch_assoc($query)) {
		$ReqInfo["CostType_FullName"] = $value["Description"];
	}

	// $query = mysqli_query("SELECT Description FROM tblGenericCode WHERE CodeCat = 'EventLogPR' and CodeType = 'DocType' AND CodeValue = '$event_type'");
	// while($value = mysqli_fetch_array($query)) {
		// $ReqInfo["EventType_FullName"] = $value["Description"];
	// }
	$ReqInfo["EventType_FullName"] = "PO Update";

	$query = mysqli_query($insightDBConn,"SELECT Description FROM tblGenericCode WHERE CodeType = 'Status' AND CodeCat = 'PR' AND CodeValue = '".$ReqInfo['CurrentStep']."'");
	while($value = mysqli_fetch_assoc($query)) {
		$ReqInfo["CurrentStep_FullName"] = $value["Description"];
	}

	$subject = "Purchase Request Event Log: ".$prid;
	$message = "Event Log has been added for Purchase Request $prid. Please note the change to the PR and proceed on actions when appropriate.\r\n\n";
	$message .= "Event Log Type :  ".$ReqInfo["EventType_FullName"]."\r\n\n";
	if ($event_dtl) $message .= "Event Log Description :  ".stripslashes($event_dtl)."\r\n\n";
	$message .= "Current PR status :  ".$ReqInfo['CurrentStep_FullName']."\r\n\n";
	$message .= "Signed Company:  ".$ReqInfo['SignedCo_FullName']."\r\n\n";
	$message .= "Cost Type :  ".$ReqInfo["CostType_FullName"]."\r\n\n";
	$message .= "Vendor Name :  ".$ReqInfo['Vendor_FullName']."\r\n\n";
	$message .= "PR Description :  ".$ReqInfo['Description']."\r\n\n";
	$message .= "PR Amount (Local Curr) : ".$ReqInfo['Currency']." ";
	$message .= ($ReqInfo["Currency"]=="JPY"||$ReqInfo["Currency"]=="KRW")?number_format($ReqInfo["TotalAmt"],0):number_format($ReqInfo["TotalAmt"],2);
	$message .= "\r\n\n";
	$message .= "PR Amount (USD) : ".number_format($ReqInfo['TotalAmt_USD'],2)."\r\n\n";
	$message .= "PO Number : ".$ReqInfo['PONum']."\r\n\n";
	$message .= "Processor : ".getUserFullName($ReqInfo["Role"]["2"])."\r\n\n";
	$message .= "Approver : ".getUserFullName($ReqInfo["Role"]["3"])."\r\n\n";
	$message .= "Please click below for request $prid details.\r\n\n";
	$message .="************************************************************\r\n\n";
	$message .="Please Note: If clicking on the URL does not work,\r\n\n";
	$message .="please copy and paste the entire URL in your browser window\r\n\n";
	$message .="************************************************************\r\n\n";
	$message .= "$server_path"."/pct82/pur/purchase-request/Fin/online_cost/PR/CostRequest.php?ID=".$id."";
	// if ($PHP_AUTH_USER != $action_user) {
		if (!smtp_mailcc($recipient, $to_title, $subject, $message, $headers, $frm_title, $cc)) echo "\ncould not send email";				
		//else echo $message;
	// }
	//else echo "No user";
}

