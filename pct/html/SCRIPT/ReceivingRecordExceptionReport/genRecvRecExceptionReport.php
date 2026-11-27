<?php

/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================

Pre-SIT URL
https://dev-ninha1-hht5.it.pccwglobal.com/nis7-dev/isdReports/php-script/ISD/html/SCRIPT/ISD2PFMS/PFMS_Usage_list.php

output a csv to Log directory, and than ??

 */

//include_once('../../../phpInc/config_crystal.inc.php');

include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");
include_once realpath(__DIR__ . "/../Rpt_Common/generate_excel.php");

//include_once phpInc_root . "email.inc.php";
//include_once isd_rpt_common . "mail_functions.php";

//$tmp_log_path = create_tmp_folder(__FILE__);
$tmp_log_path = report_center_path . "/files/";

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


/*$DB_INSIGHT_HOST = "sit-indb.bss.pccwglobal.com";
$DB_INSIGHT_USERNAME = "devphp7pctcron";
$DB_INSIGHT_PASSWORD = "L32c54ARRN868WZC_3";
$DB_INSIGHT_SCHEMA = "WebHynet";
$con = mysqli_connect("192.168.81.169","or_scripts","5h45tr4","BTNControl");
if (mysqli_connect_errno())
	{
	  echo "Failed to connect to MySQL: " . mysqli_connect_error();
	  exit();
	}
	*/


mysqli_set_charset($insightDBConn, "utf8");

$insight_db_name = "WebHynet";

$datetstr = date('Y-m-d-H-i-s');
//$filename = "log/000215_weekly_costitem_receiveing_exception_report_$datetstr.csv";
$filename = "$tmp_log_path/000215_weekly_costitem_receiveing_exception_report_$datetstr.csv";

/*mysqli_query($insightDBConn, "TRUNCATE TABLE CrystalTemp.tblTempRecvRecExceptionReport;");
mysqli_query($insightDBConn, "TRUNCATE TABLE CrystalTemp.tblTempRecvRecExceptionReportData;");*/
if(mysqli_query($insightDBConn, "TRUNCATE TABLE tblTempRecvRecExceptionReport;") == FALSE)
{
	echo("Unable turncate tblTempRecvRecExceptionReport !!! ");
	exit;
}
if(mysqli_query($insightDBConn, "TRUNCATE TABLE tblTempRecvRecExceptionReportData;") == FALSE)
{
	echo("Unable turncate tblTempRecvRecExceptionReportData !!!");
	exit;
}
mysqli_query($insightDBConn, "
	INSERT INTO tblTempRecvRecExceptionReport 
	(CostItemID, SignedCompany, VendorCode, VendorName, CostType, Description, StartDate, EndDate,ActualEndDate,ActualTermDate, TerminationDate, Status, UnitPrice, UOM, Quantity, TotalMatchedQuantity)
	SELECT c.ID AS 'Cost item ID', 
		IF( RC.Branch <> '' AND RC.Branch IS NOT NULL, CONCAT(RC.CoName, ' - ', RC.Branch), RC.CoName ) AS 'Signed company',
		c.VendorCode AS 'Vendor code',
		V.CoName AS 'Vendor name',
		t.Description AS 'Cost type',
		c.Description AS 'Description',
		c.StartDate AS 'Start date', 
		c.EndDate AS 'End date', 
		IF (c.EndDate = '0000-00-00', c.StartDate, c.EndDate) AS 'ActualEndDate',
		IF (c.ItemStatus = 'Active' OR c.ItemStatus = 'Ordered', IF (c.EndDate = '0000-00-00', c.StartDate, c.EndDate), c.TermDate) AS 'ActualTermDate',
		c.TermDate AS 'Termination date',
		c.ItemStatus AS 'Status',
		c.UnitCost AS 'Unit price',
		u.Description AS 'UOM',
		c.Quantity, 
		SUM(m.MatchQty) AS 'Total matched quantity'
	FROM tblPCCostItem c
	LEFT JOIN tblPCReceipts r1 ON r1.CostItemID = c.ID 
	LEFT JOIN tblISMatchReceipt m ON m.ReceiptID = r1.ID
	LEFT JOIN tblRegisteredCo RC ON RC.ID = c.SignedCo
	LEFT JOIN tblVendor AS V ON V.EpicorCode = c.VendorCode
	LEFT JOIN tblGenericCode t ON t.CodeType = 'CostType' AND t.CodeValue = c.CostType
	LEFT JOIN tblGenericCode u ON u.CodeType = 'UOM' AND u.CodeValue = c.UOM
	WHERE c.ItemStatus != 'Void'
	GROUP BY c.ID 
");
// LIMIT 300000

mysqli_query($insightDBConn, "
	INSERT INTO tblTempRecvRecExceptionReportData (	CostItemID, RecFrom, RecTo, TotalReceiveQty)
	SELECT 
		r.CostItemID, MIN(r.DateFrom) AS 'RecFrom', MAX(r.DateTo) AS 'RecTo', SUM(r.ReceiveQty) AS 'TotalReceiveQty'
	FROM $insight_db_name.tblPCReceipts r 
	WHERE r.ConfirmFlag = 1 AND r.ReceiveQty > 0
	GROUP BY r.CostItemID
");
$sql = "
	SELECT 
		c.CostItemID AS 'Cost Item ID',
		c.SignedCompany AS 'Signed Company',
		c.VendorCode AS 'Vendor Code',
		c.VendorName AS 'Vendor Name',
		c.CostType AS 'Cost Type',
		c.Description,
		c.StartDate AS 'Start Date',
		c.EndDate AS 'End Date',
		c.TerminationDate AS 'Termination Date',
		r.RecFrom AS 'Receive Record date range from', 
		r.RecTo AS 'Receive Record date range to',
		c.Status,
		c.UnitPrice AS 'Unit Price',
		c.UOM,
		c.Quantity,
		r.TotalReceiveQty AS 'Total confirmed receiving quantity',
		c.TotalMatchedQuantity AS 'Total matched quantity',
		CONCAT_WS( ', ',
			IF( r.TotalReceiveQty > c.Quantity, 'Total received quantity > ordered quantity', NULL), 
			IF( c.TotalMatchedQuantity > r.TotalReceiveQty, 'Total matched quantity > total received quantity', NULL),
			IF( c.StartDate > r.RecFrom OR c.ActualTermDate < r.RecTo , 'Receiving date range out of cost item start/end dates', NULL)
		) AS 'Error type'
	FROM tblTempRecvRecExceptionReport c
	LEFT JOIN tblTempRecvRecExceptionReportData r ON r.CostItemID = c.CostItemID 
	WHERE r.TotalReceiveQty > c.Quantity OR c.StartDate > r.RecFrom OR c.ActualTermDate < r.RecTo OR c.TotalMatchedQuantity > r.TotalReceiveQty
";

getSummary($sql, $filename);

close_connection();
