<?php
function write_log($message,$level='DEBUG'){
	$base_logger=null;
	if(class_exists('Logger')){
		$base_logger=Logger::getLogger('base-log');//Base_Logger::getBaseLogger();
	}
	if($base_logger==null){
		return;
	}
	if($level=='DEBUG'){
		$base_logger->debug($message);
	}else{
		$base_logger->info($message);
	}
}

