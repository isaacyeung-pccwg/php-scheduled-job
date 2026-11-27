<?php

/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20201028
		=======================================================================================================
		
		it will include 2 files from the common directory in case they are exist
		please copy this function to "php-script\ISD\html\SCRIPT\ISD_rptFunc\tblInventory.php" when it is updated
	*/

//include_once('tblServicePlan.php');
//include_once('tblServiceXChannelNumber.php');

$include_file_name_01 = "tblServicePlan.php";
if (file_exists(stream_resolve_include_path($include_file_name_01))) {
	include_once($include_file_name_01);
}

$include_file_name_02 = "tblServiceXChannelNumber.php";
if (file_exists(stream_resolve_include_path($include_file_name_02))) {
	include_once($include_file_name_02);
}


/* Added by Josephine Fung on 27-Feb-2014 BEGIN */
define("AVAILABLE", "Available", true);
define("ASSIGNED", "Assign", true);
define("CONFIRMED", "Confirmed", true);
define("RESERVED", "Reserved", true);
/* Added by Josephine Fung on 27-Feb-2014 END */

/************************************************************
 *  Purpose		: tblInventory
 *  Owner  		: Johnny Tam
 *  Create Date : 2013-02-06
 *  IT Request  : 
 ************************************************************/

class tblInventory
{
	/* 	getInventory 
			param1 = Inventory ID
			Output:
				single map object (ID, Parent, InventoryCode, DataRateSDH)
		*/

	function objectToArray($d)
	{
		if (is_object($d)) {
			// Gets the properties of the given object
			// with get_object_vars function
			$d = get_object_vars($d);
		}

		if (is_array($d)) {
			/*
				* Return array converted to object
				* Using __FUNCTION__ (Magic constant)
				* replace __FUNCTION__ to array($this, 'objectToArray')
				* for recursive call
				*/
			return array_map([$this, 'objectToArray'], $d);
		} else {
			// Return array
			return $d;
		}
	}

	function getInventoryRow($ISD_ID)
	{
		global $insightDBConn;
		$o_sql = "
				SELECT *, 
					date_format( WarrantySdate, '%d-%b-%Y' ) AS WarrantySdate,
					date_format( WarrantyEdate, '%d-%b-%Y' ) AS WarrantyEdate,
					date_format( CreateDate, '%d-%b-%Y %H:%i:%s' ) AS CreateDate,
					date_format( LastUpdateDate, '%d-%b-%Y %H:%i:%s' ) AS LastUpdateDate 
				FROM tblInventory 
				WHERE ID = '$ISD_ID'
			";

		$sql = "
				Select 
					i.*, 
					date_format( WarrantySdate, '%d-%b-%Y' ) AS WarrantySdate,
					date_format( WarrantyEdate, '%d-%b-%Y' ) AS WarrantyEdate,
					date_format( CreateDate, '%d-%b-%Y %H:%i:%s' ) AS CreateDate,
					date_format( LastUpdateDate, '%d-%b-%Y %H:%i:%s' ) AS LastUpdateDate, 
					case 
						when i.DataRateSDH = 0 then 'Non-SDH' 
						when g1.FilterCode is null then 'SDH' 
						else g1.FilterCode 
					end SDH_OTN, 
					g1.CodeValue InvBWT, g2.CodeValue DisplayType, g3.CodeValue as chnl_cnt 
				from tblInventory i 
				left join tblGenericCode g1 on g1.CodeType = 'InvBWT' and g1.CodeValue = i.DataRateType and g1.ActiveFlag and i.DataRateSDH 
				left join tblGenericCode g2 on g2.CodeType = 'SDHDPType' and g2.CodeCat = g1.CodeValue and g2.ActiveFlag and i.DataRateSDH 
				left join tblGenericCode g3 on g3.CodeType = 'CHNL_CNT' and g3.CodeCat = g2.CodeValue and g3.ActiveFlag and i.DataRateSDH 
				where i.ID = '$ISD_ID' limit 1
			";


		$query = mysqli_query($insightDBConn, $sql);
		//echo "$sql<br>";
		$num_rows = mysqli_num_rows($query);
		if ($num_rows) {

			while ($value = mysqli_fetch_object($query)) {
				$oResult = $value;
				//var_dump($oResult);echo "<br>";
			}
		} else {
			$row_source_items = ["ID" => "", "Parent" => "", "InventoryType" => "", "MACDParty" => "", "ItemCat" => "", "ItemSubCat" => "", "Nomenclature" => "", "AddCatType" => "", "AddCat" => "", "CardType" => "", "InventoryCode" => "", "ItemDesc" => "", "AcquireFrom" => "", "CostItemID" => "", "Position" => "", "InternalDesc" => "", "SNMPName" => "", "Make" => "", "Model" => "", "Part" => "", "Serial" => "", "VendorCircuitID" => "", "VendorID" => "", "VendorContact" => "", "MaintVendor" => "", "MaintVendorContact" => "", "WarrantySdate" => "", "WarrantyEdate" => "", "InvStatusID" => "", "ConStatusID" => "", "ATermEquip" => "", "BTermEquip" => "", "ATermProtectedEquip" => "", "BTermProtectedEquip" => "", "ATermInterfaceType" => "", "BTermInterfaceType" => "", "ATermProtectedInterfaceType" => "", "BTermProtectedInterfaceType" => "", "DataRateSDH" => "", "DataRateType" => "", "DataRate" => "", "DataRateUnit" => "", "DataRateVC12" => "", "IPAddr" => "", "InterfaceType" => "", "Version" => "", "OS" => "", "Assignment" => "", "Multiplier" => "", "Protected" => "", "MiuPoint" => "", "MiuPointUnit" => "", "AssetTag" => "", "CreateBy" => "", "CreateDate" => "", "LastUpdateBy" => "", "LastUpdateDate" => "", "AMS" => "", "MultipleAssign" => "", "Remark" => "", "RestorationUse" => "", "UnderInstallation" => "", "ECCN" => "", "ScheduleB" => "", "HTS" => "", "OriginCountry" => "", "rtd_working" => "", "rtd_protected" => "", "link_cost" => "", "ISO_Status" => "", "SDH_OTN" => "", "InvBWT" => "", "DisplayType" => "", "chnl_cnt" => ""];

			$oResult = (object)$row_source_items;
		}
		return $oResult;
	}

	function getInventory($ID)
	{
		global $insightDBConn;
		$result = mysqli_query($insightDBConn, "
				SELECT 
					ID, Parent, InventoryType, MACDParty, ItemCat, ItemSubCat, Nomenclature, 
					AddCatType, AddCat, CardType, InventoryCode, DataRateSDH 
				FROM tblInventory 
				WHERE ID = '$ID'
			") or die(mysqli_error($insightDBConn));
		$row = mysqli_fetch_array($result, MYSQLI_ASSOC);
		//echo $row["ID"];
		//echo $row["Parent"];
		//echo $row["InventoryCode"];
		return ['ID' => $row["ID"], 'Parent' => $row["Parent"], 'InventoryCode' => $row["InventoryCode"], 'DataRateSDH' => $row["DataRateSDH"]];
	}

	function getInventoryObj($ID)
	{
		global $insightDBConn;
		$result = mysqli_query($insightDBConn, "
				SELECT 
					ID, Parent, InventoryType, MACDParty, ItemCat, ItemSubCat, Nomenclature, 
					AddCatType, AddCat, CardType, InventoryCode, DataRateSDH, InvStatusID 
				FROM tblInventory 
				WHERE ID = '$ID'
			") or die(mysqli_error($insightDBConn));
		$row = mysqli_fetch_object($result);
		return $row;
	}

	function getParent($ID)
	{
		global $insightDBConn;
		$result = mysqli_query(
			$insightDBConn,
			"
				SELECT header.ID, header.Parent, header.MACDParty, header.ItemCat, header.ItemSubCat, header.Nomenclature, header.AddCatType,
				header.AddCat, header.InventoryCode, header.DataRate, header.DataRateUnit 
				FROM tblService svc 
				LEFT JOIN tblInventory header ON svc.InventoryID = header.ID 
				WHERE svc.ServiceRefID = '$ID'
			"
		) or die(mysqli_error($insightDBConn));
		$row = mysqli_fetch_object($result);
		/*		
					while($row = mysqli_fetch_object($result)) {
						$row_result = array($row->InventoryID, $row->ServiceType, $row->ServiceRefID, $row->RFQComponentID, $row->RefID, $row->ServiceStatusID, $row->ReserveDate, $row->DataRate,
							$row->DataRateUnit, $row->ChannelNature, $row->Sequence);
						$rtn_result[] = $row_result;
					}
					return $rtn_result;
			*/
		return $row;
	}

	function getSAParent($ID)
	{
		global $insightDBConn;
		$result = mysqli_query($insightDBConn, "
				SELECT 
					parent.ID, parent.Parent, parent.MACDParty, parent.ItemCat, parent.ItemSubCat, parent.Nomenclature, 
					parent.AddCatType, parent.AddCat, parent.InventoryCode, parent.DataRate, parent.DataRateUnit 
				FROM tblInventory bear 
				LEFT JOIN tblService bear_svc ON bear.ID = bear_svc.InventoryID AND bear_svc.ServiceType='INVENTORY' 
				LEFT JOIN tblInventory parent ON bear_svc.ServiceRefID = parent.ID
				WHERE bear.ID = '$ID'
			") or die(mysqli_error($insightDBConn));
		$row = mysqli_fetch_object($result);
		return $row;
	}

	/* IT Request 19022 & 19167 BEGIN */
	function releaseInventory($tmp_InventoryID, $tmp_ID)
	{
		global $insightDBConn;
		mysqli_query($insightDBConn, "
				UPDATE tblInventory 
				SET InvStatusID = 'Available', LastUpdateBy = 'insight', LastUpdateDate = NOW() 
				WHERE ID = $tmp_InventoryID
			");
		return mysqli_affected_rows($insightDBConn);
	}
	/* IT Request 19022 & 19167 END */


	/* Added by Josephine Fung on 27-Feb-2014 BEGIN*/

	function addEventLog($LevelInd, $ReferenceID, $LogUser, $DocType, $Description, $LogTime)
	{
		global $insightDBConn;
		//add event log
		$sql = "
				INSERT INTO tblISDEventLog (
				ID, LevelInd, ReferenceID, LogDate, LogUser, DocType, Action, Description 
				) VALUES ( 
				NULL,'$LevelInd','$ReferenceID','$LogTime','$LogUser','$DocType','$LogTime', '$Description'
			)";
		//echo "<br>".$sql;
		$result = mysqli_query($insightDBConn, $sql);
		return $result;
	}

	function setInvStatus($inventoryID, $invStatusID, $UserID)
	{
		global $insightDBConn;
		if (!$UserID) {
			$LogUser = 'Migration';
		} else {
			$LogUser = $UserID;
		}
		$dateFormat = date("Y-m-d H:i:s", time());
		$Description = 'Changed inventory status to ' . $invStatusID;
		$result = mysqli_query($insightDBConn, "
				UPDATE tblInventory SET 
					InvStatusID = '$invStatusID' ,
					LastUpdateBy = '$LogUser',
					LastUpdateDate = '$dateFormat'
				WHERE 
					ID = '$inventoryID'
			");
		if (mysqli_affected_rows($insightDBConn) > 0) {
			//echo '<br> Inventory ID = '.$inventoryID.' updated Status to '.$invStatusID;
			$this->addEventLog('InvStatus', $inventoryID, $LogUser, $invStatusID, $Description, $dateFormat);
		}
	}

	function getSAAssignedObj($invID)
	{
		global $insightDBConn;
		$sql = "
				SELECT * FROM tblService 
				WHERE ServiceStatusID in ('ASSIGNED', 'CONFIRMED') 
				AND InventoryID = '$invID'
			";
		//echo "<br>".$sql;
		$result = mysqli_query($insightDBConn, $sql);
		return $result;
	}

	function getSAReservedObj($invID)
	{
		global $insightDBConn;
		$sql = "
				SELECT * FROM tblService 
				WHERE ServiceStatusID in ('RESERVED') 
				AND InventoryID = '$invID'
			";
		//echo "<br>".$sql;
		$result = mysqli_query($insightDBConn, $sql);
		return $result;
	}

	function covertToSameUnit($curDataRate, $curDataRateUnit, $curMultiplier)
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
		}

		if ($curMultiplier > 0) {
			$newDataRate = $newDataRate * $curMultiplier;
		}

		//echo "$curDataRate, $curDataRateUnit, $curMultiplier, - > $newDataRate, $newDataRateUnit<br>";

		return ['DataRate' => $newDataRate, 'DataRateUnit' => $newDataRateUnit];
	}


	function checkInvUtilization($invID, $showMessage, $excludeSAID = -1)
	{
		global $e_message;

		$e_message = "";

		$invRec = $this->getInventoryRow($invID);
		$oldInvStatus = $invRec->InvStatusID;
		$oldInvDataRate = $invRec->DataRate;
		//$cusInvDateRateUnit = $invRec->DataRateUnit;


		$e_message .= "<br> Inventory ID = " . $invID . " / Current Status = " . $oldInvStatus;

		if ($oldInvStatus == ASSIGNED || $oldInvStatus == AVAILABLE || $oldInvStatus == CONFIRMED || $oldInvStatus == RESERVED) {

			if ($oldInvDataRate > 0) {
				if ($invRec->SDH_OTN == "OTN") {
					$_resultAry = $this->get_util_otn($invID, $invRec, $excludeSAID);
				} else {
					$_resultAry = $this->get_util_sdh($invID, $invRec, $excludeSAID);
				}
			} else {
				$e_message .= " / Data rate = 0";
				$newInvStatus = $oldInvStatus;
				$AssignedCap = 1;
				$AvailableRemainCap = 0;
				$InvDateRateInKbps = $totalAssignedDataRate = $totalReservedDataRate = $ReservedCap = 0;
				$AssignedRemainCap = $InvDateRateUnit = $AssignedCap1 = $ReservedRemainCap = $ReservedCap1 = $InvDateRate = 0;

				$_resultAry = [["InvStatus" => ASSIGNED, "UsedPercent" => $AssignedCap * 100, "RemainCap" => $AssignedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap1 * 100, "UsedCap" => $totalAssignedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit], ["InvStatus" => RESERVED, "UsedPercent" => $ReservedCap * 100, "RemainCap" => $ReservedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $ReservedCap1 * 100, "UsedCap" => $totalReservedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit], ["InvStatus" => AVAILABLE, "UsedPercent" => 100 - ($AssignedCap * 100), "RemainCap" => $AvailableRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap * 100, "UsedCap" => $InvDateRate - $totalAssignedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit]];
			}
		} else {

			$newInvStatus = AVAILABLE;
			$InvDateRateInKbps = $totalAssignedDataRate = $totalReservedDataRate = $AssignedCap = $ReservedCap = 0;
			$AssignedRemainCap = $InvDateRateUnit = $AssignedCap1 = $ReservedRemainCap = $ReservedCap1 = $InvDateRate = 0;

			$_resultAry = [["InvStatus" => ASSIGNED, "UsedPercent" => $AssignedCap * 100, "RemainCap" => $AssignedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap1 * 100, "UsedCap" => $totalAssignedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit], ["InvStatus" => RESERVED, "UsedPercent" => $ReservedCap * 100, "RemainCap" => $ReservedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $ReservedCap1 * 100, "UsedCap" => $totalReservedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit], ["InvStatus" => AVAILABLE, "UsedPercent" => 100 - ($AssignedCap * 100), "RemainCap" => $totalAssignedDataRate, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap * 100, "UsedCap" => $InvDateRate - $totalAssignedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit]];
		}


		if ($showMessage) echo $e_message;

		return $_resultAry;
	}

	/* Added by Josephine Fung on 27-Feb-2014 END */

	function checkInvUtilization2($invID)
	{
		global $e_message;
		$oInvUtil = new stdClass();
		$oInvUtil->name = 'Home';
		$oInvUtil->status = 1;


		$resultAry = $this->checkInvUtilization($invID, 0);

		$oInvUtil->str_e_message = $e_message;
		$oInvUtil->ary_u_Percent = $resultAry;
		$oInvUtil->str_isNewForm = '215137';
		// Convert array to object and then object back to array
		$aInvUtil = $this->objectToArray($oInvUtil);
		return $oInvUtil;
	}

	/**********************************
	 * checkUtilization
	 * 
	 * result:
	 * //true = has space left for assignment
	 * //false = no space left for assignment
	 *  1 = success
	 * -1 = wrong unit, cannot do assignment
	 * -2 = multiple assign, non SDH, assigned bandwidth greater than allow
	 * -3 = multiple assign, non SDH, channel is occupied
	 * -4 = single assign, inventory is occupied
	 * return an object
	 *	object->errorCode
	 *	object->message
	 */

	function checkUtilization($serviceType, $serviceRefID, $status, $bandwidth, $bandwidthUnit, $newID, $J, $K, $TS, $MultipleAssign)
	{
		//$result = '';
		$result = new stdClass();

		$tblServicePlan = new tblServicePlan();
		$tblServiceXChannelNumber = new tblServiceXChannelNumber();
		$tblInventory = new tblInventory();
		//$tmp_inventory = $tblInventory->getInventoryObj($newID);
		$tmp_inventory = $tblInventory->getInventoryRow($newID);
		echo 'ID :' . $tmp_inventory->ID . '<br>';
		echo 'InventoryCode :' . $tmp_inventory->InventoryCode . '<br>';
		echo 'DataRate :' . $tmp_inventory->DataRate . ' ' . $tmp_inventory->DataRateUnit . '<br>';
		echo 'Multiplier :' . $tmp_inventory->Multiplier . '<br>';
		//Convert bandwidth to kbps for comparison purposes   

		$DataRateAry = $this->covertToSameUnit($tmp_inventory->DataRate, $tmp_inventory->DataRateUnit, $tmp_inventory->Multiplier);
		$tmp_inventory->DataRateInKbps = $DataRateAry['DataRate'];
		$tmp_inventory->DataRateUnitFinal = $DataRateAry['DataRateUnit'];

		echo 'Total inventory bandwidth in Kbps :' . $tmp_inventory->DataRateInKbps . '<br>';
		$DataRateAry = $this->covertToSameUnit($bandwidth, $bandwidthUnit, 0);
		$assignedBandwidthInKbps = $DataRateAry['DataRate'];
		$bandwidthUnitFinal = $DataRateAry['DataRateUnit'];
		echo 'Total assigned bandwidth in Kbps :' . $tmp_inventory->DataRateInKbps . '<br>';
		echo '$status ' . $status . '<br>';
		//Calculate total usage
		if ($status == 'ASSIGNED' || $status == 'CONFIRMED') {
			echo 'ASSIGNED BANDWIDTH : ' . $tblServicePlan->getServiceTotalBandwidthIgnoreSelf($serviceType, $serviceRefID, 'ASSIGNED', $newID) . '<br>';
			echo 'CONFIRMED BANDWIDTH : ' . $tblServicePlan->getServiceTotalBandwidthIgnoreSelf($serviceType, $serviceRefID, 'CONFIRMED', $newID) . '<br>';
			$totalBandwidth = $tblServicePlan->getServiceTotalBandwidthIgnoreSelf($serviceType, $serviceRefID, 'ASSIGNED', $newID) +
				$tblServicePlan->getServiceTotalBandwidthIgnoreSelf($serviceType, $serviceRefID, 'CONFIRMED', $newID);
			echo 'Total used bandwidth in Kbps :' . $totalBandwidth . '<br>';
		} else {
			$totalBandwidth = $tblServicePlan->getServiceTotalBandwidthIgnoreSelf($serviceType, $serviceRefID, $status, $newID);
		}

		if ($tmp_inventory->DataRateInKbps < $totalBandwidth + $assignedBandwidthInKbps && $tmp_inventory->DataRateSDH == 0) {
			//return -2;
			$result->errorCode = '-2';
			if ($MultipleAssign == 1)
				$result->message = "Inventory usage is over allowed";
			else
				$result->message = "Inventory has been occupied";
			return $result;
		}

		if ($tmp_inventory->MultipleAssign == 1) {

			if ($tmp_inventory->DataRateSDH == 0) {
				// check assigned unit must be the same as inventory unit
				//echo 'tmp_inventory->DataRateUnitFinal :' . $tmp_inventory->DataRateUnitFinal . '<br>';
				//echo 'bandwidthUnitFinal : ' . $bandwidthUnitFinal . '<br>';
				if ($tmp_inventory->DataRateUnitFinal != $bandwidthUnitFinal) {
					//return -1; //wrong unit, cannot do assignment
					$result->errorCode = '-1';
					$result->message = "Wrong Unit, cannot do assignment";
					return $result;
				}
			} else if ($tmp_inventory->DataRateSDH == 1) {
				echo 'DataRateSDH <br>';
				$hasChannelAssigned = $tblServiceXChannelNumber->checkSameChannelServiceAssignment($newID, $status, $J, $K, $TS, $serviceRefID, $serviceType);
				echo '$hasChannelAssigned	' . $hasChannelAssigned . '<br>';
				if ($hasChannelAssigned > 0) {
					//return -3;
					$result->errorCode = '-3';
					if ($J > 0 and $K >= 0 and $TS >= 0) {
						$result->message = $tblServiceXChannelNumber->getServiceChannelDisplay('J', $J) . "-" .
							$tblServiceXChannelNumber->getServiceChannelDisplay('KLM', $K) . "-" .
							$tblServiceXChannelNumber->getServiceChannelDisplay('64KTS', $TS) . " channel has been occupied";
					} else {
						$result->message = "Channel J = $J / K = $K / TS = $TS has been occupied";
					}
					echo 'Error Message : ' . $result->message . '<br>';
					return $result;
				} else {
					//return 1;
					$result->errorCode = '1';
					return $result;
				}
			}
		} else {
			// NOT MULTIPLE ASSIGN
			echo 'Simple assignment <br>';
			if ($status == 'ASSIGNED' || $status == 'CONFIRMED') {
				echo '<br>';
				$assigned_count = $tblServicePlan->getServiceCount('', '', 'ASSIGNED', $newID);
				$confirmed_count = $tblServicePlan->getServiceCount('', '', 'CONFIRMED', $newID);
				echo '$assigned_count :' . $assigned_count . '<br>';
				echo '$confirmed_count :' . $confirmed_count . '<br>';
				$test = $assigned_count + $confirmed_count;
				echo '$total_count :' . $test;
			} else {
				$test = $tblServicePlan->getServiceCount('', '', $status, $newID);
				if ($test > 0) {
					$result->errorCode = '-4';
					$result->message = "Inventory has been occupied";
					return $result;
				} else {
					//return 1;
					$result->errorCode = '1';
					return $result;
				}
			}
		}
	}

	function get_OTN_assignment_Obj($invRec, $excludeSAID)
	{
		global $insightDBConn;
		$inv_id = $invRec->ID;
		$inv_DataRate = $invRec->DataRate;
		$inv_DataRateUnit = $invRec->DataRateUnit;
		$inv_chn_display_type = $invRec->DisplayType;
		$sql_inv = "
				Select 
					chn_field, chn_name, max(chn_ID) max_chn_cnt, chn_occupy, 
					(chn_occupy * $inv_DataRate / chnl_cnt) as speed_per_channel, 
					'$inv_DataRateUnit' as speed_unit, chnl_cnt as max_chnl_cnt, 
					0 as ASSIGN_count, 0 as RESERVE_count, 0 as ASSIGN_occ, 0 as RESERVE_occ
				from (
					Select 
						g1.CodeType, g1.CodeCat, g2.Description chn_name, g2.CodeCat chn_field, 
						cast(g1.CodeValue as UNSIGNED INTEGER) chn_ID, g1.Description chn_occupy, g2.Sequence display_seq, g3.CodeValue as chnl_cnt 
					from tblGenericCode g1 
					left join tblGenericCode g2 
					on g1.CodeCat = g2.CodeValue and g2.CodeType = 'OTNChannel' and g2.FilterCode = g1.CodeType and g1.ActiveFlag and g2.ActiveFlag 
					left join tblGenericCode g3 
					on g3.CodeType = 'CHNL_CNT' and g3.CodeCat = g1.CodeType and g3.ActiveFlag 
					where g1.CodeType = '$inv_chn_display_type' 
					order by g2.Sequence, cast(g1.CodeValue as UNSIGNED INTEGER)
				) tmp 
				group by chn_field 
				order by display_seq 
			
			";
		//echo "<br>".$sql_inv;
		$result = mysqli_query($insightDBConn, $sql_inv);
		$row_count = mysqli_num_rows($result);
		$channel_list = [];
		if ($row_count) {
			while ($_row_array = mysqli_fetch_assoc($result)) {
				$channel_list[$_row_array['chn_field']] = $_row_array;
			}
		}
		//print_r($channel_list);

		$sql_assignment = "
				Select 
					c.odu4, c.odu3, c.odu2, c.odu2e, c.odu1, c.odu0, c.oduflex, s.ServiceStatusID, c.j_count, c.klm_count, c.64KTS_Count, 
					i.ID InventoryID, i.DataRateSDH, i.DataRateType, i.DataRate inv_DataRate, i.DataRateUnit inv_DataRateUnit, 
					s.ID SAID, s.ServiceType, s.ServiceRefID, s.DataRate srv_DataRate, s.DataRateUnit srv_DataRateUnit,
					case 
						when s.ServiceType = 'INVENTORY' then concat('[INV-', s.ServiceRefID , '] ' , i.InventoryCode )
						when s.ServiceType = 'CUSTOMER_SR' then concat('[SR-',LPAD(s.ServiceRefID, 6, '0') , ']' )
						else concat(s.ServiceType, '-', s.ServiceRefID , '] ' )
					end as ref_code, 
					case 
						when i.DataRateSDH = 0 then 'Non-SDH' 
						when g1.FilterCode is null then 'SDH' 
						else g1.FilterCode 
					end SDH_OTN, 
					g1.CodeValue DisplayType 
				FROM 
					tblServiceXChannelNumber c 
				left join tblService s on c.SAID = s.ID 
				left join tblInventory i on i.ID = c.InventoryID 
				left join tblGenericCode g1 on g1.CodeType = 'SDHDPType' and CodeCat = i.DataRateType and g1.ActiveFlag 
				WHERE c.InventoryID = '$inv_id' and not s.ServiceStatusID in ('RELEASED','UNASSIGNED')  
				order by c.j_count, c.klm_count, c.64KTS_Count, c.odu4, c.odu3, c.odu2e, c.odu2, c.odu1, c.odu0, c.oduflex
			";
		//echo "<br>".$sql_assignment;
		$result_2 = mysqli_query($insightDBConn, $sql_assignment);
		$row_count_2 = mysqli_num_rows($result_2);
		if ($row_count_2) {
			while ($_row_assignment_array = mysqli_fetch_assoc($result_2)) {
				if ($_row_assignment_array['SAID'] <> $excludeSAID) {
					foreach ($channel_list as $key => $value) {
						//echo $key;
						if ($_row_assignment_array[$key] > 0) {
							//echo $key . " - " . $_row_assignment_array[$key] . " - " . $_row_assignment_array[ServiceStatusID] . " - " . "<br>";

							switch ($_row_assignment_array['ServiceStatusID']) {
								case "ASSIGNED":
								case "CONFIRMED":
									$channel_list[$key]['ASSIGN_count'] += 1;
									$channel_list[$key]['ASSIGN_occ'] = $channel_list[$key]['ASSIGN_count'] * $channel_list[$key]['chn_occupy'];
									break;
								case "RESERVED":
									$channel_list[$key]['RESERVE_count'] += 1;
									$channel_list[$key]['RESERVE_occ'] = $channel_list[$key]['RESERVE_count'] * $channel_list[$key]['chn_occupy'];
									break;
								default:
									//echo $_row_assignment_array[ServiceStatusID];
									break;
							}
						}
					}
				}
			}
		}
		//print_r($channel_list);
		return $channel_list;
	}

	function get_util_otn($invID, $invRec, $excludeSAID)
	{
		global $e_message;
		$newInvStatus = AVAILABLE;
		$InvDateRateInKbps = $AssignedCap = $ReservedCap = 0;
		$totalAssign = $totalReserve = $totalAssignedDataRate = $totalReservedDataRate = 0;
		$DataRateAry = $this->covertToSameUnit($invRec->DataRate, $invRec->DataRateUnit, $invRec->Multiplier);

		//$InvDateRate = $DataRateAry[DataRate];
		//$InvDateRateUnit = $DataRateAry[DataRateUnit];

		$InvDateRate = $invRec->DataRate;
		$InvDateRateUnit = $invRec->DataRateUnit;
		$max_chnl_cnt = $invRec->chnl_cnt;

		$e_message .= "<br> Inventory DataRate " . $InvDateRate . " " . $InvDateRateUnit . " (included Multiplier x " . $invRec->Multiplier . ")";

		$saAssignedRec = $this->get_OTN_assignment_Obj($invRec, $excludeSAID);


		foreach ($saAssignedRec as $key => $value) {
			$totalAssign += $saAssignedRec[$key]['ASSIGN_occ'];
			$totalReserve += $saAssignedRec[$key]['RESERVE_occ'];
			$totalAssignedDataRate += $saAssignedRec[$key]['ASSIGN_count'] * $saAssignedRec[$key]['speed_per_channel'];
			$totalReservedDataRate += $saAssignedRec[$key]['RESERVE_count'] * $saAssignedRec[$key]['speed_per_channel'];
		}

		//print_r($saAssignedRec);
		$AssignedCap = $totalAssign / $max_chnl_cnt;
		$ReservedCap = $totalReserve / $max_chnl_cnt;

		$AssignedCap1 = 1 - $AssignedCap;
		$ReservedCap1 = 1 - $ReservedCap;

		$AssignedRemainCap = $max_chnl_cnt - $totalAssign;
		$ReservedRemainCap = $max_chnl_cnt - $totalReserve;

		switch (true) {
			case $AssignedCap >= 1:
				// 100 %
				$newInvStatus = ASSIGNED;
				break;
			case $AssignedCap < 1 && $AssignedCap > 0:
				// less than 100 %
				$newInvStatus = AVAILABLE;
				break;
			case $AssignedCap == 0:
				// 0 %
				if ($ReservedCap  >= 1) {
					// (=100%)
					$newInvStatus = RESERVED;
				} else {
					//($ReservedCap < 1 && $ReservedCap > 0 || $ReservedCap == 0)   // (<100% or 0%)
					$newInvStatus = AVAILABLE;
				}
				break;
		}

		//echo $totalAssign."-".$totalReserve."-".$max_chnl_cnt;

		$_OTN_Ary = [["InvStatus" => ASSIGNED, "UsedPercent" => $AssignedCap * 100, "RemainCap" => $AssignedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap1 * 100, "UsedCap" => $totalAssignedDataRate, "CurInvDataRateUnit" => $InvDateRateUnit], ["InvStatus" => RESERVED, "UsedPercent" => $ReservedCap * 100, "RemainCap" => $ReservedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $ReservedCap1 * 100, "UsedCap" => $totalReservedDataRate, "CurInvDataRateUnit" => $InvDateRateUnit], ["InvStatus" => AVAILABLE, "UsedPercent" => 100 - ($AssignedCap * 100), "RemainCap" => $totalAssignedDataRate, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap * 100, "UsedCap" => $InvDateRate - $totalAssignedDataRate, "CurInvDataRateUnit" => $InvDateRateUnit]];

		return $_OTN_Ary;
	}

	function get_util_sdh($invID, $invRec, $excludeSAID)
	{
		global $e_message;
		$newInvStatus = AVAILABLE;
		$InvDateRateInKbps = $totalAssignedDataRate = $totalReservedDataRate = $AssignedCap = $ReservedCap = 0;
		$DataRateAry = $this->covertToSameUnit($invRec->DataRate, $invRec->DataRateUnit, $invRec->Multiplier);
		// var_dump($DataRateAry);echo "<br>";

		$InvDateRate = $DataRateAry['DataRate'];

		$InvDateRateUnit = $DataRateAry['DataRateUnit'];
		$e_message .= "<br> Inventory DataRate " . $InvDateRate . " " . $InvDateRateUnit . " (included Multiplier x " . $invRec->Multiplier . ")";

		$saAssignedRec = $this->getSAAssignedObj($invID);
		while ($row = mysqli_fetch_object($saAssignedRec)) {
			$DataRateAry = $this->covertToSameUnit($row->DataRate, $row->DataRateUnit, 0);
			$SAdataRate = $DataRateAry['DataRate'];
			$SAdateRateUnit = $DataRateAry['DataRateUnit'];
			//echo "<br>SA ID (Assigned/Confirmed) :". $row->ID . " /Rate: ". $SAdataRate . " /Unit: ". $SAdateRateUnit;
			if ($SAdateRateUnit == $InvDateRateUnit && $row->ID <> $excludeSAID) {
				$totalAssignedDataRate = $totalAssignedDataRate + $SAdataRate;
				$e_message .= "<br>SA ID (Assigned/Confirmed) :" . $row->ID . " /Rate: " . $SAdataRate . " /Unit: " . $SAdateRateUnit;
			}
		}
		if ($InvDateRate) {
			$AssignedCap = $totalAssignedDataRate / $InvDateRate;
		} else {
			//$AssignedCap = 0;
			//echo " $totalAssignedDataRate/$InvDateRate";
		}

		$AssignedCap1 = 1 - $AssignedCap;
		$AssignedRemainCap = $InvDateRate - $totalAssignedDataRate;

		$saReservedRec = $this->getSAReservedObj($invID);
		while ($row = mysqli_fetch_object($saReservedRec)) {
			$DataRateAry = $this->covertToSameUnit($row->DataRate, $row->DataRateUnit, 0);
			$SAdataRate = $DataRateAry['DataRate'];
			$SAdateRateUnit = $DataRateAry['DataRateUnit'];
			//echo "<br>SA (Reserved):". $row->ID . " /Rate: ". $SAdataRate . " /Unit: ". $SAdateRateUnit;
			if ($SAdateRateUnit == $InvDateRateUnit && $row->ID <> $excludeSAID) {
				$totalReservedDataRate = $totalReservedDataRate + $SAdataRate;
				$e_message .= "<br>SA (Reserved):" . $row->ID . " /Rate: " . $SAdataRate . " /Unit: " . $SAdateRateUnit;
			}
		}
		$ReservedCap = $totalReservedDataRate / $InvDateRate;
		$ReservedCap1 = 1 - $ReservedCap;
		$ReservedRemainCap = $InvDateRate - $totalReservedDataRate;

		switch (true) {
			case $AssignedCap >= 1:
				// 100 %
				$newInvStatus = ASSIGNED;
				break;
			case $AssignedCap < 1 && $AssignedCap > 0:
				// less than 100 %
				$newInvStatus = AVAILABLE;
				break;
			case $AssignedCap == 0:
				// 0 %
				if ($ReservedCap  >= 1) {
					// (=100%)
					$newInvStatus = RESERVED;
				} else {
					//($ReservedCap < 1 && $ReservedCap > 0 || $ReservedCap == 0)   // (<100% or 0%)
					$newInvStatus = AVAILABLE;
				}
				break;
		}

		$_SDH_Ary = [["InvStatus" => ASSIGNED, "UsedPercent" => $AssignedCap * 100, "RemainCap" => $AssignedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap1 * 100, "UsedCap" => $totalAssignedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit], ["InvStatus" => RESERVED, "UsedPercent" => $ReservedCap * 100, "RemainCap" => $ReservedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $ReservedCap1 * 100, "UsedCap" => $totalReservedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit], ["InvStatus" => AVAILABLE, "UsedPercent" => 100 - ($AssignedCap * 100), "RemainCap" => $totalAssignedDataRate, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap * 100, "UsedCap" => $InvDateRate - $totalAssignedDataRate, "CurInvDataRateUnit" => $invRec->DataRateUnit]];

		return $_SDH_Ary;
	}

	function ocheckInvUtilization($invID, $showMessage, $excludeSAID = -1)
	{
		$InvDateRateInKbps = $totalAssignedDataRate = $totalReservedDataRate = $AssignedCap = $ReservedCap = 0;
		$newInvStatus = AVAILABLE;
		$e_message = "";

		$invRec = $this->getInventoryRow($invID);
		$oldInvStatus = $invRec->InvStatusID;
		$cusInvDateRateUnit = $invRec->DataRateUnit;

		$e_message .= "<br> Inventory ID = " . $invID . " / Current Status =" . $oldInvStatus;

		if ($oldInvStatus == ASSIGNED || $oldInvStatus == AVAILABLE || $oldInvStatus == CONFIRMED || $oldInvStatus == RESERVED) {

			$DataRateAry = $this->covertToSameUnit($invRec->DataRate, $invRec->DataRateUnit, $invRec->Multiplier);
			$InvDateRate = $DataRateAry['DataRate'];

			$InvDateRateUnit = $DataRateAry['DataRateUnit'];
			$e_message .= "<br> Inventory DataRate " . $InvDateRate . " " . $InvDateRateUnit . " (included Multiplier x " . $invRec->Multiplier . ")";

			$saAssignedRec = $this->getSAAssignedObj($invID);
			while ($row = mysqli_fetch_object($saAssignedRec)) {
				$DataRateAry = $this->covertToSameUnit($row->DataRate, $row->DataRateUnit, 0);
				$SAdataRate = $DataRateAry['DataRate'];
				$SAdateRateUnit = $DataRateAry['DataRateUnit'];
				//echo "<br>SA ID (Assigned/Confirmed) :". $row->ID . " /Rate: ". $SAdataRate . " /Unit: ". $SAdateRateUnit;
				if ($SAdateRateUnit == $InvDateRateUnit && $row->ID <> $excludeSAID) {
					$totalAssignedDataRate = $totalAssignedDataRate + $SAdataRate;
					$e_message .= "<br>SA ID (Assigned/Confirmed) :" . $row->ID . " /Rate: " . $SAdataRate . " /Unit: " . $SAdateRateUnit;
				}
			}
			if ($InvDateRate) {
				$AssignedCap = $totalAssignedDataRate / $InvDateRate;
			} else {
				//$AssignedCap = 0;
				//echo " $totalAssignedDataRate/$InvDateRate";
			}

			$AssignedCap1 = 1 - $AssignedCap;
			$AssignedRemainCap = $InvDateRate - $totalAssignedDataRate;

			$saReservedRec = $this->getSAReservedObj($invID);
			while ($row = mysqli_fetch_object($saReservedRec)) {
				$DataRateAry = $this->covertToSameUnit($row->DataRate, $row->DataRateUnit, 0);
				$SAdataRate = $DataRateAry['DataRate'];
				$SAdateRateUnit = $DataRateAry['DataRateUnit'];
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
				if ($ReservedCap  >= 1)   // (=100%)
					$newInvStatus = RESERVED;
				else //($ReservedCap < 1 && $ReservedCap > 0 || $ReservedCap == 0)   // (<100% or 0%)
					$newInvStatus = AVAILABLE;
			}
		}

		$AvailableCap = ($totalAssignedDataRate + $totalReservedDataRate) / $InvDateRate;

		if ($showMessage) echo $e_message;
		$resultAry = [["InvStatus" => ASSIGNED, "UsedPercent" => $AssignedCap * 100, "RemainCap" => $AssignedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap1 * 100, "UsedCap" => $totalAssignedDataRate, "CurInvDataRateUnit" => $cusInvDateRateUnit], ["InvStatus" => RESERVED, "UsedPercent" => $ReservedCap * 100, "RemainCap" => $ReservedRemainCap, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $ReservedCap1 * 100, "UsedCap" => $totalReservedDataRate, "CurInvDataRateUnit" => $cusInvDateRateUnit], ["InvStatus" => AVAILABLE, "UsedPercent" => 100 - ($AssignedCap * 100), "RemainCap" => $totalAssignedDataRate, "Unit" => $InvDateRateUnit, "InvNewStatus" => $newInvStatus, "RemainPercent" => $AssignedCap * 100, "UsedCap" => $InvDateRate - $totalAssignedDataRate, "CurInvDataRateUnit" => $cusInvDateRateUnit]];
		return $resultAry;
	}
}
