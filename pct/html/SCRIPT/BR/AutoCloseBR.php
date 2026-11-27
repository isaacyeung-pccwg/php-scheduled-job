<?php
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/lib_common.inc.php"));
include_once('reCalculateBR.php');

echo __FILE__." start\n";

global $insightDBConn;

$sql = "SELECT b.ID, r.Email as ReqEmail FROM tblBRBudget b
INNER JOIN tblPCActFlow a on a.ReferenceID = b.ID and a.LevelInd = 'BR' and a.Sequence = 1
INNER JOIN tblStaffInfo r on r.LoginName = a.ActionUser
WHERE b.ApprovedOpEx - b.SpentOpEx < 1  AND b.ApprovedCapEx - b.SpentCapEx < 1 AND b.BRStatus = 'Open' AND b.CurrentStep = 11;";
$result = getQueryResult($sql);
foreach ($result as $row) {
	$bid = $row['ID'];
	reCalculateBR($bid);
	
	$sql = "SELECT b.ID, r.Email as ReqEmail FROM tblBRBudget b
	INNER JOIN tblPCActFlow a on a.ReferenceID = b.ID and a.LevelInd = 'BR' and a.Sequence = 1
	INNER JOIN tblStaffInfo r on r.LoginName = a.ActionUser
	WHERE b.ApprovedOpEx - b.SpentOpEx < 1  AND b.ApprovedCapEx - b.SpentCapEx < 1 AND b.BRStatus = 'Open' AND b.CurrentStep = 11 AND b.ID = $bid;";
	$row = getQueryResult($sql);
	if (count($row) == 1) {
			
		$row = $row[0];
		
		
		//Added by Alan Ko
		//If the other PRs under this same BR is not yet Processed, then the BR should not be closed
		$closeBR = false;
		$checkPR_sql = "select distinct budgetId from tblPCReqHeader where budgetID = $bid and currentStep in (2,3,4,8,9,10);" ;  //Cannot close BR if one of PR is Awaiting Verification, Await Approval, Await Processing, Hold by Verifier, Approver, Processor  
		$checkPR_row = 	getQueryResult($checkPR_sql);	

        if (count($checkPR_row) >= 1) {		
		    //echo "bid: ".$bid." count: ".count($checkPR_row);
			//die();
		   	$closeBR=false;			
		}else{
			$closeBR=true;	
		}
		//------------check PR logic end
		
	  if($closeBR){ //Alan Ko  
		$message = "Budget ".BRID($bid)." is closed because the approved amount is used up.";
		
		$updatesql = "UPDATE tblBRBudget SET CurrentStep = 19, BRStatus = 'Closed', LastUpdUser = 'insight', LastUpdDate = NOW() WHERE ID = $bid";
		$logsql = "INSERT INTO tblPCEventLog (LevelInd, ReferenceID, LogDate, LogUser, DocType, Action, Description) VALUES ('BR', $bid, NOW(), 'insight', 'STATUS', 'Close', '$message')";
		mysqli_query($insightDBConn, $updatesql);
		mysqli_query($insightDBConn, $logsql);
		echo $logsql;
		$receipient = $row["ReqEmail"];
		
		// $receipient["cc"][] = array();
		// var_dump($receipient);
		$subject = "Budget Requests : ".BRID($bid)." is closed";
		$firstLine = "$message\r\n\n";
		SendBREmail($bid, $receipient, $subject, $firstLine);
	  } //Alan Ko
	}
	
}

function SendBREmail ($brid, $receipient, $subject, $firstLine, $lastLine = '') {
	global $webhynet_email;
	global $intranet_naming;
	
	$footer = getStandardFooter ($brid);
	$message = $firstLine.$lastLine.$footer;
	
	$FromTitle = "$intranet_naming System";
	$headers = $webhynet_email;
	$to = [$receipient];

    if ($to) {
        if (! smtp_mailcc($to, $to, $subject, $message, $headers, $FromTitle, []))
            echo "\ncould not send email";
    }
}
function getStandardFooter ($brid) {
	global $server_path;
	$mbrid = BRID($brid);
	$message = "Please click below for request $mbrid details.\r\n\n";
	$message .= "************************************************************\r\n\n";
	$message .= "Please Note: If clicking on the URL does not work,\r\n\n";
	$message .= "please copy and paste the entire URL in your browser window\r\n\n";
	$message .= "************************************************************\r\n\n";
	$message .= "$server_path/pct82/cir/budget-request/Fin/Budget/approval.php?id=".$brid;
	return $message;
}
function BRID($value) {
	return "BR".str_pad($value, 8, "0", STR_PAD_LEFT);
}

echo __FILE__." end\n";

