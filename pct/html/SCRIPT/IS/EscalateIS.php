<?php



/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================

Pre-SIT URL
https://dev-ninha1-hht5.it.pccwglobal.com/nis7-dev/isdReports/php-script/ISD/html/SCRIPT/MISC/htdocs_SCRIPT_IS_EscalateIS.php
https://dev-ninha1-hht5.it.pccwglobal.com/nis7-dev/isdReports/pct/html/SCRIPT/IS/IS_EscalateIS.php

Don't know why open the file for
	$fp = fopen("log/result.txt", "a");
	
Move getQueryResult if include function.php

 */

//include_once('../../../phpInc/config.inc.php');
//include_once("../../../phpInc/email.inc.php");

include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");
include_once realpath(__DIR__ . "/../Rpt_Common/generate_excel.php");
include_once realpath(__DIR__ . "/../Rpt_Common/mail_functions.php");
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
//include_once "functions.php";

$tmp_log_path = create_tmp_folder(__FILE__);
//echo "<br>tmp_log_path : ".$tmp_log_path;

/*
Setup db connection
===================================================================
 */

$rpt_cfg_file_01 = phpInc_root . "/config.inc.php";
/*
$cfg_name_01 = "/config.inc.isdreport_01.php";
$cfg_name_02 = "/config.inc.cost_report_02.php";
$cfg_name_03 = "/config.inc.cost_report_03.php";

$rpt_cfg_file_01 = phpInc_root . $cfg_name_01;
$rpt_cfg_file_02 = phpInc_root . $cfg_name_02;
$rpt_cfg_file_03 = phpInc_root . $cfg_name_03;	*/

//$rpt_cfg_file = __DIR__ . $cfg_name;
if (file_exists($rpt_cfg_file_01)) {

	include $rpt_cfg_file_01;
	$insightDBConn_01 = $insightDBConn;
	
} else {
	echo "$rpt_cfg_file_01 cannot be found$lf";
	echo script_file . "$lf";
	exit();
}
include_once phpInc_root . "email.inc.php";

$insightDBConn = $insightDBConn_01;
mysqli_set_charset($insightDBConn, "utf8");


$sql = "
	SELECT t.FilterCode AS 'filterCode', t.Sequence AS 'interval' 
	FROM tblGenericCode t 
	INNER JOIN tblGenericCode f 
	ON t.FilterCode = f.FilterCode AND f.CodeType = 'SysDefault' AND f.CodeCat = 'ISEscalate' AND f.CodeValue = 'FROM' 
	WHERE t.CodeType = 'SysDefault' AND t.CodeCat = 'ISEscalate' AND t.CodeValue = 'TO'  AND t.ActiveFlag = 1 
	ORDER BY t.Sequence DESC
";
$escalations = getQueryResult($sql);
foreach ($escalations as $e) {
	$filterCode = $e["filterCode"];
	$interval = $e["interval"];
	escalate($filterCode, $interval);
}
report();
close_connection();


function report()
{
	global $webhynet_email;
	global $tmp_log_path;

	$datetstr = date('Y-m-d-H-i-s');
	$filename = "daily_is_esclation_report_$datetstr.csv";
	//$path = "log/" . $filename;

	$path = "$tmp_log_path/$filename";
	$pathfilename = "$tmp_log_path/$filename";

	$sql = "
		SELECT
			i.ID AS 'IS ID',
			i.InvoiceStatus AS 'Invoice Status',
			g.Description AS 'Payment Flag',
			IF( NOT ISNULL(RC.Branch), CONCAT( CONCAT(RC.CoName, ' - '), RC.Branch ), RC.CoName ) AS 'Charge To Company',
			a.AttributeValue AS 'VIP',
			V.CoName AS 'Vendor Name',
			i.InvoiceNum AS 'Invoice Number',
			i.InvoiceDate AS 'Invoice Date',
			i.DueDate AS 'Payment Due Date',
			i.Currency,
			i.InvoiceAmount AS 'Invoice Amount (Orginal Currency)',
			MAX(DATE(e.LogDate)) AS 'Date Submitted to Functional Verifier',
			DATEDIFF(NOW(), DATE(MAX(e.LogDate))) AS 'Days sitting in Awaiting for Matching',
			CONCAT(fv.StaffNameLast,', ',fv.StaffNameFirst,' ',fv.StaffNickname) AS 'Escalated To'
		FROM tblISInvoice i
		INNER JOIN tblPCEventLog msg ON msg.ReferenceID = i.ID AND msg.LevelInd = 'ISInv' AND msg.DocType = 'MISC' AND msg.LogUser = 'insight' AND msg.Description LIKE 'Please note that%has been outstanding for%calendar days and now is escalated to%for further follow up.' AND DATE(msg.LogDate) = CURDATE()
		INNER JOIN tblPCEventLog e ON e.ReferenceID = i.ID AND e.LevelInd = 'ISInv' AND e.DocType = 'STATUS' AND e.Description LIKE 'status changed%to Awaiting for Matching%' 
		INNER JOIN tblPCActFlow a4 ON a4.LevelInd = 'IS' AND a4.Sequence = 4 AND a4.ReferenceID = i.ID 
		INNER JOIN tblStaffInfo fv ON fv.LoginName = a4.ActionUser
		LEFT JOIN tblRegisteredCo AS RC ON RC.ID = i.SignedCo
		LEFT JOIN tblVendor AS V ON V.EpicorCode = i.VendorCode
		LEFT JOIN tblVendorAttr a ON a.vendorID = V.id AND a.AttributeType = 'VIPVendor'
		LEFT JOIN tblGenericCode g ON g.CodeValue = i.NettingFlag AND g.CodeType = 'ISPayFlag' AND g.ActiveFlag = 1
		GROUP BY i.ID
		ORDER BY i.ID
		";
	
/*	Testing SQL 

	$sql = "
		SELECT
			i.ID AS 'IS ID',
			i.InvoiceStatus AS 'Invoice Status',
			'Description AS' 'Payment Flag',
			'RC' AS 'Charge To Company',
			'VIP' AS 'VIP',
			'Vendor ABC' AS 'Vendor Name',
			i.InvoiceNum AS 'Invoice Number',
			i.InvoiceDate AS 'Invoice Date',
			i.DueDate AS 'Payment Due Date',
			i.Currency,
			i.InvoiceAmount AS 'Invoice Amount (Orginal Currency)',
			MAX(DATE(e.LogDate)) AS 'Date Submitted to Functional Verifier',
			DATEDIFF(NOW(), DATE(MAX(e.LogDate))) AS 'Days sitting in Awaiting for Matching',
			'FV' AS 'Escalated To'
		FROM tblISInvoice i
		INNER JOIN tblPCEventLog msg ON msg.ReferenceID = i.ID AND msg.LevelInd = 'ISInv' AND msg.DocType = 'MISC' AND msg.LogUser = 'insight' AND msg.Description LIKE 'Please note that%has been outstanding for%calendar days and now is escalated to%for further follow up.' AND DATE(msg.LogDate) = CURDATE()
		INNER JOIN tblPCEventLog e ON e.ReferenceID = i.ID AND e.LevelInd = 'ISInv' AND e.DocType = 'STATUS' AND e.Description LIKE 'status changed%to Awaiting for Matching%' 
		LEFT JOIN tblRegisteredCo AS RC ON RC.ID = i.SignedCo
		GROUP BY i.ID
		ORDER BY i.ID
		";
	//*/
	
	getSummary($sql, $path);

	$c = getQueryResult("
		SELECT COUNT(*) AS c
		FROM tblPCEventLog
		WHERE 
			LevelInd = 'ISInv' AND DocType = 'MISC' AND LogUser = 'insight' AND 
			Description LIKE 'Please note that%has been outstanding for%calendar days and now is escalated to%for further follow up.' AND 
			DATE(LogDate) = CURDATE()
	");
	$total = $c[0]["c"];

	$email = getQueryResult("
		SELECT GROUP_CONCAT( e.Email ) AS email 
		FROM tblEmail e 
		WHERE e.Type = 'Daily_ISEscalate_rpt' 
		GROUP BY e.Type
	");
	$receipient = $email[0]["email"];
	$subject = "Daily IS Escalation statistic " . date("d M Y");
	// echo "$webhynet_email, $receipient, $subject, , $filename, $filename";

	$method = 1;
	if ($method == 0) {
		sendMIMEMail($webhynet_email, $receipient, $subject, "Please note that $total IS(s) is(are) escalated on " . date("d M Y"), [$path], [$filename]);
	} else {
		$is_Production = isProduction();
		$mailto = [];
		if ($is_Production == 1) {
			$mailto[] = $receipient;
		} else {
			$mailto = ["klaw@pccwglobal.com", "valenswong@pccwglobal.com"];
		}

		//$subject = $subject;
		$bdy_message = "Please note that $total IS(s) is(are) escalated on " . date("d M Y");
		$att_file[] = $pathfilename;

		$emailCC = [];

		$send_mail_status = _sendEmail($mailto, $subject, $bdy_message, $emailCC, $att_file);
		if ($send_mail_status == 1) {
			echo "Mail success";
			if (is_file($pathfilename)) {
				unlink($pathfilename);
				$out_str = "File send with email already, unlink tmp file $pathfilename";
			} else {
				$out_str = "File $pathfilename does not exist !!";
			}
		} else {
			$out_str = "Mail failure";
			echo "<br>could not send email";
		}
	}
}

function escalate($filterCode, $interval)
{
	global $insightDBConn;
	global $webhynet_email;
	global $intranet_naming;
	$FromTitle = "$intranet_naming System";
	$headers = $webhynet_email;
	$sql = "SELECT DATE(DATE_ADD(NOW(), INTERVAL -$interval DAY)) AS 'eEndDate' ";
	$eEndDate = getQueryResult($sql);
	$eEndDate = $eEndDate[0]["eEndDate"];
	$sql = "
		SELECT 
			i.ID,
			CONCAT(toStaff.StaffNameLast,', ',toStaff.StaffNameFirst,' ',toStaff.StaffNickname) AS 'toName',
			toStaff.Email AS 'toEmail',
			toStaff.LoginName AS 'toLoginName',
			fromStaff.Email AS 'fromEmail',
			createStaff.Email AS 'createEmail',
			DATEDIFF(NOW(), DATE(MAX(e.LogDate))) AS 'interval',
			MAX(DATE(e.LogDate)) AS 'toAwtMatchingDate'
		FROM tblISInvoice i
		INNER JOIN tblGenericCode eStartDate ON eStartDate.CodeType = 'SysDefault' AND eStartDate.CodeCat = 'ISEscalate' AND eStartDate.CodeValue = 'EFFECTIVE'
		INNER JOIN tblGenericCode t ON t.CodeType = 'SysDefault' AND t.CodeCat = 'ISEscalate' AND t.CodeValue = 'TO' AND t.FilterCode = '$filterCode'
		INNER JOIN tblGenericCode f ON f.CodeType = 'SysDefault' AND f.CodeCat = 'ISEscalate' AND f.CodeValue = 'FROM' AND f.FilterCode = t.FilterCode 
		INNER JOIN tblStaffInfo toStaff ON toStaff.LoginName = t.Description
		INNER JOIN tblPCEventLog e ON e.ReferenceID = i.ID AND e.LevelInd = 'ISInv' AND e.DocType = 'STATUS' AND e.Description LIKE 'status changed%to Awaiting for Matching%' AND e.LogDate >= eStartDate.Description
		INNER JOIN tblPCActFlow a4 ON a4.LevelInd = 'IS' AND a4.Sequence = 4 AND a4.ReferenceID = i.ID AND f.Description LIKE CONCAT ('%', a4.ActionUser, '%')
		INNER JOIN tblStaffInfo fromStaff ON fromStaff.LoginName = a4.ActionUser
		LEFT JOIN tblStaffInfo createStaff ON createStaff.LoginName = i.CreateUser
		WHERE i.InvCurrentStep = 4 AND (i.InvoiceStatus = 'Awaiting for Matching' OR i.InvoiceStatus = 'Awaiting for Matching (On-hold)')
		GROUP BY i.ID
		HAVING MAX(DATE(e.LogDate)) <= '$eEndDate' 
	";
	// echo "=========$sql============";
	$iss = getQueryResult($sql);

	/// $fp = fopen("log/result.txt", "a");

	foreach ($iss as $is) {
		$id = $is["ID"];
		$id = "IS" . str_pad($id, 8, "0", STR_PAD_LEFT);
		$interval = $is["interval"];
		$toName = $is["toName"];
		$toEmail = $is["toEmail"];
		$toLoginName = $is["toLoginName"];
		$createEmail = $is["createEmail"];
		$fromEmail = $is["fromEmail"];
		$toAwtMatchingDate = $is["toAwtMatchingDate"];
		$subject = "$id - Escalated to $toName";
		$message = "Please note that $id has been outstanding for $interval calendar days and now is escalated to $toName for further follow up.";

		$sql = " SELECT count( * ) AS 'escalationTimes' FROM tblPCEventLog WHERE Description LIKE 'Please note that $id has been outstanding for % calendar days and now is escalated to $toName for further follow up.' AND ReferenceID =$is[ID] AND LogUser = 'insight' AND DocType = 'MISC' AND LogDate >= '$toAwtMatchingDate' ";
		$escalationTimes = getQueryResult($sql);
		$escalationTimes = $escalationTimes[0]["escalationTimes"];
		echo "To: $toEmail Cc:$createEmail, $fromEmail- $subject - $message";
		if ($escalationTimes == 0) {
			$sql = "UPDATE tblPCActFlow SET ActionUser = '$toLoginName' WHERE LevelInd = 'IS' AND Sequence = 4 AND ReferenceID = '$is[ID]'";
			mysqli_query($insightDBConn, $sql);
			$sql = "INSERT INTO tblPCEventLog (LevelInd, ReferenceID, LogDate, LogUser, DocType, Action, Description) VALUES ('ISInv', $is[ID], NOW(), 'insight', 'MISC', '', '$message');";
			mysqli_query($insightDBConn, $sql);
			// echo "======send email======";
			$recipient[] = $toEmail;
			$totitle = $recipient;
			$Cc = [$fromEmail, $createEmail];

			$method = 1;
			if ($method == 0) {
				if (!smtp_mailcc($recipient, $totitle, $subject, $message, $headers, $FromTitle, $Cc)) {
					echo "<br>could not send email";
				}
			} else {
				$is_Production = isProduction();
				$mailto = [];
				if ($is_Production == 1) {
					$mailto = $recipient;
				} else {
					$mailto = ["valenswong@pccwglobal.com"];
				}

				//$subject = $subject;
				$bdy_message = $message;
				$att_file = [];

				$emailCC = $Cc;

				$send_mail_status = _sendEmail($mailto, $subject, $bdy_message, $emailCC, $att_file);
				if ($send_mail_status == 1) {
					echo "Mail success";
				} else {
					$out_str = "Mail failure";
					echo "<br>could not send email";
				}
			}
		}
	}
}

function getQueryResult($sql, $assoc = 'Y')
{
	global $insightDBConn;

	$resultArr = [];
	$result = mysqli_query($insightDBConn, $sql);

	if ($result) {
		if ($assoc == 'Y') {
			while ($row = mysqli_fetch_assoc($result)) {
				$resultArr[] = $row;
			}
		} elseif ($assoc == 'N') {
			while ($row = mysqli_fetch_row($result)) {
				$resultArr[] = $row;
			}
		}
	}
	return $resultArr;
}
