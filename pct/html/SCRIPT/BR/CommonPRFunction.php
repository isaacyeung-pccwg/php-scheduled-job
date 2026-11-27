<?php
//file holder task 18583 Joan Ng 24 May 2013
//file holder task 19910 Joan Ng 2 Sep 2013
//file holder task  Alvin Leung 6 Aug 2014
//file holder task  Kavis 2015-06-12 29830
function loadRequesterName($region) {
	global $insightDBConn;
	/*
		load the list of pr requester names (PCC in tblStaffGps)
		retrun login name and full name
		input parameter $region (requester group) is optional
	*/
	$sql = "SELECT tblStaffGps.LoginName, CASE WHEN Staffnickname = ''
		THEN concat( StaffNameLast, ', ', StaffNameFirst ) 
		ELSE concat( StaffNameLast, ', ', StaffNameFirst, ', ', Staffnickname ) 
		END AS full_name 
		FROM tblStaffGps
		LEFT OUTER JOIN tblStaffInfo ON tblStaffGps.LoginName = tblStaffInfo.LoginName		
		WHERE GroupID = 'PCC' ";
	if ($region) $sql .= "AND Region = '$region' ";
	$sql .= "ORDER BY full_name ASC";
	$query = mysqli_query($insightDBConn, $sql); 
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$name_list[] = $value;
		}
		return $name_list;
	} else {
		return false;
	}
}

// 202007: migration
// function connectEpicor($signed_co) {
// 	global $EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD;
// 	$conn = mssql_connect($EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD);
	
// 	if ($conn) {
// 		if ($signed_co) {
// 			$epi_co_code = findEpicorCompanyCode($signed_co); 
// 			$epi_db_name = "BTN".$epi_co_code;
// 			$db_selected = mssql_select_db($epi_db_name, $conn);
			
// 			if ($db_selected) {
// 				return $conn;
// 			} else {
// 				return false;
// 			}
// 		} else {
// 			return $conn;
// 		}
// 	} else {
// 		return false;
// 	}
// }

function stripPOID($id) {
	$id = str_ireplace("PO", "", $id);
	$id = substr($id, 2);
	$id = ltrim($id, 0);
	return $id;
}

function getCompanyCodeFromPOID($id) {
	$company_code = substr($id, 2, 2);
	return $company_code;
}

function ConsultancyServicesAvailable($login_name) {
	global $insightDBConn;
	// check pcc setting
	$sql = "SELECT CodeValue FROM tblGenericCode WHERE CodeType = 'ConsultSer' AND CodeCat = 
		(SELECT Region FROM tblStaffGps WHERE GroupID = 'PCC' AND LoginName = '$login_name')";
	$query = mysqli_query($insightDBConn, $sql);
	if (!$query) return false;
	
	if (dbSelectColumn($insightDBConn, $sql, 0)) {
		return true;
	} else {
		// check pcv setting
		$sql = "SELECT Region FROM tblStaffGps WHERE GroupID = 'PCV' AND LoginName = '$login_name'";
// 		$query = mysqli_query($insightDBConn, $sql);
		$regions = dbSelectColumn($insightDBConn, $sql, 0);
		if (!$regions) return false;
		
		if (preg_match("/HR|ALL/i", $regions)) {
			return true;
		} else {
			return false;
		}
	}
}

function isCostItemReceived($pr_id) {
	global $insightDBConn;
	$sql = "SELECT COUNT(*) 
		FROM tblPCCostItem LEFT JOIN tblPCReqDetail ON tblPCReqDetail.ID = tblPCCostItem.ReqDetailID 
		WHERE tblPCReqDetail.ReqID = $pr_id AND tblPCCostItem.ItemStatus <> 'Ordered'";
	
	if (dbSelectColumn($insightDBConn, $sql, 0)) {
		return true;
	} else {
		return false;
	}
}

function firstCharNumeric($str_chk) {
	if (strlen($str_chk)) {
		$int_len = strlen($str_chk);
		
		for ($i=0; $i<$int_len; $i++) { 
			$chr_chk = substr($str_chk, 0, 1); 
			if (is_numeric($chr_chk)) {
				if ($chr_chk != 0) {
					return $str_chk;
				} else {
					$str_chk = substr($str_chk, 1); 
				}
			} else {
				$str_chk = substr($str_chk, 1); 
			}
		}
	}
}

function findEmailRecipients($pr_id) {
	global $insightDBConn;
	//$sql = "SELECT DISTINCT a.ActionUser
		//FROM tblPCActFlow a, tblISInvLine i
		//WHERE a.LevelInd = 'IS'
		//AND a.ReferenceID = i.InvoiceID
		//AND a.Sequence = 2
		//AND i.PRLineID IN (SELECT ID FROM tblPCReqDetail WHERE ReqID = $pr_id)";
	$sql = "SELECT DISTINCT a.ActionUser
                              FROM tblPCActFlow a, tblISInvLine i, tblPCReqDetail r
                              WHERE a.LevelInd = 'IS'
                              AND a.ReferenceID = i.InvoiceID
                              AND a.Sequence <= 2
                              AND r.ID = i.PRLineID
                              AND r.ReqID = $pr_id";

	
	
	
	
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$recipients[] = $value["ActionUser"];
		}
		return $recipients;
	} else {
		return false;
	}
}

function findEmailRecipients_new($pr_id) {
	global $insightDBConn;
	//$sql = "select CreateUser  from tblPCReqHeader where ID  = '$pr_id'";
	$sql = "select ActionUser from tblPCActFlow where LevelInd = 'PRReq' and Sequence = '2' and ReferenceID = '$pr_id'";
	
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$recipients[] = $value["ActionUser"];
		}
		return $recipients;
	} else {
		return false;
	}
}

function findEmailCC_new($pr_id) {
	global $insightDBConn;
	$sql = "select ActionUser from tblPCActFlow where LevelInd = 'PRReq' and Sequence = '3' and ReferenceID = '$pr_id'";
		
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$recipients[] = $value["ActionUser"];
		}
		return $recipients;
	} else {
		return false;
	}
}

function isPRAutoGen($pr_id) {
	global $insightDBConn;
	$sql = "select * from tblPCActFlow where LevelInd = 'PRReq' and ActionUser = 'auto' and ReferenceID = '$pr_id'";

	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_num_rows($query)>0?true:false;
	} else {
		return false;
	}
}

function getActFlow($pr_id) {
	global $insightDBConn;
	$sql = "SELECT Sequence, ActionUser FROM tblPCActFlow WHERE LevelInd = 'PRReq' AND ReferenceID = $pr_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$act_flow[$value["Sequence"]] = $value["ActionUser"];
		}
		return $act_flow;
	} else {
		return false;
	}
}

function getRecipientEmails($recipient_ids) {
	global $insightDBConn, $logger;
	$logger->info("getRecipientEmails");
	$str_ids = is_array($recipient_ids) ? "'".implode("','", $recipient_ids)."'" : "'$recipient_ids'";
	$sql = "SELECT Email FROM tblStaffInfo WHERE LoginName IN ($str_ids)";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
        $recipient = [];
		while ($value = mysqli_fetch_array($query)) { 
			$recipient[] = $value["Email"];
		}
		return $recipient;
	} else {
		return false;
	}
}

function findSignedCoName($signed_co) {
	global $insightDBConn;
	$sql = "SELECT CASE WHEN Branch IS NULL THEN CoName ELSE CONCAT(CoName, ' - ', Branch) END AS CoName  
		FROM tblRegisteredCo WHERE ID = $signed_co"; 
	return dbSelectColumn($insightDBConn, $sql, 0);
}

function findVendorName($vendor_code) {
	global $insightDBConn;
	$sql = "SELECT CoName FROM tblVendor WHERE EpicorCode <> '' AND EpicorCode = '$vendor_code'";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$full_name = $value["CoName"];
		} 
		return $full_name;
	} else {
		return false;
	}			
}

function findCurrencyName($currency) {
	global $insightDBConn;
	$sql = "SELECT Description FROM tblGenericCode WHERE CodeType='CurrCode' and CodeValue = '$currency'";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$full_name = $value["Description"];
		} 
		return $full_name;
	} else {
		return false;
	}			
}

function findInvoiceId($pr_id) {
	global $insightDBConn;
	$sql = "SELECT InvoiceID FROM tblISInvLine
		WHERE PRLineID IN (SELECT ID FROM tblPCReqDetail WHERE ReqID = $pr_id)";
	return dbSelectColumn($insightDBConn, $sql, 0);
}

function sendGenericEmail($recipient, $subject, $message, $cc) { 
	// require phpInc/config.inc.php
	global $webhynet_email;
	global $intranet_naming;
    global $logger;

    $logger->info("sendGenericEmail() start");

	$title_fr = "$intranet_naming System";
	$title_to = $recipient;
	$title_to[count($title_to)-1] = implode(", ", $title_to);

    if (is_array($title_to) && sizeof($title_to) > 0) {
      if (!smtp_mailcc($recipient, $title_to, $subject, $message, $webhynet_email, $title_fr, $cc))
        echo "<br>could not send email";
    } else {
      $logger->info("sendGenericEmail() skipped");
    }
}

function ISID($value) {
	return "IS".sprintf("%08d", $value);
}

function getGenericeCode() {
	global $insightDBConn;
	$sql = "SELECT CodeType, CodeValue, Description FROM tblGenericCode ORDER BY ID";
	$query = mysqli_query($insightDBConn, $sql);
	while ($value = mysqli_fetch_array($query)) {
		$generic_code[$value["CodeType"]][$value["CodeValue"]] = $value["Description"];
	}
	
	return $generic_code;
}

function getPRHeaderInfo($pr_id) {
	global $insightDBConn;
	$sql = "SELECT * FROM tblPCReqHeader WHERE ID = $pr_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		$pr_header = mysqli_fetch_array($query);
		return $pr_header;
	} else {
		return false;
	}	
}

function getPRDetailWithNewCostItem($pr_id) {
	global $insightDBConn;
	$sql = "SELECT d.OrderType, d.LineNum, d.UOM, c.ID, c.Description, c.UnitCost, c.Quantity, c.PrevID, 
		c.ItemCode, c.Make, c.ModelNum, c.PartNum, c.SerialNum, c.ReadyDate, c.StartDate, c.EndDate, c.VendorDocNum, 
		c.VendorCircuitID, c.ItemStatus, c.PONum
		FROM tblPCReqHeader h
		INNER JOIN tblPCReqDetail d ON h.ID = d.ReqID
		INNER JOIN tblPCCostItem c ON d.ID = c.ReqDetailID
		WHERE h.ID = $pr_id ORDER BY d.LineNum"; 
	$query = mysqli_query($insightDBConn, $sql);
	$details = [];
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$details[] = $value;
		}
		return $details;
	} else {
		return false;
	}
}

function getPRDetailWithNewCostItem_renew($pr_id) {
	global $insightDBConn;
	$sql = "SELECT d.OrderType, d.LineNum, d.UOM, c.ID, c.Description, c.UnitCost, c.Quantity, c.PrevID, 
		c.ItemCode, c.Make, c.ModelNum, c.PartNum, c.SerialNum, c.ReadyDate, c.StartDate, c.EndDate, c.VendorDocNum, 
		c.VendorCircuitID, c.ItemStatus, c.PONum
		FROM tblPCReqHeader h
		INNER JOIN tblPCReqDetail d ON h.ID = d.ReqID
		INNER JOIN tblPCCostItem c ON d.ID = c.ReqDetailID
		WHERE h.ID = $pr_id and d.OrderType = 'RENEW' and (d.PrevPRLineID = 0 or d.PrevPRLineID = '') ORDER BY d.LineNum"; 
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$details[] = $value;
		}
		return $details;
	} else {
		return false;
	}
}
# 18583
function handshakeEpicorOrSAP($signed_co){
	global $insightDBConn;
	//$Gateway_SignedCo = array(24, 25, 26, 27, 28, 29); // #19910
	//if (in_array($signed_co, $Gateway_SignedCo)) { // handshake SAP
	// #19910
	$sql = "SELECT count(*) FROM tblGenericCode WHERE CodeType = 'PRCheck' and CodeCat = 'SAPCO' and CodeValue = '$signed_co'";
	$query = mysqli_query($insightDBConn, $sql);

	if ($query) {
		$row = mysqli_fetch_row($query);
		if ($row[0] == 1) return 'SAP'; else return 'Epicor';
	} else {
		return 'Epicor';
	}
}

function checkHandshakeToEpicor($signed_co){
	global $insightDBConn;
	$sql = "SELECT Description FROM tblGenericCode WHERE CodeType = 'PRCheck' and CodeCat = 'POHandShake' and CodeValue = 'NonEpicor'";
	$query = mysqli_query($insightDBConn, $sql);

	while ($value = mysqli_fetch_array($query)) {
		if($value["Description"] != ""){
			$nonEpiSignCo = explode(',', $value["Description"]);
			if (in_array($signed_co, $nonEpiSignCo)) {
				return false;
			}else
				return true;
		}else
			return true;
	}
}

// added by alvin, 2014-08-06
// 29830: add ignoreBRstatus = true parameter to ignore BR status
function calculateBudgetSummary($budgetId, $PurchaseRequestId = NULL, $PRReqStatement = NULL, $GroupIDStatment = NULL, $ignoreBRstatus = false) {
	global $insightDBConn;
	//JM Include AdditionalBR  task 31982
//include_once("../../Budget/reCalculateBR.php");
 
	//$AdditionalBROpex=getAdditionalBRAmount($budgetId);	if (!$AdditionalBROpex) {$AdditionalBROpex=0;}
	/*
	$sql="SELECT ProjectName, ApprovedCapEx,(ApprovedOpEx+".$AdditionalBROpex.") as 'ApprovedOpEx', AllocatedCapEx, AllocatedOpEx, OTNo
			FROM tblBRBudget 
			WHERE ID = $budgetId ".($ignoreBRstatus? "": "AND BRStatus = 'Open' ");
	*/
	$sql="SELECT ProjectName, ApprovedCapEx, ApprovedOpEx, AllocatedCapEx, AllocatedOpEx, OTNo
			FROM tblBRBudget 


			WHERE ID = $budgetId ".($ignoreBRstatus? "": "AND BRStatus = 'Open' ");
	
	if($PRReqStatement != null) {
		$sql = $sql .'AND ID IN '. $PRReqStatement;
	}
	
	if($GroupIDStatment != null) {
		$sql = $sql .'OR ID IN '. $GroupIDStatment;
	}
		
	$DBT1_last = mysqli_query($insightDBConn, $sql);
	$DBTrow_last = null;	// ELK fix
	if($DBT1_last){
		$DBTrow_last = mysqli_fetch_array($DBT1_last);
	}
	// $DBTrow_last = mysqli_fetch_array($DBT1_last);
	$ProjectName = $DBTrow_last["ProjectName"];
	$ApprovedCapEx = $DBTrow_last["ApprovedCapEx"];
	$ApprovedOpEx = $DBTrow_last["ApprovedOpEx"];
	$AllocatedCapEx = $DBTrow_last["AllocatedCapEx"];
	$AllocatedOpEx = $DBTrow_last["AllocatedOpEx"];
	$otNo = $DBTrow_last["OTNo"];

	if($ProjectName) {
		if($otNo) {
			$sql = "SELECT ID
			FROM tblOvTrvl
			WHERE masterOT = $otNo
			ORDER BY ID";
			$result = mysqli_query($insightDBConn, $sql);
			while ($row = mysqli_fetch_array($result)) {
				$childOTNo = $row['ID'];
		
				//$sql1 = "SELECT ApprovedCapEx, (ApprovedOpEx+".$AdditionalBROpex.") as 'ApprovedOpEx'
				$sql1 = "SELECT ApprovedCapEx, ApprovedOpEx
						FROM tblBRBudget
						WHERE OTNo = $childOTNo";
				/*
				$sql1 = "SELECT ApprovedCapEx, ApprovedOpEx
						FROM tblBRBudget br
						WHERE EXISTS (
							SELECT 1
							FROM tblOvTrvl ot
							WHERE ot.ID = br.OTNo
							AND ot.masterOT = $childOTNo)";
				*/
				$result1 = mysqli_query($insightDBConn, $sql1);
				while ($row1 = mysqli_fetch_array($result1)) {
					$ApprovedCapEx = round($ApprovedCapEx + $row1["ApprovedCapEx"], 2);
					$ApprovedOpEx = round($ApprovedOpEx + $row1["ApprovedOpEx"], 2);
				}
			}
		}
		$RemainingCapEx = round($ApprovedCapEx - $AllocatedCapEx, 2);
		$RemainingOpEx = round($ApprovedOpEx - $AllocatedOpEx, 2);
		
		$CurrentCapexBal = $RemainingCapEx;
		$CurrentOpexBal = $RemainingOpEx;
		
		if($PurchaseRequestId != NULL) {
			$sql="SELECT TotalAmt_USD, Capex_USD, Opex_USD, CurrentStep
			FROM tblPCReqHeader
			WHERE ID = $PurchaseRequestId";
			$DBT1_last = mysqli_query($insightDBConn, $sql);
			$DBTrow_last = mysqli_fetch_array($DBT1_last);
			if($DBTrow_last) {
				$PR_TotalAmt_USD = $DBTrow_last ["TotalAmt_USD"];
				$Capex_USD = $DBTrow_last ["Capex_USD"];
				$Opex_USD = $DBTrow_last ["Opex_USD"];
				$currentStep = $DBTrow_last ["CurrentStep"];
			
				//echo $sql."<br>";
				/*
				 CodeValue	Description
				1	Saved
				2	Awaiting Verification
				3	Awaiting Approval
				4	Awaiting Processing
				5	Processed
				6	Cancel
				7	Denied
				8	Hold by Verifier
				9	Hold by Approver
				10	Hold by Processer
				12	Voided
				13	Awaiting 2nd Processor Verification
				14	Awaiting 1st Approver Approval
				19	Hold by 2nd Verifier
				20	Hold by 1st Approver
				*/
				if (($currentStep != 1) && ($currentStep != 6) && ($currentStep != 7) && ($currentStep != 12)) {
					//echo "submitted<br>";
					
					#JM AddtionalBR correction. BR Task 31982
					//$CurrentCapexBal = $RemainingCapEx;
					//$CurrentOpexBal = $RemainingOpEx;
					 
					#Original
					$CurrentCapexBal = $RemainingCapEx + $Capex_USD;
					$CurrentOpexBal = $RemainingOpEx + $Opex_USD;
				} else {
					//echo "not yet submitted" . $Capex_USD . $Opex_USD . "<br>";
					#JM AdditionalBR task 31982
					#$CurrentCapexBal = $RemainingCapEx + $Capex_USD;
					#$CurrentOpexBal = $RemainingOpEx + $Opex_USD;
					
					#original
					$CurrentCapexBal = $RemainingCapEx;
					$CurrentOpexBal = $RemainingOpEx;
					
					$RemainingCapEx = $RemainingCapEx - $Capex_USD;
					$RemainingOpEx = $RemainingOpEx - $Opex_USD;
				}
			}
		}
		
		/*
		 Capex (USD) Opex (USD)
		Approved 		1,000.00 	1,280.00
		Current Balance 1,000.00 	0.00
		New Balance		1,000.00 	0.00
		*/
		 #JM AddtionalBR correction. BR Task 31982
		/*if($currentStep==1){
			
			$sqlOpex="SELECT SUM(UnitCost*Quantity) AS 'OpexUnitCost',(SELECT ExRate_USD FROM tblPCReqHeader WHERE ID=tblPCReqDetail.ReqID) AS  'ExRate_USD' FROM tblPCReqDetail WHERE BudgetType='Opex'  AND ReqID={$PurchaseRequestId}";
			$sqlOpex = mysqli_query($insightDBConn, $sqlOpex);
			$OpexRow = mysqli_fetch_array($sqlOpex);
			
			
			$TotalOpexUSD=$OpexRow['OpexUnitCost']*$OpexRow['ExRate_USD'];
		
			$sqlCapex="SELECT SUM(UnitCost*Quantity) AS 'CapexUnitCost',(SELECT ExRate_USD FROM tblPCReqHeader WHERE ID=tblPCReqDetail.ReqID) AS  'ExRate_USD' FROM tblPCReqDetail WHERE BudgetType='Capex'  AND ReqID={$PurchaseRequestId}";
			$sqlCapex = mysqli_query($insightDBConn, $sqlCapex);
			$CapexRow = mysqli_fetch_array($sqlCapex);
			
			
			$TotalCapexUSD=$CapexRow['OpexUnitCost']*$CapexRow['ExRate_USD'];
		} #JM AddtionalBR correction. BR Task 31982 end
		*/
		$resultArr = [];
		$resultArr[0][0] = $ApprovedCapEx;
		$resultArr[0][1] = $ApprovedOpEx;
		$resultArr[1][0] = $CurrentCapexBal;
		$resultArr[1][1] = $CurrentOpexBal;
		//$resultArr[1][0] = $CurrentCapexBal-$TotalCapexUSD; #JM AddtionalBR correction. BR Task 31982
		//$resultArr[1][1] = $CurrentOpexBal-$TotalOpexUSD;#JM AddtionalBR correction. BR Task 31982
		$resultArr[2][0] = $RemainingCapEx;
		$resultArr[2][1] = $RemainingOpEx;
		return $resultArr;
	}else{
		return null;
	}
}
// end added by alvin, 2014-08-06

function encodeString($value) {
	return str_replace(['\\', '/', '"', "\r", "\n", "\b", "\f", "\t"], 
	                             ['\\\\', '\/', '\"', '\r', '\n', '\b', '\f', '\t'], $value);
}
