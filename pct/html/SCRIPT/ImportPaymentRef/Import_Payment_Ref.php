<?php

/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================
*/
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__DIR__ . "/../common/updateInvStatusByInvId.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__DIR__ . "/../Rpt_Common/mail_functions.php"));
include_once(realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));
/*
Setup db connection
===================================================================
 */
//echo $rpt_cfg_file_01;
global $insightDBConn;
global $DB_EPICOR_HOST, $DB_EPICOR_USERNAME, $DB_EPICOR_PASSWORD;
global $intranet_naming;
global $webhynet_email;
$now = date("Y-m-d H:i:s");

print(__FILE__."@$now start\n");

$FromTitle = "$intranet_naming System";
$headers = $webhynet_email;

$now = date("Y-m-d H:i:s");

$sql_main = "
	select v.ID, v.InvoiceID, v.VoucherNum 
	from tblISVoucher v, tblISInvoice i
	where v.InvoiceID = i.ID and i.InvCurrentStep = 12 and i.NextPaymentSeq = v.PaymentSeq and VoucherAmt != 0
";

$update_invoice_status = 0;

$result_main = mysqli_query($insightDBConn, $sql_main);
print("query1 executed\n");
$total = mysqli_num_rows($result_main);
print("total number of records: $total\n");
// vv
while ($DBTrow_1A = mysqli_fetch_row($result_main)) {
    //$CompleteFlag = 1;

    $ID = $DBTrow_1A[0];
    //$PaytoCode = $DBTrow_1A[1];
    $InvoiceID = $DBTrow_1A[1];
    //$PaymentSeq = $DBTrow_1A[3];
    //$PaymentCode = $DBTrow_1A[4];
    $VoucherNum = $DBTrow_1A[2];
    //$DMNum = $DBTrow_1A[6];
    //$DisbursementID = $DBTrow_1A[7];
    //$ApplyDate = $DBTrow_1A[8];
    //$VoucherAmt = $DBTrow_1A[9];
    //$DMAmt = $DBTrow_1A[10];
    //$VoucherPostDate = $DBTrow_1A[11];
    //$DMPostDate = $DBTrow_1A[12];
    //$Notes = $DBTrow_1A[13];
    //$CreateUser = $DBTrow_1A[14];
    //$CreateDate = $DBTrow_1A[15];
    //$LastUpdUser = $DBTrow_1A[16];

    $SQL_co_vv = "select NextPaymentSeq   from tblISInvoice where ID = '$InvoiceID'";
    //echo $SQL_co_vv."\n";
    $DBT1_vv = mysqli_query($insightDBConn, $SQL_co_vv);
    print("Voucher No: $ID, Invoice No: $InvoiceID, query2 executed\n");
    $DBTrow_vv = mysqli_fetch_row($DBT1_vv);
    $NextPaymentSeq = $DBTrow_vv[0];

    print("Voucher No: $ID, Invoice No: $InvoiceID, NextPaymentSeq: $NextPaymentSeq\n");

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

    //$Insight_doc_ctrl_num = $Prev . $InvoiceID . "-" . $PaymentSeq;

    $sql_main = "select VendorCode, SignedCo, InvoiceStatus, InvCurrentStep   from tblISVoucher, tblISInvoice  where tblISVoucher.InvoiceID = tblISInvoice.ID and tblISVoucher.InvoiceID  = '$InvoiceID' ";
    $DBT1_3 = mysqli_query($insightDBConn, $sql_main);
    print("Voucher No: $ID, Invoice No: $InvoiceID, query3 executed\n");
    $DBTrow_3 = mysqli_fetch_row($DBT1_3);
    $Invoice_VendorCode = $DBTrow_3[0];
    $Invoice_SignedCo = $DBTrow_3[1];
    $InvoiceStatus_1 = $DBTrow_3[2];
    $InvCurrentStep = $DBTrow_3[3];


    // search for BTN database
    $maxid_sql = "SELECT lpad(CoCode, 3, '0') FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID WHERE ID ='$Invoice_SignedCo'";
    $DBT1_max_id = mysqli_query($insightDBConn, $maxid_sql);
    print("Voucher No: $ID, Invoice No: $InvoiceID, query4 executed\n");
    $DBTrow_max_id = mysqli_fetch_row($DBT1_max_id);
    $database = $DBTrow_max_id[0];
    $database = "BTN" . $database;


    // mssql_select_db($database, $link);
    $serverName = $DB_EPICOR_HOST;
    $connectionInfo = ["Database" => $database, "UID" => $DB_EPICOR_USERNAME, "PWD" => $DB_EPICOR_PASSWORD];
    $link = sqlsrv_connect($serverName, $connectionInfo);

//    $link = connectEpicor($Invoice_SignedCo);

    if (!$link) {
        print("epicor conn failed: ");
        print_r(sqlsrv_errors());
        print("\n");
        continue;
    }


    //echo  "\n".$database;

    //new logic

    //$sql_special = "Select h.trx_ctrl_num, h.settlement_ctrl_num, h.currency_code, datepart(year, h.date_posted - 693596), datepart(month, h.date_posted - 693596), datepart(day, h.date_posted - 693596), h.payment_code,
    //  h.amt_net, d.vo_amt_applied, d.amt_applied, h.doc_ctrl_num from $database.dbo.appystl_all s, $database.dbo.appyhdr_all h, $database.dbo.appydet d Where d.trx_ctrl_num = h.trx_ctrl_num
    // And h.settlement_ctrl_num = s.settlement_ctrl_num And s.vendor_code = '$Invoice_VendorCode'
    // And h.vendor_code = '$Invoice_VendorCode'
    // And d.apply_to_num = '$VoucherNum'";

    //Epicor disbursement record
    $sql_special = "
		Select 
			h.trx_ctrl_num, h.settlement_ctrl_num, h.currency_code, datepart(year, h.date_posted - 693596), 
			datepart(month, h.date_posted - 693596), datepart(day, h.date_posted - 693596), h.payment_code, 
			h.amt_net, d.vo_amt_applied, d.amt_applied, h.doc_ctrl_num 
		from 
			$database.dbo.appyhdr_all h, $database.dbo.appydet d 
		Where 
			d.trx_ctrl_num = h.trx_ctrl_num And h.vendor_code = '$Invoice_VendorCode' And 
			d.apply_to_num = '$VoucherNum'
		";
    $result_1 = sqlsrv_query($link, $sql_special);
    print("Voucher No: $ID, Invoice No: $InvoiceID, query5 executed\n");
    while ($DBTrow_1 = sqlsrv_fetch_array($result_1)) {
        $trx_ctrl_num = $DBTrow_1[0];
        $settlement_ctrl_num = $DBTrow_1[1];
        $currency_code = $DBTrow_1[2];
        //$payment_date = $DBTrow_1[3];

        $Postdate_year = $DBTrow_1[3];
        $Postdate_month = $DBTrow_1[4];
        $Postdate_day = $DBTrow_1[5];

        $payment_code = $DBTrow_1[6];
        $amount = $DBTrow_1[7];

        $ISPayment_Voucheramount = $DBTrow_1[8];
        $ISPayment_Disbamount = $DBTrow_1[9];
        $doc_ctrl_num = $DBTrow_1[10];


        //check payment type and signed co task 11353

        $desc = "%" . substr($database, -2) . "%";

        //$SQL_new = "select count(*) from tblGenericCode where CodeType = 'Handshake' and CodeCat = 'DisbType' and CodeValue = '$payment_code' and Description like '$desc' ";
        //$SQL_new = "select count(*) from tblGenericCode where CodeType = 'Handshake' and CodeCat = 'DisbType' and CodeValue = '$payment_code' and Description like '$Invoice_SignedCo' ";

        //$DBT1_last = mysqli_query($insightDBConn,$SQL_new);
        // $DBTrow_last = mysqli_fetch_row($DBT1_last);
        // $count_handshake = $DBTrow_last[0];

        //echo "\n".$SQL_new." ".$count_handshake."\n";
        $count_handshake = 0;
        $SQL_new = "
			select Description 
			from tblGenericCode 
			where CodeType = 'Handshake' and CodeCat = 'DisbType' and CodeValue = '$payment_code' 
		";
        $result_q = mysqli_query($insightDBConn, $SQL_new);
        print("Voucher No: $ID, Invoice No: $InvoiceID, query6 executed\n");
        print("Invoice_SignedCo: $Invoice_SignedCo\n");

        //mm
        while ($DBTrow_q = mysqli_fetch_row($result_q)) {
            $handshake_signno = $DBTrow_q[0];

            //echo "\n".$handshake_signno." ".$handshake_type;

            $pieces = explode(",", $handshake_signno);

            $i = 0;

            do {

                // echo "\n".$pieces[$i];

                if ($pieces[$i] == $Invoice_SignedCo) {
                    //echo "\n".$pieces[$i]." ".$Invoice_SignedCo." ".$SQL_new;
                    $count_handshake = 1;
                }
                $i = $i + 1;
            } while ($pieces[$i] != '');
        } //mm

        //check payment type and signed co task 11353


        //bank ref
        $SQL_co = "select doc_ctrl_num from $database.dbo.apdmhdr_all where trx_ctrl_num = '$doc_ctrl_num'";
        print("Voucher No: $ID, Invoice No: $InvoiceID, query7 executed\n");
        //$DBT1_max = mssql_query($SQL_co);
        $DBT1_max = sqlsrv_query($link, $SQL_co);
        //$DBTrow_max  = mssql_fetch_row($DBT1_max);
        $DBTrow_max = sqlsrv_fetch_array($DBT1_max);
        $bank_ref = $DBTrow_max[0] ?? null;

        $payment_date = $Postdate_year . "-" . $Postdate_month . "-" . $Postdate_day;

        $sql = "select count(*) from tblISDisbursement where DisbNum = '$trx_ctrl_num' and SignedCo = '$Invoice_SignedCo'";
        $DBT1_last = mysqli_query($insightDBConn, $sql);
        print("Voucher No: $ID, Invoice No: $InvoiceID, query8 executed\n");
        $DBTrow_last = mysqli_fetch_row($DBT1_last);

        $count_new_logic = $DBTrow_last[0];


        print("count_new_logic: $count_new_logic, count_handshake: $count_handshake\n");

        //gg
        if ($count_new_logic == 0 && $count_handshake > 0) {
            //insert tblISDisbursement


            //$tblISDisbursement_max_ID =  $tblISDisbursement_max_ID + 1;

            $payment_ref = $settlement_ctrl_num . "-" . $doc_ctrl_num;

            //$bank_ref = '';

            //$pos = strpos($data[4], '/');
            // $last_pos = strpos(substr($data[4], $pos + 1), '/');
            // $payment_date = substr(strrchr($data[4], '/'), 1)."-".substr($data[4], $pos + 1, $last_pos)."-".substr($data[4], 0, $pos);
            //$payment_date = $now;


            //$sql_insert = "insert into tblISDisbursement (ID, SignedCo, DisbNum, PaymentMethod, Currency, Amount, PaymentReference,
            //CreateUser, CreateDate, BankReference, PaymentDate, LastUpdUser, LastUpdDate) values ('$tblISDisbursement_max_ID', '$Invoice_SignedCo', '$trx_ctrl_num', '$payment_code', '$currency_code',
            // '$amount', '$payment_ref', 'batchjob', '$now', '$bank_ref', '$payment_date', 'batchjob', '$now')";

            $sql_insert = "
				insert into tblISDisbursement (
					SignedCo, DisbNum, PaymentMethod, Currency, Amount, PaymentReference, CreateUser, CreateDate, BankReference, PaymentDate, LastUpdUser, LastUpdDate 
				) values ( 
					'$Invoice_SignedCo', '$trx_ctrl_num', '$payment_code', '$currency_code', '$amount', '$payment_ref', 'insight', '$now', '$bank_ref', '$payment_date', 'insight', '$now')
				";
            print("Voucher No: $ID, Invoice No: $InvoiceID, query9 executed\n");
            //echo $data[4];
            mysqli_query($insightDBConn, $sql_insert);
            // $new_insert_disb_ID = mysqli_insert_id();
            // echo "\n".$new_insert_disb_ID."\n";
        }  //gg

        $sql = "select count(*) from tblISPayment where VoucherID = '$ID' and DisbursementID = (select max(ID) from tblISDisbursement where DisbNum = '$trx_ctrl_num' and SignedCo = '$Invoice_SignedCo') ";
        $DBT1_last = mysqli_query($insightDBConn, $sql);
        $DBTrow_last = mysqli_fetch_row($DBT1_last);
        $count_new_logic_tblISpayment = $DBTrow_last[0];
        print("Voucher No: $ID, Invoice No: $InvoiceID, query10 executed\n");
        print("count_new_logic_tblISpayment=$count_new_logic_tblISpayment\n");

        $sql = "select count(*) from tblISDisbursement where DisbNum = '$trx_ctrl_num' and SignedCo = '$Invoice_SignedCo' and BankReference like 'IS%-1' and PaymentReference like '-DB%' ";
        $DBT1_last = mysqli_query($insightDBConn, $sql);
        $DBTrow_last = mysqli_fetch_row($DBT1_last);
        $count_new_logic_tblISpayment_1 = $DBTrow_last[0];
        print("Voucher No: $ID, Invoice No: $InvoiceID, query11 executed\n");
        print("count_new_logic_tblISpayment_1=$count_new_logic_tblISpayment_1\n");

        if ($count_new_logic_tblISpayment == 0 && $count_handshake > 0) {

            //if ($count_new_logic_tblISpayment == 0 && $count_new_logic_tblISpayment_1 == 0) {

            $SQL_co = "select max(ID) from tblISDisbursement where DisbNum = '$trx_ctrl_num'";
            // echo $SQL_co."\n";
            $DBT1_max = mysqli_query($insightDBConn, $SQL_co);
            $DBTrow_max = mysqli_fetch_row($DBT1_max);
            $tblISDisbursement_max_ID = $DBTrow_max[0];

            //insert tblISPayment

            //insert tblISPayment
            $sql_insert_payment = "
				insert into tblISPayment (
					DisbursementID, DisbAmount, VoucherID, VoucherAmount, CreateUser, CreateDate, LastUpdUser, LastUpdDate 
				) values ( 
					'$tblISDisbursement_max_ID', '$ISPayment_Disbamount', '$ID', '$ISPayment_Voucheramount', 'insight', '$now', 'insight', '$now')
				";
            mysqli_query($insightDBConn, $sql_insert_payment);
            print("Voucher No: $ID, Invoice No: $InvoiceID, query12 executed\n");
        }
    } //33

    //new logic


    //case 1 VoucherAmt <> 0 or null
    $sql_special_1 = "SELECT VoucherID, max( DisbursementID ) FROM tblISPayment WHERE VoucherID = '$ID' GROUP BY VoucherID";

    $DBT1_special = mysqli_query($insightDBConn, $sql_special_1);
    print("Voucher No: $ID, Invoice No: $InvoiceID, query13 executed\n");
    $DBTrow_special = mysqli_fetch_row($DBT1_special);

    if ($DBTrow_special) {
        $vendor_id = $DBTrow_special[0];
        $disb_id = $DBTrow_special[1];

        if ($disb_id != '') {
            $sql_special = "update  tblISVoucher set DisbursementID = '$disb_id' where ID = '$ID' ";
            mysqli_query($insightDBConn, $sql_special);
            print("Voucher No: $ID, Invoice No: $InvoiceID, query14 executed\n");
        }
    }

    // record exists
    // $sql = "select trx_ctrl_num, datepart(year, date_posted - 693596), datepart(month, date_posted - 693596), datepart(day, date_posted - 693596) from  $database.dbo.apvohdr_all where amt_gross = '$VoucherAmt' and doc_ctrl_num =  '$Insight_doc_ctrl_num' and vendor_code = '$Invoice_VendorCode'";
    $sql = "select amt_net, amt_paid_to_date from  $database.dbo.apvohdr_all where trx_ctrl_num = '$VoucherNum'  ";
    //$result_1 = mssql_query($sql);
    $result_1 = sqlsrv_query($link, $sql);
    print("Voucher No: $ID, Invoice No: $InvoiceID, query15 executed\n");
    // 3
    //for ($t = 1; $t <= mssql_num_rows($result_1); $t++) {
    while ($DBTrow_1 = sqlsrv_fetch_array($result_1)) {
        $amt_net = $DBTrow_1[0];
        $amt_paid_to_date = $DBTrow_1[1];

        //2
        print("$amt_net - $amt_paid_to_date < 0.0001\n");
        if ($amt_net - $amt_paid_to_date < 0.0001) {

            //new logic
            $NextPaymentSeq = $NextPaymentSeq + 1;
            $query = "update tblISInvoice set NextPaymentSeq = '$NextPaymentSeq' where ID  = '$InvoiceID'  ";
            mysqli_query($insightDBConn, $query);
            print("Voucher No: $ID, Invoice No: $InvoiceID, query16 executed\n");
            $query = "
				select ID, DisputeAmount, LineStatus, CurrentStep 
				from tblISInvLine where ID in (
					select InvLineID from tblISMatchCI where VoucherID = '$ID'
				) and InvoiceID = '$InvoiceID'
			";
            $result_4 = mysqli_query($insightDBConn, $query);
            print("Voucher No: $ID, Invoice No: $InvoiceID, query17 executed\n");
            //1
            while ($DBTrow_4 = mysqli_fetch_row($result_4)) {
                $Invoice_Line_ID = $DBTrow_4[0];
                $DisputeAmount = $DBTrow_4[1];
                $LineStatus = $DBTrow_4[2];
                $CurrentStep = $DBTrow_4[3];

                if ($DisputeAmount > 0) {
                    // $query = "update tblISInvLine set LineStatus = '$next_step_statusname', CurrentStep = '$next_step_sequence'  where ID  = '$Invoice_Line_ID'  ";
                    $query = "update tblISInvLine set  CurrentStep = '4', LineStatus = 'Disputed'  where ID  = '$Invoice_Line_ID'  ";
                    mysqli_query($insightDBConn, $query);
                    print("Voucher No: $ID, Invoice No: $InvoiceID, query18 executed\n");
                } else {
                    $query = "update tblISInvLine set  CurrentStep = '13'  where ID  = '$Invoice_Line_ID'  ";
                    mysqli_query($insightDBConn, $query);
                    print("Voucher No: $ID, Invoice No: $InvoiceID, query19 executed\n");
                }
            } //1


        } //2


    } //3

    sqlsrv_close($link);

    print("InvoiceID: $InvoiceID, InvoiceStatus_1: $InvoiceStatus_1, CurrentStep: $InvCurrentStep, update_invoice_status: $update_invoice_status\n");
    //$inv_status = 1;
    $inv_status = updateInvStatusByInvId($InvoiceID, $InvoiceStatus_1, 'update', $InvCurrentStep);
    $update_invoice_status = $update_invoice_status + 1;
    print("inv_status: $inv_status\n");
} //vv

print(__FILE__."@$now end\n");
