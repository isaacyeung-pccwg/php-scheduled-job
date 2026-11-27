<?php

	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20200310
		=======================================================================================================
		
		
	*/
	
	
	function _sendEmail($recipient, $subject, $message, $cc=null, $files=null){
		
		global $debug;
		/*
			$recipient = array();
			$subject = "";
			$message = "";
			$cc = array();
			$files = array();
		*/
		
		$str_recipient = $str_cc = $str_files = "";
		
		if (isset($recipient)){
			if (is_array($recipient)){
				$str_recipient = implode(", ",$recipient);
				$recipient2 = $recipient;
			}else{
				$recipient2[] = $recipient;
			}
		}else{
			$recipient2 = [];
		}
		
		if (isset($cc)){
			if (is_array($cc)){
				$str_cc = implode(", ",$cc);
				$cc2 = $cc;
			}else{
				$cc2[] = $cc;
			}
		}else{
			$cc2 = [];
		}
		
		if (isset($files)){
			if (is_array($files)){
				$str_files = implode("/",$files);
				$attns = $files;
			}else{
				$str_files = $files;
				$attns[] = $files;
			}
		}else{
			$attns = [];
		}
		
		//if (!$recipient) return 0;
		if (is_array($recipient2)){
			if (count($recipient2) > 0){
				$to_title = get_title($recipient2);
				
				if ($debug){
					echo "<br>_sendEmail( $str_recipient , $subject , $message , $str_cc , $str_files )<br>";
				}
				
				$is_Production = isProduction();
				
				if ( $is_Production == 1) {
					$frm_title = "Insight System";
					$frm_headers = "insight@pccwglobal.com";
					$messageNote = "";
				} else {
					$frm_title = "Insight Dev System";
					$frm_headers = "developers@pccwglobal.com";
					$messageNote = "!!! This is a test mail for verification use only, please ignore it !!!<br><br>";
					$recipient2[] = "valenswong@pccwglobal.com";
				}
				
				$myMess = str_replace("<html>" , "" , $message);
				$myMess = str_replace("</html>" , "" , $myMess);
				$myMess = str_replace("<body>" , "" , $myMess);
				$myMess = str_replace("</body>" , "" , $myMess);
				$myMess = nl2br($myMess);
				$myMess = "<html><body>".$messageNote.$myMess."</body></html>";
				
				$bdy_message = $myMess;
				$bdy_format = "html";
				
				//$recipient = $recipient2;
				//$Cc = $cc2;
				$Bcc = $EmbeddedImage = [];
				
				//echo "need to call smtp_into_abc()\r\n";
				/**/
				
				if (smtp_into_abc( $recipient2, $to_title, $subject, $bdy_message, $bdy_format, $frm_headers, $frm_title, $cc2, $Bcc, $attns, $EmbeddedImage)) {
					$send_status = 1;
				}else{
					$send_status = 0;
				}

			}else{
				
				$send_status = -1;
				
			}
			
		}else{
			
			$send_status = -1;
			
		}
		
		
		return $send_status;
		
	}
	
	
	function get_title($recipients){
		$recip_count = count($recipients);
		$tmp_title_array = [];
		if ($recip_count){
			$recip_string = implode(">,<", $recipients);
			/*
				$echo_string = str_replace(">","&gt",$recip_string);
				$echo_string = str_replace("<","&lt",$echo_string);
				echo "<pre>".$echo_string."</pre>";
			*/
			//$tmp_title_array[$recip_count-1] = $recip_string;
			$tmp_buffer = [];
			foreach($recipients as $who) {
				$tmp_buffer[] = $who;
				$tmp_title_array[] = implode(">,<", $tmp_buffer);
			}
		}
		
		return $tmp_title_array;
		
	}
	
	
	function _isEnv(){
		
		return true;
	}
	
	
	
