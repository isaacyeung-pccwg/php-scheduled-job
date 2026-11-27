<?php
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__DIR__ . "/../common/updateInvStatusByInvId.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));


global $DB_EPICOR_HOST;
global $DB_EPICOR_USERNAME;
global $DB_EPICOR_PASSWORD;

$database = "BTN028";
$VoucherNum = 'VO018173';


// mssql_select_db($database, $link);
$serverName = $DB_EPICOR_HOST;
$connectionInfo = ["Database" => $database, "UID" => $DB_EPICOR_USERNAME, "PWD" => $DB_EPICOR_PASSWORD];
$link = sqlsrv_connect($serverName, $connectionInfo);

$sql = "select amt_net, amt_paid_to_date from  $database.dbo.apvohdr_all where trx_ctrl_num = '$VoucherNum'  ";

//echo  "\n" . $sql;

//$result_1 = mssql_query($sql);
$result_1 = sqlsrv_query($link, $sql);
while($DBTrow_1 = sqlsrv_fetch_object($result_1)) {
    print_r($DBTrow_1);
    $amt_net = $DBTrow_1[0];
    $amt_paid_to_date = $DBTrow_1[1];

    //2
    echo "\n" . $amt_net . " " . $amt_paid_to_date . " < 0.0001  \n";
    if ($amt_net - $amt_paid_to_date  < 0.0001) {

    }
}

sqlsrv_close($link);