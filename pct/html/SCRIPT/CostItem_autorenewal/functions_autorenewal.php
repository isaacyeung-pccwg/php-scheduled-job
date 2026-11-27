<?php

// session_start();


function autorenewal_spid($CodeValue, $Description, $Action_type, &$successMap, &$errorMap)
{
  global $insightDBConn;
//GROUP BY COSTTYPE & SPID (for direct cost)

  //Get save from Generic Code table
  $SQL_pr = "SELECT Description FROM tblGenericCode WHERE CodeType = 'BRStatus' AND CodeCat = 'Status' and Sequence = 1 and ActiveFlag = 1";
  $DBT1_pr = mysqli_query($insightDBConn, $SQL_pr);
  $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
  $save_gdesc = $DBTrow_pr[0];


  //Get submit from Generic Code table currentstep 2
  $SQL_pr = "SELECT Description FROM tblGenericCode WHERE CodeType = 'BRStatus' AND CodeCat = 'Status' and Sequence = 2 and ActiveFlag = 1";
  $DBT1_pr = mysqli_query($insightDBConn, $SQL_pr);
  $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
  $submit_step_2 = $DBTrow_pr[0];


  //Get submit from Generic Code table currentstep 3
  $SQL_pr = "SELECT Description FROM tblGenericCode WHERE CodeType = 'BRStatus' AND CodeCat = 'Status' and Sequence = 3 and ActiveFlag = 1";
  $DBT1_pr = mysqli_query($insightDBConn, $SQL_pr);
  $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
  $submit_step_3 = $DBTrow_pr[0];


  $now = date("Y-m-d H:i:s");


  $time_slot = mktime(0, 0, 0, date("m"), date("d") + $Description, date("Y"));
  $time_slot = date("Y/m/d", $time_slot);
  //echo  $time_slot;

  echo "\nGROUP BY COSTTYPE : <b>$CodeValue </b>& SPID (for direct cost)\n\n\n";

  //$query = " SELECT CostType, SRNum, ID FROM tblPCCostItem where CostType = '$CodeValue' and ItemCode = 'MRC' and ItemStatus = 'Active' and OccupyFlag = 0 and EndDate is not null and EndDate <= '$time_slot'
  //  group by CostType, SRNum, ID order by CostType, SRNum, ID";

  // $query = " SELECT CostType, SRNum, ID FROM tblPCCostItem where CostType = '$CodeValue' and ItemStatus = 'Active' and OccupyFlag = 0 and StartDate is not null and EndDate is not null and EndDate <= '$time_slot'
  //   and ReqDetailID is not null group by CostType, SRNum, ID order by CostType, SRNum, ID";
  $query_head = "SELECT CostType, RFQID, tblPCCostItem.ID FROM tblPCCostItem, tblSale where CostType = '$CodeValue' and ItemStatus = 'Active' and OccupyFlag = 0 
and StartDate is not null and EndDate is not null and EndDate <= '$time_slot'
	  and ReqDetailID is not null and tblPCCostItem.SRNum = tblSale.ID AND RFQID > 0 and StartDate >= '1900-01-01' and EndDate >= '1900-01-01' 
			 and  ReqDetailID > 0 group by CostType, RFQID, ID order by CostType, SRNum, tblPCCostItem.ID"; //TODO

  echo $query_head . "\n\n";

  $result = mysqli_query($insightDBConn, $query_head);


  $prop_counter = 1;


  $CostType_counter = '';
  $SRNum_counter = '';
  $line_counter = 0;
  $error_counter = 0;

  $CostItem_total_amount = 0;

  $VendorAttr_counter = 0;
  $check_AttributeType_counter = 0;

  //22
  for ($t = 1; $t <= mysqli_num_rows($result); $t++) {
    $DBTrow = mysqli_fetch_row($result);


    $CostType = $DBTrow[0];
    $SRNum = $DBTrow[1];
    $ID = $DBTrow[2];


    $sql_spid = "Select GLCode, VendorCode, CostType, CostCat, CostSubcat, Nomenclate, SRNum, AendAddr, BendAddr,
		             Currency, UOM, UnitCost, Quantity, StartDate, EndDate, SignedCo, ReqDetailID, RequestUser, USDAmount, ProjectNum, Description, CCC, SignedCo, UniversalServiceNumber from tblPCCostItem where ID = '$ID'";
    $DBT1_spid = mysqli_query($insightDBConn, $sql_spid);
    $DBTrow_spid = mysqli_fetch_row($DBT1_spid);
    $CI_GLCode = $DBTrow_spid[0];
    $CI_VendorCode = $DBTrow_spid[1];
    $CI_CostType = $DBTrow_spid[2];
    $CI_CostCat = $DBTrow_spid[3];
    $CI_CostSubcat = $DBTrow_spid[4];
    $CI_Nomenclate = $DBTrow_spid[5];
    $CI_SRNum = $DBTrow_spid[6];
    $CI_AendAddr = $DBTrow_spid[7];
    $CI_BendAddr = $DBTrow_spid[8];
    $CI_Currency = $DBTrow_spid[9];
    $CI_UOM = $DBTrow_spid[10];
    $CI_UnitCost = $DBTrow_spid[11];
    $CI_Quantity = $DBTrow_spid[12];
    $CI_StartDate = $DBTrow_spid[13];
    $CI_EndDate = $DBTrow_spid[14];
    $CI_SignedCo = $DBTrow_spid[15];
    $CI_ReqDetailID = $DBTrow_spid[16];
    $CI_RequestUser = $DBTrow_spid[17];
    $CI_USDAmount = $DBTrow_spid[18];
    $CI_ProjectNum = $DBTrow_spid ? $DBTrow_spid[19]: null;
    $CI_Description = $DBTrow_spid ? $DBTrow_spid[20]: null;
    $CI_CCC = $DBTrow_spid ? $DBTrow_spid[21]: null;
    $CI_SignedCo = $DBTrow_spid[22];
    $CI_USN = $DBTrow_spid[23];

    //GET PR NO
    $SQL_pr = "select ReqID, LineNum from tblPCReqDetail where ID = '$CI_ReqDetailID' ";
    $DBT1_pr = mysqli_query($insightDBConn, $SQL_pr);
    $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
    $ReqID = $DBTrow_pr ? $DBTrow_pr[0]: null;
    $LineNum = $DBTrow_pr ? $DBTrow_pr[1]: null;

    $sql_pr = "select ActionUser from tblPCActFlow where LevelInd = 'PRReq' and ReferenceID = '$ReqID' and Sequence = 1 and Role = 'Requester'";
    $DBT1_pr = mysqli_query($insightDBConn, $sql_pr);
    $DBTrow_pr = mysqli_fetch_row($DBT1_pr) ?? [];
    $pr_requester = $DBTrow_pr[0] ?? "";


    //echo "\n PR ID ".$ReqID." PR Requester ".$pr_requester."\n";

    //new start date
    $StartDate_day = str_replace('�', '', date('�j�', strtotime($CI_EndDate)));
    $StartDate_month = str_replace('�', '', date('�m�', strtotime($CI_EndDate)));
    $StartDate_year = str_replace('�', '', date('�Y�', strtotime($CI_EndDate)));

    $new_contract_start_date = mktime(0, 0, 0, $StartDate_month, $StartDate_day + 1, $StartDate_year);
    $new_contract_start_date = date("Y/m/d", $new_contract_start_date);

    //new end date

    $EndDate_day = str_replace('�', '', date('�j�', strtotime($new_contract_start_date)));
    $EndDate_month = str_replace('�', '', date('�m�', strtotime($new_contract_start_date)));
    $EndDate_year = str_replace('�', '', date('�Y�', strtotime($new_contract_start_date)));

    // $add_month = $CI_Quantity + $EndDate_month;

    //$new_contract_end_date = mktime(0,0,0, $EndDate_month + $CI_Quantity, $EndDate_day-1, $EndDate_year);
    $new_contract_end_date = mktime(0, 0, 0, $EndDate_month + 12, $EndDate_day - 1, $EndDate_year);

    $new_contract_end_date = date("Y/m/d", $new_contract_end_date);


    //$sql_spid = "Select RFQID from tblSale where ID = '$SRNum'";
    // $DBT1_spid = mysqli_query($sql_spid);
    // $DBTrow_spid = mysqli_fetch_row($DBT1_spid);
    $CI_sql_spid = $SRNum;


    $sql_spid = "Select count(*) from tblBRBudgetLine where PrevCostItemID = '$ID'";
    $DBT1_spid = mysqli_query($insightDBConn, $sql_spid);
    $DBTrow_spid = mysqli_fetch_row($DBT1_spid);
    $count_Budget_CI = $DBTrow_spid[0];

    //check AttributeType
    $check_AttributeType = '';
    $sql_vendor = "SELECT AttributeValue from tblVendorAttr where VendorID IN (select ID from tblVendor where EpicorCode = '$CI_VendorCode') and AttributeType = 'Auto-BR'";
//    echo $sql_vendor . "\n";
    $DBT1_vendor = mysqli_query($insightDBConn, $sql_vendor);
    $DBTrow_vendor = mysqli_fetch_row($DBT1_vendor);
    $AttributeValue = $DBTrow_vendor ? $DBTrow_vendor[0]: null;

    if ($AttributeValue == '00' || $AttributeValue == '01') {
      $check_AttributeType = 'yes';

      $check_AttributeType_counter = $check_AttributeType_counter + 1;

      if ($AttributeValue == '00') {
        $VendorAttr_counter = $VendorAttr_counter + 1;
      }

    } else {

      $errorMap[$CI_RequestUser] [] = [$ID, 'Vendor is inactive'];

    }


    //check UOM
    $check_UOM = '';
    $sql_uom = "SELECT ID FROM tblGenericCode WHERE CodeType = 'MRCUOM' and CodeValue = '$CI_UOM'";
    //echo $sql_vendor."\n";

    $DBT1_uom = mysqli_query($insightDBConn, $sql_uom);
    $DBTrow_uom = mysqli_fetch_row($DBT1_uom);
    $UOM_ID = ($DBTrow_uom && isset($DBTrow_uom[0])) ? $DBTrow_uom[0] : null;

    if ($UOM_ID != '') {
      $check_UOM = 'yes!';
    } else {

      $errorMap[$CI_RequestUser] = $errorMap[$CI_RequestUser] ?? [];
      $errorMap[$CI_RequestUser][] = [$ID, 'Wrong type of UOM'];

    }


    //SR Status
    $check_SR_STATUS = '';
    $SQL_SR_STATUS = "select StatusName from tblSaleStatus where ID = (select saleStatusID from tblSale where ID = '$CI_SRNum') ";
    $DBT1_status = mysqli_query($insightDBConn, $SQL_SR_STATUS);
    $DBTrow_status = mysqli_fetch_row($DBT1_status);
    $StatusName = $DBTrow_status[0];

    if ($StatusName == 'Operation') {
      $check_SR_STATUS = 'yes';
    } else {
      $errorMap[$CI_RequestUser] [] = [$ID, 'SR status not in operation'];
    }


    //check AttributeType

    if ($CI_sql_spid > 0) {
      echo "\n" . $CI_sql_spid . " " . $CI_CostType . " " . $sql_vendor . " " . $ID . " " . $CI_VendorCode . " " . $check_AttributeType . " " . $CI_UOM . " " . $check_UOM . "\n";
    }

    // echo   $count_Budget_CI." ".$sql_spid."\n";
    //11
    //if ($CI_sql_spid != '' and $CI_sql_spid != '0' && $CI_CostType == 'COSD' && $CI_sql_spid == '10335') {
    //if ($CI_sql_spid != '' and $CI_sql_spid != '0' && $CI_CostType == 'COSD' && $count_Budget_CI == 0) {
    if ($CI_sql_spid != '' and $CI_sql_spid != '0' && $count_Budget_CI == 0 && $check_AttributeType == 'yes' && $check_UOM == 'yes!' && $check_SR_STATUS == 'yes') {

      if ($SRNum_counter != $SRNum && $SRNum_counter != '') {
        $line_counter = 0;
        $CostItem_total_amount = 0;
      }

      if ($line_counter == 0) {

        $sql_main = "select max(ID)  from tblBRBudget ";
        // echo $sql_main."\n" ;

        $DBT1_3 = mysqli_query($insightDBConn, $sql_main);
        $DBTrow_3 = mysqli_fetch_row($DBT1_3);
        $tblBudget_max_id = $DBTrow_3[0];

        $tblBudget_max_id = $tblBudget_max_id + 1;

        //$insert_Budget_header = "INSERT INTO tblBRBudget (ID, CurrentStep, BRStatus, CreateUser,  CreateDate, SalesProjectID)
        // values ('$tblBudget_max_id', '1', 'Saved',  'Insight created', '$now', '$CI_sql_spid') ";

        $insert_Budget_header = "INSERT INTO tblBRBudget (CurrentStep, BRStatus, CreateUser,  CreateDate, SalesProjectID, Description, ImpactDesc, Justification, LastUpdUser, LastUpdDate)
            values ('1', '$save_gdesc',  'insight', '$now', '$CI_sql_spid', 'Auto-renewal of expired recurring costs', 'Cannot provision customer orders', 'Cost of sales for provisioning', 'insight', '$now') ";

        if (mysqli_query($insightDBConn, $insert_Budget_header)) {

          echo "\n\n " . $ReqID . "  " . $insert_Budget_header . "\n\n";
        } else {
          echo "error in inserting tblBudget header " . $insert_Budget_header;

        }

        $new_insert_budgetheader_id = mysqli_insert_id($insightDBConn);


        //echo "\n 22".$Action_type."\n";


        //echo "\n\n".$sql_insert_actionflow."\n\n";


        $sql_SignedBDM = "Select SignedBDM from tblSale where ID = '$CI_SRNum'";
        echo "\n" . $sql_SignedBDM;
        $DBT1_SignedBDM = mysqli_query($insightDBConn, $sql_SignedBDM);
        $DBTrow_SignedBDM = mysqli_fetch_row($DBT1_SignedBDM);
        $SignedBDM = $DBTrow_SignedBDM[0];


        $sql_qq = "select h.LoginName from tblStaffGps h, tblReportingLevel r, tblGenericCode g
               where r.LoginName = '$SignedBDM'
               and g.CodeType = 'CIRenew' and g.CodeCat = 'Region' and g.CodeValue = r.StaffRegionID
               and h.GroupID = 'BUH' and h.Region = g.Description";


        echo "\nx2-$sql_qq";
        $DBT1_pr = mysqli_query($insightDBConn, $sql_qq);
        $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
        $Supervisor = $DBTrow_pr[0];

        // supervisor('karenm','','BUH');
//$supervisor_string=substr($supervisor_string,1);

//echo "\n supervisor ".$supervisor_string;

        // $Supervisor = $supervisor_string;

        //autosubmit
        if ($new_insert_budgetheader_id != '') {
          if ($Action_type == 'AutoGen' || $Action_type == 'AutoSubmit') {

            $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName, Filter1) 
			VALUES ('BR', '$new_insert_budgetheader_id', '1', 'Requester', '$pr_requester', '$save_gdesc', 'BRR')";

            if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

              echo "\n\n" . $sql_insert_actionflow . "\n\n";
            } else {
              echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

            }

            //step 11 & 19

            $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName) 
			VALUES ('BR', '$new_insert_budgetheader_id', '11', '', '', '')";

            if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

              echo "\n\n" . $sql_insert_actionflow . "\n\n";
            } else {
              echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

            }

            $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName) 
			VALUES ('BR', '$new_insert_budgetheader_id', '19', '', '', '')";

            if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

              echo "\n\n" . $sql_insert_actionflow . "\n\n";
            } else {
              echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

            }

            //step 11 & 19


            //add signedBDM as admin approver
            if ($Supervisor != '') {
              $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName, Filter1) 
			VALUES ('BR', '$new_insert_budgetheader_id', '2', 'Approver', '$Supervisor', 'NO', 'BRA')";

              if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

                echo "\n\n" . $sql_insert_actionflow . "\n\n";
              } else {
                echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

              }
            }

            //Auto-Gen  Event Log

            $eventSql = "INSERT INTO tblPCEventLog SET LevelInd='BR', ReferenceID='" . $new_insert_budgetheader_id . "', " .
                "LogDate='" . date('Y-m-d H:i:s') . "', LogUser='insight', DocType='STATUS', " .
                "Action='Auto-Gen', Description='Auto-Gen' ";
            mysqli_query($insightDBConn, $eventSql);


            //add signedBDM as admin approver
          }

          echo "\nFF " . $Action_type . " " . $CostItem_total_amount . " " . $check_AttributeType_counter . " " . $VendorAttr_counter;

          //exchange rate
          //$query_us = mysqli_query("SELECT Rate FROM tblExchange WHERE CurrencyFrom = '$CI_Currency' AND CurrencyTo = 'USD'");
          // $us_exchange_rate = mysqli_result($query_us, 0);

          //$CostItem_total_amount = $CostItem_total_amount + ($CI_UnitCost * $CI_Quantity * $us_exchange_rate);
          // echo "\n".$CostItem_total_amount." ".$ID;

          if ($Action_type == 'AutoSubmit' && $CostItem_total_amount <= 100000 && $check_AttributeType_counter == $VendorAttr_counter) {


            //Auto-Submit  Event Log

            $eventSql = "INSERT INTO tblPCEventLog SET LevelInd='BR', ReferenceID='" . $new_insert_budgetheader_id . "', " .
                "LogDate='" . date('Y-m-d H:i:s') . "', LogUser='insight', DocType='STATUS', " .
                "Action='Auto-Submit', Description='Auto-Submit' ";
            mysqli_query($insightDBConn, $eventSql);

            $count_admin_approver = find_admin_approver($CodeValue, $new_insert_budgetheader_id);
            $exp_approver = find_exp_approver($CodeValue, $new_insert_budgetheader_id);

            echo "\ncount admin approver " . $count_admin_approver;

            //count currentstep
            //$sql_SignedBDM = "select min(Sequence) from tblPCActFlow where LevelInd = 'BR' and ReferenceID = '$new_insert_budgetheader_id' and Sequence > 1";
            //echo "\n".$sql_SignedBDM;
            //  $DBT1_SignedBDM = mysqli_query($sql_SignedBDM);
            // $DBTrow_SignedBDM = mysqli_fetch_row($DBT1_SignedBDM);
            $count_currentstep = $DBTrow_SignedBDM[0];
            //
            if ($count_admin_approver != 0) {
              $update_budget_status_sql = "Update tblBRBudget set CurrentStep = 2, BRStatus = '$submit_step_2', ProjectSponsor = '$exp_approver', ProjectManager = '$pr_requester', ProjectInitiator = '$pr_requester' where ID = '$new_insert_budgetheader_id'";

              if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

                echo "\n\n" . $update_budget_status_sql . "\n\n";
              } else {
                echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

              }

            } else {
              $update_budget_status_sql = "Update tblBRBudget set CurrentStep = 3, BRStatus = '$submit_step_3', ProjectSponsor = '$exp_approver',  ProjectManager = '$pr_requester', ProjectInitiator = '$pr_requester' where ID = '$new_insert_budgetheader_id'";

              if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

                echo "\n\n" . $update_budget_status_sql . "\n\n";
              } else {
                echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

              }
            }

          }

        }
        //autosubmit


        //
        $successMap[$pr_requester] [] = [$new_insert_budgetheader_id, $CodeValue];


      }


      $SRNum_counter = $SRNum;
      $CostType_counter = $CostType;
      $ID_counter = $ID;
      $CI_sql_spid_counter = $CI_sql_spid;


      $sql_spid = "Select count(*) from tblBRBudgetLine where PrevCostItemID = '$ID'";
      $DBT1_spid = mysqli_query($insightDBConn, $sql_spid);
      $DBTrow_spid = mysqli_fetch_row($DBT1_spid);
      $count_Budget_CI = $DBTrow_spid[0];


      //00
      if ($count_Budget_CI == '0') {
        //echo $ID." ".$CostType." srnum : ".$SRNum." spid : ".$CI_sql_spid." Project Num : ".$ProjectNum."  count Cost Item".$count_Budget_CI;
        //echo "\n";

        //Budget Type
//		 $sql_hh = "SELECT lpad(CoCode, 3, '0') FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID WHERE ID ='$CI_SignedCo'";
//		 $query = mysqli_query($insightDBConn, $sql_hh);
        //echo $sql_hh;
//	$EPI_DB_NAME = "BTN".mysqli_result($query, 0);

        //echo $ID."  ".$EPI_HOSTNAME." ".$EPI_USERNAME." vv".$EPI_PASSWORD." ".$EPI_DB_NAME."\n";
//          $epicorConn = connectEpicor($CI_SignedCo);
//
//
//          $query = sqlsrv_query($epicorConn, "select account_code from glchart where inactive_flag = 0 AND account_code = '$CI_GLCode'");
//          $value = sqlsrv_fetch_array($query);
//          $value = $value['account_code'] == $glac ? "true" : "false";
//          $query2 = sqlsrv_query("SELECT account_type from glchart WHERE inactive_flag = 0 AND account_code='" . str_replace("-", "", $CI_GLCode) . "'");
//          $value2 = sqlsrv_fetch_array($query2);
//          $type = $value2['account_type'] == 150 ? "true" : "false";
        //echo '{ "correct": '.$value.', "type": '.$type.' }';
//          sqlsrv_close($epicorConn);

        //if ($type == 'true') {
        //$CI_BudgetType = 'Capex';
        //} else {
        $CI_BudgetType = 'Opex';
        //}
        //Budget Type


        $line_counter = $line_counter + 1;


        if ($CI_UOM == 'MM') {
          $CI_Quantity = 12;
        }
        if ($CI_UOM == '3M') {
          $CI_Quantity = 4;
        }
        if ($CI_UOM == 'YR') {
          $CI_Quantity = 1;
        }

        //exchange rate
        $query_us = mysqli_query($insightDBConn, "SELECT Rate FROM tblExchange WHERE CurrencyFrom = '$CI_Currency' AND CurrencyTo = 'USD'");
        $us_exchange_rate = mysqli_result($query_us, 0);

        $CI_Description = str_replace("'", "''", $CI_Description);

        $insert_Budget_line = "INSERT INTO tblBRBudgetLine (BRID, BudgetType, VendorCode, CostType, CostCat, CostSubcat, Nomenclate, SRNum, UniversalServiceNumber, 
   FromAddress1, ToAddress1, Currency, UOM, UnitCost, Quantity, CreateUser,  CreateDate, PrevCostItemID, LineNum, ContractPeriod, ContractStart, ContractEnd, LastUpdUser, LastUpdDate, Description, CCC, SignedCo, ExRate_USD, OrderType)
 values ('$new_insert_budgetheader_id', '$CI_BudgetType', '$CI_VendorCode', '$CI_CostType', '$CI_CostCat', '$CI_CostSubcat', '$CI_Nomenclate', '$CI_SRNum', '$CI_USN',
    '$CI_AendAddr', '$CI_BendAddr', '$CI_Currency', '$CI_UOM', '$CI_UnitCost', '1', 'insight', '$now', '$ID', 
	'$line_counter' ,'$CI_Quantity', '$new_contract_start_date', '$new_contract_end_date', 'insight', '$now', '$CI_Description', '$CI_CCC', '$CI_SignedCo', '$us_exchange_rate', 'RENEW') ";


        //mysqli_query($insert_Budget_line);

        // $cost_item[$line_counter] = $ID;

        //echo $cost_item[$line_counter]." ".$insert_Budget_line."\n";

        if (mysqli_query($insightDBConn, $insert_Budget_line)) {

          echo $line_counter . " " . $CI_sql_spid . " " . $insert_Budget_line . "\n\n";
        } else {
          echo "error in insert tblBudget Line  " . $insert_Budget_line;
          //$error_counter = $error_counter + 1;
        }

        $CostItem_total_amount = $CostItem_total_amount + ($CI_UnitCost * $CI_Quantity * $us_exchange_rate);
        echo "\n" . $CostItem_total_amount . " " . $ID;
        //00
      } else {
        $errorMap[$CI_RequestUser] [] = [$ID, 'Cost Item occupied by BR'];


      }


      //
//$update_budget_status_sql = "Update tblBRBudget set RequestedOpEx = '$CostItem_total_amount', ApprovedCapEx = 0, AllocatedCapEx = 0, ApprovedOpEx = '$CostItem_total_amount', AllocatedOpEx = 0 where ID = '$new_insert_budgetheader_id'";

      if ($CostItem_total_amount > 100000) {

        $update_budget_status_sql = "Update tblBRBudget set CurrentStep = 1, BRStatus = '$save_gdesc', RequestedOpEx = '$CostItem_total_amount', ApprovedCapEx = 0, 
AllocatedCapEx = 0, ApprovedOpEx = '$CostItem_total_amount', AllocatedOpEx = 0 where ID = '$new_insert_budgetheader_id'";

      } else {

        $update_budget_status_sql = "Update tblBRBudget set RequestedOpEx = '$CostItem_total_amount', ApprovedCapEx = 0, 
AllocatedCapEx = 0, ApprovedOpEx = '$CostItem_total_amount', AllocatedOpEx = 0 where ID = '$new_insert_budgetheader_id'";


      }


      if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

        echo "\n\n" . $update_budget_status_sql . "\n\n";
      } else {
        echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

      }
      //

      $update_budget_status_sql = "Update tblPCActFlow set Amount2 = '$CostItem_total_amount' where ReferenceID = '$new_insert_budgetheader_id'
                             and LevelInd = 'BR' and Sequence = 3 and Filter1 = 'BRA2'";

      if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

        echo "\n\n" . $update_budget_status_sql . "\n\n";
      } else {
        echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

      }

      //
      $sql_SignedBDM = "SELECT ID FROM tblPCActFlow 
                             where ReferenceID = '$new_insert_budgetheader_id' and LevelInd = 'BR' and 
                             Sequence = 2 and Filter1 = 'BRA'";
      //echo "\n".$sql_SignedBDM;
      $DBT1_SignedBDM = mysqli_query($insightDBConn, $sql_SignedBDM);
      $DBTrow_SignedBDM = mysqli_fetch_row($DBT1_SignedBDM);
      $admin_approver_id = $DBTrow_SignedBDM[0];

      $update_budget_status_sql = "update tblPCActFlow set Amount2 = '$CostItem_total_amount' WHERE ID = '$admin_approver_id'";

      if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

        echo "\n\n" . $update_budget_status_sql . "\n\n";
      } else {
        echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

      }

//


      $SPID = unformatCode($CI_sql_spid);
      $query_spid = "SELECT c.CustomerName, r.CustomerName as RFQCustomerName FROM tblRFQ_Project AS r
                                                  LEFT JOIN tblCustomer AS c ON r.CustomerID = c.ID WHERE r.ID = '$SPID' LIMIT 1";
      echo "\n" . $query_spid;
      $result_spid = getQueryResult($query_spid);
      if (isset($result_spid[0])) {
        if ($result_spid[0]["CustomerName"] != "") {
          $projectname = trim($result_spid[0]["CustomerName"]);
        } else {
          $projectname = trim($result_spid[0]["RFQCustomerName"]);
        }
      } else {
        $projectname = "";
      }


      $SQL_co = "select ContractStart  from tblBRBudgetLine where BRID = '$new_insert_budgetheader_id' order by ID asc ";
      $DBT1_coname = mysqli_query($insightDBConn, $SQL_co);
      $DBTrow_max_bpmt = mysqli_fetch_row($DBT1_coname);
      $ContractStart = $DBTrow_max_bpmt[0];


      $update_budget_status_sql = "Update tblBRBudget set ProjectTargetRFS = '$ContractStart', ProjectName = '$projectname' where ID = '$new_insert_budgetheader_id'";

      if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

        echo "\n\n" . $update_budget_status_sql . "\n\n";
      } else {
        echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

      }


    }//11


  }//22

  //echo "\n cc ".$CostItem_total_amount;


  //GROUP BY COSTTYPE & SPID (for direct cost)


}


function autorenewal_projectnum($CodeValue, $Description, $Action_type, &$successMap, &$errorMap)
{
  global $insightDBConn;

  $now = date("Y-m-d H:i:s");

//Get save from Generic Code table
  $SQL_pr = "SELECT Description FROM tblGenericCode WHERE CodeType = 'BRStatus' AND CodeCat = 'Status' and Sequence = 1 and ActiveFlag = 1";
  $DBT1_pr = mysqli_query($insightDBConn, $SQL_pr);
  $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
  $save_gdesc = $DBTrow_pr[0];


  //Get submit from Generic Code table currentstep 2
  $SQL_pr = "SELECT Description FROM tblGenericCode WHERE CodeType = 'BRStatus' AND CodeCat = 'Status' and Sequence = 2 and ActiveFlag = 1";
  $DBT1_pr = mysqli_query($insightDBConn, $SQL_pr);
  $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
  $submit_step_2 = $DBTrow_pr[0];


  //Get submit from Generic Code table currentstep 3
  $SQL_pr = "SELECT Description FROM tblGenericCode WHERE CodeType = 'BRStatus' AND CodeCat = 'Status' and Sequence = 3 and ActiveFlag = 1";
  $DBT1_pr = mysqli_query($insightDBConn, $SQL_pr);
  $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
  $submit_step_3 = $DBTrow_pr[0];


  $time_slot = mktime(0, 0, 0, date("m"), date("d") + $Description, date("Y"));
  $time_slot = date("Y/m/d", $time_slot);
  //echo  $time_slot;

  echo "\n\n\nGROUP BY PR ( for other costs) <b>$CodeValue</b>\n\n\n";

  //$query = "SELECT ProjectNum, ID, CostType FROM tblPCCostItem where CostType not like 'COS%' and ItemCode = 'MRC' and ItemStatus = 'Active'
//and OccupyFlag = 0 and EndDate is not null and EndDate <= '$time_slot' and (ProjectNum = '1122' || ProjectNum = '12') group by ProjectNum, ID, CostType order by ProjectNum, ID, CostType";

// $query = "SELECT ProjectNum, ID, CostType FROM tblPCCostItem where CostType = '$CodeValue' and ItemCode = 'MRC' and ItemStatus = 'Active' 
//and OccupyFlag = 0 and EndDate is not null and EndDate <= '$time_slot' and ProjectNum != 'N/A' group by ProjectNum, ID, CostType order by ProjectNum, ID, CostType";

  $query_head = " SELECT tblPCReqDetail.ReqID, tblPCCostItem.ID, tblPCCostItem.CostType FROM tblPCCostItem, tblPCReqDetail where 
 tblPCCostItem.ReqDetailID =  tblPCReqDetail.ID and
 tblPCCostItem.CostType = '$CodeValue' 
 and tblPCCostItem.ItemStatus = 'Active' and tblPCCostItem.OccupyFlag = 0 and tblPCCostItem.StartDate is not null and tblPCCostItem.EndDate is not null and 
 tblPCCostItem.EndDate <= '$time_slot' and ReqDetailID is not null and tblPCCostItem.StartDate >= '1900-01-01' and tblPCCostItem.EndDate >= '1900-01-01' 
 and  ReqDetailID > 0 group by tblPCReqDetail.ReqID, tblPCCostItem.ID, tblPCCostItem.CostType order by tblPCReqDetail.ReqID, tblPCCostItem.ID,
   tblPCCostItem.CostType"; //TODO


//  echo $query_head . "\n\n";

  $result = mysqli_query($insightDBConn, $query_head);


  $prop_counter = 1;


  $CostType_counter = '';
  $PR_counter = '';
  $line_counter = 0;
  $error_counter = 0;
  $return_counter = 1;

  $CostItem_total_amount = 0;

  $VendorAttr_counter = 0;
  $check_AttributeType_counter = 0;
  $CostItem_statement = '';

  //22
  for ($t = 1; $t <= mysqli_num_rows($result); $t++) {
    $DBTrow = mysqli_fetch_row($result);


    $CI_PR = $DBTrow[0];
    $ID = $DBTrow[1];
    $CostType = $DBTrow[2];

    $sql_pr = "select ActionUser from tblPCActFlow where LevelInd = 'PRReq' and ReferenceID = '$CI_PR' and Sequence = 1 and Role = 'Requester'";
    $DBT1_pr = mysqli_query($insightDBConn, $sql_pr);
    $DBTrow_pr = mysqli_fetch_row($DBT1_pr) ?? [];
    $pr_requester = $DBTrow_pr[0] ?? '';

//echo "\n PR Requester  ".$pr_requester."\n";


    $sql_spid = "Select GLCode, VendorCode, CostType, CostCat, CostSubcat, Nomenclate, SRNum, AendAddr, BendAddr,
		             Currency, UOM, UnitCost, Quantity, StartDate, EndDate, ProjectNum, Description, CCC, SignedCo, RequestUser, UniversalServiceNumber from tblPCCostItem where ID = '$ID'";
    $DBT1_spid = mysqli_query($insightDBConn, $sql_spid);
    $DBTrow_spid = mysqli_fetch_row($DBT1_spid);
    $CI_GLCode = $DBTrow_spid[0];
    $CI_VendorCode = $DBTrow_spid[1];
    $CI_CostType = $DBTrow_spid[2];
    $CI_CostCat = $DBTrow_spid[3];
    $CI_CostSubcat = $DBTrow_spid[4];
    $CI_Nomenclate = $DBTrow_spid[5];
    $CI_SRNum = $DBTrow_spid[6];
    $CI_AendAddr = $DBTrow_spid[7];
    $CI_BendAddr = $DBTrow_spid[8];
    $CI_Currency = $DBTrow_spid[9];
    $CI_UOM = $DBTrow_spid[10];
    $CI_UnitCost = $DBTrow_spid[11];
    $CI_Quantity = $DBTrow_spid[12];
    $CI_StartDate = $DBTrow_spid[13];
    $CI_EndDate = $DBTrow_spid[14];
    $CI_ProjectNum = $DBTrow_spid[15];
    $CI_Description = $DBTrow_spid[16];
    $CI_CCC = $DBTrow_spid[17];
    $CI_SignedCo = $DBTrow_spid[18];
    $CI_RequestUser = $DBTrow_spid[19];
    $CI_USN = $DBTrow_spid[20];

    if ($CI_ProjectNum != '') {
      $CI_ProjectNum_special = $CI_ProjectNum;
    }

    //new start date
    $StartDate_day = str_replace('�', '', date('�j�', strtotime($CI_EndDate)));
    $StartDate_month = str_replace('�', '', date('�m�', strtotime($CI_EndDate)));
    $StartDate_year = str_replace('�', '', date('�Y�', strtotime($CI_EndDate)));

    $new_contract_start_date = mktime(0, 0, 0, $StartDate_month, $StartDate_day + 1, $StartDate_year);
    $new_contract_start_date = date("Y/m/d", $new_contract_start_date);

    //new end date

    $EndDate_day = str_replace('�', '', date('�j�', strtotime($new_contract_start_date)));
    $EndDate_month = str_replace('�', '', date('�m�', strtotime($new_contract_start_date)));
    $EndDate_year = str_replace('�', '', date('�Y�', strtotime($new_contract_start_date)));

    // $add_month = $CI_Quantity + $EndDate_month;

    //$new_contract_end_date = mktime(0,0,0, $EndDate_month + $CI_Quantity, $EndDate_day-1, $EndDate_year);
    $new_contract_end_date = mktime(0, 0, 0, $EndDate_month + 12, $EndDate_day - 1, $EndDate_year);

    $new_contract_end_date = date("Y/m/d", $new_contract_end_date);


    //$sql_spid = "Select RFQID from tblSale where ID = '$SRNum'";
    // $DBT1_spid = mysqli_query($sql_spid);
    //$DBTrow_spid = mysqli_fetch_row($DBT1_spid);
    // $CI_sql_spid = $DBTrow_spid[0];

    $sql_spid = "Select count(*) from tblBRBudgetLine where PrevCostItemID = '$ID'";
    $DBT1_spid = mysqli_query($insightDBConn, $sql_spid);
    $DBTrow_spid = mysqli_fetch_row($DBT1_spid);
    $count_Budget_CI = $DBTrow_spid[0];


    //11

    //echo "\n".$CI_ProjectNum."\n";

    //check AttributeType
    $check_AttributeType = '';
    $sql_vendor = "SELECT AttributeValue from tblVendorAttr where VendorID = (select ID from tblVendor where EpicorCode = '$CI_VendorCode') and AttributeType = 'Auto-BR'";
//    echo "\n" . $sql_vendor . "\n";
    $DBT1_vendor = mysqli_query($insightDBConn, $sql_vendor);
    $DBTrow_vendor = mysqli_fetch_row($DBT1_vendor);
    $AttributeValue = $DBTrow_vendor ? $DBTrow_vendor[0] : null;

    if ($AttributeValue == '00' || $AttributeValue == '01') {
      $check_AttributeType = 'yes';
      $check_AttributeType_counter = $check_AttributeType_counter + 1;

      if ($AttributeValue == '00') {
        $VendorAttr_counter = $VendorAttr_counter + 1;
      }

    } else {
      $errorMap[$CI_RequestUser] [] = [$ID, 'Vendor is inactive'];
    }

    //check UOM
    $check_UOM = '';
    $sql_uom = "SELECT ID FROM tblGenericCode WHERE CodeType = 'MRCUOM' and CodeValue = '$CI_UOM'";
    //echo $sql_vendor."\n";

    $DBT1_uom = mysqli_query($insightDBConn, $sql_uom);
    $DBTrow_uom = mysqli_fetch_row($DBT1_uom);
    $UOM_ID = $DBTrow_uom ? $DBTrow_uom[0]: null;

    if ($UOM_ID != '') {
      $check_UOM = 'yes!';
    } else {
      $errorMap[$CI_RequestUser] [] = [$ID, 'Wrong type of UOM'];
    }

    //echo "\n1 ".$CI_PR." 2 ".$count_Budget_CI." 3 ".$check_AttributeType." 4 ".$check_UOM;

    if ($CI_PR != '' && $count_Budget_CI == 0 && $check_AttributeType == 'yes' && $check_UOM == 'yes!') {

      if ($PR_counter != $CI_PR && $PR_counter != '') {
        $line_counter = 0;
        $CostItem_total_amount = 0;
        $CostItem_statement = '';
      }

      if ($line_counter == 0) {

        // $sql_main = "select max(ID)  from tblBRBudget ";
        // echo $sql_main."\n" ;

        //   $DBT1_3 = mysqli_query($sql_main);
        //  $DBTrow_3 = mysqli_fetch_row($DBT1_3);
        //  $tblBudget_max_id = $DBTrow_3[0];

        // $tblBudget_max_id = $tblBudget_max_id + 1;
        if (str_starts_with($CI_CostType, 'NET')) {

          // $CI_ProjectNum = substr($CI_ProjectNum, 0, 4);
          $pos = strpos($CI_ProjectNum, '-');
          $pos_R = strpos($CI_ProjectNum, 'R');

          if ($pos != '') {


            if ($pos_R == '') {
              $CI_ProjectNum = substr($CI_ProjectNum, 0, $pos) . "-" . date("m") . date("Y") . "R1";
            } else {

              $R_ver = substr($name1, $pos_R + 1); //TODO
              $R_ver = $R_ver + 1;
              $CI_ProjectNum = substr($CI_ProjectNum, 0, $pos) . "-" . date("m") . date("Y") . "R" . $R_ver;
            }


          } else {
            $CI_ProjectNum = '';
          }
        }


        $justification = "To allow payments for service that was ordered, and confirmed received (as initial PO was received prior to this renewal), to continue without interruption.";


        $impact = "Potential for vendor to terminate service due to non-payment of invoice; which will occur if a renewal PO is not in-place as required per PCCW Global�s approved bill payment process.";


        $insert_Budget_header = "INSERT INTO tblBRBudget (CurrentStep, BRStatus, CreateUser,  CreateDate, ProjectNum, Description, LastUpdUser, LastUpdDate, Justification, ImpactDesc)
            values ('1', '$save_gdesc',  'insight', '$now', '$CI_ProjectNum', 'Auto-renewal of expired recurring costs', 'insight', '$now', '$justification', '$impact') ";


        if (mysqli_query($insightDBConn, $insert_Budget_header)) {

          echo "\n\n" . $insert_Budget_header . "\n\n";
        } else {
          echo "error in inserting tblBudget header " . $insert_Budget_header;

        }

        $new_insert_budgetheader_id = mysqli_insert_id($insightDBConn);


        //$sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName)
        //VALUES ('BR', '$new_insert_budgetheader_id', '1', 'Requester', '$pr_requester', 'Saved')";


        //if (mysqli_query($sql_insert_actionflow)) {

        //echo "\n\n".$sql_insert_actionflow."\n\n";
        //} else {
        //echo "error in inserting tbl Action Flow ".$sql_insert_actionflow ;

        //}
        //autosubmit

        echo "\n " . $ID . " " . $CostItem_total_amount . " " . $new_insert_budgetheader_id . " " . $Action_type;

        if ($new_insert_budgetheader_id != '') {
          if ($Action_type == 'AutoGen' || $Action_type == 'AutoSubmit') {

            $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName, Filter1 ) 
			VALUES ('BR', '$new_insert_budgetheader_id', '1', 'Requester', '$pr_requester', '$save_gdesc', 'BRR')";

            if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

              echo "\n\n" . $sql_insert_actionflow . "\n\n";
            } else {
              echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

            }

            //step 11 & 19

            $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName) 
			VALUES ('BR', '$new_insert_budgetheader_id', '11', '', '', '')";

            if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

              echo "\n\n" . $sql_insert_actionflow . "\n\n";
            } else {
              echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

            }

            $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName) 
			VALUES ('BR', '$new_insert_budgetheader_id', '19', '', '', '')";

            if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

              echo "\n\n" . $sql_insert_actionflow . "\n\n";
            } else {
              echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

            }

            //step 11 & 19
            $eventSql = "INSERT INTO tblPCEventLog SET LevelInd='BR', ReferenceID='" . $new_insert_budgetheader_id . "', " .
                "LogDate='" . date('Y-m-d H:i:s') . "', LogUser='insight', DocType='STATUS', " .
                "Action='Auto-Gen', Description='Auto-Gen' ";
            mysqli_query($insightDBConn, $eventSql);


          }

          echo "\n FF" . $Action_type . " " . $CostItem_total_amount . " " . $check_AttributeType_counter . " " . $VendorAttr_counter;

          if ($Action_type == 'AutoSubmit' && $CostItem_total_amount <= 100000 && $check_AttributeType_counter == $VendorAttr_counter) {

            $eventSql = "INSERT INTO tblPCEventLog SET LevelInd='BR', ReferenceID='" . $new_insert_budgetheader_id . "', " .
                "LogDate='" . date('Y-m-d H:i:s') . "', LogUser='insight', DocType='STATUS', " .
                "Action='Auto-Submit', Description='Auto-Submit' ";
            mysqli_query($insightDBConn, $eventSql);


            $count_admin_approver = find_admin_approver($CodeValue, $new_insert_budgetheader_id, $CostItem_total_amount);
            $exp_approver = find_exp_approver($CodeValue, $new_insert_budgetheader_id, $CostItem_total_amount);

            //echo "\n22 ".$count_admin_approver;

            if ($count_admin_approver != 0) {
              $update_budget_status_sql = "Update tblBRBudget set CurrentStep = 2, BRStatus = '$submit_step_2', ProjectSponsor = '$exp_approver', RequestedOpEx = '$CostItem_total_amount', ProjectManager = '$pr_requester', ProjectInitiator = '$pr_requester' where ID = '$new_insert_budgetheader_id'";

              if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

                echo "\n\n" . $update_budget_status_sql . "\n\n";
              } else {
                echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

              }

            } else {
              $update_budget_status_sql = "Update tblBRBudget set CurrentStep = 3, BRStatus = '$submit_step_3', ProjectSponsor = '$exp_approver', RequestedOpEx = '$CostItem_total_amount', ProjectManager = '$pr_requester', ProjectInitiator = '$pr_requester' where ID = '$new_insert_budgetheader_id'";

              if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

                echo "\n\n" . $update_budget_status_sql . "\n\n";
              } else {
                echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

              }
            }

          }
        }
        //autosubmit

        $successMap[$pr_requester] [] = [$new_insert_budgetheader_id, $CodeValue];


      }


      $PR_counter = $CI_PR;
      $CostType_counter = $CostType;
      $ID_counter = $ID;
      // $CI_sql_spid_counter = $CI_sql_spid;


      $sql_spid = "Select count(*) from tblBRBudgetLine where PrevCostItemID = '$ID'";
      $DBT1_spid = mysqli_query($insightDBConn, $sql_spid);
      $DBTrow_spid = mysqli_fetch_row($DBT1_spid);
      $count_Budget_CI = $DBTrow_spid[0];

      if ($count_Budget_CI == '0') {
        //echo $ID." ".$CostType." srnum : ".$SRNum." spid : ".$CI_sql_spid." Project Num : ".$ProjectNum."  count Cost Item".$count_Budget_CI;
        //echo "\n";

        //Budget Type
//		 $sql_hh = "SELECT lpad(CoCode, 3, '0') FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID WHERE ID ='$CI_SignedCo'";
//		 $query = mysqli_query($insightDBConn, $sql_hh);
        //echo $sql_hh;
//	$EPI_DB_NAME = "BTN".mysqli_result($query, 0);

//          $epicorConn = connectEpicor($CI_SignedCo);
        //echo $ID."  ".$EPI_HOSTNAME." ".$EPI_USERNAME." vv".$EPI_PASSWORD." ".$EPI_DB_NAME."\n";
//          $query = sqlsrv_query($epicorConn, "select account_code from glchart where inactive_flag = 0 AND account_code = '$CI_GLCode'");
//          $value = sqlsrv_fetch_array($query);
//          $value = $value['account_code'] == $glac ? "true" : "false";
//          $query2 = sqlsrv_query($epicorConn, "SELECT account_type from glchart WHERE inactive_flag = 0 AND account_code='" . str_replace("-", "", $CI_GLCode) . "'");
//          $value2 = sqlsrv_fetch_array($query2);
//          $type = $value2['account_type'] == 150 ? "true" : "false";
        //echo '{ "correct": '.$value.', "type": '.$type.' }';
//          sqlsrv_close($epicorConn);

        //if ($type == 'true') {
        //$CI_BudgetType = 'Capex';
        //} else {
        $CI_BudgetType = 'Opex';
        //}
        //Budget Type


        $line_counter = $line_counter + 1;

        if ($CI_UOM == 'MM') {
          $CI_Quantity = 12;
        }
        if ($CI_UOM == '3M') {
          $CI_Quantity = 4;
        }
        if ($CI_UOM == 'YR') {
          $CI_Quantity = 1;
        }

        //exchange rate
        $query_us = mysqli_query($insightDBConn, "SELECT Rate FROM tblExchange WHERE CurrencyFrom = '$CI_Currency' AND CurrencyTo = 'USD'");
        $us_exchange_rate = mysqli_result($query_us, 0);

        $CI_Description = str_replace("'", "''", $CI_Description);

        $insert_Budget_line = "INSERT INTO tblBRBudgetLine (BRID, BudgetType, VendorCode, CostType, CostCat, CostSubcat, Nomenclate, SRNum, UniversalServiceNumber,
   FromAddress1, ToAddress1, Currency, UOM, UnitCost, Quantity, CreateUser,  CreateDate, PrevCostItemID, LineNum, ContractPeriod, ContractStart, ContractEnd, LastUpdUser, LastUpdDate, Description, CCC, SignedCo, ExRate_USD, OrderType )
 values ('$new_insert_budgetheader_id', '$CI_BudgetType', '$CI_VendorCode', '$CI_CostType', '$CI_CostCat', '$CI_CostSubcat', '$CI_Nomenclate', '$CI_SRNum', '$CI_USN',
    '$CI_AendAddr', '$CI_BendAddr', '$CI_Currency', '$CI_UOM', '$CI_UnitCost', '1', 'insight', '$now', '$ID', 
	'$line_counter' ,'$CI_Quantity', '$new_contract_start_date', '$new_contract_end_date', 'insight', '$now', '$CI_Description', '$CI_CCC', '$CI_SignedCo', '$us_exchange_rate', 'RENEW') ";

        //mysqli_query($insert_Budget_line);

        // $cost_item[$line_counter] = $ID;

        //echo $cost_item[$line_counter]." ".$insert_Budget_line."\n";

        if (mysqli_query($insightDBConn, $insert_Budget_line)) {

          echo $line_counter . " " . $CI_PR . " " . $insert_Budget_line . "\n\n";
        } else {
          echo "error in insert tblBudget Line  " . $insert_Budget_line;
          //$error_counter = $error_counter + 1;
        }

        $CostItem_total_amount = $CostItem_total_amount + ($CI_UnitCost * $CI_Quantity * $us_exchange_rate);

        //echo "\n".$CostItem_total_amount." ".$ID;


      }


      // echo "\n".$CostItem_total_amount." ".$ID;
      //	
//$update_budget_status_sql = "Update tblBRBudget set RequestedOpEx = '$CostItem_total_amount', ApprovedCapEx = 0, 
//AllocatedCapEx = 0, ApprovedOpEx = '$CostItem_total_amount', AllocatedOpEx = 0 where ID = '$new_insert_budgetheader_id'";

      if ($CostItem_total_amount > 100000) {

        $update_budget_status_sql = "Update tblBRBudget set CurrentStep = 1, BRStatus = '$save_gdesc',  RequestedOpEx = '$CostItem_total_amount', ApprovedCapEx = 0, 
AllocatedCapEx = 0, ApprovedOpEx = '$CostItem_total_amount', AllocatedOpEx = 0 where ID = '$new_insert_budgetheader_id'";

      } else {

        $update_budget_status_sql = "Update tblBRBudget set RequestedOpEx = '$CostItem_total_amount', ApprovedCapEx = 0, 
AllocatedCapEx = 0, ApprovedOpEx = '$CostItem_total_amount', AllocatedOpEx = 0 where ID = '$new_insert_budgetheader_id'";


      }


      if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

        echo "\n\n" . $update_budget_status_sql . "\n\n";
      } else {
        echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

      }
      //

      $update_budget_status_sql = "Update tblPCActFlow set Amount2 = '$CostItem_total_amount' where ReferenceID = '$new_insert_budgetheader_id'
                             and LevelInd = 'BR' and Sequence = 3 and Filter1 = 'BRA2'";

      if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

        echo "\n\n" . $update_budget_status_sql . "\n\n";
      } else {
        echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

      }

      //
        $sql_SignedBDM = "SELECT ID FROM tblPCActFlow 
                  WHERE ReferenceID = '$new_insert_budgetheader_id' 
                  AND LevelInd = 'BR' 
                  AND Sequence = 2 
                  AND Filter1 = 'BRA'";

        $DBT1_SignedBDM = mysqli_query($insightDBConn, $sql_SignedBDM);

        if ($DBT1_SignedBDM) {
            $DBTrow_SignedBDM = mysqli_fetch_row($DBT1_SignedBDM);

            if (!is_null($DBTrow_SignedBDM) && isset($DBTrow_SignedBDM[0])) {
                $admin_approver_id = $DBTrow_SignedBDM[0];

                $update_budget_status_sql = "UPDATE tblPCActFlow 
                                     SET Amount2 = '$CostItem_total_amount' 
                                     WHERE ID = '$admin_approver_id'";

                if (mysqli_query($insightDBConn, $update_budget_status_sql)) {
                    echo "\n\n" . $update_budget_status_sql . "\n\n";
                } else {
                    echo "error in inserting tbl Action Flow " . $update_budget_status_sql;
                }
            }
        }


      //project desc


      $sql_pr = "SELECT PONum, VendorCode FROM tblPCReqHeader where ID = $CI_PR";

      $DBT1_pr = mysqli_query($insightDBConn, $sql_pr);
      $DBTrow_pr = mysqli_fetch_row($DBT1_pr);
      $pr_PONum = $DBTrow_pr[0];
      $VendorCode = $DBTrow_pr[1];

      $SQL_co = "select CoName  FROM tblVendor where EpicorCode  = '$VendorCode' ";
      $DBT1_coname = mysqli_query($insightDBConn, $SQL_co);
      $DBTrow_max_bpmt = mysqli_fetch_row($DBT1_coname);
      $co_name = $DBTrow_max_bpmt[0];

      $SQL_co = "select ContractStart  from tblBRBudgetLine where BRID = '$new_insert_budgetheader_id' order by ID asc ";
      $DBT1_coname = mysqli_query($insightDBConn, $SQL_co);
      $DBTrow_max_bpmt = mysqli_fetch_row($DBT1_coname);
      $ContractStart = $DBTrow_max_bpmt[0];


      $sql_ci = "select PrevCostItemID from tblBRBudgetLine where BRID = '$new_insert_budgetheader_id' order by ID asc";
      echo "\n" . $sql_ci;
      $result_1 = mysqli_query($insightDBConn, $sql_ci);

      $CI_ID_sequence = '';

      for ($w = 1; $w <= mysqli_num_rows($result_1); $w++) {
        $DBTrow_1 = mysqli_fetch_row($result_1);
        $CI_ID = $DBTrow_1[0];

        if (strlen($CI_ID) == 1) {
          $Prev = "CI0000000";
        }
        if (strlen($CI_ID) == 2) {
          $Prev = "CI000000";
        }
        if (strlen($CI_ID) == 3) {
          $Prev = "CI00000";
        }
        if (strlen($CI_ID) == 4) {
          $Prev = "CI0000";
        }
        if (strlen($CI_ID) == 5) {
          $Prev = "CI000";
        }
        if (strlen($CI_ID) == 6) {
          $Prev = "CI00";
        }
        if (strlen($CI_ID) == 7) {
          $Prev = "CI0";
        }
        if (strlen($CI_ID) == 8) {
          $Prev = "CI";
        }

        if (strlen($CI_PR) == 1) {
          $Prev_PR = "PR0000000";
        }
        if (strlen($CI_PR) == 2) {
          $Prev_PR = "PR000000";
        }
        if (strlen($CI_PR) == 3) {
          $Prev_PR = "PR00000";
        }
        if (strlen($CI_PR) == 4) {
          $Prev_PR = "PR0000";
        }
        if (strlen($CI_PR) == 5) {
          $Prev_PR = "PR000";
        }
        if (strlen($CI_PR) == 6) {
          $Prev_PR = "PR00";
        }
        if (strlen($CI_PR) == 7) {
          $Prev_PR = "PR0";
        }
        if (strlen($CI_PR) == 8) {
          $Prev_PR = "PR";
        }


        $CI_ID_sequence = $CI_ID_sequence . " " . $Prev . $CI_ID . " ";

      }

      $vvv = $CI_ID_sequence . " of " . $pr_PONum . "/" . $Prev_PR . $CI_PR;
      $project_desc = "This is a system generated request to renew " . $vvv . " (Old Project No." . $CI_ProjectNum_special . ")";
      echo "\n" . $project_desc;

      $project_name = $co_name . "_" . $pr_PONum . " Expired.";


      $update_budget_status_sql = "Update tblBRBudget set Description = '$project_desc', ProjectName = '$project_name', ProjectTargetRFS = '$ContractStart' where ID = '$new_insert_budgetheader_id'";

      if (mysqli_query($insightDBConn, $update_budget_status_sql)) {

        echo "\n\n" . $update_budget_status_sql . "\n\n";
      } else {
        echo "error in inserting tbl Action Flow " . $update_budget_status_sql;

      }
      //project desc


    }//11


    $return_counter = $return_counter + 1;


  }//22


  //11

  //echo $CI_ProjectNum." ".$ProjectNum_counter." ".$ProjectNum." ".$error_counter." ".$line_counter." ".$t." ".$return_counter;


  //GROUP BY Porject Num (for other costs)


}


function find_admin_approver($CodeValue, $BR_ID)
{
  global $insightDBConn;
//admin approver

  $SQL = "select Description from tblGenericCode where CodeType = 'CIRenew' and CodeCat = 'BRA' and CodeValue = '$CodeValue'";

  $DBT1_signedco = mysqli_query($insightDBConn, $SQL);
  $DBTrow_signedco = mysqli_fetch_row($DBT1_signedco);
  $admin_approver_one_list = $DBTrow_signedco[0];


  //$approver_one_list = "karenm,kschan,anju";
  $pieces = explode(",", $admin_approver_one_list);

  //echo "\n".$SQL." V ".$admin_approver_one_list." P  ". $pieces;

  $i = 0;

  $name_sequence = '';

  do {
    //00
    if ($pieces[$i] != '') {
      $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName, Filter1) 
			VALUES ('BR', '$BR_ID', '2', 'Approver', '$pieces[$i]', 'NO', 'BRA')";


      // $pieces[$i] = $second_name." ".$first_name." ".$nick_name;
      // echo "\n".$sql_insert_actionflow;
      //$name_sequence = $name_sequence." / ".$pieces[$i]."";

      //echo "\n".$sql_insert_actionflow;

      if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

        echo "\n\n" . $sql_insert_actionflow . "\n\n";
      } else {
        echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

      }

    } //00


    $i = $i + 1;
  } while ($pieces[$i] != '');


  return $i;

}


function find_exp_approver($CodeValue, $BR_ID)
{
  global $insightDBConn;
//expenditure approver

  $SQL = "select Description from tblGenericCode where CodeType = 'CIRenew' and CodeCat = 'BRA2' and CodeValue = '$CodeValue'";

  $DBT1_signedco = mysqli_query($insightDBConn, $SQL);
  $DBTrow_signedco = mysqli_fetch_row($DBT1_signedco);
  $admin_approver_one_list = $DBTrow_signedco[0];

  echo "\n" . $SQL;


  //$approver_one_list = "karenm,kschan,anju";
  $pieces = explode(",", $admin_approver_one_list);

  $i = 0;

  $name_sequence = '';

  do {


    $sql_insert_actionflow = "INSERT INTO tblPCActFlow (LevelInd, ReferenceID, Sequence, Role, ActionUser, StatusName, Filter1 ) 
			VALUES ('BR', '$BR_ID', '3', 'Approver', '$pieces[$i]', 'NO', 'BRA2')";


    //echo "\n".$sql_insert_actionflow;
    // $pieces[$i] = $second_name." ".$first_name." ".$nick_n
    if (mysqli_query($insightDBConn, $sql_insert_actionflow)) {

      echo "\n\n" . $sql_insert_actionflow . "\n\n";
    } else {
      echo "error in inserting tbl Action Flow " . $sql_insert_actionflow;

    }

    $exp_approver = $pieces[$i];

    $i = $i + 1;
  } while ($pieces[$i] != '');

  return $exp_approver;

}

function unformatCode($value)
{
  $value = preg_replace("/([^0-9])/", '', $value);
  return preg_replace("/(^0*)/", '', $value);

}

//function getQueryResult($sql, $assoc='Y') {
//  $resultArr = array();
//  $result = mysqli_query($sql);
//
//  if($result) {
//    if($assoc=='Y') {
//      while ($row = mysqli_fetch_assoc($result)) {
//        $resultArr[]=$row;
//      }
//    } elseif($assoc=='N') {
//      while ($row = mysqli_fetch_row($result)) {
//        $resultArr[]=$row;
//      }
//    }
//  }
//  return $resultArr;
//}

function mysqli_result($result, $row, $field = 0)
{
  if ($result === false) return false;
  if ($row >= mysqli_num_rows($result)) return false;
  if (is_string($field) && !(!str_contains($field, "."))) {
    $t_field = explode(".", $field);
    $field = -1;
    $t_fields = mysqli_fetch_fields($result);
    for ($id = 0; $id < mysqli_num_fields($result); $id++) {
      if ($t_fields[$id]->table == $t_field[0] && $t_fields[$id]->name == $t_field[1]) {
        $field = $id;
        break;
      }
    }
    if ($field == -1) return false;
  }
  mysqli_data_seek($result, $row);
  $line = mysqli_fetch_array($result);
  return isset($line[$field]) ? $line[$field] : false;
}


