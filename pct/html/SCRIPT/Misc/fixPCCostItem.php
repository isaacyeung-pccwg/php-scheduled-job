<?php

/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================
​

include_once phpInc_root . "email.inc.php";
include_once isd_rpt_common . "mail_functions.php";
​
Setup db connection
===================================================================
*/
include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");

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

$insightDBConn = $insightDBConn_01;
mysqli_set_charset($insightDBConn, "utf8");

//$script_path = "/var/www/WebHynet/htdocs/SCRIPT/PCT_Report";
//$command = "mysql -u $dbuser -p$dbpassword -h $updatehost -D $updatedatabase < $script_path";
//$output = exec($command . '/RequesterReportNPM.sql');

$query_01 = "
	Update tblPCCostItem 
	set TotalReceiveQty = 0, FirstReceiveQty = 0 
	where ItemStatus = 'Ordered' and ReqDetailID is null and (TotalReceiveQty != 0 or FirstReceiveQty != 0)
";
mysqli_query($insightDBConn, $query_01);

$query_02 = "
	UPDATE tblPCReqHeader h 
	INNER JOIN tblPCReqDetail d ON h.ID = d.ReqID 
	INNER JOIN tblPCCostItem c ON d.PrevCostItemID = c.ID
	SET c.OccupyFlag = 0 WHERE h.CurrentStep = 12 AND c.OccupyFlag = 1
";
mysqli_query($insightDBConn, $query_02);

$query_03 = "
	update tblRFQ_CostItem 
	SET Quantity = 1 
	WHERE (TYPE = 'I' OR 'R') AND (Quantity = 0 OR Quantity IS NULL )
";
mysqli_query($insightDBConn, $query_03);

/**** task 9339***/
$query_04 = "
	update tblVendor 
	set CR_filtered = 1 
	where vendor_status = 'I' and CR_filtered = 0
";
mysqli_query($insightDBConn, $query_04);

//$query_05 = "
//	update tblVendor
//	set CR_filtered = 0
//	where vendor_type = 'CUSTOMER'
//";
//
//mysqli_query($insightDBConn, $query_05);

/**  task 18933 ***/
$query_06 = "
	update tblPCReqHeader 
	set BudgetID=NULL
	 WHERE BudgetID = 0
";
mysqli_query($insightDBConn, $query_06);

close_connection();
