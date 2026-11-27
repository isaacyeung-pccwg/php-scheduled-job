<?php

/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================

Pre-SIT URL
https://dev-ninha1-hht5.it.pccwglobal.com/nis7-dev/isdReports/php-script/ISD/html/SCRIPT/ISD2PFMS/PFMS_Usage_list.php

	mssql connect
remove getQueryResult if include function.php
 */

//include_once('../../../phpInc/config.inc.php');
//include("generate_excel.php");

include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");
//include_once "functions.php";


//include_once phpInc_root . "email.inc.php";
//include_once isd_rpt_common . "mail_functions.php";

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

$SignedCoSQL = "SELECT SignedCo,CoCode from tblCo_Entities order by SignedCo";
$SignedCoResult = getQueryResult_php7($SignedCoSQL);

//var_dump($SignedCoResult);

//$link = mssql_connect($EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD);
//mssql_select_db($database, $link);
//$serverName = $EPI_HOSTNAME; //serverName\instanceName, portNumber (1433 by default)
//$connectionInfo = array("Database" => $database, "UID" => $EPI_USERNAME, "PWD" => $EPI_PASSWORD);
$serverName = $DB_EPICOR_HOST;
$connectionInfo = ["Database" => $DB_EPICOR_DEFAULT_SCHEMDA, "UID" => $DB_EPICOR_USERNAME, "PWD" => $DB_EPICOR_PASSWORD];
$link = sqlsrv_connect($serverName, $connectionInfo);

$UpdateSQLArr = [];

foreach ($SignedCoResult as $k => $row) {

	$CoCode = $row['CoCode'];
	$SignedCo = $row['SignedCo'];

	$sql = "
		SELECT po_no,po_line,SUM(quantity) as tot_qty 
		FROM btn$CoCode..receipts 
		WHERE status = 'S' GROUP BY po_no,po_line HAVING SUM(quantity) > 0
	";
	$EpicorResult = getMsQueryResult_php7($sql, 'Y');

	//var_dump($EpicorResult);	

	foreach ($EpicorResult as $j => $row2) {

		$po_no =  $row2['po_no'];
		$po_line =  $row2['po_line'];
		$tot_qty =  expl($row2['tot_qty']);

		$updateSQL = "
			UPDATE tblPCCostItem 
			SET POMatchQty = '$tot_qty' 
			WHERE SignedCo = '$SignedCo' AND PONum = '$po_no' AND POLineNum = '$po_line'
		";

		$UpdateSQLArr[] = $updateSQL;
	}
}

if (count($UpdateSQLArr) > 0) {
	for ($j = 0; $j < count($UpdateSQLArr); $j++) {
		//echo $UpdateSQLArr[$j]."<br>";
		mysqli_query($insightDBConn, $UpdateSQLArr[$j]);
	}
	echo count($UpdateSQLArr). "Records updated";
} else {
	echo "No records found";
}

close_connection();

function getQueryResult_php7($sql, $assoc = 'Y')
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

function getMsQueryResult_php7($sql, $assoc = '')
{
	global $link;
	$resultArr = [];
	//$result = mssql_query($sql);
	$result = sqlsrv_query($link, $sql);
	if ($result) {
		if ($assoc == 'Y') {
			//while ($row = mssql_fetch_assoc($result)) {
			while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
				$resultArr[] = $row;
			}
		} else {
			//while ($row = mssql_fetch_row($result)) {
			while ($row = sqlsrv_fetch_array($result)) {
				$resultArr[] = $row;
			}
		}
	}
	return $resultArr;
}

function expl($str)
{
	$str = explode(".", $str);
	$decimal = substr($str[1], 0, 4);
	if ($decimal) {
		return $str[0] . '.' . $decimal;
	} else {
		return $str[0];
	}
}
