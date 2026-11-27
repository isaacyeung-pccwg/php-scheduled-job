<?php 
//file holder task 20495 Vincent Leung 2015-09-22
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/email.inc.php"));

global $webhynet_email;

$datetstr = date('Y-m-d-H-i-s');
//$filename = "log/Monthly_Created_IS_CR_PO_report_$datetstr.csv";
$filename = __PCT_PHP_RPT_CENTER_FILES__."/Monthly_Created_IS_CR_PO_report_$datetstr.csv";
$result = [];
$now =date('Y-m-d');

$mDatefrom = mktime(0,0,0,date("m") -1, 1, date("Y"));
$mDateto = mktime(0,0,0,date("m") , 1, date("Y"));

$datefrom = date("Y-m-d", $mDatefrom);
$dateto = date("Y-m-d", $mDateto);

$datefromyear = date ("Y", $mDatefrom);
$datefrommonth = date("m", $mDatefrom);
//$x = mssql_connect ( $EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD );
//		$epicor_Conn = mssql_select_db ( $EPI_DB_NAME, $x );

$rv = getQueryResult("select count(*) as c,sum(i.InvoiceAmount*e.Rate) as s
from tblISInvoice i
left join tblExchange e on e.CurrencyFrom = i.Currency and e.CurrencyTo = 'USD'
where i.CreateDate >= '$datefrom' and i.CreateDate < '$dateto' and InvCurrentStep > 0");
$rv[0]["n"] = "IS";
$result[] = $rv[0];

$rv = getQueryResult("select count(*) as c,sum(i.InvoiceAmt*e.Rate) as s
from tblChqReq i
left join tblExchange e on e.CurrencyFrom = i.Ccy and e.CurrencyTo = 'USD'
where i.ReqDate >= '$datefrom' and i.ReqDate < '$dateto' and i.FormStatus not in ('C','D')");
$rv[0]["n"] = "CR";
$result[] = $rv[0];

$cocode = getQueryResult("Select CoCode from tblCo_Entities where SignedCo > 0 and CoCode < '900' and Active = 1;");
$sql = '';
$totalCoCode = count($cocode);
$end = $totalCoCode - 1;
$s = "select  count(*) as c, sum(v.USDAmt) as s from (";
for	 ($i = 0; $i < $totalCoCode; $i++) {
	$code = $cocode[$i]["CoCode"];

// ** temporary skip database "053", due to connection error with "for_script" DB user
if ($code != "053") {

	$s .= <<<EOF
select datepart(year,date_entered-693596) as year, datepart(month,date_entered-693596) as month,amt_net*rate_oper as USDAmt
from btn$code..apvohdr where trx_ctrl_num in (select distinct voucher_no from btn$code..receipts where status = 'S')
union all
select datepart(year,date_entered-693596) as year, datepart(month,date_entered-693596) as month,amt_net*rate_oper as USDAmt
from btn$code..apinpchg where trx_ctrl_num in (select distinct voucher_no from btn$code..receipts where status = 'S')
EOF;
	if ($i != $end) {
		$s .= " union all \n";
	}
}	// ** end temporary skip database "053", due to connection error with "for_script" DB user

}
$s .= ") v where v.year = $datefromyear and v.month = $datefrommonth";

$epicorConn = connectEpicorDefaultDb();
if (!$epicorConn) {
  echo "epicor conn failed \n";
}

//$query = mssql_query($s);
$query = sqlsrv_query($epicorConn, $s);

if ($query === false) {
	echo "Query returns error: ".print_r(sqlsrv_errors(), true)."\n\n".$s;
} else {
// echo $s;
//$rv = mssql_fetch_array ( $query );
	$rv1 = sqlsrv_fetch_array ( $query );
	$result[] = ["n" =>"PO matching", "c" => $rv1["c"], "s" => $rv1["s"]];
}

sqlsrv_close($epicorConn);


$out = '"","No of Records","Total USD Amount"'. "\n";
foreach ($result as $r) {
	$out .= '"'. $r["n"]. '","'. $r["c"] . '","'. $r["s"] . '"'."\n";
}

$sfile = fopen($filename, "w");
if ($sfile == null)
	echo "File not found :" . $filename . "<BR>";

fputs($sfile, $out);
$email = getQueryResult("SELECT GROUP_CONCAT( e.Email ) AS email FROM tblEmail e WHERE e.Type = 'Monthly_IS_CR_PO_rpt' GROUP BY e.Type");
$receipient = $email[0]["email"];
$subject = "Monthly created IS CR PO Matching statistic in " . date("M Y", $mDatefrom);
// echo "$webhynet_email, $receipient, $subject, , $filename, $filename";
sendMIMEMail($webhynet_email, $receipient, $subject, "Monthly_Created_IS_CR_PO_report_$datetstr.csv", [$filename], [$filename]);
// unlink($filename);
// echo $out;

/*
function getQueryResult($sql, $assoc='Y') {	
  $resultArr = array();
  $result = mysql_query($sql);

  if($result) {
    if($assoc=='Y') {
      while ($row = mysql_fetch_assoc($result)) {
        $resultArr[]=$row;
      }
    } elseif($assoc=='N') {
      while ($row = mysql_fetch_row($result)) {
        $resultArr[]=$row;
      }
    }
  }
  return $resultArr;
}
*/

