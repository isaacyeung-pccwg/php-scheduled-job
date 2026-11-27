<?php

/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================

Pre-SIT URL
https://dev-ninha1-hht5.it.pccwglobal.com/nis7-dev/isdReports/php-script/ISD/html/SCRIPT/MISC/htdocs_SCRIPT_ISPaidReport_genISPaidReport.php

sender name ==> "insight-noreply@pccwglobal.com"

PHP Fatal error:  Allowed memory size of 209715200 bytes exhausted (tried to allocate 4096 bytes)
zip file ?? "Command execution not possible on this system"

 */

//include('../../../phpInc/config.inc.php');
//include('../../../phpInc/email.inc.php');

include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");
include_once realpath(__DIR__ . "/../Rpt_Common/generate_excel.php");
include_once realpath(__DIR__ . "/../Rpt_Common/mail_functions.php");


include_once(realpath(__DIR__ . "/../common/common.inc.php"));


$tmp_log_path = create_tmp_folder(__FILE__);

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

	//include $rpt_cfg_file_02;
	//$insightDBConn_02 = $insightDBConn;
} else {
	echo "$rpt_cfg_file_01 cannot be found$lf";
	echo script_file . "$lf";
	exit();
}
include_once phpInc_root . "email.inc.php";

$insightDBConn = $insightDBConn_01;
mysqli_set_charset($insightDBConn, "utf8");


$genRptDate = date("Ymd");


$recordLimit = 500000; // the limit of record/rows per csv file.
//$recordLimit = 4000; // the limit of record/rows per csv file.

//$recordLimit = 200000; // the limit of record/rows per csv file.

genData();

close_connection();


function genData()
{
	global $insightDBConn;
	global $genRptDate;
	global $recordLimit;
	global $tmp_log_path;

	$query_sql  = "";
	$query_sql  .= "Select l.InvoiceID as 'ISID',l.InvoiceLine as 'ISItem',i.Currency as Currency,l.InvAmount as 'ChargeAmt',sum(m.Amount) as 'PaidAmt' ";
	$query_sql  .= "From tblISInvoice i, tblISInvLine l, tblISMatchCI m, tblISVoucher v ";
	$query_sql  .= "Where l.InvoiceID = i.ID and l.ID = m.InvLineID and v.ID = m.VoucherID ";
	$query_sql  .= "And l.InvAmount > 0 and v.InvoiceID = i.ID and v.PaymentSeq > 0 and v.PaymentSeq < i.NextPaymentSeq ";
	$query_sql  .= "Group by l.ID";
//	$query_sql  .= "Group by l.ID limit 10000";  // for UAT only

	//echo "query_sql : " . $query_sql . "\n\n";

	$res = mysqli_query($insightDBConn, $query_sql);


	if ($resultNumber = mysqli_num_rows($res)) {

		$index = 0;

		$resultArray = [];
		while ($row = mysqli_fetch_object($res)) {

			$line  = "";
			$line .= "\"" . $row->ISID . "\",";
			$line .= "\"" . $row->ISItem . "\",";
			$line .= "\"" . $row->Currency . "\",";
			$line .= "\"" . $row->ChargeAmt . "\",";
			$line .= "\"" . $row->PaidAmt . "\"";

			array_push($resultArray, $line); // put/push each row on array "$resultArray".

		}

		// PHP Fatal error:  Allowed memory size of 209715200 bytes exhausted (tried to allocate 4096 bytes) in /var/www/html/isdReports/php-script/ISD/html/SCRIPT/MISC/htdocs_SCRIPT_ISPaidReport_genISPaidReport.php on line 100

		$resultArrayChunk = array_chunk($resultArray, $recordLimit); // chunk/split the array $resultArray if it exceeds the $recordLimit.

		$reportHeader = "IS ID,IS Item,Currency,Charge Amount,Paid Amount";
		//$RptPath = "../../../htdocs/ReportCenter/files/";
		$RptPath = report_center_path . "/files/";

		
		// for processing the chunked array into csv file.
		$RptFiles = [];
		foreach ($resultArrayChunk as $resultKey => $resultRow) {

			$RptName = "";
			if ($resultNumber > $recordLimit) // if the number of rows exceeds the record limit.
			{
				$RptName = "IS_paid_amount_" . $genRptDate . "_" . ($resultKey + 1) . ".csv";
				array_push($RptFiles, $RptPath . $RptName);
			} else {
				$RptName = "IS_paid_amount_" . $genRptDate . ".csv";
				array_push($RptFiles, $RptPath . $RptName);
			}

			$Rpt = $RptPath . $RptName;
                $fp = fopen($Rpt, "w");
            if($fp){
                fwrite($fp, $reportHeader);
                fwrite($fp, "\n");

                foreach ($resultRow as $resultLine) {
                    fwrite($fp, $resultLine);
                    fwrite($fp, "\n");
                }
                fclose($fp);
            }
		}

		// for generating zip file for report with multiple files.
		if (isset($RptFiles)) {

			$RptName = "IS_paid_amount_" . $genRptDate . ".zip";
			$zipFile = $RptPath . $RptName;

/*			$command = 'zip -j ' . $zipFile . ' ' . $files;

			$o = terminal($command);
			if ($o["status"] == 0) {
				foreach ($RptFiles as $RptFile) {
					unlink($RptFile);
				}
			} else {
				echo "Error !! Unable to generate zip file.\n";
				return false;
			}*/
			
			if (file_exists($zipFile) ) {
				echo "delete existing zip file!!";
				unlink($zipFile);
			}
			
			$zip = new ZipArchive();
			if ($zip->open($zipFile, ZipArchive::CREATE)!==TRUE) {
				exit("cannot open <$zipFile>\n");
			}
		
			foreach ($RptFiles as $RptFile) {
				$zip->addFile($RptFile, basename($RptFile));
			}
			echo "no. of files zipped: " . $zip->numFiles . "\n";
			$zip->close();

			foreach ($RptFiles as $RptFile) {
				unlink($RptFile);
			}

		} else { echo "RptFiles not set<br>"; }


		if (addToReportCenter($RptName)) {

			if (sendReportEmail()) {

				return true;
			} else {

				echo "Error !! Can't send email to recipients, please check it.\n";
				return false;
			}
		} else {

			echo "Error !! Can't add to Report Center, please check it.\n";
			return false;
		}
	} else {

		echo "Warning !! No report data be generated, please check it.\n";
		return false;
	}
}



function addToReportCenter($reportName)
{
	global $insightDBConn;
	global $genRptDate;

	$reportID = "305";

	$rptDateMonth = date("d F Y");
	$expiryDate = date("Y-m-d", strtotime(date("Y-m-d", strtotime($genRptDate)) . " + 365 day"));


	$SQL_Insert = "insert into tblReportFile (reportid,filename,description,expirydate) values (" . $reportID . ",'files/" . $reportName . "', '" . $rptDateMonth . "','" . $expiryDate . "')";


	if (!mysqli_query($insightDBConn, $SQL_Insert)) {
		echo "Insert Error:" . $reportID . "-" . $reportName . "\n";
		return false;
	}

	return true;
}


function sendReportEmail()
{
	global $insightDBConn;
	$groupID = "";
	$subject = "";
	$emailList = $emailList2 = [];


	$groupID = "R305";
	$subject = "Monthly IS Paid Report has been uploaded to INsight successfully.";

	// send Email
	$recipient = "";
	$query_sql = "select email from tblStaffGps g, tblStaffInfo s where g.loginname = s.loginname	and g.groupid = '" . $groupID . "'";

	$res = mysqli_query($insightDBConn, $query_sql);

	if (mysqli_num_rows($res)) {

		$index = 0;

		while ($row = mysqli_fetch_object($res)) {

			$emailList[$index] = $row->email;
			if ($row->email) {
				$emailList2[] = $row->email;
			}

			$index++;
		}
	} else {
		echo "Error !! No recipient found.\n";
		return false;
	}

	$message  = "";
	$message .= "Dear Insight User,\r\n\r\n";
	//$message .= "Pls be informed that this report has been uploaded to INsight successfully.\r\n\r\n";
	$message .= "Please be informed that this report has been uploaded to INsight successfully. If you have any problems viewing the report, please let IT know at insight@pccwglobal.com.\r\n\r\n";
	$message .= "Regards,\r\n";
	$message .= "PCCW Global - IT\r\n";

	//Disable send mail
	///$sent = smtp_mail($emailList, $subject, $message, "insight-noreply@pccwglobal.com", "INsight System");
	//$sent = true;

	$method = 1;
	if ($method == 0) {
		$sent = smtp_mail($emailList, $subject, $message, "insight-noreply@pccwglobal.com", "INsight System");
	} else {

		$is_Production = isProduction();
		$mailto = [];
		if ($is_Production == 1) {
			$mailto = $emailList2;
		} else {
//			$mailto = array("cs-kklung@pccwglobal.com", "cmtse@pccwglobal.com");
			$mailto = ["valenswong@pccwglobal.com"];
		}

		//$subject = $subject;
		$bdy_message = $message;
		$att_file = [];
		$emailCC = [];

		$send_mail_status = _sendEmail_noreply($mailto, $subject, $bdy_message, $emailCC, $att_file);
		if ($send_mail_status == 1) {
			echo "Mail success";
		} else {
			$out_str = "Mail failure";
			echo "<br>could not send email";
		}
		$sent = $send_mail_status;
	}

	return $sent;
}




/*
	**
	Method to execute a command in the terminal
	Uses :
	
	1. system
	2. passthru
	3. exec
	4. shell_exec

 */
/*function terminal($command)
{
	//system
	if (function_exists('system')) {
		ob_start();
		system($command, $return_var);
		$output = ob_get_contents();
		ob_end_clean();
	}
	//passthru
	else if (function_exists('passthru')) {
		ob_start();
		passthru($command, $return_var);
		$output = ob_get_contents();
		ob_end_clean();
	}

	//exec
	else if (function_exists('exec')) {
		exec($command, $output, $return_var);
		$output = implode("", $output);
	}

	//shell_exec
	else if (function_exists('shell_exec')) {
		$output = shell_exec($command);
	} else {
		$output = 'Command execution not possible on this system';
		$return_var = 1;
	}

	return ['output' => $output, 'status' => $return_var];
}*/
