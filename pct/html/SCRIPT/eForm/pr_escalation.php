#!/usr/local/bin/php -q
<?php

	include_once(realpath(__DIR__ . "/../common/common.inc.php"));
	include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));
	include_once(realpath(__PCT_PHP_INC_ROOT__."/email.inc.php"));
	
	global $insightDBConn;
	
	//daydiff = 86400 s  for 1 day
	$one_hr = 86400 / 24;  //3600
	$now=time();
	
	$Veri_Esc_ref = 4 * 24 * $one_hr; //4 days
	$FinVeri_Esc_ref = 3 * 24 * $one_hr; //3 days
	
	//==========================
	//Step 1
	//==========================
	//Get escalation reference - normal
	$SQL="SELECT Veri_1st_Esc, Veri_n_Esc, FinVeri_1st_Esc, FinVeri_n_Esc, 
		Appr_1st_Esc, Appr_n_Esc, FinAppr_1st_Esc, FinAppr_n_Esc,  
		Proc_1st_Esc, Proc_n_Esc 
		FROM tblEForm_Alert WHERE Type='PR'";
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	
	$Veri_1st_Esc=$row->Veri_1st_Esc;
	$Veri_n_Esc=$row->Veri_n_Esc;
	$FinVeri_1st_Esc=$row->FinVeri_1st_Esc;
	$FinVeri_n_Esc=$row->FinVeri_n_Esc;
	$Appr_1st_Esc=$row->Appr_1st_Esc;
	$Appr_n_Esc=$row->Appr_n_Esc;
	$FinAppr_1st_Esc=$row->FinAppr_1st_Esc;
	$FinAppr_n_Esc=$row->FinAppr_n_Esc;
	$Proc_1st_Esc=$row->Proc_1st_Esc;
	$Proc_n_Esc=$row->Proc_n_Esc;
	
	$Veri_1st_Esc_ref = $Veri_1st_Esc * $one_hr;
	$Veri_n_Esc_ref = $Veri_n_Esc * $one_hr;
	$FinVeri_1st_Esc_ref = $FinVeri_1st_Esc * $one_hr;
	$FinVeri_n_Esc_ref = $FinVeri_n_Esc * $one_hr;
	$Appr_1st_Esc_ref = $Appr_1st_Esc * $one_hr;
	$Appr_n_Esc_ref = $Appr_n_Esc * $one_hr;
	$FinAppr_1st_Esc_ref = $FinAppr_1st_Esc * $one_hr;
	$FinAppr_n_Esc_ref = $FinAppr_n_Esc * $one_hr;
	$Proc_1st_Esc_ref = $Proc_1st_Esc * $one_hr;
	$Proc_n_Esc_ref = $Proc_n_Esc * $one_hr;
	
	
	//==========================
	//Step 2
	//==========================
	//Get escalation reference - urgent case
	$SQL="SELECT Veri_1st_Esc, Veri_n_Esc, FinVeri_1st_Esc, FinVeri_n_Esc, 
		Appr_1st_Esc, Appr_n_Esc, FinAppr_1st_Esc, FinAppr_n_Esc,  
		Proc_1st_Esc, Proc_n_Esc 
		FROM tblEForm_Alert WHERE Type='PRU'";
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	
	$Urgent_Veri_1st_Esc=$row->Veri_1st_Esc;
	$Urgent_Veri_n_Esc=$row->Veri_n_Esc;
	$Urgent_FinVeri_1st_Esc=$row->FinVeri_1st_Esc;
	$Urgent_FinVeri_n_Esc=$row->FinVeri_n_Esc;
	$Urgent_Appr_1st_Esc=$row->Appr_1st_Esc;
	$Urgent_Appr_n_Esc=$row->Appr_n_Esc;
	$Urgent_FinAppr_1st_Esc=$row->FinAppr_1st_Esc;
	$Urgent_FinAppr_n_Esc=$row->FinAppr_n_Esc;
	$Urgent_Proc_1st_Esc=$row->Proc_1st_Esc;
	$Urgent_Proc_n_Esc=$row->Proc_n_Esc;
	
	$Urgent_Veri_1st_Esc_ref = $Urgent_Veri_1st_Esc * $one_hr;
	$Urgent_Veri_n_Esc_ref = $Urgent_Veri_n_Esc * $one_hr;
	$Urgent_FinVeri_1st_Esc_ref = $Urgent_FinVeri_1st_Esc * $one_hr;
	$Urgent_FinVeri_n_Esc_ref = $Urgent_FinVeri_n_Esc * $one_hr;
	$Urgent_Appr_1st_Esc_ref = $Urgent_Appr_1st_Esc * $one_hr;
	$Urgent_Appr_n_Esc_ref = $Urgent_Appr_n_Esc * $one_hr;
	$Urgent_FinAppr_1st_Esc_ref = $Urgent_FinAppr_1st_Esc * $one_hr;
	$Urgent_FinAppr_n_Esc_ref = $Urgent_FinAppr_n_Esc * $one_hr;
	$Urgent_Proc_1st_Esc_ref = $Urgent_Proc_1st_Esc * $one_hr;
	$Urgent_Proc_n_Esc_ref = $Urgent_Proc_n_Esc * $one_hr;
	
	
	/*
	echo "\nVeri_1st_Esc_ref=".$Veri_1st_Esc_ref;
	echo "\nVeri_n_Esc_ref=".$Veri_n_Esc_ref;
	echo "\nFinVeri_1st_Esc_ref=".$FinVeri_1st_Esc_ref;
	echo "\nFinVeri_n_Esc_ref=".$FinVeri_n_Esc_ref;
	echo "\nAppr_1st_Esc_ref=".$Appr_1st_Esc_ref;
	echo "\nAppr_n_Esc_ref=".$Appr_n_Esc_ref;
	echo "\nFinAppr_1st_Esc_ref=".$FinAppr_1st_Esc_ref;
	echo "\nFinVeri_n_Esc_ref=".$FinVeri_n_Esc_ref;
	echo "\nProc_1st_Esc_ref=".$Proc_1st_Esc_ref;
	echo "\nProc_n_Esc_ref=".$Proc_n_Esc_ref;
	*/
	
	
	
	//==================================
	//Step - 1 :  Get awaiting verification list
	//==================================
	//modified by karen 2005-01-31
    echo "\nStep - 1 :  Get awaiting verification list";
	$SQL="SELECT UrgentReason, ID, Requester, ReqDate, Veri_1st_Esc, Veri_n_Esc
		FROM tblChqReq WHERE FormStatus = 'V' and 
		(VerifiedStatus='V' OR VerifiedStatus2='V' OR VerifiedStatus3='V')";
	
	//echo $SQL;
	$res=mysqli_query($insightDBConn, $SQL);
	while($row=mysqli_fetch_object($res)){
		$ID=$row->ID;
        echo "\nID: $ID";
		$Requester=$row->Requester;
		$ReqDate=$row->ReqDate;
		$UrgentReason=$row->UrgentReason;
		
		$ReqDate_s=GetDate_s($ReqDate);
		
		$Veri_1st_Esc=$row->Veri_1st_Esc;
		$Veri_n_Esc=$row->Veri_n_Esc;
		
		
		//Check if need to send to escalator
		$Esc_TimeDiff = $now-$ReqDate_s;
		if($Esc_TimeDiff>=$Veri_Esc_ref) $Esc="1";
		else $Esc="0";
		
		if($Veri_1st_Esc && $Veri_n_Esc){ //both have data
			
			$TimeDiff=$now-$Veri_n_Esc;
				
			if($UrgentReason){
				//compare $Urgent_Veri_n_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_Veri_n_Esc_ref){
					if(EmailVeri($ID, $Requester, 'Veri', $Esc, '1')){
						$SQL="UPDATE tblChqReq SET Veri_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : (Urgent) Email Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Veri_n_Esc_ref - normal case
				if($TimeDiff>=$Veri_n_Esc_ref){
					if(EmailVeri($ID, $Requester, 'Veri', $Esc, '0')){
						$SQL="UPDATE tblChqReq SET Veri_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : Email Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		
			
		
		}else if($Veri_1st_Esc && !$Veri_n_Esc){ //only Veri_1st_Esc have data
			
			$TimeDiff=$now-$Veri_1st_Esc;
				
			if($UrgentReason){
				//compare $Urgent_Veri_n_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_Veri_n_Esc_ref){
					if(EmailVeri($ID, $Requester, 'Veri', $Esc, '1')){
						$SQL="UPDATE tblChqReq SET Veri_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 :(Urgent) Email Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Veri_n_Esc_ref - normal case
				if($TimeDiff>=$Veri_n_Esc_ref){
					if(EmailVeri($ID, $Requester, 'Veri', $Esc, '0')){
						$SQL="UPDATE tblChqReq SET Veri_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 :Email Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			} //end if-else $UrgentReason
			
			
	
		}else if(!$Veri_1st_Esc && !$Veri_n_Esc){ //both have no data
			
			$TimeDiff=$now-$ReqDate_s;
			
			if($UrgentReason){
				//compare $Urgent_Veri_1st_Esc_ref - Urgent
				if($TimeDiff>=$Urgent_Veri_1st_Esc_ref){
					if(EmailVeri($ID, $Requester, 'Veri', $Esc, '1')){
						$SQL="UPDATE tblChqReq SET Veri_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 : (Urgent) Email Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Veri_1st_Esc_ref - comment
				if($TimeDiff>=$Veri_1st_Esc_ref){
					if(EmailVeri($ID, $Requester, 'Veri', $Esc, '0')){
						$SQL="UPDATE tblChqReq SET Veri_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 : Email Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		
			
	
		}//end if-else
	}//end while
	


	
	//==================================
	//Step - 2 :  Get awaiting (financial) verification list
	//==================================
	echo "\nStep - 2 :  Get awaiting (financial) verification list";
	//modified by karen 2005-01-31
	
	$SQL="SELECT Date1, Date2, Date3, UrgentReason, ID, Requester, ReqDate, VerifiedBy, VerifiedDate, FinVeri_1st_Esc, FinVeri_n_Esc
		FROM tblChqReq WHERE FormStatus = 'VF' and FinVerifiedStatus='VF'";
	
	//echo $SQL;
	$res=mysqli_query($insightDBConn, $SQL);
	while($row=mysqli_fetch_object($res)){
		$ID=$row->ID;
        echo "\nID: $ID";
		$Requester=$row->Requester;
		$VerifiedBy=$row->VerifiedBy;
		$ReqDate=$row->ReqDate;
		$VerifiedDate=$row->VerifiedDate;
		$UrgentReason=$row->UrgentReason;
		
		$ReqDate_s=GetDate_s($ReqDate);
		$VerifiedDate_s=GetDate_s($VerifiedDate);
		
		$FinVeri_1st_Esc=$row->FinVeri_1st_Esc;
		$FinVeri_n_Esc=$row->FinVeri_n_Esc;
		
		$Date1=$row->Date1;
		$Date2=$row->Date2;
		$Date3=$row->Date3;
		$LatestAppr_s=0;
				
		if(!is_null($Date1) && $Date1!='0000-00-00 00:00:00'){
			 $Date1_s=GetDate_s($Date1);
			 $LatestAppr_s = $Date1_s;
		}
		if(!is_null($Date2) && $Date2!='0000-00-00 00:00:00') {
			$Date2_s=GetDate_s($Date2);
			if($Date2_s>$LatestAppr_s) {
				$LatestAppr_s=$Date2_s;
			}
		}
		if(!is_null($Date3) && $Date3!='0000-00-00 00:00:00'){
			 $Date3_s=GetDate_s($Date3);
			 if($Date3_s>$LatestAppr_s) {
			 	$LatestAppr_s=$Date3_s;
			 }
		}
		
		
		//Check if need to send to escalator
		$Esc_TimeDiff = $now-$VerifiedDate_s;
		if($Esc_TimeDiff>=$FinVeri_Esc_ref) $Esc="1";
		else $Esc="0";
		
		if($FinVeri_1st_Esc && $FinVeri_n_Esc){ //both have data
			$TimeDiff=$now-$FinVeri_n_Esc;
				
			if($UrgentReason){
				//compare $Urgent_FinVeri_n_Esc_ref - urgent
				if($TimeDiff>=$Urgent_FinVeri_n_Esc_ref){
					if(EmailVeri($ID, $Requester, 'FinVeri', $Esc, '1')){
						$SQL="UPDATE tblChqReq SET FinVeri_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : (Urgent) Email Fin Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $FinVeri_n_Esc_ref - normal case
				if($TimeDiff>=$FinVeri_n_Esc_ref){
					if(EmailVeri($ID, $Requester, 'FinVeri', $Esc, '0')){
						$SQL="UPDATE tblChqReq SET FinVeri_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : Email Fin Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		
			
		
		}else if($FinVeri_1st_Esc && !$FinVeri_n_Esc){ //only FinVeri_1st_Esc have data
			
			echo "\nonly 1st data";
			
			$TimeDiff=$now-$FinVeri_1st_Esc;
				
			if($UrgentReason){
				//compare $Urgent_FinVeri_n_Esc_ref - urgent
				if($TimeDiff>=$Urgent_FinVeri_n_Esc_ref){
					if(EmailVeri($ID, $Requester, 'FinVeri', $Esc,'1')){
						$SQL="UPDATE tblChqReq SET FinVeri_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 : (Urgent) Email Fin Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $FinVeri_n_Esc_ref - normal
				if($TimeDiff>=$FinVeri_n_Esc_ref){
					if(EmailVeri($ID, $Requester, 'FinVeri', $Esc, '0')){
						$SQL="UPDATE tblChqReq SET FinVeri_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 :Email Fin Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		
			
	
		}else if(!$FinVeri_1st_Esc && !$FinVeri_n_Esc){ //both have no data
			
			//compare $LatestAppr_s
			$TimeDiff=$now-$LatestAppr_s;
			$tmp_Esc_Ref = $FinVeri_1st_Esc_ref;
			$Urgent_tmp_Esc_Ref = $Urgent_FinVeri_1st_Esc_ref;
			
			if($UrgentReason){
				//compare Urgent_tmp_Esc_Ref - urgent case
				if($TimeDiff>=$Urgent_tmp_Esc_Ref){
					if(EmailVeri($ID, $Requester, 'FinVeri', $Esc, '1')){
						$SQL="UPDATE tblChqReq SET FinVeri_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 : (Urgent) Email Fin Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare tmp_Esc_Ref - common case
				if($TimeDiff>=$tmp_Esc_Ref){
					if(EmailVeri($ID, $Requester, 'FinVeri', $Esc, '0')){
						$SQL="UPDATE tblChqReq SET FinVeri_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 :Email Fin Veri - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
			
			
	
		}//end if-else
	}//end while



	
	//==================================
	//Step - 3 :  Get awaiting approval list
	//==================================
    echo "\nStep - 3 :  Get awaiting approval list";
	$SQL="SELECT VerifiedDate, VerifiedDate2, VerifiedDate3, UrgentReason, ID, Requester, ReqDate, FinVerifiedDate, Appr_1st_Esc, Appr_n_Esc  
		FROM tblChqReq WHERE FormStatus = 'W' ";
	
	//echo $SQL;
	$res=mysqli_query($insightDBConn, $SQL);
	while($row=mysqli_fetch_object($res)){
		$ID=$row->ID;
        echo "\nID: $ID";
		$Requester=$row->Requester;
		$FinVerifiedDate=$row->FinVerifiedDate;
		$ReqDate=$row->ReqDate;
		$UrgentReason=$row->UrgentReason;
		
				
		$FinVerifiedDate_s=GetDate_s($FinVerifiedDate);
		$ReqDate_s=GetDate_s($ReqDate);
		
		$Appr_1st_Esc=$row->Appr_1st_Esc;
		$Appr_n_Esc=$row->Appr_n_Esc;
		
		
		$VerifiedDate=$row->VerifiedDate;
		$VerifiedDate2=$row->VerifiedDate2;
		$VerifiedDate3=$row->VerifiedDate3;
		$LatestVeri_s=0;
				
		if(!is_null($VerifiedDate) && $VerifiedDate!='0000-00-00 00:00:00'){
			 $VerifiedDate_s=GetDate_s($VerifiedDate);
			 $LatestVeri_s = $VerifiedDate_s;
		}
		if(!is_null($VerifiedDate2) && $VerifiedDate2!='0000-00-00 00:00:00') {
			$VerifiedDate_s=GetDate_s($VerifiedDate2);
			if($VerifiedDate_s>$LatestVeri_s) {
				$LatestVeri_s=$VerifiedDate_s;
			}
		}
		if(!is_null($VerifiedDate3) && $VerifiedDate3!='0000-00-00 00:00:00'){
			 $VerifiedDate3_s=GetDate_s($VerifiedDate3);
			 if($VerifiedDate3_s>$LatestVeri_s) {
			 	$LatestVeri_s=$VerifiedDate3_s;
			 }
		}
		
		
		if($Appr_1st_Esc && $Appr_n_Esc){ //both have data
			
			$TimeDiff=$now-$Appr_n_Esc;
				
			if($UrgentReason){
				//compare $Urgent_Appr_n_Esc_ref - urgent
				if($TimeDiff>=$Urgent_Appr_n_Esc_ref){
					if(EmailAppr($ID, $Requester, "", '1')){
						$SQL="UPDATE tblChqReq SET Appr_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : (Urgent) Email Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Appr_n_Esc_ref - common case
				if($TimeDiff>=$Appr_n_Esc_ref){
					if(EmailAppr($ID, $Requester, "", '0')){
						$SQL="UPDATE tblChqReq SET Appr_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : Email Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		
			
		
		}else if($Appr_1st_Esc && !$Appr_n_Esc){ //only Appr_1st_Esc have data
			//compare $Appr_1st_Esc
			$TimeDiff=$now-$Appr_1st_Esc;
			
			if($UrgentReason){
				//compare $Urgent_Appr_n_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_Appr_n_Esc_ref){
					if(EmailAppr($ID, $Requester, "",'1')){
						$SQL="UPDATE tblChqReq SET Appr_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 : (Urgent) Email Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Appr_n_Esc_ref - common case
				if($TimeDiff>=$Appr_n_Esc_ref){
					if(EmailAppr($ID, $Requester, "", '0')){
						$SQL="UPDATE tblChqReq SET Appr_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 :Email Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		
			
	
		}else if(!$Appr_1st_Esc && !$Appr_n_Esc){ //both have no data
	
			
			
			
			//compare $LatestVeri_s
			$TimeDiff=$now-$LatestVeri_s;
			
			if($UrgentReason){
				//compare $Urgent_Appr_1st_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_Appr_1st_Esc_ref){
					if(EmailAppr($ID, $Requester, "",'1')){
						$SQL="UPDATE tblChqReq SET Appr_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 : (Urgent) Email Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Appr_1st_Esc_ref - common case
				if($TimeDiff>=$Appr_1st_Esc_ref){
					if(EmailAppr($ID, $Requester, "", '0')){
						$SQL="UPDATE tblChqReq SET Appr_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 :Email Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			} //end if-else $UrgentReason
		}//end if-else
	}//end while
	
	
	
	//==================================
	//Step - 4 :  Get awaiting (financial) approval list
	//==================================
    echo "\nStep - 4 :  Get awaiting (financial) approval list";
	$SQL="SELECT UrgentReason, ID, Requester, Date1, Date2, Date3, FinVerifiedDate , FinAppr_1st_Esc, FinAppr_n_Esc  
		FROM tblChqReq WHERE FormStatus = 'WF' and FinApprStatus ='WF'";
	
	//echo $SQL;
	$res=mysqli_query($insightDBConn, $SQL);
	while($row=mysqli_fetch_object($res)){
		$ID=$row->ID;
        echo "\nID: $ID";
		$Requester=$row->Requester;
		$Date1=$row->Date1;
		$Date2=$row->Date2;
		$Date3=$row->Date3;
		$LatestAppr_s=0;
		$UrgentReason=$row->UrgentReason;
				
		if(!is_null($Date1) && $Date1!='0000-00-00 00:00:00'){
			 $Date1_s=GetDate_s($Date1);
			 $LatestAppr_s = $Date1_s;
		}
		if(!is_null($Date2) && $Date2!='0000-00-00 00:00:00') {
			$Date2_s=GetDate_s($Date2);
			if($Date2_s>$LatestAppr_s) {
				$LatestAppr_s=$Date2_s;
			}
		}
		if(!is_null($Date3) && $Date3!='0000-00-00 00:00:00'){
			 $Date3_s=GetDate_s($Date3);
			 if($Date3_s>$LatestAppr_s) {
			 	$LatestAppr_s=$Date3_s;
			 }
		}
		$FinAppr_1st_Esc=$row->FinAppr_1st_Esc;
		$FinAppr_n_Esc=$row->FinAppr_n_Esc;
		
		$FinVerifiedDate=$row->FinVerifiedDate;
		$FinVerifiedDate_s=GetDate_s($FinVerifiedDate);
		
		
		if($FinAppr_1st_Esc && $FinAppr_n_Esc){ //both have data
			//compare $FinAppr_n_Esc
			$TimeDiff=$now-$FinAppr_n_Esc;
			
			if($UrgentReason){
				//compare $Urgent_FinAppr_n_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_FinAppr_n_Esc_ref){
					if(EmailAppr($ID, $Requester, 'FinAppr', '1')){
						$SQL="UPDATE tblChqReq SET FinAppr_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : (Urgent) Email Fin Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $FinAppr_n_Esc_ref - common case
				if($TimeDiff>=$FinAppr_n_Esc_ref){
					if(EmailAppr($ID, $Requester, 'FinAppr', '0')){
						$SQL="UPDATE tblChqReq SET FinAppr_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : Email Fin Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			} //end if-else $UrgentReason
	
			
		
		}else if($FinAppr_1st_Esc && !$FinAppr_n_Esc){ //only Appr_1st_Esc have data
			//compare $FinAppr_1st_Esc
			echo "\nnow=".$now;
			echo "\nFinAppr_1st_Esc=".$FinAppr_1st_Esc;
			echo "\nFinAppr_n_Esc_ref=".$FinAppr_n_Esc_ref;
			$TimeDiff=$now-$FinAppr_1st_Esc;
			
			if($UrgentReason){
				//compare $Urgent_FinAppr_n_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_FinAppr_n_Esc_ref){
					if(EmailAppr($ID, $Requester, 'FinAppr','1')){
						$SQL="UPDATE tblChqReq SET FinAppr_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 : (Urgent) Email Fin Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $FinAppr_n_Esc_ref - common case
				if($TimeDiff>=$FinAppr_n_Esc_ref){
					if(EmailAppr($ID, $Requester, 'FinAppr','0')){
						$SQL="UPDATE tblChqReq SET FinAppr_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 :Email Fin Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
	
			
	
		}else if(!$FinAppr_1st_Esc && !$FinAppr_n_Esc){ //both have no data
			
			
			//compare $FinVerifiedDate_s
			//$TimeDiff=$now-$LatestAppr_s;
			$TimeDiff=$now-$FinVerifiedDate_s;
			
			if($UrgentReason){
				//compare $Urgent_FinAppr_1st_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_FinAppr_1st_Esc_ref){
					if(EmailAppr($ID, $Requester, 'FinAppr','1')){
						$SQL="UPDATE tblChqReq SET FinAppr_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 : (Urgent) Email Fin Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $FinAppr_1st_Esc_ref - common case
				if($TimeDiff>=$FinAppr_1st_Esc_ref){
					if(EmailAppr($ID, $Requester, 'FinAppr', '0')){
						$SQL="UPDATE tblChqReq SET FinAppr_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 :Email Fin Appr - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		}//end if-else
	}//end while




	//==================================
	//Step - 5 :  Get awaiting process list
	//==================================
echo "\nStep - 5 :  Get awaiting process list";
	$SQL="SELECT UrgentReason, ID, Requester, ReqDate, FinVerifiedDate, FinApprDate, Proc_1st_Esc, Proc_n_Esc
		FROM tblChqReq WHERE FinApprStatus = 'A' and (FormStatus='A' OR FormStatus='R')";
	
	//echo $SQL;
	$res=mysqli_query($insightDBConn, $SQL);
	while($row=mysqli_fetch_object($res)){
		$ID=$row->ID;
        echo "\nID: $ID";
		$Requester=$row->Requester;
		$FinApprDate=$row->FinApprDate;
		$ReqDate=$row->ReqDate;
		$UrgentReason=$row->UrgentReason;
		$FinVerifiedDate =$row->FinVerifiedDate ;
		
		$FinApprDate_s=GetDate_s($FinApprDate);
		$ReqDate_s=GetDate_s($ReqDate);
		$FinVerifiedDate_s=GetDate_s($FinVerifiedDate);
		
		$Proc_1st_Esc=$row->Proc_1st_Esc;
		$Proc_n_Esc=$row->Proc_n_Esc;
		
		if($Proc_1st_Esc && $Proc_n_Esc){ //both have data
			//compare $Proc_n_Esc
			$TimeDiff=$now-$Proc_n_Esc;
			
			if($UrgentReason){
				//compare $Urgent_Proc_n_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_Proc_n_Esc_ref){
					if(EmailProc($ID, $Requester, '1')){
						$SQL="UPDATE tblChqReq SET Proc_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : (Urgent) Email Proc - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Proc_n_Esc_ref - common case
				if($TimeDiff>=$Proc_n_Esc_ref){
					if(EmailProc($ID, $Requester, '0')){
						$SQL="UPDATE tblChqReq SET Proc_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 1 : Email Proc - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		
			
		
		}else if($Proc_1st_Esc && !$Proc_n_Esc){ //only Proc_1st_Esc have data
			//compare $Proc_1st_Esc
			$TimeDiff=$now-$Proc_1st_Esc;
			
			if($UrgentReason){
				//compare $Urgent_Proc_n_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_Proc_n_Esc_ref){
					if(EmailProc($ID, $Requester,'1')){
						$SQL="UPDATE tblChqReq SET Proc_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 : (Urgent) Email Proc - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Proc_n_Esc_ref - common case
				if($TimeDiff>=$Proc_n_Esc_ref){
					if(EmailProc($ID, $Requester, '0')){
						$SQL="UPDATE tblChqReq SET Proc_n_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 2 :Email Proc - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
		
			
	
		}else if(!$Proc_1st_Esc && !$Proc_n_Esc){ //both have no data
			//modified by karen 2004-12-09
			//if have FinApprover, then compare $FinApprDate_s, if not compare FinVerifiedDate
			if(!is_null($FinApprDate) && $FinApprDate!='0000-00-00 00:00:00')	$TimeDiff=$now-$FinApprDate_s;
			else if(!is_null($FinVerifiedDate) && $FinVerifiedDate!='0000-00-00 00:00:00') $TimeDiff=$now-$FinVerifiedDate_s;
			else $TimDiff=$now-$ReqDate_s;
			
			if($UrgentReason){
				//compare $Urgent_Proc_1st_Esc_ref - urgent case
				if($TimeDiff>=$Urgent_Proc_1st_Esc_ref){
					if(EmailProc($ID, $Requester,'1')){
						$SQL="UPDATE tblChqReq SET Proc_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 : (Urgent) Email Proc - ID = $ID, TimeDiff = $TimeDiff";
				}
			}else{
				//compare $Proc_1st_Esc_ref - common case
				if($TimeDiff>=$Proc_1st_Esc_ref){
					if(EmailProc($ID, $Requester,'0')){
						$SQL="UPDATE tblChqReq SET Proc_1st_Esc='$now'
							WHERE ID='$ID'";
						mysqli_query($insightDBConn, $SQL);
					}
					echo "\nCase 3 :Email Proc - ID = $ID, TimeDiff = $TimeDiff";
				}
			}//end if-else $UrgentReason
			
			
	
		}//end if-else
	}//end while



function GetDate_s($ReqDate){
	$ReqDate=explode(" ",$ReqDate);
	$Ary_ReqDate=explode("-",$ReqDate[0]);
	$Req_yy=$Ary_ReqDate[0];
	$Req_mm=$Ary_ReqDate[1];
	$Req_dd=$Ary_ReqDate[2];
	
	$Ary_ReqTime=explode(":",$ReqDate[1]);
	$Req_HH=$Ary_ReqTime[0];
	$Req_ii=$Ary_ReqTime[1];
	$Req_ss=$Ary_ReqTime[2];
		
	$ReqDate_s=mktime($Req_HH,$Req_ii,$Req_ss,$Req_mm,$Req_dd,$Req_yy);
	return $ReqDate_s;
}	

function EmailVeri($ID,$Requester,$VeriType, $EscType, $Urgent){
        echo "\nsending email for request $ID";
	global $webhynet_email;
	global $server_path;
	global $intranet_naming;
	
	global $insightDBConn;
	//$FinEsc1="yuen";
	//$FinEsc2="karen-btn";
	
	
	//Get local ccy of requester
	$SQL="SELECT tblCountry.Currency AS Ccy FROM tblStaffInfo 
       LEFT JOIN tblCountry on OfficeLocation=tblCountry.ID
       WHERE LoginName='$Requester'";
  	$ccy_result=mysqli_query($insightDBConn, $SQL);
  	$ccy_row=mysqli_fetch_object($ccy_result);
	
	//==========
	//Get Details
	//==========
	$SQL="SELECT 
		CRRefNo,
		tblChqReq.Type,
		PurchaseType,
		tblChqReqSer.ACName,
		DueDate,
		Ccy,
		ChqAmt,
		Description,
		Vendor, 
		tblVendor.CoName AS VendorName,
		Payee,
		ReqDate,
		tblStaffInfo.StaffNameFirst, 
		tblStaffInfo.StaffNameLast, 
		tblStaffInfo.StaffNickname,
		tblStaffInfo.OfficeLocation,
		tblStaffInfo.Email
		FROM tblChqReq
		LEFT JOIN tblStaffInfo ON tblStaffInfo.LoginName=tblChqReq.Requester
		LEFT JOIN tblChqReqSer ON tblChqReqSer.ACCode=tblChqReq.PurchaseType
		LEFT JOIN tblVendor ON tblVendor.ID=tblChqReq.Vendor
		WHERE tblChqReq.ID='$ID'";
	//echo $SQL;
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	$CRRefNo=$row->CRRefNo;
	$ReqName=$row->StaffNameLast.", ".$row->StaffNameFirst;
  	if($row->StaffNickname) { $ReqName .= ", ".$row->StaffNickname; }
  	$Type=$row->Type;
  	$PurchaseType=$row->ACName;
  	$DueDate=$row->DueDate;
  	if($row->Ccy=='') $Ccy=$ccy_row->Ccy;
  	else $Ccy=$row->Ccy;
  	$ChqAmt=$row->ChqAmt;
  	$Description=$row->Description;
  	$Vendor=$row->VendorName;
  	$Payee=$row->Payee;
  	$ReqDate=$row->ReqDate;
  	$OfficeLocation=$row->OfficeLocation;
  	
  	//===============
  	// Cc
  	//===============
    $Cc = [];
    if ($row->Email) {
        $Cc[] = $row->Email;
    }
  	
  	//$Cc[]="karenm@btnaccess.com";
  	
  	
  	
  	
	
	//==========
	// message
	//==========
	$message = "";
	
	if($Urgent){
		$message .= "*******************\r\n";
		$message .= "URGENT CASE !!!!!!!\r\n";
		$message .= "*******************\r\n\n";
	}
	$message .= "Escalation email notice generated by Payment Requisition Application\r\n\n";
	$message .= "Please notice that there is a payment requisition application : ".$CRRefNo." which still waiting for your verification";
	if($VeriType=='FinVeri') $message .=" (Financial)\r\n";
	else $message .=" \r\n";
	$message .= "Below is the details of this application\r\n";
	$message .= "------------------------------------------------------------------------------------------------------------\r\n\n";
	$message .= "Reference No. : ".$CRRefNo."\r\n";
	$message .= "Requester : ".$ReqName."\r\n";
	$message .= "Request Date : ".$ReqDate."\r\n";
	$message .= "Type : $Type";
	if($Type=='Cost' || $Type=='Cost_R') $message .="($PurchaseType)";
	$message .= "\r\n";
	$message .= "Amount : $Ccy $ChqAmt\r\n";
	$message .= "Payment Description : ".$Description."\r\n";
	$message .= "Vendor : ".$Vendor."\r\n";
	if($Payee) $message .= "Payee : ".$Payee."\r\n";
	$message .= "Due Date : ".$DueDate."\r\n";
	$message .= "\nPlease click below for all details.\r\n";
	
    //============================================================
	//modified by karen 2005-03-03
	$message .= "************************************************************\r\n";
	$message .= "Please Note: If clicking on the URL does not work, \r\n";
	$message .= "please copy and paste the entire URL in your browser window\r\n";
	$message .= "************************************************************\r\n";
	//============================================================
	
    	
	if($Type=='Cost_R'){
		$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/CostR_ShowSubmit.php?ID=";
		$message .= $ID."&Act=view&New=1Frm=Outlook";
		if($VeriType=='Veri') $message .= "&Veri=1\r\n";
		else if($VeriType=='FinVeri') $message .= "&FinVeri=1\r\n";
	
	}else if($Type=='Cost'){
		$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/Cost_ShowSubmit.php?ID=";
		$message .= $ID."&Action=new&Frm=Outlook";
		if($VeriType=='Veri') $message .= "&Veri=1\r\n";
		else if($VeriType=='FinVeri') $message .= "&FinVeri=1\r\n";
  		
  	}else{
		$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/ShowSubmit.php?ID=";
  		$message .= $ID."&Action=new&Frm=Outlook";
  		if($VeriType=='Veri') $message .= "&Veri=1\r\n";
  		else if($VeriType=='FinVeri') $message .= "&FinVeri=1\r\n";

	}
 
    //====================
  	// subject
  	//====================
	$subject = "";
	
  	if($VeriType=='FinVeri') $tmp_str=" (Financial) ";
  	else $tmp_str="";
  	
  	if($Urgent) $subject = "*** Urgent Case *** ";
  	$subject .= "Escalation Alert of Payment Requisition Application : ".$CRRefNo." --- Not verified $tmp_str yet!";
     
    //====================
  	// sender mail 
  	//====================
	$headers=$webhynet_email;
     
   	//====================
  	// sender title
  	//====================
	$FromTitle="$intranet_naming System";
    
    	
    /*
    //====================
	// get escalator in Cc
	//====================
	if($OfficeLocation=='IDN' || $OfficeLocation=='SGP') $gp_str="tblStaffGps.GroupID='ES4'";
	else if ($OfficeLocation=='TWN' || $OfficeLocation=='CHN') $gp_str="tblStaffGps.GroupID='ES5'";
	else if($OfficeLocation=='JPN') $gp_str="tblStaffGps.GroupID='ES6'";
	else if($OfficeLocation=='IND') $gp_str="tblStaffGps.GroupID='ES7'";
	else $gp_str="tblStaffGps.GroupID='ESC'";
	
  	$SQL="SELECT
  		tblStaffInfo.Email
  		FROM tblStaffGps
  		LEFT JOIN tblStaffInfo ON tblStaffInfo.LoginName=tblStaffGps.LoginName
  		WHERE $gp_str";
  	//echo $SQL."\n";
  	$result=mysql_query($SQL);
  	while($rec_row=mysqli_fetch_object($result)){
 		$Cc[] = $rec_row->Email;
  	}
  	*/
  	
  	//$Cc[]="karenm@corporate-access.com";
  	
  	//====================
	//Find Verifier / Financial Verifier
	//====================
	$SQL="SELECT VerifiedBy,VerifiedBy2, VerifiedBy3, 
		VerifiedStatus, VerifiedStatus2, VerifiedStatus3,
		FinVerifiedBy
		FROM tblChqReq
		WHERE ID='$ID'
		";
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	
	if($VeriType=='Veri'){
		 if($row->VerifiedBy && $row->VerifiedStatus=='V')
		 	$tmp_veri=$row->VerifiedBy;
		 else if($row->VerifiedBy2 && $row->VerifiedStatus2=='V')
		 	$tmp_veri=$row->VerifiedBy2;
		 else if($row->VerifiedBy3 && $row->VerifiedStatus3=='V')
		 	$tmp_veri=$row->VerifiedBy3;
	}
	else if($VeriType=='FinVeri') $tmp_veri=$row->FinVerifiedBy;
	
	
	//modified by karen 2005-03-01 - send to BU head of verifier (not requester)
	//Get Escalatior
  	if($EscType=='1'){ //need to escalate
  		if($VeriType=='FinVeri'){ //financial verifier
  			/*
  			$SQL="SELECT Email FROM tblStaffInfo WHERE LoginName='$FinEsc1'";
  			$Esc1_res=mysql_query($SQL);
  			$Esc1_row=mysqli_fetch_object($Esc1_res);
  			$Cc[]=$Esc1_row->Email;
  			
  			$SQL="SELECT Email FROM tblStaffInfo WHERE LoginName='$FinEsc2'";
  			$Esc2_res=mysql_query($SQL);
  			$Esc2_row=mysqli_fetch_object($Esc2_res);
  			$Cc[]=$Esc2_row->Email;
  			*/
  		}else{	//functional verifier - get the corresponding BU Head
  			
  			//modified by karen 2006-06-12 disable the alert to BU Head
  			/*
  			//step 1 get Requester's Type
  			$SQL="SELECT Type FROM tblStaffInfo
  				WHERE LoginName='$tmp_veri'";
  			$req_res=mysql_query($SQL);
  			$res_row=mysqli_fetch_object($req_res);
  			$res_type=$res_row->Type;
  			
  			$SQL="SELECT Email FROM tblStaffGps
  				LEFT JOIN tblStaffInfo on tblStaffInfo.LoginName=tblStaffGps.LoginName
  				WHERE tblStaffGps.GroupID='BUH' and tblStaffInfo.Type='$res_type'";
  			$buh_res=mysql_query($SQL);
  			$buh_row=mysqli_fetch_object($buh_res);
  			$Cc[]=$buh_row->Email;
  			*/
  		}//end if-else
  	}//end if EscType==1
    
	$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
		FROM tblStaffInfo WHERE LoginName='$tmp_veri'";
	//echo "\n".$SQL;	
	$email_res=mysqli_query($insightDBConn, $SQL);
	$email_row=mysqli_fetch_object($email_res);
    if ($email_row) {
        $recipient = [];
        if ($email_row->Email) {
            $recipient[] = $email_row->Email;
        }

        if ($email_row->StaffNameLast && $email_row->StaffNameFirst){
            $VeriName=$email_row->StaffNameLast.", ".$email_row->StaffNameFirst;
        }

        if($email_row->StaffNickname) { $VeriName .= ", ".$email_row->StaffNickname; }

        $veri_str = "To : $VeriName (";
        if($VeriType=='FinVeri') $veri_str.="Financial ";
        $veri_str.="Verifier)\r\n\n";

        $message = $veri_str.$message;

//echo "\n\n".$message;

        if ($recipient) {
//            echo "\nsmtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)";
            // here I send the email
            if(smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)){
                $send=1;
            }else{
                $send=0;
            }
            if(!$send) return false;
            else return true;
        }
    }
	return false;
}



function EmailAppr($ID,$Requester, $ApprType, $Urgent){
	global $webhynet_email;
	global $server_path;
	global $intranet_naming;
	
	global $insightDBConn;
	
	//Get local ccy of requester
	$SQL="SELECT tblCountry.Currency AS Ccy FROM tblStaffInfo 
       LEFT JOIN tblCountry on OfficeLocation=tblCountry.ID
       WHERE LoginName='$Requester'";
  	$ccy_result=mysqli_query($insightDBConn, $SQL);
  	$ccy_row=mysqli_fetch_object($ccy_result);
	
	//==========
	//Get Details
	//==========
	$SQL="SELECT 
		CRRefNo,
		tblChqReq.Type,
		PurchaseType,
		tblChqReqSer.ACName,
		DueDate,
		Ccy,
		ChqAmt,
		Description,
		Vendor, 
		tblVendor.CoName AS VendorName,
		Payee,
		ReqDate,
		tblStaffInfo.StaffNameFirst, 
		tblStaffInfo.StaffNameLast, 
		tblStaffInfo.StaffNickname,
		tblStaffInfo.OfficeLocation,
		tblStaffInfo.Email
		FROM tblChqReq
		LEFT JOIN tblStaffInfo ON tblStaffInfo.LoginName=tblChqReq.Requester
		LEFT JOIN tblChqReqSer ON tblChqReqSer.ACCode=tblChqReq.PurchaseType
		LEFT JOIN tblVendor ON tblVendor.ID=tblChqReq.Vendor
		WHERE tblChqReq.ID='$ID'";
	//echo $SQL;
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	$CRRefNo=$row->CRRefNo;
	$ReqName=$row->StaffNameLast.", ".$row->StaffNameFirst;
  	if($row->StaffNickname) { $ReqName .= ", ".$row->StaffNickname; }
  	$Type=$row->Type;
  	$PurchaseType=$row->ACName;
  	$DueDate=$row->DueDate;
  	if($row->Ccy=='') $Ccy=$ccy_row->Ccy;
  	else $Ccy=$row->Ccy;
  	$ChqAmt=$row->ChqAmt;
  	$Description=$row->Description;
  	$Vendor=$row->VendorName;
  	$Payee=$row->Payee;
  	$ReqDate=$row->ReqDate;
  	$OfficeLocation=$row->OfficeLocation;
  	
  	//===============
  	// Cc
  	//===============
    $Cc = [];
    if ($row->Email) {
        $Cc[] = $row->Email;
    }
  	
  	//$Cc[]="karenm@btnaccess.com";
	
	//==========
	// message
	//==========
	$message = "";
	
	if($Urgent){
		$message .= "*******************\r\n";
		$message .= "URGENT CASE !!!!!!!\r\n";
		$message .= "*******************\r\n\n";
	}
	
	$message .= "Escalation email notice generated by Payment Requisition Application\r\n\n";
	$message .= "Please notice that there is a payment requisition application : ".$CRRefNo." which still waiting for your approval";
	if($ApprType=='FinAppr') $message .= "(Financial)\r\n";
	else $message .= "\r\n";
	
    	$message .= "Below is the details of this application\r\n";
    	$message .= "------------------------------------------------------------------------------------------------------------\r\n\n";
    	$message .= "Reference No. : ".$CRRefNo."\r\n";
    	$message .= "Requester : ".$ReqName."\r\n";
    	$message .= "Request Date : ".$ReqDate."\r\n";
    	$message .= "Type : $Type";
    	if($Type=='Cost' || $Type=='Cost_R') $message .="($PurchaseType)";
    	$message .= "\r\n";
    	$message .= "Amount : $Ccy $ChqAmt\r\n";
    	$message .= "Payment Description : ".$Description."\r\n";
    	$message .= "Vendor : ".$Vendor."\r\n";
    	if($Payee) $message .= "Payee : ".$Payee."\r\n";
    	$message .= "Due Date : ".$DueDate."\r\n";
    	$message .= "\nPlease click below for all details.\r\n";
    	
		//============================================================
		//modified by karen 2005-03-03
		$message .= "************************************************************\r\n";
		$message .= "Please Note: If clicking on the URL does not work, \r\n";
		$message .= "please copy and paste the entire URL in your browser window\r\n";
		$message .= "************************************************************\r\n";
		//============================================================
		
	
	
	
	
	
    	if($Type=='Cost_R'){
    		$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/CostR_ShowSubmit.php?ID=";
  		$message .= $ID."&Act=view&Frm=Outlook";
  		
  		if($ApprType=='FinAppr') $message .= "&FinAppr=1\r\n";
  		else $message .= "\r\n\n";
  		
  		//=================================
  		//modified by karen 2005-06-21
  		if($ApprType=='FinAppr'){
  			$message .= "For BlackBerry / Pocket PC user, please click below :\r\n";
  			$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/PktPC/CostR_ShowSubmit.php?Act=view&ID=";
  			$message .= $ID."&Action=new&FinAppr=1\r\n\n";
  		}else{
  			$message .= "For BlackBerry / Pocket PC user, please click below :\r\n";
  			$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/PktPC/CostR_ShowSubmit.php?ID=";
 			$message .= $ID."&Action=new";
  		}//end if-else
  		
  		//=================================
  		
  		
    	}else if($Type=='Cost'){
    		$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/Cost_ShowSubmit.php?ID=";
  		$message .= $ID."&Action=new&Frm=Outlook";
  		
  		if($ApprType=='FinAppr') $message .= "&FinAppr=1\r\n";
  		else $message .= "\r\n";
  		
  		
  		//=================================
  		//modified by karen 2005-06-21
  		if($ApprType=='FinAppr'){
  			$message .= "For BlackBerry / Pocket PC user, please click below :\r\n";
  			$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/PktPC/Cost_ShowSubmit.php?&ID=";
  			$message .= $ID."&Action=new&FinAppr=1\r\n\n";
  		}else{
  			$message .= "For BlackBerry / Pocket PC user, please click below :\r\n";
  			$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/PktPC/Cost_ShowSubmit.php?ID=";
 			$message .= $ID."&Action=new";
  		}//end if-else
  		//=================================
  		
  		
  	}else{
    	$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/ShowSubmit.php?ID=";
  		$message .= $ID."&Action=new&Frm=Outlook";
  		
  		if($ApprType=='FinAppr') $message .= "&FinAppr=1\r\n";
  		else $message .= "\r\n";
  		
  		
  		//=================================
  		//modified by karen 2005-06-21
  		if($ApprType=='FinAppr'){
  			$message .= "For BlackBerry / Pocket PC user, please click below :\r\n";
  			$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/PktPC/ShowSubmit.php?&ID=";
  			$message .= $ID."&Action=new&FinAppr=1\r\n\n";
  		}else{
  			$message .= "For BlackBerry / Pocket PC user, please click below :\r\n";
  			$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/PktPC/ShowSubmit.php?ID=";
  			$message .= $ID."&Action=new";
  		}//end if-else
  		//=================================
  		
	}
    	
    	
    	
    	
    		
    //====================
  	// subject
  	//====================
	$subject = "";
	
  	if($ApprType=='FinAppr') $tmp_str=" (Financial) ";
  	else $tmp_str="";
  	
  	if($Urgent) $subject = "*** Urgent Case *** ";
  	
  	$subject .= "Escalation Alert of Payment Requisition Application : ".$CRRefNo." --- Not approved $tmp_str yet!";
     
    //====================
  	// sender mail 
  	//====================
  	$headers=$webhynet_email;
     
    //====================
  	// sender title
  	//====================
    $FromTitle="$intranet_naming System";
    
    /*
    //====================
	// get escalator in Cc
	//====================
	if($OfficeLocation=='IDN' || $OfficeLocation=='SGP') $gp_str="tblStaffGps.GroupID='ES4'";
	else if ($OfficeLocation=='TWN' || $OfficeLocation=='CHN') $gp_str="tblStaffGps.GroupID='ES5'";
	else if($OfficeLocation=='JPN') $gp_str="tblStaffGps.GroupID='ES6'";
	else if($OfficeLocation=='IND') $gp_str="tblStaffGps.GroupID='ES7'";
	else $gp_str="tblStaffGps.GroupID='ESC'";
	
  	$SQL="SELECT
  		tblStaffInfo.Email
  		FROM tblStaffGps
  		LEFT JOIN tblStaffInfo ON tblStaffInfo.LoginName=tblStaffGps.LoginName
  		WHERE $gp_str";
  	//echo $SQL."\n";
  	$result=mysql_query($SQL);
  	while($rec_row=mysqli_fetch_object($result)){
 		$Cc[] = $rec_row->Email;
  	}
  	*/
  	
  	//$Cc[]="karenm@corporate-access.com";
  	
  	
  	//====================
	//Find Approver
	//====================
	$SQL="SELECT FinApprover, Approver1, Approver2, Approver3, Status1, Status2, Status3
		FROM tblChqReq
		WHERE ID='$ID'
		";
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	
	
	if($ApprType=='FinAppr'){
		//Get Financial Approver's Email
		$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
			 FROM tblStaffInfo WHERE LoginName='$row->FinApprover'";
		
		$email_res=mysqli_query($insightDBConn, $SQL);
        if ($email_res){
            $email_row=mysqli_fetch_object($email_res);
            if ($email_row && isset($email_row->Email) && isset($email_row->StaffNameFirst) && isset($email_row->StaffNameLast) && isset($email_row->StaffNickname)){
                $recipient = [];
                $recipient[] = $email_row->Email;
                $ApprName=$email_row->StaffNameLast.", ".$email_row->StaffNameFirst;
                $ApprName .= ", ".$email_row->StaffNickname;
                $appr_str = "To : $ApprName (Financial Approver)\r\n\n";
                $message = $appr_str.$message;

                if ($recipient) {
                    // here I send the email
                    if(smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)){
                        $send=1;
                    }else{
                        $send=0;
                    }
                }
            }
        }


		//echo "\n\n".$message;
		//$send=1;
	
	}else{
		if($row->Status1=='W' && $row->Approver1){
			
			//Check if approver 1 is found in exception table
			$SQL="SELECT * from tblEmailException where GroupID='CR' and LoginName='$row->Approver1'";
  			$ap1_res=mysqli_query($insightDBConn, $SQL);
  			if(!mysqli_num_rows($ap1_res)){
  				//Get Approver's Email
				$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
				 	FROM tblStaffInfo WHERE LoginName='$row->Approver1'";
		
				$email_res=mysqli_query($insightDBConn, $SQL);
                if ($email_res){
                    $email_row=mysqli_fetch_object($email_res);
                    if($email_row && isset($email_row->Email) && isset($email_row->StaffNameLast) && isset($email_row->StaffNameFirst) && isset($email_row->StaffNickname)){
                        $recipient = [];
                        $ApprName = '';
                        if (isset($email_row->Email)) {
                            $recipient[] = $email_row->Email;
                        }

                        if (isset($row->StaffNameLast) && isset($row->StaffNameFirst)){
                            $ApprName=$email_row->StaffNameLast.", ".$email_row->StaffNameFirst;
                        }

                        if($email_row->StaffNickname) { $ApprName .= ", ".$email_row->StaffNickname; }

                        $appr_str = "To : $ApprName (Approver)\r\n\n";
                        $message = $appr_str.$message;

                        //echo "\n\n".$message;


                        if ($recipient) {
                            // here I send the email
                            if (smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)) {
                                $send = 1;
                            } else {
                                $send = 0;
                            }
                        }
                    }
                }

  			}else{
  				$send=1;
  			}//end if-else
		}
		else if($row->Status2=='W' && $row->Approver2){
			
			//Check if approver 2 is found in exception table
			$SQL="SELECT * from tblEmailException where GroupID='CR' and LoginName='$row->Approver2'";
  			$ap2_res=mysqli_query($insightDBConn, $SQL);
  			if(!mysqli_num_rows($ap2_res)){
  				//Get Approver's Email
				$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
					FROM tblStaffInfo WHERE LoginName='$row->Approver2'";
				$email_res=mysqli_query($insightDBConn, $SQL);
                if($email_res){
                    $email_row=mysqli_fetch_object($email_res);
                    if($email_row && isset($email_row->Email) && isset($email_row->StaffNameLast) && isset($email_row->StaffNameFirst) && isset($email_row->StaffNickname)){
                        $recipient = [];
                        $recipient[] = $email_row->Email;
                        $ApprName=$email_row->StaffNameLast.", ".$email_row->StaffNameFirst;
                        $ApprName .= ", ".$email_row->StaffNickname;
                        $appr_str = "To : $ApprName (Approver)\r\n\n";
                        $message = $appr_str.$message;
                        //echo "\n\n".$message;

                        // here I send the email
                        if ($recipient) {
                            if (smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)) {
                                $send = 1;
                            } else {
                                $send = 0;
                            }
                        }
                    }
                }

  			}else{
  				$send=1;
  			}//end if-else
  			
			
		}
		else if($row->Status3=='W' && $row->Approver3){
			//Check if approver 3 is found in exception table
			$SQL="SELECT * from tblEmailException where GroupID='CR' and LoginName='$row->Approver3'";
  			$ap3_res=mysqli_query($insightDBConn, $SQL);
  			if(!mysqli_num_rows($ap3_res)){
  				//Get Approver's Email
				$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
					 FROM tblStaffInfo WHERE LoginName='$row->Approver3'";
				$email_res=mysqli_query($insightDBConn, $SQL);
                if($email_res){
                    $email_row=mysqli_fetch_object($email_res);
                    if($email_row && isset($email_row->Email) && isset($email_row->StaffNameLast) && isset($email_row->StaffNameFirst) && isset($email_row->StaffNickname)){
                        $recipient = [];
                        $recipient[] = $email_row->Email;
                        $ApprName=$email_row->StaffNameLast.", ".$email_row->StaffNameFirst;
                        $ApprName .= ", ".$email_row->StaffNickname;
                        $appr_str = "To : $ApprName (Approver)\r\n\n";
                        $message = $appr_str.$message;
                        //echo "\n\n".$message;


                        // here I send the email
                        if ($recipient) {
                            if(smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)){
                                $send=1;
                            }else{
                                $send=0;
                            }
                        }
                    }
                }


  			}else{
  				$send=1;
  			}//end if-else
  			
		}
	}//end if-else
	
	
	
	if(!isset($send) || !$send) return false;
	else return true;
}


function EmailProc($ID,$Requester,$Urgent){
	global $webhynet_email;
	global $server_path;
	global $intranet_naming;
	
	global $insightDBConn;
	
	//Get local ccy of requester
	$SQL="SELECT tblCountry.Currency AS Ccy FROM tblStaffInfo 
       		LEFT JOIN tblCountry on OfficeLocation=tblCountry.ID
       		WHERE LoginName='$Requester'";
  	$ccy_result=mysqli_query($insightDBConn, $SQL);
  	$ccy_row=mysqli_fetch_object($ccy_result);
	
	//modified by karen - 2004-10-21 - Get ProcessedBy_2 
	//==========
	//Get Details
	//==========
	$SQL="SELECT 
		CRRefNo,
		ReqDate,
		tblChqReq.Type,
		PurchaseType,
		tblChqReqSer.ACName,
		DueDate,
		Ccy,
		ChqAmt,
		Description,
		Vendor, 
		tblVendor.CoName AS VendorName,
		Payee,
		ProcessedBy,
		ProcessedBy_2,
		tblStaffInfo.StaffNameFirst, 
		tblStaffInfo.StaffNameLast, 
		tblStaffInfo.StaffNickname,
		tblStaffInfo.OfficeLocation,
		tblStaffInfo.Email
		FROM tblChqReq
		LEFT JOIN tblStaffInfo ON tblStaffInfo.LoginName=tblChqReq.Requester
		LEFT JOIN tblChqReqSer ON tblChqReqSer.ACCode=tblChqReq.PurchaseType
		LEFT JOIN tblVendor ON tblVendor.ID=tblChqReq.Vendor
		WHERE tblChqReq.ID='$ID'";
	$res=mysqli_query($insightDBConn, $SQL);
	$row=mysqli_fetch_object($res);
	$CRRefNo=$row->CRRefNo;
	$OfficeLocation=$row->OfficeLocation;
	$ReqName=$row->StaffNameLast.", ".$row->StaffNameFirst;
  	if($row->StaffNickname) { $ReqName .= ", ".$row->StaffNickname; }
  	
  	$Type=$row->Type;
  	$PurchaseType=$row->ACName;
  	$DueDate=$row->DueDate;
  	if($row->Ccy=='') $Ccy=$ccy_row->Ccy;
  	else $Ccy=$row->Ccy;
  	$ChqAmt=$row->ChqAmt;
  	$Description=$row->Description;
  	$Vendor=$row->VendorName;
  	$Payee=$row->Payee;
  	
  	$ReqEmail=$row->Email;
  	$ReqDate=$row->ReqDate;
  	$Processor=$row->ProcessedBy;
  	
  	//===============
  	// Cc
  	//===============
    $Cc = [];
    if ($row->Email) {
        $Cc[] = $ReqEmail;
    }
  	
  	//$Cc[]="karenm@btnaccess.com";
  	
  	//======================================
  	//modified by karen 2004-10-21
  	$Processor_2=$row->ProcessedBy_2;
  	$ProcName_2='';
  	if($Processor_2){
  		$SQL="SELECT Email, StaffNameLast, StaffNameFirst, StaffNickname
  		 FROM tblStaffInfo WHERE LoginName='$Processor_2'";
  		$p2_res=mysqli_query($insightDBConn, $SQL);
          if($p2_res){
              $p2_row=mysqli_fetch_object($p2_res);
              if($p2_row){
                  if ($p2_row->StaffNameLast && $p2_row->StaffNameFirst){
                      $ProcName_2=$p2_row->StaffNameLast.", ".$p2_row->StaffNameFirst;
                  }
                  if ($p2_row->StaffNickname){
                      $ProcName_2 .= ", ".$p2_row->StaffNickname;
                  }
                  $Cc = [];
                  if ($p2_row->Email){
                      $Cc[] = $p2_row->Email;
                  }

              }
          }
  	}
  	//======================================
  	
  	
	
	
	//==========
	// message
	//==========
	$message = "";
	
	if($Urgent){
		$message .= "*******************\r\n";
		$message .= "URGENT CASE !!!!!!!\r\n";
		$message .= "*******************\r\n\n";
	}
	
	$message .= "To : Payment Requisition Processor\r\n\n";
	$message .= "Escalation email notice generated by Payment Requisition Application\r\n\n";
	$message .= "Please notice that there is a payment requisition application : ".$CRRefNo." which still waiting for processing\r\n";
	$message .= "Below is the details of this application\r\n";
	$message .= "------------------------------------------------------------------------------------------------------------\r\n\n";
	$message .= "Reference No. : ".$CRRefNo."\r\n";
	$message .= "Requester : ".$ReqName."\r\n";
	$message .= "Request Date : ".$ReqDate."\r\n";
	$message .= "Type : $Type ($PurchaseType)\r\n";
	$message .= "Amount : $Ccy $ChqAmt\r\n";
	$message .= "Payment Description : ".$Description."\r\n";
	$message .= "Vendor : ".$Vendor."\r\n";
	if($Payee) $message .= "Payee : ".$Payee."\r\n";
	$message .= "Due Date : ".$DueDate."\r\n";
	$message .= "\nPlease click below for all details.\r\n";
	
	//============================================================
	//modified by karen 2005-03-03
	$message .= "************************************************************\r\n";
	$message .= "Please Note: If clicking on the URL does not work, \r\n";
	$message .= "please copy and paste the entire URL in your browser window\r\n";
	$message .= "************************************************************\r\n";
	//============================================================

	if($Type=='Cost_R'){
		$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/CostR_Details.php?ID=";
	$message .= $ID."&Act=view&Frm=Outlook";
	}else if($Type=='Cost'){
		$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/Cost_ShowApprove.php?ID=";
	$message .= $ID."&Action=new&Frm=Outlook";
	}else{
		$message .= "$server_path/pct83/cot/payment-requisition/eForm/Finance/CR/ShowApprove.php?ID=";
	$message .= $ID."&Action=new&Frm=Outlook";
	}
    	
  	//====================
  	// subject
  	//====================
	$subject = "";
	
  	if($Urgent) $subject = "*** Urgent Case *** ";
  	$subject .= "Escalation Alert of Payment Requisition Application : ".$CRRefNo." --- Not processed yet!";
     
    //====================
  	// sender mail 
  	//====================
  	$headers=$webhynet_email;
     
    //====================
  	// sender title
  	//====================
     	$FromTitle="$intranet_naming System";
    
    /*
    	//====================
	// get escalator in Cc
	//====================
	if($OfficeLocation=='IDN') $gp_str="tblStaffGps.GroupID='ES4'";
	else if ($OfficeLocation=='TWN' || $OfficeLocation=='CHN') $gp_str="tblStaffGps.GroupID='ES5'";
	else if($OfficeLocation=='JPN') $gp_str="tblStaffGps.GroupID='ES6'";
	else if($OfficeLocation=='IND') $gp_str="tblStaffGps.GroupID='ES7'";
	else $gp_str="tblStaffGps.GroupID='ESC'";
	
  	$SQL="SELECT
  		tblStaffInfo.Email
  		FROM tblStaffGps
  		LEFT JOIN tblStaffInfo ON tblStaffInfo.LoginName=tblStaffGps.LoginName
  		WHERE $gp_str";
  	//echo $SQL."\n";
  	$result=mysql_query($SQL);
  	while($rec_row=mysqli_fetch_object($result)){
 		$Cc[] = $rec_row->Email;
  	}
  	
  	//$Cc[]="karenm@corporate-access.com";
   */
  	//====================
	//Find Processor
	//====================
	$SQL="SELECT Email, StaffNameFirst, StaffNameLast, StaffNickname
		 FROM tblStaffInfo WHERE LoginName='$Processor'";
		
	$email_res=mysqli_query($insightDBConn, $SQL);
    if($email_res){
        $email_row=mysqli_fetch_object($email_res);
        if($email_row && isset($email_row->StaffNameLast) && isset($email_row->StaffNameFirst) && isset($email_row->Email) && isset($email_row->StaffNickname)){
            $recipient = [];
            $recipient[] = $email_row->Email;
            $ProcName=$email_row->StaffNameLast.", ".$email_row->StaffNameFirst;
            $ProcName .= ", ".$email_row->StaffNickname;
            $proc_str = "To : $ProcName /  $ProcName_2 (Processor)\r\n\n";
            $message = $proc_str.$message;

            if ($recipient) {
                // here I send the email
                if (smtp_mailcc($recipient, $recipient, $subject, $message, $headers, $FromTitle, $Cc)) {
                    $send = 1;
                    return true;
                } else {
                    $send = 0;
                    return false;
                }
            }
        }
    }
//echo "\n".$message;




//return true;

  	
}
 
?>
