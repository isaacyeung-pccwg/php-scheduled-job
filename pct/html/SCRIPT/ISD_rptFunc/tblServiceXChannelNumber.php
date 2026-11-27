<?php

/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20180518
		=======================================================================================================
	*/

/************************************************************
 *  Purpose		: tblServiceXChannelNumber
 *  Owner  		: Johnny Tam
 *  Create Date : 2013-01-24
 *  IT Request  : 16197
 ************************************************************/

class tblServiceXChannelNumber
{

	/*	Function	: checkSameChannelServiceAssignment - Check Channel with duplicate service assignment
			Input 	arg1: inventory id 
					arg2: service status id
					arg3, arg4, arg5: channel number (ex. 11-0-0, 12-0-0 
			Output : 0 (No same channel)
					>1 has same channel assigned
		*/

	function checkSameChannelServiceAssignment($InventoryID, $ServiceStatusID, $J, $K, $TS)
	{
		global $insightDBConn;
		//debug('checkSameChannelServiceAssignment : ' .$InventoryID . ' ' . $ServiceStatusID . ' ' . $J . ' ' . $K . ' ' . $TS);	
		$where_str = "
				(J_Count = '$J' and KLM_Count = '$K' and 64KTS_Count = '$TS') OR 
				(J_Count = '$J' and KLM_Count = '$K' and 64KTS_Count = '0') OR 
				(J_Count = '$J' and KLM_Count = '0' and 64KTS_Count = '0')
			";
		if ($TS == '0') $where_str .= " OR (J_Count = '$J' and KLM_Count = '$K' )";
		if ($K == '0') $where_str .= " OR (J_Count = '$J' )";

		$sql_str = "
				SELECT count(1) cnt 
				FROM tblService 
				WHERE 
					ServiceStatusID = '$ServiceStatusID' AND
					ID IN (
						SELECT SAID 
						FROM tblServiceXChannelNumber
						LEFT JOIN tblService ON tblService.ID = tblServiceXChannelNumber.SAID
						WHERE tblService.InventoryID = '$InventoryID' AND ( $where_str ) 
					)
				";
		/* debug('SELECT count(1) FROM tblService WHERE 
				ServiceStatusID = ' . $ServiceStatusID . ' AND
				ID IN (
					SELECT SAID FROM tblServiceXChannelNumber
						LEFT JOIN tblService ON tblService.ID = tblServiceXChannelNumber.SAID
					WHERE tblService.InventoryID = ' . $InventoryID . ' AND ( )'
				);
			*/
		$result = mysqli_query($insightDBConn, $sql_str);
		$row = mysqli_fetch_array($result, MYSQLI_ASSOC);
		return $row['cnt'];
	}

	/*
			SELECT distinct(SAID) as ID
			FROM tblServiceXChannelNumber
			LEFT JOIN tblService ON tblService.ID = tblServiceXChannelNumber.SAID
			WHERE tblService.InventoryID = '$InventoryID' and
			ServiceType='$ServiceType' and 
			ServiceRefID='$ServiceRefID' 
			$str 
			AND ( $where_str) 
		*/

	function splitChannelStringToArray($Channel_Number)
	{
		$result = [];
		$tmp_ChannelNumber_Ary = explode("/", $Channel_Number);
		if (sizeof($tmp_ChannelNumber_Ary) > 0) {
			for ($j = 0; $j < sizeof($tmp_ChannelNumber_Ary); $j++) {
				$tmp_ChannelCount_Ary = explode("-", $tmp_ChannelNumber_Ary[$j]);
				$result[] = $tmp_ChannelCount_Ary;
				/*
						$tmp_J=$tmp_ChannelCount_Ary[0];
						$tmp_K=$tmp_ChannelCount_Ary[1];
						$tmp_TS=$tmp_ChannelCount_Ary[2];
					*/
			}
		}
		return $result;
	}
	// Added by Josephine Fung 7-Mar-2014 BEGIN
	function getChannel($InventoryID, $J, $K_cnt, $TS_cnt)
	{
		global $insightDBConn;
		//echo "\ngetChannel " .$InventoryID . ' ' . $J . ' ' . $K_cnt . ' ' . $TS_cnt;	

		if ($K_cnt == '' || $K_cnt == null) $K = 0;
		else $K = $K_cnt;
		if ($TS_cnt == '' || $TS_cnt == null) $TS = 0;
		else $TS = $TS_cnt;

		/*
				$where_str =" (J_Count='".$J."' and KLM_Count='".$K."' and 64KTS_Count='".$TS.
				"') OR (J_Count='".$J."' and KLM_Count='".$K."' and 64KTS_Count='0') OR (J_Count='"
				.$J."' and KLM_Count='0' and 64KTS_Count='0') ";
			*/
		$where_str = " (J_Count = '$J' and KLM_Count = '$K' and 64KTS_Count = '$TS') OR ";
		$where_str .= "(J_Count = '$J' and KLM_Count = '$K' and 64KTS_Count = '0') OR ";
		$where_str .= "(J_Count = '$J' and KLM_Count = '0' and 64KTS_Count = '0') ";

		if ($TS == '0') $where_str .= " OR (J_Count = '$J' and KLM_Count = '$K' )";
		if ($K == '0') $where_str .= " OR (J_Count = '$J' )";

		$sql_str_in_list = "
				SELECT 
					b.SAID 
				FROM tblService a, tblServiceXChannelNumber b 
				WHERE 
					a.ID = b.SAID and a.servicestatusid in ('ASSIGNED', 'CONFIRMED', 'RESERVED') AND 
					a.InventoryID = '$InventoryID' AND ( $where_str )
			";

		$res_in_list = mysqli_query($insightDBConn, $sql_str_in_list);

		$array_in_list = [];
		while ($row_in_list = mysqli_fetch_object($res_in_list)) {
			$array_in_list[] = $row_in_list->SAID; // Inside while loop
		}

		$string_in_list = implode("','", $array_in_list);

		// avoid use sub query like this, it take 1 sec. and more, it it allocate 64 channel, it take over one min
		/*
				$sql_str = "
					select 
						x.id said, x.servicestatusid, count(x.id) total_count, concat(x.ServiceType,' - ',x.ServiceRefID) AS Service
					from tblService x
					where id in (
						SELECT 
							b.SAID 
						FROM tblService a, tblServiceXChannelNumber b
						WHERE 
							a.ID = b.SAID and a.servicestatusid in ('ASSIGNED', 'CONFIRMED', 'RESERVED') AND 
							a.InventoryID = '$InventoryID' AND ( $where_str )
					)
					group by x.id, x.servicestatusid
				";
			*/

		// take 0.0004 sec around
		$sql_str = "
				select 
					x.id said, x.servicestatusid, count(x.id) total_count, concat(x.ServiceType,' - ',x.ServiceRefID) AS Service
				from tblService x
				where id in (
					'$string_in_list'
				)
				group by x.id, x.servicestatusid
			";
		//echo "<br>\n".$sql_str;
		$res = mysqli_query($insightDBConn, $sql_str);
		return $res;
	}

	function checkUsedChannel($invID, $J, $K, $TS, $excludeSAID = -1)
	{
		$assignCnt = $reservedCnt = $avaiableCnt = $InUsedService = 0;
		$returnObjs = $this->getChannel($invID, $J, $K, $TS);
		//if (mysqli_num_rows($returnObjs) > 0) {
		while ($row = mysqli_fetch_object($returnObjs)) {
			//echo "\n". $row->servicestatusid ;
			if ($row->said !== $excludeSAID) {
				if ($row->servicestatusid == "ASSIGNED" || $row->servicestatusid == "CONFIRMED") $assignCnt++;
				elseif ($row->servicestatusid == "RESERVED") $reservedCnt++;
				$InUsedService = $row->Service;
			}
		}
		//} else $avaiableCnt++; 


		//$result = array ('ASSIGNED' => $assignCnt, 'RESERVED' => $reservedCnt, 'AVAILABLE' => $avaiableCnt);
		$result = [$assignCnt, $reservedCnt, $avaiableCnt, $InUsedService];
		//print_r ($result);
		return $result;
	}

	// Added by Josephine Fung 7-Mar-2014 END
	function getChannel_OTN($InventoryID, $ODU_lvl, $ODU_ID)
	{
		global $insightDBConn;
		$where_str = "$ODU_lvl = $ODU_ID";

		/*
				$sql_str = "
					select 
						x.id said, x.servicestatusid, count(x.id) total_count, concat(x.ServiceType,' - ',x.ServiceRefID) AS Service
					from tblService x
					where id in (
						SELECT 
							b.SAID 
						FROM tblService a, tblServiceXChannelNumber b
						WHERE 
							a.ID = b.SAID and a.servicestatusid in ('ASSIGNED', 'CONFIRMED', 'RESERVED') AND 
							a.InventoryID = '$InventoryID' AND ( $where_str )
					)
					group by x.id, x.servicestatusid
				";
			*/
		$sub_query = "
				SELECT 
					b.SAID 
				FROM tblService a, tblServiceXChannelNumber b
				WHERE 
					a.ID = b.SAID and a.servicestatusid in ('ASSIGNED', 'CONFIRMED', 'RESERVED') AND 
					a.InventoryID = '$InventoryID' AND ( $where_str )
			";
		$sub_res = mysqli_query($insightDBConn, $sub_query);
		$sub_array_in_list = [];
		while ($sub_row_in_list = mysqli_fetch_object($sub_res)) {
			$sub_array_in_list[] = $sub_row_in_list->SAID; // Inside while loop
		}
		$string_in_list = implode("','", $sub_array_in_list);


		$sql_str = "
				select 
					x.id said, x.servicestatusid, count(x.id) total_count, concat(x.ServiceType,' - ',x.ServiceRefID) AS Service
				from tblService x
				where id in (
					'$string_in_list'
				)
				group by x.id, x.servicestatusid
			";
		//echo "".$sql_str;
		$res = mysqli_query($insightDBConn, $sql_str);
		return $res;
	}

	function checkUsedChannel_OTN($invID, $ODU_lvl, $ODU_ID, $excludeSAID = -1)
	{
		$assignCnt = $reservedCnt = $avaiableCnt = $InUsedService = 0;
		$returnObjs = $this->getChannel_OTN($invID, $ODU_lvl, $ODU_ID);
		//if (mysqli_num_rows($returnObjs) > 0) {
		while ($row = mysqli_fetch_object($returnObjs)) {
			//echo "\n". $row->servicestatusid ;
			if ($row->said !== $excludeSAID) {
				if ($row->servicestatusid == "ASSIGNED" || $row->servicestatusid == "CONFIRMED") $assignCnt++;
				elseif ($row->servicestatusid == "RESERVED") $reservedCnt++;
				$InUsedService = $row->Service;
			}
		}
		//} else $avaiableCnt++; 


		//$result = array ('ASSIGNED' => $assignCnt, 'RESERVED' => $reservedCnt, 'AVAILABLE' => $avaiableCnt);
		$result = [$assignCnt, $reservedCnt, $avaiableCnt, $InUsedService];
		//print_r ($result);
		return $result;
	}

	function get_channel_info($pattern, $p2, $p3, $json_array)
	{
		global $insightDBConn;
		$channel_stru_str = "";
		if ($p2) {
			$inv_data = "
					Select 
						i.ID, i.ItemCat, i.ItemSubCat, i.Nomenclature, i.DataRateSDH, i.DataRateType, i.DataRate, i.DataRateUnit, 
						case 
							when i.DataRateSDH = 0 then 'Non-SDH' 
							when g1.FilterCode is null then 'SDH' 
							else g1.FilterCode 
						end SDH_OTN, g1.CodeValue InvBWT, g2.CodeValue DisplayType 
					from tblInventory i 
					left join tblGenericCode g1 on g1.CodeType = 'InvBWT' and g1.CodeValue = i.DataRateType and g1.ActiveFlag and i.DataRateSDH 
					left join tblGenericCode g2 on g2.CodeType = 'SDHDPType' and g2.CodeCat = g1.CodeValue and g2.ActiveFlag and i.DataRateSDH 
					where i.ID = $p2 limit 1
				";


			$res = mysqli_query($insightDBConn, $inv_data);
			$row = mysqli_fetch_object($res);

			if ($row->SDH_OTN == "OTN") {
			} else {
			}

			$the_DisplayType = $row->DisplayType;
			$the_inv_speed = $row->DataRate;
			$the_inv_speed_unit = $row->DataRateUnit;
			$channel_stru_array = $tmp_array = [];
			$key_field_list = [];

			if ($the_DisplayType) {
				$channel_frame = "
						Select 
							g1.CodeType, g1.CodeCat, g2.Description chn_name, g2.CodeCat chn_field, 
							cast(g1.CodeValue as UNSIGNED INTEGER) chn_ID, g1.Description chn_occupy, g2.Sequence display_seq, g3.CodeValue as chnl_cnt 
						from tblGenericCode g1 
						left join tblGenericCode g2 
						on g1.CodeCat = g2.CodeValue and g2.CodeType = 'OTNChannel' and g2.FilterCode = g1.CodeType and g1.ActiveFlag and g2.ActiveFlag 
						left join tblGenericCode g3 
						on g3.CodeType = 'CHNL_CNT' and g3.CodeCat = g1.CodeType and g3.ActiveFlag 
						where g1.CodeType = '$the_DisplayType' 
						order by g2.Sequence, cast(g1.CodeValue as UNSIGNED INTEGER)
					";

				$channel_stru = "
						select 
							chn_field, chn_name, max(chn_ID) max_chn_cnt, chn_occupy, 
							(chn_occupy * $the_inv_speed / chnl_cnt) as speed_per_channel, 
							'$the_inv_speed_unit' as speed_unit, chnl_cnt as max_chnl_cnt 
						from (
							$channel_frame 
						) tmp 
						group by chn_field 
						order by display_seq 
					";

				$res_01 = mysqli_query($insightDBConn, $channel_stru);

				$row_count = mysqli_num_rows($res_01);

				if ($row_count) {
					while ($row_01 = mysqli_fetch_object($res_01)) {
						$channel_stru_array[$row_01->chn_field]['max_chn'] = $row_01->max_chn_cnt;
						$channel_stru_array[$row_01->chn_field]['chn_occupy'] = $row_01->chn_occupy;
						$channel_stru_array[$row_01->chn_field]['speed_per_channel'] = $row_01->speed_per_channel;
						$channel_stru_array[$row_01->chn_field]['max_chnl_cnt'] = $row_01->max_chnl_cnt;
						$key_field_list[] = $row_01->chn_field;
						$tmp_array[] = "{
								\"_name\":\"$row_01->chn_field\",
								\"_alias\":\"$row_01->chn_name\",
								\"_max\":\"$row_01->max_chn_cnt\",
								\"_occupy\":\"$row_01->chn_occupy\",
								\"_speed_per_channel\":\"$row_01->speed_per_channel\",
								\"_speed_unit\":\"$row_01->speed_unit\",
								\"_max_chnl_cnt\":\"$row_01->max_chnl_cnt\"
							}";
					}
				}
			}

			if ($json_array == "_str") {
				$channel_stru_str = "\"chn_stru\":[" . implode(",", $tmp_array) . "]";
				$channel_stru_str .= ",";
				$channel_stru_str .= "\"inv_stru\":{";

				$channel_stru_str .= "\"key\":\"value\"";
				$channel_stru_str .= ",";
				$channel_stru_str .= "\"SDH_OTN\":\"" . $row->SDH_OTN . "\"";
				$channel_stru_str .= ",";
				$channel_stru_str .= "\"key_field_list\":\"" . implode(",", $key_field_list) . "\"";
				$channel_stru_str .= "";

				$channel_stru_str .= "}";
			} else {
				// "_arr"
				$channel_stru_str = $tmp_array;
			}

			/*
				
				*/
		}

		return $channel_stru_str;
	}

	function get_channel_info_by_said($said)
	{
		global $insightDBConn;
		$SA_return = "{}";

		if ($said) {

			$inv_data = "
					Select 
						s.InventoryID, 
						case 
							when i.DataRateSDH = 0 then 'Non-SDH' 
							when g1.FilterCode is null then 'SDH' 
							else g1.FilterCode 
						end SDH_OTN, 
						g1.CodeValue InvBWT, g2.CodeValue DisplayType 
					FROM tblService s 
					left join tblInventory i on i.ID = s.InventoryID
					left join tblGenericCode g1 on g1.CodeType = 'InvBWT' and g1.CodeValue = i.DataRateType and g1.ActiveFlag and i.DataRateSDH 
					left join tblGenericCode g2 on g2.CodeType = 'SDHDPType' and g2.CodeCat = g1.CodeValue and g2.ActiveFlag and i.DataRateSDH 
					where s.ID = $said limit 1
				";

			$res_01 = mysqli_query($insightDBConn, $inv_data);
			$row_count = mysqli_num_rows($res_01);
			//echo "$inv_data";
			if ($row_count) {
				$inv_row = mysqli_fetch_object($res_01);
				$inv_id = $inv_row->InventoryID;
				$inv_chn_format = $inv_row->SDH_OTN;
				if ($inv_chn_format == "OTN") {
					// 	[E][F][0][1][2][3][4]
					//$OTN_Stru = $this->get_channel_info("",$inv_id,"",'_arr');
					$channel_detail = $this->get_channel_info("", $inv_id, "", '_arr');
					$key_attribute = [];
					$odu_ch_array = [];
					foreach ($channel_detail as $value) {
						$arr_obj_ = json_decode($value, TRUE);
						$_name = $arr_obj_['_name'];
						$odu_ch_array[] = $_name;
						//echo "Value: $value[_max_chnl_cnt]";
						//$odu_item_array = array($arr_obj_[_name], $arr_obj_[_alias], $arr_obj_[chn_occupy], $arr_obj_[_speed_per_channel], $arr_obj_[_speed_unit] );
						//$key_attribute[$_name] = $odu_item_array;
						$key_attribute[$_name]['_name'] = $arr_obj_['_name'];
						$key_attribute[$_name]['_alias'] = $arr_obj_['_alias'];
						$key_attribute[$_name]['_chn_occupy'] = $arr_obj_['_occupy'];
						$key_attribute[$_name]['_speed_per_channel'] = $arr_obj_['_speed_per_channel'];
						$key_attribute[$_name]['_speed_unit'] = $arr_obj_['_speed_unit'];
						$key_attribute[$_name]['_chn_used'] = 0;
					}

					$sa_detail = "
							Select 
								s.ID, s.InventoryID, s.ServiceType, s.ServiceRefID, s.ServiceStatusID, s.DataRate, s.DataRateUnit, 
								c.* 
							FROM tblService s 
							left join tblServiceXChannelNumber c on c.SAID = s.ID 
							where s.ID = $said
						";
					//echo $sa_detail;
					$res_02 = mysqli_query($insightDBConn, $sa_detail);
					$row_count = mysqli_num_rows($res_02);

					if ($row_count) {
						while ($row_02 = mysqli_fetch_object($res_02)) {
							foreach ($odu_ch_array as $value) {
								$the_field = $row_02->$value;
								if ($the_field) {
									$key_attribute[$value]['_chn_used'] += 1;
								}
							}
						}
						//var_dump($key_attribute);
						$tot_chn_occupy = $tot_chn_speed = 0;
						foreach ($key_attribute as $key => $data) {
							//echo $key_attribute[$key][_name]." : ";
							//echo $key_attribute[$key][_chn_used]." x ";
							//echo $key_attribute[$key][_chn_occupy]."<br>";
							//echo $key_attribute[$key][_chn_used]." x ";
							//echo $key_attribute[$key][_speed_per_channel]."<br>";
							$chn_speed_unit = $key_attribute[$key]['_speed_unit'];
							$tot_chn_occupy += $key_attribute[$key]['_chn_used'] * $key_attribute[$key]['_chn_occupy'];
							$tot_chn_speed += $key_attribute[$key]['_chn_used'] * $key_attribute[$key]['_speed_per_channel'];
						}
						//echo "Tot_chn_occ : $tot_chn_occupy<br>";
						//echo "Tot_chn_speed : $tot_chn_speed $chn_speed_unit<br>";

						$odu_ch_string = implode(",", $odu_ch_array);
						// oduflex,odu0,odu1,odu2,odu2e,odu3,odu4
						$json = "{
								\"SAID\": $said,
								\"InventoryID\": $inv_id,
								\"tot_chn_occupy\": $tot_chn_occupy,
								\"tot_chn_speed\": $tot_chn_speed,
								\"odu_fields\": \"$odu_ch_string\",
								\"interest\": [
									\"interest1\",
									\"interest2\"
								]
							}";
						$SA_return = $json;
						//. implode(",",$key_attribute) . "]";
					}
				} else {
					// 	[J][KLM][TS]
				}
			}
		}

		return $SA_return;
	}

	function genJ_KLM_64KTS($pattern, $p2, $p3, $p4, $p5)
	{
		global $insightDBConn;
		//echo "start<br>";
		//'',$_type,$_iid,$_sid,$_planid
		$j_start = 1;

		$ts64_start = 0;
		$klm_start = $k_start = $l_start = $m_start = 0;

		$klm_max = 63;
		//$j_max = 64;
		$j_max = 128;
		$k_max = 3;
		$l_max = 7;
		$m_max = 3;
		$ts64_max = 32;

		$_J = [];
		$_JKLM = [];
		$_JKLMTS = [];
		$_srv_ref = [];
		$_chkd_item = [];

		//$whereCond = " and not b.ServiceStatusID in ( 'RELEASED' , 'UNASSIGNED' ) ";
		$whereCond = " and not s.ServiceStatusID in ('RELEASED','UNASSIGNED') ";
		//$whereCond = "";
		$main_SQL = "
				Select 
					'4C' as lbl_cap, SAID, 
					i.ID InventoryID, i.DataRateSDH, i.DataRateType, i.DataRate inv_DataRate, i.DataRateUnit inv_DataRateUnit, 
					s.ID, s.ServiceType, s.ServiceRefID, s.ServiceStatusID, s.DataRate srv_DataRate, s.DataRateUnit srv_DataRateUnit, 
					lpad(c.J_Count,3,'0') J_Count, lpad(c.KLM_Count,3,'0') KLM_Count, lpad(c.64KTS_Count,3,'0') TS_Count, 
					lpad(c.odu4,3,'0') ODU_4, lpad(c.odu3,3,'0') ODU_3, lpad(c.odu2,3,'0') ODU_2, lpad(c.odu2e,3,'0') ODU_2e, 
					lpad(c.odu1,3,'0') ODU_1, lpad(c.odu0,3,'0') ODU_0, lpad(c.oduflex,3,'0') ODU_f, 
					case 
						when s.ServiceType = 'INVENTORY' then concat('[INV-', s.ServiceRefID , '-' , s.ID, '] ' , i.InventoryCode )
						when s.ServiceType = 'CUSTOMER_SR' then concat('[SR-',LPAD(s.ServiceRefID, 6, '0') , '-' , s.ID, ']' )
						else 'a'
					end as ref_code, 
					case 
						when i.DataRateSDH = 0 then 'Non-SDH' 
						when g1.FilterCode is null then 'SDH' 
						else g1.FilterCode 
					end SDH_OTN, 
					g1.CodeValue DisplayType, 
					c.odu4, c.odu3, c.odu2, c.odu2e, c.odu1, c.odu0, c.oduflex 
				FROM 
					tblServiceXChannelNumber c 
				left join tblService s on c.SAID = s.ID 
				left join tblInventory i on i.ID = c.InventoryID 
				left join tblGenericCode g1 on g1.CodeType = 'SDHDPType' and CodeCat = i.DataRateType and g1.ActiveFlag 
			";

		if ($p3) {
			//echo "here";
			if ($p2 == "I") {
				$sql_str = $main_SQL . "
						WHERE c.InventoryID = '$p3' $whereCond 
						order by c.j_count, c.klm_count, c.64KTS_Count, 
						c.odu4, c.odu3, c.odu2e, c.odu2, c.odu1, c.odu0, c.oduflex
					";
			} else {
				$sql_str = $main_SQL . "
						WHERE c.SAID = '$p4' $whereCond 
						order by c.j_count, c.klm_count, c.64KTS_Count, 
						c.odu4, c.odu3, c.odu2e, c.odu2, c.odu1, c.odu0, c.oduflex
					";
			}
			//echo "$sql_str<br>";
			$ODU_chn_assign = [];
			//$ODU_data = array('ODU_4','ODU_3','ODU_2','ODU_2e','ODU_1','ODU_0','ODU_f');
			$OTN_ODU_4 = $OTN_ODU_3 = $OTN_ODU_2 = $OTN_ODU_2e = $OTN_ODU_1 = $OTN_ODU_0 = $OTN_ODU_f = [];
			$res = mysqli_query($insightDBConn, $sql_str);
			while ($row = mysqli_fetch_object($res)) {

				$the_j = (is_null($row->J_Count)) ? "000" : $row->J_Count;
				$the_klm = (is_null($row->KLM_Count)) ? "000" : $row->KLM_Count;
				$the_ts = (is_null($row->TS_Count)) ? "000" : $row->TS_Count;
				$chn_array_jkt3 = [$the_j, $the_klm, $the_ts];
				$chn_string_3 = implode("-", $chn_array_jkt3);

				$the_odu_4  = (is_null($row->ODU_4)) ? "000" : $row->ODU_4;
				$the_odu_3  = (is_null($row->ODU_3)) ? "000" : $row->ODU_3;
				$the_odu_2  = (is_null($row->ODU_2)) ? "000" : $row->ODU_2;
				$the_odu_2e = (is_null($row->ODU_2e)) ? "000" : $row->ODU_2e;
				$the_odu_1  = (is_null($row->ODU_1)) ? "000" : $row->ODU_1;
				$the_odu_0  = (is_null($row->ODU_0)) ? "000" : $row->ODU_0;
				$the_odu_f  = (is_null($row->ODU_f)) ? "000" : $row->ODU_f;
				$chn_array_odu7 = [$the_odu_4, $the_odu_3, $the_odu_2, $the_odu_2e, $the_odu_1, $the_odu_0, $the_odu_f];
				$chn_string_7 = implode("-", $chn_array_odu7);

				// echo "$chn_string_3<br>";
				$the_SDH_OTN = $row->SDH_OTN;

				//if ($chn_string_3 == "000-000-000"){
				if ($the_SDH_OTN == "OTN") {
					if (isset($field_map_array)) {
						//echo "bedug ";
					} else {
						$field_map_array = $this->get_mapping($row->DisplayType);

						$mapping_string = implode("\",\"", array_keys($field_map_array));

						//$ODU_data = array('odu4','odu3','odu2','odu2e','odu1','odu0','oduflex');
						$ODU_data = explode("\",\"", $mapping_string);
					}

					if ($chn_string_7 == "000-000-000") {
					} else {
						/*
							foreach($field_map_array as $key => $item){
								if (intval($row->$key) > 0){
									$the_chn = $row->$key;
									$ODU_chn_assign[$key] = 1;
									$the_s_status = trim($row->ServiceStatusID);
									// $OTN_{$value}[$the_chn] = $row->ref_code;
									$OTN_{$key}[] = "{id: '{$key}-{$the_chn}-{$the_s_status}',text: '$the_chn',item: [{id: '$key-$the_chn',text: '$row->ref_code ( $row->ServiceStatusID )'}]}";
								}
							}
							*/

						foreach ($ODU_data as $value) {
							if (isset($ODU_chn_assign[$value])) {
							} else {
								$ODU_chn_assign[$value] = 0;
							}

							if (intval($row->$value) > 0) {
								$the_chn = $row->$value;
								$ODU_chn_assign[$value] = 1;
								switch (trim($row->ServiceStatusID)) {
									case "ASSIGNED";
									case "CONFIRMED";
										$the_s_status = 'A';
										break;
									case "RESERVED";
										$the_s_status = 'R';
										break;
									default:
										$the_s_status = 'x';
										break;
								}

								// $OTN_{$value}[$the_chn] = $row->ref_code;
								//$OTN_{$value}[] = "{id: '{$value}-{$the_chn}-{$the_s_status}',text: '$the_chn',item: [{id: '$value-$the_chn',text: '$row->ref_code ( $row->ServiceStatusID )'}]}";
								//$OTN_{$value}[] = "
								//	{
								//			id: '{$value}',
								//			text: '$the_chn',
								//			item: [{
								//				id: '$value-$the_chn',
								//				text: '$row->ref_code ( $row->ServiceStatusID )'}]
								//}";
								$OTN_{
									$value}[] = "{
										id: '{$value}-{$the_chn}-{$the_s_status}',
										text: '[$the_chn] : $row->ref_code ( $row->ServiceStatusID )'
									}";
							} else {
								//$OTN_{$value}[] = "{id: '{$value}-{$the_chn}-{$the_s_status}',text: '$the_chn',item: []}";
							}
						}
					}
				} else {
					if (!array_key_exists($row->J_Count - $row->KLM_Count - $row->TS_Count, $_srv_ref)) {
						$_srv_ref["$row->J_Count-$row->KLM_Count-$row->TS_Count"] = $row->ref_code . " ( " . $row->ServiceStatusID . " )";
					} else {
						$_srv_ref["$row->J_Count-$row->KLM_Count-$row->TS_Count"] .= "\r\n" . $row->ref_code . " ( " . $row->ServiceStatusID . " )";
					}

					$r_J = $row->J_Count;
					$r_K = $row->KLM_Count;
					$r_T = $row->TS_Count;
					$r_SAID = $row->SAID;

					if ($r_SAID == $p4) {
						if ($r_K == "000" && $r_T == "000") {
							$the_item = $r_J . "-" . $r_K;
						} else {
							$the_item = $r_J . "-" . $r_K . "-" . $r_T;
						}
						if (!in_array($the_item, $_chkd_item)) {
							$_chkd_item[] = $the_item;
						}
					}
					if (!in_array($r_J, $_J)) {
						$_J[] = $r_J;
					}
					if (!in_array($r_J . "-" . $r_K, $_JKLM)) {
						$_JKLM[] = $r_J . "-" . $r_K;
					}
					if (!in_array($r_J . "-" . $r_K . "-" . $r_T, $_JKLMTS)) {
						$_JKLMTS[] = $r_J . "-" . $r_K . "-" . $r_T;
					}
				}
			}
		}

		$retu_str = "";
		$retu_str .= "item : [";
		//if (){};
		for ($n_j = $j_start; $n_j <= $j_max; $n_j++) {
			$_n_j = str_pad($n_j, 3, '0', STR_PAD_LEFT);
			if (in_array($_n_j, $_J)) {
				$retu_str .= "{id:'J$n_j' , " .
					"text:'J" . $n_j . "' , " .
					"item:[" .
					"";

				for ($n_k = $klm_start; $n_k <= $klm_max; $n_k++) {
					$_n_k = str_pad($n_k, 3, '0', STR_PAD_LEFT);
					if (in_array($_n_j . "-" . $_n_k, $_JKLM)) {
						$chk_item = $_n_j . "-" . $_n_k;
						$chk_flag = (in_array($chk_item, $_chkd_item)) ? "checked:'1', " : "";

						// when KLM equal to 0
						/*
							if ($n_k == 0){
								
								
								$retu_str.= "{
								id:'J$n_j-K$n_k' , ".
								$chk_flag .
								"text:'*"." ".$_srv_ref["$n_j-$n_k-0"].
								"' }";
								break;
							}
							*/

						if ($n_k) {
							$s_k0 = intval(($n_k - 1) / 21);
							$s_k = $s_k0 + 1;
							//$s_m = ($n_k % 3==0)?3:$n_k % 3;
							$s_m = (($n_k - 1) % 3) + 1;
							//$s_l = (($n_k - $s_m - ($s_k0*21)) / 3)+1;
							$s_l = ((($n_k - $s_m) % 21) / 3) + 1;
						} else {
							$s_k = $s_l = $s_m = "0";
						}
						$retu_str .= "{
								id:'J$n_j-K$n_k' , " .
							$chk_flag .
							"text:'$s_k-$s_l-$s_m' , " .
							"item:[";

						for ($n_t = $ts64_start; $n_t <= $ts64_max; $n_t++) {
							$_n_t = str_pad($n_t, 3, '0', STR_PAD_LEFT);
							if (in_array($_n_j . "-" . $_n_k . "-" . $_n_t, $_JKLMTS)) {
								$chk_item = $_n_j . "-" . $_n_k . "-" . $_n_t;
								$chk_flag = (in_array($chk_item, $_chkd_item)) ? "checked:'1', " : "";
								// when TS equal to 0
								if ($n_t == 0) {
									$retu_str .= "{
										id:'J$n_j-K$n_k-T$n_t' , " .
										$chk_flag .
										"text:'" . $_srv_ref["$_n_j-$_n_k-$_n_t"] .
										"' }";
									break;
								}

								//"![CDATA[<font color='#ff00ff'>Some <b>HTML</b></font>]]"
								$m_t = $n_t - 1;
								$retu_str .= "{id:'J$n_j-K$n_k-T" . ($n_t) . "' , " . $chk_flag .
									"text:'TS" . ($n_t - 1) . " " . $_srv_ref["$_n_j-$_n_k-$_n_t"] . "' " .
									"}";
								if ($n_t <> $ts64_max) $retu_str .= ", ";
							}
						}

						$retu_str .= "]}";
						if (!($n_k == $klm_max)) $retu_str .= ", ";
					}
				}

				$retu_str .= "]}";
				if ($n_j <> $j_max) $retu_str .= ", ";
			}
		}

		if (isset($ODU_data)) {
			reset($ODU_data);
			$ODU_count = 0;
			foreach ($ODU_data as $value) {

				if ($ODU_count >= 1) {
					$retu_str .= ", ";
				}

				if ($ODU_chn_assign[$value] == 1) {

					//$OTN_{$value}[$the_chn] = $row->ref_code;
					//$retu_array = array_merge($OTN_{$value}[ASSIGNED], $OTN_{$value}[RESERVED]);

					$retu_array = $OTN_{
						$value};
					asort($retu_array);
					if (count($retu_array)) {
						//$chn_data = implode($retu_array,",");
						$chn_data = implode(",", $retu_array);
						$retu_str .= "{id:'$value' , 
								text:'$field_map_array[$value]' , 
								item:[$chn_data
							";
						$retu_str .= "]}";
						$ODU_count += 1;
					}
				} else {
					$chn_data = "{id:'$value-0',text:'[*]'}";
					$retu_str .= "{id:'$value' , 
							text:'$field_map_array[$value]' , 
							item:[$chn_data
						";
					$retu_str .= "]}";
					$ODU_count += 1;
				}
			}
		}

		$retu_str .= "]";

		$retu_str = str_replace("}, ]", "}]", $retu_str);
		$retu_str = str_replace(", item:[]", ", item:[{id:0,text:'*'}]", $retu_str);

		return $retu_str;
	}

	function get_mapping($displaytype)
	{
		global $insightDBConn;
		$_retu_array = [];
		$_map_sql = "
				select 
					g2.CodeCat as field_name, g2.CodeValue field_alias, Description 
				from 
					tblGenericCode g2 
				where 
					g2.CodeType = 'OTNChannel' and g2.FilterCode = '$displaytype' and g2.ActiveFlag 
				order by g2.Sequence
			";
		$map_res = mysqli_query($insightDBConn, $_map_sql);
		while ($map_row = mysqli_fetch_object($map_res)) {
			$_field_alias = trim($map_row->field_alias);
			$_field_name = trim($map_row->field_name);
			$_field_Description = trim($map_row->Description);
			//$_retu_array[$_field_alias] = $_field_name;
			$_retu_array[$_field_name] = $_field_Description;
		}

		return $_retu_array;
	}
	// Added by Lung 29-Jul-2014 END

	function get_Channel_list()
	{
		global $insightDBConn;
		$_retu_array = [];
		$query = mysqli_query($insightDBConn, "
				Select Sequence, CodeCat, CodeValue, Description 
				from tblGenericCode 
				where CodeType = 'SDHDisplay' and ActiveFlag = '1' 
				union 
				Select Sequence, CodeCat, CodeValue, Description 
				from tblGenericCode 
				where CodeType = 'SDH_DP_128' and ActiveFlag = '1' 
				order by CodeCat, Sequence
			");
		while ($value = mysqli_fetch_object($query)) {
			$_retu_array[$value->CodeCat][$value->Sequence] = $value->Description;
		}

		return $_retu_array;
	}
	// Added by Lung 05-Sep-2018

	// missing function, rewrite by Lung, ref function conv2str()
	function getServiceChannelDisplay($chn_type, $chn_val)
	{
		$display_name = "";
		switch ($chn_type) {
			case "J":
				$display_name .= "J" . $chn_val;
				break;
			case "KLM":
				if ($chn_val > 0) {
					$_k_val = $chn_val - 1;

					$d_k1 = intval($_k_val / 21) + 1;
					$d_k2 = intval(($_k_val % 21) / 3) + 1;
					$d_k3 = (($_k_val % 21) % 3) + 1;
					$retu_str = $d_k1 . "-" . $d_k2 . "-" . $d_k3;
					$display_name .= "K" . $retu_str;
				}

				break;
			case "64KTS":
				if ($chn_val == 0) {
				} else {
					$t_str = ($chn_val - 1);
					$display_name .= "T" . $t_str;
				}

				break;
			default:

				break;
		}
		return $display_name;
	}
}
