<?php
$now = date("Y-m-d H:i:s");

print(__FILE__."@$now start\n");
/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================

Pre-SIT URL
https://dev-ninha1-hht5.it.pccwglobal.com/nis7-dev/isdReports/php-script/ISD/html/SCRIPT/MISC/htdocs_SCRIPT_IS_fixCNStatus.php
	missing function updateInvStatusByInvId()

 */

/* 
 *  This program is used for fixing a CN line item changed to "Pre-processed" instead of "Processed" 
 *  2016.11.10 - Ken: A quick fix for CN line item changed to "Pre-processed" but it can't go forward again.
 */

//include_once('../../../phpInc/config.inc.php');
//include("../../eForm/inv_sttl/functions.php");

// Find the problem IS item line

include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");
include_once realpath(__DIR__ . "/../Rpt_Common/functions.php");
include_once realpath(__DIR__ . "/../Rpt_Common/mail_functions.php");

include_once(realpath(__DIR__ . "/../common/common.inc.php"));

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

$sql_main  = "
	select l.id,  l.invoiceid 
	from tblISInvLine l 
	inner join tblISInvoice i on i.id = l.invoiceid and i.invcurrentstep = 12 
	where l.invamount < 0 and l.currentstep = 12 and l.recordtype = 'CN' 
";
//$sql_main.= "and l.invoiceid in (149284,145685,155335,152249,113602,150424,150517,154968,152660,194764 ) " ;



$result_main = mysqli_query($insightDBConn, $sql_main);

print("total = " . mysqli_num_rows($result_main) . "\n");

for ($a = 1; $a <= mysqli_num_rows($result_main); $a++) {

	$DBTrow_1A = mysqli_fetch_row($result_main);
	$InvLineID = $DBTrow_1A[0];
	$InvoiceID = $DBTrow_1A[1];


	// update all Credit Note (-ve) line item as "Processed" status
    print("InvLineID = $InvLineID\n");

    if ($InvLineID != '' || $InvLineID != null) {

		$update_sql = "
			update tblISInvLine set CurrentStep = 13 
			where 
				id = '$InvLineID' and invoiceid = '$InvoiceID' and 
				invamount < 0 and currentstep = 12 and recordtype = 'CN' 
			limit 1
		";
		mysqli_query($insightDBConn, $update_sql);
        print("line[$InvLineID] updated\n");
		//echo "<br> query : ".$update_sql."<br>" ;  


		// Check the IS was paid or not, if paid (against to Payment Seq.), update the IS status from the IS Line item
		$sql = "
			SELECT v . ID 
			FROM tblISInvoice i, tblISVoucher v 
			WHERE 
				i.ID = v.invoiceid AND i.invcurrentstep = 12 AND v.DisbursementID IS NOT NULL AND 
				v.PaymentSeq = 1 AND i.NextPaymentSeq = 2 AND i.ID = '$InvoiceID' 
			";

		$sql .= " union all 
			SELECT v . ID  
			FROM tblISInvoice i, tblISVoucher v 
			WHERE 
				i.ID = v.invoiceid AND i.invcurrentstep = 12 AND v.DisbursementID IS NULL  AND 
				v.PaymentSeq = 0 AND i.NextPaymentSeq = 1 AND i.ID = '$InvoiceID' 
			";
		$result = mysqli_query($insightDBConn, $sql);

		//echo "<br> query with Payment: ".$sql."<br>" ;  

		if ($result) {

			$sql_main = "
				select ID, SignedCo, InvoiceStatus, InvCurrentStep 
				from tblISInvoice 
				where ID  = '$InvoiceID'
			";
			$DBT1_3 = mysqli_query($insightDBConn, $sql_main);
			$DBTrow_3 = mysqli_fetch_row($DBT1_3);
			$Invoice_ID = $DBTrow_3[0];
			$Invoice_SignedCo = $DBTrow_3[1];
			$InvoiceStatus = $DBTrow_3[2];
			$InvCurrentStep = $DBTrow_3[3];

			$inv_status = updateInvStatusByInvId($InvoiceID, $InvoiceStatus, 'update', $InvCurrentStep);
            print("invoice[$InvoiceID] updated\n");
			//echo "<br> ISID: ".$InvoiceID. " updated to " . $inv_status;

		}
	}

	$sql_log = "
		insert into tblPCEventLog (
			LevelInd, ReferenceID, LogDate, LogUser, DocType, Action, Description 
		) values ( 
			'ISInvLine', $InvLineID , now(), 'insight', 'MISC', '', '[Fixed] Changed Credit Note item from Pre-processed to Processed.') 
		";
	mysqli_query($insightDBConn, $sql_log);
    print("tblPCEventLog for line[$InvLineID] inserted\n");

	//echo "<br> query : ".$sql_log."<br>" ;  

	//echo "<br> Finished !!! <br>";


}

close_connection();

print(__FILE__."@$now end\n");