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

define("APPROVED", "Approved");
define("PREPROCESS", "Pre Process");
define("PROCESSED", "Processed");
define("phpInc_root", realpath(__DIR__ . "/../../../") . "/phpInc/");
$epicorDBConn = connectEpicorDefaultDb();

$corpCardRefNoSuffix = '';
$nonCorpCardRefNoSuffix = '';
$ECIDStartFrom = 100000;
$printSubTotal = 'Y';

// init email parameters, and load from tblGenericCode in sendEmail()
$subject = "Insight Daily Report";
global $webhynet_email;
$From = $webhynet_email;
global $intranet_naming;
$FromTitle = $intranet_naming . " System";
global $insightDBConn;

//Initialize undefine variable
$voucherNo = "";
$pYear = "";
$pMonth = "";
$pDay = "";

$fullPathFileName = '';
// end init email parameters

$now=date("Y-m-d H:i:s");

$unprocessReportArray = [];
array_push($unprocessReportArray, ['Company Code', 'Company Name', 'EC ID', 'Corp Card', 'VN Code', 'Requester', 'Request Date', 'Fin. Approve Date', 'EC Status', 'Payment Currency', 'Payment Amount', 'Payment Processor', 'Voucher No', 'VO Status']);

$preprocessReportArray = [];
array_push($preprocessReportArray, ['Company Code', 'Company Name', 'EC ID', 'Corp Card', 'VN Code', 'Requester', 'Request Date', 'Fin. Approve Date', 'EC Status', 'Payment Currency', 'Payment Amount', 'Payment Processor', 'Voucher No', 'VO Status']);

$unprocessSubtotalArray = [];
array_push($unprocessSubtotalArray, ['Company Code', 'No. of records', 'Subtotal Amount']);

$preprocessSubtotalArray = [];
array_push($preprocessSubtotalArray, ['Company Code', 'No. of records', 'Subtotal Amount']);

echo 'Process starts...<br/><br/>';

// get NonEpicor entity, 
// If the entities is more than one, entityString will be separated by comma.
$entityString = getNonEpicorEntity();
if($entityString == false 
	|| $entityString == "") {
	die("Error !! Cannot get Non Epicor Entity config");		
}

// Get records from EC table which status is 'A' ~ 'Approved'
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
			si.StaffNameFirst proc_first, si.StaffNameLast proc_last, si.StaffNickname proc_nick
		FROM tblExpClaim e
			INNER JOIN tblAppStatus a on e.FormStatus = a.ID
			INNER JOIN tblStaffInfo s ON e.Requester = s.LoginName
			LEFT JOIN tblPCActFlow f on f.LevelInd = 'EC' and f.ReferenceID = e.ID and f.Role = 'Payment Processor'
			LEFT JOIN tblStaffInfo si ON (f.ActionUser = si.LoginName)
			LEFT JOIN tblCo_Entities c ON (s.Company = c.Cocode)
		WHERE e.FormStatus IN ('A') 
		AND e.ID >= $ECIDStartFrom
		AND SUBSTRING(s.Company, 1, 1) = '0' AND s.Company not in ($entityString)
		ORDER BY s.Company ASC, e.ID ASC";

$result = mysqli_query($insightDBConn, $sql);

if($result) {
	$unprocessCompanySubtotal = 0;
	$preprocessCompanySubtotal = 0;
	$unprocessCompanyCount = 0;
	$preprocessCompanyCount = 0;
	
	while ($row = mysqli_fetch_assoc($result)) {
	
		$ECID = $row['ID'];
		
		$companyCode = $row['Company'];
		
		if($printSubTotal=='Y') {
			if(!empty($oldCompanyCode)) {
				if(!($oldCompanyCode === $companyCode)) {
					array_push($unprocessSubtotalArray, [$oldCompanyCode, $unprocessCompanyCount, $unprocessCompanySubtotal]);
					array_push($preprocessSubtotalArray, [$oldCompanyCode, $preprocessCompanyCount, $preprocessCompanySubtotal]);
					$unprocessCompanySubtotal = 0;
					$preprocessCompanySubtotal = 0;
					$unprocessCompanyCount = 0;
					$preprocessCompanyCount = 0;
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
			
				$posted = checkPosted($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo);
				if($posted){
					$voucherNo = $posted["trx_ctrl_num"];
					$pYear = $posted['pYear'];
					$pMonth = str_pad($posted['pMonth'],2,'0',STR_PAD_LEFT);
					$pDay = str_pad($posted['pDay'],2,'0',STR_PAD_LEFT);

					//Change EC status from 'A' to 'R',
					// Test Comment Start
					$sql = "UPDATE tblExpClaim 
								SET FormStatus ='R', ProcessStatus ='R', VoucherProc ='$pYear-$pMonth-$pDay', VoucherReference = '$voucherNo', VoucherProcBy = 'insight'
							WHERE ID = $ECID";
					//echo "$ECID: From A to R<br>";
					$retval = mysqli_query($insightDBConn, $sql);
					// Test Comment End
					if(! $retval ) {
						die('Could not update data: ' . mysqli_error($insightDBConn));
					}
					$voucherStatus = 'Voucher is posted';
					
					$preprocessCompanySubtotal += $ExAmtLocal;
					$preprocessCompanyCount++;
					
					//array_push($preprocessReportArray, array($row['Company'], $row['CoName'], $row['ECRefNo'], $row['CorpCardType'], $vendorCode, getUserFullName($row['StaffNameFirst'], $row['StaffNameLast'], $row['StaffNickname']), $row['ReqDate'], $row['FinApprDate'], PREPROCESS, $row['LocalCcy'], $ExAmtLocal, getUserFullName($row['proc_first'], $row['proc_last'], $row['proc_nick']), $voucherNo, $voucherStatus));
					array_push($preprocessReportArray, [$row['Company'], $row['CoName'], $row['ECRefNo'], $row['CorpCardType'], $vendorCode, getUserFullName($row['StaffNameFirst'], $row['StaffNameLast'], $row['StaffNickname']), $row['ReqDate'], $finApprDate, PREPROCESS, $row['LocalCcy'], $ExAmtLocal, getUserFullName($row['proc_first'], $row['proc_last'], $row['proc_nick']), $voucherNo, $voucherStatus]);
                                        
                                        saveLogData($ECID, 'Insight', "STATUS", "EC Status > Pre-processed");
                                        
										// Test Comment Start
                                        $update_sql  = "update tblPCActFlow set StatusName = 'Pre-processed' where ReferenceID = ". $ECID . " and role = 'Processor' and  LevelInd='EC' ";
                                        if(!mysqli_query($insightDBConn, $update_sql)) {
                                                echo ("Error !! Cannot update the EC Act Flow status - Pre-processed <br>");
                                        }
										// Test Comment End
										

				} else {
					$unposted = checkUnPosted($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo);
					$voucherNo = '';
					$voucherStatus = '';
					if($unposted){
						$voucherNo = $unposted["trx_ctrl_num"];
						$voucherStatus = 'Voucher not posted';					
					} else {
						$imported = checkImported($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo);
						if($imported){
							$voucherNo = $imported["trx_ctrl_num"];
							$voucherStatus = 'Voucher not imported';
						} else {
							$voucherNo = '';
							$voucherStatus = 'Voucher not found';
						}
					}
					
					$unprocessCompanySubtotal += $ExAmtLocal;
					$unprocessCompanyCount++;

					//array_push($unprocessReportArray, array($row['Company'], $row['CoName'], $row['ECRefNo'], $row['CorpCardType'], $vendorCode, getUserFullName($row['StaffNameFirst'], $row['StaffNameLast'], $row['StaffNickname']), $row['ReqDate'], $row['FinApprDate'], APPROVED, $row['LocalCcy'], $ExAmtLocal, getUserFullName($row['proc_first'], $row['proc_last'], $row['proc_nick']), $voucherNo, $voucherStatus));
					array_push($unprocessReportArray, [$row['Company'], $row['CoName'], $row['ECRefNo'], $row['CorpCardType'], $vendorCode, getUserFullName($row['StaffNameFirst'], $row['StaffNameLast'], $row['StaffNickname']), $row['ReqDate'], $finApprDate, APPROVED, $row['LocalCcy'], $ExAmtLocal, getUserFullName($row['proc_first'], $row['proc_last'], $row['proc_nick']), $voucherNo, $voucherStatus]);
				}
				break;
			}
		}
	}
	// print subtotal for last company
	if($printSubTotal=='Y') {
		if(isset($oldCompanyCode)) {
			array_push($unprocessSubtotalArray, [$oldCompanyCode, $unprocessCompanyCount, $unprocessCompanySubtotal]);
			array_push($preprocessSubtotalArray, [$oldCompanyCode, $preprocessCompanyCount, $preprocessCompanySubtotal]);
		}
	}
}else{
	echo 'no result for Pre-process<br />';
}

// Get records from EC table which status is 'R' ~ 'Pre Process'
$sql = "SELECT e.ID, ECRefNo, 
			ExAmt1, ExAmt2, ExAmt3, ExAmt4, ExAmt5, 
			ExAmt6, ExAmt7, ExAmt8, ExAmt9, ExAmt10, 
			ExAmt11, ExAmt12, ExAmt13, e.Requester, e.ReqDate, 
			e.FormStatus , s.Company, s.StaffNameFirst, s.StaffNameLast, s.StaffNickname, 
			a.StatusName, e.CorpCardType, s.VendorID, s.Email
		FROM tblExpClaim e JOIN tblStaffInfo s 
			ON e.Requester = s.LoginName 
		JOIN tblAppStatus a 
			ON e.FormStatus = a.ID 
		WHERE e.FormStatus IN ('R') 
		AND e.ID >= $ECIDStartFrom
		AND SUBSTRING(s.Company, 1, 1) = '0' AND s.Company not in ($entityString)
		ORDER BY e.ID ASC";
$result = mysqli_query($insightDBConn, $sql);

//Test
echo $sql."<br>"; 

if($result) {
	while ($row = mysqli_fetch_assoc($result)) {
		$ECID = $row['ID'];
		
		$companyCode = $row['Company'];
		$corpCardRefNo = $row['ECRefNo'] . $corpCardRefNoSuffix;
		$nonCorpCardRefNo = $row['ECRefNo'] . $nonCorpCardRefNoSuffix;
		$formStatus = $row['FormStatus'];
		$corpCardType = $row['CorpCardType'];
		$vendorID = $row['VendorID'];
		$vendorInfo = getVendorInfo($corpCardType, $vendorID);
		$vendorCode = $vendorInfo['vendorCode'];
		$vendorCompanyCode = $vendorInfo['vendorCompanyCode'];
		$email = $row['Email'];
		$recipient = [];
		$recipients = [];
		$toTitle = [];
		$recipient[0] = $email;
		$cc = [];
		
		// loop through all 12 items
		for ($i=1; $i<13; $i++){
			if($row['ExAmt'.$i]>0){
				$posted = checkPosted($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo);
				if($posted){
					$amt_net = $posted['amt_net'];
					$amt_paid_to_date = $posted['amt_paid_to_date'];
					
					if($amt_net - $amt_paid_to_date <= 0.01){
						$voucherNo = $posted['trx_ctrl_num'];

						//Get payment details (select trx_ctrl_num from btn999..appydet where apply_to_num = apvohdr.trx_ctrl_num
						$paymentReferenceInfo = getPaymentReferenceInfo($companyCode, $voucherNo);
						echo "paymentReferenceInfo: ".$paymentReferenceInfo." ";
						$pmtReference = $paymentReferenceInfo['paymentReference'];
						$pYear = $paymentReferenceInfo['pYear'];
						$pMonth = str_pad($paymentReferenceInfo['pMonth'],2,'0',STR_PAD_LEFT);
						$pDay = str_pad($paymentReferenceInfo['pDay'],2,'0',STR_PAD_LEFT);
		
						// Test Comment Start
						//Change EC status from 'R' to 'P', payment reference = appydet.trx_ctrl_num (can be multiple, use comma)
						$sql = "UPDATE tblExpClaim 
									SET FormStatus ='P', ProcessStatus ='P', ProcessDate='$now', PmtReference = '$pmtReference', ChqDelivery = '$pYear-$pMonth-$pDay' 
								WHERE ID = $ECID";
						//echo "$ECID: From R to P<br>";
						$retval = mysqli_query($insightDBConn, $sql);
						// Test Comment End
						if(! $retval ) {
							die('Could not update data: ' . mysqli_error($insightDBConn));
						}
                                                
                                                saveLogData($ECID, 'Insight', "STATUS", "EC Status > Processed");
                                                // Test Comment start
                                                $update_sql  = "update tblPCActFlow set StatusName = 'Processed' where ReferenceID = ". $ECID . " and role = 'Payment Processor' and LevelInd='EC' ";
                                                if(!mysqli_query($insightDBConn, $update_sql)) {
                                                        echo ("Error !! Cannot update the EC Act Flow status - Processed <br>");
                                                }
												// Test Comment end
												

						sendPreprocessEmail($recipient, NULL, $cc, getUserFullName($row['StaffNameFirst'], $row['StaffNameLast'], $row['StaffNickname']), $row['ECRefNo']);
					}
				} else {
					$unposted = checkUnPosted($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo);
					$voucherNo = '';
					$voucherStatus = '';
					if($unposted){
						$voucherNo = $unposted["trx_ctrl_num"];
						$voucherStatus = 'Voucher ' . $voucherNo . ' not posted';					
					} else {
						$imported = checkImported($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo);
						if($imported){
							$voucherNo = $imported["trx_ctrl_num"];
							$voucherStatus = 'Voucher ' . $voucherNo . ' not imported';
						} else {
							$voucherNo = "";
							$voucherStatus = 'Voucher ' . $voucherNo . ' not found';
						}
					}
				}
				break;
			}
		}
	}
}else{
	echo 'no result for Processed<br />';
}

$sql = "SELECT CodeValue, Description
			FROM tblGenericCode 
			WHERE CodeType='ECScript' 
			AND CodeCat = 'sendemail'
			AND CodeSubcat = 'handshake'
			AND ActiveFlag = 1
			AND FilterCode = 'unprocess'
			ORDER BY Sequence";
$result = mysqli_query($insightDBConn, $sql);


while ($row = mysqli_fetch_assoc($result)) {
	
	if($row['CodeValue']=='recipient') {
		$recipients = explode(',',$row["Description"]);
		$toTitle = $recipients;
	}
	if($row['CodeValue']=='cc') {
                $cc= explode(',',$row["Description"]);
	}
}
//echo "recipients :" .print_r($recipients);
if(count($recipients)>0) {
	$fullPathCSV = generateCSV($unprocessReportArray, '1');
	
	echo 'Preparing Unprocess EC email...<br/>';	
	
	$body_message = generateHTMLTable($unprocessSubtotalArray);
	sendEmail($recipients, $toTitle, $cc, $body_message, $fullPathCSV, $subject . ' - Unprocess EC');
	//sendEmail($recipients, $toTitle, $cc, $body_message, $fullPathCSV, 'Insight Daily Report - Non-handshake EC [Invalid Entity]');

	echo 'Email sent!' . '<br/><br/>';
	
	//unlink($fullPathCSV);
}

unset($recipients);
unset($cc);$cc=[];
$sql = "SELECT CodeValue, Description
			FROM tblGenericCode 
			WHERE CodeType='ECScript' 
			AND CodeCat = 'sendemail'
			AND CodeSubcat = 'handshake'
			AND ActiveFlag = 1
			AND FilterCode = 'preprocess'
			ORDER BY Sequence";
$result = mysqli_query($insightDBConn, $sql);

while ($row = mysqli_fetch_assoc($result)) {
	
	if($row['CodeValue']=='recipient') {
		$recipients = explode(',',$row["Description"]);
		$toTitle = $recipients;
	}
	if($row['CodeValue']=='cc') {
                $cc= explode(',',$row["Description"]);
	}
        
}
if(count($recipients)>0) {
	$fullPathCSV = generateCSV($preprocessReportArray, '2');
	
	echo 'Preparing Pre-processed EC email...<br/>';	
	
	$body_message = generateHTMLTable($preprocessSubtotalArray);
	sendEmail($recipients, $toTitle, $cc, $body_message, $fullPathCSV, $subject . ' - Pre-processed EC');
	
	echo 'Email sent!' . '<br/><br/>';

	//unlink($fullPathCSV);
}

echo 'Process finished...';

function checkPosted($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo) {
	global $epicorDBConn;
	if(!$companyCode || !$vendorCode || !$corpCardRefNo || !$nonCorpCardRefNo){
		return false;
	}
	if(empty($corpCardType)) {
		$refNo = $nonCorpCardRefNo;
	}else{
		$refNo = $corpCardRefNo;
	}
	$sql = "SELECT TOP 1 trx_ctrl_num, datepart(year,date_applied-693596) as pYear, datepart(month,date_applied-693596) as pMonth, datepart(day,date_applied-693596) as pDay, amt_net, amt_paid_to_date
				FROM  btn$companyCode..apvohdr 
				WHERE doc_ctrl_num ='$refNo' 
				AND vendor_code = '$vendorCode'";

	$result = sqlsrv_query($epicorDBConn, $sql);
	if($result) {
		$row = sqlsrv_fetch_array($result);
		return $row;
	}else{
		return false;
	}
}

function checkUnPosted($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo) {
	global $epicorDBConn;
	if(!$companyCode || !$vendorCode || !$corpCardRefNo || !$nonCorpCardRefNo){
		return false;
	}
	if(empty($corpCardType)) {
		$refNo = $nonCorpCardRefNo;
	}else{
		$refNo = $corpCardRefNo;
	}
	$sql = "SELECT TOP 1 trx_ctrl_num 
				FROM  btn$companyCode..apinpchg 
				WHERE doc_ctrl_num ='$refNo' 
				AND vendor_code = '$vendorCode'";
	$result = sqlsrv_query($epicorDBConn, $sql);
	if($result) {
		$row = sqlsrv_fetch_array($result);
		return $row;
	}else{
		return false;
	}
}

function checkImported($companyCode, $vendorCode, $corpCardType, $corpCardRefNo, $nonCorpCardRefNo) {
	global $epicorDBConn;
	if(!$companyCode || !$vendorCode || !$corpCardRefNo || !$nonCorpCardRefNo){
		return false;
	}
	if(empty($corpCardType)) {
		$refNo = $nonCorpCardRefNo;
	}else{
		$refNo = $corpCardRefNo;
	}
	$sql = "SELECT TOP 1 trx_ctrl_num 
				FROM  BTNControl..imaphdr 
				WHERE doc_ctrl_num ='$refNo' 
				AND vendor_code = '$vendorCode'";
	$result = sqlsrv_query($epicorDBConn, $sql);
	if($result) {
		$row = sqlsrv_fetch_array($result);
		return $row;
	}else{
		return false;
	}
}

function getPaymentReferenceInfo($companyCode, $voucherNo) {
	global $epicorDBConn;
	if(!$companyCode || !$voucherNo) {
		return false;
	}
	
	$returnPaymentReference = [];
	$sql = "SELECT d.trx_ctrl_num, datepart(year,h.date_applied-693596) as pYear, datepart(month,h.date_applied-693596) as pMonth, datepart(day,h.date_applied-693596) as pDay
				FROM btn$companyCode..appydet d, btn$companyCode..appyhdr h
				WHERE d.apply_to_num = '$voucherNo'
				AND d.trx_ctrl_num = h.trx_ctrl_num
			ORDER BY h.date_applied";

	$result = sqlsrv_query($epicorDBConn, $sql);
	$paymentReference = "";
	while ($row = sqlsrv_fetch_array($result)) {
		$pYear = $row["pYear"];
		$pMonth = $row["pMonth"];
		$pDay = $row["pDay"];
		//$paymentReference .= $companyCode . $row["trx_ctrl_num"] . ", ";
		$temp = $companyCode . $row["trx_ctrl_num"] . '[' . $pYear .'-'. $pMonth .'-'. $pDay . ']';
		$paymentReference .= $temp . ', ';

	}
	$returnPaymentReference['paymentReference'] = substr($paymentReference, 0, -2);
	$returnPaymentReference['pYear'] = $pYear;
	$returnPaymentReference['pMonth'] = $pMonth;
	$returnPaymentReference['pDay'] = $pDay;
	return $returnPaymentReference;
}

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
		$sql = "SELECT Description 
				FROM tblGenericCode 
				WHERE CodeType = 'SysDefault' 
				AND CodeCat = 'ECCardVend' 
				AND CodeValue = '$corpCardType'";
		$result = mysqli_query($insightDBConn,$sql);
		if($result) {
			$row = mysqli_fetch_row($result);
			$vendorInfo['vendorCode'] = $row[0];
			
			$sql = "SELECT CoName
					FROM tblVendor
					WHERE EpicorCode = '" . $vendorInfo['vendorCode'] . "'";
			$result = mysqli_query($insightDBConn, $sql);
			if($result) {
				$row = mysqli_fetch_row($result);
				$vendorInfo['vendorCompanyCode'] = $row ? $row[0]: null;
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
	
	$ExAmtTotal = 0;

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
		$filename = 'ECScript' . date("Ymd") . time() . '_' . $suffix . '.csv';
	} else {
		$filename = 'ECScript' . date("Ymd") . time() . '.csv';
	}
	//Php7 NFS ReportCenter log storing, __PCT_PHP_RPT_CENTER_FILES__ is defined in common.inc.php 
	$fullPathFileName = __PCT_PHP_RPT_CENTER_FILES__.  $filename;
        
	$fHandle = fopen($fullPathFileName, "a");

	if($fHandle) {
		if( sizeof( $rowArr ) > 0 ) {
			echo 'Writing to ' . $filename . '<br/>';
			foreach($rowArr as $row) {
				$outputline = "";
				foreach($row as $column) {

					if(str_contains($column, ',')) {
						$column = '"' . $column . '"';
					}

					$outputline .= $column . ",";
				}
				fwrite($fHandle, $outputline . "\n");
			}			
			echo 'Writing completed.' . '<br/>';
		}
	} else {
		echo 'Cannot create csv file.' . '<br/>';
	}
	fclose($fHandle);
	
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
	$EmbeddedImages = ""; //Initial undefined 
	$Bcc = "";
	if(!smtp_into_abc($recipients, $toTitle, $subject, $message, $msgType, $From, $FromTitle, $cc, $Bcc, $Atth, $EmbeddedImages)) echo '<br>could not send email';
}

function sendPreprocessEmail($recipient, $toTitle, $cc, $ToPersonFullName, $ECRefId) {
    
	$subject = 'Expense Claim Application';
	global $From;
	global $FromTitle;
    global $server_path;
	$message = "";
	if(!isset($toTitle)) {
		$toTitle = $recipient;
	}

        $ECID = intval(substr("$ECRefId", 2));
        
        
	$emailTemplate = "<html>";
	$emailTemplate .= "<head>";
	$emailTemplate .= "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />";
	$emailTemplate .= "<title>Insight EC Script</title>";
	$emailTemplate .= "</head>";
	$emailTemplate .= "<body>";

	//$hyperlink = "https" . "://insight-dev1.pccwglobal.com/eForm/Finance/EC/new_editEC.php?ID=" . $ECRefId . "&Action=proc";
        //Php7 Change to Java Version
        $hyperlink = $server_path.'/Insight-2.0-ec-ui/#/ec/'.$ECID ."\r\n\n";
        
        
	$emailBody = "<p style=\"font-family:Courier New;\">Dear $ToPersonFullName,<p/>
				<p style=\"font-family:Courier New;\">This is to notify you that your expense claim application is processed.<br/>
				<br/>Reference number : $ECRefId<br/><br/>
				<a ref='$hyperlink'>$hyperlink</a>
				</p>";

	$emailTemplate .= $emailBody;
	
	$emailTemplate .= "</body>";
	$emailTemplate .= "</html>";
	$message .= $emailTemplate;
	if(!smtp_html_mailcc($recipient, $toTitle, $subject, $message, $From, $FromTitle, $cc)) echo "<br>could not send email";
}

function getFinApproverDate($ID) {
    /*
	if(!$type) {
		return false;
	}
    */
	global $insightDBConn;
	$sql = "SELECT max(LogDate) as LogDate
	FROM tblPCEventLog
	WHERE LevelInd = 'EC'
	AND ReferenceID = $ID
	AND Description = 'EC Status > Approved'";
//	ORDER BY LogDate DESC";

	$result = mysqli_query($insightDBConn, $sql);
	if($row = mysqli_fetch_assoc($result)) {
	return $row["LogDate"];
	}
	return false;
}


function saveLogData($ECID, $logUser, $logType, $logMsg){
	global $insightDBConn;
	$dateFormat	= date("Y-m-d H:i:s", time());
	$showalert = "";
	
        if ($logType != '' && $logMsg != '') {
            
            $log_sql  = "INSERT INTO tblPCEventLog (LevelInd, ReferenceID, LogDate, LogUser, DocType, Action, Description, Attachment) VALUES ";
            $log_sql .= "('EC', '$ECID', '$dateFormat', '$logUser', '$logType', '', '$logMsg', null)";
            
            if(!mysqli_query($insightDBConn, $log_sql)) {

                    echo ("Error !! Cannot save the log message - " . $logMsg . "<br>\n");
            }            
            
            //mysql_query("INSERT INTO tblPCEventLog (LevelInd, ReferenceID, LogDate, LogUser, DocType, Action, Description, Attachment) VALUES ('EC', '$ECID', '$dateFormat', '$logUser', '$UploadEventType', '$UploadEventEmail', '$UploadEventDetails', null)");

            return true;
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