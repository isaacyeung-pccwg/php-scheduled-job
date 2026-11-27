<?php

	function _hex2bin($data) { 
		$len = strlen($data); 
		for($i=0;$i<$len;$i+=2) { 
			$newdata.=pack(C,hexdec(substr($data,$i,2))); 
		} 
		return $newdata; 
	} 

	function encrypt($inputStr){
		$key = 'HcaDataKey for Password';

		if(trim($inputStr)){
			$iv=mcrypt_create_iv(mcrypt_get_iv_size(MCRYPT_BLOWFISH, MCRYPT_MODE_ECB), MCRYPT_RAND);
			$inputStr=mcrypt_ecb(MCRYPT_BLOWFISH, $key, $inputStr, MCRYPT_ENCRYPT,$iv);
			return bin2hex($inputStr);
		}else{
			return $inputStr;
		}
	}

	function decrypt($inputStr){
		if(trim($inputStr)){
			$iv=mcrypt_create_iv(mcrypt_get_iv_size(MCRYPT_BLOWFISH, MCRYPT_MODE_ECB), MCRYPT_RAND);
			$inputStr=_hex2bin($inputStr);
			return trim(mcrypt_ecb(MCRYPT_BLOWFISH, 'HcaDataKey for Password', $inputStr, MCRYPT_DECRYPT, $iv));
		} else{
			return $inputStr;
		}
	}

	// added by Alvin Leung, 2014-01-15 #21420
	function simpleEncrypt($inputStr, $key){
		if(trim($inputStr)){
			$iv=mcrypt_create_iv(mcrypt_get_iv_size(MCRYPT_BLOWFISH, MCRYPT_MODE_ECB), MCRYPT_RAND);
			$inputStr=mcrypt_ecb(MCRYPT_BLOWFISH, $key, $inputStr, MCRYPT_ENCRYPT, $iv);
			return bin2hex($inputStr);
		}else{
			return $inputStr;
		}
	}

	function simpleDecrypt($inputStr, $key){
		if(trim($inputStr)){
			$iv=mcrypt_create_iv(mcrypt_get_iv_size(MCRYPT_BLOWFISH, MCRYPT_MODE_ECB), MCRYPT_RAND);
			$inputStr=_hex2bin($inputStr);
			return trim(mcrypt_ecb(MCRYPT_BLOWFISH, $key, $inputStr, MCRYPT_DECRYPT, $iv));
		} else{
			return $inputStr;
		}
	}
	// end added by Alvin Leung, 2014-01-15 #21420

	// added by Karen Ma, 2014-01-16 #21559
	function newEncrypt($inputStr){
		
		if(trim($inputStr))	$inputStr = '{MD5}' . base64_encode(pack('H*', md5($inputStr)));
			
		return $inputStr;
		
	}
	// end added by Karen Ma, 2014-01-16 #21559

