<?php

/*
		=======================================================================================================
		php 7 upgrade project
		Modified by Felix 20200806
		=======================================================================================================

	*/

function SAID($value)
{
	return "SA" . str_pad($value, 10, "0", STR_PAD_LEFT);
}

function padSAID($value)
{
	return "SA" . str_pad($value, 10, "0", STR_PAD_LEFT);
}

function SRID($value)
{
	return "SR" . str_pad($value, 6, "0", STR_PAD_LEFT);
}

function RFQID($value)
{
	return "SP" . str_pad($value, 6, "0", STR_PAD_LEFT);
}

function RID($value)
{
	return "R" . str_pad($value, 4, "0", STR_PAD_LEFT);
}

function Request_ID($value)
{
	global $insightDBConn;
	$SQL = "Select ProjectID, LineNum from tblRFQ_Request where ID = '$value'";
	$rfq_res = mysqli_query($insightDBConn, $SQL);
	$rfq_row = mysqli_fetch_object($rfq_res);
	return RFQID($rfq_row->ProjectID) . "-" . RID($rfq_row->LineNum);	//RFQID() found in /Lib/common.inc.php
}

function INID($value)
{
	return "IN" . str_pad($value, 10, "0", STR_PAD_LEFT);
}

function updateInventoryStatus($ID, $Status, $ActionDate, $Description, $Attachment, $PHP_AUTH_USER, $LogDateTime)
{
	global $insightDBConn;
	global $debug;
	$sql = "
			INSERT INTO tblISDEventLog 
			(ID,LevelInd,ReferenceID,LogDate,LogUser,DocType,Action,Description,Attachment) VALUES 
			(NULL,'InvStatus','$ID','$LogDateTime','$PHP_AUTH_USER','$Status','$ActionDate','$Description','$Attachment')
		";
	$result = mysqli_query($insightDBConn, $sql);
	if (!$result) {
		die('Inventory Status Log Insert Fail - Invalid query: ' . mysqli_error($insightDBConn));
	}

	$sql = "
			UPDATE tblInventory SET InvStatusID = '$Status', LastUpdateBy = '$PHP_AUTH_USER', LastUpdateDate = '$LogDateTime' 
			WHERE ID = '$ID'
		";
	if ($debug) {
		echo $sql . "<br/>";
		return;
	}
	// execute the update query
	$result = mysqli_query($insightDBConn, $sql);
	// check update correctness
	if (!$result) {
		die('Inventory Update Fail - Invalid query: ' . mysqli_error($insightDBConn));
	}
}

function UpdateInventory($tmp_InventoryID, $tmp_ID, $tmp_ServiceStatusID)
{
	global $insightDBConn;
	global $debug;
	if ($tmp_ServiceStatusID <> '') {
		$query = mysqli_query($insightDBConn, "
				select Description from tblGenericCode 
				where CodeType = 'InvStatus' and CodeValue = '$tmp_ServiceStatusID'
			");
		$inv_row = mysqli_fetch_object($query);
		$InvStatus_Desc = $inv_row->Description;
	}
	$Description = "Inventory #$tmp_InventoryID status changed to $InvStatus_Desc by Service Management #$tmp_ID";

	$dateFormat = date("Y-m-d H:i:s", time());

	// function path : function_inventory.php
	$LogUser = 'insight';
	if ($debug) {
		echo 'updateInventoryStatus( ' . $tmp_InventoryID . ', ' . $tmp_ServiceStatusID . ', ' . $dateFormat . ', ' . $Description . ', NULL, ' . $LogUser . ', ' . $dateFormat . ')<br>';
	}
	updateInventoryStatus($tmp_InventoryID, $tmp_ServiceStatusID, $dateFormat, $Description, NULL, $LogUser, $dateFormat);
}

function UpdateSA($SAID, $SA_Status)
{
	global $insightDBConn;
	//Update service status 
	$SQL = "
			Update tblService set ServiceStatusID = '$SA_Status', ReserveDate = NULL 
			where ID = '$SAID'
		";
	//echo "<BR>".$SQL;
	if (!mysqli_query($insightDBConn, $SQL)) {
		echo "<BR>Update tblService error - " . mysqli_error($insightDBConn);
		return 0;
	} else {
		return 1;
	}
}

function __getInventoryRow($ISD_ID)
{
	global $insightDBConn;
	$sql = "
			SELECT *, 
				date_format( WarrantySdate, '%d-%b-%Y' ) AS WarrantySdate,
				date_format( WarrantyEdate, '%d-%b-%Y' ) AS WarrantyEdate,
				date_format( CreateDate, '%d-%b-%Y %H:%i:%s' ) AS CreateDate,
				date_format( LastUpdateDate, '%d-%b-%Y %H:%i:%s' ) AS LastUpdateDate 
			FROM tblInventory 
			WHERE ID = '$ISD_ID'
		";
	$query = mysqli_query($insightDBConn, $sql);
	//echo $sql;
	while ($value = mysqli_fetch_object($query)) {
		$oResult = $value;
	}
	return $oResult;
}

function __covertToSameUnit($curDataRate, $curDataRateUnit, $curMultiplier)
{
	switch ($curDataRateUnit) {
		case 'Gbps':
			$newDataRate = $curDataRate * 1000000;
			$newDataRateUnit = 'Kbps';
			break;
		case 'Mbps':
			$newDataRate = $curDataRate * 1000;
			$newDataRateUnit = 'Kbps';
			break;
		case 'Kbps':
			$newDataRate = $curDataRate;
			$newDataRateUnit = 'Kbps';
			break;
		default:
			$newDataRate = $curDataRate;
			$newDataRateUnit = $curDataRateUnit;
			break;
	}

	if ($curMultiplier > 0) {
		$newDataRate = $newDataRate * $curMultiplier;
	}
	return ['DataRate' => $newDataRate, 'DataRateUnit' => $newDataRateUnit];
}

function __getSAAssignedObj($invID)
{
	global $insightDBConn;
	$sql = "
			SELECT * 
			FROM tblService 
			WHERE ServiceStatusID in ('ASSIGNED', 'CONFIRMED') AND InventoryID = '$invID'
		";
	//echo "<br>".$sql;
	$result = mysqli_query($insightDBConn, $sql);
	return $result;
}

function __getSAReservedObj($invID)
{
	global $insightDBConn;
	$sql = "
			SELECT * 
			FROM tblService 
			WHERE ServiceStatusID in ('RESERVED') AND InventoryID = '$invID'
		";
	//echo "<br>".$sql;
	$result = mysqli_query($insightDBConn, $sql);
	return $result;
}

function __checkInvUtilization($invID, $showMessage, $excludeSAID = -1)
{
	global $insightDBConn;
	$InvDateRateInKbps = $totalAssignedDataRate = $totalReservedDataRate = $AssignedCap = $ReservedCap = 0;
	$newInvStatus = AVAILABLE;
	$e_message = "";

	$invRec = __getInventoryRow($invID);
	$oldInvStatus = $invRec->InvStatusID;
	$cusInvDateRateUnit = $invRec->DataRateUnit;

	$e_message .= "<br> Inventory ID = " . $invID . " / Current Status =" . $oldInvStatus;

	if ($oldInvStatus == ASSIGNED || $oldInvStatus == AVAILABLE || $oldInvStatus == CONFIRMED || $oldInvStatus == RESERVED) {
		$DataRateAry = __covertToSameUnit($invRec->DataRate, $invRec->DataRateUnit, $invRec->Multiplier);
		$InvDateRate = $DataRateAry["DataRate"];
		$InvDateRateUnit = $DataRateAry["DataRateUnit"];
		$e_message .= "<br> Inventory DataRate " . $InvDateRate . " " . $InvDateRateUnit . " (included Multiplier x " . $invRec->Multiplier . ")";

		$saAssignedRec = __getSAAssignedObj($invID);
		while ($row = mysqli_fetch_object($saAssignedRec)) {
			$DataRateAry = __covertToSameUnit($row->DataRate, $row->DataRateUnit, 0);
			$SAdataRate = $DataRateAry["DataRate"];
			$SAdateRateUnit = $DataRateAry["DataRateUnit"];
			//echo "<br>SA ID (Assigned/Confirmed) :". $row->ID . " /Rate: ". $SAdataRate . " /Unit: ". $SAdateRateUnit;
			if ($SAdateRateUnit == $InvDateRateUnit && $row->ID <> $excludeSAID) {
				$totalAssignedDataRate = $totalAssignedDataRate + $SAdataRate;
				$e_message .= "<br>SA ID (Assigned/Confirmed) :" . $row->ID . " /Rate: " . $SAdataRate . " /Unit: " . $SAdateRateUnit;
			}
		}
		$AssignedCap = $totalAssignedDataRate / $InvDateRate;
		$AssignedCap1 = 1 - $AssignedCap;
		$AssignedRemainCap = $InvDateRate - $totalAssignedDataRate;

		$saReservedRec = __getSAReservedObj($invID);
		while ($row = mysqli_fetch_object($saReservedRec)) {
			$DataRateAry = __covertToSameUnit($row->DataRate, $row->DataRateUnit, 0);
			$SAdataRate = $DataRateAry["DataRate"];
			$SAdateRateUnit = $DataRateAry["DataRateUnit"];
			//echo "<br>SA (Reserved):". $row->ID . " /Rate: ". $SAdataRate . " /Unit: ". $SAdateRateUnit;
			if ($SAdateRateUnit ==  $InvDateRateUnit  && $row->ID <> $excludeSAID) {
				$totalReservedDataRate = $totalReservedDataRate + $SAdataRate;
				$e_message .= "<br>SA (Reserved):" . $row->ID . " /Rate: " . $SAdataRate . " /Unit: " . $SAdateRateUnit;
			}
		}
		$ReservedCap = $totalReservedDataRate / $InvDateRate;
		$ReservedCap1 = 1 - $ReservedCap;
		$ReservedRemainCap = $InvDateRate - $totalReservedDataRate;

		if ($AssignedCap >= 1) {   // (=100%)
			$newInvStatus = ASSIGNED;
		} elseif ($AssignedCap < 1 && $AssignedCap  > 0) {  //  (<100%)
			$newInvStatus = AVAILABLE;
		} elseif ($AssignedCap == 0) {   // (=0%)
			if ($ReservedCap  >= 1) {   // (=100%)
				$newInvStatus = RESERVED;
			} else { //($ReservedCap < 1 && $ReservedCap > 0 || $ReservedCap == 0)   // (<100% or 0%)
				$newInvStatus = AVAILABLE;
			}
		}
	}

	$AvailableCap = ($totalAssignedDataRate + $totalReservedDataRate) / $InvDateRate;

	if ($showMessage) echo $e_message;
	$resultAry = [["InvStatus" => ASSIGNED, "UsedPercent" => $AssignedCap * 100, "RemainCap" => $AssignedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap1 * 100, "UsedCap" => $totalAssignedDataRate, "CurInvDataRateUnit" => $cusInvDateRateUnit], ["InvStatus" => RESERVED, "UsedPercent" => $ReservedCap * 100, "RemainCap" => $ReservedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $ReservedCap1 * 100, "UsedCap" => $totalReservedDataRate, "CurInvDataRateUnit" => $cusInvDateRateUnit], ["InvStatus" => AVAILABLE, "UsedPercent" => 100 - ($AssignedCap * 100), "RemainCap" => $totalAssignedDataRate, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap * 100, "UsedCap" => $InvDateRate - $totalAssignedDataRate, "CurInvDataRateUnit" => $cusInvDateRateUnit]];
	return $resultAry;
}

function sendEmail_SA($recipient, $subject, $message, $cc = null, $attachment = null)
{

	// for standardization
	// this function replaced by _sendEmail already, please don't use it


	// if (debug) echo '<br> sendEmail_SA(' . 	 implode(", ",$recipient) . ', ' . 
	// $subject . ', ' . $message . ', ' .  implode(", ",$cc) . ', ' . $attachment . ')<br>';
	if (!$recipient) return false;

	// require phpInc/config.inc.php
	global $webhynet_email;
	global $intranet_naming;
	global $ATTACH_SAVE_URL;

	$title_fr = "$intranet_naming System";
	$title_to = $recipient;
	$title_to[count($title_to) - 1] = implode(", ", $title_to);

	$sent = smtp_mailcc($recipient, $title_to, $subject, $message, $webhynet_email, $title_fr, $cc);
	if ($sent) return true;
}

function Email_4_Reminder($ServiceRefID, $ReserveCount_Left, $ReserveDate)
{
	global $insightDBConn;
	global $debug;
	// echo '<br><br>Email_4_Reminder()...' . $ServiceRefID ."/". $ReserveCount_Left ."/". $ $ReserveDate;
	//message
	$sql = "
			SELECT 
				tblService.ID as SAID, tblService.InventoryID, tblInventory.InventoryCode 
			from tblService, tblInventory
			WHERE 
			tblService.InventoryID = tblInventory.ID and
			ServiceStatusID = 'RESERVED' AND 
			ServiceType = 'Customer_SR' AND 
			ServiceRefID = '$ServiceRefID'
		";
	$res = mysqli_query($insightDBConn, $sql);
	$said_str = "";
	$inv_str = "";
	$message = "Please note that the following Reserved SA for SR$ServiceRefID are going to be expired in 5 days. Please take further actions when appropriate.\r\n\n";

	while ($row = mysqli_fetch_object($res)) {

		if ($said_str) $said_str .= ",";
		$said_str .= $row->SAID;
		$tmpSAID = SAID($row->SAID);

		$tmpInventoryID = $row->InventoryID;
		if ($inv_str) $inv_str .= ",";
		$inv_str .= $row->InventoryID;
		$tmpInventoryCode = $row->InventoryCode;

		$message .= "SAID : $tmpSAID\r\n";
		$message .= "Reserve Date : $ReserveDate\r\n";
		$message .= "Inventory ID & Inventory Code : $tmpInventoryID - $tmpInventoryCode\r\n\n";
	}

	//Get Initiator
	if ($said_str) {

		$sql = "
				Select 
					distinct Initiator, Email 
				from tblServiceXInitiator, tblStaffInfo 
				where 
				tblServiceXInitiator.Initiator = tblStaffInfo.LoginName and 
				tblServiceXInitiator.SAID in ($said_str)
			";
		$res = mysqli_query($insightDBConn, $sql);
		while ($row = mysqli_fetch_object($res)) {
			$cc_emails[] = $row->Email;
		}
	}

	//Get MACD admin
	if ($inv_str) {
		$sql = "
				SELECT 
					distinct tblGenericCode.Description as MACD_Email, tblGenericCode.CodeValue 
				from tblInventory, tblGenericCode 
				WHERE 
				tblInventory.MACDParty = tblGenericCode.CodeValue and 
				tblGenericCode.CodeType = 'MACDEmail' and 
				tblInventory.ID in ($inv_str)
			";
		$res = mysqli_query($insightDBConn, $sql);
		while ($row = mysqli_fetch_object($res)) {
			$to_emails[] = $row->MACD_Email;
		}
	}

	// subject
	$subject = "Service Assignment Reminder : Your SA reservation for SR$ServiceRefID will be expired soon.";

	/*
			$send_result = sendEmail_SA($to_emails, $subject, $message, $cc_emails);
			if(!$send_result){
				echo "<BR>Send reminder error!";
			}else{
				echo "<BR>Reminder of SR$ServiceRefID is sent sucessfully!";
			}
		*/
	/*
			if ($debug){
				$mailto = array("cs-kklung@pccwglobal.com");
				$emailCC = array();
			}else{
				$mailto = $to_emails;
				$emailCC =  $cc_emails;
			}
		*/

	$is_Production = isProduction();
	if ($is_Production == 1) {
		$mailto = $to_emails;
		$emailCC =  $cc_emails;
	} else {
		$mailto = ["valenswong@pccwglobal.com"];
		$emailCC = [];
	}

	$bdy_message = str_replace("\r\n", "<br>", $message);
	$bdy_message = str_replace("\n", "<br>", $bdy_message);
	$att_file = [];
	//$emailCC = array();

	$send_mail_status = _sendEmail($mailto, $subject, $bdy_message, $emailCC, $att_file);

	if (!$send_mail_status) {
		echo "<BR>Send reminder error!";
	} else {
		echo "<BR>Reminder of SR$ServiceRefID is sent sucessfully!";
	}
}

function Email_error($aryErrors)
{
	global $insightDBConn;
	global $debug;
	if (empty($aryErrors)) {
		echo 'NO ERROR, skip sending email.';
		return;
	}

	$message = "";
	if ($debug) {
		// echo '<br>' . print_r ($aryErrors) . '<br>';
		echo '<br>SRID=>' . $aryErrors[0][0];
		echo '|SAID=>' . $aryErrors[0][1];
		echo '|InventoryID=>' . $aryErrors[0][2];
		echo '|SAToStatus=>' . $aryErrors[0][3];
		echo '|InventoryCode=>' . $aryErrors[0][4];
		echo '|SAStatus=>' . $aryErrors[0][5];
		echo '|invStatus=>' . $aryErrors[0][6];
		echo '|invSDH=>' . $aryErrors[0][7];
		//echo '|errmsg=>'. $aryErrors[0][8];
	}

	for ($row = 0; $row < count($aryErrors); $row++) {
		$tmp_SR = $aryErrors[$row][0];
		$tmp_SA = $aryErrors[$row][1];
		$tmp_invID = $aryErrors[$row][2];
		$tmp_SAToStatus = $aryErrors[$row][3];
		$tmp_invCode = $aryErrors[$row][4];
		$tmp_SAStatus = $aryErrors[$row][5];
		$tmp_invStatus = $aryErrors[$row][6];
		$tmp_sdh = $aryErrors[0][7];
		$tmp_errmsg = $aryErrors[$row][8];
		$said_str = "";
		$inv_str = "";

		$query = mysqli_query($insightDBConn, "
				Select Description, CodeValue from tblGenericCode where CodeType = 'ServStatus' and CodeValue = '$tmp_SAToStatus'
			");
		$inv_row = mysqli_fetch_object($query);
		$Next_SA_Status = $inv_row->Description;
		//$message .= "\nPlease note that the following SA for SR$tmp_SR cannot change to $Next_SA_Status.\r\n";

		if ($said_str) $said_str .= ",";
		$said_str .= $tmp_SA;

		$tmpSAID = padSAID($tmp_SA);

		$tmpInventoryID = $tmp_invID;
		if ($inv_str) $inv_str .= ",";
		$inv_str .= $tmpInventoryID;
		$tmpInventoryCode = $tmp_invCode;

		if ($tmp_sdh == 0) {
			$tmp_sdh_desc = 'Non-SDH';
		} else {
			$tmp_sdh_desc = 'SDH';
		}

		$message .= "======\r\n";
		$message .= "SR ID: $tmp_SR\r\n";
		$message .= "SA ID: $tmpSAID\r\n";
		$message .= "SA Status: $tmp_SAStatus\r\n";
		$message .= "Inventory ID: $tmp_invID\r\n";
		$message .= "Inventory Code: $tmpInventoryCode\r\n";
		$message .= "isSDH: $tmp_sdh_desc\r\n";
		$message .= "Inventory Status: $tmp_invStatus\r\n";
		$message .= "Error Message: $tmp_errmsg\r\n\n";
		//if (debug)  echo $tmp_errmsg . '<br>';
	}

	$cc_emails = NULL;
	// if (debug) echo '<br>CC_emails =>'.$said_str;
	if ($said_str) {
		$sql = "
				select distinct Initiator, Email
				from tblServiceXInitiator, tblStaffInfo
				where tblServiceXInitiator.Initiator = tblStaffInfo.LoginName and tblServiceXInitiator.SAID in ($said_str)
			";
		//if (debug) echo $sql . '<br>';
		$res = mysqli_query($insightDBConn, $sql);
		while ($row = mysqli_fetch_object($res)) {
			$cc_emails[] = $row->Email;
			if ($debug) {
				echo "<BR>CC Email : " . $row->Email . "-" . $row->Initiator;
			}
		}
	}

	$to_emails = NULL;
	// if (debug) echo '<br>To_emails =>'.$inv_str;
	if ($inv_str) {
		$sql = "
				SELECT distinct b.Description as MACD_Email, b.CodeValue 
				from tblInventory a, tblGenericCode b 
				WHERE a.MACDParty = b.CodeValue and 
				b.CodeType = 'MACDEmail' AND 
				a.ID in ($inv_str)
			";
		$res = mysqli_query($insightDBConn, $sql);
		while ($row = mysqli_fetch_object($res)) {
			if ($debug) {
				echo "<BR>To Email : " . $row->Email . "-" . $row->MACD_Email;
			}
			$to_emails[] = $row->MACD_Email;
		}
	}
	$email_subject = "Service Assignment Notice : Auto-assignment failed to update status to $Next_SA_Status.";
	/*
			
			$send_result = sendEmail_SA($to_emails, $email_subject, $message, $cc_emails);
			if(!$send_result){
				echo "<BR>Send error email for SA=$Next_SA_Status case error!";
			}else{
				echo "<BR>SA of SR$ref_row->SRID cannot be updated to $Next_SA_Status. Error email is sent to initiator and MACD party!<br>";
			}
		*/

	/*
			if ($debug){
				$mailto = array("cs-kklung@pccwglobal.com");
				$emailCC = array();
			}else{
				$mailto = $to_emails;
				$emailCC =  $cc_emails;
			}
		*/

	$is_Production = isProduction();
	if ($is_Production == 1) {
		$mailto = $to_emails;
		$emailCC =  $cc_emails;
	} else {
		$mailto = ["valenswong@pccwglobal.com", "klaw@pccwglobal.com"];
		$emailCC = [];
	}

	$subject = $email_subject;
	$bdy_message = str_replace("\r\n", "<br>", $message);
	$bdy_message = str_replace("\n", "<br>", $bdy_message);
	$att_file = [];
	//$emailCC = array();

	$send_mail_status = _sendEmail($mailto, $subject, $bdy_message, $emailCC, $att_file);

	if (!$send_mail_status) { //Fail
		echo "<BR>Send error email for SA=$Next_SA_Status case error!";
	} else {
		//echo "<BR>SA of SR$ref_row->SRID cannot be updated to $Next_SA_Status. Error email is sent to initiator and MACD party!<br>";
		echo "<BR>SA of SR cannot be updated to $Next_SA_Status. Error email is sent to initiator and MACD party!<br>";
	}
}

function getChannel($InventoryID, $J, $K_cnt, $TS_cnt)
{
	global $insightDBConn;
	//echo "\ngetChannel " .$InventoryID . ' ' . $J . ' ' . $K_cnt . ' ' . $TS_cnt;	

	if ($K_cnt == '' || $K_cnt == null) {
		$K = 0;
	} else {
		$K = $K_cnt;
	}
	if ($TS_cnt == '' || $TS_cnt == null) {
		$TS = 0;
	} else {
		$TS = $TS_cnt;
	}

	$where_str = "
			(J_Count = '$J' and KLM_Count = '$K' and 64KTS_Count = '$TS') OR 
			(J_Count = '$J' and KLM_Count = '$K' and 64KTS_Count = '0') OR 
			(J_Count = '$J' and KLM_Count = '0' and 64KTS_Count = '0') 
		";

	if ($TS == '0') {
		$where_str .= " OR (J_Count = '$J' and KLM_Count = '$K' )";
	}

	if ($K == '0') {
		$where_str .= " OR (J_Count = '$J' )";
	}

	$sql_str = "
			Select 
			x.id said, x.servicestatusid, count(x.id) total_count, concat(x.ServiceType,' - ',x.ServiceRefID) AS Service
			from tblService x
			where id in (
				SELECT b.SAID 
				FROM tblService a, tblServiceXChannelNumber b
				WHERE a.ID = b.SAID and 
					a.servicestatusid in ('ASSIGNED','CONFIRMED','RESERVED') and 
					a.InventoryID = '$InventoryID' AND ( $where_str )
			) 
			group by x.id, x.servicestatusid
		";
	//echo "<br>\n".$sql_str;
	$res = mysqli_query($insightDBConn, $sql_str);
	return $res;
}

function checkUsedChannel($invID, $J, $K, $TS, $excludeSAID = -1)
{
	$assignCnt = $reservedCnt = $avaiableCnt = 0;
	$returnObjs = getChannel($invID, $J, $K, $TS);
	$InUsedService = "";
	//if (mysqli_num_rows($returnObjs) > 0) {
	while ($row = mysqli_fetch_object($returnObjs)) {
		//echo "\n". $row->servicestatusid ;
		if ($row->said !== $excludeSAID) {
			if ($row->servicestatusid == "ASSIGNED" || $row->servicestatusid == "CONFIRMED") $assignCnt++;
			elseif ($row->servicestatusid == "RESERVED") $reservedCnt++;
			$InUsedService = $row->Service;
		} else $avaiableCnt++;
	}

	//$result = array ('ASSIGNED' => $assignCnt, 'RESERVED' => $reservedCnt, 'AVAILABLE' => $avaiableCnt);
	$result = [$assignCnt, $reservedCnt, $avaiableCnt, $InUsedService];
	//print_r ($result);
	return $result;
}

function getChannel_OTN($InventoryID, $ODU_lvl, $ODU_ID)
{
	global $insightDBConn;
	$where_str = "$ODU_lvl = $ODU_ID";

	$sql_str = "
			select 
				x.id said, x.servicestatusid, count(x.id) total_count, concat(x.ServiceType,' - ',x.ServiceRefID) AS Service
			from tblService x
			where id in (
				SELECT 
					b.SAID 
				FROM tblService a, tblServiceXChannelNumber b
				WHERE 
				a.ID = b.SAID and a.servicestatusid in ('ASSIGNED','CONFIRMED','RESERVED') AND 
				a.InventoryID = '$InventoryID' AND ( $where_str )
			)
			group by x.id, x.servicestatusid
		";
	//echo "<br>$sql_str<br>";
	$res = mysqli_query($insightDBConn, $sql_str);
	return $res;
}

function checkUsedChannel_OTN($invID, $ODU_lvl, $ODU_ID, $excludeSAID = -1)
{
	$assignCnt = $reservedCnt = $avaiableCnt = 0;
	$returnObjs = getChannel_OTN($invID, $ODU_lvl, $ODU_ID);
	//if (mysqli_num_rows($returnObjs) > 0) {
	while ($row = mysqli_fetch_object($returnObjs)) {
		//echo "\n". $row->servicestatusid ;
		if ($row->said !== $excludeSAID) {
			if ($row->servicestatusid == "ASSIGNED" || $row->servicestatusid == "CONFIRMED") {
				$assignCnt++;
			} elseif ($row->servicestatusid == "RESERVED") {
				$reservedCnt++;
			}
			$InUsedService = $row->Service;
		}
	}
	//} else $avaiableCnt++; 

	//$result = array ('ASSIGNED' => $assignCnt, 'RESERVED' => $reservedCnt, 'AVAILABLE' => $avaiableCnt);
	$result = [$assignCnt, $reservedCnt, $avaiableCnt, $InUsedService];
	//echo"<br>result$result<br>";
	//var_dump($result);
	return $result;
}


function get_inv_location($_service_type, $_service_id, $activeplan_or_pool)
{
	global $insightDBConn;
	$All_INV_LOCATION = [];

	$the_service_type = "";
	switch ($_service_type) {
		case "CUSTOMER_SR":
			$the_service_type = "CUSTOMER_SR";
			break;
		case "INVENTORY":
		case "IC":
		case "EC":
		case "RP":
			$the_service_type = "INVENTORY";
			break;
		case "CCMS":
			$the_service_type = "";
			break;
		default:
			//$the_service_type = "INVENTORY";
			break;
	}

	$where_cond = $where_cond_1 = $where_cond_2 = "";
	if ($the_service_type) {
		$where_cond_1 = "ServiceType = '$the_service_type' and ";
		$where_cond_2 = "s.ServiceType = '$the_service_type' and ";
	}

	//$tmp_country = $tmp_city = $tmp_site = array();

	//$the_inv_list = implode(",",$inv_list_array);
	if ($activeplan_or_pool == 'activeplan') {

		$q_active_plan = "
				SELECT ID FROM tblServicePlanHeader where $where_cond_1 ServiceRefID = '$_service_id' and 
				Status = 'ACTIVE'
			";
		$q_result = mysqli_query($insightDBConn, $q_active_plan);
		if ($q_result) {
			$q_result_cnt = mysqli_num_rows($q_result);
		}

		$active_plan_id = "";
		if ($q_result_cnt == 1) {
			$q_value = mysqli_fetch_object($q_result);
			$active_plan_id = $q_value->ID;
		}

		$SQL_inv_list = "
				SELECT 
					pd.PlanID, pd.SAID, pd.Sequence, pd.Sequence_X, 
					s.InventoryID, s.ServiceStatusID, 
					i.InventoryCode, i.VendorCircuitID, i.Parent, i.ItemCat, i.ItemSubCat, i.Nomenclature, i.AddCatType, i.AddCat, i.InvStatusID, 
					IFNULL(cy1.CountryName,'') ssCountryName, 
					IFNULL(cy2.CountryName,'') saCountryName, 
					IFNULL(cy3.CountryName,'') sbCountryName, 
					IFNULL(c1.CountryID,'') ssCountryID, IFNULL(c1.CityName,'') ssCityName, IFNULL(e1.Name,'') Site, 
					IFNULL(c2.CountryID,'') saCountryID, IFNULL(c2.CityName,'') saCityName, IFNULL(e2.Name,'') ASite,
					IFNULL(c3.CountryID,'') sbCountryID, IFNULL(c3.CityName,'') sbCityName, IFNULL(e3.Name,'') BSite
				FROM tblServicePlanDetails pd 
				left join tblService s on s.ID = pd.SAID 
				left join tblInventory i on i.ID = s.InventoryID 
				left join tblAddrMap a1 on a1.LevelInd = 'Inventory' and a1.LevelID = rpad(i.ID,100,' ') and a1.Status = 'Active' and a1.AddressType = 'Site' and a1.AddressID
				left join tblAddrMap b1 FORCE INDEX (tblAddrMap_IDX3) on b1.AddressType = 'Pop site' and b1.AddressID = a1.AddressID and b1.Status = 'Active' and b1.LevelInd = 'Entity' 
				left join tblEntity e1 on e1.ID = b1.LevelID 
				left join tblAddrMaster m1 on m1.ID = b1.AddressID 
				left join tblCity c1 on c1.CountryID = m1.CountryID and c1.ID = m1.CityCode 
				left join tblCountry cy1 on cy1.ID = c1.CountryID
				
				left join tblAddrMap a2 on a2.LevelInd = 'Inventory' and a2.LevelID = rpad(i.ID,100,' ') and a2.Status = 'Active' and a2.AddressType = 'ASite' and a2.AddressID
				left join tblAddrMap b2 FORCE INDEX (tblAddrMap_IDX3) on b2.AddressType = 'Pop site' and b2.AddressID = a2.AddressID and b2.Status = 'Active' and b2.LevelInd = 'Entity' 
				left join tblEntity e2 on e2.ID = b2.LevelID 
				left join tblAddrMaster m2 on m2.ID = b2.AddressID 
				left join tblCity c2 on c2.CountryID = m2.CountryID and c2.ID = m2.CityCode 
				left join tblCountry cy2 on cy2.ID = c2.CountryID
				
				left join tblAddrMap a3 on a3.LevelInd = 'Inventory' and a3.LevelID = rpad(i.ID,100,' ') and a3.Status = 'Active' and a3.AddressType = 'BSite' and a3.AddressID
				left join tblAddrMap b3 FORCE INDEX (tblAddrMap_IDX3) on b3.AddressType = 'Pop site' and b3.AddressID = a3.AddressID and b3.Status = 'Active' and b3.LevelInd = 'Entity' 
				left join tblEntity e3 on e3.ID = b3.LevelID 
				left join tblAddrMaster m3 on m3.ID = b3.AddressID 
				left join tblCity c3 on c3.CountryID = m3.CountryID and c3.ID = m3.CityCode 
				left join tblCountry cy3 on cy3.ID = c3.CountryID
				where pd.PlanID = $active_plan_id and 
				s.ServiceStatusID in ('ASSIGNED', 'RESERVED', 'CONFIRMED') and 
				i.InvStatusID <> 'DECOM' 
			";
	} else {
		$active_plan_id = 999999;
		$SQL_inv_list = "
				SELECT 
					'POOL' PlanID, s.ID SAID, s.Sequence, '' Sequence_X, 
					s.InventoryID, s.ServiceStatusID, 
					i.InventoryCode, i.VendorCircuitID, i.Parent, i.ItemCat, i.ItemSubCat, i.Nomenclature, i.AddCatType, i.AddCat, i.InvStatusID, 
					IFNULL(cy1.CountryName,'') ssCountryName, 
					IFNULL(cy2.CountryName,'') saCountryName, 
					IFNULL(cy3.CountryName,'') sbCountryName, 
					IFNULL(c1.CountryID,'') ssCountryID, IFNULL(c1.CityName,'') ssCityName, IFNULL(e1.Name,'') Site, 
					IFNULL(c2.CountryID,'') saCountryID, IFNULL(c2.CityName,'') saCityName, IFNULL(e2.Name,'') ASite,
					IFNULL(c3.CountryID,'') sbCountryID, IFNULL(c3.CityName,'') sbCityName, IFNULL(e3.Name,'') BSite
				from tblService s 
				left join tblInventory i on i.ID = s.InventoryID 
				left join tblAddrMap a1 on a1.LevelInd = 'Inventory' and a1.LevelID = rpad(i.ID,100,' ') and a1.Status = 'Active' and a1.AddressType = 'Site' and a1.AddressID
				left join tblAddrMap b1 FORCE INDEX (tblAddrMap_IDX3) on b1.AddressType = 'Pop site' and b1.AddressID = a1.AddressID and b1.Status = 'Active' and b1.LevelInd = 'Entity' 
				left join tblEntity e1 on e1.ID = b1.LevelID 
				left join tblAddrMaster m1 on m1.ID = b1.AddressID 
				left join tblCity c1 on c1.CountryID = m1.CountryID and c1.ID = m1.CityCode 
				left join tblCountry cy1 on cy1.ID = c1.CountryID
				
				left join tblAddrMap a2 on a2.LevelInd = 'Inventory' and a2.LevelID = rpad(i.ID,100,' ') and a2.Status = 'Active' and a2.AddressType = 'ASite' and a2.AddressID
				left join tblAddrMap b2 FORCE INDEX (tblAddrMap_IDX3) on b2.AddressType = 'Pop site' and b2.AddressID = a2.AddressID and b2.Status = 'Active' and b2.LevelInd = 'Entity' 
				left join tblEntity e2 on e2.ID = b2.LevelID 
				left join tblAddrMaster m2 on m2.ID = b2.AddressID 
				left join tblCity c2 on c2.CountryID = m2.CountryID and c2.ID = m2.CityCode 
				left join tblCountry cy2 on cy2.ID = c2.CountryID
				
				left join tblAddrMap a3 on a3.LevelInd = 'Inventory' and a3.LevelID = rpad(i.ID,100,' ') and a3.Status = 'Active' and a3.AddressType = 'BSite' and a3.AddressID
				left join tblAddrMap b3 FORCE INDEX (tblAddrMap_IDX3) on b3.AddressType = 'Pop site' and b3.AddressID = a3.AddressID and b3.Status = 'Active' and b3.LevelInd = 'Entity' 
				left join tblEntity e3 on e3.ID = b3.LevelID 
				left join tblAddrMaster m3 on m3.ID = b3.AddressID 
				left join tblCity c3 on c3.CountryID = m3.CountryID and c3.ID = m3.CityCode 
				left join tblCountry cy3 on cy3.ID = c3.CountryID
				where 
					$where_cond_2 s.ServiceRefID = '$_service_id' and 
					s.ServiceStatusID in ('ASSIGNED', 'RESERVED', 'CONFIRMED') and 
					i.InvStatusID <> 'DECOM' 
				order by saCountryID, ssCountryID, sbCountryID
			";
	}

	if ($active_plan_id) {
		//echo "$SQL_inv_list<br>";
		$il_result = mysqli_query($insightDBConn, $SQL_inv_list);
		if ($il_result) {
			$il_result_cnt = mysqli_num_rows($il_result);
			if ($il_result_cnt) {

				while ($il_value = mysqli_fetch_object($il_result)) {
					$key1 = $il_value->SAID;
					//$key_type = $il_value->AddressType;
					if (!array_key_exists($key1, $All_INV_LOCATION)) {
						$All_INV_LOCATION[$key1] = ["sa_seq" => $il_value->Sequence, "sa_i_ID" => $il_value->InventoryID, "sa_service_Status" => $il_value->ServiceStatusID, "sa_i_InventoryCode" => $il_value->InventoryCode, "sa_i_ItemCat" => $il_value->ItemCat, "sa_i_ItemSubCat" => $il_value->ItemSubCat, "sa_i_Nomenclature" => addslashes($il_value->Nomenclature), "sa_i_AddCatType" => $il_value->AddCatType, "sa_i_AddCat" => $il_value->AddCat, "sa_ia_Name" => $il_value->ASite, "sa_ia_CountryID" => $il_value->saCountryID, "sa_ia_CountryName" => $il_value->saCountryName, "sa_ia_CityName" => $il_value->saCityName, "sa_ib_Name" => $il_value->BSite, "sa_ib_CountryID" => $il_value->sbCountryID, "sa_ib_CountryName" => $il_value->sbCountryName, "sa_ib_CityName" => $il_value->sbCityName, "sa_i_Name" => $il_value->Site, "sa_i_CountryID" => $il_value->ssCountryID, "sa_i_CountryName" => $il_value->ssCountryName, "sa_i_CityName" => $il_value->ssCityName];
					}
				}
			}
		} else {
			echo "SQL error<br>";
			echo "$SQL_inv_list<br>";
		}
	} else {
		//echo "Without active plan id<br>";
		//echo "$SQL_inv_list<br>";
	}
	//var_dump($All_INV_LOCATION);	echo "<br>";

	return $All_INV_LOCATION;
}


function get_loc_array($ltn_array)
{

	$site2site_array = $country2country_array = $country_chain = $terminated_country = $terminated_country_port = [];
	$out_array = [];
	$tmp_country = $tmp_city = $tmp_site = $tmp_same_site = [];
	$tmp_country_name = $tmp_country_city_chain = [];
	$seq_all = [];
	if (count($ltn_array)) {
		foreach ($ltn_array as $key => $value) {

			$_sql = trim($value["sa_seq"]);
			//sa_ia_Name, sa_ib_Name, sa_i_Name
			$seq_all[$_sql] = ["A" => "", "B" => "", "S" => ""];

			$_city_as = ucwords(strtolower(trim($value["sa_ia_CityName"])));
			$_city_bs = ucwords(strtolower(trim($value["sa_ib_CityName"])));
			$_city_ss = ucwords(strtolower(trim($value["sa_i_CityName"])));



			if ($value["sa_ia_Name"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_site[$value["sa_ia_Name"]] = $value["sa_ia_Name"];
				$seq_all[$_sql]["A"] = $value["sa_ia_Name"];
			}
			if ($value["sa_ib_Name"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_site[$value["sa_ib_Name"]] = $value["sa_ib_Name"];
				$seq_all[$_sql]["B"] = $value["sa_ib_Name"];
			}
			if ($value["sa_i_Name"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_site[$value["sa_i_Name"]] = $value["sa_i_Name"];
				$seq_all[$_sql]["S"] = $value["sa_i_Name"];
			}


			if ($_city_as) {
				$tmp_city[$_city_as] = $_city_as;
				$tmp_country_city_chain[$_city_as] = $value["sa_ia_CountryName"] . "|" . $_city_as;
			}
			if ($_city_bs) {
				$tmp_city[$_city_bs] = $_city_bs;
				$tmp_country_city_chain[$_city_bs] = $value["sa_ib_CountryName"] . "|" . $_city_bs;
			}
			if ($_city_ss) {
				$tmp_city[$_city_ss] = $_city_ss;
				$tmp_country_city_chain[$_city_ss] = $value["sa_i_CountryName"] . "|" . $_city_ss;
			}

			if ($value["sa_ia_CountryName"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_country_name[$value["sa_ia_CountryName"]] = $value["sa_ia_CountryName"];
			}
			if ($value["sa_ib_CountryName"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_country_name[$value["sa_ib_CountryName"]] = $value["sa_ib_CountryName"];
			}
			if ($value["sa_i_CountryName"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_country_name[$value["sa_i_CountryName"]] = $value["sa_i_CountryName"];
			}


			if ($value["sa_ia_CountryID"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_country[$value["sa_ia_CountryID"]] = $value["sa_ia_CountryID"];
			}
			if ($value["sa_ib_CountryID"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_country[$value["sa_ib_CountryID"]] = $value["sa_ib_CountryID"];
			}

			// SITE
			if ($value["sa_i_CountryID"]) {
				//echo $value[sa_ia_Name];echo "<br>";
				$tmp_country[$value["sa_i_CountryID"]] = $value["sa_i_CountryID"];
				$terminated_country[$value["sa_i_CountryID"]] = $value["sa_i_CountryID"];

				$TX_EQ = ["DDF", "ODF", "NETSDH", "NETDWDM"];
				$TX_EQ_PORT = ["VIRTUALPORT", "PORT"];

				if (
					(in_array($value["sa_i_Nomenclature"], $TX_EQ)) and (in_array($value["sa_i_AddCatType"], $TX_EQ_PORT))
				) {
					//echo  $value[sa_i_CountryID]."<br>";
					$terminated_country_port[$value["sa_i_CountryID"]] = $value["sa_i_CountryID"];
				}
			}

			$site_fm = $value["sa_ia_Name"];
			$site_to = $value["sa_ib_Name"];

			$country_fm = $value["sa_ia_CountryID"];
			$country_to = $value["sa_ib_CountryID"];

			if ($site_fm && $site_to) {
				if ($site_fm <> $site_to) {
					//$key_site_fm = str_replace("&","",$site_fm);
					if (!array_key_exists($site_fm, $site2site_array)) {
						$site2site_array["$site_fm"] = [];
						//var_dump($site2site_array);echo "<br>site_fm = $site_fm<br>";
					}
					$target_site_array = $site2site_array["$site_fm"];
					if (!in_array($site_to, $target_site_array)) {
						$site2site_array["$site_fm"][] = $site_to;
					}
				}
			}

			if ($country_fm && $country_to) {
				//echo "$country_fm && $country_to<br>";
				if (!array_key_exists($country_fm, $country2country_array)) {
					$country2country_array["$country_fm"] = [];
				}
				if ($country_fm <> $country_to) {
					if (!in_array($country_to, $country2country_array["$country_fm"])) {
						$country2country_array["$country_fm"][] = $country_to;
						$_chain = $country_fm . "-" . $country_to;
						$_chain_2 = $country_to . "-" . $country_fm;
						if (array_key_exists($_chain_2, $country_chain)) {
						} else {
							if (array_key_exists($_chain, $country_chain)) {
							} else {
								$country_chain[$_chain] = $_chain;
							}
						}
					}
				} else {
					$tmp_same_site[$country_fm] = $country_fm;
				}
			}
		}
		//var_dump($site2site_array);echo "<br>";
		//var_dump($country2country_array);echo "<br>";
	}

	//var_dump($tmp_same_site);echo "tmp_same_site<br><br>";
	if (count($seq_all)) {
		ksort($seq_all);

		$min_site = reset($seq_all);
		$max_site = end($seq_all);
	} else {
		$min_site = ["A" => "", "B" => "", "S" => ""];
		$max_site = ["A" => "", "B" => "", "S" => ""];
	}

	asort($tmp_site);
	$site_str = implode("|", $tmp_site);
	asort($tmp_city);
	$city_str = implode("|", $tmp_city);
	asort($tmp_country);
	$country_str = implode("|", $tmp_country);
	asort($tmp_country_name);
	$country_name_str = implode("|", $tmp_country_name);
	asort($tmp_country_city_chain);
	$country_city_chain = implode("|", $tmp_country_city_chain);


	$terminated_country_raw = "";
	$special_case = 0;

	///$_terminated_country = $terminated_country;
	$_terminated_country = $terminated_country_port;

	if (count($_terminated_country) > 0) {
		asort($_terminated_country);
		$terminated_country_raw = implode("|", $_terminated_country);
		$special_case = 1;
	} else {
		if (count($tmp_same_site) > 0) {
			asort($tmp_same_site);
			$terminated_country_raw = implode("|", $tmp_same_site);
			$special_case = 2;
		}
	}



	if ($terminated_country_raw) {
		if (str_contains($terminated_country_raw, 'HKG')) {
			//echo 'PHP was found in string';
			if (str_starts_with($terminated_country_raw, "HKG")) {
			} else {
				// HKG first
				$terminated_country_raw = "HKG|" . str_replace("|HKG", "", $terminated_country_raw);
			}
		}
		if ($special_case) {
		}
		switch ($special_case) {
			case 1:
				$terminated_country_str = "{" . $terminated_country_raw . "}";
				break;
			case 2:
				$terminated_country_str = "[" . $terminated_country_raw . "]";
				break;
			default:
				$terminated_country_str = $terminated_country_raw;
				break;
		}
	} else {
		$terminated_country_str = "";
	}

	//var_dump($country_chain);echo "here<br><br>";
	$formated_chain = format_chain($country_chain, $terminated_country_raw);

	$chain_pattern = $formated_chain[0];
	$country_chain_str = $formated_chain[1];


	$out_array["country"] = $country_str;
	$out_array["country_name"] = $country_name_str;
	$out_array["country_city_chain"] = $country_city_chain;
	$out_array["chain"] = $country_chain_str;
	$out_array["chain_pattern"] = $chain_pattern;
	$out_array["city"] = $city_str;
	$out_array["site"] = $site_str;
	$out_array["termination"] = $terminated_country_str;
	$out_array["max_site"] = $max_site;
	$out_array["min_site"] = $min_site;
	$out_array["ccs"] = "{" . count($tmp_country) . "}[" . count($tmp_city) . "](" . count($tmp_site) . ")";

	return $out_array;
}


function _sort($chain_raw, $pttn)
{

	//echo "$chain_raw<br>";
	$need_to_reverse = 0;
	$chain_out = "";
	$tmp_array = [];
	$dummy_chain = [];

	$dmmy_array = explode("|", $chain_raw);
	$dmmy_array_cnt = count($dmmy_array);
	$e_first = reset($dmmy_array);
	$e_last = end($dmmy_array);
	$first_left_arr = explode("-", $e_first);
	$last_right_arr = explode("-", $e_last);

	$first_left = $first_left_arr[0];
	$last_right = $last_right_arr[1];

	// HKG first
	if ($first_left == "HKG" || $last_right == "HKG") {
		if ($first_left == "HKG") {
			$tmp_array[] = "HKG";
			$tmp_array[] = $last_right;
		} else {
			$tmp_array[] = "HKG";
			$tmp_array[] = $first_left;
		}
	} else {
		$tmp_array[] = $first_left;
		$tmp_array[] = $last_right;
		asort($tmp_array);
	}


	if (reset($tmp_array) <> $first_left) {
		$need_to_reverse = 1;
		//echo "$first_left<br>";
	}
	//var_dump($tmp_array);

	if ($need_to_reverse) {
		if ($dmmy_array_cnt == 1) {
			$chain_out = implode("-", $tmp_array);
		} else {
			//var_dump($tmp_array);echo "$chain_raw<br>";
			while (count($dmmy_array) > 0) :
				$_last_element = array_pop($dmmy_array);
				$chain_out_in = explode("-", $_last_element);
				$chain_out_out = "$chain_out_in[1]-$chain_out_in[0]";
				$dummy_chain[] = $chain_out_out;
			//echo "$chain_out_out<br>";
			endwhile;
			$chain_out = implode("|", $dummy_chain);
		}
	} else {
		if ($dmmy_array_cnt == 1) {
			$chain_out = implode("-", $tmp_array);
		} else {
			$chain_out = $chain_raw;
		}
	}

	$new_pattern = $pttn;
	// "-" added for skipping following determine new pattern logic first, 
	if (substr($pttn, 0, 2) == "-32") {
		$pattern_out = explode("-", $chain_out);
		$new_pattern = "";
		foreach ($pattern_out as $key => $value) {
			//echo "$value<br>";
			$each_out = explode("|", $value);
			if (count($each_out) == 1) {
				$new_pattern .= "1";
			} else {
				if ($each_out[0] == $each_out[1]) {
					$new_pattern .= "2";
				} else {
					$new_pattern .= "?";
				}
			}
		}
		//var_dump($pattern_out);echo "<br>";
	}
	//echo "$new_pattern<br>";
	return [$chain_out, $new_pattern];
}


function format_chain($raw_chain, $port_cty)
{
	$raw_chain_in = $raw_chain;
	$country_chain_str = "";
	$port_cty_array = explode("|", $port_cty);
	$port_cty_count = count($port_cty_array);
	$_pattern = "";


	$country_lst = [];
	asort($raw_chain);
	//var_dump($country_lst);echo "country list = ".count($raw_chain)."<br>";

	switch (count($raw_chain)) {
		case 1:
			$_pattern = "11";
			$country_chain_string = implode("|", $raw_chain);
			$country_chain_array = _sort($country_chain_string, $_pattern);
			$country_chain_str = $country_chain_array[0];
			$_pattern = $country_chain_array[1];
			break;
		case 2:
		case 3:
		case 4:
		case 5:
		case 6:
		case 7:
		case 8:

			$country_x1 = $country_x2 = $country_x3 = $country_lst = [];
			//arsort($country_lst);

			$pattern_array = get_ntw_pattern($raw_chain, "");

			$_source_list = $pattern_array[0];
			$_skip_list = $pattern_array[1];
			$_source_list_2 = $pattern_array[2];
			$_skip_list_2 = $pattern_array[3];
			$_pattern = $pattern_array[4];
			$_HKG_here = $pattern_array[5];
			$country_lst = $pattern_array[6];
			$country_x1 = $pattern_array[7];
			$country_x2 = $pattern_array[8];
			$country_x3 = $pattern_array[9];
			$country_x4 = $pattern_array[10];

			switch (count($country_lst)) {

				case 3:
				case 4:
				case 5:
				case 6:
				case 7:
				case 8:
					//echo $_pattern;
					switch ($_pattern) {
						case "42211":
						case "33211":
						case "332211":
							if (count($country_x1) == 2) {
								sort($country_x1);
								$start_fm = $country_x1[0];
								$end_to = $country_x1[1];

								//echo "$start_fm $end_to<br>";
								$dmmy_array = [];
								$_country_list = [];
								$lpd_str = $rpd_str = "";
								foreach ($raw_chain as $key => $value) {
									$_country_fm_to = explode("-", $value);
									if (in_array($_country_fm_to[0], $country_x1) || in_array($_country_fm_to[1], $country_x1)) {
										if (in_array($start_fm, $_country_fm_to)) {
											$lpd_str = ($_country_fm_to[0] == $start_fm) ? $value : "$_country_fm_to[1]-$_country_fm_to[0]";
										}
										if (in_array($end_to, $_country_fm_to)) {
											$rpd_str = ($_country_fm_to[1] == $end_to) ? $value : "$_country_fm_to[1]-$_country_fm_to[0]";
										}
									} else {
										$dmmy_array[$value] = $value;

										if (in_array($_country_fm_to[0], $_country_list)) {
											$_country_list[$_country_fm_to[0]] += 1;
										}

										if (in_array($_country_fm_to[1], $_country_list)) {
											$_country_list[$_country_fm_to[1]] += 1;
										}
									}
								}

								arsort($_country_list);
								$sub_pattern = implode("", $_country_list);
								$all_in_pair = (strrpos($sub_pattern, "1") > 0) ? 0 : 1;
								//echo "$sub_pattern<br>";
								//foreach ($_country_list as $key => $value){
								//$sub_pattern .= $value;
								//$all_in_pair = ($value <> 2)?0:$all_in_pair;
								//}

								if ($all_in_pair) {
									$re_order_array = gen_pair($dmmy_array, "");
									$chain_out = implode("|", $re_order_array);
								} else {
									//var_dump($dmmy_array);echo "here<br><br>";
									$error_lvl = 0;
									$chain_out_2 = "";
									$exclue_list = [];
									$the_dmmy_array = $dmmy_array;
									$loop_cnt = 0;
									//echo "$_pattern<br>";
									while (true) {
										$loop_cnt += 1;
										if ($loop_cnt >= 20) {
											$error_lvl = 2;
											break;
										}
										$pattern_array_1 = get_ntw_pattern($the_dmmy_array, $exclue_list);
										//var_dump($pattern_array_1);echo "<br><br>";
										$out_temp = $pattern_array_1[3];
										$__pattern = $pattern_array_1[4];

										$all_in_pair_2 = (strrpos($__pattern, "1") > 0) ? 0 : 1;
										if ($all_in_pair_2) {
											//if ( $_pattern == "222" ){
											$from_side_to = "";
											if (is_array($out_temp)) {
												$the_from_side = reset($out_temp);
												$arr_from_side = explode("-", $the_from_side);
												$from_side_to = $arr_from_side[1];
											}
											$re_order_array = gen_pair($pattern_array_1[2], $from_side_to);
											$chain_out = implode("|", $re_order_array);


											$temp_cnt = count($out_temp);

											//var_dump($out_temp);echo "here $out_temp[1]<br><br>";
											switch ($temp_cnt) {
												case 0:
													$chain_out_2 = $chain_out;
													break;
												case 1:
													$chain_out_2 = reset($out_temp) . "{" . $chain_out . "}";
													break;
												case 2:
													$chain_out_2 = reset($out_temp) . "{" . $chain_out . "}" . end($out_temp);
													break;
												default:
													$error_lvl = 1;
													break;
											}
											//echo "$pattern_array_1[3]<br>";
											//var_dump($pattern_array_1[2]);echo "<br>";


											//echo "$chain_out_2 Complete<br>";
											break;
										} else {
											//var_dump($pattern_array_1[3]);echo "<br><br>";
											//$error_lvl = 2;
											$the_dmmy_array = $pattern_array_1[2];
											$exclue_list = $pattern_array_1[7];
										}
									}

									if ($error_lvl == 0) {
										$chain_out = $chain_out_2;
									} else {
										$chain_out = implode("|", $dmmy_array);
									}
								}


								$country_chain_str = "$lpd_str|(" . $chain_out . ")|$rpd_str";
								//echo "Final : $country_chain_str <br>";

							} else {
								$country_chain_str = implode("|", $raw_chain);
							}

							break;
						case "332222":
						case "3322222":
							$country_lst_key = array_keys($country_lst);
							//reset($country_lst_key);
							//var_dump($country_lst_key);echo "<br>";
							//var_dump($raw_chain);echo "<br>";
							$s1 = current($country_lst_key);
							$s2 = next($country_lst_key);

							$s1_ring[] = $s1;
							$s2_ring[] = $s2;
							$ring2ring = "";

							$s1_array = [];
							$s2_array = [];

							$search_k1 = "$s1-$s2";
							$search_k2 = "$s2-$s1";
							//echo "$search_k1<br>";
							//echo "$search_k2<br>";
							$loop_cnt = 0;
							$error_found = 0;
							while (count($raw_chain) > 0) :
								$loop_cnt += 1;
								if ($loop_cnt >= 20) {
									// 5 + 4 + 3 + 2 + 1 = 
									$error_found = 1;
									break;    /* You could also write 'break 1;' here. */
								}
								$value = array_shift($raw_chain);
								if ($value == $search_k1 || $value == $search_k2) {
									$ring2ring = $search_k1;
								} else {
									//echo "$value<br>";
									$arr_from_to = explode("-", $value);
									$from_side = $arr_from_to[0];
									$to_side = $arr_from_to[1];
									switch (true) {
										case (in_array($from_side, $s1_ring)):
											$s1_array[] = $value;
											if (!in_array($to_side, $s1_ring)) {
												$s1_ring[] = $to_side;
											}
											break;
										case (in_array($to_side, $s1_ring)):
											$s1_array[] = $value;
											if (!in_array($from_side, $s1_ring)) {
												$s1_ring[] = $from_side;
											}
											break;
										case (in_array($from_side, $s2_ring)):
											$s2_array[] = $value;
											if (!in_array($to_side, $s2_ring)) {
												$s2_ring[] = $to_side;
											}
											break;
										case (in_array($to_side, $s2_ring)):
											$s2_array[] = $value;
											if (!in_array($from_side, $s2_ring)) {
												$s2_ring[] = $from_side;
											}
											break;
										default:
											array_push($raw_chain, $value);
											//echo "$value<br>";
											break;
									}
								}

							endwhile;

							if ($error_found) {
								$country_chain_str = implode("|", $raw_chain);
							} else {
								//var_dump($s1_array);echo "<br>";

								//var_dump($s2_array);echo "<br>";
								$re_order_array_1 = gen_pair($s1_array, "$s1");
								$chain_out_1 = implode("|", $re_order_array_1);
								$re_order_array_2 = gen_pair($s2_array, "$s2");
								$chain_out_2 = implode("|", $re_order_array_2);
								$the_chain = "($chain_out_1)" . "{" . $ring2ring . "}" . "($chain_out_2)";
								$country_chain_str = $the_chain;
								//$_pattern = "22211222";
							}


							break;
						case "211":
						case "222":
						case "2211":
						case "2222":
						case "3221":
						case "22211":
						case "22222":
						case "32221":
						case "322221":

						case "222222":
						case "2222222";
						case "42211":
						case "432221":
							//var_dump($country_lst);echo count($country_lst)."<br>";
							//var_dump($raw_chain);echo "<br>";

							$re_order_array = [];
							$the_country_to = "";
							$loop_cnt = 0;
							while (count($raw_chain) > 0) :
								$loop_cnt += 1;
								if ($loop_cnt >= 20) {
									// 5 + 4 + 3 + 2 + 1 = 
									$re_order_array = $raw_chain;
									break;    /* You could also write 'break 1;' here. */
								}
								//reset($raw_chain);
								$the_ptr_0 = array_shift($raw_chain);
								//echo "the_ptr_0 = $the_ptr_0 <br>";
								//echo $raw_chain[0]."<br>";
								$country_array = explode("-", $the_ptr_0);

								if (count($re_order_array) == 0) {
									// $_pattern == "211" || $_pattern == "2211" || $_pattern == "3221" || $_pattern == "22211" || $_pattern == "32221" || $_pattern == "322221" 
									if (strrpos($_pattern, "1") > 0) {
										if (($country_array[0] == $country_x1[0]) || ($country_array[1] == $country_x1[0])) {
											if (($country_array[0] == $country_x1[0])) {
												$re_order_array[] = $country_array[0] . "-" . $country_array[1];
												$the_country_to = $country_array[1];
											} else {
												$re_order_array[] = $country_array[1] . "-" . $country_array[0];
												$the_country_to = $country_array[0];
											}
										} else {
											array_push($raw_chain, $the_ptr_0);
										}
									} else {
										// if it have 2 ports location determinated from the active plan
										// var_dump($port_cty_array);
										if ($port_cty_count == 2) {
											$match_AZ = "";
											switch (true) {
												case (in_array("$port_cty_array[0]-$port_cty_array[1]", $raw_chain)):
													//echo "$port_cty_array[0]-$port_cty_array[1]<br>";
													$match_AZ = "A";
													$match_str = "$port_cty_array[0]-$port_cty_array[1]";
													break;
												case (in_array("$port_cty_array[1]-$port_cty_array[0]", $raw_chain)):
													//echo "$port_cty_array[1]-$port_cty_array[0]<br>";
													$match_AZ = "Z";
													$match_str = "$port_cty_array[1]-$port_cty_array[0]";
													break;
											}

											if ($match_AZ) {

												if ($the_ptr_0 == $match_str) {
													$re_order_array[] = $match_str;
												} else {
													array_push($raw_chain, $the_ptr_0);
												}
											} else {

												if (($country_array[0] == $port_cty_array[0]) || ($country_array[1] == $port_cty_array[0])) {
													if (($country_array[0] == $port_cty_array[0])) {
														$re_order_array[] = $country_array[0] . "-" . $country_array[1];
														$the_country_to = $country_array[1];
													} else {
														$re_order_array[] = $country_array[1] . "-" . $country_array[0];
														$the_country_to = $country_array[0];
													}
												} else {
													array_push($raw_chain, $the_ptr_0);
												}
											}
										} else {
											//echo "$the_ptr_0 $_HKG_here<br>";
											if ($_HKG_here) {
												if (str_starts_with($the_ptr_0, "HKG-")) {
													$re_order_array[] = $the_ptr_0;
													$the_country_to = $country_array[1];
												} else {
													array_push($raw_chain, $the_ptr_0);
												}
											} else {
												$re_order_array[] = $the_ptr_0;
												$the_country_to = $country_array[1];
											}
										}
									}
								} else {
									if (($country_array[0] == $the_country_to) || ($country_array[1] == $the_country_to)) {
										if ($country_array[0] == $the_country_to) {
											$the_country_to = $country_array[1];
											$re_order_array[] = $country_array[0] . "-" . $country_array[1];
										} else {
											$the_country_to = $country_array[0];
											$re_order_array[] = $country_array[1] . "-" . $country_array[0];
										}
									} else {
										array_push($raw_chain, $the_ptr_0);
									}
								}
							//array_shift($raw_chain);

							endwhile;
							//var_dump($re_order_array);echo "<br>";
							$country_chain_string = implode("|", $re_order_array);
							$country_chain_array = _sort($country_chain_string, $_pattern);
							$country_chain_str = $country_chain_array[0];
							$_pattern = $country_chain_array[1];
							break;
						default:
							//echo "$_pattern<br>";
							$country_chain_str = implode("|", $raw_chain);
							break;
					}
					break;

				default:
					arsort($country_lst);
					//var_dump($country_lst);echo count($country_lst)."<br>";
					//var_dump($raw_chain);echo count($raw_chain)."<br>";
					$country_chain_str = implode("|", $raw_chain);
					break;
			}

			break;
		default:
			$country_chain_str = implode("|", $raw_chain);
			break;
	}

	//var_dump($raw_chain);echo "$country_chain_str<br>";
	return [$_pattern, $country_chain_str];
}

function gen_pair($_dmmy_array, $the_country_to = "")
{
	asort($_dmmy_array);
	$_re_order_array = [];
	//$the_country_to = "";
	while (count($_dmmy_array) > 0) :
		$the_ptr_0 = array_shift($_dmmy_array);
		//echo "the_ptr_0 = $the_ptr_0<br>";
		$country_array = explode("-", $the_ptr_0);
		if ($the_country_to) {
			if (($country_array[0] == $the_country_to) || ($country_array[1] == $the_country_to)) {
				if ($country_array[0] == $the_country_to) {
					$_re_order_array[] = $country_array[0] . "-" . $country_array[1];
					$the_country_to = $country_array[1];
				} else {
					$_re_order_array[] = $country_array[1] . "-" . $country_array[0];
					$the_country_to = $country_array[0];
				}
			} else {
				array_push($_dmmy_array, $the_ptr_0);
			}
		} else {
			$_re_order_array[] = $the_ptr_0;
			$the_country_to = $country_array[1];
		}

	endwhile;
	return $_re_order_array;
}

function get_ntw_pattern($the_countrys_lst, $skip_term_lst)
{

	/**/
	$the_countrys_lst_2 = $skip_list2 = [];
	//if (is_array($skip_term_lst)) var_dump($the_countrys_lst);echo "<br>";

	$the_country_lst = [];
	$skip_list = (is_array($skip_term_lst)) ? $skip_term_lst : [];
	//if (is_array($skip_term_lst)) var_dump($skip_list);echo "<br>";
	foreach ($the_countrys_lst as $key_0 => $value_0) {
		$country_fm_to = explode("-", $value_0);
		$_c1 = $country_fm_to[0];
		$_c2 = $country_fm_to[1];
		if (in_array($_c1, $skip_list) || in_array($_c2, $skip_list)) {
			//echo "$_c1 or $_c2 in list<br>";
			$skip_list2[$value_0] = $value_0;
		} else {
			$the_countrys_lst_2[$value_0] = $value_0;
			if (array_key_exists($_c1, $the_country_lst)) {
				$the_country_lst[$_c1] += 1;
			} else {
				$the_country_lst[$_c1] = 1;
			}
			if (array_key_exists($_c2, $the_country_lst)) {
				$the_country_lst[$_c2] += 1;
			} else {
				$the_country_lst[$_c2] = 1;
			}
		}
	}

	$_country_x1 = $_country_x2 = $_country_x3 = $_country_x4 = [];
	$_pattern = "";
	$is_HKG_here = 0;

	arsort($the_country_lst);
	foreach ($the_country_lst as $key_1 => $value_1) {
		$_pattern .= $value_1;

		if ($value_1 == 1) {
			$_country_x1[] = "$key_1";
		}
		if ($value_1 == 2) {
			$_country_x2[] = "$key_1";
			$is_HKG_here = ($key_1 == "HKG") ? 1 : $is_HKG_here;
		}
		if ($value_1 == 3) {
			$_country_x3[] = "$key_1";
		}
		if ($value_1 == 4) {
			$_country_x4[] = "$key_1";
		}
	}

	return [$the_countrys_lst, $skip_term_lst, $the_countrys_lst_2, $skip_list2, $_pattern, $is_HKG_here, $the_country_lst, $_country_x1, $_country_x2, $_country_x3, $_country_x4];
}
function get_header($summary_type)
{
	switch ($summary_type) {
		case "ALC":
			$return_array = [];
			break;
		case "GCSC":
			/*
					$return_array = array(
						'SR','Cusid','CusGrpID','GCSCRegion','Circuit_ID','SaleStatusID',
						'Segment','VIP','Customer Name','Product Family','Sales Region '
					);
				*/
			$return_array = ['SR', 'Cusid', 'CusGrpID', 'GCSCRegion', 'Circuit_ID', 'SaleStatusID', 'Signed BDM', 'Segment', 'VIP', 'Customer Name', 'Product Family', 'Sales Region', 'Cicruit Owner', 'RSM name (primary)', 'RSM name (alternative)'];
			break;
		default:
			$return_array = [];
			break;
	}

	return $return_array;
}

function Send_2_Array($summary_type)
{
	global $insightDBConn;
	switch ($summary_type) {
		case "ALC":

			break;
		case "EQC":

			break;
		case "IPLCIEPL":

			break;
		case "PCS":

			break;
		case "GCSC":

			$cct_owner_id = $cctdesig_id = $GCSCRegion_id = 0;
			$query_cct_owner = "SELECT ID FROM tblSIAddInfo WHERE FieldName = 'cct_owner' limit 1";	// 10
			$query_cctdesig = "SELECT ID FROM tblSIAddInfo WHERE FieldName = 'cctdesig' limit 1";	// 17
			$query_GCSCRegion = "SELECT ID FROM tblSIAddInfo WHERE FieldName = 'GCSCRegion' limit 1";	// 37

			$QueryResu = mysqli_query($insightDBConn, $query_cct_owner);
			$num_Query_rows = mysqli_num_rows($QueryResu);
			if ($num_Query_rows) {
				while ($Query_res = mysqli_fetch_object($QueryResu)) {
					$cct_owner_id = $Query_res->ID;
				}
			}

			$QueryResu = mysqli_query($insightDBConn, $query_cctdesig);
			$num_Query_rows = mysqli_num_rows($QueryResu);
			if ($num_Query_rows) {
				while ($Query_res = mysqli_fetch_object($QueryResu)) {
					$cctdesig_id = $Query_res->ID;
				}
			}

			$QueryResu = mysqli_query($insightDBConn, $query_GCSCRegion);
			$num_Query_rows = mysqli_num_rows($QueryResu);
			if ($num_Query_rows) {
				while ($Query_res = mysqli_fetch_object($QueryResu)) {
					$GCSCRegion_id = $Query_res->ID;
				}
			}
			/*
					$_Summary_SQL = "
						SELECT distinct 
							allsr.RefID as 'id', 
							s.CustomerID as 'customerID', 
							ifnull(g.GSMP_CUSTOMER_ID,'') as 'customerGroup', 
							ifnull(f37.FieldValue, '') as 'GCSCRegion', 
							ifnull(f17.FieldValue, '') as 'GSMPcircuitID', 
							ss.StatusName as 'StatusName', 
							case when ifnull(si.StaffNickname,'') then concat(si.StaffNameLast , ', ', si.StaffNameFirst , ', ' , si.StaffNickname) else concat(si.StaffNameLast , ', ' , si.StaffNameFirst) end SignedBDM_Name, 
							case when s.Segment = 'W' then 'Wholesales' when s.Segment = 'E' then 'Enterprise' else s.Segment end as _Segment, 
							case when c.VIP then 'Y' else 'N' end _VIP, 
							c.CustomerName, p.CoreProduct, l.StaffRegionID, 
							ifnull(f10.FieldValue, '') as 'CicruitOwner' 
						FROM tblSIAddInfoForm allsr 
						left join tblSIAddInfoForm f37 on f37.ServiceType = allsr.ServiceType and f37.RefID = allsr.RefID and f37.SITRefID = $GCSCRegion_id 
						left join tblSIAddInfoForm f17 on f17.ServiceType = allsr.ServiceType and f17.RefID = allsr.RefID and f17.SITRefID = $cctdesig_id 
						left join tblSIAddInfoForm f10 on f10.ServiceType = allsr.ServiceType and f10.RefID = allsr.RefID and f10.SITRefID = $cct_owner_id 
						left join tblSale s on s.ID = allsr.RefID 
						left join tblProduct p on p.ID = s.ProductID 
						left join tblSaleStatus ss on ss.ID = s.SaleStatusID and ss.Active = 1 
						left join tblCustomer c on c.ID = s.CustomerID 
						left join tblCustomerGroup g on g.ID = c.CustomerGroupID and g.id > 0 
						left join tblStaffInfo si on si.LoginName = s.SignedBDM 
						left join tblReportingLevel l on l.LoginName = s.SignedBDM 
						where allsr.ServiceType = 'CUSTOMER_SR'	and s.SaleStatusID not in ( 'LD','OT' )
					";

				*/

			// ITR 50397, add 3 recipients and RSM info
			$_Summary_SQL = "
					SELECT distinct 
						allsr.RefID as 'id', 
						s.CustomerID as 'customerID', 
						ifnull(g.GSMP_CUSTOMER_ID,'') as 'customerGroup', 
						ifnull(f37.FieldValue, '') as 'GCSCRegion', 
						ifnull(f17.FieldValue, '') as 'GSMPcircuitID', 
						ss.StatusName as 'StatusName', 
						case when ifnull(si.StaffNickname,'') then concat(si.StaffNameLast , ', ', si.StaffNameFirst , ', ' , si.StaffNickname) else concat(si.StaffNameLast , ', ' , si.StaffNameFirst) end SignedBDM_Name, 
						case when s.Segment = 'W' then 'Wholesales' when s.Segment = 'E' then 'Enterprise' else s.Segment end as _Segment, 
						case when c.VIP then 'Y' else 'N' end _VIP, 
						c.CustomerName, p.CoreProduct, l.StaffRegionID, 
						ifnull(f10.FieldValue, '') as 'CicruitOwner', 
						IF(ISNULL(si2a.StaffNameFirst) AND ISNULL(si2a.StaffNameLast) , c.RSMname, CONCAT(si2a.StaffNameFirst, ' ', si2a.StaffNameLast)) AS 'rsmprimary', 
						IF(ISNULL(si2b.StaffNameFirst) AND ISNULL(si2b.StaffNameLast) , c.RSM2name, CONCAT(si2b.StaffNameFirst, ' ', si2b.StaffNameLast))AS 'rsmalternative'
					FROM tblSIAddInfoForm allsr 
					left join tblSIAddInfoForm f37 on f37.ServiceType = allsr.ServiceType and f37.RefID = allsr.RefID and f37.SITRefID = $GCSCRegion_id 
					left join tblSIAddInfoForm f17 on f17.ServiceType = allsr.ServiceType and f17.RefID = allsr.RefID and f17.SITRefID = $cctdesig_id 
					left join tblSIAddInfoForm f10 on f10.ServiceType = allsr.ServiceType and f10.RefID = allsr.RefID and f10.SITRefID = $cct_owner_id 
					left join tblSale s on s.ID = allsr.RefID 
					left join tblProduct p on p.ID = s.ProductID 
					left join tblSaleStatus ss on ss.ID = s.SaleStatusID and ss.Active = 1 
					left join tblCustomer c on c.ID = s.CustomerID 
					left join tblCustomerGroup g on g.ID = c.CustomerGroupID and g.id > 0 
					left join tblStaffInfo si on si.LoginName = s.SignedBDM 
					LEFT JOIN tblStaffInfo si2a ON si2a.LoginName = c.RSMname 
					LEFT JOIN tblStaffInfo si2b ON si2b.LoginName = c.RSM2name 
					left join tblReportingLevel l on l.LoginName = s.SignedBDM 
					where allsr.ServiceType = 'CUSTOMER_SR'	and s.SaleStatusID not in ( 'LD','OT' )
				";

			break;
	}

	$q_SalesRegion = "
			Select distinct 
				ID1, finalID, sr.RegionName from (
				Select 
					ID1, ifnull(ID4,ifnull(ID3,ifnull(ID2,ID1))) as finalID from (
					Select 
						r1.ID ID1, r2.ID ID2, r3.ID ID3, r4.ID ID4 
					FROM tblStaffRegion r1 
					left join tblStaffRegion r2 on r2.ID = r1.RegionParent and r1.Active
					left join tblStaffRegion r3 on r3.ID = r2.RegionParent and r2.Active
					left join tblStaffRegion r4 on r4.ID = r3.RegionParent and r3.Active
					where r1.Active
				) as tmp order by ID1
			) as tmp2 left join tblStaffRegion sr on tmp2.finalID = sr.ID and sr.Active
		";
	$Query_Summary = mysqli_query($insightDBConn, $q_SalesRegion);
	$num_Summary_rows = mysqli_num_rows($Query_Summary);

	$region_array = [];
	if ($num_Summary_rows) {
		while ($_Summary_res = mysqli_fetch_array($Query_Summary, MYSQLI_ASSOC)) {
			$RegionCode = trim($_Summary_res["ID1"]);
			//$Summary_tbl[$RegionCode][RegionName] = $_Summary_res[RegionName];
			$region_array[$RegionCode] = $_Summary_res["RegionName"];
		}
	}

	//print_r($region_array);
	//echo $region_array[JPN]."<br>";

	$Query_Summary = mysqli_query($insightDBConn, $_Summary_SQL);
	$num_Summary_rows = mysqli_num_rows($Query_Summary);

	$retu_array = [];
	if ($num_Summary_rows) {
		while ($_Summary_res = mysqli_fetch_array($Query_Summary, MYSQLI_ASSOC)) {
			$StaffRegionID = trim($_Summary_res["StaffRegionID"]);
			//$_Summary_res[RegionName] = ($StaffRegionID)?$region_array[$StaffRegionID]:"";
			$_Summary_res["StaffRegionID"] = (array_key_exists($StaffRegionID, $region_array)) ? $region_array[$StaffRegionID] : "";

			//echo $_Summary_res[RegionName] . $region_array[$_Summary_res[RegionName]]. "<br>";
			///unset($_Summary_res['SignedBDM_Name']);
			///unset($_Summary_res['StaffRegionID']);

			$retu_array[] = $_Summary_res;
		}
		//$retu_array1 = unset($retu_array['StaffRegionID']);
	}
	return $retu_array;
}

function split_gsmp_id($_gsmp_id)
{

	$gsmp_array = [];
	$gsmp_array["IN"] = $_gsmp_id;
	$gsmp_array["FROM"] = "";
	$gsmp_array["TO"] = "";
	$gsmp_array["SRV"] = "";
	$gsmp_array["DEFAULT_A"] = "";

	if ($_gsmp_id) {
		//echo "1<br>";
		$parts = explode(" ", $_gsmp_id);
		if (count($parts) == 2) {
			//echo "2<br>";
			$gsmp_fr_to = $parts[0];
			$gsmp_srv = $parts[1];

			$fr_to_parts = explode("-", $gsmp_fr_to);
			if (count($fr_to_parts) == 2) {
				//echo "3<br>";
				$gsmp_fr_ca = $fr_to_parts[0];
				$gsmp_to_ca = $fr_to_parts[1];

				$fr_parts = explode("(", $gsmp_fr_ca);
				$to_parts = explode("(", $gsmp_to_ca);

				if (count($fr_parts) == 2 and count($to_parts) == 2) {
					//echo "4<br>";
					$gsmp_array["FROM"] = $fr_parts[0];
					$gsmp_array["TO"] = $to_parts[0];
					$gsmp_array["SRV"] = $gsmp_srv;
				} else {
					$gsmp_array["FROM"] = $gsmp_fr_ca;
					$gsmp_array["TO"] = $gsmp_to_ca;
					$gsmp_array["SRV"] = $gsmp_srv;
				}
			} else {
				//echo "2a<br>";
				$to_parts = explode("(", $gsmp_fr_to);
				if (count($to_parts) == 2) {
					//echo "2b<br>";
					$gsmp_array["FROM"] = "HKG";
					$gsmp_array["TO"] = $to_parts[0];
					$gsmp_array["SRV"] = $gsmp_srv;
					$gsmp_array["DEFAULT_A"] = "YES";
				}
				//var_dump($gsmp_array);echo "Here<br>";
			}
		} else {
		}
	} else {
	}

	if (strlen($gsmp_array["FROM"]) == 5 || strlen($gsmp_array["FROM"]) == 6) {
		if (is_numeric(substr($gsmp_array["FROM"], 3))) {
			$gsmp_array["FROM"] = substr($gsmp_array["FROM"], 0, 3);
		}
	}

	if (strlen($gsmp_array["TO"]) == 5 || strlen($gsmp_array["TO"]) == 6) {
		if (is_numeric(substr($gsmp_array["TO"], 3))) {
			$gsmp_array["TO"] = substr($gsmp_array["TO"], 0, 3);
		}
	}

	//var_dump($gsmp_array);echo "Here<br>";
	return $gsmp_array;
}

function get_GSMP_ID($q_type, $inv_code, $srid)
{
	global $insightDBConn;
	/*

	For both Internal Circuit and SR,
	the report should identify which circuit is IPLC or IEPL by looking at the GSMP ID.
	A circuit will be identified as IPLC or IEPL
	if its GSMP ID contains "NPxxxx" or "EPxxxx" respectively.
	You may add the BR suffix (IPLC-BR and IEPL-BR)
	for those found under Bearer and CO suffix (IPLC-CO and IEPL-CO)
	for those found immediate under EQC (i.e. Capacity Only).

	 */

	$out_string = $out_string_2 = "";
	$_gsmp_info = [];
	$_customer_name = "";
	if ("SR" == $q_type) {
		$_sql_gsmp = "
				Select ExtSysID from tblExtSysMap where ExtSys = 'GSMP' and  InsightSR = $srid limit 1
			";
		$QueryResu_3 = mysqli_query($insightDBConn, $_sql_gsmp);

		$num_Query_rows_3 = mysqli_num_rows($QueryResu_3);

		if ($num_Query_rows_3) {
			$Query_res_3 = mysqli_fetch_object($QueryResu_3);
			$out_string = $Query_res_3->ExtSysID;
		}

		$_sql_customer_name = "
				Select s.CustomerID, c.CustomerName
				FROM tblSale s
				left join tblCustomer c on s.CustomerID = c.id
				where s.ID = $srid
			";
		$QueryResu_3 = mysqli_query($insightDBConn, $_sql_customer_name);
		$num_Query_rows_3 = mysqli_num_rows($QueryResu_3);

		if ($num_Query_rows_3) {
			$Query_res_3 = mysqli_fetch_object($QueryResu_3);
			$_customer_name = $Query_res_3->CustomerName;
		}
	} else {
		//$out_string = ($q_type == "EC")?"":$inv_code;
		$out_string = $inv_code;
	}

	if ($out_string) {
		$out_string_2 = "";
		if ("CCMS" == $q_type) {
			$str_array = explode(" ", $out_string);
			if (count($str_array) == 4) {
				switch (true) {

					case "PH" == $str_array[2]:
					case "PW" == $str_array[2]:
					case "AP" == $str_array[2]:
						$out_string_2 = "IPLC";
						break;
					default:
						$out_string_2 = "";
						break;
				}
			}
		} else {
			$str_array = explode(") ", $out_string);
			if (count($str_array) == 2) {
				$out_string_2 = trim($str_array[1]);
			} else {
				$str_array2 = explode(" ", $out_string);
				if (count($str_array2) == 2) {
					$out_string_2 = trim($str_array2[1]);
				} else {
				}
			}

			if ($out_string_2) {

				switch (true) {

					case str_starts_with($out_string_2, "EP"):
						$out_string_2 = "IEPL";
						break;
					case str_starts_with($out_string_2, "NP"):
						$out_string_2 = "IPLC";
						break;
					case str_starts_with($out_string_2, "BH"):
						$out_string_2 = "IPLC";
						break;
					case str_starts_with($out_string_2, "AP"):
						$out_string_2 = "IPLC";
						break;
					case str_starts_with($out_string_2, "PH"):
						$out_string_2 = "IPLC";
						break;
					case str_starts_with($out_string_2, "PW"):
						$out_string_2 = "IPLC";
						break;
					default:
						$out_string_2 = "";
						break;
				}
			} else {
				if (substr_count($out_string, ") EP") >= 1) {
					$out_string_2 = "IEPL";
				} else {
					if (substr_count($out_string, ") NP") >= 1) {
						$out_string_2 = "IPLC";
					} else {
						if (substr_count($out_string, " (NP") >= 1) {
							$out_string_2 = "IPLC";
						}
					}
				}
			}
		}
	}

	/*
	get TIP IPLC_IEPL_CO information

	 */
	if ("SR" == $q_type) {
		$q_service_type = "CUSTOMER_SR";
		$q_service_id = $srid;
	} else {
		$q_service_type = "INVENTORY";
		$q_service_id = $srid;
	}

	if ("CCMS" == $q_type) {
		$_TIP_iplc_iepl_co = $_TIP_iplc_iepl_id = "";
	} else {
		$_sql_tip = "
				Select
					ID, FieldValue, SITRefID, max(LastUpdateDate)
				FROM
					tblSIAddInfoForm
				where
					ServiceType = '$q_service_type' and RefID = $q_service_id and
					SITRefID = (Select ID from tblSIAddInfo where FieldName = 'iplciepl' )
			";
		$QueryResu_4 = mysqli_query($insightDBConn, $_sql_tip);
		$Query_res_4 = mysqli_fetch_object($QueryResu_4);
		$_TIP_iplc_iepl_co = $Query_res_4->FieldValue;
		$_TIP_iplc_iepl_id = $Query_res_4->ID;
	}

	$_gsmp_info[0] = $out_string;
	$_gsmp_info[1] = $out_string_2;
	$_gsmp_info[2] = $_customer_name;
	$_gsmp_info[3] = $_TIP_iplc_iepl_co;
	$_gsmp_info[4] = $_TIP_iplc_iepl_id;

	return $_gsmp_info;
}

function found_Usage_Info($process_q, $INV_id, $row_array, $the_roue)
{

	global $all_EQC_Usage, $DecomEQC;
	global $tmp_EQC2Usage, $tmp_EQC2Bearer, $tmp_EQC2BearerDetail;
	global $insightDBConn;

	if (in_array($INV_id, $process_q)) {

		if (str_contains("-EQC", $the_roue)) {
			echo "$INV_id : Infinite loop <br>";
		}
	} else {
		$process_q[] = $INV_id;

		$_sql_2 = "
				Select sv.ID SAID,
					sv.InventoryID, sv.ServiceType, sv.ServiceRefID, sv.RefID, sv.ServiceStatusID,
					g5.Description as ServiceStatusDesc,
					sv.DataRate, sv.DataRateUnit, inv1.DataRateType DataRateType1, inv1.DataRateSDH DataRateSDH1,
					inv2.ItemCat ItemCat2, inv2.ItemSubCat ItemSubCat2,
					inv2.Nomenclature Nomenclature2, inv2.AddCat AddCat2, inv2.MACDParty MACDParty2,
					inv2.Multiplier Multiplier2, inv2.DataRate DataRate2, inv2.DataRateUnit DataRateUnit2, inv2.DataRateSDH DataRateSDH2,
					inv2.DataRateType DataRateType2, inv2.InvStatusID InvStatusID2, inv2.MiuPoint MiuPoint2, inv2.MiuPointUnit MiuPointUnit2,
					inv2.ID INV_ID2, inv2.InventoryCode InventoryCode2,
					inv3.ItemCat ItemCat3, inv3.ItemSubCat ItemSubCat3,
					inv3.Nomenclature Nomenclature3, inv3.AddCat AddCat3, inv3.MACDParty MACDParty3,
					inv3.Multiplier Multiplier3, inv3.DataRate DataRate3, inv3.DataRateUnit DataRateUnit3, inv3.DataRateSDH DataRateSDH3,
					inv3.DataRateType DataRateType3, inv3.InvStatusID InvStatusID3, inv3.MiuPoint MiuPoint3, inv3.MiuPointUnit MiuPointUnit3,
					inv3.ID INV_ID3, inv3.InventoryCode InventoryCode3, s.SaleStatusID
				FROM
					tblService sv
				left JOIN tblInventory inv1 on inv1.ID = sv.InventoryID and inv1.InvStatusID <> 'Decom'
				left JOIN tblInventory inv2 on inv2.ID = sv.ServiceRefID and inv2.InvStatusID <> 'Decom' and sv.ServiceType = 'INVENTORY'
				left JOIN tblInventory inv3 on inv3.InventoryCode = sv.ServiceRefID and inv3.InvStatusID <> 'Decom' and sv.ServiceType = 'CCMSPCCWSVID'
				left join tblSale s on s.ID = sv.ServiceRefID and sv.ServiceType = 'CUSTOMER_SR'
				left join tblGenericCode g5 on g5.CodeType = 'ServStatus' AND g5.CodeValue = sv.ServiceStatusID and g5.ActiveFlag = 1
				WHERE
					sv.ServiceStatusID <> 'RELEASED' and
					sv.InventoryID = '$INV_id'
				order by ServiceType desc, ServiceRefID
			";

		// sv.ServiceStatusID IN ( 'ASSIGNED','CONFIRMED','RESERVED' ) AND
		// sv.ServiceStatusID <> 'RELEASED' and

		$QueryResu_2 = mysqli_query($insightDBConn, $_sql_2);
		$num_Query_rows_2 = mysqli_num_rows($QueryResu_2);

		if ($num_Query_rows_2) {

			while ($Query_res_2 = mysqli_fetch_object($QueryResu_2)) {
				$the_SAID = $Query_res_2->SAID;
				$segment_connect_to = $Query_res_2->Nomenclature2;
				$segment_addCat2 = strtoupper($Query_res_2->AddCat2);

				$_ServiceType = $Query_res_2->ServiceType;
				$ECSubNomenclatureDescription = $Query_res_2->AddCat2;
				$InventoryID2 = $Query_res_2->INV_ID2;
				$InventoryCode2 = $Query_res_2->InventoryCode2;
				$EC_ItemCat2 = $Query_res_2->ItemCat2;
				$EC_ItemSubCat2 = $Query_res_2->ItemSubCat2;
				$EC_Nomenclature2 = $Query_res_2->Nomenclature2;
				$Usg_item_info = $EC_ItemCat2 . "-" . $EC_ItemSubCat2 . "-" . $EC_Nomenclature2;

				$EC_MACDParty2 = $Query_res_2->MACDParty2;

				$EC_Item_Category = $EC_ItemCat2 . "-" . $EC_ItemSubCat2;
				$EC_Item_Category2 = $EC_ItemCat2 . "-" . $EC_Nomenclature2;

				$EC_Multiplier2 = $Query_res_2->Multiplier2;
				$EC_DataRate2 = $Query_res_2->DataRate2;
				$EC_DataRateUnit2 = $Query_res_2->DataRateUnit2;
				$EC_DataRateSDH2 = $Query_res_2->DataRateSDH2;
				$EC_DataRateType2 = $Query_res_2->DataRateType2;
				$EC_InvStatusID2 = $Query_res_2->InvStatusID2;
				$EC_SrStatusID2 = $Query_res_2->SaleStatusID;
				$EC_MiuPoint2 = $Query_res_2->MiuPoint2;
				$EC_MiuPointUnit2 = $Query_res_2->MiuPointUnit2;

				$InventoryID3 = $Query_res_2->INV_ID3;
				$InventoryCode3 = $Query_res_2->InventoryCode3;
				$EC_ItemCat3 = $Query_res_2->ItemCat3;
				$EC_ItemSubCat3 = $Query_res_2->ItemSubCat3;
				$EC_Nomenclature3 = $Query_res_2->Nomenclature3;
				$EC_DataRate3 = $Query_res_2->DataRate3;
				$EC_DataRateUnit3 = $Query_res_2->DataRateUnit3;
				$EC_InvStatusID3 = $Query_res_2->InvStatusID3;
				$Usg_item_info3 = $EC_ItemCat3 . "-" . $EC_ItemSubCat3 . "-" . $EC_Nomenclature3;
				$EC_DataRateType3 = $Query_res_2->DataRateType3;
				$ECSubNomenclatureDescription3 = $Query_res_2->AddCat3;
				$EC_MiuPoint3 = $Query_res_2->MiuPoint3;
				$EC_MiuPointUnit3 = $Query_res_2->MiuPointUnit2;

				$Parent_DataRateSDH1 = $Query_res_2->DataRateSDH1;
				$Parent_DataRateType1 = $Query_res_2->DataRateType1;

				$SV_DataRate = $Query_res_2->DataRate;
				$SV_DataRateUnit = $Query_res_2->DataRateUnit;

				$service_status = strtoupper($Query_res_2->ServiceStatusID);

				$inv_id_2 = $Query_res_2->ServiceRefID;
				$inv_cd_2 = $Query_res_2->InventoryCode2;
				/*
				$is_rp = ($Query_res_2->Description == 'Restoration_Path')?"Y":"N";

				 */

				$status_flag = "";

				if (in_array($service_status, ["ASSIGNED", "RESERVED", "CONFIRMED"])) {
				} else {
					switch ($service_status) {
						case "UNCONFIRMED":
							$status_flag = "-[Uc]";
							break;
						case "UNRESERVED":
							$status_flag = "-[Ur]";
							break;
						case "UNASSIGNED":
							$status_flag = "-[Ua]";
							break;
						default:
							$status_flag = "-[Xx]";
							break;
					}
				}

				if ("DECOM" == $EC_InvStatusID2) {
					$status_flag .= "-[D]";
				}

				/*
				if ($is_rp=="Y"){
				$status_flag .= "-[RP]";
				}
				 */

				$_the_element = "";
				$_Bearer_ID_1 = "";
				$_Bearer_CD_1 = "";
				$the_roue2 = "";
				switch ($_ServiceType) {

					case "INVENTORY":
						switch ($EC_Item_Category) {

							case "NETTX-TXBEARER":

								$Bearer_type = get_bearer_type($EC_Nomenclature2, $EC_MACDParty2);
								// Network Transmission Bearer symbol {}

								if (str_starts_with($Bearer_type, "NT_B#")) {
									$_Bearer_ID_1 = $inv_id_2;
									$_Bearer_CD_1 = $inv_cd_2;
									$the_roue2 = "$the_roue$status_flag-$Bearer_type{" . $inv_id_2 . "}";
								} else {
									$the_roue2 = "$the_roue$status_flag-$Bearer_type$inv_id_2";
								}

								break;
							case "NETTX-INTERNALCIRCUIT":
								$the_roue2 = "$the_roue$status_flag-IC$inv_id_2";
								$_the_element = "IC";
								break;
							case "NETLOCAL-EXTERNALCIRCUIT":
								$the_roue2 = "$the_roue$status_flag-EC$inv_id_2";
								$_the_element = "EC";
								break;

							case "NETSVC-SVCTELBEARER":
								if ('TELBEARER' == $EC_Nomenclature2 and 'Restoration_Path' == $ECSubNomenclatureDescription) {
									$the_roue2 = "$the_roue$status_flag-RP$inv_id_2";
									$_the_element = "RP";
								} else {
								}
								break;
							case "xxxx NETCCMS-CCMSPCCWSV":
								if ('CCMSPCCWOTH' == $EC_Nomenclature2) {
									$the_roue2 = "$the_roue$status_flag-CCMS$inv_id_2";
									$_the_element = "CCMS";
								} else {
								}
								break;

							default:

								switch ($EC_Item_Category2) {
									case "NETCBL-OTNPATH":
										$the_roue2 = "$the_roue$status_flag-OPTH$inv_id_2";
										break;
									case "NETCBL-DWDMPATH":
										$the_roue2 = "$the_roue$status_flag-DPTH$inv_id_2";
										break;
									case "NETCBL-PATH":
										$the_roue2 = "$the_roue$status_flag-PTH$inv_id_2";
										break;
									case "NETSVC-HALFCIRCUIT":
										$the_roue2 = "$the_roue$status_flag-HFC$inv_id_2";
										break;
									case "NETSVC-WHOLECIRCUIT":
										$the_roue2 = "$the_roue$status_flag-WOC$inv_id_2";
										break;
									case "NETSVC-SVCOTHERS":
										$the_roue2 = "$the_roue$status_flag-SVCOTHERS$inv_id_2";
										break;
									case "NETSVC-TELBEARER":
										$the_roue2 = "$the_roue$status_flag-TBR$inv_id_2";
										break;
									case "NETCCMS-CCMSPCCWOTH":
										$the_roue2 = "$the_roue$status_flag-CCMS$inv_id_2";
										break;
									case "NETCBL-EQUIPCAP":
										// EQC symbol -[EQC]
										$the_roue2 = "$the_roue$status_flag-[EQC]$inv_id_2";
										break;
									case "NETCBL-SEGMENT":
										$the_roue2 = "$the_roue$status_flag-[SEG]$inv_id_2";
										break;
									case "NETLOCAL-NOMLAINTLLEASE":
										$the_roue2 = "$the_roue$status_flag-ILL$inv_id_2";
										break;
									default:
										if ($InventoryID2) {
											$the_roue2 = "$the_roue$status_flag-INV$inv_id_2";
										} else {
											$the_roue2 = "$the_roue$status_flag-[M]$inv_id_2";
										}

										break;
								}

								break;
						}
						break;
					case "CCMSPCCWSVID":
						$_ItemCat3 = $Query_res_2->ItemCat3;
						$_ItemSubCat3 = $Query_res_2->ItemSubCat3;
						$_Nomenclature3 = $Query_res_2->Nomenclature3;

						$_Item_Category3 = $_ItemCat3 . "-" . $_ItemSubCat3;
						$_Usg_item_info3 = $_ItemCat3 . "-" . $_ItemSubCat3 . "-" . $_Nomenclature3;
						switch ($_Item_Category3) {
							case "NETCCMS-CCMSPCCWSV":
								if ('CCMSPCCWOTH' == $_Nomenclature3) {
									$the_roue2 = "$the_roue$status_flag-CCMS$inv_id_2";
									$_the_element = "CCMS";
								} else {
								}
								break;
						}
						break;
					case "CUSTOMER_SR":
						$_inv_id_2 = str_pad($inv_id_2, 6, "0", STR_PAD_LEFT);
						$the_roue2 = "$the_roue$status_flag-SR$_inv_id_2";
						$_the_element = "SR";
						break;
					default:
						if (str_starts_with($_ServiceType, "CCMS")) {
							$the_roue2 = "$the_roue$status_flag-CCMS$inv_id_2";
						} else {
							$the_roue2 = "$the_roue$status_flag-MISC$inv_id_2";
						}
						break;
				}

				if (in_array($_the_element, ["IC", "EC", "SR", "RP", "CCMS"])) {

					$row_array['_Usg_SA_ID'] = $the_SAID;
					$row_array['_type'] = $_the_element;
					$row_array['_ID'] = $inv_id_2;
					$row_array['_CD'] = $InventoryCode2;
					//$row_array[_ItemSubCat] = $EC_ItemSubCat2;
					// concat item cat / sub cat / Nomenclature into one variable

					$row_array['_Multiplier'] = $EC_Multiplier2;
					$row_array['_DataRateSDH'] = $EC_DataRateSDH2;
					$row_array['SA_DataRate'] = $SV_DataRate;
					$row_array['SA_DataRateUnit'] = $SV_DataRateUnit;
					$row_array['_Usg_SA_DataRateSDH'] = $Parent_DataRateSDH1;
					$row_array['_Usg_SA_DataRateType'] = $Parent_DataRateType1;
					$row_array['_Usg_SA_StatusID'] = $service_status;
					$row_array['_CustomerName'] = "";
					$row_array['_Platform'] = "";

					switch ($_the_element) {
						case "SR":
							$row_array['_ItemSubCat'] = "";
							$row_array['_DataRate'] = "";
							$row_array['_DataRateUnit'] = "";
							$row_array['_StatusID'] = $EC_SrStatusID2;
							$row_array['_ItemSubCat'] = "";

							$row_array['_DataRateType'] = "";

							$row_array['_Usg_Nomenclature'] = "";
							$row_array['_SubNomenclatureDescription'] = "";

							$row_array['_MiuPoint'] = $EC_MiuPoint2;
							$row_array['_MiuPointUnit'] = $EC_MiuPointUnit2;
							break;
						case "CCMS";
							// convent ccms service ID to Inventory ID
							$row_array['_ID'] = $InventoryID3;
							$row_array['_CD'] = $InventoryCode3;
							$row_array['_DataRate'] = $EC_DataRate3;
							$row_array['_DataRateUnit'] = $EC_DataRateUnit3;
							$row_array['_StatusID'] = $EC_InvStatusID3;
							$row_array['_ItemSubCat'] = $Usg_item_info3;

							$row_array['_DataRateType'] = $EC_DataRateType3;

							$row_array['_Usg_Nomenclature'] = $EC_Nomenclature3;
							$row_array['_SubNomenclatureDescription'] = $ECSubNomenclatureDescription3;

							$row_array['_MiuPoint'] = $EC_MiuPoint3;
							$row_array['_MiuPointUnit'] = $EC_MiuPointUnit3;
							break;
						default:
							$row_array['_DataRate'] = $EC_DataRate2;
							$row_array['_DataRateUnit'] = $EC_DataRateUnit2;
							$row_array['_StatusID'] = $EC_InvStatusID2;
							$row_array['_ItemSubCat'] = $Usg_item_info;

							$row_array['_DataRateType'] = $EC_DataRateType2;

							// get _Usg_Nomenclature for the EC, so that the platform will have some value rather than ELANK
							//$row_array[_Usg_Nomenclature] = ($_the_element=="IC")?$EC_Nomenclature2:"";
							$row_array['_Usg_Nomenclature'] = $EC_Nomenclature2;
							$row_array['_SubNomenclatureDescription'] = $ECSubNomenclatureDescription;

							$row_array['_MiuPoint'] = $EC_MiuPoint2;
							$row_array['_MiuPointUnit'] = $EC_MiuPointUnit2;
							break;
					}

					$row_array['_route2'] = $the_roue2;
					if ("CCMS" == $_the_element) {
						//echo "$_the_element, $InventoryCode3, $InventoryID3<br>";
						$GSMP_Info = get_GSMP_ID($_the_element, $InventoryCode3, $InventoryID3);
					} else {
						$GSMP_Info = get_GSMP_ID($_the_element, $InventoryCode2, $inv_id_2);
					}

					$row_array['GSMP_ID'] = $GSMP_Info[0];
					$row_array['_CustomerName'] = $GSMP_Info[2];
					$row_array['_TIP_IPLC_IEPL_CO'] = $GSMP_Info[3];
					$row_array['_TIP_IPLC_IEPL_ID'] = $GSMP_Info[4];
					//$row_array[IPLCIEPLCO] = $GSMP_Info[1];
					if ("IC" == $_the_element || "SR" == $_the_element) {

						if ("SR" == $_the_element) {
							$row_array['_Platform'] = "SR";
						}

						switch ($GSMP_Info[1]) {
							case "IPLC":
								if ($row_array['_Bearer_ID']) {
									// IPLC-BR
									$row_array['IPLCIEPLCO'] = "IPLC";
								} else {
									// IPLC-CO
									$row_array['IPLCIEPLCO'] = "IPLC";
								}

								if ("SR" == $_the_element) {
									$row_array['_Platform'] = "IMBS";
								}

								if ("CCMS" == $_the_element) {
									$row_array['_Platform'] = "IMBS";
								}

								break;
							case "IEPL":
								if ($row_array['_Bearer_ID']) {
									// IEPL-BR
									$row_array['IPLCIEPLCO'] = "IEPL";
								} else {
									// IEPL-CO
									$row_array['IPLCIEPLCO'] = "IEPL";
								}

								if ("SR" == $_the_element) {
									$row_array['_Platform'] = "DES";
								}

								if ("CCMS" == $_the_element) {
									$row_array['_Platform'] = "IMBS";
								}

								break;
							default:
								$row_array['IPLCIEPLCO'] = "";
								break;
						}
					} else {
						switch ($_the_element) {
							case "RP":
								$row_array['IPLCIEPLCO'] = "";
								$row_array['_Platform'] = "RESTORATION";
								$row_array['GSMP_ID'] = "";
								break;
							case "CCMS":
								$row_array['IPLCIEPLCO'] = "IPLC";
								$row_array['_Platform'] = "IMBS";
								$row_array['GSMP_ID'] = "";
								break;
							default:
								$row_array['IPLCIEPLCO'] = "";
								$row_array['_Platform'] = "";
								$row_array['GSMP_ID'] = "";
								break;
						}
					}

					/**/
					if (isset($row_array['_Bearer_Ref_type'])) {
						if (1 == $row_array['_Bearer_Ref_type']) {
							$row_array['_Bearer_Ref_Speed_out'] = $SV_DataRate;
							$row_array['_Bearer_Ref_Unit_out'] = $SV_DataRateUnit;
							$row_array['_Bearer_Ref_type'] = 2;
						}
					}

					if (substr_count($the_roue2, '-[RP]') >= 1 || substr_count($the_roue2, '-[D]') >= 1 || substr_count($the_roue2, '-[M]') >= 1) {
						echo "$the_roue2<br>";
					}

					if (strtoupper($EC_InvStatusID2) != 'DECOM') {
						if (substr_count($the_roue2, '{') == 0) {
							$row_array['_Bearer_ID'] = "";
							$row_array['_Bearer_CD'] = "";
						}
						$all_EQC_Usage[] = $row_array;
						//echo $row_array[EQC_ID] . "-" . $row_array[_Bearer_ID] . "-" . $row_array[_ID] . "<br>";
						if (in_array($row_array['EQC_ID'] . "-" . $row_array['_Bearer_ID'] . "-" . $row_array['_ID'], $tmp_EQC2Usage)) {
						} else {
							$tmp_EQC2Usage[] = $row_array['EQC_ID'] . "-" . $row_array['_Bearer_ID'] . "-" . $row_array['_ID'];
						}

						//unset($row_array);
					} else {
						$DecomEQC = $row_array;
					}
				} else {
					// and ($row_array[_Bearer_ID] == '')
					if ("INVENTORY" == $_ServiceType) {
						if ($_Bearer_ID_1) {
							if (substr_count($the_roue2, '{') == 1) {
								//echo "$_Bearer_ID_1  ==>  $the_roue2<br>";
								$row_array['_Bearer_ID'] = $_Bearer_ID_1;
								$row_array['_Bearer_CD'] = $_Bearer_CD_1;
								$row_array['_Bearer_Ref_Speed_in'] = $SV_DataRate;
								$row_array['_Bearer_Ref_Unit_in'] = $SV_DataRateUnit;
								$row_array['_Bearer_Ref_DataRateSDH'] = $Parent_DataRateSDH1;
								$row_array['_Bearer_Ref_DataRateType'] = $Parent_DataRateType1;
								$row_array['_Bearer_Inv_Speed'] = $EC_DataRate2;
								$row_array['_Bearer_Inv_Unit'] = $EC_DataRateUnit2;
								$row_array['_Bearer_Inv_DataRateSDH'] = $EC_DataRateSDH2;
								$row_array['_Bearer_Inv_DataRateType'] = $EC_DataRateType2;
								$row_array['_Bearer_Inv_SubNomenclatureDescription'] = $ECSubNomenclatureDescription;
								$row_array['_Bearer_Inv_StatusID'] = $EC_InvStatusID2;
								$row_array['_Bearer_Ref_type'] = 1;

								// put EQC2Bearer information into following arrays
								// it is used to insert into the result table when no usage data related to the EQC
								if (in_array($row_array['EQC_ID'] . "-" . $_Bearer_ID_1, $tmp_EQC2Bearer)) {
								} else {
									$tmp_EQC2Bearer[] = $row_array['EQC_ID'] . "-" . $_Bearer_ID_1;
									$tmp_EQC2BearerDetail[] = $row_array;
								}
							} else {
								if (substr_count($the_roue2, '{') == 0) {
									$row_array['_Bearer_ID'] = "";
									$row_array['_Bearer_CD'] = "";
								} else {
									//echo "$the_roue2<br>";
								}
							}

							if ($_Bearer_ID_1) {
								//echo "$_Bearer_ID_1 vs <br>";
								//print_r($brow_array);
								//echo "<br>";
							}
						} else {
							if ($_Bearer_ID_1) {
								//echo "$_Bearer_ID_1 vs ".$row_array[_Bearer_ID]."<br>";
							}
						}
						found_Usage_Info($process_q, $inv_id_2, $row_array, $the_roue2);
					}
				}
			}
		}
		mysqli_free_result($QueryResu_2);
	}
	return;
}

function get_bearer_type($_nomen, $_mtce_party)
{
	$retu_Bearer_type = "";
	switch ($_nomen) {

		case "BILATERAL":
			$retu_Bearer_type = "B#BIL";
			break;
		case "ENDTOEND":
			$retu_Bearer_type = "B#N2N";
			break;
		case "RESTORATION":
			$retu_Bearer_type = "B#RSN";
			break;
		case "BACKHAUL":
			$retu_Bearer_type = "BKH#B";
			break;
		case "BACKBONE":
			$retu_Bearer_type = "BKB#B";
			break;
		case "OFFNETTRUNK":
			$retu_Bearer_type = "OFT#B";
			break;
		case "INTERTRUNK":
			$retu_Bearer_type = "IRT#B";
			break;
		case "LOGICALTRUNK":
			$retu_Bearer_type = "LLT#B";
			break;
		case "ADDDROPTRUNK":
			$retu_Bearer_type = "ADT#B";
			break;
		case "NNI":
			$retu_Bearer_type = "NNI#B";
			break;
		case "ICI":
			$retu_Bearer_type = "ICI#B";
			break;
		case "SUBBEARER":
			$retu_Bearer_type = "SUB#B";
			break;
		case "MPLS-TP":
			$retu_Bearer_type = "MTP#B";
			break;
		case "OTN":
			$retu_Bearer_type = "OTN#B";
			break;
		default:
			$retu_Bearer_type = "OTH#B";
			break;
	}

	switch ($_mtce_party) {

		case "GS":
			$retu_Bearer_type = "GS_$retu_Bearer_type";
			break;
		case "NT":
			$retu_Bearer_type = "NT_$retu_Bearer_type";
			break;
		case "ROMEO":
			$retu_Bearer_type = "ROMEO_$retu_Bearer_type";
			break;
		default:
			$retu_Bearer_type = "OTH_$retu_Bearer_type";
			break;
	}
	return $retu_Bearer_type;
}

function get_stm1e($p1, $p2, $p3, $p4, $p5)
{
	global $OTN_type_array;

	/*
	p1 = DataRate
	p2 = DataRatte Unit
	p3 = SDH flag
	p4 = DataRate Type
	p5 = Usage type
	 */
	$STM1E_Array = [];
	if ($p2) {

		if ('1' == $p3) {

			// SDH case
			$STM1E_Array = chk_jklm_ts($p1, $p2, $p4);

			if ("[][][]" == $STM1E_Array[0]) {
				//echo "$STM1E_Array[0] vs $p1 $p2<br>" ;
				$STM1E_Array[1] = -1;
				switch ($p2) {
					case "Kbps":
						switch ($p1) {
							case "1984.0000":
								$STM1E_Array[0] = "[][1][]";
								$STM1E_Array[1] = 2.4685 / 155.52;
								break;
						}
						break;
					case "Mbps":
						switch ($p1) {
							case "0.0770":
								$STM1E_Array[0] = "[][][1]";
								$STM1E_Array[1] = 0.0771 / 155.52;
								break;
							case "0.3090":
								$STM1E_Array[0] = "[][][4]";
								$STM1E_Array[1] = 0.3084 / 155.52;
								break;
							case "0.6170":
								$STM1E_Array[0] = "[][][8]";
								$STM1E_Array[1] = 0.6168 / 155.52;
								break;
							case "2.0480":
								$STM1E_Array[0] = "[][1][]";
								$STM1E_Array[1] = 2.4685 / 155.52;
								break;
							case "2.3910":
								$STM1E_Array[0] = "[][1][]";
								$STM1E_Array[1] = 2.4685 / 155.52;
								break;
							case "2.4690":
								$STM1E_Array[0] = "[][1][]";
								$STM1E_Array[1] = 2.4685 / 155.52;
								break;
							case "4.0000":
								$STM1E_Array[0] = "[][2][]";
								$STM1E_Array[1] = 4.9370 / 155.52;
								break;
							case "12.3430":
								$STM1E_Array[0] = "[][5][]";
								$STM1E_Array[1] = 12.3425 / 155.52;
								break;
							case "34.5600":
								$STM1E_Array[0] = "[][14][]";
								$STM1E_Array[1] = 34.5590 / 155.52;
								break;
							case "44.7360":
								$STM1E_Array[0] = "[][21][]";
								$STM1E_Array[1] = 51.8385 / 155.52;
								break;
							case "50.0000":
								$STM1E_Array[0] = "[][21][]";
								$STM1E_Array[1] = 51.8385 / 155.52;
								break;
							case "51.8400":
								$STM1E_Array[0] = "[][21][]";
								$STM1E_Array[1] = 51.8385 / 155.52;
								break;
							case "56.7770":
								$STM1E_Array[0] = "[][23][]";
								$STM1E_Array[1] = 56.7755 / 155.52;
								break;

							case "103.6800":
								$STM1E_Array[0] = "[][42][]";
								$STM1E_Array[1] = 103.6770 / 155.52;
								break;
							case "300.0000":
								$STM1E_Array[0] = "[2][][]";
								$STM1E_Array[1] = 311.04 / 155.52;
								break;
							case "518.3850":
								$STM1E_Array[0] = "[][210][]";
								$STM1E_Array[1] = 518.385 / 155.52;
								break;
							case "518.3940":
								$STM1E_Array[0] = "[2][84][]";
								$STM1E_Array[1] = 518.394 / 155.52;
								break;
							case "570.2325":
								$STM1E_Array[0] = "[3][42][]";
								$STM1E_Array[1] = 570.2370 / 155.52;
								break;
							case "570.2235":
								$STM1E_Array[0] = "[3][42][]";
								$STM1E_Array[1] = 570.2370 / 155.52;
								break;
							case "881.2725":
								$STM1E_Array[0] = "[5][42][]";
								$STM1E_Array[1] = 881.2725 / 155.52;
								break;
							default:

								break;
						}
						break;
					case "Gbps":
						switch ($p1) {
							case "1":
								$STM1E_Array[0] = "[7][][]";
								$STM1E_Array[1] = 1088.64 / 155.52;
								break;
						}
						break;
				}
			}
		} else {

			// Non SDH Case
			$STM1E_Array = chk_non_sdh_speed($p1, $p2);
			//echo "[$p4] $p1 $p2 [$p5]<br>";

		}
	} else {
		// add by Lung, for datarate unit = "", 20200825
		$STM1E_Array[0] = "[][][]";
		$STM1E_Array[1] = 0;
	}

	return $STM1E_Array;
}

function chk_jklm_ts($_in_dataRate, $_in_dataRateUnit, $_in_dataRateType)
{
	//$__j, $__klm, $__ts
	global $OTN_type_array;
	$_to_stm1e = [];
	$_to_stm1e[0] = "[][][]";
	$_to_stm1e[1] = 0;
	$debug_str = 0;

	$is_otn = (array_key_exists($_in_dataRateType, $OTN_type_array)) ? 1 : 0;

	if ("PCS" == $_in_dataRateUnit) {
		$_to_stm1e[0] = "[p][c][s]";
		$_to_stm1e[1] = -0.000215;
	} else {

		if (1 == $is_otn) {
			if ("Gbps" != $_in_dataRateUnit) {
				$_to_stm1e[0] = "[W][R][O][N][G]";
				$_to_stm1e[1] = 0;
			} else {

				// 10 Gbps = 64 STM1E

				$_cnt_100g = $_cnt_40g = $_cnt_10g = $_cnt_2d5g = $_cnt_1d25g = 0;

				$tmp_in_dataRate = ($_in_dataRate);
				$_in_dataRate_in_Gbps = $tmp_in_dataRate;

				$_cnt_100g = (int) ($_in_dataRate_in_Gbps / 100);

				$_in_dataRate_in_Gbps_2 = $tmp_in_dataRate - ($_cnt_100g * 100);

				$_cnt_40g = (int) ($_in_dataRate_in_Gbps_2 / 40);
				$_cnt_40g = ($_cnt_40g >= 2) ? 2 : $_cnt_40g;
				$_in_dataRate_in_Gbps_3 = $_in_dataRate_in_Gbps_2 - ($_cnt_40g * 40);

				$_cnt_10g = (int) ($_in_dataRate_in_Gbps_3 / 10);
				$_cnt_10g = ($_cnt_10g >= 10) ? 10 : $_cnt_10g;
				$_in_dataRate_in_Gbps_4 = $_in_dataRate_in_Gbps_3 - ($_cnt_10g * 10);

				$_cnt_2d5g = (int) ($_in_dataRate_in_Gbps_4 / 2.5);
				$_cnt_2d5g = ($_cnt_2d5g >= 40) ? 40 : $_cnt_2d5g;
				$_in_dataRate_in_Gbps_5 = $_in_dataRate_in_Gbps_4 - ($_cnt_2d5g * 2.5);

				$_cnt_1d25g = (int) ($_in_dataRate_in_Gbps_5 / 1.25);
				$_cnt_1d25g = ($_cnt_1d25g >= 80) ? 80 : $_cnt_1d25g;
				$_in_dataRate_in_Gbps_6 = $_in_dataRate_in_Gbps_5 - ($_cnt_1d25g * 1.25);

				// echo "$_in_dataRate_in_Gbps $_in_dataRate_in_Gbps_2 $_in_dataRate_in_Gbps_3 $_in_dataRate_in_Gbps_4 $_in_dataRate_in_Gbps_5 $_in_dataRate_in_Gbps_6<br>";
				// echo "[$_cnt_1d25g][$_cnt_2d5g][$_cnt_10g][$_cnt_40g][$_cnt_100g]<br>";

				$otn2stm1e = ($_cnt_1d25g * 8) + ($_cnt_2d5g * 16) + ($_cnt_10g * 64) + ($_cnt_40g * 256) + ($_cnt_100g * 640);
				if (0 == $_in_dataRate_in_Gbps_6) {
					$_to_stm1e[0] = "[$_cnt_1d25g][$_cnt_2d5g][$_cnt_10g][$_cnt_40g][$_cnt_100g]";
					$_to_stm1e[1] = $otn2stm1e;
				} else {
					$_to_stm1e[0] = "[w][r][o][n][g]";
					$_to_stm1e[1] = 0;
				}
			}
		} else {

			//echo "here1<br>";
			$k_klm_ts_is_valid = false;

			$_in_dataRate_in_Mbps = $tmp_in_dataRate = 0;
			$_j_cnt = $_klm_count = $ts_count = 0;
			switch ($_in_dataRateUnit) {
				case "Gbps":
					$tmp_in_dataRate = (int) ($_in_dataRate * 9953.2800 / 10 * 10000);
					$_in_dataRate_in_Mbps = $tmp_in_dataRate;
					break;
				case "Mbps":
					switch ($_in_dataRate) {
						case 0.077:
							$_in_dataRate = 0.0771;
							break;
						default:

							break;
					}
					$tmp_in_dataRate = (int) ($_in_dataRate * 10000);
					$_in_dataRate_in_Mbps = $tmp_in_dataRate;
					//echo "$tmp_in_dataRate<br>";
					break;
				case "Kbps":
					$tmp_in_dataRate = (int) ($_in_dataRate / 64 * 771);
					$_in_dataRate_in_Mbps = $tmp_in_dataRate;
					//echo "Unit in Kbps  : $tmp_in_dataRate<br>";
					break;
			}

			$loop_cnt = 0;
			$_mod_ts_cnt = (($_in_dataRate * 10000) % 24685);
			if (0 == $_mod_ts_cnt and 'Mbps' == $_in_dataRateUnit) {
				$k_klm_ts_is_valid = true;
				$_klm_count = (($_in_dataRate * 10000) / 24685);
				$_j_cnt = $ts_count = 0;
			} else {

				//if ( $tmp_in_dataRate == 99532800) $debug_str = 1;
				while ($tmp_in_dataRate >= 0) {
					//echo "$tmp_in_dataRate<br>";
					$loop_cnt += 1;
					if ($tmp_in_dataRate >= 1555200) {
						$tmp_in_dataRate -= 1555200;
						$_j_cnt += 1;
					} else {
						if ($tmp_in_dataRate >= 24685) {
							$tmp_in_dataRate -= 24685;
							$_klm_count += 1;

							if (0 == $tmp_in_dataRate) {
								$k_klm_ts_is_valid = true;
								//echo "here 0 <br>";
								break;
							}
						} else {
							if ($tmp_in_dataRate >= 771) {
								$tmp_in_dataRate -= 771;
								$ts_count += 1;
								if (0 == $tmp_in_dataRate) {
									$k_klm_ts_is_valid = true;
									//echo "here 1 <br>";
									break;
								}
							} else {
								if (0 == $tmp_in_dataRate) {
									$k_klm_ts_is_valid = true;
									//echo "here 2 <br>";
									break;
								} else {
									//echo "here 3 <br>";
									break;
								}
							}
						}
					}

					if ($debug_str) {
						echo "$tmp_in_dataRate [$_j_cnt][$_klm_count][$ts_count]<br>";
					}

					if ($loop_cnt > 650) {
						// max 640 for 100G conversion

						//echo "C : $_in_dataRate $_in_dataRateUnit ( $_j_cnt J ) ( $_klm_count klm ) ( $ts_count ts )";
						break;
					}
				}
			}
			//echo "completed";
			//echo "C : $_in_dataRate $_in_dataRateUnit ( $_j_cnt J ) ( $_klm_count klm ) ( $ts_count ts )";
			if ($k_klm_ts_is_valid) {
				//if ( (int)(($_j_cnt * 1555200)+(int)($_klm_count*24685)+(int)($ts_count * 771)) - (int)($_in_dataRate * 10000) == 0) {
				if ((int) (($_j_cnt * 1555200) + (int) ($_klm_count * 24685) + (int) ($ts_count * 771)) - (int) ($_in_dataRate_in_Mbps) == 0) {
					$_to_stm1e[0] = "[" . $_j_cnt . "][" . $_klm_count . "][" . $ts_count . "]";
					$_to_stm1e[1] = ($_j_cnt) + ($_klm_count / 63) + ($ts_count / 63 / 32);
					//echo " == >  GOOD<br>";
				} else {
					/**/
					echo "<b>(int)(($_j_cnt * 1555200)+(int)($_klm_count*24685)+(int)($ts_count * 771)) </b><br>";
					echo "J $_j_cnt " . (int) (($_j_cnt * 1555200)) . "<br>";
					echo "KLM $_klm_count " . (int) (($_klm_count * 24685)) . "<br>";
					echo "TS $ts_count " . (int) (($ts_count * 771)) . "<br>";
					echo "Speed $_in_dataRate " . $_in_dataRate * 10000 . "<br>";
					if ($debug_str) {
						echo "C : $_in_dataRate $_in_dataRateUnit ( $_j_cnt J ) ( $_klm_count klm ) ( $ts_count ts )";
					}

					//echo " == >  FAIL  <br>";
				}
			} else {
				$_j_cnt = $_klm_count = $ts_count = 0;
				$all_j = $all_klm = $all_ts = false;
				//$u_in_klm = $_in_dataRate*10000 / 24685;
				//echo "$u_in_klm vs ".floor($u_in_klm)." <br>";
				$j_remainder = $_in_dataRate - (floor($_in_dataRate * 10000 / 1555200) * 1555200 / 10000);
				$klm_remainder = $_in_dataRate - (floor($_in_dataRate * 10000 / 24685) * 24685 / 10000);
				$ts_remainder = $_in_dataRate - (floor($_in_dataRate * 10000 / 771) * 771 / 10000);

				if ($_in_dataRate >= 155.52 && 0 == $j_remainder) {
					$all_j = ($_in_dataRate >= 155.52) ? true : false;
					$_j_cnt = $_in_dataRate * 10000 / 1555200;
					//echo "step 1<br>";
				}
				//echo "03 $_j_cnt $_klm_count $ts_count<br>";
				if ($all_j) {
				} else {
					//echo "here<br>";
					//echo "$klm_remainder <==";
					if ($_in_dataRate >= 2.4685 && 0 == $klm_remainder) {
						$all_klm = ($_in_dataRate >= 2.4685) ? true : false;
						$_klm_count = $_in_dataRate * 10000 / 24685;
						//if ($all_klm) echo "$ts_count step 2<br>";
					}
					//echo "04 $_j_cnt $_klm_count $ts_count<br>";
					if ($all_klm) {
					} else {
						if ($_in_dataRate >= 0.0771 && 0 == $ts_remainder) {
							$all_ts = ($_in_dataRate >= 0.0771) ? true : false;
							$ts_count = $_in_dataRate * 10000 / 771;
							//echo "step 3<br>";
						}
					}
				}

				//echo "05 $_j_cnt $_klm_count $ts_count<br>";
				if ($all_j || $all_klm || $all_ts) {
					/*
					echo "J $_j_cnt<br>";
					echo "KLM $_klm_count<br>";
					echo "TS $ts_count<br>";
					 */
					if ((int) (($_j_cnt * 1555200) + ($_klm_count * 24685) + ($ts_count * 771)) - (int) ($_in_dataRate * 10000) == 0) {
						//echo " == >  GOOD<br>";
						$_to_stm1e[0] = "[" . $_j_cnt . "][" . $_klm_count . "][" . $ts_count . "]";
						$_to_stm1e[1] = ($_j_cnt) + ($_klm_count / 63) + ($ts_count / 63 / 32);
					} else {
						/*
						echo "J $_j_cnt ".(int)(($_j_cnt * 1555200))."<br>";
						echo "KLM $_klm_count ".(int)(($_klm_count * 1555200))."<br>";
						echo "TS $ts_count ".(int)(($ts_count * 1555200))."<br>";
						 */
						if ($debug_str) {
							echo "A : $_in_dataRate $_in_dataRateUnit ( $_j_cnt J ) ( $_klm_count klm ) ( $ts_count ts )<br>";
						}

						if ($debug_str) {
							echo " == >  FAIL  " . (int) (($_j_cnt * 1555200) + ($_klm_count * 24685) + ($ts_count * 771)) - (int) ($_in_dataRate * 10000) . "<br>";
						}
					}
				} else {

					$_j_cnt = floor($_in_dataRate / 1555200 / 10000);
					$_klm_count = floor(($_in_dataRate - ($_j_cnt * 1555200 / 10000)) / 24685 / 10000);
					$ts_count = floor((($_in_dataRate - ($_j_cnt * 1555200 / 10000)) - ($_klm_count * 24685 / 10000)) / 771 / 10000);

					//echo "B $_in_dataRate $_in_dataRateUnit  $_j_cnt J   $_klm_count klm   $ts_count ts";
					if (($_j_cnt * 1555200) + ($_klm_count * 24685) + ($ts_count * 771) == (int) ($_in_dataRate * 10000)) {
						$_to_stm1e[0] = "[" . $_j_cnt . "][" . $_klm_count . "][" . $ts_count . "]";
						$_to_stm1e[1] = ($_j_cnt) + ($_klm_count / 63) + ($ts_count / 63 / 32);
						//echo " == >  GOOD<br>";
					} else {
						if ($debug_str) {
							echo "B : $_in_dataRate $_in_dataRateUnit ( $_j_cnt J ) ( $_klm_count klm ) ( $ts_count ts )";
						}

						if ($debug_str) {
							echo " == >  FAIL<br>";
						}
					}
				}
			}
		}
	}
	if ($debug_str) {
		print_r($_to_stm1e);
	}

	return $_to_stm1e;
}

function chk_non_sdh_speed($_in_dataRate, $_in_dataRateUnit)
{

	/*
	1 STM1E = 63 E1
	1 E1 = 32 TS

	1 STM1E ==> 155.52 Mbps
	1 E1 == > 2.468571429 Mbps
	1 TS == > 0.077142857 Mbps

	1 STM1E ==> 1 STM1E
	1 E1 == > 0.015873016 STM1E
	1 TS == > 0.000496032 STM1E

	 */

	$_to_stm1e = [];
	$_to_stm1e[0] = "[][][]";
	$_to_stm1e[1] = 0;
	$_is_valid_15552 = false;
	$_j_cnt = $_klm_count = $ts_count = 0;
	$debug_str = 0;

	if ("Mbps" == $_in_dataRateUnit) {
		$_in_dataRate10000 = (int) ($_in_dataRate * 10000);
		$tmp_in_stm1e = (int) ($_in_dataRate10000 / 1555200);
		$tmp_in_dataRate = ($_in_dataRate10000 / 1555200);
		if ($tmp_in_dataRate - $tmp_in_stm1e == 0) {
			$_is_valid_15552 = true;
			$_to_stm1e[0] = "[n][o][n]";
			$_to_stm1e[1] = $tmp_in_stm1e;
		} else {
			// 2M
			if ($_in_dataRate >= 1.5440 && $_in_dataRate <= 2.4690) {
				$_to_stm1e[0] = "[n][o][n]";
				$_to_stm1e[1] = 2.4680 / 155.52;
			} else {
				$_to_stm1e[0] = "[n][o][n]";
				$_to_stm1e[1] = -0.000215;
			}

			switch ($_in_dataRate) {
				case "4.0000":
					$_to_stm1e[1] = 4 * 2.4685 / 2 / 155.5200;
					break;
				case "8.0000":
					$_to_stm1e[1] = 8 * 2.4685 / 2 / 155.5200;
					break;
				case "16.0000":
					$_to_stm1e[1] = 16 * 2.4685 / 2 / 155.5200;
					break;

				case "10.0000":
					$_to_stm1e[1] = 10 / 155.5200;
					break;
				case "20.0000":
					$_to_stm1e[1] = 20 / 155.5200;
					break;
				case "30.0000":
					$_to_stm1e[1] = 30 / 155.5200;
					break;
				case "40.0000":
					$_to_stm1e[1] = 40 / 155.5200;
					break;

				case "50.0000":
					$_to_stm1e[1] = 50 / 155.5200;
					break;
				case "60.0000":
					$_to_stm1e[1] = 60 / 155.5200;
					break;
				case "90.000":
					$_to_stm1e[1] = 90 / 155.5200;
					break;

				case "100.0000":
					$_to_stm1e[1] = 100 / 155.5200;
					break;

				case "500.0000":
					$_to_stm1e[1] = 500 / 155.5200;
					break;

				case "51.8400":
					$_to_stm1e[1] = 0.015873;
					break;
				case "78.9935":
					$_to_stm1e[1] = 78.9935 / 155.5200;
					break;
				case "150.0000":
					$_to_stm1e[1] = 1;
					break;
				case "300.0000":
					$_to_stm1e[1] = 2;
					break;
				case "622":
					$_to_stm1e[1] = 622.0800 / 155.5200;
					break;
				case "822.0800":
					$_to_stm1e[1] = 822.0800 / 155.5200;
					break;
				case "2488.0000":
					$_to_stm1e[1] = 2488.3200 / 155.5200;
					break;
				case "1.0000":
					$_to_stm1e[1] = 0.063492;
					break;
				default:
					$_to_stm1e[1] = $_in_dataRate / 155.5200;
					break;
			}
		}
	} else {
		$_to_stm1e[0] = "[n][o][n]";
		$_to_stm1e[1] = -0.000215;
		switch ($_in_dataRateUnit) {
			case "Gbps":
				switch ($_in_dataRate) {
					case "1.0000":
						$_to_stm1e[1] = 7;
						break;
					case "2.0000":
						$_to_stm1e[1] = 14;
						break;
					case "2.5000":
						$_to_stm1e[1] = 16;
						break;
					case "3.0000":
						$_to_stm1e[1] = 20;
						break;
					case "10.0000":
						$_to_stm1e[1] = 64;
						break;
					case "40.0000":
						$_to_stm1e[1] = 256;
						break;
					case "100.0000":
						$_to_stm1e[1] = 640;
						break;
				}
				break;
			case "Kbps":
				// 64 K = 1 TS = 0.000496032 STM1E
				//$TS_in_STM1E = 0.000496032;
				$TS_in_STM1E = 1 / 63 / 32;
				switch ($_in_dataRate) {
					case "4.8000":
						$_to_stm1e[1] = 0.075 * $TS_in_STM1E;
						break;
					case "9.6000":
						$_to_stm1e[1] = 0.15 * $TS_in_STM1E;
						break;
					case "64.0000":
						$_to_stm1e[1] = 1 * $TS_in_STM1E;
						break;
					case "128.0000":
						$_to_stm1e[1] = 2 * $TS_in_STM1E;
						break;
					case "256.0000":
						$_to_stm1e[1] = 4 * $TS_in_STM1E;
						break;
					case "384.0000":
						$_to_stm1e[1] = 6 * $TS_in_STM1E;
						break;
					case "512.0000":
						$_to_stm1e[1] = 8 * $TS_in_STM1E;
						break;
					case "768.0000":
						$_to_stm1e[1] = 12 * $TS_in_STM1E;
						break;
					case "1024.0000":
						$_to_stm1e[1] = 16 * $TS_in_STM1E;
						break;
					case "1984.0000":
						$_to_stm1e[1] = 31 * $TS_in_STM1E;
						break;
				}

				break;
			case "PCS":
				$_to_stm1e[0] = "[p][c][s]";
				$_to_stm1e[1] = -0.000215;
				break;
		}
	}
	if ($debug_str) {
		print_r($_to_stm1e);
	}

	return $_to_stm1e;
}

function get_otn_list()
{
	global $OTN_type_array;
	global $insightDBConn;
	$q_otn = "
			SELECT
				CodeValue, Description, ActiveFlag
			FROM
				tblGenericCode
			where
				CodeType = 'InvBWT' and
				FilterCode = 'OTN' and
				ActiveFlag
		";
	$Q_OTN_Resu = mysqli_query($insightDBConn, $q_otn);
	$num_Q_OTN_rows = mysqli_num_rows($Q_OTN_Resu);
	if ($num_Q_OTN_rows) {
		while ($Query_OTN = mysqli_fetch_array($Q_OTN_Resu, MYSQLI_ASSOC)) {
			$OTN_type = $Query_OTN['CodeValue'];

			$OTN_type_array[$OTN_type] = $OTN_type;
		}
	}

	//return

}
