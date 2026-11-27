<?php

	/* 
	=======================================================================================================
	php 7 upgrade project
	Modified by Lung 20180518
	Modified by Jasmine 20190122 use $this->db_local to indicate db link instead of using $insightDBConn directly
	=======================================================================================================
	*/

	class UOM extends Base{
		function get_uom(){
			$res_arr = array();
			$SQL = "SELECT * FROM tblGenericCode WHERE codetype = 'costUOM' AND ActiveFlag = 1";
			$res = mysqli_query($this->db_local, $SQL);
			while ($row = mysqli_fetch_object($res)) {
				$res_arr[] = $row;
			}
			return $res_arr;
		}

		function get_uom_by_db_codeval($codevalue){
			if (empty ($codevalue)) return NULL;

			$SQL = "SELECT * FROM tblGenericCode WHERE codetype = 'costUOM' AND ActiveFlag = 1 AND CodeValue = '{$codevalue}'";
			$res = mysqli_query($this->db_local, $SQL);
			$row = mysqli_fetch_object($res);
			return $row;
		}

		function get_uom_by_codeval($uom, $append = ''){
			if (empty($uom)) return false;

			$res = 'Month';

			$SQL = "SELECT * FROM tblGenericCode WHERE codetype = 'costUOM' AND ActiveFlag = 1 AND CodeValue = '{$uom}'";
			$res = mysqli_query($this->db_local, $SQL);
			Utils::mysqlres($res);

			$row = mysqli_fetch_object($res);
			$desc = $row->Description;

			if ($uom == 'DD') {
				if ($append == 'ly') {
					$desc = 'Daily';
					$append = '';
				} else {
					$desc = 'Day';

				}

			}

			if ($uom == 'MM') {
				if ($append == 'ly') {
					$desc = 'Monthly';
					$append = '';
				}   else  {
					$desc = 'Month';

				}
			}

			if ($uom == 'HH') {
				if ($append == 'ly') {
					$desc = 'Hourly';
					$append = '';
				} else {
					$desc = 'Hour';

				}
			}


			// if ($uom == 'DD'){
			//     if ($append == 'ly') {
			//         $res = 'Daily';
			//         $append = '';
			//     }
			//     else {
			//         $res = 'Day';
			//     }
			// }
			// else if ($uom == 'HH'){
			//     $res = 'Hour';
			// }
			// return $res . $append;


			return $desc . $append;
		}





		function convert_to_month($unit, $uom){
			if ($uom == 'MM'){

			}else if ($uom == 'DD'){
			//$unit = 
			}else if ($uom == 'HH'){

			}
			return $unit;
		}

		//function mysqlres ($res, $file_out = 'forecast_cronjob.out') {
		//    if(!$res) {
		//        $thiserror = mysqli_error();
		//        outErrorToFile($file_out, 'MYSQL ERROR:  '. $thiserror . "\r\n") ;
		//        //die("Database query failed: " . $thiserror ."\r\n");
		//    }
		//}

	}
?>
