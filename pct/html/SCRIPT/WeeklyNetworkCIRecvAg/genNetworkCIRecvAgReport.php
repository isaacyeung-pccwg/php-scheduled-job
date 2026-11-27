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

//include_once('../../../phpInc/config.inc.php');

include_once realpath(__DIR__ . "/../Rpt_Common/generate_excel.php");
include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");

//include_once phpInc_root . "email.inc.php";
//include_once isd_rpt_common . "mail_functions.php";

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

$insightDBConn = $insightDBConn_01;
mysqli_set_charset($insightDBConn, "utf8");


$datetstr = date('Y-m-d-H-i-s');
//$filename = "log/000216_weekly_network_ci_receiving_aging_report_$datetstr.csv";
$filename = "$tmp_log_path/000216_weekly_network_ci_receiving_aging_report_$datetstr.csv";

$sql = "
	SELECT 
		IF(DATEDIFF(NOW(), c.StartDate) < 0, 'na', DATEDIFF(NOW(), c.StartDate) ) AS 'Aging (No. of days due)',
		DATEDIFF(NOW(), c.CreateDate) AS 'Day(s) of CI created',
		c.ID AS 'Cost Item ID',
		v.CoName AS 'Vendor Name',
		c.PONum AS 'PO Number',
		d.ReqID AS 'PR ID',
		d.LineNum AS 'PR Line',
		c.Currency,
		c.Quantity,
		c.UnitCost AS 'Unit Price',
		u.Description AS 'UOM',
		CONCAT_WS( ', ',
		CONCAT(i.StaffNameLast,' ',i.StaffNameFirst),
		IF (i.StaffNickName != '', i.StaffNickName, NULL)
		) AS 'Requester',
		IF(r.Sequence IS NOT NULL, c.UnitCost/u.Sequence, 0) AS 'MRC',
		IF(r.Sequence IS NOT NULL, c.UnitCost/u.Sequence*e.Rate, 0 ) AS 'MRC USD',
		IF(r.Sequence IS NULL, c.UnitCost*c.Quantity, 0) AS 'NRC',
		IF(r.Sequence IS NULL, c.UnitCost*c.Quantity*e.Rate, 0) AS 'NRC USD',
		c.ProjectNum AS 'Project Number'
	FROM tblPCCostItem c
	LEFT JOIN tblVendor v ON v.EpicorCode = c.VendorCode
	LEFT JOIN tblPCReqDetail d ON d.ID = c.ReqDetailID
	LEFT JOIN tblStaffInfo i ON i.LoginName = c.RequestUser
	LEFT JOIN tblGenericCode r ON r.CodeType = 'MRCUOM' AND r.CodeValue = c.UOM
	LEFT JOIN tblGenericCode u ON u.CodeType = 'UOM' AND u.CodeValue = c.UOM
	LEFT JOIN tblExchange e ON e.CurrencyFrom = c.Currency AND e.CurrencyTo = 'USD'
	WHERE (c.ItemStatus = 'Ordered' OR (c.ItemCode = 'NRC' AND c.ItemStatus = 'Active' AND c.TotalReceiveQty < c.Quantity)) AND (c.CostType LIKE 'NET%' OR c.CostType IN ('CC','MOBILITY','MP','SECURITY'))
";

getSummary($sql, $filename);
close_connection();
