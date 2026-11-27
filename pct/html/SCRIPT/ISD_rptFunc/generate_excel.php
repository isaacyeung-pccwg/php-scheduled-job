<?php

	/* 
			=======================================================================================================
			php 7 upgrade project
			Modified by Lung 20200305
			=======================================================================================================
			
		*/

	/*
			***********************************************************
			*  Purpose		: Port Utilization Report
			*  Owner  		: Johnny Tam
			*  Create Date : 2012-09-26
			*  IT Request  : 
			***********************************************************
		*/

	function generate_excel($array2excel, $hearer_array, $xls_sheet_description, $xls_name_pattern)
	{
		global $msg_body, $msg_body_array;
		global $tmp_log_path;
		global $workbook;
		$result_flag = [];
		//$out2xls_array = Send_2_Array('TIP');

		$out2xls_array = $array2excel;


		$hdrArray1 = $hearer_array;
		$web_view = 0;
		$current_tm = time();

		require_once(insight_lib_path . 'writeexcel2/Writer.php');

		$xls_file_name = "$tmp_log_path/$xls_name_pattern" . date("Y-m-d", $current_tm) . ".xls";
		$result_flag['name'] = $xls_file_name;
		$export2excel = 0;

		$mask = "$tmp_log_path/$xls_name_pattern*.xls";
		foreach (glob($mask) as $filename) {
			unlink($filename);
			$out_str = "The file $filename deleted";
			upd_msg_body($out_str);
		}

		if (file_exists($xls_file_name)) {
			//echo "The file $filename exists";
			if (!unlink($xls_file_name)) {
				$out_str = "Fail to delete file $xls_file_name";
				$result_flag['housekeep'] = "FAIL";
			} else {
				$out_str = "$xls_file_name deleted";
				$export2excel = 1;
			}
			upd_msg_body($out_str);
			//echo "<br>";
		} else {
			//echo "The file $filename does not exist<br>";
			$export2excel = 1;
			$result_flag['housekeep'] = "SUCCESS";
		}

		if ($export2excel == 1) {

			//======================================================================================================
			//Creating a workbook
			//======================================================================================================
			if ($web_view) {
				//HeaderingExcel('UR_' . date("y-m-d", $current_tm) . '.xls');
				//$workbook = new Spreadsheet_Excel_Writer_Workbook("-");
				$myBook = new Spreadsheet_Excel_Writer();
				$myBook->send("web_view.xls");
			} else {
				$myBook = new Spreadsheet_Excel_Writer_Workbook($xls_file_name);
				//$workbook = new Spreadsheet_Excel_Writer_Workbook("textexcel.xls");
			}
			//======================================================================================================


			$workbook = $myBook;

			if (is_object($workbook)) {


				// reset pointer, start again on step one
				reset($out2xls_array);
				add_array2sheet($xls_sheet_description, $out2xls_array, $hdrArray1);


				$file_close = $workbook->close();

				//header("Content-Type: text/html");
				//flush();
				if ($file_close === true) {
					$out_str = 'Spreadsheet successfully saved!';
					$result_flag['status'] = "SUCCESS";
				} else {
					$out_str = 'ERROR: Could not save spreadsheet.';
					$result_flag['status'] = "FAIL2";
				}
			} else {
				$out_str = "Please create a object named as $workbook first";
				$result_flag['status'] = "FAIL";
			}
			upd_msg_body($out_str);
		} else {
			$out_str = "The file $filename already exist and it can\'t deleted";
			upd_msg_body($out_str);
			$result_flag['status'] = "FAIL3";
		}

		return $result_flag;
	}

	function add_array2sheet($sh_name, $data_array, $hdr_array)
	{
		global $insightDBConn;
		global $workbook;
		global $format_thead1;
		global $format_odd, $format_even;
		$row = 0;
		//======================================================================================================
		// Creating the first worksheet
		// the optional name of the worksheet. Can not be longer than 31 characters.
		//======================================================================================================
		if (strlen($sh_name) > 31) {
			$sh_name = substr($sh_name, 0, 31);
		}
		//$worksheet1 = &$workbook->addWorksheet($sh_name);
		$worksheet1 = $workbook->addWorksheet($sh_name);
		//======================================================================================================

		// ## column weight
		/*
			$worksheet1->setColumn(0, 0, 18);
			
			$worksheet1->setColumn(1, 1, 60);
			$worksheet1->setColumn(2, 2, 40);
			$worksheet1->setColumn(3, 5, 18);

			$worksheet1->setColumn(6, 8, 60);
			$worksheet1->setColumn(9, 10, 80);
			$worksheet1->setColumn(11, 14, 20);
			*/

		$worksheet1->writeRow($row, 0, $hdr_array, $format_thead1);

		///$row++;

		/**/
		$my_key = 0;
		foreach ($data_array as $key => $value) {

			$my_key += 1;
			$row_array = $value;
			//echo $my_key."<br>";
			if ($my_key % 2 == 0) {
				$the_format = $format_even;
			} else {
				$the_format = $format_odd;
			}

			//print_r($value);
			$worksheet1->setInputEncoding('utf-8');
			$worksheet1->writeRow($my_key, 0, $row_array, $the_format);
			//echo "<br>";
		}
	}


	function echoLogfile($Content, $tFileName)
	{
		if ($tfile = fopen($tFileName, "a")) {
			fputs($tfile, $Content . "\n");
		}
		return;
	}

	function getSummary($sql_str, $filename, $array_str, $array_header_str)
	{
		global $insightDBConn;
		global $msg_body, $msg_body_array;
		$datetstr = date('l dS \of F Y H:i:s');

		$sfile = fopen($filename, "w");
		if ($sfile == null)
			echo "File not found :" . $filename . "<BR>";
		fputs($sfile, "Start " . $datetstr . "\n");
		fclose($sfile);

		echoLogfile("=====================================================", $filename);

		echoLogfile("", $filename);

		//column header
		$column_header = '';
		for ($i = 0; $i < count($array_header_str); $i++) {
			if ($i == 0) {
				$column_header = $array_header_str[$i];
			} else {
				$column_header = $column_header . ', ' . $array_header_str[$i];
			}
		}
		echoLogfile($column_header, $filename);

		//content
		$result = mysqli_query($insightDBConn, $sql_str);

		if (!$result) {
			//die('SELECT REPORT TABLE: ' . mysqli_error($insightDBConn));
			$out_str = "SELECT REPORT TABLE: " . mysqli_error($insightDBConn);
		} else {
			$out_str =  "REPORT GENERATED " . mysqli_affected_rows($insightDBConn) . " ROWS";
		}
		upd_msg_body($out_str);

		// declare $temp variable 20201028
		$temp = "";
		while ($row = mysqli_fetch_object($result)) {
			$test = get_object_vars($row);
			for ($i = 0; $i < sizeof($array_str); $i++) {
				if ($i == 0) {
					$temp = $test[$array_str[$i]];
				} else {
					$temp = $temp . ', ' . $test[$array_str[$i]];
				}
			}

			echoLogfile($temp, $filename);
		}

		echoLogfile("", $filename);

		$datetstr = date('l dS \of F Y H:i:s');
		echoLogfile("End " . $datetstr, $filename);
		echoLogfile("=====================================================", $filename);

		$out_str = "$filename create successfully";
		upd_msg_body($out_str);
		return;
	}

	function generate_xlsx($array2excel, $hearer_array, $xls_sheet_description, $xls_name_pattern)
	{
		global $msg_body, $msg_body_array;
		global $tmp_log_path;
		global $workbook;
		$result_flag = [];
		//$out2xls_array = Send_2_Array('TIP');

		$out2xls_array = $array2excel;


		$hdrArray1 = $hearer_array;
		$web_view = 0;
		$current_tm = time();

		require_once isd_rpt_common . "SimpleXLSXGen.php";

		$xlsx_file_name = "$tmp_log_path/$xls_name_pattern" . date("Y-m-d", $current_tm) . ".xlsx";
		$result_flag['name'] = $xlsx_file_name;
		$export2excel = 0;

		$mask = "$tmp_log_path/$xls_name_pattern*.xlsx";
		foreach (glob($mask) as $filename) {
			unlink($filename);
			$out_str = "The file $filename deleted";
			upd_msg_body($out_str);
		}

		if (file_exists($xlsx_file_name)) {
			//echo "The file $filename exists";
			if (!unlink($xlsx_file_name)) {
				$out_str = "Fail to delete file $xlsx_file_name";
				$result_flag['housekeep'] = "FAIL";
			} else {
				$out_str = "$xlsx_file_name deleted";
				$export2excel = 1;
			}
			upd_msg_body($out_str);
			//echo "<br>";
		} else {
			//echo "The file $filename does not exist<br>";
			$export2excel = 1;
			$result_flag['housekeep'] = "SUCCESS";
		}

		if ($export2excel == 1) {

			//======================================================================================================
			//Creating a workbook
			//======================================================================================================
			$workbook = new SimpleXLSXGen();
			//======================================================================================================

			if (is_object($workbook)) {

				// reset pointer, start again on step one
				$sheet_data = [];
				array_push($sheet_data, $hdrArray1);
				foreach ($out2xls_array as $v) {
					$the_row = $v;
					array_push($sheet_data, $the_row);
				}
				$workbook->addSheet($sheet_data, 'Allocated Capacity Report');
				unset($sheet_data);
				unset($hdrArray1);
				unset($out2xls_array);

				$workbook->saveAs($xlsx_file_name);
				$file_close = true;
				if ($file_close === true) {
					$out_str = 'Spreadsheet successfully saved!';
					$result_flag['status'] = "SUCCESS";
				} else {
					$out_str = 'ERROR: Could not save spreadsheet.';
					$result_flag['status'] = "FAIL2";
				}
			} else {
				$out_str = "Please create a object named as $workbook first";
				$result_flag['status'] = "FAIL";
			}
			upd_msg_body($out_str);
		} else {
			$out_str = "The file $xlsx_file_name already exist and it can\'t deleted";
			upd_msg_body($out_str);
			$result_flag['status'] = "FAIL3";
		}

		return $result_flag;
	}

