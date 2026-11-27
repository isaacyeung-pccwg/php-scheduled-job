<?php
$DB_APREPORT_HOST = "sit-indb-r1.bss.pccwglobal.com";
$DB_APREPORT_USERNAME = "devphp7pctreport";
$DB_APREPORT_PASSWORD = "Z6RLX3Lr4sV7DF8K_3";
$DB_APREPORT_SCHEMA = "APReportTemp";

$APReportDBLink = mysqli_connect($DB_APREPORT_HOST, $DB_APREPORT_USERNAME, $DB_APREPORT_PASSWORD, $DB_APREPORT_SCHEMA) or die("Cannot connect to MySQL server (AP).");

