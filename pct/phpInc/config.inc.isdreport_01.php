<?php
        /*
                =======================================================================================================
                php 7 upgrade project
                Modified by Lung 20200304
                =======================================================================================================
                read access on WebHynet
        */
		// UAT
        //$insightDBConn = mysqli_connect("indevdb1","devdcphp7isd","MbfpGaXdp2bEGMxM","WebHynet") or die("Cannot connect to mySQL server (ISD Report_01 local).");
		
		// SIT
		$insightDBConn = mysqli_connect("192.168.79.51","devdcphp7isd","MbfpGaXdp2bEGMxM","WebHynet") or die("Cannot connect to mySQL server (ISD Report_01 local).");
        
