<?php
/* 
        =======================================================================================================
        php 7 upgrade project
        Modified by Lung 20210118
        =======================================================================================================
    */
/*
        $lf = "\r\n";
        Echo "1./ ". $_SERVER["DOCUMENT_ROOT"];echo "$lf";
        Echo "2./ ". __DIR__;echo "$lf";
        Echo "3./ ". realpath(__DIR__);echo "$lf";
        Echo "4./ ". realpath(__DIR__ . "/../");echo "$lf";
        Echo "5./ ". realpath(__DIR__ . "/../../../");echo "$lf";
        Echo "$lf$lf$lf$lf";
        $www_version = 0;
        if ($www_version){
            //define("htdocs_root", $_SERVER["DOCUMENT_ROOT"] , true);
            //define("script_root", $_SERVER["DOCUMENT_ROOT"] . "/isdReports/SCRIPT/" , true);
            //define("phpInc_root", $_SERVER["DOCUMENT_ROOT"] . "/isdCommon/config/" , true);
        }else{
            //define("htdocs_root", "/php-script/ISD/html/" , true);
            //define("script_root", "/php-script/ISD/html/SCRIPT/" , true);
            //define("phpInc_root", "/php-script/ISD/phpInc/" , true);
        }
    */
//$report_center_path = realpath(__DIR__ . "/../../ReportCenter");
$webhynet_email = "insight@pccwglobal.com";
$webhynet_email_dev = "developers@pccwglobal.com";
$webhynet_email_noreply = "insight-noreply@pccwglobal.com";
define("webhynet_email", $webhynet_email);
define("webhynet_email_dev", $webhynet_email_dev);
define("webhynet_email_noreply", $webhynet_email_noreply);
define("script_root", realpath(__DIR__ . "/../"));
define("phpInc_root", realpath(__DIR__ . "/../../../") . "/phpInc/");
define("script_file", __FILE__);
define("isd_rpt_common", script_root . "/ISD_rptFunc/");
define("report_center_path", realpath(__DIR__ . "/../../ReportCenter"));
define("insight_lib_path", phpInc_root . "Lib/");
// Define the default tinezone used by the date functions; e.g.: Asia/Hong_Kong
date_default_timezone_set("Asia/Hong_Kong");
/*
        if (date_default_timezone_get()) {
            echo "date_default_timezone_set: " . date_default_timezone_get() . "<br />";
        }
        $script_tz = date_default_timezone_get();
        $ini_tz = ini_get("date.timezone");
        if (strcmp($script_tz, $ini_tz)){
            echo "Script timezone differs from ini-set timezone : ";
            echo "$script_tz vs $ini_tz<br>";
        } else {
            echo "Script timezone and ini-set timezone match : ";
            echo "$script_tz<br>";
        }
    */
function create_tmp_folder($base_name)
{
    $folder_name = basename(dirname($base_name));
    //echo "$folder_name";
    $tmp_log_path = "/tmp/SCRIPT_LOG/$folder_name/Log";
    //echo "$tmp_log_path";
    //$report_center_path = realpath(__DIR__ . "/../../ReportCenter");
    $out_str = "Create folder $tmp_log_path";
    upd_msg_body($out_str);
    if (!file_exists($tmp_log_path)) {
        if (!mkdir($tmp_log_path, 0777, true)) {
            $out_str = "Failed to create folders...";
        } else {
            $out_str = "$tmp_log_path created";
        }
    } else {
        $out_str = "$tmp_log_path already exist";
    }
    upd_msg_body($out_str);
    return $tmp_log_path;
}
function upd_msg_body($echo_str)
{
    global $msg_body, $msg_body_array;
    //$msg_body .= wordwrap($echo_str, 70, "\r\n");
    $msg_body_array[] = wordwrap($echo_str, 70, "\r\n") . "\r\n";
    return;
}
function isProduction()
{
    $is_prod_env = 0;
    $ini_file = phpInc_root . "/config.ini";
    if (file_exists($ini_file)) {
        //$ini_array = parse_ini_file($ini_file, true );
        $ini_array = parse_ini_string(file_get_contents($ini_file), true, INI_SCANNER_RAW);
        if (isset($ini_array['STRINGS']['environment'])) {
            $the_value = $ini_array['STRINGS']['environment'];
            if ($the_value == "PRODUCTION") {
                //echo "the_value == PRODUCTION";
                $is_prod_env = 1;
            } else {
                //echo "the_value <> PRODUCTION";
            }
        } else {
            //echo "value not set";
        }
    } else {
        //echo "File not found";
    }
    return $is_prod_env;
}
function unlink_existing_file($the_file_name)
{
    $unlink_sts = 0;
    if (file_exists($the_file_name)) {
        //echo "The file $filename exists";
        if (!unlink($the_file_name)) {
            echo ("Error deleting $the_file_name");
        } else {
            echo ("$the_file_name deleted");
            $unlink_sts = 1;
        }
        echo "<br>";
    } else {
        //echo "The file $filename does not exist";
        $unlink_sts = 1;
    }
    return $unlink_sts;
}
function close_connection()
{
    global $insightDBConn;
    global $insightDBConn_01, $insightDBConn_02;
    echo "Trying to Close Connections...\r\n";
    if (is_object($insightDBConn_02)) {
        mysqli_close($insightDBConn_02);
        $insightDBConn_02 = null;
        echo "Connection II Closed\r\n";
    }
    if (is_object($insightDBConn_01)) {
        mysqli_close($insightDBConn_01);
        $insightDBConn_01 = null;
        echo "Connection I Closed\r\n";
    }
    if (is_object($insightDBConn)) {
        // mysqli_close($insightDBConn);
        $insightDBConn = null;
        echo "Connection Closed\r\n";
    }
    return;
}