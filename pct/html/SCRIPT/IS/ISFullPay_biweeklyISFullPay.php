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

//include_once('../../../../phpInc/config.inc.php');
//include_once('generate_excel.php');


include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");
include_once realpath(__DIR__ . "/../Rpt_Common/generate_excel.php");
//include_once "functions.php";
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
//$filename = "log/006009_biweekly_is_invoice_full_pay_$datetstr.csv";
$filename = "$tmp_log_path/006009_biweekly_is_invoice_full_pay_$datetstr.csv";

$sql = "
	SELECT distinct
		i.VendorCode AS 'Vendor Code',
		v.CoName AS 'Vendor Name',
		i.CreateDate AS 'Create Date',
		l.InvoiceID AS 'IS ID',
		i.InvoiceNum AS 'Invoice Number',
		i.InvoiceAmount AS 'Invoiced Amount',
		i.DueDate AS 'Payment Due Date',
		i.NextPaymentSeq AS 'Next Payment Sequence',
		i.InvoiceStatus AS 'IS Status',
		l.InvoiceLine AS 'Invoice Line',
		l.VendorRef AS 'Vendor Reference',
		l.PONum AS 'PO Number',
		l.PeriodFrom AS 'Period From',
		l.PeriodTo AS 'Period To',
		l.Description AS 'Item Description',
		i.Currency,
		case when linestatus='' or linestatus is null then s.description
			else concat(trim(s.description),' (',linestatus,')')
		end as 'Line Status',
		c.Amount AS 'Charged Amount',
		c.Amount*x.Rate AS 'Charged Amount (USD)',
		c.GLCode AS 'G/L Code'
	FROM tblISMatchCI c
	INNER JOIN tblISInvLine l ON l.ID = c.InvLineID
	INNER JOIN tblISInvoice i ON i.ID = l.InvoiceID
	LEFT JOIN tblVendor v ON v.EpicorCode = i.VendorCode
	LEFT JOIN tblExchange x ON x.CurrencyFrom = i.Currency and x.CurrencyTo = 'USD'
	LEFT JOIN tblGenericCode AS s on s.CodeType = 'ISStatus' and s.sequence=l.currentstep
	AND (
		s.CodeCat = 'Status'
		OR s.CodeCat = 'CNStatus'
	)
	WHERE c.CostItemID = 0 AND c.Amount > 0 and l.TaxFlag >= 21
";

getSummary($sql, $filename);

close_connection();
