<?php

/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================

Pre-SIT URL
https://dev-ninha1-hht5.it.pccwglobal.com/nis7-dev/isdReports/php-script/ISD/html/SCRIPT/ISD2PFMS/PFMS_Usage_list.php

 */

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

function getSummary($sql_str, $filename)
{
    global $insightDBConn;
    $datetstr = date('l dS \of F Y H:i:s');
    //content
    $result = mysqli_query($insightDBConn, $sql_str);
    if (!$result) {
        die('SELECT REPORT TABLE: ' . mysqli_error($insightDBConn));
    } else {
        // echo "REPORT GENERATED " . mysqli_affected_rows() . " ROWS<br>";
    }
    $line_cou = mysqli_num_rows($result);

    if ($line_cou > 0) {
        $sfile = fopen($filename, "w");
        if ($sfile == null) {
            echo "File not found :" . $filename . "<BR>";
        } else {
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
            fputs($sfile, "$column_header" . "\n");
            // echoLogfile($column_header, $filename);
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
                fputs($sfile, $temp . "\n");
            } while ($row = mysqli_fetch_object($result));
            fputs($sfile, "\n");
            // $datetstr = date('l dS \of F Y H:i:s');
            // echoLogfile("End " . $datetstr, $filename);
            // echoLogfile("=====================================================", $filename);
            fclose($sfile);
			
//			echo "filename :-".$filename. "<br>";
//			$samplecheck = report_center_path."/files/checkresult.csv";
//			copy($filename, $samplecheck);
        }
	}	else {
			$sfile = fopen($filename, "w");
			fputs($sfile, "No record attaced\n");
			fclose($sfile);
	}	
}
