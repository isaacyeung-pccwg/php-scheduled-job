<?php
/**
 * 通过登录帐号或是用户注册信息返回用户姓名全称
 * @param <mixed> $userData 如果是字符串，则是用户登录帐号，如果是数组，则是用户基本信息
 * @return <string>  返回用户名全称
 */
function getUserFullName($userData) {
// 如果输入的是登录名称，则查询用户基本信息
  if(is_string($userData)) {
    $sql = "SELECT StaffNameFirst, StaffNameLast, StaffNickname FROM tblStaffInfo WHERE LoginName='".$userData."'";
    $userData = getOneRow($sql);
  }
  $fullName = '';
  if($userData['StaffNameLast']!='') {
    $fullName=$userData['StaffNameLast'].", ".$userData['StaffNameFirst'];
  }
  if($userData['StaffNickname']) {
    $fullName .= ", ".$userData['StaffNickname'];
  }
  return $fullName;
}

//Task 5128
//When updateInvStatusByInvId are amended in the future, need to copy the updated scripts to cron job server and make sure the cron job is working properly.
function updateInvStatusByInvId($inv_id, $inv_status_org, $action, $inv_current_step_org) {
	global $PHP_AUTH_USER;
    global $insightDBConn;
	$inv_current_step = 0;
	
	//no of item's for currentstep = 11 or 12
	$sql = "SELECT COUNT(*) FROM tblISInvLine WHERE InvoiceID = '".$inv_id."' AND (CurrentStep = 11 OR CurrentStep = 12)";
	$count = getOneCell($sql);
	
	if($count==0){
		//min(CurrentStep) from tblISInv of the IS where Status is not “Cancelled” or “Disputed”
		$sql1 = "SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = '".$inv_id."' AND (LineStatus IS NULL OR (LineStatus != 'Disputed' AND LineStatus != 'Cancelled' AND LineStatus != 'Rejected'))";
	} else {
		$sql1 = "SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = '".$inv_id."' AND (CurrentStep = 11 OR CurrentStep = 12)";
	}

	$inv_current_step = getOneCell($sql1);

	
	//max(Sequence) from tblPCActFlow of the IS
	$sql2 = "SELECT MAX(Sequence) FROM tblPCActFlow WHERE LevelInd ='IS' AND ReferenceID = '".$inv_id."' ";
	$max_sequence = getOneCell($sql2);
	
	//If InvCurrentStep = 0 or = max(Sequence) from tblPCActFlow of the IS
	if ($inv_current_step == 0 || $inv_current_step == $max_sequence){
		
		$sql3 = "SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = '".$inv_id."' AND (LineStatus IS NULL OR LineStatus != 'Cancelled' OR LineStatus != 'Rejected')";
		$inv_current_step = getOneCell($sql3);
		
		if($inv_current_step == 0){
			$sql4 = "SELECT LineStatus FROM tblISInvLine WHERE InvoiceID = '".$inv_id."' AND (LineStatus = 'Rejected')";
			$query4 = mysqli_query($insightDBConn, $sql4);
			$resultfound = mysqli_num_rows($query4);
			if($resultfound){
				$inv_status = "Rejected";
			}else{
				$inv_status = "Cancelled";
			}
		}elseif($inv_current_step == $max_sequence){
			$inv_status = "Processed";
		}else{
			$inv_status = "Disputed";
		}		
		
	} else {
		$inv_status = getInvStatusFromInvLines($inv_id,$count);	
	}
	
	if (!$inv_status) return false;
	
	if($inv_status == "Rejected" || $inv_status == "Cancelled"){
		$sql  = "UPDATE tblISInvoice SET InvoiceStatus='$inv_status', InvCurrentStep ='0' WHERE ID='$inv_id'";
	} else if($inv_status == "Disputed"){
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status."', InvCurrentStep ='".$inv_current_step."' WHERE ID='".$inv_id."'";
	} else {
		$OnHoldMsg = "";
		$OnHoldFound = setInvoiceOnHoldStatus($inv_id);
		if ($OnHoldFound){
			$OnHoldMsg = " (On-hold)";
		}
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status.$OnHoldMsg."', InvCurrentStep =(SELECT DISTINCT Sequence FROM tblGenericCode WHERE (CodeCat = 'Status' or CodeCat = 'CNStatus') AND CodeType = 'ISStatus' AND Description ='".$inv_status."') WHERE ID='".$inv_id."'";
	}
	/*
	if($inv_status == "Rejected" || $inv_status == "Cancelled"){
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status."', InvCurrentStep ='0' WHERE ID='".$inv_id."'";
	} else {
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status."', InvCurrentStep =(SELECT Sequence FROM tblGenericCode WHERE CodeCat = 'Status' AND CodeType = 'ISStatus' AND Description ='".$inv_status."') WHERE ID='".$inv_id."'";
	}
	*/
	//$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status."', InvCurrentStep =(SELECT Sequence FROM tblGenericCode WHERE CodeCat = 'Status' AND CodeType = 'ISStatus' AND Description ='".$inv_status."') WHERE ID='".$inv_id."'";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		if($inv_status == "Rejected" || $inv_status == "Cancelled"){
			$sql2 = "UPDATE tblISMatchCI SET Quantity = '0', Amount ='0' WHERE InvLineID IN (SELECT ID FROM tblISInvLine WHERE InvoiceID = '$inv_id')";
			mysqli_query($insightDBConn, $sql2);
			$sql3 = "UPDATE tblISMatchReceipt SET MatchQty = '0' WHERE CIMatchID IN (SELECT ID FROM tblISMatchCI WHERE InvLineID IN (SELECT ID FROM tblISInvLine WHERE InvoiceID = '$inv_id'))";
			mysqli_query($insightDBConn, $sql3);
		}
		if ($inv_current_step_org != $inv_current_step){
			createStatusChangeEventLog($inv_id, $inv_status_org, $inv_status, $action, $inv_current_step_org);
			//***send email to processor of the "current step"
			//sendEmailStatusChange($inv_id, "insight");
			sendEmailStatusChange($inv_id, $PHP_AUTH_USER);
		}		
		return $inv_status; 
	} else {
		return false;
	}

}

function createStatusChangeEventLog($evl_ref_id, $inv_status_org, $inv_status, $action, $inv_current_step_org){
	global $PHP_AUTH_USER;
    global $insightDBConn;
	
	if($PHP_AUTH_USER=="" || $PHP_AUTH_USER == "insight"){
		$role = getUserFullName("insight");
	} else {
		$RoleNameArr = [];
		$RoleAndStatusArr = getInvoiceStatus();
		
		foreach($RoleAndStatusArr as $r) {
			$RoleNameArr[$r['Sequence']]=$r['RoleName'];
		}
		$role = $RoleNameArr[$inv_current_step_org];
	}
	
	/*$RoleData = getPaymentRole();
	$role = $RoleData[0]['Role'];
	
	if($role==""){
		if($PHP_AUTH_USER==""){
			$PHP_AUTH_USER = "insight";
		}
		$role = getUserFullName($PHP_AUTH_USER);
	}*/
	/*
	if($PHP_AUTH_USER==""){	
		$PHP_AUTH_USER = "insight";
		global $intranet_naming;
		$role = "$intranet_naming System";
	} else {
		$RoleData = getPaymentRole();
		$role = $RoleData[0]['Role'];
	}*/
	$Description = "status changed from ".$inv_status_org." to ".$inv_status." by ".$role;

	$eventSql = "INSERT INTO tblPCEventLog SET LevelInd='ISInv', ReferenceID='".$evl_ref_id."', ".
		  "LogDate='".date('Y-m-d H:i:s')."', LogUser='".$PHP_AUTH_USER."', DocType='STATUS', ".
		  "Action='".$action."', Description='".$Description."' ";
	mysqli_query($insightDBConn, $eventSql);

}

function ISID($value) {
	return "IS".sprintf("%08d", $value);
}

// should call this function after the current step is updated 
function sendEmailStatusChange($inv_id, $user) { 
	global $server_path;

	// prepare data
	$inv_id_long = ISID($inv_id);
	$inv_header = getInvoiceHeader($inv_id);
	$inv_header["Role"] = getActFlow($inv_id, "is");
	if($user==""){
		$user = "insight";
	}

	// recipient
	$to_id = $inv_header["Role"][$inv_header["InvCurrentStep"]];
	/*if($to_id=="" && $user=="insight"){
		return;
	}*/
	$to_emails = getRecipientEmails($to_id);		
	
	// subject
	$subject = "Invoice Settlement : $inv_id_long";

	// content message
	$message = "Invoice Settlement ".$inv_id_long." has been updated by ".getUserFullName($user).".\r\n\n";	
	$message .= "Status changed to ".findISCurrentStepName($inv_id, $inv_header["InvCurrentStep"]).".\r\n\n";	
	$message .= "Creator :  ".getUserFullName($inv_header["Role"]["1"])."\r\n\n";
	$message .= "Functional Verifier :  ".getUserFullName($inv_header["Role"]["2"])."\r\n\n";
	$message .= "Payment Processor :  ".getUserFullName($inv_header["Role"]["10"])."\r\n\n";
	$message .= "Voucher Processor :  ".getUserFullName($inv_header["Role"]["11"])."\r\n\n";
	$message .= "Record Creation Date :  ".date("d-M-Y", strtotime($inv_header["CreateDate"]))."\r\n\n";
	$message .= "Signed Company :  ".findSignedCoName($inv_header["SignedCo"])."\r\n\n";
	$message .= "Vendor Name :  ".findVendorName($inv_header["VendorCode"])."\r\n\n";
	$message .= "Invoice Amount (Local Curr) :  ".$inv_header["Currency"]." ";
	$message .= ($inv_header["Currency"]=="JPY"||$inv_header["Currency"]=="KRW")?number_format($inv_header["InvoiceAmount"],0):number_format($inv_header["InvoiceAmount"],2);
	$message .= "\r\n\n";
	$message .= "Your request has been routed to ".getUserFullName($to_id).".\r\n\n";
	$message .= "Please click below for request $inv_id_long details.\r\n\n";
	$message .="************************************************************\r\n\n";
	$message .="Please Note: If clicking on the URL does not work,\r\n\n";
	$message .="please copy and paste the entire URL in your browser window\r\n\n";
	$message .="************************************************************\r\n\n";
	$message .= "$server_path".preg_replace('/.*htdocs/','',getcwd())."/payment.php?id=".$inv_id;
	if($user=="insight"){
		if($to_emails){
			sendEmailFromInsight($to_emails, $subject, $message, []);
		}
	} else {
		$cc_emails = getRecipientEmails($user);
		sendEmailFromInsight($to_emails, $subject, $message, $cc_emails);
	}
}

function getInvoiceHeader($inv_id) {
	if (!$inv_id) return false;
    global $insightDBConn;
    $sql = "SELECT * FROM tblISInvoice WHERE ID = $inv_id";
    $query = mysqli_query($insightDBConn, $sql);
    if ($query) {
      return mysqli_fetch_assoc($query);
    } else {
      return false;
    }
}

function getActFlow($id, $type) {
    global $insightDBConn;
	if ($type=="pr") {
		$level_ind = "PRReq";
	} elseif ($type=="is") {
		$level_ind = "IS";
	} else 
		return false;
	
	$sql = "SELECT Sequence, ActionUser FROM tblPCActFlow WHERE LevelInd = '$level_ind' AND ReferenceID = $id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_assoc($query)) {
			$act_flow[$value["Sequence"]] = $value["ActionUser"];
		}
		return $act_flow;
	} else {
		return false;
	}
}

function getRecipientEmails($recipient_ids) {
    global $insightDBConn;
	$str_ids = is_array($recipient_ids) ? "'".implode("','", $recipient_ids)."'" : "'$recipient_ids'";

	$sql = "SELECT Email FROM tblStaffInfo WHERE LoginName IN ($str_ids)";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_assoc($query)) {
			$recipient[] = $value["Email"];
		} 
		return $recipient;
	} else {
		return false;
	}
}

function sendEmailFromInsight($recipient, $subject, $message, $cc, $attachment=null) { 
	//require phpInc/config.inc.php
	global $webhynet_email;
	global $intranet_naming;
	$senderID = $webhynet_email;
	$title_fr = "$intranet_naming System";

	//$sender = getRecipientEmails($senderID);
	global $ATTACH_SAVE_URL;

	$title_to = $recipient;
	$title_to[count($title_to)-1] = implode(", ", $title_to); 
	
	if ($attachment) {
		// no cc when sending with attachment
		foreach ($recipient as $to) {
			// $sent = sendMIMEMail("wkyeung@hotmail.com", "wkyeung@pccwglobal.com", "subject", "message", "file/100604_1828.txt", "100604_1828.txt");		
			//$sent = sendMIMEMail($webhynet_email, $to, $subject, $message, $ATTACH_SAVE_URL."/".$attachment, $attachment);
			$sent = sendMIMEMail($senderID, $to, $subject, $message, $ATTACH_SAVE_URL."/".$attachment, $attachment);
		}
	} else {
		//$sent = smtp_mailcc($recipient, $title_to, $subject, $message, $webhynet_email, $title_fr, $cc);
		$sent = smtp_mailcc($recipient, $title_to, $subject, $message, $senderID, $title_fr, $cc);
	}
	if ($sent) return true;
}

function setInvoiceOnHoldStatus($inv_id) {
  global $insightDBConn;
  $sql = "SELECT iv.ID FROM tblISInvoice as iv, tblISInvLine as il WHERE iv.ID = il.InvoiceID AND iv.InvCurrentStep = il.CurrentStep AND il.LineStatus='On-hold' AND iv.ID = $inv_id";
  $query = mysqli_query($insightDBConn, $sql);
  $resultfound = mysqli_num_rows($query);

  if($resultfound){
    return true;
  }else{
    return false;
  }
}

function getInvStatusFromInvLines($inv_id,$count) {
  if($count==0){
    $sql = "SELECT DISTINCT Description FROM tblGenericCode WHERE (CodeCat = 'Status' OR CodeCat = 'CNStatus') AND CodeType = 'ISStatus' AND Sequence = (
			SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = $inv_id AND (LineStatus IS NULL OR (LineStatus != 'Disputed' AND LineStatus != 'Cancelled')))";
  } else {
    $sql = "SELECT DISTINCT Description FROM tblGenericCode WHERE (CodeCat = 'Status' OR CodeCat = 'CNStatus') AND CodeType = 'ISStatus' AND Sequence = (
			SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = $inv_id AND (CurrentStep = 11 OR CurrentStep = 12))";
  }
  return getOneCell($sql);
}

function getInvoiceStatus() {
  $sql ="SELECT s.Sequence,s.CodeValue as Button,s.Description as Status, r.CodeValue as Role, r.Description as RoleName ".
      "FROM tblGenericCode as s left join  tblGenericCode as r on s.Sequence=r.Sequence and r.CodeType='ISStatus' and r.CodeCat='Role' ".
      //"WHERE s.CodeType='ISStatus' AND s.CodeCat='Status' ORDER BY s.Sequence ASC";
      "WHERE s.CodeType='ISStatus' AND (s.CodeCat='Status' or s.CodeCat='CNStatus') GROUP BY s.Sequence ORDER BY s.Sequence ASC";
  $StatusArr = getQueryResult($sql);
  return $StatusArr;
}

function findISCurrentStepName($ref_id, $inv_current_step) {
  if (!$ref_id || !$inv_current_step) return false;

  $sql = "SELECT StatusName FROM tblPCActFlow
		WHERE LevelInd = 'IS' AND Sequence = $inv_current_step AND ReferenceID = $ref_id";
  return getOneCell($sql);
}

function findSignedCoName($signed_co) {
  $sql = "SELECT CASE WHEN Branch IS NULL THEN CoName ELSE CONCAT(CoName, ' - ', Branch) END AS CoName  
		FROM tblRegisteredCo WHERE ID = $signed_co";
  return getOneCell($sql);
}

function findVendorName($vendor_code) {
  global $insightDBConn;
  $sql = "SELECT CoName FROM tblVendor WHERE EpicorCode <> '' AND EpicorCode = '$vendor_code'";
  $query = mysqli_query($insightDBConn, $sql);
  if ($query) {
    $full_name = '';
    while ($value = mysqli_fetch_assoc($query)) {
      $full_name = $value["CoName"];
    }
    return $full_name;
  } else {
    return false;
  }
}

