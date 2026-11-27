<?php

echo __FILE__." start\n";

ini_set("memory_limit", "512M");

include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/lib_common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));

$now = date("Y-m-d H:i:s");

include("functions_autorenewal.php");

global $insightDBConn;

global $webhynet_email;
global $intranet_naming;
global $BDM_FullName;
global $server_path;
$FromTitle = "$intranet_naming System";
$headers = $webhynet_email;

$time_slot = mktime(0, 0, 0, date("m"), date("d") + 35, date("Y"));
$time_slot = date("Y/m/d", $time_slot);

$successMap = [];
$errorMap = [];

$query = "SELECT CodeValue, Description  from tblGenericCode where CodeType = 'CIRenew' and CodeCat = 'GenBR' and ActiveFlag  = '1' ORDER BY CodeValue DESC ";

$result = mysqli_query($insightDBConn, $query);

echo "start to generate BR\n";

//vv
for ($t = 1; $t <= mysqli_num_rows($result); $t++) {
  $DBTrow = mysqli_fetch_row($result);
  $CodeValue = $DBTrow[0];
  $Action_type = $DBTrow[1];

  $sql_query = "SELECT Description  from tblGenericCode where CodeType = 'CIRenew' and CodeCat = 'DayAdv' and ActiveFlag  = '1' and CodeValue ='$CodeValue'";
  $DBT1_spid = mysqli_query($insightDBConn, $sql_query);
  $DBTrow_spid = mysqli_fetch_row($DBT1_spid) ?? [];
  $Description = $DBTrow_spid[0] ?? 0;

  echo substr($CodeValue, 0, 3) . " " . $Description . "\n";


  if (str_starts_with($CodeValue, 'COS')) {
    autorenewal_spid($CodeValue, $Description, $Action_type, $successMap, $errorMap);

  } else {

    autorenewal_projectnum($CodeValue, $Description, $Action_type, $successMap, $errorMap);

  }


}//vv

echo "start to notify successful cases \n";

foreach ($successMap as $requester => $successResultArray) {
  $SQL_co = "SELECT StaffNameFirst, StaffNameLast, StaffNickname FROM tblStaffInfo WHERE LoginName = '$requester'";
  $DBT1_signedco = mysqli_query($insightDBConn, $SQL_co);
  $DBTrow_signedco = mysqli_fetch_row($DBT1_signedco) ?? [];
  $first_name = $DBTrow_signedco[0] ?? "";
  $second_name = $DBTrow_signedco[1] ?? "";
  $nick_name = $DBTrow_signedco[2] ?? "";

  $requester_name = $second_name . " " . $first_name . " " . $nick_name;

  $message = "Cost item auto-renewal – BR generation\n\nBR requestor: ".$requester_name."\n\n";
  $message .= getSuccessMessage($successMap, $requester);

  if (array_key_exists($requester, $errorMap)) {
    $message .= "\n\n".getErrorMessage($errorMap, $requester);
  }

  $recipients = getRecipients($requester);

  if (count($recipients)) {
    if (!smtp_mailcc($recipients, $recipients, 'Cost item auto-renewal - BR generation ', $message, $headers, $FromTitle, [])) echo "\ncould not send email";
  } else {
    echo "$requester 's email cannot be found, skipped notification\n";
  }
}

echo "start to notify failed cases\n";

foreach ($errorMap as $requester => $errorResultArray) {
  echo "error requester: $requester\n";

  if (!array_key_exists($requester, $successMap)) {

    $SQL_co = "SELECT StaffNameFirst, StaffNameLast, StaffNickname FROM tblStaffInfo WHERE LoginName = '$requester'";
    $DBT1_signedco = mysqli_query($insightDBConn, $SQL_co);
    $DBTrow_signedco = mysqli_fetch_row($DBT1_signedco);
    $first_name = $DBTrow_signedco[0] ?? '';
    $second_name = $DBTrow_signedco[1] ?? '';
    $nick_name = $DBTrow_signedco[2] ?? '';

    $requester_name = $second_name . " " . $first_name . " " . $nick_name;

    $message = "Cost item auto-renewal – BR generation\n\nBR requestor: ".$requester_name."\n\n";
    $message .= getErrorMessage($errorMap, $requester);

    $recipients = getRecipients($requester);

    if (count($recipients)) {
      if (!smtp_mailcc($recipients, $recipients, 'Cost item auto-renewal - BR generation ', $message, $headers, $FromTitle, [])) echo "\ncould not send email";
    } else {
      echo "$requester 's email cannot be found, skipped notification\n";
    }

  }
}

echo __FILE__." end\n";

function getErrorMessage($errorMap, $requester)
{
  if (!array_key_exists($requester, $errorMap)) {
    return "";
  }

  global $insightDBConn;

  $error_title = "Cost items unable to generate BR: \n\n";

  $errorResultArray = $errorMap[$requester] ?? [];

  $errorCount = count($errorResultArray);

  echo "error count=$errorCount\n";

  $CostItem_error_message = "";

  foreach ($errorResultArray as $errorResult) {
    $CostItem_id = $errorResult[0];
    $error_message = $errorResult[1];

    //Cost Item detail
    echo "handling error, requester=$requester, cost item id=$CostItem_id, error message=$error_message\n";


    $sql_spid = "Select VendorCode, Description, UnitCost, UOM, StartDate, EndDate from tblPCCostItem where ID = '$CostItem_id'";
    $DBT1_spid = mysqli_query($insightDBConn, $sql_spid);
    $DBTrow_spid = mysqli_fetch_row($DBT1_spid);


    $CI_VendorCode = $DBTrow_spid[0];
    $CI_Description = $DBTrow_spid[1];
    $CI_UnitCost = $DBTrow_spid[2];
    $CI_UOM = $DBTrow_spid[3];
    $CI_StartDate = $DBTrow_spid[4];
    $CI_EndDate = $DBTrow_spid[5];


    if (strlen($CostItem_id) == 1) {
      $Prev = "CI0000000";
    }
    if (strlen($CostItem_id) == 2) {
      $Prev = "CI000000";
    }
    if (strlen($CostItem_id) == 3) {
      $Prev = "CI00000";
    }
    if (strlen($CostItem_id) == 4) {
      $Prev = "CI0000";
    }
    if (strlen($CostItem_id) == 5) {
      $Prev = "CI000";
    }
    if (strlen($CostItem_id) == 6) {
      $Prev = "CI00";
    }
    if (strlen($CostItem_id) == 7) {
      $Prev = "CI0";
    }
    if (strlen($CostItem_id) == 8) {
      $Prev = "CI";
    }

    // Vendor Name
    $SQL_co = "select CoName  FROM tblVendor where EpicorCode  = '$CI_VendorCode' ";
    $DBT1_coname = mysqli_query($insightDBConn, $SQL_co);
    $DBTrow_max_bpmt = mysqli_fetch_row($DBT1_coname);
    $co_name = ($DBTrow_max_bpmt && isset($DBTrow_max_bpmt[0])) ? $DBTrow_max_bpmt[0] : '';


    //Cost Item detail


    $CostItem_error_message .= "\n\n" . $Prev . $CostItem_id . ", " . $co_name . ", " . $CI_Description . ", " . $CI_UnitCost . "/" . $CI_UOM . ", " . $CI_StartDate . ", " . $CI_EndDate . ", " . $error_message . "\n\n";

  }  //xx ERROR MESSAGE

  $CostItem_error_message = $error_title . $CostItem_error_message;

  return $CostItem_error_message;
}

function getSuccessMessage($successMap, $requester)
{
  if (!array_key_exists($requester, $successMap)) {
    return "";
  }

  global $insightDBConn;

  $message = "";

  $successResultArray = $successMap[$requester] ?? [];

  foreach ($successResultArray as $successResult) {
    $BRID = $successResult[0];
    $CostType = $successResult[1];

    if (strlen($BRID) == 1) {
      $Prev = "BR0000000";
    }
    if (strlen($BRID) == 2) {
      $Prev = "BR000000";
    }
    if (strlen($BRID) == 3) {
      $Prev = "BR00000";
    }
    if (strlen($BRID) == 4) {
      $Prev = "BR0000";
    }
    if (strlen($BRID) == 5) {
      $Prev = "BR000";
    }
    if (strlen($BRID) == 6) {
      $Prev = "BR00";
    }
    if (strlen($BRID) == 7) {
      $Prev = "BR0";
    }
    if (strlen($BRID) == 8) {
      $Prev = "BR";
    }

    //CostType Description
    $SQL_gg = "select description from tblGenericCode where CodeValue = '$CostType' and CodeType = 'CostType'";
    $DBT1_gg = mysqli_query($insightDBConn, $SQL_gg);
    $DBTrow_gg = mysqli_fetch_row($DBT1_gg);
    $costtype_description = $DBTrow_gg[0];


    $message .= "\nBR ID generated : " . $Prev . $BRID . "  " . $costtype_description . "\n\n";
    $sql_line = "select PrevCostItemID, SRNum, VendorCode, UnitCost, UOM, ContractStart, ContractEnd, UniversalServiceNumber from tblBRBudgetLine where BRID  = '$BRID'";

    $CI_total_usdamount = 0;

    //echo $sql_line;
    $result_line = mysqli_query($insightDBConn, $sql_line);

    //gg
    for ($w = 1; $w <= mysqli_num_rows($result_line); $w++) {
      $DBTrow_line = mysqli_fetch_row($result_line);

      $line_PrevCostItemID = $DBTrow_line[0];
      $line_SRNum = $DBTrow_line[1];
      $line_VendorCode = $DBTrow_line[2];
      $line_UnitCost = $DBTrow_line[3];
      $line_UOM = $DBTrow_line[4];
      $line_ContractStart = $DBTrow_line[5];
      $line_ContractEnd = $DBTrow_line[6];
      $line_USN = $DBTrow_line[7];


      if (strlen($line_PrevCostItemID) == 1) {
        $Prev = "CI0000000";
      }
      if (strlen($line_PrevCostItemID) == 2) {
        $Prev = "CI000000";
      }
      if (strlen($line_PrevCostItemID) == 3) {
        $Prev = "CI00000";
      }
      if (strlen($line_PrevCostItemID) == 4) {
        $Prev = "CI0000";
      }
      if (strlen($line_PrevCostItemID) == 5) {
        $Prev = "CI000";
      }
      if (strlen($line_PrevCostItemID) == 6) {
        $Prev = "CI00";
      }
      if (strlen($line_PrevCostItemID) == 7) {
        $Prev = "CI0";
      }
      if (strlen($line_PrevCostItemID) == 8) {
        $Prev = "CI";
      }

      // Vendor Name
      $SQL_co = "select CoName  FROM tblVendor where EpicorCode  = '$line_VendorCode' ";
      $DBT1_coname = mysqli_query($insightDBConn, $SQL_co);
      $DBTrow_max_bpmt = mysqli_fetch_row($DBT1_coname);
      $line_VendorCode = $DBTrow_max_bpmt[0];


      $sql_spid = "Select Description, USDAmount from tblPCCostItem where ID = '$line_PrevCostItemID'";
      $DBT1_spid = mysqli_query($insightDBConn, $sql_spid);
      $DBTrow_spid = mysqli_fetch_row($DBT1_spid);
      $CI_Description = $DBTrow_spid[0];
      $CI_USDAmount = $DBTrow_spid[1];

      $CI_total_usdamount = $CI_total_usdamount + $CI_USDAmount;

      $message .= $Prev . $line_PrevCostItemID . ", " . $line_SRNum . ", " . $line_VendorCode . ", " . $CI_Description . ", " . $line_UnitCost . "/" . $line_UOM . ", " . $line_ContractStart . ", " . $line_ContractEnd  . ", " . $line_USN . "\n\n";

      echo $message . "\n";

    } //gg
    $message .= "Total USD amount : " . $CI_total_usdamount . "\n\n";
  }

  return $message;
}

function getRecipients($requester) {
  global $insightDBConn;
  $SQL = "select Email from tblStaffInfo where LoginName = '$requester'";
  $rs = mysqli_query($insightDBConn, $SQL);
  $row = mysqli_fetch_array($rs);
  return ($row ? [$row["Email"]] : []);
}


