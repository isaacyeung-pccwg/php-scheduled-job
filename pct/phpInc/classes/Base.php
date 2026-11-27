<?php

	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20180518
		=======================================================================================================
	*/
	
	class Base {
		var $db_local = null;
		// To avoiding following error, replace the function name to "__construct"
		// Deprecated: Methods with the same name as their class will not be constructors in a future version of PHP; 
		// Base has a deprecated constructor in ...
		// function Base($db) {
		function __construct($db) {
			if (!$db) die('No DB connection initialised');
			$this->db_local = $db;
		}
	}

