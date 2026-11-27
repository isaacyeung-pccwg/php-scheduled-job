<?php
include_once("QuantityChecking.php");
include_once(realpath(__DIR__."/../vendor/autoload.php"));
$logger = Logger::getLogger("ReceiveMRC");
function lastDay($month, $year)
{
    $last = '31';
    if ($month == '2') {
        $last = '28';
        $div = $year % 4;
        if ($div == 0) {
            $last = '29';
            $div2 = $year % 100;
            if ($div2 == 0)
                $last = '28';
        }
    } else if ($month == '4' || $month == '6' || $month == '9' || $month == '11')
        $last = '30';
    return $last;
}

function monthDiff($year1, $month1, $day1, $year2, $month2, $day2)
{
    $count = ($year2 - $year1) * 12 + ($month2 - $month1);
    if ($day2 < $day1) {
        $count = $count - 1;
        $new_year = $year2;
        $new_month = $month2 - 1;
        if ($month2 == 1) {
            $new_month = 12;
            $new_year = $new_year - 1;
        }
        $new_date = mktime(0, 0, 0, $new_month, $day1, $new_year);
        $date2 = mktime(0, 0, 0, $month2, $day2, $year2);
        $count = $count + ($date2 - $new_date) / (86400 * lastDay($new_month, $new_year));
    } else
        $count = $count + ($day2 - $day1) / lastDay($month1, $year1);
    return $count;
}


function receiveMRC($ID,
                    $service_handover_date,
                    $vendor_start_billing_date,
                    $vendor_stop_billing_date,
                    $vendor_order_ref_no,
                    $vendor_circuit_id,
                    $receipt_date,
                    $PCCWGServiceID,
                    $actual_term_date_old_costitem,
                    $Log_EventType,
                    $Log_Description,
                    $files_name,
                    $files_temp_name,
    //Toni's Task 22069
    //Align Auto-received to insight user
                    $user)
{
    global $logger,$insightDBConn;
    $now = date("Y-m-d H:i:s");

    $SQL_actionType = "SELECT OrderType, B.StartDate, B.EndDate from tblPCReqDetail A, tblPCCostItem B WHERE A.ID = B.ReqDetailID AND B.ID = '$ID'";
    $DBT1_actionType = mysqli_query($insightDBConn, $SQL_actionType);
    $DBTrow_actionType = mysqli_fetch_row($DBT1_actionType);
    $ActionType = $DBTrow_actionType[0];
    $ci_start_date = $DBTrow_actionType[1];
    $ci_end_date = $DBTrow_actionType[2];
    $recvStartDate = null;
    $recvEndDate = null;
    $qty_diff = 0;
    if ($ActionType == 'RENEW') {
        $SQL_prevId = "SELECT ID FROM tblPCCostItem where id = (SELECT PrevID FROM tblPCCostItem WHERE ID = '$ID')";
        $DBT1_prevId = mysqli_query($insightDBConn, $SQL_prevId);
        $DBTrow_prevId = mysqli_fetch_row($DBT1_prevId);
        $prev_id = $DBTrow_prevId[0];
        if ($prev_id <> '') {
            $sql_special_2 = "SELECT MAX(A.DateTo) FROM tblPCReceipts A, tblISMatchReceipt B WHERE A.ID = B.ReceiptID AND A.CostItemID = $prev_id AND B.MatchQty > 0";
            $DBT1_last_2 = mysqli_query($insightDBConn, $sql_special_2);
            $DBTrow_last_2 = mysqli_fetch_row($DBT1_last_2);
            $max_date_to = $DBTrow_last_2[0];
            $recvStartDate = $ci_start_date;
            if ($max_date_to != null && $max_date_to != '0000-00-00' && $max_date_to >= $ci_start_date) {
                $recvStartDate = date('Y-m-d', strtotime('+1 day', strtotime($max_date_to)));
                $ci_start_date_year = round(str_replace('”', '', date('”y”', strtotime($ci_start_date))), 0);
                $ci_start_date_month = round(str_replace('”', '', date('”m”', strtotime($ci_start_date))), 0);
                $ci_start_date_day = round(str_replace('”', '', date('”d”', strtotime($ci_start_date))), 0);
                $recvStartDate_year = round(str_replace('”', '', date('”y”', strtotime($recvStartDate))), 0);
                $recvStartDate_month = round(str_replace('”', '', date('”m”', strtotime($recvStartDate))), 0);
                $recvStartDate_day = round(str_replace('”', '', date('”d”', strtotime($recvStartDate))), 0);
                $qty_diff = monthDiff($ci_start_date_year, $ci_start_date_month, $ci_start_date_day, $recvStartDate_year, $recvStartDate_month, $recvStartDate_day);
            }
            $recvEndDate = $ci_end_date;
            if ($max_date_to != null && $max_date_to != '0000-00-00' && $max_date_to >= $ci_end_date)
                $recvEndDate = date('Y-m-d', strtotime('+1 day', strtotime($max_date_to)));
        }
    }


    $sql = "update tblPCCostItem set ReadyDate = '$service_handover_date', StartDate = '$vendor_start_billing_date',
	EndDate =  '$vendor_stop_billing_date',  VendorDocNum = '".escape($vendor_order_ref_no)."', 
	recvStartDate = '$recvStartDate', recvEndDate = '$recvEndDate', 
	VendorCircuitID = '".escape($vendor_circuit_id)."', FirstReceiveQty = 1, FirstReceiveDate = '$receipt_date',  TotalReceiveQty = '', ItemStatus = 'Active', PCCWGServiceID = '".escape($PCCWGServiceID)."', Make = '', PartNum = '', ModelNum = '', SerialNum = '', PrevID_TermDate = '$actual_term_date_old_costitem'  where ID = '$ID'";
    mysqli_query($insightDBConn, $sql);

    $SQL_vv = "select BillingPeriod, Quantity, Startdate, EndDate from tblPCCostItem where tblPCCostItem.ID = '$ID' ";
    $DBT1 = mysqli_query($insightDBConn, $SQL_vv);
    $DBTrow = mysqli_fetch_row($DBT1);
    $billing_type = $DBTrow[0];
    $quantity = $DBTrow[1];

    $billing_type = $billing_type + 1;

    if ($ActionType == 'RENEW') {
        $start_date = $recvStartDate;
        $end_date = $recvEndDate;
        $quantity = $quantity - $qty_diff;
    } else {
        $start_date = $vendor_start_billing_date;
        $end_date = $vendor_stop_billing_date;
    }

    $start_year = str_replace('”', '', date('”y”', strtotime($start_date)));
    $start_month = str_replace('”', '', date('”m”', strtotime($start_date)));
    $start_day = str_replace('”', '', date('”d”', strtotime($start_date)));

    $end_start_year = str_replace('”', '', date('”y”', strtotime($end_date)));
    $end_start_month = str_replace('”', '', date('”m”', strtotime($end_date)));

    $factor = lastDay($start_month, $start_year);

    $qty_receipt_first = ((($factor - $start_day) + 1) / $factor);

    $total_quantity_month = 0;
    $total_billing_type = 0;
    $total_quantity_received = 0;

    while ($start_year <= $end_start_year) {

        if ($start_month == $end_start_month && $start_year == $end_start_year) {
            if ($billing_type - $total_billing_type >= 1)
                $confirmflag = 1;
            else
                $confirmflag = 0;
            $a = "20" . $start_year . "-" . $start_month . "-1";
            $b = number_format($quantity - $total_quantity_month, 4);
            if (QuantityChecking($ID, $b, $a, $end_date)) {
                $insert_sql = "insert into tblPCReceipts (CostItemID, ReceiveDate, ReceiveQty, ConfirmDate, ConfirmFlag, HandshakeFlag, CreateDate, CreateUser, Datefrom, DateTo) values('$ID', '$a', '$b', '$now', '$confirmflag', '0', '$now', '$user', '$a', '$end_date')";
                $total_quantity_received += $b;
                mysqli_query($insightDBConn, $insert_sql);
            }
            break;
        } else {
            if (strlen($start_year) == 1)
                $start_year = "0" . $start_year;
            if ($start_month == str_replace('”', '', date('”m”',strtotime($start_date))) && $start_year == str_replace('”', '', date('”y”',strtotime($start_date)))) {
                $a = "20" . $start_year . "-" . $start_month . "-" . lastDay($start_month, $start_year);
                $b = number_format($qty_receipt_first, 4);
                if (QuantityChecking($ID, $b, $start_date, $a)) {
                    $insert_sql = "insert into tblPCReceipts (CostItemID, ReceiveDate, ReceiveQty, ConfirmDate, ConfirmFlag, HandshakeFlag, CreateDate, CreateUser, Datefrom, DateTo) values('$ID', '$receipt_date', '$b', '$now', '1', '0', '$now', '$user', '$start_date', '$a')";
                    mysqli_query($insightDBConn, $insert_sql);
                    $total_quantity_received += $b;
                }
                $month_quantity = $qty_receipt_first;
                $confirmflag = 1;
            }
		else {
                if ($quantity - $total_quantity_month >= 1)
                    $month_quantity = 1;
                else if ($quantity - $total_quantity_month < 1 && $quantity - $total_quantity_month >= 0)
                    $month_quantity = $quantity - $total_quantity_month;
                else
                    $month_quantity = 0;
                if ($billing_type - $total_billing_type >= 1)
                    $confirmflag = 1;
                else
                    $confirmflag = 0;
                $a = "20" . $start_year . "-" . $start_month . "-1";
                $b = "20" . $start_year . "-" . $start_month . "-" . lastDay($start_month, $start_year);
                if (QuantityChecking($ID, $month_quantity, $a, $b)) {
                    $insert_sql = "insert into tblPCReceipts (CostItemID, ReceiveDate, ReceiveQty, ConfirmDate, ConfirmFlag, HandshakeFlag, CreateDate, CreateUser, Datefrom, DateTo) values('$ID', '$a', '$month_quantity', '$now', '$confirmflag;', '0', '$now', '$user', '$a', '$b')";
                    mysqli_query($insightDBConn, $insert_sql);
                    $total_quantity_received += $month_quantity;
                }
            }
	}
        if ($start_month == '12') {
            $start_month = '1';
            $start_year = $start_year + 1;
        } else
            $start_month = $start_month + 1;
        $total_quantity_month = $total_quantity_month + $month_quantity;
        $total_billing_type = $total_billing_type + $confirmflag;
    }

    $SQL_co = "SELECT ID FROM tblPCCostItem where id = (SELECT PrevID FROM tblPCCostItem WHERE ID = '$ID')";
    $DBT1_id = mysqli_query($insightDBConn, $SQL_co);
    $DBTrow_id = mysqli_fetch_row($DBT1_id);
    $previous_id = $DBTrow_id[0];

    $logger->info("update cost item total receive quantity");
    $sql = "update tblPCCostItem set TotalReceiveQty = $total_quantity_received where ID = '$ID'";
    mysqli_query($insightDBConn, $sql);

    if ($previous_id <> '') {
        $SQL_co = "SELECT OrderType FROM tblPCReqDetail where id = (SELECT ReqdetailID FROM tblPCCostItem WHERE ID = '$ID')";
        $DBT1_order = mysqli_query($insightDBConn, $SQL_co);
        $DBTrow_order = mysqli_fetch_row($DBT1_order);
        $OrderType = $DBTrow_order[0];

        $StartDate = $actual_term_date_old_costitem;

        $SQL_co = "select Description from tblGenericCode where CodeValue = '$OrderType' and CodeType = 'CIStatus' and CodeCat = 'PROldItem' and   ActiveFlag = '1'";
        $DBT1_order = mysqli_query($insightDBConn, $SQL_co);
        $DBTrow_order = mysqli_fetch_row($DBT1_order);
        $Old_costitem_desc = $DBTrow_order[0];

        $SQL_update = "update tblPCCostItem set ItemStatus ='$Old_costitem_desc', TermDate = '$actual_term_date_old_costitem' where id =  '$previous_id'";
        mysqli_query($insightDBConn, $SQL_update);

        $new_term_date = date('Y-m-d', strtotime('-1 day', strtotime($StartDate)));
        $SQL_co = "select ID from tblPCReceipts where CostItemID = '$previous_id' and DateFrom <= '$new_term_date' and DateTo >= '$new_term_date' and ConfirmFlag <> '1'";

        $DBT1_VV = mysqli_query($insightDBConn, $SQL_co);
        $DBTrow_VV = mysqli_fetch_row($DBT1_VV);
        $exceed_billing_ID_within = $DBTrow_VV[0] ?? '';

        $SQL_co = "select ID from tblPCReceipts where CostItemID = '$previous_id' and DateFrom <= '$new_term_date' and DateTo >= '$new_term_date' ";
        $DBT1_GG = mysqli_query($insightDBConn, $SQL_co);
        $DBTrow_GG = mysqli_fetch_row($DBT1_GG);
        $exceed_billing_ID_general = $DBTrow_GG[0] ?? '';

        if ($exceed_billing_ID_general <> '' && $exceed_billing_ID_within <> '') {
            $SQL_co = "delete from tblPCReceipts where CostItemID = '$previous_id' and  ID > '$exceed_billing_ID_within' and ConfirmFlag <> '1'";
            mysqli_query($insightDBConn, $SQL_co);
        }
    }//1
}//end function

