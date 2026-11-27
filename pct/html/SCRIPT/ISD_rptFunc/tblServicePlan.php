<?php

	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20200611
		=======================================================================================================
		sncp_marker changed fom int to varchar
		
	*/
	
	
	/************************************************************
	 *  Purpose		: tblServicePlan
	 *  Owner  		: Johnny Tam
	 *  Create Date : 2013-01-25
	 *  IT Request  : 
	 ************************************************************/
	
	class tblServicePlan {
		
		function validService($serviceRefID, $serviceType, $serviceStatusID) {
			global $insightDBConn;
			$SQL = "
				SELECT * 
				FROM tblService 
				WHERE ServiceType = '$serviceType' AND ServiceRefID = '$serviceRefID' AND ServiceStatusID = '$serviceStatusID'
			";
			
			$result = mysqli_query($insightDBConn, $SQL) or die(mysqli_error($insightDBConn));
			$num_rows = mysqli_num_rows($result);
			//if ($num_rows == '') $num_rows = 0;
			return $num_rows;
		}
		
		/* 	getServicePlanHeader 
			param1 = Service Ref ID
			param2 = Service Type
			param3 = Status
			Output:
				array(Plan Name, Status, Service Type, Service Ref ID)
		*/
		function getServicePlanHeader($serviceRefID, $serviceType, $status){
			global $insightDBConn;
			$rtn_result = [];
			$result = mysqli_query($insightDBConn, "
				SELECT Name, Status, ServiceType, ServiceRefID 
				FROM tblServicePlanHeader 
				WHERE ServiceRefID = '$serviceRefID' AND ServiceType = '$serviceType' AND Status = '$status'
			") or die(mysqli_error($insightDBConn));
			while($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
				$row_result = [$row["Name"], $row["Status"], $row["ServiceType"], $row["ServiceRefID"]];
				$rtn_result[] = $row_result;
			}
			return $rtn_result;
		}

		/* 	getServicePlan
			param1 = Service Ref ID
			param2 = Service Type
			param3 = Status
			Output:
				array(Sequence, InventoryCode, Vendor Name, Item Cat, Item SubCat)
		*/	
		function getServicePlan($serviceRefID, $serviceType, $status){
			global $insightDBConn;
			$rtn_result = [];
			$result = mysqli_query($insightDBConn , "
				SELECT d.Sequence, i.InventoryCode, i.ItemCat, i.ItemSubCat, IFNULL(v.CoName,'') AS Vendor 
				FROM tblServicePlanDetails d, tblService s, tblInventory i LEFT JOIN tblVendor v ON i.VendorID = v.ID
				WHERE s.ServiceStatusID <> 'RELEASED' AND d.PlanID IN (
					SELECT ID 
					FROM tblServicePlanHeader 
					WHERE ServiceRefID = '$serviceRefID' AND ServiceType = '$serviceType' AND Status = '$status'
				) AND d.SAID = s.ID AND s.InventoryID = i.ID 
			") or die(mysqli_error($insightDBConn));
			while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
				$row_result = [$row["Sequence"], $row["InventoryCode"], $row["Vendor"], $row["ItemCat"], $row["ItemSubCat"]];
				$rtn_result[] = $row_result;
			}
			return $rtn_result;
		}
		
		/* 	getServicePool
			param1 = Service Ref ID
			param2 = Service Type
			param3 = Status
			Output:
				array(Sequence, InventoryCode, Vendor Name, Item Cat, Item SubCat)
		*/	
		function getServicePool($serviceRefID, $serviceType, $status){
			global $insightDBConn;
			$rtn_result = [];
			$result = mysqli_query($insightDBConn, "
				SELECT s.Sequence, i.InventoryCode, i.ItemCat, i.ItemSubCat, IFNULL(v.CoName,'') AS Vendor 
				FROM tblService s, tblInventory i 
				LEFT JOIN tblVendor v ON i.VendorID = v.ID
				WHERE s.ServiceRefID = '$serviceRefID' AND s.ServiceType = '$serviceType' AND s.ServiceStatusID = '$status' AND s.InventoryID = i.ID
				ORDER BY SEQUENCE
			") or die(mysqli_error($insightDBConn));
			while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
				$row_result = [$row["Sequence"], $row["InventoryCode"], $row["Vendor"], $row["ItemCat"], $row["ItemSubCat"]];
				$rtn_result[] = $row_result;
			}
			return $rtn_result;
		}
		
		/* 	getServiceAssigned
			param1 = Service Ref ID
			param2 = Service Type
			param3 = Status
			param4 = Nomenclature
			Output:
				array(Sequence, InventoryCode, Vendor Name, Item Cat, Item SubCat, Nomenclature, iscDesc)
		*/	
		function getServiceAssigned($serviceRefID, $serviceType, $status, $assignType){	
			global $insightDBConn;
			$rtn_result = [];
			$result = mysqli_query($insightDBConn, "
				SELECT s.Sequence, i.InventoryCode, i.ItemCat, i.ItemSubCat, i.Nomenclature, g1.Description iscDesc, IFNULL(v.CoName,'') AS Vendor 
				FROM tblService s, tblInventory i 
				LEFT JOIN tblVendor v ON i.VendorID = v.ID 
				left join tblGenericCodeISD g1 on g1.CodeType = 'ISDSubCat' and g1.CodeCat = i.ItemCat and CodeValue = i.ItemSubCat and g1.ActiveFlag 
				WHERE s.ServiceRefID = '$serviceRefID' AND 
					s.ServiceType = '$serviceType' AND 
					s.ServiceStatusID = '$status' AND 
					s.InventoryID = i.ID
				ORDER BY SEQUENCE
			");
			
			while($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
				$row_result = [$row["Sequence"], $row["InventoryCode"], $row["Vendor"], $row["ItemCat"], $row["ItemSubCat"], $row["Nomenclature"], $row["iscDesc"]];
				if ($assignType){
					switch ($assignType){
						case "EC";
							if ($row["Nomenclature"] == "EQUIPCAP"){
								$rtn_result[] = $row_result;
							}
						break;
					}
				}else{
					$rtn_result[] = $row_result;
				}
			}
			return $rtn_result;
		}
		
		function getService($serviceRefID, $serviceType, $serviceStatusID, $inventoryID){
			global $insightDBConn;
			$sql_str = "";
			if ($serviceType != '')
				$sql_str .= " AND ServiceType = '$serviceType' ";
			if ($serviceRefID != '') 
				$sql_str .= " AND ServiceRefID = '$serviceRefID' ";
			if ($serviceStatusID != '') 
				$sql_str .= " AND ServiceStatusID = '$serviceStatusID' ";	
					if ($inventoryID != '') 
				$sql_str .= " AND InventoryID = '$inventoryID' ";	

			$GETSERVICE = "
				SELECT InventoryID, ServiceType, ServiceRefID, RFQComponentID, RefID, ServiceStatusID, ReserveDate, DataRate, DataRateUnit, ChannelNature, Sequence 
				FROM tblService 
				WHERE 1=1 $sql_str";			
			echo $GETSERVICE;			
			$result2 = mysqli_query($insightDBConn, $GETSERVICE) or die(mysqli_error($insightDBConn));
			return mysqli_fetch_object($result2);
			/*
				while($row = mysql_fetch_object($result2)) {
					$row_result = array($row->InventoryID, $row->ServiceType, $row->ServiceRefID, $row->RFQComponentID, $row->RefID, $row->ServiceStatusID, $row->ReserveDate, $row->DataRate,
					$row->DataRateUnit, $row->ChannelNature, $row->Sequence);
					echo 'add result <br>';				
				}
				echo '$row size	:' . sizeof($row_result[0]) . '<br>';
				return $row_result;
			*/
		}
		
		function getServiceCount($serviceRefID, $serviceType, $serviceStatusID, $inventoryID) {
			global $insightDBConn;
			$sql_str = "";
			if ($serviceType != '')
				$sql_str .= " AND ServiceType = '$serviceType' ";
			if ($serviceRefID != '') 
				$sql_str .= " AND ServiceRefID = '$serviceRefID' ";
			if ($serviceStatusID != '') 
				$sql_str .= " AND ServiceStatusID = '$serviceStatusID' ";				
			if ($inventoryID != '') 
				$sql_str .= " AND InventoryID = '$inventoryID' ";	

			$GETSERVICE = "
				SELECT * FROM tblService 
				WHERE 1=1 $sql_str
			";
			echo $GETSERVICE . '<br>';			
			$result2 = mysqli_query($insightDBConn, $GETSERVICE) or die(mysqli_error($insightDBConn));
			echo $serviceStatusID . " number rows :" . mysqli_num_rows($result2) . '<br>';
			$row_count = mysqli_num_rows($result2); 
			return $row_count;
			/*
				while($row = mysql_fetch_object($result2)) {
					$row_result = array($row->InventoryID, $row->ServiceType, $row->ServiceRefID, $row->RFQComponentID, $row->RefID, $row->ServiceStatusID, $row->ReserveDate, $row->DataRate,
					$row->DataRateUnit, $row->ChannelNature, $row->Sequence);
					echo 'add result <br>';				
				}
				echo '$row size	:' . sizeof($row_result[0]) . '<br>';
				return $row_result;
			*/
		}
		
		function addService($planName, $status, $serviceType, $serviceRefID, $rfqComponentID, $createBy){
			global $insightDBConn;
			$rtn_result = [];
			$result = mysqli_query($insightDBConn, 
				"INSERT INTO tblServicePlanHeader (Name, Status, ServiceType, ServiceRefID, RFQComponentID, CreateBy, CreateDate) VALUES
				('$planName', '$status', '$serviceType', '$serviceRefID', '$rfqComponentID', '$createBy', NOW())
			");
			if (!$result) {
				return ['N', mysqli_error($insightDBConn)];
			}
			$id = mysqli_insert_id($insightDBConn);
			return ['Y', $id];
		}
		
		/* 	addServicePlanHeader 
			param1 = Plan Name
			param2 = Status
			param3 = Service Type
			param4 = ServiceRefID
			Output:
				array(result, ID)
				result = "Y"/"N"
				ID = tblServicePlanHeader.ID
		*/
		function addServicePlanHeader($planName, $status, $serviceType, $serviceRefID, $rfqComponentID, $createBy){
			global $insightDBConn;
			$rtn_result = [];
			$result = mysqli_query($insightDBConn, 
				"INSERT INTO tblServicePlanHeader (Name, Status, ServiceType, ServiceRefID, RFQComponentID, CreateBy, CreateDate) VALUES
				('$planName', '$status', '$serviceType', '$serviceRefID', '$rfqComponentID', '$createBy', NOW())
			");
			if (!$result) {
				return ['N', mysqli_error($insightDBConn)];
			}
			$id = mysqli_insert_id($insightDBConn);
			return ['Y', $id];
		}
		
		/* get total service bandwidth in Kbps ignore myself*/
		function getServiceTotalBandwidthIgnoreSelf($serviceType, $serviceRefID, $invStatusID, $ignoreInventoryID){
			global $insightDBConn;
			echo 'getServiceTotalBandwidthIgnoreSelf<br>';
			$SERVICETOTALBANDWIDTHIGNORESELF = "
				SELECT 
					SUM(
						CASE WHEN DataRateUnit = 'Gbps' THEN DataRate * 1000000
						WHEN DataRateUnit = 'Mbps' THEN DataRate * 1000
						WHEN DataRateUnit = 'Kbps' THEN DataRate
						ELSE DataRate END 
					) AS DataRate
				FROM tblService 
				WHERE NOT(ServiceType = '$serviceType' AND ServiceRefID = '$serviceRefID') AND InventoryID = $ignoreInventoryID
				AND ServiceStatusID = '$invStatusID' 
				GROUP BY InventoryID
			";
			echo $SERVICETOTALBANDWIDTHIGNORESELF . '<br>';
			$result = mysqli_query($insightDBConn, $SERVICETOTALBANDWIDTHIGNORESELF) or die(mysqli_error($insightDBConn));
			$row = mysqli_fetch_object($result);
			if ($row->DataRate == '')
				$row->DataRate = 0;
			return $row->DataRate;
		}

		function getServiceTotalBandwidth($invStatusID, $InventoryID) {
			global $insightDBConn;
			echo 'getServiceTotalBandwidth ';	
			$SERVICETOTALBANDWIDTH = "
				SELECT SUM(CASE WHEN DataRateUnit = 'Gbps' THEN DataRate * 1000000
				WHEN DataRateUnit = 'Mbps' THEN DataRate * 1000
				WHEN DataRateUnit = 'Kbps' THEN DataRate
				ELSE DataRate END ) AS DataRate
				FROM tblService WHERE InventoryID = $InventoryID
				AND ServiceStatusID='$invStatusID' 
				GROUP BY InventoryID
			";
			echo $SERVICETOTALBANDWIDTH . '<br>';
			$result = mysqli_query($insightDBConn, $SERVICETOTALBANDWIDTH) or die(mysqli_error($insightDBConn));
			$row = mysqli_fetch_object($result);
			if ($row->DataRate == '')
				$row->DataRate = 0;
			return $row->DataRate;
		}

		
		function changeServiceStatus($SAID,$SA_Status){
			global $insightDBConn;
			//Update service status 
			$SQL = "Update tblService set ServiceStatusID='$SA_Status', ReserveDate=NULL where ID='$SAID'";
			//echo "<BR>".$SQL;		
			if(!mysqli_query($insightDBConn, $SQL)){
				echo "<BR>Update tblService error - ".mysqli_error($insightDBConn);
				return 0;
			}else return 1;
		}
		
		function getSAbyServiceRef($_ServiceType,$_ServiceRefID,$_RFQ_commponentRef,$gettype,$inc_release){
			global $insightDBConn;
			/*
			$_ServiceType = 'CUSTOMER_SR';
			$_ServiceRefID = '62798';
			
			$_ServiceType = 'INVENTORY';
			$_ServiceRefID = '913147';
			*/
			
			if ( $gettype == "H" ){
				$_hdr = ["pp_type"=>"_ro_str_l_80_Pool / Plan", "planID"=>"_ro_str_l_0_Plan ID", "planName"=>"_ro_str_l_80_Plan Name", "Status"=>"_ro_str_l_80_Plan Status", "ServiceType"=>"_ro_str_l_100_Service Type", "ServiceRefID"=>"_ro_str_l_100_ServiceRefID", "RFQComponentID"=>"_ro_str_l_0_RFQComponentID", "ID"=>"_ro_str_l_80_SAID", "InventoryID"=>"_ro_str_l_200_Inventory ID", "RefID"=>"_ro_str_l_80_RefID", "ServiceStatusID"=>"_ro_str_l_100_ServiceStatusID", "ReserveDate"=>"_ro_str_l_100_ReserveDate", "DataRate"=>"_ro_str_l_100_DataRate", "DataRateUnit"=>"_ro_str_l_100_DataRateUnit", "ChannelNature"=>"_ro_str_l_100_ChannelNature", "Sequence"=>"_ro_str_l_100_Seq", "Sequence_X"=>"_ro_str_l_100_Seq X", "sncp_marker"=>"_ro_str_l_60_SNCP", "VLAN"=>"_ro_str_l_100_VLAN", "CreateBy"=>"_ro_str_l_100_CreateBy", "CreateDate"=>"_ro_str_l_300_CreateDate", "LastUpdateBy"=>"_ro_str_l_300_LastUpdateBy", "LastUpdateDate"=>"_ro_str_l_300_LastUpdateDate", "chn_cnt"=>"_ro_str_l_300_chn_cnt"];
				$rowdata = join(",",$_hdr);
			}else{
				$arr = [];
				$SA_Status = ($inc_release == "1")?"'ASSIGNED','RESERVED','CONFIRMED','RELEASED'":"'ASSIGNED','RESERVED','CONFIRMED'";
				$sql = "
					select  CONCAT(  
						IF (ISNULL(PlanID), '', PlanID), '-',   
						IF (ISNULL(ID), '', ID), '-',   
						IF (ISNULL(Seq), '', Seq)
					) AS json_id , sa_tmp.* from (
						SELECT '0' as PlanID,'Pool' as pp_type, '' planName, '' Status, 
							s1.Sequence Seq, '' as SeqX, '' as sncp_marker, 
							s1.ID,s1.InventoryID,s1.ServiceType,s1.ServiceRefID,s1.RFQComponentID,s1.RefID,
							s1.ServiceStatusID,s1.ReserveDate,s1.DataRate,s1.DataRateUnit,s1.ChannelNature,
							s1.Sequence,s1.VLAN,s1.CreateBy,s1.CreateDate,s1.LastUpdateBy,s1.LastUpdateDate, 
							count(ch.SAID) as chn_cnt
						FROM tblService s1 
						left join tblServiceXChannelNumber ch on s1.id = ch.said 
						WHERE s1.ServiceType = '$_ServiceType' and s1.ServiceRefID = '$_ServiceRefID' and s1.ServiceStatusID in ($SA_Status)
						group by s1.id 
						Union 
						SELECT h.ID as PlanID, 'Plan' as pp_type, h.Name as planName, h.Status, 
							d.Sequence Seq, d.Sequence_X SeqX, d.sncp_marker, 
							s2.ID,s2.InventoryID,s2.ServiceType,s2.ServiceRefID,s2.RFQComponentID,s2.RefID,
							s2.ServiceStatusID,s2.ReserveDate,s2.DataRate,s2.DataRateUnit,s2.ChannelNature,
							s2.Sequence,s2.VLAN,s2.CreateBy,s2.CreateDate,s2.LastUpdateBy,s2.LastUpdateDate, 
							count(chp.SAID) as chn_cnt
						FROM tblServicePlanHeader h 
						left join tblServicePlanDetails d on h.ID = d.PlanID 
						left join tblService s2 on d.SAID = s2.ID 
						left join tblServiceXChannelNumberPlan chp on chp.SAID = s2.ID and h.ID = chp.planid
						WHERE h.ServiceType = '$_ServiceType' and h.ServiceRefID = '$_ServiceRefID' and s2.ServiceStatusID in ($SA_Status) and 
							not h.Status in ('TRASH','HISTORY')
						group by h.id,s2.id
					) sa_tmp 
					order by PlanID, Seq
				";
				$rs = mysqli_query($insightDBConn, $sql);

				/* Method I - by fetch object 
					while($obj = mysql_fetch_object($rs)) {
						//$arr[] = $obj;
					}
				*/
				
				/* Method II - by fetch array 
					while($obj = mysql_fetch_array($rs,MYSQL_ASSOC)) {
						$arr[] = $obj;
					}
				*/
				
				/* 
					Method III - by fetch array 
					An array containing one row of data, or FALSE if there are no more rows
				
					while($obj = mysql_fetch_assoc($rs)) {
						$arr[] = $obj;
					}
					echo '{"SA":'.json_encode($arr).'}';
				*/
				
				/* 
					Method IV - by fetch row 
					An array containing one row of data, or FALSE if there are no more rows
				*/
			
				$number = mysqli_num_rows($rs);
				/*
				$row_header = "'$row->ID','$row->InventoryID','$row->ServiceType','$row->ServiceRefID','$row->RFQComponentID','$row->RefID',
						'$row->ServiceStatusID','$row->ReserveDate','$row->DataRate','$row->DataRateUnit','$row->ChannelNature',
						'$row->Sequence','$row->CreateBy','$row->CreateDate','$row->LastUpdateBy','$row->LastUpdateDate','$row->chn_cnt'";
				*/

				
				While ($row = mysqli_fetch_object($rs)) {
				
					$row_id = "'$row->json_id'";
					$_planid = $row->PlanID ?: '';
					$_planName = htmlspecialchars($row->planName, ENT_QUOTES);
					// change '$row->Sequence' to '$row->Seq'
					$row_set = "'$row->pp_type','$_planid','$_planName','$row->Status',
						'$row->ServiceType','$row->ServiceRefID','$row->RFQComponentID',
						'$row->ID','$row->InventoryID',
						'$row->RefID',
						'$row->ServiceStatusID','$row->ReserveDate','$row->DataRate','$row->DataRateUnit','$row->ChannelNature',
						'$row->Seq','$row->SeqX','$row->sncp_marker','$row->VLAN','$row->CreateBy','$row->CreateDate','$row->LastUpdateBy','$row->LastUpdateDate','$row->chn_cnt'";

					$arr[] = "{id : $row_id, data : [$row_set]}";
					
				}
				
				$rowdata = "{\"record_cou\":\"$number\", rows : [". join(",",$arr) ."]}";
				
			}
			return $rowdata;
		}
		
	}

