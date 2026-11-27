#!/usr/local/bin/php -q
<?php

	include_once(realpath(__DIR__ . "/../common/common.inc.php"));
	include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));
	include_once(realpath(__PCT_PHP_INC_ROOT__."/email.inc.php"));
	
	global $insightDBConn;
	
	//daydiff = 86400 s  for 1 day
	$one_hr = 86400 / 24;  //3600
	$now=time();
	
	//Get escalation reference 
	$SQL="SELECT Appr_1st_Esc, Appr_n_Esc, Proc_1st_Esc, Proc_n_Esc 
		FROM tblEForm_Alert WHERE Type='OT'";
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	$Appr_1st_Esc=$row->Appr_1st_Esc;
	$Appr_n_Esc=$row->Appr_n_Esc;
	$Proc_1st_Esc=$row->Proc_1st_Esc;
	$Proc_n_Esc=$row->Proc_n_Esc;
	
	$Appr_1st_Esc_ref = $Appr_1st_Esc * $one_hr;
	$Appr_n_Esc_ref = $Appr_n_Esc * $one_hr;
	$Proc_1st_Esc_ref = $Proc_1st_Esc * $one_hr;
	$Proc_n_Esc_ref = $Proc_n_Esc * $one_hr;
	
	echo "<Br>Appr_1st_Esc_ref=".$Appr_1st_Esc_ref;
	echo "<Br>Appr_n_Esc_ref=".$Appr_n_Esc_ref;
	echo "<Br>Proc_1st_Esc_ref=".$Proc_1st_Esc_ref;
	echo "<Br>Proc_n_Esc_ref=".$Proc_n_Esc_ref;
	

	//==================================
	//Step - 1 :  Get awaiting approval list
	//==================================
	$SQL="SELECT ID, ReqDate, Appr_1st_Esc, Appr_n_Esc, Proc_1st_Esc, Proc_n_Esc
		FROM tblOvTrvl WHERE FormStatus = 'W'";
	
	//echo $SQL;
	$res=mysqli_query($insightDBConn,$SQL);
	while($row=mysqli_fetch_object($res)){
		$ID=$row->ID;
		$ReqDate=$row->ReqDate;
		$ReqDate=explode(" ",$ReqDate);
		$Ary_ReqDate=explode("-",$ReqDate[0]);
		$Req_yy=$Ary_ReqDate[0];
		$Req_mm=$Ary_ReqDate[1];
		$Req_dd=$Ary_ReqDate[2];
		
		$ReqDate_s=mktime(0,0,0,$Req_mm,$Req_dd,$Req_yy);
		
		$Appr_1st_Esc=$row->Appr_1st_Esc;
		$Appr_n_Esc=$row->Appr_n_Esc;
		$Proc_1st_Esc=$row->Proc_1st_Esc;
		$Proc_n_Esc=$row->Proc_n_Esc;
		
		if($Appr_1st_Esc && $Appr_n_Esc){ //both have data
			//compare $Appr_n_Esc
			$TimeDiff=$now-$Appr_n_Esc;
			if($TimeDiff>=$Appr_n_Esc_ref){
				if(EmailAppr($ID, $TimeDiff)){
					$SQL="UPDATE tblOvTrvl SET Appr_n_Esc='$now'
						WHERE ID='$ID'";
					mysqli_query($insightDBConn, $SQL);
				}
				//echo "<br>Case 1 : Email Appr - ID = $ID, TimeDiff = $TimeDiff";
			}
		
		}else if($Appr_1st_Esc && !$Appr_n_Esc){ //only Appr_1st_Esc have data
			//compare $Appr_1st_Esc
			$TimeDiff=$now-$Appr_1st_Esc;
			if($TimeDiff>=$Appr_n_Esc_ref){
				if(EmailAppr($ID, $TimeDiff)){
					$SQL="UPDATE tblOvTrvl SET Appr_n_Esc='$now'
						WHERE ID='$ID'";
					mysqli_query($insightDBConn, $SQL);
				}
				//echo "<br>Case 2 :Email Appr - ID = $ID, TimeDiff = $TimeDiff";
			}
	
		}else if(!$Appr_1st_Esc && !$Appr_n_Esc){ //both have no data
			//compare $ReqDate_s
			$TimeDiff=$now-$ReqDate_s;
			if($TimeDiff>=$Appr_1st_Esc_ref){
				if(EmailAppr($ID, $TimeDiff)){
					$SQL="UPDATE tblOvTrvl SET Appr_1st_Esc='$now'
						WHERE ID='$ID'";
					mysqli_query($insightDBConn, $SQL);
				}
				//echo "<br>Case 3 :Email Appr - ID = $ID, TimeDiff = $TimeDiff";
			}
	
		}//end if-else
	}//end while
	
	
	
/*
//no use for oversea travel

if($Proc_1st_Esc_ref || $Proc_n_Esc_ref){

	//==================================
	//Step - 2 :  Get awaiting process list
	//==================================
	$SQL="SELECT ID, Date1, Date2, Date3, Appr_1st_Esc, Appr_n_Esc, Proc_1st_Esc, Proc_n_Esc
		FROM tblOvTrvl WHERE FormStatus = 'A'";
	
	//echo $SQL;
	$res=mysql_query($SQL);
	while($row=mysql_fetch_object($res)){
		$ID=$row->ID;
		$ApprDate=0;
		$Date1=$row->Date1;
		$Date2=$row->Date2;
		$Date3=$row->Date3;
		if($Date1!='0000-00-00 00:00:00'){
			$Date1=explode(" ",$Date1);
			$Ary_Date1=explode("-",$Date1[0]);
			$Date1_yy=$Ary_Date1[0];
			$Date1_mm=$Ary_Date1[1];
			$Date1_dd=$Ary_Date1[2];
			$Date1_s=mktime(0,0,0,$Date1_mm,$Date1_dd,$Date1_yy);
			if($Date1_s>$ApprDate) $ApprDate=$Date1_s;
		}
		else if($Date2!='0000-00-00 00:00:00'){
			$Date2=explode(" ",$Date2);
			$Ary_Date2=explode("-",$Date2[0]);
			$Date2_yy=$Ary_Date2[0];
			$Date2_mm=$Ary_Date2[1];
			$Date2_dd=$Ary_Date2[2];
			$Date2_s=mktime(0,0,0,$Date2_mm,$Date2_dd,$Date2_yy);
			if($Date2_s>$ApprDate) $ApprDate=$Date2_s;
		}
		else if($Date3!='0000-00-00 00:00:00'){
			$Date3=explode(" ",$Date3);
			$Ary_Date3=explode("-",$Date3[0]);
			$Date3_yy=$Ary_Date3[0];
			$Date3_mm=$Ary_Date3[1];
			$Date3_dd=$Ary_Date3[2];
			$Date3_s=mktime(0,0,0,$Date3_mm,$Date3_dd,$Date3_yy);
			if($Date3_s>$ApprDate) $ApprDate=$Date3_s;
		}
		
		$Appr_1st_Esc=$row->Appr_1st_Esc;
		$Appr_n_Esc=$row->Appr_n_Esc;
		$Proc_1st_Esc=$row->Proc_1st_Esc;
		$Proc_n_Esc=$row->Proc_n_Esc;
		
		if($Proc_1st_Esc && $Proc_n_Esc){ //both have data
			//compare $Proc_n_Esc
			$TimeDiff=$now-$Proc_n_Esc;
			if($TimeDiff>=$Proc_n_Esc_ref){
				if(EmailProc($ID, $TimeDiff)){
					$SQL="UPDATE tblOvTrvl SET Proc_n_Esc='$now'
						WHERE ID='$ID'";
					mysql_query($SQL);
				}
				//echo "<br>Case 1 : Email Proc - ID = $ID, TimeDiff = $TimeDiff";
			}
		
		}else if($Proc_1st_Esc && !$Proc_n_Esc){ //only Proc_1st_Esc have data
			//compare $Proc_1st_Esc
			$TimeDiff=$now-$Proc_1st_Esc;
			if($TimeDiff>=$Proc_n_Esc_ref){
				if(EmailProc($ID, $TimeDiff)){
					$SQL="UPDATE tblOvTrvl SET Proc_n_Esc='$now'
						WHERE ID='$ID'";
					mysql_query($SQL);
				}
				//echo "<br>Case 2 :Email Proc - ID = $ID, TimeDiff = $TimeDiff";
			}
	
		}else if(!$Proc_1st_Esc && !$Proc_n_Esc){ //both have no data
			//compare $ApprDate
			$TimeDiff=$now-$ApprDate;
			if($TimeDiff>=$Proc_1st_Esc_ref){
				if(EmailProc($ID, $TimeDiff)){
					$SQL="UPDATE tblOvTrvl SET Proc_1st_Esc='$now'
						WHERE ID='$ID'";
					mysql_query($SQL);
				}
				//echo "<br>Case 3 :Email Proc - ID = $ID, TimeDiff = $TimeDiff";
			}
	
		}//end if-else
	}//end while
}//end if
*/
	

function EmailAppr($ID,$TimeDiff){
	global $webhynet_email;
	global $server_path;
	global $intranet_naming;
	
	global $insightDBConn;
	
	$Cc=[];
	
	//==========
	//Get Details
	//==========
	$SQL="SELECT 
		OTRefNo,
		DateFrm1,
		DateTo1,
		Dest1,
		DateFrm2,
		DateTo2,
		Dest2,
		DateFrm3,
		DateTo3,
		Dest3,
		ReqDate,
		tblStaffInfo.StaffNameFirst, 
		tblStaffInfo.StaffNameLast, 
		tblStaffInfo.StaffNickname,
		tblStaffInfo.OfficeLocation
		FROM tblOvTrvl
		LEFT JOIN tblStaffInfo ON tblStaffInfo.LoginName=tblOvTrvl.Requester
		WHERE ID='$ID'";
	//echo $SQL;
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	$OTRefNo=$row->OTRefNo;
	$OfficeLocation=$row->OfficeLocation;
	$ReqName=$row->StaffNameLast.", ".$row->StaffNameFirst;
  	if($row->StaffNickname) { $ReqName .= ", ".$row->StaffNickname; }
  	
  	$DateFrm1=$row->DateFrm1;
  	if(!is_null($DateFrm1) && $DateFrm1!='0000-00-00'){
  		$DateTo1=$row->DateTo1;
  		
  		$SQL="SELECT CountryName FROM tblCountry WHERE ID='$row->Dest1'";
  		$cty_res=mysqli_query($insightDBConn, $SQL);
  		$cty_row=mysqli_fetch_object($cty_res);
  		$Dest1=$cty_row->CountryName;
  	}
  	
  	$DateFrm2=$row->DateFrm2;
  	if(!is_null($DateFrm2) && $DateFrm2!='0000-00-00'){
  		$DateTo2=$row->DateTo2;
  		
  		$SQL="SELECT CountryName FROM tblCountry WHERE ID='$row->Dest2'";
  		$cty_res=mysqli_query($insightDBConn, $SQL);
  		$cty_row=mysqli_fetch_object($cty_res);
  		$Dest2=$cty_row->CountryName;
  	}
  	
  	$DateFrm3=$row->DateFrm3;
  	if(!is_null($DateFrm3) && $DateFrm3!='0000-00-00'){
  		$DateTo3=$row->DateTo3;
  		
  		$SQL="SELECT CountryName FROM tblCountry WHERE ID='$row->Dest3'";
  		$cty_res=mysqli_query($insightDBConn, $SQL);
  		$cty_row=mysqli_fetch_object($cty_res);
  		$Dest3=$cty_row->CountryName;
  	}
	$ReqDate=$row->ReqDate;
	
	//==========
	// message
	//==========
	$message = "";
	$message .= "Escalation email notice generated by Overseas Travel Application\r\n\n";
	$message .= "Please notice that there is an overseas travel application : ".$OTRefNo." which still waiting for your approval\r\n";
	$message .= "Below is the details of this application\r\n";
	$message .= "------------------------------------------------------------------------------------------------------------\r\n\n";
	$message .= "Reference No. : ".$OTRefNo."\r\n";
	$message .= "Requester : ".$ReqName."\r\n";
	$message .= "Requet Date : ".$ReqDate."\r\n";
	
	if(!is_null($DateFrm1) && $DateFrm1!='0000-00-00'){
		$message .= "Travel : $Dest1 ($DateFrm1 to $DateTo1)\r\n";
	}
	if(!is_null($DateFrm2) && $DateFrm2!='0000-00-00'){
		$message .= "Travel : $Dest2 ($DateFrm2 to $DateTo2)\r\n";
	}
	if(!is_null($DateFrm3) && $DateFrm3!='0000-00-00'){
		$message .= "Travel : $Dest3 ($DateFrm3 to $DateTo3)\r\n";
	}
	$message .= "\nPlease click below for all details.\r\n";
	/*
	$message .= "$server_path/eForm/Finance/Ot/ShowList.php?ID=";
  	$message .= $ID."&Action=new&Frm=Outlook\r\n";
	*/
	$message .= "$server_path/Insight-2.0-te-ui/#/te/".$ID;
  	
	/*
  	$message .= "For BlackBerry / Pocket PC user, please click below :\r\n";
 	$message .= "$server_path/eForm/Finance/Ot/PktPC/ShowList.php?ID=";
  	$message .= $ID."&Action=new";
	*/
  	
  	//====================
  	// subject
  	//====================
  	$subject = "Escalation Alert of Overseas Travel Application : ".$OTRefNo." --- Not approved yet!";
     
     //====================
  	// sender mail 
  	//====================
     $headers=$webhynet_email;
     
     //====================
  	// sender title
  	//====================
     $FromTitle="$intranet_naming System";
    
 	$send = 0;	
  	//====================
	//Find Approver
	//====================
	$SQL="SELECT Approver1, Approver2, Approver3, Status1, Status2, Status3
		FROM tblOvTrvl
		WHERE ID='$ID'
		";
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	if($row->Status1=='W' && $row->Approver1){
		
		//modified by karen 2008-07-24 
		//Check if approver 1 is found in exception table
		$SQL="SELECT * from tblEmailException where GroupID='OT' and LoginName='$row->Approver1'";
  		$ap1_res=mysqli_query($insightDBConn, $SQL);
  		if(!mysqli_num_rows($ap1_res)){
  			//Get Approver's Email
			$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
				 FROM tblStaffInfo WHERE LoginName='$row->Approver1'";

			$email_res=mysqli_query($insightDBConn, $SQL);
            if($email_res) {
                $email_row = mysqli_fetch_object($email_res);
                if (!is_null($email_row)) {
                    $recipient[] = '';
                    if($email_row->Email){
                        $recipient[0] = $email_row->Email;
                    }

                    $ApprName = '';
                    if ($email_row->StaffNameLast && $email_row->StaffNameFirst){
                        $ApprName = $email_row->StaffNameLast . ", " . $email_row->StaffNameFirst;
                    }

                    if ($email_row->StaffNickname) {
                        $ApprName .= ", " . $email_row->StaffNickname;
                    }

                    $appr_str = "To : $ApprName (Approver)\r\n\n";
                    $message = $appr_str . $message;


                    // here I send the email
                    if (smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)) {
                        $send = 1;
                    } else {
                        $send = 0;
                    }
                }
            }
  		}else{
  			//dont send email to approver
  			$send=1;
  		}//end if -else 
	}
	else if($row->Status2=='W' && $row->Approver2){
		//modified by karen 2008-07-24 
		//Check if approver 1 is found in exception table
		$SQL="SELECT * from tblEmailException where GroupID='OT' and LoginName='$row->Approver2'";
  		$ap2_res=mysqli_query($insightDBConn, $SQL);
        //Get Approver's Email
  		if(!mysqli_num_rows($ap2_res)){
			$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
				 FROM tblStaffInfo WHERE LoginName='$row->Approver2'";
			$email_res=mysqli_query($insightDBConn, $SQL);
            if($email_res){
                $email_row=mysqli_fetch_object($email_res);
                if(!is_null($email_row)){
                    $recipient[] = '';
                    if ($email_row->Email){
                        $recipient[0] = $email_row->Email;
                    }

                    $ApprName = '';
                    if($email_row->StaffNameLast && $email_row->StaffNameFirst){
                        $ApprName=$email_row->StaffNameLast.", ".$email_row->StaffNameFirst;
                    }
                    if($email_row->StaffNickname) { $ApprName .= ", ".$email_row->StaffNickname; }

                    $appr_str = "To : $ApprName (Approver)\r\n\n";
                    $message = $appr_str.$message;


                    // here I send the email
                    if(smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)){
                        $send=1;
                    }else{
                        $send=0;
                    }
                }
            }
  		}else{
  			//dont send email to approver
  			$send=1;
  		}//end if-else
  		
		
	}
	else if($row->Status3=='W' && $row->Approver3){
		
		//modified by karen 2008-07-24 
		//Check if approver 1 is found in exception table
		$SQL="SELECT * from tblEmailException where GroupID='OT' and LoginName='$row->Approver3'";
  		$ap3_res=mysqli_query($insightDBConn, $SQL);
  		if(!mysqli_num_rows($ap3_res)){
  			//Get Approver's Email
			$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
				 FROM tblStaffInfo WHERE LoginName='$row->Approver3'";
			$email_res=mysqli_query($insightDBConn, $SQL);
            if($email_res){
                $email_row=mysqli_fetch_object($email_res);
                if(!is_null($email_row)){
                    $recipient[] = '';
                    if ($email_row->Email){
                        $recipient[0] = $email_row->Email;
                    }

                    $ApprName = '';
                    if($email_row->StaffNameLast && $email_row->StaffNameFirst){
                        $ApprName=$email_row->StaffNameLast.", ".$email_row->StaffNameFirst;
                    }
                    if($email_row->StaffNickname) { $ApprName .= ", ".$email_row->StaffNickname; }

                    $appr_str = "To : $ApprName (Approver)\r\n\n";
                    $message = $appr_str.$message;


                    // here I send the email
                    if(smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)){
                        $send=1;
                    }else{
                        $send=0;
                    }
                }
            }

  		}else{
  			//dont send email to approver
  			$send=1;
  		}//end if-else
	}
	
	if(!$send) return false;
	else return true;
}


 
?>
