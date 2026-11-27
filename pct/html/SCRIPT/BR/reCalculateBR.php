<?php
// File Holder #22152 Ken Law @29 Oct 2014
// File Holder # Alvin Leung @06 Aug 2014
// File Holder #16622 Joan Ng @23 Apr 2013

// include_once('../../../phpInc/config.inc.php');    // use config variable
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));

function reCalculateBR($BudgetID){
    global $insightDBConn;
    
    if ($BudgetID != '' && $BudgetID != 0) {
            //echo "start recal...Budget ID...".$BudgetID;

            // if Budget ID is not approved yet, exit function.
            $result = mysqli_query($insightDBConn, "select * from tblBRBudget where ID = $BudgetID and CurrentStep < 11");

            if (mysqli_num_rows($result) > 0) {
                    //echo "Budget ID has not been approved or does not exist. No BR re-calculation.";
                    return false;
            }

            $total_capex_int_amount = 0.0000;
            $total_capex_process_amount = 0.0000;
            $total_opex_int_amount = 0.0000;
            $total_opex_process_amount = 0.0000;

            // get all the PRs which issued from target BRID. Exclude PRs which have status not in Saved, Cancel, Denied and Void
            //$PRHdr_sql = "select ID, CurrentStep, Capex_USD, Opex_USD, ExRate_USD from tblPCReqHeader where BudgetID = $BudgetID and CurrentStep not in (1, 6, 7, 12) order by ID";
            $PRHdr_sql = "select ID, CurrentStep, Capex_USD, Opex_USD, ExRate_USD from tblPCReqHeader where BudgetID = $BudgetID order by ID";
            $result = mysqli_query($insightDBConn, $PRHdr_sql);

            // Loop each PR to recalculate all amounts
            for ($t = 1; $t <= mysqli_num_rows($result); $t++) {
                    $DBTrow = mysqli_fetch_row($result);
                    $PRID = $DBTrow[0];
                    $CurrentStep = $DBTrow[1];
                    $Capex_USD = $DBTrow[2];
                    $Opex_USD = $DBTrow[3];
                    $ExRate_USD = $DBTrow[4];
                    $total_capex_amount = 0.00;
                    $total_opex_amount = 0.00;

                    // Go thru each PR item of an BR to recalcuate the rate
                    $PRDtl_query = mysqli_query($insightDBConn, "select Quantity, UnitCost, BudgetType from tblPCReqDetail where ReqID = $PRID order by LineNum");
                    while ($value = mysqli_fetch_array($PRDtl_query)) {
                            $reCal_item = $value["Quantity"] * $value["UnitCost"] * $ExRate_USD;
                            $budgetType = $value["BudgetType"];
                            if (($CurrentStep != 1) && ($CurrentStep != 6) && ($CurrentStep != 7) && ($CurrentStep != 12)) { // if PR status is not Saved, Cancel, Denied or Void
                                    if ($budgetType == "Capex") {
                                            $total_capex_amount = $total_capex_amount + $reCal_item;
                                            $total_capex_int_amount = $total_capex_int_amount + $reCal_item; 
                                            if ($CurrentStep == 5) { // Processed PR - need to also add amount to total spent Capex amount
                                                    $total_capex_process_amount = $total_capex_process_amount + $reCal_item;
                                            } //else { // Intransit PR
                                                    //$total_capex_int_amount = $total_capex_int_amount + $reCal_item;
                                            //}
                                    }
                                    if ($budgetType == "Opex") {
                                            $total_opex_amount = $total_opex_amount + $reCal_item;
                                            $total_opex_int_amount = $total_opex_int_amount + $reCal_item;
                                            if ($CurrentStep == 5) { // Processed PR - need to also add amount to total spent Opex amount
                                                    $total_opex_process_amount = $total_opex_process_amount + $reCal_item;
                                            } //else { // Intransit PR
                                                    //$total_opex_int_amount = $total_opex_int_amount + $reCal_item;
                                            //}				
                                    }
                            }
                    }

                    // If the overall recal capex amount != Capex_USD in PR header, overwrite it. Also will update it to 0 if it is a NULL value
                    $total_capex_amount_round2 = round($total_capex_amount,2);
                    if ((is_null($Capex_USD) || strlen(trim($Capex_USD)) == '') || ($total_capex_amount_round2 != $Capex_USD)) {
                            $sql_update_capex = "update tblPCReqHeader set Capex_USD = $total_capex_amount_round2 where ID = $PRID";
                            mysqli_query($insightDBConn, $sql_update_capex);
                            /*if ($PRID == $PR_ID) {
                                    $new_PR_Capex_USD = $total_capex_amount_round2;
                            }*/
                    }
                    // If the overall recal opex amount != Opex_USD in PR header, overwrite it. Also will update it to 0 if it is a NULL value
                    $total_opex_amount_round2 = round($total_opex_amount,2);
                    if ((is_null($Opex_USD) || strlen(trim($Opex_USD)) == '') || $total_opex_amount_round2 != $Opex_USD) {
                            $sql_update_opex = "update tblPCReqHeader set Opex_USD = $total_opex_amount_round2 where ID = $PRID";
                            mysqli_query($insightDBConn, $sql_update_opex);
                            /*if ($PRID == $PR_ID) {
                                    $new_PR_Opex_USD = $total_opex_amount_round2;
                            }*/			
                    }		
            }

            // get all the CTs which issued from target BRID. Exclude PRs which have status not in Saved, Cancel, Denied and Void
            //$CT_sql = "select ID, PrevCostItemID, CurrentStep, Capex_USD, Opex_USD, ExRate_USD, Quantity, UnitCost, BudgetType from tblPCTermReq where BudgetID = $BudgetID and CurrentStep not in (1, 6, 7, 12) order by PrevCostItemID";
            $CT_sql = "select ID, PrevCostItemID, CurrentStep, Capex_USD, Opex_USD, ExRate_USD, Quantity, UnitCost, BudgetType from tblPCTermReq where BudgetID = $BudgetID order by PrevCostItemID";
            $result = mysqli_query($insightDBConn, $CT_sql);
            //echo $CT_sql."</br>";
            // Loop each CT to recalculate all amounts
            for ($t = 1; $t <= mysqli_num_rows($result); $t++) {
                    $DBTrow = mysqli_fetch_row($result);
                    $CTID = $DBTrow[0];
                    $PrevCostItemID = $DBTrow[1];
                    $CurrentStep = $DBTrow[2];
                    $Capex_USD = $DBTrow[3];
                    $Opex_USD = $DBTrow[4];
                    $ExRate_USD = $DBTrow[5];
                    $Quantity = $DBTrow[6];
                    $UnitCost = $DBTrow[7];
                    $BudgetType = $DBTrow[8];
                    $total_capex_amount = 0.00;
                    $total_opex_amount = 0.00;

                    // Go thru each CT item to recalcuate the rate
                    $reCal_item = $Quantity * $UnitCost * $ExRate_USD;
                    if (($CurrentStep != 1) && ($CurrentStep != 6) && ($CurrentStep != 7) && ($CurrentStep != 12)) { // if CT status is not Saved, Cancel, Denied or Void
                            if ($BudgetType == 'Capex') {
                                    $total_capex_amount = $total_capex_amount + $reCal_item;
                                    $total_capex_int_amount = $total_capex_int_amount + $reCal_item; 
                                    if ($CurrentStep == 5 || $CurrentStep == 11) { // Awaiting Confirmation/Confirmed CT - need to also add amount to total spent Capex amount
                                            $total_capex_process_amount = $total_capex_process_amount + $reCal_item;
                                    } 
                            }
                            if ($BudgetType == 'Opex') {
                                    $total_opex_amount = $total_opex_amount + $reCal_item;
                                    $total_opex_int_amount = $total_opex_int_amount + $reCal_item;
                                    if ($CurrentStep == 5 || $CurrentStep == 11) { // Awaiting Confirmation/Confirmed CT - need to also add amount to total spent Opex amount
                                            $total_opex_process_amount = $total_opex_process_amount + $reCal_item;
                                    }
                            }
                    }

                    // If the overall recal capex amount != Capex_USD in CT, overwrite it. Also will update it to 0 if it is a NULL value
                    $total_capex_amount_round2 = round($total_capex_amount,2);
                    if ((is_null($Capex_USD) || strlen(trim($Capex_USD)) == '') || ($total_capex_amount_round2 != $Capex_USD)) {
                    //echo "update CT# ".$CTID." Capex_USD = ".$total_capex_amount_round2."</br>";
                            $sql_update_capex = "update tblPCTermReq set Capex_USD = $total_capex_amount_round2 where ID = $CTID";
                            mysqli_query($insightDBConn, $sql_update_capex);
                    }
                    // If the overall recal opex amount != Opex_USD in CT, overwrite it. Also will update it to 0 if it is a NULL value
                    $total_opex_amount_round2 = round($total_opex_amount,2);
                    if ((is_null($Opex_USD) || strlen(trim($Opex_USD)) == '') || $total_opex_amount_round2 != $Opex_USD) {
                    //echo "update CT# ".$CTID." Opex_USD = ".$total_opex_amount_round2."</br>";
                            $sql_update_opex = "update tblPCTermReq set Opex_USD = $total_opex_amount_round2 where ID = $CTID";
                            mysqli_query($insightDBConn, $sql_update_opex);
                    }		
            }
            
            
            //echo "total_opex_int_amount: " .$total_opex_int_amount . "<br><br>";
            //echo "total_opex_process_amount: " .$total_opex_process_amount . "<br><br>";
            
/*********************************************************************/            
/* 
/*
/* For Expense Claim (EC)            
/*
/*            
/*********************************************************************/           

            // modified by Alvin, 2014-08-06
/*            
            $sql = "SELECT TotalAmt_USD, FormStatus
                    FROM tblExpClaim
                    WHERE FormStatus NOT IN ('C','D','S') 
                    AND (OTRefNo = (SELECT OTRefNo FROM tblOvTrvl o, tblBRBudget b WHERE b.OTNo = o.ID AND b.ID = $BudgetID)) OR BRID = $BudgetID ";
*/
            
            // [20141029:Ken:Add]
            // Calc AllocatedOpex amount
            $sql  = "select sum(TotalAmt_USD) as ALLTotalAmt_USD from tblExpClaim ";
            $sql .= "where ";
            $sql .= "FormStatus NOT IN ('C','D','S') ";
            $sql .= "and (OTRefNo = (SELECT OTRefNo FROM tblOvTrvl o, tblBRBudget b WHERE b.OTNo = o.ID AND b.ID = $BudgetID) or BRID = $BudgetID)";
            
            //echo $sql  . "<br><br>";
            
            $ec_res = mysqli_query($insightDBConn, $sql);
            
            if (mysqli_num_rows($ec_res)){
            
                $ec_row=mysqli_fetch_object($ec_res);
                //echo count($ec_row);
                
                $EC_total_USD = $ec_row->ALLTotalAmt_USD;
                
                if (is_null($EC_total_USD) || strlen(trim($EC_total_USD)) == '') {
                    $EC_total_USD = 0;
                }

                $total_opex_int_amount = $total_opex_int_amount + $EC_total_USD;
                
            }
            
            // Calc SpentOp amount
            $sql  = "select sum(TotalAmt_USD) as ALLTotalAmt_USD from tblExpClaim ";
            $sql .= "where ";
            $sql .= "FormStatus = 'P' ";
            $sql .= "and (OTRefNo = (SELECT OTRefNo FROM tblOvTrvl o, tblBRBudget b WHERE b.OTNo = o.ID AND b.ID = $BudgetID) or BRID = $BudgetID)";
            
            $ec_res = mysqli_query($insightDBConn, $sql);
            if (mysqli_num_rows($ec_res)){
            
                $ec_row=mysqli_fetch_object($ec_res);
                //echo count($ec_row);
                
                $EC_total_spent_USD = $ec_row->ALLTotalAmt_USD;

                if (is_null($EC_total_spent_USD) || strlen(trim($EC_total_spent_USD)) == '') {
                    $EC_total_spent_USD = 0;
                }

                $total_opex_process_amount = $total_opex_process_amount + $EC_total_spent_USD;

            }

            /*
            echo "EC_total_USD: " .$EC_total_USD . "<br><br>";
            echo "EC_total_spent_USD :" . $EC_total_spent_USD . "<br><br>";
            
            echo "total_opex_int_amount: " .$total_opex_int_amount . "<br><br>";
            echo "total_opex_process_amount :" . $total_opex_process_amount . "<br><br>";
            
            exit;
             */
            
            
            // Update BR hdr next
            //$sql = "SELECT ApprovedOpEx, AllocatedOpEx, ApprovedCapEx, AllocatedCapEx, SpentOpEx, SpentCapEx FROM tblBRBudget where ID = $BudgetID";
            $sql = "SELECT ApprovedOpEx, AllocatedOpEx, ApprovedCapEx, AllocatedCapEx, SpentOpEx, SpentCapEx, CurrentStep FROM tblBRBudget where ID = $BudgetID";
            $DBT1_last = mysqli_query($insightDBConn, $sql);
            $DBTrow_last = mysqli_fetch_row($DBT1_last);
            $ApprovedOpEx = $DBTrow_last[0];
            $AllocatedOpEx = $DBTrow_last[1];
            $ApprovedCapEx = $DBTrow_last[2];
            $AllocatedCapEx = $DBTrow_last[3];
            $SpentOpEx = $DBTrow_last[4];
            $SpentCapEx = $DBTrow_last[5];
            $BRCurrentStep = $DBTrow_last[6];

            /*
            $EC_total_USD = getECAmount_nouse($BudgetID);
    //echo $EC_total_USD;
            if($EC_total_USD>0) {
                    if (($BRCurrentStep != 1) && ($BRCurrentStep != 6) && ($BRCurrentStep != 7) && ($BRCurrentStep != 12)) {
                            $total_opex_int_amount = $total_opex_int_amount + $EC_total_USD;
                    }else{
                            $total_opex_process_amount = $total_opex_process_amount + $EC_total_USD;
                    }
            }
            */

            // set a 0 to all 6 amount fields of BR if it is null or empty...
            if (is_null($ApprovedCapEx) || strlen(trim($ApprovedCapEx)) == '') {
                    $sql = "update tblBRBudget set ApprovedCapEx = 0 where ID  = $BudgetID";
                    //$new_ApprovedCapEx = 0;
                    mysqli_query($insightDBConn, $sql);
            }

            if (is_null($SpentCapEx) || strlen(trim($SpentCapEx)) == '') {
                    $sql = "update tblBRBudget set SpentCapEx = 0 where ID  = $BudgetID";
                    mysqli_query($insightDBConn, $sql);
            }

            if (is_null($AllocatedCapEx) || strlen(trim($AllocatedCapEx)) == '') {
                    $sql = "update tblBRBudget set AllocatedCapEx = 0 where ID  = $BudgetID";
                    mysqli_query($insightDBConn, $sql);
            }

            if (is_null($ApprovedOpEx) || strlen(trim($ApprovedOpEx)) == '') {
                    $sql = "update tblBRBudget set ApprovedOpEx = 0 where ID  = $BudgetID";
                    //$new_ApprovedOpEx = 0;
                    mysqli_query($insightDBConn, $sql);
            }

            if (is_null($SpentOpEx) || strlen(trim($SpentOpEx)) == '') {
                    $sql = "update tblBRBudget set SpentOpEx = 0 where ID  = $BudgetID";
                    mysqli_query($insightDBConn, $sql);
            }

            if (is_null($AllocatedOpEx) || strlen(trim($AllocatedOpEx)) == '') {
                    $sql = "update tblBRBudget set AllocatedOpEx = 0 where ID  = $BudgetID";
                    mysqli_query($insightDBConn, $sql);
            }

            // update BR Allocated & Spent Amount of Capex/Opex if the are different from the recal amount...
            $total_capex_int_amount_round4 = round($total_capex_int_amount,4);
            if ($AllocatedCapEx != $total_capex_int_amount_round4) {
                    $sql = "update tblBRBudget set AllocatedCapEx = $total_capex_int_amount_round4 where ID = $BudgetID";
                    mysqli_query($insightDBConn, $sql);
                    //$new_total_capex_int_amount_round4 = $total_capex_int_amount_round4;
            }

            $total_opex_int_amount_round4 = round($total_opex_int_amount,4);
            if ($AllocatedOpEx != $total_opex_int_amount_round4) {
            //echo "update BR# ".$BudgetID." AllocatedOpEx = ".$total_opex_int_amount_round4."</br>";
                    $sql = "update tblBRBudget set AllocatedOpEx = $total_opex_int_amount_round4 where ID = $BudgetID";
                    mysqli_query($insightDBConn, $sql);
                    //$new_total_opex_int_amount_round4 = $total_opex_int_amount_round4;
            }

            $total_capex_process_amount_round4 = round($total_capex_process_amount,4);
            if ($SpentCapEx != $total_capex_process_amount_round4) {
                    $sql = "update tblBRBudget set SpentCapEx =$total_capex_process_amount_round4 where ID = $BudgetID";
                    mysqli_query($insightDBConn, $sql);
                    //$new_total_capex_process_amount_round4 = $total_capex_process_amount_round4;
            }

            $total_opex_process_amount_round4 = round($total_opex_process_amount,4);
            if ($SpentOpEx != $total_opex_process_amount_round4) {
                    //echo "update BR# ".$BudgetID." SpentOpEx = ".$total_opex_process_amount_round4."</br>";
                    $sql = "update tblBRBudget set SpentOpEx = $total_opex_process_amount_round4 where ID  = $BudgetID";
                    mysqli_query($insightDBConn, $sql);
                    //$new_total_opex_process_amount_round4 = $total_opex_process_amount_round4;
            }	

            return true;
    } else {
            //echo "invalid BR...";
            return false;
    }
}
