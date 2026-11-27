<?php

	//==============================================================
	// File holder : Vicosys 2010-11-29
	//
	// PLEASE DO NOT TOUCH THIS FILE, NO TASK CONJUNCTION IS ALLOWED
	//
	//===============================================================
	
	$php_str_info = $_SERVER['PHP_SELF'];
	$php_aray_info = explode( '/', $php_str_info );
	$php_name = end($php_aray_info);
	
	echo "$php_str_info<br>";
	echo "$php_name<br>";
	
	$hdr_post_method = "";
	if (isset($post_method)){
		if ($post_method){
			//echo "isset : $post_method<br>";
			$hdr_post_method = $post_method;
		}else{
			//echo "isset (empty): POST<br>";
			$hdr_post_method = "post";
		}
		
	}else{
		//echo "not isset : POST<br>";
		$hdr_post_method = "post";
	}
	
	/*
		$indicesServer = array('PHP_SELF', 
			'argv', 
			'argc', 
			'GATEWAY_INTERFACE', 
			'SERVER_ADDR', 
			'SERVER_NAME', 
			'SERVER_SOFTWARE', 
			'SERVER_PROTOCOL', 
			'REQUEST_METHOD', 
			'REQUEST_TIME', 
			'REQUEST_TIME_FLOAT', 
			'QUERY_STRING', 
			'DOCUMENT_ROOT', 
			'HTTP_ACCEPT', 
			'HTTP_ACCEPT_CHARSET', 
			'HTTP_ACCEPT_ENCODING', 
			'HTTP_ACCEPT_LANGUAGE', 
			'HTTP_CONNECTION', 
			'HTTP_HOST', 
			'HTTP_REFERER', 
			'HTTP_USER_AGENT', 
			'HTTPS', 
			'REMOTE_ADDR', 
			'REMOTE_HOST', 
			'REMOTE_PORT', 
			'REMOTE_USER', 
			'REDIRECT_REMOTE_USER', 
			'SCRIPT_FILENAME', 
			'SERVER_ADMIN', 
			'SERVER_PORT', 
			'SERVER_SIGNATURE', 
			'PATH_TRANSLATED', 
			'SCRIPT_NAME', 
			'REQUEST_URI', 
			'PHP_AUTH_DIGEST', 
			'PHP_AUTH_USER', 
			'PHP_AUTH_PW', 
			'AUTH_TYPE', 
			'PATH_INFO', 
			'ORIG_PATH_INFO',
			'REDIRECT_URL',
			''
		);

		echo '<table cellpadding="10">' ; 
		foreach ($indicesServer as $arg) { 
			if (isset($_SERVER[$arg])) { 
				echo '<tr><td>'.$arg.'</td><td>' . $_SERVER[$arg] . '</td></tr>' ; 
			} 
			else { 
				echo '<tr><td>'.$arg.'</td><td>-</td></tr>' ; 
			} 
		} 
		echo '</table>' ; 
	*/
?>

<HTML>

	<HEAD>
		
		<META HTTP-EQUIV="Content-Type" CONTENT="text/html; charset=iso-8859-1">
		<LINK REL="STYLESHEET" TYPE="text/css" HREF="mainStyle.css">
		
		<script>

			var submit_in_progress = false;

			function DoSubmit(action, confirm_msg, post_page, target, att1, att2) {
				if(submit_in_progress) {
					alert("Submmit in progress");
					return true;
				}

				if(typeof(confirm_msg) != "undefined") {
					if(confirm_msg != "") {
						if(!confirm(confirm_msg)) {
							return false;
						}
					}
				}

				if(typeof(post_page) != "undefined"){
					if(post_page != "") {
						document.frm.action = post_page;
					}
				}

				if(typeof(target) != "undefined") {
					if(target != "") {
						document.frm.target = target;
					}
				}

				if(typeof(action) != "undefined") {
					if(action != "") {
						document.frm.frm_action.value = action;
					}
				}

				if(typeof(att1) != "undefined")	{
					if(att1 != ""){
						document.frm.frm_att1.value = att1;
					}
				}

				if(typeof(att2) != "undefined")	{
					if(att2 != ""){
						document.frm.frm_att2.value = att2;
					}
				}

				submit_in_progress = true;
				document.frm.submit();
				submit_in_progress = false;


				//reset form action
				document.frm.action = "";
				document.frm.target = "";
			}//DoSubmit()


			function DeleteFile(obj_name){
				upload = eval("frm." + obj_name);
				upload.disabled = false;

				hid1 = eval("frm.__" + obj_name + "_id");
				hid1.value = "";

				hid2 = eval("frm.__" + obj_name + "_name");
				hid2.value = "";

				div_obj = eval("__div_" + obj_name);
				div_obj.style.display = "NONE";
			}

			function OpenFile(path_param, file_id, file_name){
				//DoSubmit("download", '', '<?=URL_ROOT?>/getfile.php', '_blank', path_param, file_id);
				//window.op
			}


			function SelAll(theElement) {
				var theForm = theElement.form, z = 0;
				for(z=0; z<theForm.length;z++){
					if(theForm[z].type == 'checkbox' && theForm[z].name != 'checkall'){
						theForm[z].checked = theElement.checked;
					}
				}
			}

			function ShowProgress(divid){
				if(typeof(divid) == "undefined" || divid == "")	{
					divid = "DefaultProgressDialog";
				}

				document.getElementById(divid).style.display = "block";

				var IpopTop = (document.body.offsetHeight - document.getElementById(divid).offsetHeight)/2;
				var IpopLeft = (document.body.offsetWidth - document.getElementById(divid).offsetWidth)/2;

				document.getElementById(divid).style.left=IpopLeft + document.body.scrollLeft;
				document.getElementById(divid).style.top=IpopTop + document.body.scrollTop;

			}

			function HideProgress(divid){
				if(typeof(divid) == "undefined" || divid == "")	{
					divid = "DefaultProgressDialog";
				}

				document.getElementById(divid).style.display = "none";
			}
			
		</script>
		
	</HEAD>
	
	<!--
		<form 
			name="frm" id="frm" 
			method="" 
			action="/nis/inventory/Satellite/TransponderLoad.php" 
			enctype="multipart/form-data">
	-->
	
	<BODY TEXT="Black" BGCOLOR="#FFFFFF" LINK="Black" VLINK="#333333" ALINK="#336699">
		
		<?php com_print_message() ?>
		<!--<form name="frm" id="frm" method="<?=$hdr_post_method?>" action="<?=$_SERVER['PHP_SELF']?>"<?=$form_options?> enctype="multipart/form-data">-->
		<form name="frm" id="frm" method="<?=$hdr_post_method?>" action="<?=$php_name?>"<?=$form_options?> enctype="multipart/form-data">
		
		<input type="hidden" name="frm_action" value="">
		<input type="hidden" name="frm_att1" value="">
		<input type="hidden" name="frm_att2" value="">


		<div id="DefaultProgressDialog" style="display:none; CLEAR: none; BORDER-RIGHT: #800000 thin solid; BORDER-LEFT: #800000 thin solid; PADDING-RIGHT: 5;PADDING-LEFT: 5; BORDER-TOP: #800000 thin solid; PADDING-LEFT: 5; FONT-WEIGHT: bold; FONT-SIZE: large; Z-INDEX: 6000; LEFT: 150; FLOAT: none; BACKGROUND-IMAGE: none; BORDER-LEFT: #800000 thin solid; WIDTH: 40%; COLOR: #800000;BORDER-BOTTOM: #800000 thin solid; POSITION: absolute; TOP: 190; BACKGROUND-COLOR:#ffffff; filter: alpha (opacity=65) ; TEXT-ALIGN: center">
			<table id="Table1" cellspacing="0" cellpadding="0" border="0" width="100%">
				<tr>
					<td align = "center" valign ="middle" >
						<img src="<?=$insight_img_path?>/ajax-loader.gif" height="48px" width="48px">
					</td>
				</tr>
				<tr>
					<td align = "center" valign ="middle" style ="font-weight: bold; FONT-SIZE: large; background-color:Transparent; color:#800000 ">LOADING</td>
				</tr>
			</table>
		</div>
