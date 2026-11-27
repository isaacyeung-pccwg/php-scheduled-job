<?php
/************************************************************
 *  Purpose		: Generate Report
 *  Owner  		: 
 *  Create Date : 2015-08-06
 *  IT Request  : 
 ************************************************************/

function echoLogfile($Content, $tFileName)
{
	if ($tfile = fopen($tFileName, "a")) {
		fputs($tfile, $Content . "\n");
	}
}
	
function getSummary($sql_str, $filename) {
	echo "Enter get Summary... \n";
	$datetstr = date('l dS \of F Y H:i:s');
	global $ECReportDBLink;
	$sfile = fopen($filename, "w");
	if ($sfile == null)
		echo "File not found :" . $filename . "<BR>";
	// fputs($sfile, "Start " . $datetstr . "\n");
	

	// echo("=====================================================", $filename);
	
	// echoLogfile("", $filename);
		
	//content
	echo "Start getting Temp table data...\n";
	$result = mysqli_query($ECReportDBLink, $sql_str);
	echo "Done result getting...\n";
	if (!$result) {
		die('SELECT REPORT TABLE: ' . mysqli_error($ECReportDBLink));
	} else {
		// echo "REPORT GENERATED " . mysql_affected_rows() . " ROWS<br>";
	}
	
	$row = mysqli_fetch_object($result);
	//column header
	$column_header = '"';
	
	$r = get_object_vars($row);
	$i = 0;
	$array_str = [];
	foreach ($r as $key => $value) {
		$array_str[] = $key;
		// echo "$key === $value";
		if ($i == 0) {
			$column_header = $column_header . $key;
		} else {
			$column_header = $column_header . '","' . $key;
		}
		$i++;
	}
	$column_header .= '"';
	fputs($sfile, "$column_header"."\n");
	// echoLogfile($column_header, $filename);

	echo "Complete fetch table size of rows: ".sizeof($array_str)."\n";
	do {
		$r = get_object_vars($row);
		$temp = '"';
		for ($i = 0; $i < sizeof($array_str); $i++) {
			$cell = str_replace("\"", "\"\"", $r["$array_str[$i]"] ?? "");
			if ($i == 0) {
				$temp = $temp . $cell;
			} else {
				$temp = $temp . '","' . $cell;
			}
		}	
		$temp = $temp . '"';
		
		fputs($sfile, $temp."\n");
	} while ($row = mysqli_fetch_object($result));

	fputs($sfile, "\n");
	
	// $datetstr = date('l dS \of F Y H:i:s');
	// echoLogfile("End " . $datetstr, $filename);
	// echoLogfile("=====================================================", $filename);
	fclose($sfile);
	echo "Complete ecreport generate\n";
}
		
