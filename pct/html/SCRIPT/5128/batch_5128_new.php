<?php

include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/lib_common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/email.inc.php"));
include_once("functions.php");

echo __FILE__." start\n";

global $insightDBConn;


$now = date("Y-m-d H:i:s");

echo "date = $now\n";

global $webhynet_email;
global $intranet_naming;
global $PHP_AUTH_USER;
global $BDM_FullName;
global $server_path;
$FromTitle = "$intranet_naming System";
$headers = $webhynet_email;


$now = date("Y-m-d H:i:s");


// $sql_main = "select ID, InvoiceStatus, SignedCo  from tblISInvoice where InvoiceStatus  = 'Fin. Verified' ";
//echo $sql_main."\n" ;
$sql_main = "select   ID, PaytoCode, InvoiceID, PaymentSeq, PaymentCode, VoucherNum, DMNum, DisbursementID, ApplyDate, VoucherAmt, 
  DMAmt, VoucherPostDate, DMPostDate, Notes, CreateUser, CreateDate, LastUpdUser from tblISVoucher where (((VoucherAmt != 0 and VoucherAmt is not null) and (VoucherPostDate IS NULL or VoucherPostDate < '2000-01-01')) or 
((DMAmt != 0 and DMAmt is not null) and (DMPostDate is  null or DMPostDate < '2000-01-01') )) ";
//echo "\n" . $sql_main;
$result_main = mysqli_query($insightDBConn, $sql_main);

// 1
while ($DBTrow_1A = mysqli_fetch_array($result_main)) {
  //$CompleteFlag = 1;

  $ID = $DBTrow_1A[0];
  $PaytoCode = $DBTrow_1A[1];
  $InvoiceID = $DBTrow_1A[2];
  $PaymentSeq = $DBTrow_1A[3];
  $PaymentCode = $DBTrow_1A[4];
  $VoucherNum = $DBTrow_1A[5];
  $DMNum = $DBTrow_1A[6];
  $DisbursementID = $DBTrow_1A[7];
  $ApplyDate = $DBTrow_1A[8];
  $VoucherAmt = $DBTrow_1A[9];
  $DMAmt = $DBTrow_1A[10];
  $VoucherPostDate = $DBTrow_1A[11];
  $DMPostDate = $DBTrow_1A[12];
  $Notes = $DBTrow_1A[13];
  $CreateUser = $DBTrow_1A[14];
  $CreateDate = $DBTrow_1A[15];
  $LastUpdUser = $DBTrow_1A[16];

  $VoucherAmtR = round($VoucherAmt, 0);
  $DMAmtR = round($DMAmt, 0);

	$updateInvStatus = FALSE;

  echo "\n\n\n\nVoucher No : " . $ID . " Invoice No :" . $InvoiceID;

  $Notes = '';
  $DM_Notes = '';

  if (strlen($InvoiceID) == 1) {
    $Prev = "IS0000000";
  }
  if (strlen($InvoiceID) == 2) {
    $Prev = "IS000000";
  }
  if (strlen($InvoiceID) == 3) {
    $Prev = "IS00000";
  }
  if (strlen($InvoiceID) == 4) {
    $Prev = "IS0000";
  }
  if (strlen($InvoiceID) == 5) {
    $Prev = "IS000";
  }
  if (strlen($InvoiceID) == 6) {
    $Prev = "IS00";
  }
  if (strlen($InvoiceID) == 7) {
    $Prev = "IS0";
  }
  if (strlen($InvoiceID) == 8) {
    $Prev = "IS";
  }

  $Insight_doc_ctrl_num = $Prev . $InvoiceID . "-" . $PaymentSeq;

  $sql_main = "select VendorCode, SignedCo, InvoiceStatus, InvCurrentStep   from tblISVoucher, tblISInvoice  where tblISVoucher.InvoiceID = tblISInvoice.ID and tblISVoucher.InvoiceID  = '$InvoiceID' ";
  $DBTrow_3 = dbSelectOneRow($insightDBConn, $sql_main);
  $Invoice_VendorCode = $DBTrow_3[0];
  $Invoice_SignedCo = $DBTrow_3[1];
  $InvoiceStatus = $DBTrow_3[2];
  $InvCurrentStep = $DBTrow_3[3];


  // search for BTN database
  $maxid_sql = "SELECT lpad(CoCode, 3, '0') FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID WHERE ID ='$Invoice_SignedCo'";
  $DBTrow_max_id = dbSelectOneRow($insightDBConn, $maxid_sql);
  $database = $DBTrow_max_id[0];
  $database = "BTN" . $database;

  $epicorConn = connectEpicor($Invoice_SignedCo);

  if (!$epicorConn) {
    echo " epicor conn failed - \n";
    print_r(sqlsrv_errors());
    echo "\n";
    continue;
  }

  //echo  "\n".$database;


  //case 1 VoucherAmt <> 0 or null

  if ($VoucherAmt <> 0 && $VoucherAmt != '') {


    // record exists
    $sql = "select trx_ctrl_num, datepart(year, date_posted - 693596), datepart(month, date_posted - 693596), datepart(day, date_posted - 693596) from  $database.dbo.apvohdr_all where round(amt_gross, 0) = '$VoucherAmtR' and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
//    echo "\n" . $sql;

    $result_1 = sqlsrv_query($epicorConn, $sql);
    // 1 - 2
    while ($DBTrow_1 = sqlsrv_fetch_array($result_1)) {

      $trx_ctrl_num = $DBTrow_1[0];
      $Postdate_year = $DBTrow_1[1];
      $Postdate_month = $DBTrow_1[2];
      $Postdate_day = $DBTrow_1[3];
      $Postdate = $Postdate_year . "-" . $Postdate_month . "-" . $Postdate_day;

      //$Notes = $Notes." "."Voucher posted, ";
      $Notes = "Voucher posted, ";

      //echo "\n".$Notes." ".$trx_ctrl_num." ".$date_posted;


      $query = "update tblISVoucher set VoucherNum = '$trx_ctrl_num', VoucherPostDate = '$Postdate', Notes = '$Notes' where ID  = '$ID'  ";
      mysqli_query($insightDBConn, $query);
//      echo "\n" . $query;

      //Call Header Status
      $action = 'update';
      echo "\n" . $InvoiceID . " " . $InvoiceStatus . " " . $action . " " . $InvCurrentStep . " call header";
      //if ($ID == 101){

//}
      //echo  $inv_status;
      //$query = "select ID from tblPCActFlow where LevelInd = 'IS' and ReferenceID = '$InvoiceID' and StatusName = 'Fin. Verified'";
      //echo $query."\n" ;
      //echo "\n".$query;

      //$DBT1_3 = mysql_query($query);
      // $DBTrow_3 = mysql_fetch_row($DBT1_3);
      //$step_ID = $DBTrow_3[0];
      //$next_step_ID = $step_ID + 1;

      //$query = "select StatusName, Sequence from tblPCActFlow where ID = '$next_step_ID'";
      //echo "\n".$query;


      //$DBT1 = mysql_query($query);
      //$DBTrow = mysql_fetch_row($DBT1);
      // $next_step_statusname = $DBTrow[0];
      //$next_step_sequence = $DBTrow[1];
      //echo $next_step_statusname." ".$next_step_sequence."\n" ;

      //$query = "select ID  from tblISInvLine where InvoiceID  = '$InvoiceID' and LineStatus = 'Fin. Verified' ";
      $query = "select distinct InvLineID from tblISMatchCI where VoucherID = '$ID'";
//      echo "\n" . $query;
      $result_4 = mysqli_query($insightDBConn, $query);

      while ($DBTrow_4 = mysqli_fetch_array($result_4)) {
        $Invoice_Line_ID = $DBTrow_4[0];

        // $query = "update tblISInvLine set LineStatus = '$next_step_statusname', CurrentStep = '$next_step_sequence'  where ID  = '$Invoice_Line_ID'  ";
        $query = "update tblISInvLine set  CurrentStep = '12'  where ID  = '$Invoice_Line_ID' and  InvoiceID = '$InvoiceID' and CurrentStep = '11'  ";


//        echo "\n" . $query;

        mysqli_query($insightDBConn, $query);

		$updateInvStatus = TRUE;
//        $inv_status = updateInvStatusByInvId($InvoiceID, $InvoiceStatus, 'update', $InvCurrentStep);

      }

      //$query = "update tblISInvoice set InvoiceStatus = '$next_step_sequence', CNStatus = '$next_step_sequence', CNCurrentStep = '$next_step_sequence' where ID  = '$InvoiceID'  ";
      //echo "\n".$query;
      //mysql_query($query);
    } //1 - 2

    // record not exists
    $sql = "select count(*) from  $database.dbo.apvohdr_all where round(amt_gross, 0) = '$VoucherAmtR' and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
    $DBT1_max_id = sqlsrv_query($epicorConn, $sql);
    $DBTrow_2 = sqlsrv_fetch_array($DBT1_max_id);
    $no_count = $DBTrow_2[0];

//    echo "\n" . $sql;


    //11
    if ($no_count == 0) {

      $sql = "select trx_ctrl_num from  $database.dbo.apinpchg_all where trx_type = '4091' and round(amt_gross, 0) = '$VoucherAmtR' and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
      // $DBT1_max_id = mssql_query($sql);

//      echo "\n1 " . $sql;

      $result_2 = sqlsrv_query($epicorConn, $sql);
      // 1 - 2

      while ($DBTrow_2 = sqlsrv_fetch_array($result_2)) {

        $trx_ctrl_num_new = $DBTrow_2[0];
        // $Voucher_ID = $DBTrow_2[0];
        //$Voucher_DisbursementID = $DBTrow_2[1];
        //$VoucherNum = $DBTrow_2[2];
        //$Voucher_PaymentSeq = $DBTrow_2[3];

        $Notes = $Notes . " " . "Voucher not yet posted, ";
        // echo "\n".$Notes;

        $query = "update tblISVoucher set VoucherNum = '$trx_ctrl_num_new',  Notes = '$Notes' where ID  = '$ID'  ";
        mysqli_query($insightDBConn, $query);
//        echo "\n\n" . $query;

      } // 1 - 2

      // record not exists
      $sql = "select count(*) from  $database.dbo.apinpchg_all where trx_type = '4091' and round(amt_gross, 0) = '$VoucherAmtR' and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
      $DBT1_max_id = sqlsrv_query($epicorConn, $sql);
      $DBTrow_2 = sqlsrv_fetch_array($DBT1_max_id);
      $no_count_vv = $DBTrow_2[0];
//      echo "\n" . $sql;

      //33
      if ($no_count_vv == 0) {


        $sql = "select * from  btncontrol.dbo.imaphdr where trx_type = '4091' and  doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
        //$DBT1_max_id = mssql_query($sql);
//        echo "\n" . $sql;

        $result_2 = sqlsrv_query($epicorConn, $sql);
        // 1 - 2
        while ($DBTrow_2 = sqlsrv_fetch_array($result_2)) {

          //$Voucher_ID = $DBTrow_2[0];
          //$Voucher_DisbursementID = $DBTrow_2[1];
          //$VoucherNum = $DBTrow_2[2];

          $Notes = $Notes . " " . "Voucher not yet imported, ";
          $query = "update tblISVoucher set Notes = '$Notes' where ID  = '$ID'  ";
          mysqli_query($insightDBConn, $query);
          echo "\n" . $query;
          // echo "\n".$Notes;
        }

        // record not exists
        $sql = "select count(*) from  btncontrol.dbo.imaphdr where trx_type = '4091' and  doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
        //$DBT1_max_id = mssql_query($sql);
//        echo "\n" . $sql;

        $DBT1_max_id = sqlsrv_query($epicorConn, $sql);
        $DBTrow_2 = sqlsrv_fetch_array($DBT1_max_id);
        $no_count_xx = $DBTrow_2[0];

        if ($no_count_xx == 0) {
          $Notes = $Notes . " " . "Voucher is missing in Epicor, ";
          $query = "update tblISVoucher set Notes = '$Notes' where ID  = '$ID'  ";
          mysqli_query($insightDBConn, $query);
//          echo "\n" . $query;
          // echo "\n".$Notes;


        }


      }//33


    } //11


  } //case 1 VoucherAmt <> 0 or null

  //echo "\nLeeds United";


  //case 2 DMAmt <> 0 or null

  if ($DMAmt <> 0 && $DMAmt != '') {


    $abs_DMAmt = abs($DMAmtR);

    // record exists
    $sql = "select trx_ctrl_num, datepart(year, date_posted - 693596), datepart(month, date_posted - 693596), datepart(day, date_posted - 693596) from  $database.dbo.apdmhdr_all where round(amt_gross, 0) = '$abs_DMAmt' and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
//    echo "\n\n\n" . $sql;

    $result_1 = sqlsrv_query($epicorConn, $sql);
    // 1 - 2
    while ($DBTrow_1 = sqlsrv_fetch_array($result_1)) {

      $trx_ctrl_num = $DBTrow_1[0];
      $Postdate_year = $DBTrow_1[1];
      $Postdate_month = $DBTrow_1[2];
      $Postdate_day = $DBTrow_1[3];
      $Postdate = $Postdate_year . "-" . $Postdate_month . "-" . $Postdate_day;

      //$VoucherNum = $DBTrow_1[2];
      //$Voucher_PaymentSeq = $DBTrow_1[3];

      //$Notes = $Notes." "."Voucher posted, ";
      //$Notes = $Notes." "."DM posted, ";
      $DM_Notes = "DM posted, ";

      // echo "\n".$Notes." ".$trx_ctrl_num." ".$date_posted;


      $query = "update tblISVoucher set DMNum = '$trx_ctrl_num', DMPostDate = '$Postdate', DMStatus = '$DM_Notes' where ID  = '$ID'  ";
//      echo "\n" . $query;
      mysqli_query($insightDBConn, $query);
      //call header status
      $action = 'update';

      echo "\n" . $InvoiceID . " " . $InvoiceStatus . " " . $action . " " . $InvCurrentStep . " call header";


      //echo  $inv_status;
      //$query = "select ID from tblPCActFlow where LevelInd = 'IS' and ReferenceID = '$InvoiceID' and StatusName = 'Fin. Verified'";
      //echo $query."\n" ;
      //echo "\n".$query;

      //$DBT1_3 = mysql_query($query);
      // $DBTrow_3 = mysql_fetch_row($DBT1_3);
      //$step_ID = $DBTrow_3[0];
      //$next_step_ID = $step_ID + 1;

      //$query = "select StatusName, Sequence from tblPCActFlow where ID = '$next_step_ID'";
      //echo "\n".$query;


      //$DBT1 = mysql_query($query);
      //$DBTrow = mysql_fetch_row($DBT1);
      // $next_step_statusname = $DBTrow[0];
      //$next_step_sequence = $DBTrow[1];
      //echo $next_step_statusname." ".$next_step_sequence."\n" ;

      if ($PaymentSeq == 0) {
        $query = "update tblISInvLine set  CurrentStep = '13'  where  InvoiceID = '$InvoiceID' and RecordType = 'CN' and CurrentStep = '11'";
//        echo "\n" . $query;

        mysqli_query($insightDBConn, $query);

		$updateInvStatus = TRUE;
//        $inv_status = updateInvStatusByInvId($InvoiceID, $InvoiceStatus, 'update', $InvCurrentStep);


      }


      // $query = "select ID  from tblISInvLine where InvoiceID  = '$InvoiceID' and LineStatus = 'Fin. Verified' ";
      $query = "select distinct InvLineID from tblISMatchCI where VoucherID = '$ID'";
//      echo "\n" . $query;
      $result_4 = mysqli_query($insightDBConn, $query);

      while ($DBTrow_4 = mysqli_fetch_array($result_4)) {
        $Invoice_Line_ID = $DBTrow_4[0];

        // $query = "update tblISInvLine set LineStatus = '$next_step_statusname', CurrentStep = '$next_step_sequence'  where ID  = '$Invoice_Line_ID'  ";
        //$query = "update tblISInvLine set  CurrentStep = '12'  where ID  = '$Invoice_Line_ID'  ";


        $query = "update tblISInvLine set  CurrentStep = '12'  where ID  = '$Invoice_Line_ID' and  InvoiceID = '$InvoiceID' and CurrentStep = '11'  ";

//        echo "\n" . $query;

        mysqli_query($insightDBConn, $query);

		$updateInvStatus = TRUE;
//        $inv_status = updateInvStatusByInvId($InvoiceID, $InvoiceStatus, 'update', $InvCurrentStep);

      }

      //$query = "update tblISInvoice set InvoiceStatus = '$next_step_sequence', CNStatus = '$next_step_sequence', CNCurrentStep = '$next_step_sequence' where ID  = '$InvoiceID'  ";
      //echo "\n".$query;
      //mysql_query($query);
    } //1 - 2

    // record not exists
    $sql = "select count(*) from  $database.dbo.apdmhdr_all where round(amt_gross, 0) = '$abs_DMAmt'  and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
    $DBT1_max_id = sqlsrv_query($epicorConn, $sql);
    $DBTrow_2 = sqlsrv_fetch_array($DBT1_max_id);
    $no_count = $DBTrow_2[0];

    echo "\n" . $no_count;

    if ($no_count == 0) {

      $sql = "select trx_ctrl_num from  $database.dbo.apinpchg_all where trx_type = '4092' and round(amt_gross, 0) = '$abs_DMAmt'  and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
      // $DBT1_max_id = mssql_query($sql);

//      echo "\n 2" . $sql;

      $result_2 = sqlsrv_query($epicorConn, $sql);
      // 1 - 2
      while ($DBTrow_2 = sqlsrv_fetch_array($result_2)) {

        $trx_ctrl_num_new = $DBTrow_2[0];
        //$Voucher_DisbursementID = $DBTrow_2[1];
        //$VoucherNum = $DBTrow_2[2];
        //$Voucher_PaymentSeq = $DBTrow_2[3];

        $DM_Notes = $DM_Notes . " " . "DM not yet posted, ";
        // echo "\n".$Notes;

        $query = "update tblISVoucher set DMNum = '$trx_ctrl_num_new' , DMStatus = '$DM_Notes' where ID  = '$ID'  ";
        mysqli_query($insightDBConn, $query);
//        echo "\n\n" . $query;

      }

      // record not exists
      $sql = "select count(*) from  $database.dbo.apinpchg_all where trx_type = '4092' and round(amt_gross, 0) = '$abs_DMAmt'  and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
      $DBT1_max_id = sqlsrv_query($epicorConn, $sql);
      $DBTrow_2 = sqlsrv_fetch_array($DBT1_max_id);
      $no_count_vv = $DBTrow_2[0];
//      echo "\n" . $sql;
      if ($no_count_vv == 0) {


        $sql = "select * from  btncontrol.dbo.imaphdr where trx_type = '4092' and  doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
        //$DBT1_max_id = mssql_query($sql);
//        echo "\n" . $sql . " vv";

        $result_2 = sqlsrv_query($epicorConn, $sql);
        // 1 - 2
        while ($DBTrow_2 = sqlsrv_fetch_array($result_2)) {

          //$Voucher_ID = $DBTrow_2[0];
          //$Voucher_DisbursementID = $DBTrow_2[1];
          //$VoucherNum = $DBTrow_2[2];

          $DM_Notes = $DM_Notes . " " . "DM not yet imported, ";
          $query = "update tblISVoucher set DMStatus = '$DM_Notes' where ID  = '$ID'  ";
          mysqli_query($insightDBConn, $query);
//          echo "\n" . $query;
          //echo "\n".$Notes;
        }

        // record not exists
        $sql = "select count(*) from  btncontrol.dbo.imaphdr where trx_type = '4092' and  doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
        //$DBT1_max_id = mssql_query($sql);
//echo "\n".$sql;

        $DBT1_max_id = sqlsrv_query($epicorConn, $sql);
        $DBTrow_2 = sqlsrv_fetch_array($DBT1_max_id);
        $no_count_xx = $DBTrow_2[0];

        if ($no_count_xx == 0) {
          $DM_Notes = $DM_Notes . " " . "DM is missing in Epicor, ";
          $query = "update tblISVoucher set DMStatus = '$DM_Notes' where ID  = '$ID'  ";
          mysqli_query($insightDBConn, $query);
//          echo "\n" . $query;
          //echo "\n".$Notes;


        }


      }


    }


  } //case 1 VoucherAmt <> 0 or null

	if ($updateInvStatus)
		$inv_status = updateInvStatusByInvId($InvoiceID, $InvoiceStatus, 'update', $InvCurrentStep);

  //echo "\nLiverpool\n\n\n\n";
  sqlsrv_close($epicorConn);

} //1

echo __FILE__." end\n";


