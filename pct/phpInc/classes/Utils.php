<?php

	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20180518
		=======================================================================================================
	*/

	class Utils {
		
		function patl($arr, $file = '') {
// * modified by Bun on 29 Oct 2018, environemnt values
			if (empty($file)) $file = '/src/myphplogs/debug.log';
#			if (empty($file)) $file = '/var/www/WebHynet/myphplogs/debug.log';
// * end modified
			$fh = fopen($file, 'a+') or die ("can't open file");

			$str = print_r($arr, true);
			if (is_array($arr)) {
				$str = "\r\n" .$str;
			}

			// MYSQL date time format
			fwrite($fh, date('Y-m-d H:i:s') . ' ' .$str ."\r\n");
			fclose($fh);
		}

		function patle($arr){
			error_log( print_r($arr, true));
		}
		
		function mysqlres($res) {
			global $insightDBConn;
			if(!$res) {
				$thiserror = mysqli_error($insightDBConn);
				
				// modified by Lung, use this
				Utils::patl($arr);
				//$this->patl($arr);
				//die("Database query failed: " . $thiserror ."\r\n");
			}
		}
		
	}

