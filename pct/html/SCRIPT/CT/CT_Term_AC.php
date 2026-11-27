<?php
//===============================================================
// File holder : KKLung 2011-03-22
// Task : 9692
// PLEASE DO NOT TOUCH THIS FILE, NO TASK CONJUNCTION IS ALLOWED//
//================================================================

echo __FILE__." start\n";

//$GpsAuth = "'TMA', 'TMB', 'TMC'";
// Declaration START
//include('email.inc.php');
//include('smtpemail.inc.php');
//include('../../../phpInc/auth.inc.php');
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__DIR__ . "/../common/JobRecipientHelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));
//include_once('../../../phpInc/config_20110121.inc.php');
include("handshake_function.php");
/*
	include("handshake_function-ansi.php");
	echo "start";
	handshake_received(69342);
	exit();
*/
global $insightDBConn;
global $DB_EPICOR_HOST;
$PHP_SYS_USER = "insight";
$date_format = date("Y-m-d H:i:s", time());
$Date_Start = gmdate("Y-m-d", mktime(8, 0, 0, date("m")+0, 1, date("Y")));
$Date_End = gmdate("Y-m-d", mktime(8, 0, 0, date("m")+1, 1, date("Y")));
$Todaym1 = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-1, date("Y")));
$isSysErr = False;
// Declaration END
//echo strpos($server_path,"evo-dev");

$jobRecipientEmails = getJobRecipientEmails($insightDBConn, 'CT_Term_AC', 'R');

// Display message START
//echo "<br>".$_SERVER['REQUEST_URI'];
echo "<br>";
echo "Today : ".gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d"), date("Y")))."<br>";
// Display message END

// Set Enviroment START
//echo $_GET["ProcessMode"];
/*
switch ($_GET["ProcessMode"]) {
    case "":
		$ProcessM = "View";
        break;
    case "Test":
		$ProcessM = "Test";
        break;
    case "Terminate":
        $ProcessM ="Terminate";
        break;
    default:
		$ProcessM = "View";       
}
*/

// Hardcode this script as Terminate Mode
$ProcessM = "Terminate";

//echo "ProcessMode = ".$ProcessM."<br>";
// Set Enviroment  END


// Define the Selection criteria  START
$subquery = "";
if ($ProcessM =="Terminate") {
	//echo "ProcessMode = ".$ProcessM."<br>";
	$subquery = ' and ct.TargetTermDate <= "'.$Todaym1.'"' ;
}

//mysqli_query($insightDBConn, "update `tblStaffInfo`  set email = 'kklung@pccwglobal.com' where loginname = 'irisy'");

$SQL_TEMP = 'SELECT now() as processDate, ct.LastUpdDate as ctLastUpdDate, '
	. ' ct.id as ctid, ct.CurrentStep, ct.TargetTermDate, ct.PrevCostItemID, ct.PONum as ctPONum, ct.POFlag, ct.Quantity as ctQty, '
	. ' ci.id as ciid, ci.TermReqID, ci.RequestUser, ci2.TermReqID as TermReqID2, ci2.id as RpCostID, '
	. ' ci2.PONum as ciPONum, ci2.POLineNum as ciPOLineNum, IF(ct.NoticeFlag IS NULL OR ct.NoticeFlag = 1, af.ActionUser, af2.ActionUser) AS ActionUser '
	. ' FROM tblPCTermReq ct '
	. ' left join tblPCCostItem ci on ct.PrevCostItemID = ci.id '
	. ' left join tblPCCostItem ci2 on ct.id = ci2.TermReqID '
	. ' left join tblPCActFlow af on af.LevelInd = "TRReq" and af.Sequence = "4" and af.ReferenceID = ct.id '
	. ' left join tblPCActFlow af2 on af2.LevelInd = "TRReq" and af2.Sequence = "1" and af2.ReferenceID = ct.id '
	. ' where ct.CurrentStep = 5 '
	. $subquery
	. ' order by ct.POFlag, ct.TargetTermDate ';
	/*
		'ci.PONum as ciPONum, ci.POLineNum as ciPOLine, ci.TermDate, ci.EndDate , ci.LastUpdDate, ci.LastUpdUser, ci.ItemCode, ci.ItemStatus, '
		' ci.VendorCode as ciVC, ci.UnitCost as ciUC, ci.Quantity as ciQty, '
		' DATEDIFF(ADDDATE(ci.EndDate,0), CURRENT_DATE) AS DateDiff,'
		. ' and ci.ItemStatus <> "Terminated"'
		. ' where ct.CurrentStep = 5 and not isempty(ci.PONum) '
		echo $SQL_TEMP."<br>";
	*/
// Define the Selection criteria  END
//echo $SQL_TEMP."<br>";
// Start the query and store on variable $a_row START
$a_row=mysqli_query($insightDBConn, $SQL_TEMP);
$num_rows = mysqli_num_rows($a_row);
$TotRecFound = "Total Record(s) found : ".$num_rows."<br>";
//echo $TotRecFound;
// Start the query and store on variable $a_row END

// Define output  HTML header - START
//$type == "cimpo";

$no_of_row=0;
$innrHtml = $SQL_TEMP."<br>";
$innrHtml .= $TotRecFound."<br>";
$innrHtml .= "<table border=\"1\" cellpadding=\"2\" cellspacing=\"2\" style='width:1600px'>"."\r\n";
$innrHtml .= "<tr>";
$innrHtml .= "<th align='left' colspan=5>PCTermReq.PrevCostItemID<br /> &nbsp; </th>";
$innrHtml .= "<th align='left'colspan=2>PCCostItem.id<br />PCCostItem.PONum</th>";
$innrHtml .= "<th align='left'colspan=6> &nbsp; <br />Epircor.PONum</th>";
$innrHtml .= "<th align='left' colspan=1>tblPCReceipts<br /> &nbsp; </th>";
$innrHtml .= "<th align='left' colspan=1>PCActFlow.ReferenceID<br /> &nbsp; </th>";
$innrHtml .= "<th align='left' colspan=2>Action<br /> &nbsp; </th>";
$innrHtml .= "</tr>";
$innrHtml .= "<tr><th>Seq</th>"
	//."<th>Current Step</th>"
	."<th>Prev CostItem CIID</th>"
	."<th>Target TermDate</th>"
	."<th>CTID</th>"
	."<th>New PR.</th>"
	//."<th>PO Num</th>"
	."<th>Item Information</th>"
	."<th>New CI. Ref.</th>"
	."<th width=60px>DB. name</th>"
	//."<th>Db conn error</th>"
	."<th width=60px>PO. not found</th>"
	."<th width=60px>Vc. not match</th>"
	."<th width=60px>Uc. not match</th>"
	."<th width=60px>Qty. not match</th>"
	."<th width=60px>PO. closed rec'd</th>"
	."<th>CostID<br />Qty.</th>"
	."<th>Processor<br />StaffInfo.Email</th>"
	."<th width='800'>Check Result</th>"
	."<th>Code Level</th>"
	."</tr>";
	
$innrHtml .="\r\n";
// Start the query and store on variable $a_row END


// Loop while end of records of $a_row to generate a table view START
while($a_res=mysqli_fetch_object($a_row)) {
	$no_of_row=$no_of_row+1;
	$innrHtml .= '<tr>';
	$v_processDate = $a_res -> processDate;
	$v_ctid = $a_res -> ctid;
	$v_ctid1 = TRID($v_ctid);
	$v_CurrentStep = $a_res -> CurrentStep;
	$v_TargetTermDate = $a_res -> TargetTermDate;
	$v_PrevCostItemID = $a_res -> PrevCostItemID;
	
	$v_ciid = $a_res -> ciid;
	$v_ciid1 = CIID($v_ciid);
	$v_ctPONum = $a_res -> ctPONum;	
	$v_ctQty = $a_res -> ctQty;
	
	$v_ciTermReqID = $a_res -> TermReqID;
	$v_ciTermReqID2 = $a_res -> TermReqID2;
	$v_ciRequestUser = $a_res -> RequestUser;
	$v_afActionUser = $a_res -> ActionUser;
	$v_ctPOFlag = $a_res -> POFlag;
	$v_ciRpCostID = $a_res -> RpCostID;
	$recipientAdr = "";

	$errcode = 0;
	$need_hs = 1;
	$innrHtml .= '<td>';
	$innrHtml .= $no_of_row.'</td>';

	$innrHtml .= '<td>';
	$innrHtml .= "&#10132;".$v_PrevCostItemID.'</td>';

	$vendor_code = "";
	$unit_cost = "";
	$quantity = "";
	
	// Check for the NEW PR flag to determinate the need of checking with Epicor or not START
	if ($v_ctPOFlag) {
		// get cost item - to check if cost item's vendor code, po num, unit cost, and quantitiy match po
		$sql = "SELECT VendorCode, PONum, POLineNum, UnitCost, Quantity FROM tblPCCostItem WHERE TermReqID = $v_ctid";
//		echo $sql."<br>";
		$query = mysqli_query($insightDBConn, $sql);
		$num_rows_of_ci = mysqli_num_rows($query);
		
		$Problems = "";
		$ep_db_name = "&nbsp;";
		$db_not_set = 1;
		$PO_NOT_found = 1;
		$Vendor_not_match = 1;
		$unit_cost_not_match = 1;
		$Quantity_Not_match = 1;
		$PO_C_or_R = 1;
		
		// Check for the existance of NEW CostItem 
		if ($num_rows_of_ci) {
			$result = mysqli_fetch_array($query);
			$vendor_code = $result["VendorCode"];
			$po_num = trim(trim($result["PONum"]));
			$po_Linenum = $result["POLineNum"];
			$unit_cost = $result["UnitCost"];
			$quantity = $result["Quantity"];
			
			// Check for the existance of PO number

			if ($po_num) {
/*
				// Define the connection to Epicor
				$EPI_DB_NAME = "BTN0".substr($po_num, 2, 2);
//				echo "DB:$EPI_DB_NAME\n";
				$connInfo = getEpicorDbConnectionInfo($EPI_DB_NAME);
//				echo print_r($connInfo, true)."<br>";
				$epicor_conn = sqlsrv_connect($DB_EPICOR_HOST, $connInfo);
				
				// Check for the connection success or not START
				if (!$epicor_conn) {
					$isSysErr= True;
					$errcode = $errcode + 1;
					$Problems .= "<br>"." &#10007;"."DB error";
					$ep_db_name = $EPI_DB_NAME;
					$PO_NOT_found = 0;
					$Vendor_not_match = 0;
					$unit_cost_not_match = 0;
					$Quantity_Not_match = 0;
					$PO_C_or_R = 0;

					echo print_r(sqlsrv_errors(), true)."<br>";
				} else { 
					if (!empty($po_num))  {
						$ep_db_name = $EPI_DB_NAME;
						// Get / Check Vendor code from Epicor by PO num. START
						$sql = "SELECT vendor_no FROM purchase WHERE po_no = '$po_num'";
						$query = sqlsrv_query($epicor_conn, $sql);
						if ($query) {
							$db_not_set = 0;
							if (sqlsrv_has_rows($query)) {
								$PO_NOT_found = 0;
								$vendor_no = db_sqlsrv_result($query, 0, "vendor_no");

								//Echo "  Vendor No =".$vendor_no;
								if ($vendor_no == $vendor_code) {
									$Vendor_not_match = 0;
									// detail
								} else {
									$errcode = $errcode + 4;
									//$Problems .= "<br>"."&#10007;"."Vendor code does not match PO - ".$vendor_no;
									$Problems .= "<br>"."&#10007;"."Termination PR vendor code in CT does not match with Epicor PO. Please check.";
								}

								// Get  / Check Cost  and QTY from Epicor by PO num. START
								$sql = "SELECT curr_cost, qty_ordered FROM pur_list WHERE po_no = '$po_num' AND line = $po_Linenum";
								$query = sqlsrv_query($epicor_conn, $sql);
								//echo $sql."<br>";
								if ($query) {
									$curr_cost = null;
									$qty_ordered = null;
									$pur_list_arr = sqlsrv_fetch_array($query);
									if (count($pur_list_arr)) {
										$curr_cost = $pur_list_arr["curr_cost"];
										$qty_ordered = $pur_list_arr["qty_ordered"];
									}
									
									// Check unit cost 
									if ($curr_cost == $unit_cost) {
										$unit_cost_not_match = 0;
									} else {
										$errcode = $errcode + 8;
										//$Problems .= "<br>"."&#10007;"."Unit cost does not match with PO - ".$curr_cost;
										$Problems .= "<br>"."&#10007;"."Termination PR Unit Price in CT does not match with Epicor PO. Please check.";
									}
									
									// Check QTY
									if ($qty_ordered == $quantity) {
										$Quantity_Not_match = 0;
									} else {
										$errcode = $errcode + 16;
										//$Problems .= "<br>"."&#10007;"."Quantity does not match with PO - ".$qty_ordered;
										$Problems .= "<br>"."&#10007;"."Termination PR Qty in CT does not match with Epicor PO. Please check.";
									}
									
									// Get / Check the status of Closed / Received from Epicor START
									// check po is open and not yet received
									$sql = "SELECT COUNT(*) AS counter FROM pur_list 
										WHERE po_no = '$po_num' AND line = $po_Linenum AND status = 'O' AND void = 'N' AND qty_received = 0"; 
									//echo $sql."<br>";
									$query = sqlsrv_query($epicor_conn, $sql);
									if ($query) {
										$open_not_rec = db_sqlsrv_result($query, 0, "counter"); 
										//echo $po_num." - ".$open_not_rec."<br>";
										$PO_C_or_R = $open_not_rec;
										// Check status of Closed / Received 
										if ($open_not_rec) {
											$need_hs = 1;
										} else {
											//$errcode = $errcode + 32;
											$errcode = $errcode + 0;
											$need_hs = 0;
											$Problems .= "<br>"."&#10007;"."PO is either closed or received (bypass handshake_received)";
											//$Problems .= "<br>"."&#10007;"."Please proceed to terminate for this condition";											
										}
									} else echo 0;
//									sqlsrv_free_result($query);
									// Get / Check the status of Closed / Received from Epicor END
								} else {
									echo 0;
									//$Problems .= "<br>"."&#10007;"."Unit cost / Qty not found";
									$Problems .= "<br>"."&#10007;"."Unit price or Qty not found in termination PR. Please check.";
								}
//								sqlsrv_free_result($query);
								// Get / Check Cost  and QTY from Epicor by PO num. END
							} else {
								$errcode = $errcode + 2;
								//$Problems .= "<br>"."&#10007;"."Cost item's PO number cannot be found in Epicor";
								$Problems .= "<br>"."&#10007;"."PO number for CT cannot be found in Epicor. Please check.";
								$PO_NOT_found = 1;
								$Vendor_not_match = 0;
								$unit_cost_not_match = 0;
								$Quantity_Not_match = 0;
								$PO_C_or_R = 1;
							}							
						} else {
							$isSysErr= True;
							$errcode = $errcode + 1;
							$Problems .= "<br>"."&#10007;"."SQL error";
							$PO_NOT_found = 0;
							$Vendor_not_match = 0;
							$unit_cost_not_match = 0;
							$Quantity_Not_match = 0;
							$PO_C_or_R = 0;
							sqlsrv_close($epicor_conn);
						}
						// sqlsrv_free_result($query);
						// Get / Check Vendor code from Epicor by PO num. END
					} else {
						//$Problems .= "<br>"."&#10007;"."CI have no PO ref.";
						$Problems .= "<br>"."&#10007;"."No PO number for CT. Please check.";
						$PO_NOT_found = 0;
						$Vendor_not_match = 0;
						$unit_cost_not_match = 0;
						$Quantity_Not_match = 0;
						$PO_C_or_R = 0;
					}
				}
				if ($epicor_conn) {
					sqlsrv_close($epicor_conn);
				}
				// Check for the connection success or not END
*/
			} else {
				$Problems = "";
				$ep_db_name = "&nbsp;";
				$db_not_set = 0;
				$PO_NOT_found = 1;
				$errcode = $errcode + 2;
				$Problems .= "<br>"."&#10007;"."PO no is EMPTY";
				$Vendor_not_match = 0;
				$unit_cost_not_match = 0;
				$Quantity_Not_match = 0;
				$PO_C_or_R = 1;
			}
		} else {
			//$innrHtml .= '<td>';
			//$innrHtml .= "  NEW CostItem could not be found - ".$v_ctid."</td>";
			$isSysErr= True;
			$errcode = $errcode + 128;
			$Problems .= "<br>"."&#10007;"."NEW CostItem related to ".TRID($v_ctid)." could not be found !";
			//echo $sql."<br>";
			echo 0;
		}
	} else {
		$Problems = "";
		$ep_db_name = "&nbsp;";
		$db_not_set = 0;
		$PO_NOT_found = 0;
		$Vendor_not_match = 0;
		$unit_cost_not_match = 0;
		$Quantity_Not_match = 0;
		$PO_C_or_R = 1;
	}
	// Check for the NEW PR flag to determinate the need of checking with Epicor or not END
	
	$innrHtml .= '<td>';
	if (empty($v_TargetTermDate)) { 
		$innrHtml .=  "&nbsp;";
	} else {
		$innrHtml .= $v_TargetTermDate;
	}
	$innrHtml .= "</td>";
	
	$innrHtml .= '<td>';			
	if (empty($v_ctid)) { 
		$innrHtml .=  "&nbsp;";
	} else {
		$innrHtml .= "<br />&#8226;".$v_ctid1;
	}
	$innrHtml .= "</td>";
	
	$innrHtml .= "<td>";
	if ($v_ctPOFlag) { 
		$innrHtml .= "Y"; 
	} else { 
		$innrHtml .= "N"; 
	}
	$innrHtml .= "</td>";

	$innrHtml .= '<td>';
	$innrHtml .= "&#10132;".$v_ciid."<br>";
	if ($v_ctPOFlag) {
		$innrHtml .= "<hr>&#8226;";
	}
	$innrHtml .= $v_ciTermReqID2;
	$innrHtml .= '<td>';
	
	if (isset($po_num)) {
		$PowithLine = $po_num."(".$po_Linenum.")";
	}else{
		$PowithLine = "";
	}
	
	$innrHtml .= $PowithLine."<br>".$vendor_code."<br>".$unit_cost."<br>".$quantity.'</td>';
	
	if ($v_ctPOFlag) {
		$innrHtml .= '<td>';
		
		if ($ep_db_name<>"&nbsp;") {
			$innrHtml .= "<br>".str_replace("BTN0","",$ep_db_name);
		} else {
			$innrHtml .= "&nbsp;";
		}
		$innrHtml .= '</td>';
	} else {
		$innrHtml .= '<td>';
		$innrHtml .= "&nbsp;";
		$innrHtml .= '</td>';
	}

	$innrHtml .= '<td>';
	if ($PO_NOT_found) { 
		$innrHtml .= "&#10004;";
	} else {
		$innrHtml .= "&nbsp;";
	}
	$innrHtml .= '</td>';
	
	$innrHtml .= '<td>';
	if ($Vendor_not_match) { 
		$innrHtml .= "&#10004;";
	} else {
		$innrHtml .= "&nbsp;";
	}
	$innrHtml .= '</td>';
	
	$innrHtml .= '<td>';
	if ($unit_cost_not_match) { 
		$innrHtml .= "&#10004;";
	} else {
		$innrHtml .= "&nbsp;";
	}
	$innrHtml .= '</td>';
	
	$innrHtml .= '<td>';
	if ($Quantity_Not_match) { 
		$innrHtml .= "&#10004;";
	} else {
		$innrHtml .= "&nbsp;";
	}
	$innrHtml .= '</td>';
	
	$innrHtml .= '<td>';
	if ($PO_C_or_R==0) { 
		$innrHtml .= "&#10004;";
	} else {
		if ($v_ctPOFlag) {
			if ($ep_db_name=="&nbsp;"||$PO_NOT_found==1) {
				$innrHtml .= "&nbsp;";
			} else {
				$innrHtml .= $PO_C_or_R;
			}
		} else {
			$innrHtml .= "&nbsp;";
		}
	}	
	$innrHtml .= '</td>';
	
	$innrHtml .= '<td>';
	if ($v_ciRpCostID) { 
		$innrHtml .= $v_ciRpCostID."<br>".$v_ctQty;
	} else {
		$innrHtml .= "&nbsp;";
	}	
	$innrHtml .= '</td>';

	$innrHtml .= '<td>';
	
	//  Get / Check PROCESSOR information START
	if (empty($v_afActionUser)) {
		$innrHtml .= "<br>"."&#10007;"."Missing Processor !";
		//$Problems .= "<br>"."&#10007;"."Please check Processor information";
		$Problems .= "<br>"."&#10007;"."Missing Processor for CT, please check.";
		$isSysErr= True;
		$errcode = $errcode + 64;
	} else { 
		$sql = "SELECT Email FROM tblStaffInfo WHERE LoginName = '".$v_afActionUser."'";
		$rs = mysqli_query($insightDBConn, $sql);
		$num_rows = mysqli_num_rows($rs);
		
		//  Get / Check PROCESSOR email information START
		if ( $num_rows == 0 ) {
			$innrHtml .= "&#10007;"."Email address could not be found ( ".$v_afActionUser. " )";
			//$Problems .= "<br>"."&#10007;"."Please check Processor information";
			$Problems .= "<br>"."&#10007;"."Missing Processor for CT, please check.";
			$isSysErr= True;
			$errcode = $errcode + 64;
		} else {
			$row = mysqli_fetch_object($rs);
			$recipientAdr = $row->Email;
			$innrHtml .= "&#9786;".$v_afActionUser;
			
			// Check PROCESSOR email information
			if (empty($recipientAdr)) {
				$innrHtml .= "<br>"."&#10007;"."Email address is empty ( ".$v_afActionUser. " )";
				//$Problems .= "<br>"."&#10007;"."Please check Processor information";
				$Problems .= "<br>"."&#10007;"."Missing Processor for CT, please check.";
				$isSysErr= True;
				$errcode = $errcode + 64;
			} else {
				$innrHtml .= "<br />&#9993;".$recipientAdr;
			}
		}
		//  Get / Check PROCESSOR email information END
	}
	//  Get / Check PROCESSOR information END
	$innrHtml .= '</td>';
	
	$innrHtml .= "\r\n".'<td width="800">';
	if (empty($Problems)||$errcode==0) { 
		$innrHtml .=  substr($Problems,4)."<br />&#10146;<I>Check ALL OK</I>";
	} else {
		$innrHtml .= substr($Problems,4);
	}
	$innrHtml .= '</td>';
	
	$innrHtml .='<td>';
	$innrHtml .= $errcode;
	$innrHtml .= '</td>';
	
	$innrHtml .="\r\n";
	
	// Process with all the records one by one
	// If error code is 0, terminate it else send email alert

	if ($errcode == 0) {
		switch ($ProcessM)
		{
		case "Test":
			if ($v_ctid==325) {
				showsql($v_ctid, $v_TargetTermDate, 2);
			}
			//showsql($v_ctid, $v_TargetTermDate, 2);
			break;
		case "Terminate":
			updsql2($v_ctid,$v_TargetTermDate);
			break;
		default:
			showsql($v_ctid,$v_TargetTermDate,2);
			break;
		}
	} else {
		switch ($ProcessM)
		{
		case "Test":
			if ($v_ctid==88) {
				//sendExpiryEmail($v_ciid,$recipientAdr,$Problems);
				SendConfirmEmail("Status", $v_ctid , 11, "Confirm",$recipientAdr,$Problems,"","","");
			}
			break;
		case "Terminate":
			//echo "Terminate";
			//sendExpiryEmail($v_ciid,$recipientAdr,$Problems);
			SendConfirmEmail("Status", $v_ctid , 11, "Confirm",$recipientAdr,$Problems,"","","");
			break;
		default:
			//echo "View";
		}	
	}
	$innrHtml .= '</tr>'."\r\n";
}
$innrHtml .= '</table>'."\r\n";
// Loop while end of records of $a_row to generate a table view END

send_summary();

// System clean up for re-use purpose for DEV ONLY
//mysqli_query($insightDBConn, "update `tblStaffInfo`  set email = 'wkyeung@pccwglobal.com' where loginname = 'irisy'");
if ($ProcessM=="Test") {
	/*
		mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep = 5 WHERE ID = '325'");
		mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep = 5 WHERE ID = '526'");
		mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep = 5 WHERE ID = '467'");
		mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep = 5 WHERE ID = '524'");
		mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep = 5 WHERE ID = '448'");
		mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep = 5 WHERE ID = '477'");
	*/
	//mysqli_query($insightDBConn, "UPDATE tblPCCostItem SET VendorCode = 'VN1453' WHERE TermReqID = '468'");
	//mysqli_query($insightDBConn, "UPDATE tblPCCostItem SET VendorCode = 'VN0427' WHERE TermReqID = '482'");
	//mysqli_query($insightDBConn, "UPDATE tblPCCostItem SET VendorCode = 'VN0690' , unitcost=6000 , Quantity = 2 WHERE TermReqID = '492'");
	//mysqli_query($insightDBConn, "UPDATE tblPCCostItem SET VendorCode = 'VN0427' , UnitCost = 2, Quantity = 2 WHERE TermReqID = '468'");
}
echo __FILE__." end\n";


function send_summary() {
	global $webhynet_email;
	global $intranet_naming;
	global $innrHtml;	
	global $jobRecipientEmails;
	
	$stylestr = '<head>';
	$stylestr .= '<style type="text/css">';

	$stylestr .= 'body {';
	$stylestr .= 'background: pink;';
	$stylestr .= '}';

	$stylestr .= 'th {';
	$stylestr .= 'vertical-align: top;';
	$stylestr .= 'text-align: left;';
	$stylestr .= 'background: lightblue;';
	$stylestr .= '}';

	$stylestr .= 'td {';
	$stylestr .= 'text-align: left;';
	$stylestr .= 'background-color: gold;';
	$stylestr .= '}';

	$stylestr .= '</style>';
	$stylestr .= '</head>';

	$innrHtml1 = "\r\n"."<html>"."\r\n".$stylestr."<body>"."\r\n".$innrHtml."</body>"."\r\n"."</html>"."\r\n";

	$frm_title 	= "$intranet_naming System";
	//"From: developers@pccwglobal.com\r\nReply-To: webmaster@example.com";
	$headers 	= $webhynet_email;
	$subject = "Summary for CT auto-confirmation on termination - ".date("Y-m-d H:i:s", time());
	$Cc = null;
	echo $innrHtml1;

		//echo $CT_Admin_eAdr;
	$recipient = $jobRecipientEmails;
	$to_title = $jobRecipientEmails;

	if (!smtp_html_mailcc( $recipient, $to_title, $subject, $innrHtml1, $headers, $frm_title, $Cc)) echo "<br />could not send email";

}


function sendExpiryEmail($id, $mailadr,$Problems) { 
	global $insightDBConn;
	global $webhynet_email;
	global $intranet_naming;
	global $Problems;
	global $ProcessM;
	global $isSysErr;
	global $jobRecipientEmails;
	$frm_title 	= "$intranet_naming System";
	$headers 	= $webhynet_email;
	$recipient 	= NULL;
	$to_title 	= NULL;
	$Cc=NULL;
	$query = mysqli_query($insightDBConn, "SELECT * FROM tblPCCostItem WHERE ID = '$id'");
	$ReqInfo = mysqli_fetch_array($query);

	$ciid = ($id);

	//$action_user = $ReqInfo["RequestUser"];

	//$sql = "SELECT Email FROM tblStaffInfo WHERE LoginName = '".$action_user."'";
	//$rs = mysqli_query($insightDBConn, $sql);
	//$row = mysqli_fetch_object($rs);
	//$recipient[0] = $row->Email;
	//$to_title[0] = $row->Email."";
	//$interval = $v_DateDiff;

	$query = mysqli_query($insightDBConn, "SELECT CASE WHEN Branch IS NULL THEN CoName ELSE concat(CoName, ' - ', Branch) END as CoName, ID From tblRegisteredCo where ID = ".$ReqInfo["SignedCo"]);
	while($value = mysqli_fetch_array($query)) 
		$ReqInfo["SignedCo_FullName"] = $value["CoName"];
	
	$query = mysqli_query($insightDBConn, "SELECT CoName FROM tblVendor WHERE EpicorCode <> '' AND EpicorCode = '".$ReqInfo["VendorCode"]."'");
	while($value = mysqli_fetch_array($query)) 
		$ReqInfo["Vendor_FullName"] = $value["CoName"];

	$query = mysqli_query($insightDBConn, "SELECT CodeValue, Description FROM tblGenericCode WHERE CodeType = 'CostType' and CodeValue = '".$ReqInfo["CostType"]."'");
	while($value = mysqli_fetch_array($query)) {
		$ReqInfo["CostType_FullName"] = $value["Description"];
	}

	//$subject = "System Reminder for Cost Item ".$ciid." � ".$interval." day$s_of_day prior to sending termination notice";
	//$subject = "System Reminder for Cost Item ".$ciid." (Automatic termination notice)";
	$subject = "Error alert for CT auto-confirmation on termination";
	$message = "Alert :  ".$Problems."\r\n<br />";
	$message .= "This cost items will be expired soon, please check and initiate the renewal/termination process for the cost items. Thanks.\r\n<br />";
	$message .= "Cost Item ID :  ".$ciid."\r\n<br />";
	$message .= "Cost Type :  ".$ReqInfo["CostType_FullName"]."\r\n<br />";
	$message .= "Signed Company:  ".$ReqInfo["SignedCo_FullName"]."\r\n<br />";
	$message .= "PR ID :  ".getPRIDWithLineNum($ReqInfo["ReqDetailID"])."\r\n<br />";
	$message .= "PO Number :  ".$ReqInfo["PONum"]."\r\n<br />";
	$message .= "Vendor Name :  ".$ReqInfo["Vendor_FullName"]."\r\n<br />";
	$message .= "CI Description :  ".$ReqInfo["Description"]."\r\n<br />";
	$message .= "Vendor Billing Start Date :  ".date("d-M-Y", strtotime($ReqInfo["StartDate"]))."\r\n<br />";
	$message .= "Vendor Billing Stop Date :  ".date("d-M-Y", strtotime($ReqInfo["EndDate"]))."\r\n<br />";
	$message .= "Termination Notice (days) :  ".$ReqInfo["TermNoticeDay"]."\r\n<br />";
	$message .= "Currency :  ".$ReqInfo["Currency"]."\r\n<br />";
	$message .= "Unit Cost :  ";
	$message .= ($ReqInfo["Currency"]=="JPY"||$ReqInfo["Currency"]=="KRW")?number_format($ReqInfo["UnitCost"],0):number_format($ReqInfo["UnitCost"],2);
	$message .= "\r\n<br />";
	$message .= "Unit Cost (USD) :  ".number_format($ReqInfo["USDAmount"],2)."\r\n<br />";
	$message .= "Qty/Contract Period :  ".$ReqInfo["Quantity"]."\r\n<br />";
	$message .= "Vendor Circuit ID :  ".$ReqInfo["VendorCircuitID"]."\r\n<br />";
	$message .= "PCCW Global Service ID :  ".$ReqInfo["PCCWGServiceID"]."\r\n<br />";
	$message .= "SR Number :  ".$ReqInfo["SRNum"]."\r\n<br />";
	$message .= "USN :  ".$ReqInfo["UniversalServiceNumber"]."\r\n<br />";
	$message .= "Project Number :  ".$ReqInfo["ProjectNum"]."\r\n<br />";
	//$message .= "Alert :  ".$Problems."\r\n<br />";
	
	
	//$htmlMessage = ereg_replace("<br />.<br />", "<br />. <br />", $message);
	$htmlMessage = "<font color='blue' face='Arial'>".str_replace("\r\n<br />", "<br /><br />",$message)."</font>";
	if (empty($mailadr)) {
			//echo "Recipient information is BLANK !<br />";\
			$recipient = $jobRecipientEmails;
			$to_title = $jobRecipientEmails;
	} else {
		if ($ProcessM =="Terminate") {
			$recipient[0] = $mailadr;
			$to_title[0] = $mailadr;
		} else {
			$recipient = $jobRecipientEmails;
			$to_title = $jobRecipientEmails;
		}
	}
	
	if (!$isSysErr){
		if (!smtp_html_mailcc($recipient, $to_title, $subject, $htmlMessage, $headers, $frm_title, $Cc)) echo "<br />could not send email";
	} else {
		$recipient = $jobRecipientEmails;
		$to_title = $jobRecipientEmails;

		if (!smtp_html_mailcc( $recipient, $to_title, $subject, $htmlMessage, $headers, $frm_title, $Cc)) echo "<br />could not send email";
	}
	return true;
}

function SendConfirmEmail($DocType, $ID, $newStep, $action, $mailadr, $Problems, $EventType, $EventDetails, $fname) {
	// E.g.
	// SendConfirmEmail('Status', 477, 11, Confirm, Array, Array, '')
	global $insightDBConn;
	global $webhynet_email;
	global $intranet_naming;
	$FromTitle="$intranet_naming System";
	$frm_title="$intranet_naming System";
	$headers=$webhynet_email;
	$recipient=NULL;
	$ToTitle=NULL;
	global $PHP_SYS_USER;
	//global $BDM_FullName;
	global $server_path;
	global $Problems;
	global $ProcessM;
	global $isSysErr;
	global $jobRecipientEmails;
	print_r($jobRecipientEmails);
	$query = mysqli_query($insightDBConn, "SELECT CASE WHEN Staffnickname = ''
		THEN concat( StaffNameLast, ', ', StaffNameFirst ) 
		ELSE concat( StaffNameLast, ', ', StaffNameFirst, ', ', Staffnickname ) 
		END AS FullStaffName, LoginName
		FROM tblStaffInfo WHERE DateQuit is NULL");
		
	while($value = mysqli_fetch_array($query)) {
		$BDM_FullName[$value['LoginName']]=$value['FullStaffName'];
	}

	$query = mysqli_query($insightDBConn, "SELECT CASE WHEN Staffnickname = ''
		THEN concat( StaffNameLast, ', ', StaffNameFirst ) 
		ELSE concat( StaffNameLast, ', ', StaffNameFirst, ', ', Staffnickname ) 
		END AS FullStaffName, LoginName
		FROM tblStaffInfo");
		
	while($value = mysqli_fetch_array($query)) {
		$BDM_FullName_FullList[$value['LoginName']]=$value['FullStaffName'];
	}

	$query = mysqli_query($insightDBConn, "SELECT * FROM tblPCTermReq WHERE ID = '$ID'");
	$ReqInfo = mysqli_fetch_array($query);
	$query = mysqli_query($insightDBConn, "SELECT * FROM tblPCActFlow WHERE LevelInd = 'TRReq' AND ReferenceID = '$ID'");
	while($value = mysqli_fetch_array($query)) {
		if($value['Role']) $ReqInfo[$value['Role']] = $value['ActionUser'];
		$ReqInfo['Role'][$value['Sequence']] = $value['ActionUser'];
	}
	$trid = TRID($ID);
	if ($DocType=='Status')
	{
		if($newStep==2 || $newStep==4) $actionuser=$ReqInfo['Role']['2'];
		else if($newStep==3) $actionuser=$ReqInfo['Role']['3'];
		else $actionuser=$ReqInfo['Role']['1'];
	}
	else
	{
		if(in_array($ReqInfo['CurrentStep'], [2, 4, 8, 10])) $actionuser=$ReqInfo['Role']['2'];
		else if(in_array($ReqInfo['CurrentStep'], [3, 9])) $actionuser=$ReqInfo['Role']['3'];
		else $actionuser=$ReqInfo['Role']['1'];		
	}
	$SQL = "select Email from tblStaffInfo where LoginName = '".$actionuser."'";
	$rs = mysqli_query($insightDBConn, $SQL);
	$row = mysqli_fetch_array($rs);
	$recipient[0]=$row["Email"] ?? '';
	$ToTitle[0]= $row["Email"] ?? '';

	if ($ReqInfo["CurrentStep"] == 3) {
		$SQL = "select Email from tblStaffInfo 
			where LoginName in ('".$ReqInfo['Role']['1']."','".$ReqInfo['Role']['2']."','".$ReqInfo['Role']['3']."','$PHP_SYS_USER') and LoginName not in ('$actionuser')";
	} else {
		$SQL = "select Email from tblStaffInfo 
			where LoginName in ('".$ReqInfo['Role']['1']."','".$ReqInfo['Role']['2']."','$PHP_SYS_USER') and LoginName not in ('$actionuser')";
	}
	//echo $SQL;
	$rs = mysqli_query($insightDBConn, $SQL);
	while($row=mysqli_fetch_object($rs))	{
		if ($row->Email !=""){
			$Cc[]=$row->Email;
		}
	}
	$query = mysqli_query($insightDBConn, "SELECT PrevCostItemID FROM tblPCTermReq WHERE ID = '$ID'");
	$oldcostid = mysqli_fetch_array($query)[0];
	$query = mysqli_query($insightDBConn, "SELECT SignedCo, CostType, Description, VendorCode FROM tblPCCostItem WHERE ID = '$oldcostid'");
	$value = mysqli_fetch_array($query);
	$ReqInfo["SignedCo"] = $value["SignedCo"] ?? '';
	$ReqInfo["CostType"] = $value["CostType"] ?? '';
	$ReqInfo["CIDescription"] = $value["Description"] ?? '';
	$ReqInfo["VendorCode"] = $value["VendorCode"] ?? '';
	$query = mysqli_query($insightDBConn, "SELECT PONum FROM tblPCTermReq WHERE ID = '$ID'");
	$ReqInfo["PONum"] = mysqli_fetch_array($query)[0];
	$query = mysqli_query($insightDBConn, "SELECT CoName, ID FROM tblRegisteredCo WHERE ID = '".($ReqInfo["SignedCo"] ?? 0)."'");
	if ($query) {
		while($value = mysqli_fetch_array($query))
			$ReqInfo["SignedCo_FullName"]=$value["CoName"];
	} else {
		$ReqInfo["SignedCo_FullName"]="";
	}

	
	$query = mysqli_query($insightDBConn, "SELECT CoName FROM tblVendor WHERE EpicorCode = '".$ReqInfo["VendorCode"]."'");
	$ReqInfo["Vendor_FullName"] = "";
	while($value = mysqli_fetch_array($query)) 
		$ReqInfo["Vendor_FullName"]=$value["CoName"];
	$query = mysqli_query($insightDBConn, "SELECT Description FROM tblGenericCode WHERE CodeType='CurrCode' and CodeValue = '".$ReqInfo['Currency']."'");
	$ReqInfo["Currency_FullName"] = "";
	while($value = mysqli_fetch_array($query)) 
		$ReqInfo["Currency_FullName"]=$value["Description"];

	$query = mysqli_query($insightDBConn, "SELECT CodeValue, Description FROM tblGenericCode WHERE CodeType = 'CostType' and CodeValue = '".$ReqInfo['CostType']."'");
	$ReqInfo["CostType_FullName"] = "";
	while($value = mysqli_fetch_array($query)) {
		$ReqInfo["CostType_FullName"]=$value["Description"];
	}

	$query = mysqli_query($insightDBConn, "SELECT Description FROM tblGenericCode WHERE CodeType = 'DocType' AND CodeValue = '$EventType' AND CodeCat = 'EventLogCT'");
	$ReqInfo["EventType_FullName"] = "";
	while($value = mysqli_fetch_array($query)) {
		$ReqInfo["EventType_FullName"]=$value["Description"];
	}

	$query = mysqli_query($insightDBConn, "SELECT Description FROM tblGenericCode WHERE CodeType = 'Status' AND CodeCat = 'CT' AND ActiveFlag = 1 AND CodeValue = '".$ReqInfo['CurrentStep']."'");
	$ReqInfo["EventType_FullName"] = "";
	while($value = mysqli_fetch_array($query)) {
		$ReqInfo["CurrentStep_FullName"]=$value["Description"];
	}

	if ($DocType=="Status")
	{
		//$Subject="Cost Termination Request : ".TRID($ID);
		$subject = "Error alert for CT auto-confirmation on termination";
		if (isset($ReqInfo["UrgentFlag"]) && $ReqInfo["UrgentFlag"]) $subject .= "(URGENT)";
		$pasttense = ["Submit" => "Submitted", "ReSubmit" => "ReSubmitted", "Cancel" => "Cancelled", "Verify" => "Verified", "Approve" => "Approved", "Process" => "Processed", "Hold" => "Held", "Deny" => "Denied", "Confirm" => "Confirmed", "Void" => "Voided"];

		$futureaction = ["Submit" => "Verification", "ReSubmit" => "Verification", "Verify" => "Approval", "Approve" => "Processing", "Deny" => "ReSubmit", "Confirm" => "Confirmation"];
						
		if ($pasttense[$action]) $message = "Cost Termination Request ".$trid." has not been ".$pasttense[$action].".\r\n<br />";
		
		//$message .= "type=".$DocType." ID=".$ID." NS=".$newStep." Sec=".$action." etype=".$EventType." ED=".$EventDetails." fn=".$fname."\r\n<br />";
	
		$message .= "Alert :  ".$Problems."\r\n<br />";
	
		$message .= "Requester : ".getFullName($BDM_FullName, $ReqInfo['Role']['1'])."\r\n<br />";
		$message .= "Request Date :  ".date("d-M-Y H:i:s",strtotime($ReqInfo['RequestDate']))."\r\n<br />";
		$message .= "Record Creation Date : ".date("d-M-Y H:i:s",strtotime($ReqInfo['CreateDate']))."\r\n<br />";
		$message .= "Signed Company:  ".$ReqInfo['SignedCo_FullName']."\r\n<br />";
		$message .= "Cost Type :  ".$ReqInfo["CostType_FullName"]."\r\n<br />";
		$message .= "Vendor Name :  ".$ReqInfo['Vendor_FullName']."\r\n<br />";
		if (!isset($NewPO)){
			$query = mysqli_query($insightDBConn, "SELECT POFlag FROM tblPCTermReq WHERE ID = '$ID'");
			$NewPO = mysqli_fetch_array($query)[0];
        }
		if ($NewPO == 0){
			$ReqInfo['Description'] = "NIL";
			$ReqInfo['Currency'] = "NIL";
			$ReqInfo['TotalAmt'] = "NIL";
			$ReqInfo['TotalAmt_USD'] = "NIL";
			$BDM_FullName[$ReqInfo['Role']['3']] = "NIL";
		}
		$message .= "CI Description :  ".$ReqInfo['CIDescription']."\r\n<br />";
		$message .= "PR Description :  ".$ReqInfo['Description']."\r\n<br />";
		$message .= "PR Amount (Local Curr) : ".$ReqInfo['Currency']." ";
		// $message .= ($NewPO?number_format($ReqInfo["TotalAmt"],2):"")."\r\n<br />";
		$message .= ($ReqInfo["Currency"]=="JPY"||$ReqInfo["Currency"]=="KRW")?($NewPO?number_format($ReqInfo["TotalAmt"],0):""):($NewPO?number_format($ReqInfo["TotalAmt"],2):"");
		$message .= "\r\n<br />";
		$message .= "PR Amount (USD) : ".($NewPO ? number_format($ReqInfo['TotalAmt_USD'],2):"NIL")."\r\n<br />";
		$message .= "PO Number : ".$ReqInfo['PONum']."\r\n<br />";
		$message .= "Processor : ".getFullName($BDM_FullName, $ReqInfo['Role']['2'])."\r\n<br />";
		$message .= "Approver : ".$BDM_FullName[$ReqInfo['Role']['3']]."\r\n<br />";
		if ($ReqInfo["CurrentStep"] >= 6 && $ReqInfo["CurrentStep"] <= 10) {
			$reason_count = 1;
			for($i = 0; $i < count($EventType); $i++) {
				if (strcasecmp($EventType[$i], $action) == 0) {						
					if (count($EventType) == 1) {
						$message .= "$action Reason : ".stripslashes($EventDetails[$i])."\r\n<br />";
					} else {
						$message .= "$action Reason $reason_count : ".stripslashes($EventDetails[$i])."\r\n<br />";
						$reason_count++;
					}						
				}					
			}
		}				
		if ($futureaction[$action]) $message .= "Your request has been routed to ".getFullName($BDM_FullName, $actionuser)." for ".$futureaction[$action].".\r\n<br />";
		$message .= "Please click below for request $trid details.\r\n<br />";
		$message .="************************************************************\r\n<br />";
		$message .="Please Note: If clicking on the URL does not work,\r\n<br />";
		$message .="please copy and paste the entire URL in your browser window\r\n<br />";
		$message .="************************************************************\r\n<br />";
		//$message .= "$server_path".preg_replace('/.*htdocs/','',getcwd())."/CostRequest1.php?ID=".$ID.""; 
		$theUrl = "$server_path"."/pct83/cot/cost-term/Fin/online_cost/CT"."/CostRequest.php?ID=".$ID;
		$message .= "<A HREF='".$theUrl."'>".$theUrl."</A>";
		
		//if (!smtp_mailcc($recipient, $to_title, $subject, $htmlMessage, $headers, $frm_title)) echo "<br />could not send email";
		$htmlMessage = "<font color='blue' face='Arial'>".str_replace("\r\n<br />", "<br /><br />",$message)."</font>";
		
		$recipient=NULL;
		$to_title=NULL;
		$Cc=NULL;
		if (empty($mailadr)) {
				//echo "Recipient information is BLANK !<br />";
			$recipient = $jobRecipientEmails;
			$to_title = $jobRecipientEmails;
		} else {
			if ($ProcessM =="Terminate") {
				$recipient[0] = $mailadr;
				$to_title[0] = $mailadr."";
			} else {
				$recipient = $jobRecipientEmails;
				$to_title = $jobRecipientEmails;
			}
		}
		if  (str_contains($server_path,"-dev")) {
			//echo "<br />Set evo-dev To:......";
			$recipient = $jobRecipientEmails;
			$to_title = $jobRecipientEmails;
		}
			
		if (!$isSysErr){
			if (!smtp_html_mailcc($recipient, $to_title, $subject, $htmlMessage, $headers, $frm_title, $Cc)) echo "<br />could not send email";
		} else {
			$recipient = $jobRecipientEmails;
			$to_title = $jobRecipientEmails;
			if (!smtp_html_mailcc( $recipient, $to_title, $subject, $htmlMessage, $headers, $FromTitle, $Cc)) echo "<br />could not send email";
		}
	}
}

function getPRIDWithLineNum($ReqDetailID) {
	global $insightDBConn;
	$sql = "SELECT ReqID, LineNum FROM tblPCReqDetail WHERE ID = $ReqDetailID";
	$query = mysqli_query($insightDBConn, $sql);
	$result = mysqli_fetch_row($query);
	if ($result) {
		$id_line = PRID($result[0])."-".$result[1];
	} else {
		$id_line = "";
	}
	
	return $id_line;
}


function findNewCostItemId($ct_id) {
	global $insightDBConn;
	/* find new cost item id by cost termination id */
	$sql = "SELECT ID FROM tblPCCostItem WHERE TermReqID = $ct_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		$new_ci_id = mysqli_fetch_array($query)[0];
		return $new_ci_id;
	} else {
		return false;
	}
}


function CIID($value) {
	return "CI".str_pad($value, 8, "0", STR_PAD_LEFT);
}


function TRID($value) {
	return "CT".str_pad($value, 8, "0", STR_PAD_LEFT);
}


function showsql($ctid,$ctid_td,$method) {
	global $insightDBConn;
	global $v_ctPOFlag;
	global $PHP_SYS_USER;
	$StartDate = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-0, date("Y")));
	$TermDate = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-0, date("Y")));
	$StopDate = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-0, date("Y")));
	
	$ID = $ctid;
	$CT_TermDate = $ctid_td;
	
	$action = "Confirm";
	$date_format 	= date("Y-m-d H:i:s", time());
	$dateFormat = date("Y-m-d H:i:s", time());
	
	
	echo "<br /> CTID = '$ID'";
	echo "<br /> 1. "."UPDATE tblPCTermReq SET CurrentStep =11 WHERE ID = '$ID'";
	echo "<br /> 2. "."INSERT INTO tblPCEventLog ( LevelInd , ReferenceID , LogDate , LogUser , DocType, Action , Description , Attachment ) 
		VALUES ('TermHeader', '$ID',  '$dateFormat', '$PHP_SYS_USER', 'STATUS', '$action', '$action', NULL)";
	echo "<br /> 3 "."Delete from tblPCActFlow WHERE LevelInd = 'TRReq' AND ReferenceID = '$ID' and Sequence in (7,8,9,10)";
	echo "<br /> 4. "."SELECT PrevCostItemID FROM tblPCTermReq WHERE ID = '$ID'";
	
	$result = mysqli_query($insightDBConn, "SELECT PrevCostItemID FROM tblPCTermReq WHERE ID = '$ID'");
	$costid = db_mysqli_result($result,0);
	$result = mysqli_query($insightDBConn, "SELECT EndDate FROM tblPCCostItem WHERE ID = '$costid'");
	$ori_enddate = db_mysqli_result($result,0);
	echo "<br /> 5. "."SELECT EndDate FROM tblPCCostItem WHERE ID = '$costid'";	
	echo "<br /> 6. Skipped.";
	/*
	echo "<br /> 6. "."INSERT INTO tblPCEventLog ( LevelInd , ReferenceID , LogDate , LogUser , DocType, Action , Description , Attachment )
		VALUES ('CostItem', '$costid', '$dateFormat', '$PHP_SYS_USER', 'STOPDATE', '$action', '$ori_enddate', NULL)";
	*/
	echo "<br /> 7. "."UPDATE tblPCCostItem set TermDate='$CT_TermDate', LastUpdDate = '$dateFormat', LastUpdUser = '$PHP_SYS_USER', ItemStatus = 'Terminated' WHERE ID = '$costid'";

	if ( $method == 1 ) {
		if ($v_ctPOFlag == 1) {	
			echo "<br /> 8. "."INSERT INTO tblPCCostItem (TermReqID,BudgetItemID, SignedCo,PrevID,VendorType,VendorCode,SRNum,UniversalServiceNumber,ProjectNum,CostType,CostCat,CostSubcat,Nomenclate,ReachCost,POFlag,PONum,POLineNum,LISPONum,PODate,VendorContact,ItemCode,Description,UOM,Currency,UnitCost,Quantity,USDAmount,EvergreenFlag,BillingPeriod,TermNoticeDay,StartDate,EndDate,PopID,AendAddr,BendAddr,GLCode,CCC,WONum,ItemStatus,OccupyFlag,RequestUser,CreateUser,CreateDate,LastUpdUser,LastUpdDate) 
				select tblPCTermReq.ID, BudgetItemID, SignedCo,PrevCostItemID,VendorType, VendorCode,SRNum,UniversalServiceNumber,ProjectNum,CostType, CostCat,CostSubcat,Nomenclate,ReachCost,tblPCTermReq.POFlag,tblPCTermReq.PONum,1,tblPCTermReq.LISPONum,tblPCTermReq.PODate,VendorName,tblPCTermReq.ItemCode,tblPCTermReq.Description,tblPCTermReq.UOM,tblPCTermReq.Currency,tblPCTermReq.UnitCost,tblPCTermReq.Quantity,round(round(tblPCTermReq.Quantity*tblPCTermReq.UnitCost,2)*tblPCTermReq.ExRate_USD,2),EvergreenFlag,tblPCTermReq.BillingPeriod,TermNoticeDay,StartDate,tblPCTermReq.EndDate,PopID,AendAddr,BendAddr, GLCode,CCC,WONum,'Closed','0','".$PHP_SYS_USER."',tblPCTermReq.CreateUser,tblPCTermReq.CreateDate,tblPCTermReq.LastUpdUser,tblPCTermReq.LastUpdDate
				FROM tblPCTermReq LEFT OUTER JOIN tblPCCostItem ON PrevCostItemID = tblPCCostItem.ID where tblPCTermReq.ID = '$ID'";
			echo "<br /> 9. "."UPDATE tblPCCostItem SET ItemCode =
					CASE WHEN (UOM = 'MM' AND (CostType LIKE 'COS%' OR CostType LIKE 'NET%' OR CostType IN ('CC','MOBILITY','MP','SECURITY')))
					THEN 'MRC' ELSE 'NRC' END
					WHERE ID = $costid";
			echo "<br /> 10. "."SELECT Quantity FROM tblPCTermReq WHERE ID = '$ID'";
			echo "<br /> 11. "."INSERT INTO tblPCReceipts (CostItemID, ReceiveDate, ReceiveQty, ConfirmDate, DateFrom, DateTo, ConfirmFlag, HandshakeFlag, EpicorReceiptID, CreateDate, CreateUser) VALUES ('$costid', '$CT_TermDate', '$quantity', '$TermDate', NULL, NULL, 1, 0, NULL, '$dateFormat', '$PHP_SYS_USER')";
		}
	} else {
		if ($v_ctPOFlag == 1) {
			echo "<br /> 8. "."SELECT ID FROM tblPCCostItem WHERE TermReqID = '$ID'";
			$costid = findNewCostItemId($ID);
			
			if ($costid) {
				//Step 9
				echo "<br /> 9. "."Cost ID = ".$costid;
				
				// Step 10
				echo "<br /> 10. "."SELECT Quantity FROM tblPCTermReq WHERE ID = '$ID'";
				$result = mysqli_query($insightDBConn, "SELECT Quantity FROM tblPCTermReq WHERE ID = '$ID'");
				$quantity = db_mysqli_result($result,0);
				
				// Step 11
				echo "<br /> 11. "."Qty = ".$quantity;
				echo "<br>"."INSERT INTO tblPCReceipts (CostItemID, ReceiveDate, ReceiveQty, ConfirmDate, DateFrom, DateTo, ConfirmFlag, HandshakeFlag, EpicorReceiptID, CreateDate, CreateUser) VALUES ('$costid', '$CT_TermDate', '$quantity', '$TermDate', NULL, NULL, 1, 0, NULL, '$dateFormat', '$PHP_SYS_USER')";
				//mysqli_query($insightDBConn, "INSERT INTO tblPCReceipts (CostItemID, ReceiveDate, ReceiveQty, ConfirmDate, DateFrom, DateTo, ConfirmFlag, HandshakeFlag, EpicorReceiptID, CreateDate, CreateUser) VALUES ('$costid', '$TermDate', '$quantity', '$TermDate', NULL, NULL, 1, 0, NULL, '$dateFormat', '$PHP_SYS_USER')"); 
				
				// update new cost item
				echo "<br /> 12. "."UPDATE tblPCCostItem SET ItemStatus = 'Active', TotalReceiveQty = $quantity, StartDate = '$StartDate' WHERE TermReqID = '$ID'";
//				echo "<br>"."handshake_received(".$costid.")";
			}
		}
	}
	echo "<br>";
}


function updsql2($ctid,$ctid_td) {
	global $insightDBConn;
	global $v_ctPOFlag;
	global $need_hs;
	global $PHP_SYS_USER;
	$StartDate = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-0, date("Y")));
	$TermDate = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-0, date("Y")));
	$StopDate = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-0, date("Y")));
	
	$ID = $ctid;
	$CT_TermDate = $ctid_td;
	
	$action = "Confirm";
	$date_format = date("Y-m-d H:i:s", time());
	$dateFormat = date("Y-m-d H:i:s", time());
	//$PHP_SYS_USER = "sys_ct_auto";	
	
	// Step 1	<-- moved to end of step 7
	// mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep =11 WHERE ID = '$ID'");
	
	// Step 2
	mysqli_query($insightDBConn, "INSERT INTO tblPCEventLog ( LevelInd , ReferenceID , LogDate , LogUser , DocType, Action , Description , Attachment ) 
		VALUES ('TermHeader', '$ID', '$dateFormat', '$PHP_SYS_USER', 'STATUS', '$action', '$action', NULL)");					
	// Step 3

	mysqli_query($insightDBConn, "Delete from tblPCActFlow WHERE LevelInd = 'TRReq' AND ReferenceID = '$ID' and Sequence in (7,8,9,10)");

	// Step 4

	$result = mysqli_query($insightDBConn, "SELECT PrevCostItemID FROM tblPCTermReq WHERE ID = '$ID'");
	$costid = mysqli_fetch_array($result)[0];
	
	// Step 5
	$result = mysqli_query($insightDBConn, "SELECT EndDate FROM tblPCCostItem WHERE ID = '$costid'");
	$ori_enddate = mysqli_fetch_array($result)[0];

	/*
		// Step 6
		$ori_enddate = db_mysqli_result($result,0);
		mysqli_query($insightDBConn, "INSERT INTO tblPCEventLog ( LevelInd , ReferenceID , LogDate , LogUser , DocType, Action , Description , Attachment )
			VALUES ('CostItem', '$costid', '$dateFormat', '$PHP_SYS_USER', 'STOPDATE', '$action', '$ori_enddate', NULL)");
	*/
	
	// Step 7
	//mysqli_query($insightDBConn, "UPDATE tblPCCostItem set TermDate='$TermDate', EndDate='$StopDate', LastUpdDate = '$dateFormat', LastUpdUser = '$PHP_SYS_USER', ItemStatus = 'Terminated' WHERE ID = '$costid'");
	$updateCostItemSql = "UPDATE tblPCCostItem set TermDate='$CT_TermDate', LastUpdDate = '$dateFormat', LastUpdUser = '$PHP_SYS_USER', ItemStatus = 'Terminated' WHERE ID = '$costid'";

	$num_rows_upd_ci = mysqli_query($insightDBConn, $updateCostItemSql);

	if ($num_rows_upd_ci) {
		mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep = 11 WHERE ID = '$ID'");
		//echo $num_rows_upd_ci."<br>";
	} else {
		mysqli_query($insightDBConn, "UPDATE tblPCTermReq SET CurrentStep = 5 WHERE ID = '$ID'");
	}
		
	//echo "step 7";
	if ($v_ctPOFlag == 1) {
		// Step 8
		$costid = findNewCostItemId($ID);
		//echo "<br>".$ID." -> step 8 ".$costid."<br>";
		// Step 9
		if ($costid) {			
			// Step 10
			$result = mysqli_query($insightDBConn, "SELECT Quantity FROM tblPCTermReq WHERE ID = '$ID'");
			$quantity = db_mysqli_result($result,0);
			//echo $quantity."<br>";
			
			// Step 11
			mysqli_query($insightDBConn, "INSERT INTO tblPCReceipts (CostItemID, ReceiveDate, ReceiveQty, ConfirmDate, DateFrom, DateTo, ConfirmFlag, HandshakeFlag, EpicorReceiptID, CreateDate, CreateUser) VALUES ('$costid', '$CT_TermDate', '$quantity', '$TermDate', NULL, NULL, 1, 0, NULL, '$dateFormat', '$PHP_SYS_USER')");
			
			// update new cost item
			mysqli_query($insightDBConn, "UPDATE tblPCCostItem SET ItemStatus = 'Active', TotalReceiveQty = $quantity, StartDate = '$StartDate'
				WHERE TermReqID = '$ID'");
				
			if ($need_hs) {
				// handshake receipt to epicor receive
//				handshake_received($costid);
				//echo "step 11";
			}
		}
	}
	// Send confirmation message to Processor, just like what front end GUI does
	//SendConfirmEmail("Status", $ID , 11, "Confirm");
}


//function validate_email($email) {
//	// Create the syntactical validation regular expression
//	$regexp = "^([_a-z0-9-]+)(\.[_a-z0-9-]+)*@([a-z0-9-]+)(\.[a-z0-9-]+)*(\.[a-z]{2,4})$";
//	// Presume that the email is invalid
//	$valid = 0;
//	// Validate the syntax
//	if (preg_match($regexp, $email)) {
//		list($username,$domaintld) = split("@",$email);
//		// Validate the domain
//		if (getmxrr($domaintld,$mxrecords))
//		$valid = 1;
//	} else {
//		$valid = 0;
//	}
//	return $valid;
//}

function getFullName($BDM_FullName, $login) {
	return $BDM_FullName[$login] ?? $login;
}


