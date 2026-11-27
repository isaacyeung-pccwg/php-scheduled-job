<?php
	
	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20180518
		=======================================================================================================
	*/
	
	//PHP HTML Form Inputs library
	//Version 1.1.5
	//Last Update 2010-02-03

	define("INPUT_STATE_ENABLE", 1);
	define("INPUT_STATE_DISABLE", 2);
	define("INPUT_STATE_READONLY", 3);
	define("INPUT_STATE_DISPLAY", 4);

	class TextBox{
		public $name;
		public $size;
		public $maxlength;
		public $state;
		public $style;
		public $value;
		public $onchange;
		public $onblur;
		public $onkeyup;
		public $onkeydown;
		public $onkeypress;

		//public function TextBox($name, $default_value = "", $size = "", $maxlength = ""){
		public function __construct($name, $default_value = "", $size = "", $maxlength = ""){
			global $_POST;

			$this->name = $name;
			if ($size != "") {
				$this->size = $size;
			}
			if ($maxlength != "") {
				$this->maxlength = $maxlength;
			}

			if (isset($_POST[$this->name])) {
				$this->value = $_POST[$this->name];

				if (get_magic_quotes_gpc()) {
					$this->value = stripslashes($this->value);
				}
			}else{
				$this->value = $default_value;
			}

			$this->state = INPUT_STATE_ENABLE;
		}

		public function GetContent(){
			global $global_input_state;

			if (isset($global_input_state)) {
				$this->state = $global_input_state;
			}

			$name_tag = " name=\"" . $this->name . "\" ";

			$style_tag = "";
			if ($this->style != "") {
				$style_tag = " class=\"" . $this->style . "\" ";
			}

			$size_tag = "";
			if ($this->size != "") {
				$size_tag = " size=\"" . $this->size . "\" ";
			}

			$maxlength_tag = "";
			if ($this->maxlength != "") {
				$maxlength_tag = " maxlength=\"" . $this->maxlength . "\" ";
			}

			$onchange_tag = "";
			if ($this->onchange != "") {
				$onchange_tag = " onchange=\"" . $this->onchange . "\" ";
			}

			$onblur_tag = "";
			if ($this->onblur != "") {
				$onblur_tag = " onblur=\"" . $this->onblur . "\" ";
			}

			$onkeyup_tag = "";
			if ($this->onkeyup != "") {
				$onkeyup_tag = " onkeyup=\"" . $this->onkeyup . "\" ";
			}

			$onkeydown_tag = "";
			if ($this->onkeydown != "") {
				$onkeydown_tag = " onkeydown=\"" . $this->onkeydown . "\" ";
			}

			$onkeypress_tag = "";
			if ($this->onkeypress != "") {
				$onkeypress_tag = " onkeypress=\"" . $this->onkeypress . "\" ";
			}

			$value_tag = " value=\"" . str_replace('&amp;', '&', htmlspecialchars($this->value)) . "\" ";

			if ($this->state == INPUT_STATE_ENABLE) {
				return "<input type=\"text\" $name_tag $style_tag $size_tag $maxlength_tag $onchange_tag $onblur_tag $onkeyup_tag $onkeydown_tag $onkeypress_tag $value_tag >";
			} elseif ($this->state == INPUT_STATE_READONLY) {
				if ($style_tag == "") {
					$style_tag = " class=\"readonly_input\" ";
				}

				return "<input type=\"text\" $name_tag $style_tag $size_tag $maxlength_tag $value_tag readonly>";
			} elseif ($this->state == INPUT_STATE_DISABLE) {
				return "<input type=\"text\" $name_tag $size_tag $maxlength_tag $value_tag disable>";
			} elseif ($this->state == INPUT_STATE_DISPLAY) {
				return $this->value;
			}
		} //GetContent()

		public function Display(){
			echo $this->GetContent();
		}//Display()
	}//TextBox
	
	
	class TextArea{
		public $name;
		public $col;
		public $row;
		public $state;
		public $style;
		public $value;

		//public function TextArea($name, $default_value = "", $col, $row){
		public function __construct($name, $default_value = "", $col, $row){
			global $_POST;

			$this->name = $name;
			if ($col != "") {
				$this->col = $col;
			}
			if ($row != "") {
				$this->row = $row;
			}

			if (isset($_POST[$this->name])) {
				$this->value = $_POST[$this->name];

				if (get_magic_quotes_gpc()) {
					$this->value = stripslashes($this->value);
				}
			}else{
				$this->value = $default_value;
			}

			$this->state = INPUT_STATE_ENABLE;
		}

		public function GetContent(){
			global $global_input_state;

			if (isset($global_input_state)) {
				$this->state = $global_input_state;
			}

			$name_tag = " name=\"" . $this->name . "\" ";

			$style_tag = "";
			if ($this->style != "") {
				$style_tag = " class=\"" . $this->style . "\" ";
			}

			$col_tag = " cols=\"" . $this->col . "\" ";
			$row_tag = " rows=\"" . $this->row . "\" ";

			$display_value = $this->value;
			
			$value_tag = (isset($value_tag))?$value_tag:"";

			if ($this->state == INPUT_STATE_ENABLE) {
				return "<textarea $name_tag $style_tag $col_tag $row_tag $value_tag >" . str_replace('&amp;', '&', htmlspecialchars($display_value)) . "</textarea>\n";
			} elseif ($this->state == INPUT_STATE_READONLY) {
				if ($style_tag == "") {
					$style_tag = " class=\"readonly_input\" ";
				}

				return "<textarea $name_tag $style_tag $col_tag $row_tag $value_tag readonly>" . str_replace('&amp;', '&', htmlspecialchars($display_value)) . "</textarea>\n";
			}
		}//GetContent()

		public function Display(){
			echo $this->GetContent();
		}//Display()
	}//TextArea
	
	
	class PasswdBox{
		public $name;
		public $size;
		public $maxlength;
		public $state;
		public $style;
		public $value;

		//public function PasswdBox($name, $default_value = "", $size = "", $maxlength = ""){
		public function __construct($name, $default_value = "", $size = "", $maxlength = ""){
			global $_POST;

			$this->name = $name;
			if ($size != "") {
				$this->size;
			}
			if ($maxlength != "") {
				$this->maxlength = $maxlength;
			}
			$this->value = $default_value;

			if (isset($_POST[$this->name])) {
				$this->value = $_POST[$this->name];
			}else{
				$this->value = $default_value;
			}

			$this->state = INPUT_STATE_ENABLE;
		}

		public function GetContent(){
			global $global_input_state;

			if (isset($global_input_state)) {
				$this->state = $global_input_state;
			}

			$name_tag = " name=\"" . $this->name . "\" ";

			$style_tag = "";
			if ($this->style != "") {
				$style_tag = " class=\"" . $this->style . "\" ";
			}

			$size_tag = "";
			if ($this->size != "") {
				$size_tag = " size=\"" . $this->size . "\" ";
			}

			$maxlength_tag = "";
			if ($this->maxlength != "") {
				$maxlength_tag = " maxlength=\"" . $this->maxlength . "\" ";
			}

			$value_tag = " value=\"" . $this->value . "\" ";

			if ($this->state == INPUT_STATE_ENABLE) {
				return "<input type=\"password\" $name_tag $style_tag $size_tag $max_length_tag $value_tag >";
			}
		}//GetContent()

		public function Display(){
			echo $this->GetContent();
		}//Display()
	}//PasswdBox
	
	
	class DropDownList{
		public $name;
		public $size;
		public $state;
		public $style;
		public $value;
		public $option_list;
		public $onchange;

		//public function DropDownList($name, $default_value = "", $size = ""){
		public function __construct($name, $default_value = "", $size = ""){
			global $_POST;

			$this->name = $name;
			$this->size = $size;

			if (isset($_POST[$this->name])) {
				$this->value = $_POST[$this->name];
			}else{
				$this->value = $default_value;
			}

			$this->state = INPUT_STATE_ENABLE;
			$this->option_list = [];
		}

		public function AddOption($value, $desc){
			$this->option_list[] = [$value, $desc];
		}//AddOption()

		public function AddOnchange($script){
			$this->onchange = $script;
		}

		public function GetContent(){
			global $global_input_state;

			if (isset($global_input_state)) {
				$this->state = $global_input_state;
			}

			$name_tag = " name=\"" . $this->name . "\" ";

			$style_tag = "";
			if ($this->style != "") {
				$style_tag = " class=\"" . $this->style . "\" ";
			}

			$size_tag = "";
			if ($this->size != "") {
				$size_tag = " size=\"" . $this->size . "\" ";
			}

			$selected_value = $this->value;

			$onchange_tag = "";
			if ($this->onchange != "") {
				$onchange_tag = " onchange=\"" . $this->onchange . "\" ";
			}

			$content = "";
			if ($this->state == INPUT_STATE_ENABLE) {
				$content = "<select $name_tag $style_tag $onchange_tag>\n";
				for ($i=0; $i<count($this->option_list); $i++) {
					$opt = $this->option_list[$i];

					$select_tag = "";
					if ($opt[0] == $selected_value) {
						$select_tag = " selected ";
					}

					$content .= "<option value=\"" . $opt[0] . "\" $select_tag>" . $opt[1] . "</option>\n";
				}
				$content .= "</select>\n";
			} elseif ($this->state == INPUT_STATE_READONLY) {
				for ($i=0; $i<count($this->option_list); $i++) {
					$opt = $this->option_list[$i];

					if ($opt[0] == $selected_value) {
						$value_tag_dummy = " value=\"" . $opt[1] . "\" ";
						break;
					}
				}

				if ($style_tag == "") {
					$style_tag = " class=\"readonly_input\" ";
				}

				$dummy_name_tag = " name=\"" . $this->name . "_dummy\" ";
				$value_tag = " value=\"" . $selected_value . "\" ";
				$content  = "<input type=\"text\" $dummy_name_tag $style_tag $size_tag $value_tag_dummy readonly>";
				$content .= "<input type=\"hidden\" $name_tag $style_tag $size_tag $value_tag readonly>";
			}

			return $content;
		}//GetContent()

		public function Display(){
			echo $this->GetContent();
		}//Display()
	}//DropDownList
	
	
	class RadioButtonList{
		public $name;
		public $state;
		public $style;
		public $value;
		public $option_list;
		public $onclick;
		public $display_style;

		//public function RadioButtonList($name, $default_value = "", $display_style = "horizontal"){
		public function __construct($name, $default_value = "", $display_style = "horizontal"){
			global $_POST;

			$this->name = $name;

			if (isset($_POST[$this->name])) {
				$this->value = $_POST[$this->name];
			}else{
				$this->value = $default_value;
			}

			$this->display_style = $display_style;

			$this->state = INPUT_STATE_ENABLE;
			$this->option_list = [];
		}

		public function AddOption($value, $desc){
			$this->option_list[] = [$value, $desc];
		}//AddOption()

		public function GetContent(){
			global $_POST, $global_input_state;

			if (isset($global_input_state)) {
				$this->state = $global_input_state;
			}

			$name_tag = " name=\"" . $this->name . "\" ";

			$style_tag = "";
			if ($this->style != "") {
				$style_tag = " class=\"" . $this->style . "\" ";
			}

			$selected_value = $this->value;

			$onclick_tag = "";
			if ($this->onclick != "") {
				$onclick_tag = " onclick=\"" . $this->onclick . "\" ";
			}

			$content = "";
			if ($this->state == INPUT_STATE_ENABLE) {
				for ($i=0; $i<count($this->option_list); $i++) {
					$opt = $this->option_list[$i];

					$select_tag = "";
					if ($opt[0] == $selected_value) {
						$select_tag = " checked ";
					}


					$content .= "<input type=\"radio\" name=\"" . $this->name . "\" value=\"" . $opt[0] . "\" $select_tag $onclick_tag> " . $opt[1];

					if ($this->display_style == "horizontal") {
						$content .= "&nbsp;";
					}else{
						$content .= "<br>";
					}
				}
			} elseif ($this->state == INPUT_STATE_READONLY) {
				for ($i=0; $i<count($this->option_list); $i++) {
					$opt = $this->option_list[$i];

					if ($opt[0] == $selected_value) {
						$value_tag_dummy = " value=\"" . $opt[1] . "\" ";

						break;
					}
				}

				if ($style_tag == "") {
					$style_tag = " class=\"readonly_input\" ";
				}

				$dummy_name_tag = " name=\"" . $this->name . "_dummy\" ";
				$value_tag = " value=\"" . $selected_value . "\" ";
				$content  = "<input type=\"text\" $dummy_name_tag $style_tag $value_tag_dummy readonly>";
				$content .= "<input type=\"hidden\" $name_tag $style_tag $value_tag readonly>";
			}

			return $content;
		}//GetContent()

		public function Display(){
			echo $this->GetContent();
		}//Display()
	}//RadioButtonList
	
	
	class Checkbox{
		public $name;
		public $state;
		public $style;
		public $value;
		public $onclick;
		public $checked;
		public $title;

		//public function Checkbox($name, $value, $default_checked = false, $title = ""){
		public function __construct($name, $value, $default_checked = false, $title = ""){
			global $_POST;

			$this->name = $name;
			$this->value = $value;

			if (isset($_POST['frm_action'])) {
				if (str_ends_with($name, "[]")) { //multiple checkbox with same name
					$this->checked = false; //default to false

					$chk_name = substr($name, 0, strlen($name) - 2);
					for ($i=0; $i<count($_POST[$chk_name]); $i++) {
						if ($_POST[$chk_name][$i] == $value) {
							$this->checked = true;
							break;
						}
					}
				}else{
					if (isset($_POST[$this->name])) {
						$this->checked = true;
					}else{
						$this->checked = false;
					}
				}
			}else{
				$this->checked = $default_checked;
			}

			if ($size != "") {
				$this->size = $size;
			}

			$this->state = INPUT_STATE_ENABLE;

			$this->title = $title;
		}

		public function GetContent(){
			global $_POST, $global_input_state;

			if (isset($global_input_state)) {
				$this->state = $global_input_state;
			}

			$style_tag = "";
			if ($this->style != "") {
				$style_tag = " class=\"" . $this->style . "\" ";
			}

			$onclick_tag = "";
			if ($this->onclick != "") {
				$onclick_tag = " onclick=\"" . $this->onclick . "\" ";
			}

			if ($this->checked) {
				$select_tag = " checked ";
			}

			if ($this->title != "") {
				$title_tag = " " . $this->title;
			}

			if ($this->state == INPUT_STATE_ENABLE) {
				return "<input type=\"checkbox\" name=\"" . $this->name . "\" value=\"" . $this->value . "\" $select_tag $onclick_tag>$title_tag";
			} elseif ($this->state == INPUT_STATE_DISABLE) {
				return "<input type=\"checkbox\" name=\"" . $this->name . "\" value=\"" . $this->value . "\" $select_tag $onclick_tag disabled>$title_tag";
			}
		}//GetContent()

		public function Display(){
			echo $this->GetContent();
		}//Display()
	}//CheckboxList
	
	
	class FileUploadBox{
		public $name;
		public $size;
		public $state;
		public $style;
		public $value;
		public $file_name;
		public $directory_name; //the directory where the file is stored
		public $onchange;

		//public function FileUploadBox($name, $directory_name, $default_value = "", $default_file_name = "", $size = ""){
		public function __construct($name, $directory_name, $default_value = "", $default_file_name = "", $size = ""){
			global $_POST, $_FILES;
			
			$this->name = $name;
			$this->directory_name = $directory_name;

			if ($size != "") {
				$this->size = $size;
			}
			
			/*
				if ($_FILES[$this->name]['id'] != "") {
					$this->value = $_FILES[$this->name]['id'];
					$this->file_name = $_FILES[$this->name]['name'];
				} elseif (isset($_POST['__' . $this->name . '_id'])) {
					$this->value = $_POST['__' . $this->name . '_id'];
					$this->file_name = $_POST['__' . $this->name . '_name'];
				} else {
					$this->value = $default_value;
					$this->file_name = $default_file_name;
				}
			*/
			if(isset(($_FILES[$this->name]))){
				//var_dump($_FILES[$this->name]);echo"<br>";
			}
			
			if(isset($_FILES[$this->name])){
				if(count($_FILES[$this->name]['name'])){
					
					//if ($_FILES[$this->name]['id'] != ""){
					if(isset($_FILES[$this->name]['id'])){
						$this->value = $_FILES[$this->name]['id'];
						$this->file_name = $_FILES[$this->name]['name'];
					}
					
				}elseif(isset($_POST['__' . $this->name . '_id'])){
					$this->value = $_POST['__' . $this->name . '_id'];
					$this->file_name = $_POST['__' . $this->name . '_name'];
				}else{
					$this->value = $default_value;
					$this->file_name = $default_file_name;
				}
				
			}else{
				
			}
			$this->state = INPUT_STATE_ENABLE;
		}

		public function GetContent(){
			global $global_input_state;

			if (isset($global_input_state)) {
				$this->state = $global_input_state;
			}

			$name_tag = " name=\"" . $this->name . "\" ";

			$style_tag = "";
			if ($this->style != "") {
				$style_tag = " class=\"" . $this->style . "\" ";
			}

			$size_tag = "";
			if ($this->size != "") {
				$size_tag = " size=\"" . $this->size . "\" ";
			}

			$onchange_tag = "";
			if ($this->onchange != "") {
				$onchange_tag = " onchange=\"" . $this->onchange . "\" ";
			}

			$value_tag = " value=\"" . $this->value . "\" ";

			$output = "";
			$objname = $this->name;
			if ($this->state == INPUT_STATE_ENABLE) {
				if ($this->file_name == "") {
					$output  = "<input type=\"file\" $name_tag $style_tag $size_tag $onchange_tag $value_tag >";
				}else{
					$output  = "<input type=\"file\" $name_tag $style_tag $size_tag $onchange_tag $value_tag disabled>";
					$output .= "<div id='__div_$objname'><a href='" . URL_ROOT . "/getfile.php?directory=" . $this->directory_name . "&file_id=" . $this->value . "&file_name=" . $this->file_name ."' target='_blank'>" . $this->file_name . "</a> ";
					$output .= "<a style='cursor:hand' onclick='DeleteFile(\"$objname\")'>[DEL]</a>";
					$output .= "<input type='hidden' name='__" . $objname . "_id' value='" . $this->value . "' >";
					$output .= "<input type='hidden' name='__" . $objname . "_name' value='" . $this->file_name . "' >";
					$output .= "</div>";
				}
			} elseif ($this->state == INPUT_STATE_READONLY) {
				if ($style_tag == "") {
					$style_tag = " class=\"readonly_input\" ";
				}

				$output = "<input type=\"text\" $name_tag $style_tag $size_tag $onchange_tag $value_tag readonly>";
				if ($this->file_name != "") {
					$output .= "<br><a href='#'>" . $this->file_name . "</a>";
				}
			} elseif ($this->state == INPUT_STATE_DISPLAY) {
				$output = $this->file_name;
			}

			return $output;
		}//GetContent()

		public function Display(){
			echo $this->GetContent();
		}//Display()
	}//FileUploadBox
	
	
	class ImageUploadBox{
		public $name;
		public $size;
		public $width;
		public $height;
		public $state;
		public $style;
		public $value;
		public $file_name;
		public $onchange;

		//public function ImageUploadBox($name, $default_value = "", $default_file_name = "", $size = "", $width = "", $height = ""){
		public function __construct($name, $default_value = "", $default_file_name = "", $size = "", $width = "", $height = ""){
			global $_POST, $_FILES;

			$this->name = $name;
			if ($size != "") {
				$this->size = $size;
			}
			if ($width != "") {
				$this->width = $width;
			}
			if ($height != "") {
				$this->height = $height;
			}

			if ($_FILES[$this->name]['id'] != "") {
				$this->value = $_FILES[$this->name]['id'];
				$this->file_name = $_FILES[$this->name]['name'];
			} elseif (isset($_POST['__' . $this->name . '_id'])) {
				$this->value = $_POST['__' . $this->name . '_id'];
				$this->file_name = $_POST['__' . $this->name . '_name'];
			}else{
				$this->value = $default_value;
				$this->file_name = $default_file_name;
			}

			$this->state = INPUT_STATE_ENABLE;
		}

		public function GetContent(){
			global $SYS_VAR, $global_input_state;

			if (isset($global_input_state)) {
				$this->state = $global_input_state;
			}

			$name_tag = " name=\"" . $this->name . "\" ";

			$style_tag = "";
			if ($this->style != "") {
				$style_tag = " class=\"" . $this->style . "\" ";
			}

			$size_tag = "";
			if ($this->size != "") {
				$size_tag = " size=\"" . $this->size . "\" ";
			}

			$width_tag = "";
			if ($this->width != "") {
				$width_tag = " width=\"" . $this->width . "\" ";
			}

			$height_tag = "";
			if ($this->height != "") {
				$height_tag = " height=\"" . $this->height . "\" ";
			}

			$onchange_tag = "";
			if ($this->onchange != "") {
				$onchange_tag = " onchange=\"" . $this->onchange . "\" ";
			}

			$value_tag = " value=\"" . $this->value . "\" ";

			$output = "";
			$objname = $this->name;
			if ($this->state == INPUT_STATE_ENABLE) {
				$output  = "<input type=\"file\" $name_tag $style_tag $size_tag $onchange_tag $value_tag >";
				if ($this->file_name != "") {
					$output .= "<div id='__div_$objname'>";
					$output .= "<img src='" . URL_ROOT . "/getfile.php?id=" . $this->value . "&name=" . $this->file_name . "' $width_tag $height_tag >";
					$output .= "<a style='cursor:hand' onclick='DeleteFile(\"$objname\")'>[DEL]</a>";
					$output .= "<input type='hidden' name='__" . $objname . "_id' value='" . $this->value . "' >";
					$output .= "<input type='hidden' name='__" . $objname . "_name' value='" . $this->file_name . "' >";
					$output .= "</div>";
				}
			} elseif ($this->state == INPUT_STATE_READONLY) {
				if ($style_tag == "") {
					$style_tag = " class=\"readonly_input\" ";
				}

				$output = "<input type=\"text\" $name_tag $style_tag $size_tag $maxlength_tag $onchange_tag $value_tag readonly>";
				if ($this->file_name != "") {
					$output .= "<br><a href='#'>" . $this->file_name . "</a>";
				}
			} elseif ($this->state == INPUT_STATE_DISPLAY) {
				$output = $this->file_name;
			}

			return $output;
		}//GetContent()

		public function Display(){
			echo $this->GetContent();
		}//Display()
	}//ImageUploadBox
	
	
	function ProcessUpload($directory_name, $input_name){
		global $_POST, $_FILES;

		$result = [];
		$result['error'] = "";
		$result['id'] = 0;
		$result['name'] = "";
		
		if(isset($_FILES[$input_name])){
			if ($_FILES[$input_name]['name'] != "") {
				$result['id'] = uniqid("");
				$upload_file = UPLOAD_PATH . "/" . $directory_name . "/" . $result['id'] ;
				if(is_writable($upload_file)){
					if (!move_uploaded_file($_FILES[$input_name]['tmp_name'], $upload_file)) {
						$result['error'] = "Unable to save upload file " . $_FILES[$input_name]['name'];
					}else{
						$result['name'] = $_FILES[$input_name]['name'];
						$_FILES[$input_name]['id'] = $result['id'];
						chmod($upload_file, 0755);
					}
				}else{
					$result['error'] = "Destination is not writable " . $upload_file;
				}
			}else{
				if (isset($_POST['__' . $input_name . '_id'])){
					if ($_POST['__' . $input_name . '_id'] != ""){
						$result['id'] = $_POST['__' . $input_name . '_id'];
						$result['name'] = $_POST['__' . $input_name . '_name'];
					}
				}else{
					$result['error'] = "";
				}
				
			}
			
		}
		return $result;
	}
