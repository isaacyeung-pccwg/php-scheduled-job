<?php
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));
global $webhynet_email;
global $insightDBConn;
global $intranet_naming;


echo __FILE__." start\n";

$PHP_SYS_USER = "insight";
$frm_title 	= "$intranet_naming System";
$headers 	= $webhynet_email;
//$result = mysqli_query ("SELECT c.ID, c.BillingPeriod FROM tblPCCostItem c LEFT JOIN tblSale s ON s.ID = c.SRNum AND s.SaleStatusID = 'OP' WHERE (c.CostType LIKE 'COS%' OR c.CostType LIKE 'NET%') AND c.TermDate IS NULL");

//ITR 42632 Alan Ko

$month = date("m") + 1;
$datefrom = mktime(0, 0, 0, $month, 1, date('Y'));
$datefrom = date("Y-m-d", $datefrom);
echo $datefrom . "\n";

$count_all_sql = "Select count(distinct costitemid) from tblPCReceipts where costitemid in (SELECT distinct c.ID FROM tblPCCostItem c LEFT JOIN tblSale s ON s.ID = c.SRNum AND s.SaleStatusID = 'OP' LEFT JOIN tblProduct pd ON pd.ID = s.ProductID and pd.CoreProduct ='Voice' WHERE (c.CostType LIKE 'COS%' OR c.CostType LIKE 'NET%' OR c.CostType IN ('CC','MOBILITY','MP','SECURITY') OR pd.CoreProduct = 'Voice') AND c.TermDate IS NULL) and DateFrom < '$datefrom' and confirmFlag=0";
$totalcnt = getOneCell($count_all_sql);
echo "Total count:" . $totalcnt . "\n";

$count_voice_sql = "Select count(distinct costitemid) from tblPCReceipts where costitemid in (SELECT distinct c.ID FROM tblPCCostItem c LEFT JOIN tblSale s ON s.ID = c.SRNum AND s.SaleStatusID = 'OP' LEFT JOIN tblProduct pd ON pd.ID = s.ProductID and pd.CoreProduct ='Voice' WHERE (c.CostType LIKE 'COS%' OR c.CostType LIKE 'NET%' OR c.CostType IN ('CC','MOBILITY','MP','SECURITY') OR pd.CoreProduct = 'Voice') AND c.TermDate IS NULL and pd.CoreProduct ='Voice') and DateFrom < '$datefrom' and confirmFlag=0";
$voicecnt = getOneCell($count_voice_sql);
echo "Voice count:" . $voicecnt . "\n";

//main sql for execution
$result = mysqli_query($insightDBConn, "SELECT c.ID, c.BillingPeriod FROM tblPCCostItem c
  LEFT JOIN tblSale s ON s.ID = c.SRNum AND s.SaleStatusID = 'OP'
  LEFT JOIN tblProduct pd ON pd.ID = s.ProductID and pd.CoreProduct ='Voice'
  WHERE (c.CostType LIKE 'COS%' OR c.CostType LIKE 'NET%' OR c.CostType IN ('CC','MOBILITY','MP','SECURITY') OR pd.CoreProduct = 'Voice')
  AND (c.TermDate IS NULL OR LENGTH(c.TermDate) = 0 OR CAST(c.TermDate AS CHAR(10)) = '0000-00-00') 
  AND (SELECT COUNT(*) FROM tblPCReceipts WHERE CostItemID = c.ID AND DateFrom < DATE_ADD('$datefrom', INTERVAL IFNULL(c.BillingPeriod, 0) MONTH) AND ConfirmFlag = 0) > 0");

//$link = connectEpicorDefaultDb();
$total = 0;
$success = 0;
while ($row = mysqli_fetch_assoc($result)) {
  $cid = $row["ID"];
  echo "handling CI [id=$cid]\n";
  $month = date("m") + $row["BillingPeriod"];
  $datefrom = mktime(0, 0, 0, $month + 1, 1, date('Y'));
  $datefrom = date("Y-m-d", $datefrom);
  $sql = "SELECT ID FROM tblPCReceipts WHERE CostItemID = $cid AND DateFrom < '$datefrom' AND ConfirmFlag = 0";
  $DBT1 = mysqli_query($insightDBConn, $sql);
  // echo $sql;

  while ($DBTrow = mysqli_fetch_row($DBT1)) {
    $rid = $DBTrow[0];
    echo "handling Receipt [id=$rid]\n";
    // $rid = 26920229;
    $sql = "UPDATE tblPCReceipts SET ConfirmFlag = 1, ConfirmDate = NOW() WHERE ID = $rid limit 1";
    // echo $sql;
    mysqli_query($insightDBConn, "UPDATE tblPCReceipts SET ConfirmFlag = 1, ConfirmDate = NOW() WHERE ID = $rid limit 1");

    $success++;
    $total++;
  }

  mysqli_query($insightDBConn, "UPDATE tblPCCostItem C SET C.TotalReceiveQty = (SELECT SUM(ReceiveQty) FROM tblPCReceipts WHERE CostItemID = C.ID and ConfirmFlag = 1) WHERE C.ID = $cid LIMIT 1");
}
$error = $total - $success;
$message = "Total number of records selected: \t\t\t\t$total\nTotal number of records processed:\t\t\t\t$success\nTotal number of records skipped due to handshake error:\t$error\nTotal number of CI received: \t\t\t\t\t$totalcnt (Included $voicecnt Voice Product)";

$recipient = [];
$to_title  = [];

$emailQueryResult = mysqli_query($insightDBConn, "SELECT e.Email AS email FROM tblEmail e WHERE e.Type = 'batch_receiving_stat'");
while ($row = mysqli_fetch_assoc($emailQueryResult)) {
  $emailArray = explode(",", $row["email"]);
  foreach($emailArray as $email) {
    if ($email) {
      $recipient [] = $email;
      $to_title [] = $email;
    }
  }

}

$subject = "Monthly Batch receiving job in " . date("M Y");
// echo "$webhynet_email, $receipient, $subject, , $filename, $filename";

if (!smtp_mailcc($recipient, $to_title, $subject, $message, $headers, $frm_title, [])) echo "\ncould not send email";

echo __FILE__." end\n";
