<?php
        /*
                =======================================================================================================
                php 7 upgrade project
                Modified by Lung 20200304
                =======================================================================================================
                read/write/create/drop on ISDReportTemp
        */
        // xxx $insightDBConn = mysqli_connect(“indevdb1”,“devdcphp7isdrpt”,“n5yRMJRaKTQBLjTx”,true) or die(“Cannot connect to mySQL server (ISD Report local).“);		
        // xxx $insightDBConn = mysqli_connect(“192.168.83.150”,“uatphp7isdrptmdb”,“Zw5ySZTLd5ptmVgm”,“Insight_20101202") or die(“Cannot connect to mySQL server (ISD Report_02 local).“);
		///$insightDBConn = mysqli_connect("indevdb1","devphp7isdreport","yKgha8ENChXwrwLm","WebHynet") or die("Cannot connect to mySQL server (ISD Report_02 local).");
		
		// SIT
		$insightDBConn = mysqli_connect("192.168.79.51","devdcphp7isdrpt","n5yRMJRaKTQBLjTx","WebHynet") or die("Cannot connect to mySQL server (ISD Report_02 local).");
	//mysqli_select_db(“WebHynet”, $insightDBConn);
