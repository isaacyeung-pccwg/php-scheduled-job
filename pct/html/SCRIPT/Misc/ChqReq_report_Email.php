<?php
//#!/usr/local/bin/php -q

include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");
include_once realpath(__DIR__ . "/../Rpt_Common/mail_functions.php");
include_once(realpath(__DIR__ . "/../common/JobRecipientHelper.inc.php"));

$rpt_cfg_file_01 = phpInc_root . "/config.inc.php";
//$rpt_cfg_file = __DIR__ . $cfg_name;
if (file_exists($rpt_cfg_file_01)) {

	include $rpt_cfg_file_01;
	$insightDBConn_01 = $insightDBConn;
	//include $rpt_cfg_file_02;
	//$insightDBConn_02 = $insightDBConn;
} else {
	echo "$rpt_cfg_file_01 cannot be found$lf";
	echo script_file . "$lf";
	exit();
}
//include_once('../../../phpInc/config.inc.php');
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once phpInc_root . "/email.inc.php";
$insightDBConn = $insightDBConn_01;
mysqli_set_charset($insightDBConn, "utf8");

//include(phpInc_root . "/email.inc.php");


function TrimZeroDate($InputDate){
	if ($InputDate=="0000-00-00"){
		$ReturnDate='';
		
	}else{
		$ReturnDate=$InputDate;
		}
	return $ReturnDate;
}


//Prepare string for csv output
function csv_string($sString) {

	$sReplace=" ";

	$sString=str_replace(["\r\n", "\n\r", "\n", "\r"], $sReplace, $sString);

   	//quote the string for output to CSV
   	$sString='"'.$sString.'"'; 

   	return $sString;
}

//====================
// Status List Array
//====================

	$StatusList["S"]="Save";
	$StatusList["V"]="Awaiting Verification";
	$StatusList["VF"]="Awaiting Fin. Verification";
	$StatusList["WF"]="Awaiting Fin. Approval";
	$StatusList["WC"]="Awaiting CEO Approval";
	$StatusList["W"]="Awaiting Approval";
	$StatusList["A"]="Approved";
	$StatusList["P"]="Processed";
	$StatusList["R"]="Pre-Processed";
	$StatusList["H"]="On Hold";


//Get 60 days before DATE
$SQL="SELECT DATE_sub(curdate(),INTERVAL 60 DAY) as D60";
$res=mysqli_query($insightDBConn, $SQL);
$row=mysqli_fetch_object($res);
$D60=$row->D60;

//Create array for staff
$SQL="SELECT LoginName, StaffNameFirst,	StaffNameLast, StaffNickname,
	Department,OfficeLocation, tblCountry.FinCtyCode, tblCountry.Currency AS Ccy 
	FROM tblStaffInfo
	LEFT JOIN tblCountry on OfficeLocation=tblCountry.ID
	ORDER By LoginName";

$bdm_res=mysqli_query($insightDBConn,$SQL);
while($bdm_row=mysqli_fetch_object($bdm_res)){
		$bdm=$bdm_row->StaffNameLast.", ".$bdm_row->StaffNameFirst;
    		if($bdm_row->StaffNickname) { $bdm .= ", ".$bdm_row->StaffNickname; }
    		$bdm_name[$bdm_row->LoginName]=$bdm;
    		$bdm_ccy[$bdm_row->LoginName]=$bdm_row->Ccy;
}

//Create array for Vendor
//echo "generating vendor list<br>";
$SQL="Select ID,CoName from tblVendor;";
$res=mysqli_query($insightDBConn,$SQL);
while($row=mysqli_fetch_object($res)){
	$Vendor[$row->ID]=$row->CoName;
//	echo $row->CoName."<br>";
}

//Create array for company
//echo "generating company list<br>";
$SQL="Select * from tblCo_Entities;";
$co_res=mysqli_query($insightDBConn,$SQL);
while($row=mysqli_fetch_object($co_res)){
	$CoName[$row->CoCode]=$row->CoName;
//	echo $row->CoName."<br>";
}


/*conditions*/
$choice[0]=" where FormStatus='V' and ReqDate<'$D60' order by ReqDate";
$choice[1]=" where FormStatus='VF' and ReqDate<'$D60' order by ReqDate";
$choice[2]=" where FormStatus='W' and ReqDate<'$D60' order by ReqDate";
$choice[3]=" where FormStatus='WF' and ReqDate<'$D60' order by ReqDate";
$choice[4]=" where FormStatus='A' and ReqDate<'$D60' order by ReqDate";
$choice[5]=" where FormStatus='R' and ReqDate<'$D60' order by ReqDate";
$choice[6]=" where FormStatus='H' and ReqDate<'$D60' order by ReqDate";
// change made upon Sandra request on 2006-09-01
$choice[7]=" where FormStatus='P' and ReqDate>'2010-12-31' order by ReqDate;";

$List[0]="Awaiting Verification";
$List[1]="Awaiting Fin. Verification";
$List[2]="Awaiting Approval";
$List[3]="Awaiting Fin. Approval";
$List[4]="Approved";
$List[5]="Pre-Processed";
$List[6]="On Hold";
$List[7]="All Processed with request date in Yr 2011";

//Open Log Directory

//$Dir = "Log/";
$Dir = __DIR__ . "/../../ReportCenter/files/";
//echo "DIR : " .$Dir
	
if (!@opendir($Dir)){
	mkdir($Dir, 0700);
}

$csv[0]=$Dir.date("Y-m-d")."_AwaitVerify.csv";
$csv[1]=$Dir.date("Y-m-d")."_AwaitFinVerify.csv";
$csv[2]=$Dir.date("Y-m-d")."_AwaitApproval.csv";
$csv[3]=$Dir.date("Y-m-d")."_AwaitFinApproval.csv";
$csv[4]=$Dir.date("Y-m-d")."_Approval.csv";
$csv[5]=$Dir.date("Y-m-d")."_PreProcessed.csv";
$csv[6]=$Dir.date("Y-m-d")."_OnHold.csv";
$csv[7]=$Dir.date("Y-m-d")."_Processed.csv";

for ($x=0; $x<8; $x++){

	//initialize value
	$detail=NULL;
	$total_record=0;
	$pr_res=NULL;

	//Create Payment record array

	$SQL="SELECT CRRefNo, ID, CreatedBy,Requester,
  		Vendor,CoEntity,
    		Date_Format(ReqDate,'%Y-%m-%d') as ReqDate, Ccy,
    		ChqAmt,InvoiceAmt, FormStatus,
    		Type,FormStatus,
    		UrgentReason,

		VoucherProcBy,
		VoucherProc,
		VoucherReference,
		VoucherProcLog,
		
		ChqDeliverBy,
		ChqDelivery,
		PmtReference,
		ChqDeliveryLog,
  		
  		NoOfApprover,
  		Approver1,Date_Format(Date1,'%Y-%m-%d') as Date1,Status1,
  		Approver2,Date_Format(Date2,'%Y-%m-%d') as Date2,Status2,
  		Approver3,Date_Format(Date3,'%Y-%m-%d') as Date3,Status3,

  		FinApprover,Date_Format(FinApprDate,'%Y-%m-%d') as FinApprDate,FinApprStatus,
  		ProcessedBy,
  		ProcessedBy_2,
  		Date_Format(ProcessDate,'%Y-%m-%d') as ProcessDate, 
  		ProcessStatus,

  		NoOfVerifier,
  		VerifiedBy,Date_Format(VerifiedDate,'%Y-%m-%d') as VerifiedDate,VerifiedStatus,
  		VerifiedBy2,Date_Format(VerifiedDate2,'%Y-%m-%d') as VerifiedDate2,VerifiedStatus2,
  		VerifiedBy3,Date_Format(VerifiedDate3,'%Y-%m-%d') as VerifiedDate3,VerifiedStatus3,
   
   		FinVerifiedBy,Date_Format(FinVerifiedDate,'%Y-%m-%d') as FinVerifiedDate,FinVerifiedStatus,

		Description 

    		FROM tblChqReq ".$choice[$x] ;

	//echo "SQL.$SQL<br>";
	//CEOApprover,Date_Format(CEOApprDate,'%Y-%m-%d') as CEOApprDate,CEOAppStatus,

	$pr_res=mysqli_query($insightDBConn,$SQL) or die(mysqli_error($insightDBConn));
	$total_record=mysqli_num_rows($pr_res);
	
	/*
	$detail["ProcessStatus"]=array();
	$detail["Approver1"]
	$detail["Approver2"]
	$detail["Status3"]=[[]];
	
	$detail["VerifiedStatus2"]=[[]];*/
	
	
	while($row=mysqli_fetch_object($pr_res)){
    
		if($row->UrgentReason) $urgent="Yes";
		else $urgent="";

		$detail["urgent"][] = $urgent;
	
		$thisCo=$row->CoEntity;
		if (isset($CoName[$thisCo])) {
			$detail["coentity"][] = $CoName[$thisCo];
		} else {
			$detail["coentity"][] = "";
		}		

		$detail["crref"][] = $row->CRRefNo;
		$detail["id"][] = $row->ID;

		$thisReq = $row->Requester;
		if (isset($bdm_name[$thisReq])) {
			$detail["requester"][] = $bdm_name[$thisReq];
		} else {
			$detail["requester"][] = "";	
		}		
    
	//	$detail["local_cty"][] = $ccy_row->OfficeLocation;

		$detail["reqdate"][] = TrimZeroDate($row->ReqDate);
	
		if ( is_null($row->Ccy) || (($row->Ccy)=="") ){
			$create=$row->CreatedBy;
			$detail["currency"][] = $bdm_ccy[$create];
		}else{
			$detail["currency"][] = $row->Ccy;
		     }

		$total = $row->ChqAmt;
		$detail["total2"][] = number_format($total,2);
 
		$invamt = $row->InvoiceAmt;
		$detail["invamt"][] = number_format($invamt,2);

		$detail["type"][]=$row->Type;  
	
		$VendorID=$row->Vendor;
		if (isset($Vendor[$VendorID])) {
			$thisVendor=$Vendor[$VendorID];
		} else {
			$thisVendor="";		
		}		
		
		//$detail["vendorco"][] = str_replace('"', '\"', $thisVendor);
	    $detail["vendorco"][] = $thisVendor;
		
		if (isset($StatusList[$row->FormStatus])) {
			$detail["FormStatus"][]=$StatusList[$row->FormStatus];
		} else {
			$detail["FormStatus"][]="";
		}	

		//<td>Payment Voucher Log</td>
		//<td>Cheque Delivery Log</td>
		//		VoucherProcLog,
		//		ChqDeliveryLog,

		if (isset($bdm_name[$row->VoucherProcBy])) {
			$detail["VoucherProcBy"][]=$bdm_name[$row->VoucherProcBy];	
		} else {
			$detail["VoucherProcBy"][]="";
		}
		
		$detail["VoucherProc"][]=TrimZeroDate($row->VoucherProc);
		$detail["VoucherReference"][]=$row->VoucherReference;
		$detail["VoucherProcLog"][]=$row->VoucherProcLog;

		if (isset($bdm_name[$row->ChqDeliverBy])) {
			$detail["ChqDeliverBy"][]=$bdm_name[$row->ChqDeliverBy];
		} else {
			$detail["ChqDeliverBy"][]="";
		}	
		
		$detail["ChqDelivery"][]=TrimZeroDate($row->ChqDelivery);
		$detail["PmtReference"][]=$row->PmtReference; 	
		$detail["ChqDeliveryLog"][]=$row->ChqDeliveryLog;
		
		$detail["NoOfApprover"][]=$row->NoOfApprover;

		if (isset($bdm_name[$row->Approver1])) {
			$detail["Approver1"][]=$bdm_name[$row->Approver1];	
		} else {
			$detail["Approver1"][]="";
		}
		$detail["Date1"][]=TrimZeroDate($row->Date1);
		if (isset($StatusList[$row->Status1])) {
			$detail["Status1"][]=$StatusList[$row->Status1];
		} else {
			$detail["Status1"][]="";
		}		

		if (isset($bdm_name[$row->Approver2])) {
			$detail["Approver2"][]=$bdm_name[$row->Approver2];
		} else {
			$detail["Approver2"][]="";
		}
		$detail["Date2"][]=TrimZeroDate($row->Date2);
		if (isset($StatusList[$row->Status2])) {
			$detail["Status2"][]=$StatusList[$row->Status2];
		} else {
			$detail["Status2"][]="";
		}		

		if (isset($bdm_name[$row->Approver3])) {
			$detail["Approver3"][]=$bdm_name[$row->Approver3];
		} else {
			$detail["Approver3"][]="";
		}  		
		$detail["Date3"][]=TrimZeroDate($row->Date3);
		if (isset($StatusList[$row->Status3])) {
			$detail["Status3"][]=$StatusList[$row->Status3];
		} else {
			$detail["Status3"][]="";
		}		

		if (isset($bdm_name[$row->FinApprover])) {
			$detail["FinApprover"][]=$bdm_name[$row->FinApprover]; 		
		} else {
			$detail["FinApprover"][]="";
		}
		
	  	$detail["FinApprDate"][]=TrimZeroDate($row->FinApprDate);
		if (isset($StatusList[$row->FinApprStatus])) {
			$detail["FinApprStatus"][]=$StatusList[$row->FinApprStatus];
		} else {
			$detail["FinApprStatus"][]="";
		}		
		//$detail["CEOApprover"][]=$bdm_name[$row->CEOApprover];
	  	//$detail["CEOApprDate"][]=TrimZeroDate($row->CEOApprDate);
	  	//$detail["CEOAppStatus"][]=$StatusList[$row->CEOAppStatus];

		if (isset($bdm_name[$row->ProcessedBy])) {
			$detail["ProcessedBy"][]=$bdm_name[$row->ProcessedBy];
		} else {
			$detail["ProcessedBy"][]="";		
		}
		if (isset($bdm_name[$row->ProcessedBy_2])) {
			$detail["ProcessedBy_2"][]=$bdm_name[$row->ProcessedBy_2];
		} else {
			$detail["ProcessedBy_2"][]="";
		}
	  	$detail["ProcessDate"][]=TrimZeroDate($row->ProcessDate);

		if (isset($StatusList[$row->ProcessStatus])){
			$detail["ProcessStatus"][]=$StatusList[$row->ProcessStatus];
		} else {
			$detail["ProcessStatus"][]="";
		}

  		$detail["NoOfVerifier"][]=$row->NoOfVerifier;
		
		if (isset($bdm_name[$row->VerifiedBy])) {
			$detail["VerifiedBy"][]=$bdm_name[$row->VerifiedBy];
		} else {
			$detail["VerifiedBy"][]="";
		}
		
	  	$detail["VerifiedDate"][]=TrimZeroDate($row->VerifiedDate);
		if (isset($StatusList[$row->VerifiedStatus])) {
			$detail["VerifiedStatus"][]=$StatusList[$row->VerifiedStatus];	
		} else {
			$detail["VerifiedStatus"][]="";
		}
		
		if (isset($bdm_name[$row->VerifiedBy2])) {
			$detail["VerifiedBy2"][]=$bdm_name[$row->VerifiedBy2];
		} else {
			$detail["VerifiedBy2"][]="";
		}
	  	$detail["VerifiedDate2"][]=TrimZeroDate($row->VerifiedDate2);
		if (isset($StatusList[$row->VerifiedStatus2])) {
			$detail["VerifiedStatus2"][]=$StatusList[$row->VerifiedStatus2];
		} else {
			$detail["VerifiedStatus2"][]="";
		}

		if (isset($bdm_name[$row->VerifiedBy3])) {
			$detail["VerifiedBy3"][]=$bdm_name[$row->VerifiedBy3];
		} else {
			$detail["VerifiedBy3"][]="";
		}
	  	$detail["VerifiedDate3"][]=TrimZeroDate($row->VerifiedDate3);
		if (isset($StatusList[$row->VerifiedStatus3])) {
			$detail["VerifiedStatus3"][]=$StatusList[$row->VerifiedStatus3];
		} else {
			$detail["VerifiedStatus3"][]="";
		}

		if (isset($bdm_name[$row->FinVerifiedBy])) {
			$detail["FinVerifiedBy"][]=$bdm_name[$row->FinVerifiedBy];   
		} else {
			$detail["FinVerifiedBy"][]="";   	
		}	  	
   		$detail["FinVerifiedDate"][]=TrimZeroDate($row->FinVerifiedDate);
		if (isset($StatusList[$row->FinVerifiedStatus])) {
			$detail["FinVerifiedStatus"][]=$StatusList[$row->FinVerifiedStatus];
		} else {
			$detail["FinVerifiedStatus"][]="";
		}

   		$detail["BriefDesc"][]=$row->Description;
		
	}//end while
		
	//compose first line in file
	if ($x==7){
		$List[$x]=$List[$x]." (Total No.:".$total_record.")";
	}else{
		$List[$x]=$List[$x]." payment requested before ".$D60." (Total No.:".$total_record.")";
	}

	//$FileName="Log/".$csv[$x];
	$thisFile=$csv[$x];

	if ($file=fopen($thisFile, "w")){

		$Content = "Payment Requisition Report ".date("Y-m-d")." ".date("H:i:s");

		//1st line
		fputs($file, $Content."\n");		

		//2nd line
		fputs($file, $List[$x]."\n");		
		
		//3rd line in file (field name)
		fputs($file, "Index,RefNo,Requester,Request Date,Vendor,Currency,Payment Amt,Invoice Amt,Form Status,Company,No. of Approver,Approver 1,Date,Status,Approver 2,Date,Status,Approver 3,Date,Status,Fin. Approver,Date,Status,Processer 1,Processer 2,Date,Status,Payment Voucher processed by,Payment Voucher Process Date,Voucher Ref,Cheque Delivery By,Cheque Delivery Date,Payment Ref,No. Of Verifier,Verifier 1,Date,Status,Verifier 2,Date,Status,Verifier 3,Date,Status,Fin. Verifier,Date,Status,Brief Description\n");
		
		//for loop to write record to csv
		//compose line content, field values

		//========================================================================

		for ($j=0; $j<$total_record; $j++){

			$LineContent="";
			$index=$j+1;
			$LineContent=$LineContent.csv_string($index).",";
			$LineContent=$LineContent.csv_string($detail["crref"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["requester"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["reqdate"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["vendorco"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["currency"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["total2"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["invamt"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["FormStatus"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["coentity"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["NoOfApprover"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["Approver1"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["Date1"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["Status1"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["Approver2"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["Date2"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["Status2"][$j]).",";
  
			$LineContent=$LineContent.csv_string($detail["Approver3"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["Date3"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["Status3"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["FinApprover"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["FinApprDate"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["FinApprStatus"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["ProcessedBy"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["ProcessedBy_2"][$j]).",";
  
			$LineContent=$LineContent.csv_string($detail["ProcessDate"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["ProcessStatus"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["VoucherProcBy"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VoucherProc"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VoucherReference"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["ChqDeliverBy"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["ChqDelivery"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["PmtReference"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["NoOfVerifier"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VerifiedBy"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VerifiedDate"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VerifiedStatus"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["VerifiedBy2"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VerifiedDate2"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VerifiedStatus2"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["VerifiedBy3"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VerifiedDate3"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["VerifiedStatus3"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["FinVerifiedBy"][$j]).",";	
			$LineContent=$LineContent.csv_string($detail["FinVerifiedDate"][$j]).",";
			$LineContent=$LineContent.csv_string($detail["FinVerifiedStatus"][$j]).",";

			$LineContent=$LineContent.csv_string($detail["BriefDesc"][$j]);

			fputs($file, $LineContent."\n");
		}//end for ($j=0 $j<$total_record $j++)

		//========================================================================
		
	
		fclose($file);

		//email file


	}else echo "Error opening file $FileName<br>";
   

}//end for ($x=1; $x<9; $x++){

// file ready for export
$headers="noreply@pccwglobal.com";

$recipient = getJobRecipientEmails($insightDBConn, 'ChqReq_report_Email', 'R');

//$sendProduction = isProduction();
//if  ($sendProduction) {
//	$recipient[]="cho@pccwglobal.com";
//	$recipient[]="mraju@pccwglobal.com";
// } else {
//	$recipient[]="cmtse@pccwglobal.com";
// }
//$recipient[]="tlee@pccwglobal.com";
//$recipient[]="mraju@pccwglobal.com";


$emailCC = [];

$subject="Payment Requisition Reports ".date("Y-m-d")." ".date("H:i:s");
//$subject="FROM TESTING SERVER - Payment Requistion Reports ".date("Y-m-d")." ".date("H:i:s");

$message="";
//$message=$message."\r\nTHIS is only a TESTING report\r\n\n\n";
$message=$message."\r\n\nAttached are the payment requistion reports on ".date("Y-m-d")." ".date("H:i:s").".\r\n\n";

for ($i=0;$i<sizeof($recipient);$i++){
	$email=$recipient[$i];
	
   for ($r=0; $r<sizeof($csv); $r++){
        $onefile[0]=$csv[$r];
        $newsubject=$subject." ".basename($csv[$r]);

		//if(sendMIMEMail($headers,$email,$newsubject,$message,$onefile,$onefile)){
		if(_sendEmail_noreply($recipient[$i],$newsubject, $message, $emailCC, $onefile)){
			 echo "SEND to ".$email." sucessful! ";
		}else
			echo "Email send to ".$email." Fail!!!!";
		}
}

