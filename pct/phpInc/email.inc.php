<?php
	
	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20180518
		
		
		=======================================================================================================
	*/
	use PHPMailer\PHPMailer\PHPMailer;
	use PHPMailer\PHPMailer\Exception;
	
	require 'PHPMailer/src/Exception.php';
	require 'PHPMailer/src/PHPMailer.php';
	require 'PHPMailer/src/SMTP.php';
	
	include(__PCT_PHP_INC_ROOT__.'/helpers/base_log_helpers.php');
	include(__PCT_PHP_INC_ROOT__.'/helpers/scheduled_job_log_helpers.php');

	//date:2023-04-19 Not sure if all projects of other teams have defined this environment variable, so add a default value.
	$PCCWG_SMTP='smtp.pccwglobal.com';
	//date:2023-04-19 Not sure if all projects of other teams have defined this environment variable, so add a default value.
	$PCCWG_SMTP_PORT='25';
	
	function sendMIMEMail($email_from, $email_to, $email_subject, $email_message, $fileatt,
		$fileatt_name) {
		global $PCCWG_SMTP;
		$mail = new PHPMailer(true);
		try {
			write_log("Start sendMIMEMail function"); 
			$mail->Host       = $PCCWG_SMTP;                     //Set the SMTP server to send through
			$mail->IsSMTP();
			$mail->SMTPDebug = 3;
			$mail->Debugoutput= function($str, $level) {
				write_log($str);
			};
			$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; 
			//Recipients
			$mail->setFrom($email_from);
			if ($email_to) {
				if (is_array($email_to)) {
				for ($i = 0; $i < count($email_to); $i++) {
					$mail->addAddress($email_to[$i]);
				}
				} else {
					$mail->addAddress($email_to);
				}
			}
	
			if ($fileatt) {
				if (is_array($fileatt)) {
					for ($i = 0; $i < count($fileatt); $i++) {
						$mail->addAttachment($fileatt[$i], $fileatt_name[$i] ?? $fileatt[$i]);
					}
				} else {
					$mail->addAttachment($fileatt, $fileatt_name ?? $fileatt);
				}
			}
	
			//Content
			$mail->isHTML(true);                                  //Set email format to HTML
			$mail->Subject = $email_subject;
			$mail->Body    = $email_message;
	
			$mail->send();
			return true;
		} catch (Exception $e) {
			echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
			return false;
		}
	}


	function smtp_mailcc($to, $to_title, $subject, $msg, $from, $from_title, $cc) {
		global $PCCWG_SMTP;
		write_log("Start smtp_mailcc function");
		$smail = new SMTP($PCCWG_SMTP); //Set SMTP server

		if ($smail->errno)
			die($smail->errmsg());

		if (!$smail->setFrom($from))
			die($smail->errmsg());

		if (!$smail->setFromTitle($from_title))
			die($smail->errmsg());

		for ($i = 0; $i < sizeof($to); $i++) {

			if (!$smail->setTo($to[$i]))
				die($smail->errmsg());
			//karen test

			if (!$smail->setToTitle($to_title[$i]))
				die($smail->errmsg());
		}	

		for ($i = 0; $i < sizeof($cc); $i++) {
			if (!$smail->setCC($cc[$i]))
				die($smail->errmsg());
		}

		if (!$smail->setSubject($subject))
			die($smail->errmsg());

		if (!$smail->setText($msg))
			die($smail->errmsg());

		if (!$smail->sendmail())
			die($smail->errmsg());

		if (!$smail->end())
			die($smail->errmsg());

		return true;
	}

	function smtp_into_abc($to, $to_title, $subject, $msg, $msgType, $from, $from_title, $cc, $bcc, $atth, $embeddedImages) {
		/*
			SMTP mail function to support
			1./ in:	showing inline images embedded
			2./ to:	To multiple recipiants
			3./ a:	Attachment multiple files
			4./ b:	Bcc multiple recipiants
			5./ c:	Cc multiple recipiants    
		*/
		global $PCCWG_SMTP;
		write_log("Start smtp_into_abc function");
		$smail = new SMTP($PCCWG_SMTP); //Set SMTP server

		if (empty($cc)) { $cc = null; }
		if (empty($bcc)) { $bcc = null; }
		if (empty($atth)) { $atth = []; }
		// if (empty($AtthCID)) { $AtthCID = null; }
		if (empty($msgType)) { $msgType = "text"; }

		//$this->attachments[] = $Atth;
		for ($i = 0; $i < sizeof($atth); $i++) {
			if (!$smail->setAtth($atth[$i])) die($smail->errmsg());
		}

		for ($i = 0; $i < (is_array($embeddedImages) ? count($embeddedImages) : 0); $i++) {
			if (!$smail->setEmbeddedImages($embeddedImages[$i])) die($smail->errmsg());
		}

		if ($smail->errno) {
			//Echo $smail->errno;
			die($smail->errmsg());
		}

		if (!$smail->setFrom($from)) die($smail->errmsg());
		if (!$smail->setFromTitle($from_title)) die($smail->errmsg());

		$smail->initArray();
		
		for ($i = 0; $i < sizeof($to); $i++) {
			if (!$smail->setTo($to[$i])) die($smail->errmsg());
			// if (!$smail->SetToTitle($To_Title[$i])) die($smail->errmsg());
		}
		
		$to_array = $smail->getTo();
		$to_string = implode(">,<", $to_array);
		$to_title_str = "$to_string";
		if (!$smail->setToTitle($to_title_str)) die($smail->errmsg());
		
		// returns a string from the elements $To of an array.
		// delim of ">,<" is better than the ";"
		//$arr2ToTitle = implode(">,<",$To);
		//if (!$smail->SetToTitle($arr2ToTitle)) die($smail->errmsg());

		if (is_array($cc)){
			for ($i = 0; $i < sizeof($cc); $i++) {
				if (!$smail->setCC($cc[$i])) die($smail->errmsg());
			}
		}

		if (is_array($bcc)){
			for ($i = 0; $i < sizeof($bcc); $i++) {
				if (!$smail->setBCC($bcc[$i])) die($smail->errmsg());
			}
		}

		if (!$smail->setSubject($subject)) die($smail->errmsg());
		if (!$smail->setText($msg)) die($smail->errmsg());
		if (!$smail->sendmail_a($msgType)) die($smail->errmsg());
		if (!$smail->end()) die($smail->errmsg());

		return true;
	}

	function smtp_mail($to, $subject, $msg, $from, $from_title) {
		global $PCCWG_SMTP;
		write_log("Start smtp_mail function");
		$smail = new SMTP($PCCWG_SMTP); //Set SMTP server

		if ($smail->errno)
			die($smail->errmsg());

		if (!$smail->setFrom($from))
			die($smail->errmsg());
	
		if (!$smail->setFromTitle($from_title))
			die($smail->errmsg());

		for ($i = 0; $i < sizeof($to); $i++) {

			if (!$smail->setTo($to[$i]))
				die($smail->errmsg());
		}

		if (!$smail->setSubject($subject))
			die($smail->errmsg());

		if (!$smail->setText($msg))
			die($smail->errmsg());

		if (!$smail->sendmail())
			die($smail->errmsg());

		if (!$smail->end())
			die($smail->errmsg());

		return true;
	}

	// in task #6247 add new function for sending html message body by Lung - task launched already.

	// Add by Lung 20100716, same as smtp_mailcc but calling new class function of sendhtmlmail
	function smtp_html_mailcc($to, $to_title, $subject, $msg, $from, $from_title, $cc) {
		global $PCCWG_SMTP;
		write_log("Start smtp_html_mailcc function");
		$smail = new SMTP($PCCWG_SMTP); //Set SMTP server

		if ($smail->errno)
			die($smail->errmsg());

		if (!$smail->setFrom($from))
			die($smail->errmsg());

		if (!$smail->setFromTitle($from_title))
			die($smail->errmsg());

		for ($i = 0; $i < sizeof($to); $i++) {
			if (!$smail->setTo($to[$i]))
				die($smail->errmsg());
			//karen test

			if (!$smail->setToTitle($to_title[$i]))
				die($smail->errmsg());
		}

		for ($i = 0; $i < (is_array($cc) ? sizeof($cc) : 0); $i++) {
			if (!$smail->setCC($cc[$i]))
				die($smail->errmsg());
		}

		if (!$smail->setSubject($subject))
			die($smail->errmsg());

		if (!$smail->setText($msg))
			die($smail->errmsg());

		if (!$smail->sendhtmlmail())
			die($smail->errmsg());

		if (!$smail->end())
			die($smail->errmsg());

		return true;
	}

	// This function used to embed images into your e-mail
	function img_to_cid($original_name, $cid_name, $mime_boundary) {
		//echo "<p>$original_name - - - $cid_name</p>";
		if (file_exists($original_name)) {
			$handle = fopen($original_name, 'rb');
			$f_contents = fread($handle, filesize($original_name));
			//read the atachment file contents into a string,
			//encode it with MIME base64, and split it into smaller chunks
			$f_contents = chunk_split(base64_encode($f_contents));
			fclose($handle);
			$vCt = get_mime_content_type($original_name);

			$message = "--" . $mime_boundary . "\r\n" . "Content-Type: " . $vCt . "\r\n" .
				"Content-Transfer-Encoding: base64\r\n" . "Content-ID: $cid_name" . "\r\n\r\n" .
				$f_contents . "\r\n\r\n";
		} else {
			$message = "";
		}
		return ($message);
	}

	function get_mime_content_type($thefilename) {
		$mime_types = [
      'txt' => 'text/plain',
      'htm' => 'text/html',
      'html' =>
    			'text/html',
      'php' => 'text/html',
      'css' => 'text/css',
      'js' =>
   			'application/javascript',
      'json' => 'application/json',
      'xml' =>
   			'application/xml',
      'swf' => 'application/x-shockwave-flash',
      'flv' =>
   			'video/x-flv',
      // images
      'png' => 'image/png',
      'jpe' => 'image/jpeg',
      'jpeg' => 'image/jpeg',
      'jpg' =>
   			'image/jpeg',
      'gif' => 'image/gif',
      'bmp' => 'image/bmp',
      'ico' =>
   			'image/vnd.microsoft.icon',
      'tiff' => 'image/tiff',
      'tif' => 'image/tiff',
      'ppm' =>
   			'image/x-portable-pixmap',
      'svg' => 'image/svg+xml',
      'svgz' => 'image/svg+xml',
      // archives
      'zip' => 'application/zip',
      'rar' => 'application/x-rar-compressed',
      'exe' =>
   			'application/x-msdownload',
      'msi' => 'application/x-msdownload',
      'cab' =>
   			'application/vnd.ms-cab-compressed',
      // audio/video
      'mp3' => 'audio/mpeg',
      'qt' => 'video/quicktime',
      'mov' => 'video/quicktime',
      // adobe
      'pdf' => 'application/pdf',
      'psd' => 'image/vnd.adobe.photoshop',
      'ai' =>
   			'application/postscript',
      'eps' => 'application/postscript',
      'ps' =>
   			'application/postscript',
      // ms office
      'doc' => 'application/msword',
      'rtf' => 'application/rtf',
      'xls' =>
   			'application/vnd.ms-excel',
      'ppt' => 'application/vnd.ms-powerpoint',
      // open office
      'odt' => 'application/vnd.oasis.opendocument.text',
      'ods' =>
   			'application/vnd.oasis.opendocument.spreadsheet',
  ];

		$tmp = explode('.', $thefilename);
		$file_extension = end($tmp);
		//$ext = strtolower(array_pop(explode('.', $thefilename)));
		$ext = strtolower($file_extension);

		if (array_key_exists($ext, $mime_types)) {
			//echo $mime_types[$ext]."<br>";
			return $mime_types[$ext];
		} else {
			return "application/octet-stream";
		}
	}

	class SMTP {
		// global varibles
		var $errno = 0;
		var $errmsg = '';
		var $errors = [1 => 'Invalid Input', 2 => 'Unable to establish connection', 3 => 'Connection timed out', 4 => 'SMTP Error returned', 5 => "unable to start tls encryption"];

		var $server = "";
		var $user = "";
		var $sock = false;
		var $readlength = 1024;

		var $mailto = [];
		var $mailcc = [];
		var $mailbcc = [];
		var $mailtotitle="";
		var $mailfrom = "";
		var $mailfromtitle = '';
		var $mailsubject = "";
		var $mailtext = "";
		var $_mimemail = "";
		var $attachments = [];
		var $embeddedImage = [];
		//private $_attachment = array();
		var $deadmsg = "";
		var $verbose = "0";
		//Modify this for verbose output of the transaction..
		//1 for verbose
		//0 for silent
		
		function __construct($server, $timeout = 10){
			global $PCCWG_SMTP_PORT;
			// Return false if we can't get an SMTP connection...
			if (strlen($server) <= 0)
				return $this->error(1, 'server');
			else
				$this->server = $server;

			// Parse error:  syntax error, unexpected '&amp;' in /var/www/html/phpInc/email.inc.php on line 339
			// if (!$this->sock = fsockopen($server, 25, &$errno, &$errstr, $timeout))
			//echo "Connecting to server $server port 25";
			if (!$this->sock = fsockopen($server, $PCCWG_SMTP_PORT, $errno, $errstr, $timeout))
				return $this->error(2,'fsockopen');

			if (!socket_set_blocking($this->sock, true))
				return $this->error(4, 'set blocking');

			if (!$this->getFeedback())
				return $this->error(2, 'during onset');

			return true;
		}

		function error($errno, $message)
		{
			$this->errno = $errno;
			$this->errmsg .= $message;
			return false;
		}

		function errMsg($error = false)
		{
			if (false === $error) {
				$errno = $this->errno;
				return $this->errors[$errno] . ' ' . $this->errmsg;
			} else
				return $this->errors[$error];
		}

		function errNo()
		{
			return $this->errno;
		}

		function setSubject($subject)
		{
			if (strlen($subject) <= 0)
				return $this->error(1, 'subject');
			//$this->mailsubject = ereg_replace("\n", " ", $subject);
			$this->mailsubject = str_replace("\n", " ", $subject);
			return true;
		}

		function setText($text)
		{
			if (strlen($text) <= 0)
				return $this->error(1, 'message body');
			//$text = ereg_replace("\n.\n", "\n. \n", $text);
			//$text = ereg_replace("\n.\r", "\n. \r", $text);
			$text = str_replace("\n.\n", "\n. \n", $text);
			$text = str_replace("\n.\r", "\n. \r", $text);
			$this->mailtext = $text;
			return true;
		}

		function setAtth($Atth)
		{
			$this->attachments[] = $Atth;
			return true;
		}

		function setEmbeddedImages($embeddedImage)
		{
			$this->embeddedImage[] = $embeddedImage;
			return true;
		}

		function setTo($to)
		{
			// THIS CAN BE USED TO SET AS MANY "BCC" RECIPIENTS AS YOU LIKE.
			if (strlen((string)$to) <= 0)
				return $this->error(1, '"to" email address is empty');
			if (strlen($to) >= 2000)
				return $this->error(1, '"to" email address is too long');
			$this->mailto[] = $to;
			return true;
		}
		
		function getTo(){
			return $this->mailto;
		}

		function setToTitle($title)
		{
			if (strlen($title) <= 0)
				return $this->Error(1, 'to email address title is empty');
			if (strlen($title) >= 2000)
				return $this->Error(1, 'to email address title is too long');
			$this->mailtotitle = "<$title>";
			return true;
		}

		function initArray(){
			$this->mailto = $this->mailcc = $this->mailbcc = [];
			
		}
		
		function setCC($to)
		{
			// THIS WORKS LIKE "SETTO" ABOVE, BUT TELLS EVERYBODY WHO'S INVOLVED.
			// This is a potential privacy issue...

			if (!$this->setto($to))
				return false;
			$this->mailcc[] = $to;
			return true;
		}

		function setBCC($to)
		{
			// THIS WORKS LIKE "SETTO" ABOVE, BUT TELLS EVERYBODY WHO'S INVOLVED.
			// This is a potential privacy issue...

			if (!$this->setto($to))
				return false;
			$this->mailbcc[] = $to;
			return true;
		}

		function setFrom($from)
		{
			if (strlen($from) <= 0)
				return $this->error(1, 'from email address is empty');
			if (strlen($from) >= 128)
				return $this->error(1, 'from email address is too long');
			$this->mailfrom = $from;
			return true;
		}

		function setFromTitle($title)
		{
			if (strlen($title) <= 0)
				return $this->error(1, 'from email address title is empty');
			if (strlen($title) >= 128)
				return $this->error(1, 'from email address title is too long');
			$this->mailfromtitle = $title;
			return true;
		}

		function addAttachment($type, $data, $name)
		{
			// THIS WILL TAKE ATTACHMENTS, BUT WON'T YET MAIL THEM.
			if (is_array($this->attachments)){
				$insert = sizeof($this->attachments);
				$this->attachments[$insert]['data'] = $data;
				$this->attachments[$insert]['type'] = $type;
				$this->attachments[$insert]['name'] = $name;
			}
			return false;
		}

		function buildBody($MIMEType)
		{
			// Take the text, add any attachements, doc type, etc.
			// attachments currently don't work.
			
			if (!isset($return)) $return = "";
			
			// SET MIME TYPE
			if ($MIMEType == 'text') {
				$return .= "Content-Type: text/plain; charset=iso-8859-1\r\n";
			} elseif ($MIMEType == 'html') {
				$return .= "Content-Type: text/html; charset=iso-8859-1\r\n";
			} else {
				$return .= "Content-Type: text/plain; charset=iso-8859-1\r\n";
			}

			// SET TO HEADER
			if (strlen($this->mailtotitle) >= 1)
				$return .= "To: " . $this->mailtotitle . "\r\n";

			// SET FROM HEADER
			if (strlen($this->mailfromtitle) >= 1)
				$return .= "From: " . $this->mailfromtitle . " <" . $this->mailfrom . ">\r\n";
			else
				$return .= "From: " . $this->mailfrom . "\r\n";

			if (sizeof($this->mailcc) >= 1) {
				$return .= "Cc:";
				for ($i = 0; $i < sizeof($this->mailcc); $i++) {
					if ($i)
						$return .= ", ";
					$return .= $this->mailcc[$i];
				}
				$return .= "\r\n";
			}

			if (strlen($this->mailsubject) >= 1)
				$return .= "Subject: " . $this->mailsubject . "\r\n";

			$return .= "\n\n";

			$return .= $this->mailtext;
			//$return .= $this->_mimemail.$this->mailtext;
			return $return;
		}


		function buildBody_a($MIMEType)
		{
			if (!isset($return)) $return = "";
			// SET "To" HEADER
			if (strlen($this->mailtotitle) >= 1) {
				$return .= "To: " . $this->mailtotitle . "\r\n";
			}

			// SET "From" HEADER
			if (strlen($this->mailfromtitle) >= 1)
				$return .= "From: " . $this->mailfromtitle . " <" . $this->mailfrom . ">\r\n";
			else {
				$return .= "From: " . $this->mailfrom . "\r\n";
			}

			// SET "Cc" HEADER
			if (is_array($this->mailcc)){
				if (sizeof($this->mailcc) >= 1) {
					$return .= "Cc:";
					for ($i = 0; $i < sizeof($this->mailcc); $i++) {
						if ($i)
							$return .= ", ";
						$return .= $this->mailcc[$i];
					}
					$return .= "\r\n";
				}
			}
			
			// SET "Bcc" HEADER
			if (is_array($this->mailbcc)){
				if (sizeof($this->mailbcc) >= 1) {
					$return .= "Bcc:";
					if (is_array($this->mailbcc)){
						for ($i = 0; $i < sizeof($this->mailbcc); $i++) {
							if ($i)
								$return .= ", ";
							$return .= $this->mailbcc[$i];
						}
					}
					$return .= "\r\n";
				}
				
			}
			
			
			// SET "Subject" HEADER
			if (strlen($this->mailsubject) >= 1) {
				$return .= "Subject: " . $this->mailsubject . "\r\n";
			}

			// SET MIME TYPE
			$semi_rand = md5(time());
			$mime_boundary = "==Multipart_Boundary_x{$semi_rand}x";

			## Define the main headers.
			# Set the Content-Type to multipart/alternative when sending HTML and TEXT.
			# Set the Content-Type to multipart/mixed when sending TEXT and attachements.
			$return .= "MIME-Version: 1.0\r\n";
			$return .= "Content-Type: multipart/mixed; boundary=\"$mime_boundary\"\r\n";

			## Define the attachment section        
			if (count($this->attachments)) {
				//$finfo = new finfo(FILEINFO_MIME, $this->_magicFile);
				foreach ($this->attachments as $k => $attnName) {
					if (file_exists($attnName)) {
						$handle = fopen($attnName, 'rb');
						$f_contents = fread($handle, filesize($attnName));
						fclose($handle);
						//echo $attnName."-".$f_contents."<br>";
						//read the atachment file contents into a string, encode it with MIME base64, and split it into smaller chunks
						$attachment = chunk_split(base64_encode($f_contents));
						//$mimetype = "application/csv";
						$_mimetype = get_mime_content_type($attnName);

						$this->_mimemail .= "--" . $mime_boundary . "\r\n";
						$this->_mimemail .= "Content-type: " . $_mimetype . "; name=" . basename($attnName) .
							"\r\n";
						$this->_mimemail .= "Content-disposition: attachment; filename=" . basename($attnName) .
							"\r\n";
						$this->_mimemail .= "Content-Transfer-Encoding: base64\r\n\r\n";
						$this->_mimemail .= $attachment . "\r\n\r\n";
						unset($attachment);
					}
				}
			}
			
			## Define the inline message section
			$inLineMsg = 1;
			$cidTag = "";
			if ($inLineMsg) {
				if (count($this->embeddedImage) && $MIMEType == "html") {
					//$finfo = new finfo(FILEINFO_MIME, $this->_magicFile);
					foreach ($this->embeddedImage as $k => $attnImgName) {
						if (file_exists($attnImgName)) {
							$inlineMsgDtl = "";
							$inlineMsgDtl = img_to_cid($attnImgName, "Graphic$k", $mime_boundary);
							if ($inlineMsgDtl) {
								//echo $inlineMsgDtl."<br>";
								if (strpos($inlineMsgDtl, "/jpeg") > 0 || strpos($inlineMsgDtl, "/bmp") > 0 ||
									strpos($inlineMsgDtl, "/png") > 0 || strpos($inlineMsgDtl, "/gif") > 0) {
									//echo strpos($inlineMsgDtl,"/jpeg")."<br>";
									//echo strpos($inlineMsgDtl,"/bmp")."<br>";
									//echo strpos($inlineMsgDtl,"/png")."<br>";
									//echo strpos($inlineMsgDtl,"/gif")."<br>";
									$return .= $inlineMsgDtl;
									//$cidTag = "<img src=cid:Graphic1 width=540><br>";
									///$cidTag .= "<img src=cid:Graphic$k><br><br>";
								}
							}
						}
					}
				}
			}
			
			## Define the message section
			$bdyCT = "--" . $mime_boundary . "\r\n";
			if ($MIMEType == 'text') {
				$bdyCT .= "Content-Type: text/plain; charset=iso-8859-1\r\n\r\n";
			} elseif ($MIMEType == 'html') {
				$bdyCT .= "Content-Type: text/html; charset=iso-8859-1\r\n\r\n";
			}

			$this->_mimemail .= $bdyCT;

			$return .= $this->_mimemail;
			$return .= $cidTag . $this->mailtext . "\r\n";
			$return .= "--" . $mime_boundary . "--" . "\r\n";

			return $return;
		}

		function sendMailCommon($body){
			$head = [];
			$head[] = "HELO " . $this->server;
			// $head[] = "HELO " . $_SERVER['HTTP_HOST'];
			$head[] = "STARTTLS";
			$head[] = "HELO " . $this->server;
			// $head[] = "HELO " . $_SERVER['HTTP_HOST'];
			$head[] = "MAIL FROM:<" . $this->mailfrom . ">";
			foreach ($this->mailto as $key => $value){
				//do something
				$head[] = "RCPT TO:<$value>";
			}
			$head[] = 'DATA';
			foreach ($head as $key => $value){
				write_log("Client -> Service: ".htmlspecialchars($value));

				fputs($this->sock, $value . "\r\n");
				if (!$this->getFeedback())
					return $this->error($this->errno(), "($value)");
				if($value=="STARTTLS"){
					if(false == stream_socket_enable_crypto($this->sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)){
						return $this->error(5,"unable to start tls encryption");
					}
				}
			}
	
			write_log("Client -> Service: ".htmlspecialchars($body));

			fputs($this->sock, (string) "$body\r\n");

			write_log("Client -> Service: .");

			fputs($this->sock, (string) ".\r\n");
			if (!$this->getFeedback())
				return false;
			
			$this->ResetData();
			return true;
		}

		function sendmail($text_type = 'text'){
			if (!$this->sock) return $this->error(2,"Unable to establish connection");
			
			if (!$body = $this->buildBody($text_type))
				return $this->error(1, 'BuildBody Failed');
	
			return $this->sendMailCommon($body);
		}


		function sendmail_a($text_type = 'text'){
			if (!$this->sock) return $this->error(2,"Unable to establish connection");
		
			if (!$body = $this->buildBody_a($text_type))return $this->error(1, 'BuildBody Failed');
	
			return $this->sendMailCommon($body);
		}

		// Added by Lung, same as sendmail but pass para of 'html' for building messagebody
		function sendhtmlmail($text_type = 'html'){
			if (!$this->sock)return $this->error(2,"Unable to establish connection");
	
			if (!$body = $this->buildBody($text_type))
				return $this->error(1, 'BuildBody Failed');
	
			return $this->sendMailCommon($body);
		}

		function ResetData()
		{
			$mailto = [];
			$mailcc = [];
			$mailbcc = [];
			$mailfrom = "";
			$mailfromtitle = '';
			$mailsubject = "";
			$mailtext = "";
			$_mimemail = "";
			$attachments = [];
			$embeddedImage = [];
			//$_attachment = array();
			return true;
		}


		function getFeedback()
		{
			$resultStr="";
			if (!$response = fgets($this->sock, $this->readlength))
				return false;
			if ($this->isOK($response)){
				while($response!=null && $response ){
					$resultStr .= $response;
					if(strlen($response)>=3 && $response[3] != '-' ){ break; }
					$response = fgets($this->sock,$this->readlength);
				}
				write_log("Service -> Client: $resultStr");
				return true;
			}
			else
				return false;
		}

		function isOK($input)
		{
			// Extract the return code from the SMTP server, and make sure it's a
			// 'yahoo' instead of a 'shucks'.

			//if (!ereg("((^[0-9])([0-9]*))", $input, $regs))
			if (!preg_match("/((^[0-9])([0-9]*))/", $input, $regs))
				return $this->error(1, 'input');

			$code = $regs[1];

			switch ($code) {
				case '220':
				case '221':
				case '250':
				case '251':
				case '354':
					return true;
					break;
				default:
					return $this->error(4, $input);
					break;
			}
		}

		function end()
		{
			if (!$this->sock)
				return $this->error(3, 'function end');

			write_log("Client -> Service: QUIT");
			fputs($this->sock, "QUIT\r\n");

			if ($this->getFeedback()) {
				$close= fclose($this->sock);
				write_log("Service -> Client : Close:$close");
				return true;
			} else {
				return false;
			}
		}

	} // END OF CLASS...


	######################################################################
	/*
	I wanted a class that could be easily stretched into doing attachements 
	(intelligently!) wasn't cumbersome, and verified that stuff being flung 
	at the SMTP server made it. 

	Something that would allow for intelligent error reporting and would reliably fail
	if something goes wrong, and do so w/o waiting for the PHP timeout... 

	This has: 

	-	Bcc: support - now send the same mail to 100 people w/o sending 
		100 emails! (repeatedly use function SetTo()) 

	-	Error code control - If the SMTP server complains, we trap that 
		and report the error - so the application can act on it properly. 

	-	MIME Support is but a small breath away - need to update only the 
		BuildBody() function as soon as an effective algorithm is figured out... 

	-	Broke out alot of the settings functions because I could never remember 
		what went where... feel free to create "wrapper" functions to set a bunch 
		all at once. 

	-	Greatly improved header support - though still not fully complete. (MIME 
		only partially supported)

	-	block read support - to trap the SMTP server replies.

	-	connection timeout() should be implemented - but I don't have a slow or 
		unreliable mailserver to test it on... 

	-	We can now send multiple e-mails with a single connection... when a mail 
		is sent, you can simply set the fields and send another! This **SHOULD** result 
		in better performance when sending alot of emails. This functionality should 
		mirror the "reset" SMTP command... 

	-	Lots of incrememental improvements - loops and functions used to turn 
		recycled code into reused code, etc. 

	-	CC: Support - works just like SetTo() but also writes the header(s) 
		in the e-mail body. 

	-	BCC: Support - works just like SetTo() but also writes the header(s) 
		in the e-mail body. 

	-	inLine message supported

	-	MIME boundary example
	/*  ====================================== Boundary ======================================
		MIME-Version: 1.0
		Content-Type: multipart/mixed; boundary="frontier"

		This is a message with multiple parts in MIME format.
		--frontier
		Content-Type: text/plain

		This is the body of the message.
		--frontier
		Content-Type: application/octet-stream
		Content-Transfer-Encoding: base64

		PGh0bWw+CiAgPGhlYWQ+CiAgPC9oZWFkPgogIDxib2R5PgogICAgPHA+VGhpcyBpcyB0aGUg
		Ym9keSBvZiB0aGUgbWVzc2FnZS48L3A+CiAgPC9ib2R5Pgo8L2h0bWw+Cg==
		--frontier--
		====================================== Boundary ======================================
	*/

