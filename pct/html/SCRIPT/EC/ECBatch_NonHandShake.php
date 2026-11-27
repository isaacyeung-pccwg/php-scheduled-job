<?php
/*
=======================================================================================================
php 7 upgrade project
Modified by Felix 20210302
=======================================================================================================

SIT GCP 
/home/{your gcp account}/src/pct/html/SCRIPT/EC/ECBatch_NonHandShake.php

*/
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__."/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/email.inc.php"));

define("phpInc_root", realpath(__DIR__ . "/../../../") . "/phpInc/");

$epicorDBConn = connectEpicorDefaultDb();

$corpCardRefNoSuffix = '';
$nonCorpCardRefNoSuffix = '';
$ECIDStartFrom = 100000;
$printSubTotal = 'Y';

// init email parameters, and load from tblGenericCode in sendEmail()
$subject = 'Insight Daily Report - Non-handshake EC [Invalid Entity]';
global $webhynet_email;
$From = $webhynet_email;
global $intranet_naming;
$FromTitle = $intranet_naming . " System";
global $insightDBConn;

$fullPathFileName = '';
// end init email parameters

$now=date("Y-m-d H:i:s");

$unpostReportArray = [];
array_push($unpostReportArray, ['Company Code', 'Company Name', 'EC ID', 'Corp Card', 'VN Code', 'Requester', 'Request Date', 'Fin. Approve Date', 'EC Status', 'Currency', 'Payment Amount', 'Payment Processor', 'Voucher Processor']);

$unpostSubtotalArray = [];
array_push($unpostSubtotalArray, ['Company Code', 'No. of records', 'Subtotal Amount']);

echo 'Process starts...<br/><br/>';

// get NonEpicor entity, 
// If the entities is more than one, entityString will be separated by comma.
$entityString = getNonEpicorEntity();
if($entityString == false 
	|| $entityString == "") {
	die("Error !! Cannot get Non Epicor Entity config");		
}

// Get records from EC table which status is 'A' ~ 'Approved' or 'R' ~ 'Pre-process'

$sql = "SELECT  e.ID, ECRefNo, Requester,
			LocalCcy, Currency1, Currency2, Currency3, 
			FXRate1, FXRate2, FXRate3, 
			ExCcy1, ExCcy2, ExCcy3, ExCcy4, ExCcy5, 
			ExCcy6, ExCcy7, ExCcy8, ExCcy9, ExCcy10, 
			ExCcy11, ExCcy12, ExCcy13, 
			CASE WHEN FinApprDate = '0000-00-00 00:00:00' THEN '' 
				ELSE DATE_FORMAT(FinApprDate, '%Y-%m-%d')
			END FinApprDate, 
			ExAmt1, ExAmt2, ExAmt3, ExAmt4, ExAmt5, 
			ExAmt6, ExAmt7, ExAmt8, ExAmt9, ExAmt10, 
			ExAmt11, ExAmt12, ExAmt13, e.Requester,
			CASE WHEN ReqDate = '0000-00-00 00:00:00' THEN '' 
				ELSE DATE_FORMAT(ReqDate, '%Y-%m-%d')
			END ReqDate, 
			e.FormStatus, s.Company, s.StaffNameFirst, s.StaffNameLast, s.StaffNickname, 
			a.StatusName, e.CorpCardType, s.VendorID, f.ActionUser, c.CoName,
			si.StaffNameFirst proc_first, si.StaffNameLast proc_last, si.StaffNickname proc_nick,
			vp.StaffNameFirst voucproc_first, vp.StaffNameLast voucproc_last, vp.StaffNickname voucproc_nick
		FROM tblExpClaim e
			INNER JOIN tblAppStatus a on e.FormStatus = a.ID
			INNER JOIN tblStaffInfo s ON e.Requester = s.LoginName
			LEFT JOIN tblPCActFlow f on f.LevelInd = 'EC' and f.ReferenceID = e.ID and f.Role = 'Payment Processor'
			LEFT JOIN tblPCActFlow fv on fv.LevelInd = 'EC' and fv.ReferenceID = e.ID and fv.Role = 'Processor'
			LEFT JOIN tblStaffInfo si ON (f.ActionUser = si.LoginName)
			LEFT JOIN tblCo_Entities c ON (s.Company = c.Cocode)
			LEFT JOIN tblStaffInfo vp ON (fv.ActionUser = vp.LoginName)
		WHERE e.FormStatus IN ('A', 'R') 
		AND e.ID >= $ECIDStartFrom
		AND (s.Company in ($entityString))
		ORDER BY s.Company ASC, e.ID ASC";
//echo $sql;
$result = mysqli_query($insightDBConn, $sql);

if($result) {
	$unpostCompanySubtotal = 0;
	$unpostCompanyCount = 0;
	
	while ($row = mysqli_fetch_assoc($result)) {
	
		$ECRefNo = $row['ID'];
		
		$companyCode = $row['Company'];
		
		if($printSubTotal=='Y') {
			if(!empty($oldCompanyCode)) {
				if(!($oldCompanyCode === $companyCode)) {
					array_push($unpostSubtotalArray, [$oldCompanyCode, $unpostCompanyCount, $unpostCompanySubtotal]);
					$unpostCompanySubtotal = 0;
					$unpostCompanyCount = 0;
				}
			}
		}
		$oldCompanyCode = $companyCode;
		$corpCardRefNo = $row['ECRefNo'] . $corpCardRefNoSuffix;
		$nonCorpCardRefNo = $row['ECRefNo'] . $nonCorpCardRefNoSuffix;
		$formStatus = $row['FormStatus'];
		$corpCardType = $row['CorpCardType'];
		$vendorID = $row['VendorID'];
		$vendorInfo = getVendorInfo($corpCardType, $vendorID);
		$vendorCode = $vendorInfo['vendorCode'];
		$vendorCompanyCode = $vendorInfo['vendorCompanyCode'];

		$ExAmtLocal = calculateLocalAmount($row);
		
		$finApprDate = getFinApproverDate($row['ID']);
		
		// loop through all 12 items
		for ($i=1; $i<13; $i++){
			if($row['ExAmt'.$i]>0){
				//array_push($unpostReportArray, array($row['Company'], $row['CoName'], $row['ECRefNo'], $row['CorpCardType'], $vendorCode, getUserFullName($row['StaffNameFirst'], $row['StaffNameLast'], $row['StaffNickname']), $row['ReqDate'], $row['FinApprDate'], $row['StatusName'], $row['LocalCcy'], $ExAmtLocal, getUserFullName($row['proc_first'], $row['proc_last'], $row['proc_nick']), getUserFullName($row['voucproc_first'], $row['voucproc_last'], $row['voucproc_nick'])));
				array_push($unpostReportArray, [$row['Company'], $row['CoName'], $row['ECRefNo'], $row['CorpCardType'], $vendorCode, getUserFullName($row['StaffNameFirst'], $row['StaffNameLast'], $row['StaffNickname']), $row['ReqDate'], $finApprDate, $row['StatusName'], $row['LocalCcy'], $ExAmtLocal, getUserFullName($row['proc_first'], $row['proc_last'], $row['proc_nick']), getUserFullName($row['voucproc_first'], $row['voucproc_last'], $row['voucproc_nick'])]);
				
				$unpostCompanySubtotal += $ExAmtLocal;
				$unpostCompanyCount ++;
				break;
			}
		}
	}
	// print subtotal for last company
	if($printSubTotal=='Y') {
		if(isset($oldCompanyCode)) {
			array_push($unpostSubtotalArray, [$oldCompanyCode, $unpostCompanyCount, $unpostCompanySubtotal]);
		}
	}
}else{
	echo 'no result for unpost<br />';
}

$sql = "SELECT CodeValue, Description
			FROM tblGenericCode 
			WHERE CodeType='ECScript' 
			AND CodeCat = 'sendemail'
			AND CodeSubcat = 'non-hs'
			AND ActiveFlag = 1
			AND FilterCode = 'unpost'
			ORDER BY Sequence";
$result = mysqli_query($insightDBConn, $sql);
$cc = ""; //initial undefine variable
while ($row = mysqli_fetch_assoc($result)) {
	
	if($row['CodeValue']=='recipient') {
		$recipients = explode(',',$row["Description"]);
		$toTitle = $recipients;
	}
	if($row['CodeValue']=='cc') {
		$cc = explode(',',$row["Description"]);
	}
}
if(count($recipients)>0) {
	$fullPathCSV = generateCSV($unpostReportArray, '1');
	
	echo 'Preparing email...<br/>';	
	
	$body_message = generateHTMLTable($unpostSubtotalArray);
	sendEmail($recipients, $toTitle, $cc, $body_message, $fullPathCSV, $subject);
	
	echo 'Email sent!' . '<br/><br/>';
	
	//unlink($fullPathCSV);
}

unset($recipients);
unset($cc);

echo 'Process finished...';

function getVendorInfo($corpCardType, $vendorID) {
	$vendorInfo = [];
	global $insightDBConn;

	if(empty($corpCardType)) {
		$sql = "SELECT EpicorCode, CoName
				FROM tblVendor
				WHERE ID = $vendorID";
		$result = mysqli_query($insightDBConn, $sql);
		if($result) {
			$row = mysqli_fetch_row($result);
			$vendorInfo['vendorCode'] = $row[0];
			$vendorInfo['vendorCompanyCode'] = $row[1];
		}else{
			return false;
		}
	}else{
		//need to check
		$sql = "SELECT Description 
				FROM tblGenericCode 
				WHERE CodeType = 'SysDefault' 
				AND CodeCat = 'ECCardVend' 
				AND CodeValue = '$corpCardType'";
		$result = mysqli_query($insightDBConn, $sql);
		if($result) {
			$row = mysqli_fetch_row($result);
			$vendorInfo['vendorCode'] = $row[0];
			
			$sql = "SELECT CoName
					FROM tblVendor
					WHERE EpicorCode = '" . $vendorInfo['vendorCode'] . "'";
			$result = mysqli_query($insightDBConn, $sql);
			if($result) {
				$row = mysqli_fetch_row($result);
				$vendorInfo['vendorCompanyCode'] = $row[0];
			}else{
				return false;
			}
		}else{
			return false;
		}
	}
	return $vendorInfo;
}

function getUserFullName($StaffNameFirst, $StaffNameLast, $StaffNickname) {
	$fullName = '';
	if($StaffNameLast!='') {
		$fullName=$StaffNameLast.", ".$StaffNameFirst;
	}
	if($StaffNickname!='') {
		$fullName .= ", ".$StaffNickname;
	}
	return $fullName;
}

function calculateLocalAmount($row) {
	$LocalCcy=$row['LocalCcy'];
	$Currency1=$row['Currency1'];
	$Currency2=$row['Currency2'];
	$Currency3=$row['Currency3'];
	$FXRate1=$row['FXRate1'];
	$FXRate2=$row['FXRate2'];
	$FXRate3=$row['FXRate3'];
	$ExAmtTotal = 0; //init undefined value
	for ($i=1; $i<13; $i++){
		$ExAmtLocal=0;
		$ExCcy=$row['ExCcy' . $i];
		$ExAmt=$row['ExAmt' . $i];
		if($ExCcy) {
			if($ExCcy==$LocalCcy){
				$ExAmtLocal = $ExAmt;
			}else if($ExCcy==$Currency1){
				$ExAmtLocal = round($ExAmt * $FXRate1, 2);
			}else if($ExCcy==$Currency2){
				$ExAmtLocal = round($ExAmt * $FXRate2, 2);
			}else if($ExCcy==$Currency3){
				$ExAmtLocal = round($ExAmt * $FXRate3, 2);
			}
		}else {
			$ExAmtLocal=0;
		}
		$ExAmtTotal += $ExAmtLocal;
	}
	return $ExAmtTotal;
}

function generateHTMLTable($rows){
	if( sizeof( $rows ) > 0 ) {
		$msg_body = "<table border=\"1\"  bordercolor=\"#000000\" cellspacing=\"0\" cellpadding=\"5\" width=\"100%\">";
		$counter = 0;
		foreach ($rows as $row) {
			$msg_body = $msg_body . "<tr>";
			foreach ($row as $column) {
				$msg_body = $msg_body . "<td><font style=\"font-size:12px;font-family:Courier New;\">$column</font></td>";
			}
			$msg_body = $msg_body . "</tr>" . "\r\n";
			$counter++;
		}
		$msg_body = $msg_body . "</table>";	
	}
	else { 
		$msg_body = ""; 
	}
	return $msg_body;	
}

function generateCSV($rowArr, $suffix) {
	if(isset($suffix)) {
		$filename = 'ECScriptNZ' . date("Ymd") . time() . '_' . $suffix . '.csv';
	} else {
		$filename = 'ECScriptNZ' . date("Ymd") . time() . '.csv';
	}
	//Php7 NFS ReportCenter log storing, __PCT_PHP_RPT_CENTER_FILES__ is defined in common.inc.php 
	$fullPathFileName = __PCT_PHP_RPT_CENTER_FILES__ . $filename;
	$fHandle = fopen($fullPathFileName, "a");

	if($fHandle) {
		if( sizeof( $rowArr ) > 0 ) {
			echo 'Writing to ' . $filename . '<br/>';
			foreach($rowArr as $row) {
				$outputline = "";
				foreach($row as $column) {

					if(str_contains((string) $column, ',')) {
						$column = '"' . $column . '"';
					}

					$outputline .= $column . ",";
				}
				fwrite($fHandle, $outputline . "\n");
			}			
			echo 'Writing completed.' . '<br/>';
		}
		fclose($fHandle);
	} else {
		echo 'Cannot create csv file.' . '<br/>';
	}
	
	return $fullPathFileName;
}

function sendEmail($recipients, $toTitle, $cc, $reportHtml, $fullPathFileName, $subject) {
	global $From;
	global $FromTitle;
	$message = "<p style=\"font-family:Courier New;\">Dear Sir,<p/>
				<p style=\"font-family:Courier New;\">The outstanding Expense Claim Report is listed as below:</p>";
	$emailTemplate = "<html>";
	$emailTemplate .= "<head>";
	$emailTemplate .= "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />";
	$emailTemplate .= "<title>Insight EC Script</title>";
	$emailTemplate .= "</head>";
	$emailTemplate .= "<body>";
	
	$emailTemplate .= $reportHtml;
	
	$emailTemplate .= "</body>";
	$emailTemplate .= "</html>";
	$message .= $emailTemplate;

	$Atth = [$fullPathFileName];

	$msgType = 'html';
	$Bcc = "";
	$EmbeddedImages = "";
	if(!smtp_into_abc($recipients, $toTitle, $subject, $message, $msgType, $From, $FromTitle, $cc, $Bcc, $Atth, $EmbeddedImages)) echo '<br>could not send email';
}

function getFinApproverDate($ID) {
/*
	if(!$type) {
		return false;
	}
	$sql = "SELECT LogDate
	FROM tblPCEventLog
	WHERE LevelInd = 'EC'
	AND ReferenceID = $ID
	AND Description LIKE '%Fin. Approver%'
	ORDER BY LogDate DESC";
*/
	global $insightDBConn;
	$sql = "SELECT max(LogDate) as LogDate
	FROM tblPCEventLog
	WHERE LevelInd = 'EC'
	AND ReferenceID = $ID
	AND Description = 'EC Status > Approved'";

	$result = mysqli_query($insightDBConn, $sql);
	if($row = mysqli_fetch_assoc($result)) {
		return $row["LogDate"];
	}
	return false;
}

function getNonEpicorEntity() {
	global $insightDBConn;
	$sql = "SELECT Description AS SignedCo 
		FROM tblGenericCode 
		WHERE CodeType = 'ECCheck' 
		AND CodeCat = 'ECHandShake' 
		AND CodeValue = 'NonEpicor' ";
	$result = mysqli_query($insightDBConn, $sql);
	if($row = mysqli_fetch_assoc($result)) {
		
		$entityString = "";
		
		$sql = "SELECT CoCode 
			FROM tblCo_Entities 
			WHERE SignedCo IN (" . $row["SignedCo"] . ")";
		$result1 = mysqli_query($insightDBConn, $sql);
		while ($row1 = mysqli_fetch_assoc($result1)) {
			$entityString .= "'" . $row1["CoCode"] . "',";
		}
		return substr($entityString, 0, strlen($entityString)-1);
	}
	return false;
}
function isProduction()
{
    $is_prod_env = 0;
    $ini_file = phpInc_root . "/config.ini";
    if (file_exists($ini_file)) {
        //$ini_array = parse_ini_file($ini_file, true );
        $ini_array = parse_ini_string(file_get_contents($ini_file), true, INI_SCANNER_RAW);
        if (isset($ini_array['STRINGS']['environment'])) {
            $the_value = $ini_array['STRINGS']['environment'];
            if ($the_value == "PRODUCTION") {
                //echo "the_value == PRODUCTION";
                $is_prod_env = 1;
            } else {
                //echo "the_value <> PRODUCTION";
            }
        } else {
            //echo "value not set";
        }
    } else {
        //echo "File not found";
    }
    return $is_prod_env;
}
