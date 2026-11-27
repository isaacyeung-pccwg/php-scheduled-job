<?php

	//==============================================================
	// File holder : Vicosys 2010-11-29
	//
	// PLEASE DO NOT TOUCH THIS FILE, NO TASK CONJUNCTION IS ALLOWED
	//
	//===============================================================

	class Listing{
		public $id;
		public $row_index;
		public $column_headers;
		public $row_list;
		public $sort_col;
		public $sort_order;
		public $checkbox_prefix;
		public $checkbox_onclick;
		public $single_select; //true of false;
		public $scrollbar;   //true or false
		public $scroll_width;
		public $scroll_height;
		public $header_class;
		public $cell_spacing;

		//public function Listing($default_sort_col = "", $default_sort_order = "", $id = ""){
		function __construct($default_sort_col = "", $default_sort_order = "", $id = ""){
		
			global $_POST;
			global $insight_img_path, $frm_action, $_sortcol, $_sortorder, $frm_att1;
			//echo "$insight_img_path<br>";

			$this->row_list = [];
			$this->scrollbar = false;
			$this->single_select = false;
			$this->cell_spacing = 0;

			$this->id = $id;

			//set the sort item
			$this->sort_col = "";
			$this->sort_order = "";
			
			$this->_img_path = $insight_img_path;

			if (!isset($frm_action)){
				$frm_action = "";
			}
			
			if (!isset($_sortcol)){
				$_sortcol = "";
			}
			
			if ($frm_action == '_sortasc') {
				$this->sort_order = "asc";
				$this->sort_col = $frm_att1;
			} elseif ($frm_action == '_sortdesc') {
				$this->sort_order = "desc";
				$this->sort_col = $frm_att1;
			} elseif ($_sortcol != "") {
				$this->sort_col = $_sortcol;

				if (strtolower($_sortorder) == "desc") {
					$this->sort_order = "desc";
				} else {
					$this->sort_order = "asc";
				}
			}

			if ($this->sort_col == "" && $default_sort_col != "") {
				$this->sort_col = $default_sort_col;
			}

			if ($this->sort_order == "" && $default_sort_order != "") {
				$this->sort_order = $default_sort_order;
			}
		}//Listing()

		public function SetColumnHeaders($header_array, $header_class){
			$this->column_headers = $header_array;
			$this->header_class = $header_class;
		}//SetColumnHeaders()

		public function AddRow($row){
			$this->row_list[] = $row;
		}//AddRow()

		public function EnableCheckbox($checkbox_prefix, $single = false, $onclick = ""){
			$this->checkbox_prefix = $checkbox_prefix;
			$this->single_select = $single;
			$this->checkbox_onclick = $onclick;
		}

		public function EnableScroll($width, $height){
			$this->scrollbar = true;
			$this->scroll_width = $width;
			$this->scroll_height = $height;
		}

		public function Display(){
			global $_POST, $SYS_VAR;

			//write a hidden variable to form
			echo "<input type=\"hidden\" name=\"_sortcol\" value=\"" . $this->sort_col . "\">\n";
			echo "<input type=\"hidden\" name=\"_sortorder\" value=\"" . $this->sort_order . "\">\n";

			if ($this->scrollbar) {
				echo "<div style=\"overflow:auto; height: " . $this->scroll_height . "; width: " . $this->scroll_width . ";\">\n";
			}

			echo "<table class=\"listing\" id=\"" . $this->id . "\" border=\"0\" cellspacing=\"" . $this->cell_spacing . "\" cellpadding=\"0\" style='background-color: black;'>\n";
			echo "  <tr>\n";
			//print table headers
			if ($this->checkbox_prefix != "") {
				echo "    <td class=\"" . $this->header_class . "\" style=\"padding-right: 20px\">";
				if ($this->single_select) {
					echo "&nbsp;";
				} else {
					$onclick_tag = "";
					if ($this->checkbox_onclick != "") {
						$onclick_tag = " onclick = \"" . 	$this->checkbox_onclick . "\" ";
						echo "<input type=\"checkbox\" name=\"" . $this->checkbox_prefix . "_all\" $onclick_tag>";
					} else {
						echo "<input type=\"checkbox\" name=\"" . $this->checkbox_prefix . "_all\" onclick=\"SelAll(this)\">";
					}
				}
				echo "    </td>\n";
			}

			for ($i=0; $i<count($this->column_headers); $i++) {
				$colhead = $this->column_headers[$i];
				if ($colhead->tblcol == "") { //non sortable column
					echo "<td class=\"" . $this->header_class . "\" style=\"padding-right: 20px; cursor: default\" ><font size=\"1\">" . $colhead->desc . "</font></td>\n";
				} else {
					/*
					echo "<td class=\"" . $this->header_class . "\" style=\"padding-right: 20px; cursor: default\" ><font size=\"1\">" .
						$colhead->desc . "&nbsp;&nbsp;<img src=\"" . $SYS_VAR['url_root'] . "/images/sort_asc.gif\" border=\"0\" style='cursor: hand;' alt=\"Ascending\" onclick=\"DoSubmit('_sortasc', '', '', '', '" . $colhead->tblcol . "')\">
						<img src=\"" . $SYS_VAR['url_root'] . "/images/sort_desc.gif\" border=\"0\" style='cursor: hand;' alt=\"Descending\" onclick=\"DoSubmit('_sortdesc', '', '', '', '" . $colhead->tblcol . "')\"></font></td>\n";
					*/
					$img_path = $this->_img_path;
					echo "
						<td 
						class=\"" . $this->header_class . "\" 
						style=\"padding-right: 20px; 
						cursor: default\" >
							<font size=\"1\">" .
							$colhead->desc . "&nbsp;&nbsp;
								<img 
									src=\"$img_path/sort_asc.gif\" 
									border=\"0\" style='cursor: hand;' 
									alt=\"Ascending\" onclick=\"DoSubmit('_sortasc', '', '', '', '" . $colhead->tblcol . "')\"
								>
								<img 
									src=\"$img_path/sort_desc.gif\" 
									border=\"0\" style='cursor: hand;' 
									alt=\"Descending\" onclick=\"DoSubmit('_sortdesc', '', '', '', '" . $colhead->tblcol . "')\"
								>
							</font>
						</td>\n
					";
				}

				//			echo "</th>\n";
			}//for each column headers
			echo "  </tr>\n";

			//print table items
			for ($i=0; $i<count($this->row_list); $i++) {
				$row = $this->row_list[$i];

				if (($i % 2)== 0) {
					$row_color = "TEven";
				} else {
					$row_color = "TOdd";
				}
				echo "  <tr class=\"" . $row_color . "\">\n";

				if ($this->checkbox_prefix != "") {
					if ($row->show_checkbox) {
						$checked_tag = "";
						if ($row->selected) {
							$checked_tag = " checked ";
						}

						$onclick_tag = "";
						if ($row->checkbox_onclick != "") {
							$onclick_tag = " onclick=\"" . $row->checkbox_onclick . "\" ";
						}

						echo "    <td> <font size=\"1\">";
						if ($this->single_select) {
							echo "<input type=\"radio\" name=\"" . $this->checkbox_prefix . "\" value=\"" . $row->row_value . "\" $checked_tag $onclick_tag>";
						} else {
							echo "<input type=\"checkbox\" name=\"" . $this->checkbox_prefix . "[]\" value=\"" . $row->row_value . "\" $checked_tag $onclick_tag>";
						}
						echo "    </font></td>\n";
					} else {
						echo "<td>&nbsp;</td>\n";
					}
				}//if

				for ($j=0; $j<count($this->column_headers); $j++) {
					$cell_array = $row->GetCell($j);
					$item_text = $cell_array[0];
					$full_item_text= $cell_array[3];
					$access_permission=$cell_array[4];
					//echo $access_permission;
					$style_tag = "";

					if ($cell_array[2] != "") {
						$style_tag = " class=\"" . $cell_array[2] . "\"";
					} elseif ($cell_array[1] != "") { //link
						$style_tag = " class=\"link\"";
					} elseif ($row->style_class != "") {
						$style_tag = " class=\"" . $row->style_class  . "\"";
					}

					if (!$access_permission) {
						$style_tag = " class=\"" . $row->style_class  . "\"";
					}

					if ($cell_array[1] != "" && $access_permission) { //has link to other page
						//	if(trim($item_text) == "" )
						//		{$item_text = "&lt;null&gt;";}
						$full_item_text = str_replace("'", "`", $full_item_text);
						//if($access_permission){
						echo "    <td $style_tag onclick=\"" . $cell_array[1] . "\" ";
						echo " onmouseover=\"this.style.cursor='hand';this.style.textDecoration='underline';  \" " .
							" onmouseout=\" this.style.textDecoration='none'; \" " .
							" title='".$full_item_text."'>" . ($item_text!=""?$item_text:"&lt;null&gt;") . "</td>\n";
						//}else{
						//
						//	echo "    <td $style_tag >" . ($item_text!=""?$item_text:"&nbsp;") . "</td>\n";
						//  }
					} else {
						echo "    <td $style_tag ><font size=\"1\">" . ($item_text!==""?$item_text:"&nbsp;") . "</font></td>\n";
					}
				}//for

				echo "  </tr>\n";
			}//for each rows

			echo "</table>\n";

			if ($this->scrollbar) {
				echo "</div>";
			}
		}//Display()

		public function DisplayCount(){
			echo "<table border=\"0\" cellspacing=\"0\" class=\"listing_count\">\n";
			echo "  <tr><td>Number of records: " . count($this->row_list) . "</td></tr>\n";
			echo "</table>\n";
		}//DisplayCount()

		public function GetSortSQL(){
			if ($this->sort_col != "") {
				return " ORDER BY ".$this->sort_col." ".$this->sort_order;
			} else {
				return "";
			}
		}//GetSortSQL()

		public function CountRows(){
			return count($this->row_list);
		}//CountRows()
	} //Listing

	class ColumnHead{
		public $desc;
		public $tblcol;

		//public function ColumnHead($desc, $tblcol = ""){
		public function __construct($desc, $tblcol = ""){
			$this->desc = $desc;
			$this->tblcol = $tblcol;
		}//ColumnHead()
	}//ColumnHead

	class Row{
		public $cell_list;
		public $row_value;
		public $show_checkbox;
		public $style_class;
		public $selected;
		public $checkbox_onclick;

		//public function Row($row_value){
		public function __construct($row_value){
			$this->cell_list = [];
			$this->row_value = $row_value;
			$this->show_checkbox = true;
			
			$this->style_class = (isset($style_class))?$style_class:"";
			$this->selected = false;
		}

		public function AddCell($cell, $link = "", $style_class = "", $alt = "", $access_permission = true){
			$cell_array = [$cell, $link, $style_class, $alt, $access_permission];
			$this->cell_list[] = $cell_array;
		}

		public function GetRowLength(){
			return count($this->cell_list);
		}

		public function GetCell($index){
			return $this->cell_list[$index];
		}

		public function EnableCheckbox($show_checkbox = true){
			$this->show_checkbox = $show_checkbox;
		}

		public function SetStyleClass($class){
			$this->style_class = $class;
		}

		public function SetSelected($selected = true){
			$this->selected = $selected;
		}
	}//Row
