<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../../includes/functions.php';
chkSession();
$values = array();
ini_set('post_max_size','1024M');
ini_set('upload_max_filesize','1024M');
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
}else{
	echo "<script> swal({ title: 'Error!' , text: 'Sorry, you dont have permission to access this page.', button: false, closeOnClickOutside: false, icon: 'error' })  </script>";
	$db->RedirectToURL($db->base_url());
	exit;
}
    $key = $db->encryptor('decrypt', $_POST['_key']);
	$get_key = $db->Sanitize($key);
	
	$title = $db->Sanitize(trim($_POST['title']));
	$version = $db->Sanitize(trim($_POST['version']));
	$description = $db->Sanitize(trim($_POST['description']));
	$desc_title = ran_code();
	
	define('resize_width', 300);
    define('resize_height', 300);

	$logopath = "../../../uploads/application/logo/";
	$descpath = "../../../uploads/application/description/";
	
	$logo_max_size = '5000000';
	$logo_allowedExts = array("gif", "jpeg", "jpg", "png");
	
	//Logo Variables
	$image_name_ = $_FILES['images']['name'] ?? '';
	$image_name = str_replace(' ', '_', $image_name_);
	$image_ext = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));
	$iname = time().'.'.$image_ext;
    $image_size = $_FILES['images']['size'] ?? 0;
    $image_tmp = $_FILES['images']['tmp_name'] ?? '';
    $uploadImageTo = $logopath.$iname;
	
	$image_data = !empty($image_tmp) ? @getimagesize($image_tmp) : false;
    $image_width = $image_data ? $image_data[0] : 0;
    $image_height = $image_data ? $image_data[1] : 0;

	// App URL
	$app_url = $db->Sanitize(trim($_POST['app_url'] ?? ''));
	
	if(is_dir($logopath) == false){ mkdir($logopath, 0777, true); }
    if(is_dir($descpath) == false){ mkdir($descpath, 0777, true); }
	
    if(isset($_POST['submitted'])  == 'create_application'){
        $valid = true;
    	if(empty($title)){
            $errormsg[] = '<li>Title is required.</li>';
            $valid = false;
        }
        
        if(empty($version)){
            $errormsg[] = '<li>Version is required.</li>';
            $valid = false;
        }
        
        if(empty($description)){
            $errormsg[] = '<li>Description is required.</li>';
            $valid = false;
        }
        
        if(empty( $_FILES['images']['name'] ) || $_FILES['images']['error'] !== UPLOAD_ERR_OK){
            $errormsg[] = '<li>Logo is required.</li>';
            $valid = false;
        }
        
        if(empty($app_url)){
            $errormsg[] = '<li>App URL is required.</li>';
            $valid = false;
        }

        if(strlen($title) < 3){
            $errormsg[] = '<li>Title is too short.</li>';
            $valid = false;
        }
    	
    	$title_qry = $db->sql_query("SELECT app_title FROM applications WHERE app_title='$title'");
    	$title_chk = $db->sql_numrows($title_qry);
    	if($title_chk > 0){
            $errormsg[] = '<li>App already added in database.</li>';
            $valid = false;
    	}
    	
    	if($image_size > $logo_max_size){
    	    $errormsg[] = '<li>Logo exceeds max size .</li>';
            $valid = false;
    	}
    	
    	if( !in_array($image_ext, $logo_allowedExts)){
    	    $errormsg[] = '<li>Invalid logo extension.</li>';
            $valid = false;
    	}
    	
    	
        if($valid){
            if($get_key == 'firenetdev')
            {
                
                //Uploading Logo
                if(isset($_FILES['images'])){
                    $moveImage = move_uploaded_file($image_tmp,$uploadImageTo);
                }

                if($moveImage){
                    // Write description file (best effort)
                    $files = "../../../uploads/application/description/".$desc_title;
                    $fh = @fopen($files, "w");
                    if($fh){ @fwrite($fh, $description); @fclose($fh); }

                    // Always insert into DB after logo upload succeeds
                    $action = 'Added application <code>'.$title.'</code>.';
                    $db->sql_query("INSERT INTO activity_logs
                        (user_id, date, action, ipaddress, device_os, device_client)
                        VALUES ('$user_id_2', '".date('Y-m-d H:i:s')."', '$action', '".$_SERVER['REMOTE_ADDR']."','$deviceOS','$device_client')");

                    $result = $db->sql_query("INSERT INTO applications
                        (app_title, app_version, logo, app_description, filename, date_uploaded)
                        VALUES (
                        '".$db->SanitizeForSQL($title)."',
                        '".$db->SanitizeForSQL($version)."',
                        '".$db->SanitizeForSQL($iname)."',
                        '".$db->SanitizeForSQL($desc_title)."',
                        '".$db->SanitizeForSQL($app_url)."',
                        '".date('Y-m-d H:i:s')."')");
                    if($result){
                        $values['response'] = 1;
                        $values['msg'] = 'Application created successfully.';
                    }else{
                        $values['response'] = 2;
                        $values['msg'] = 'Failed creating application!';
                    }
                }else{
                    $values['response'] = 2;
                    $values['msg'] = 'Failed uploading logo!';
                }
                
            }else{
                $error_message = 'Site key invalid!';
                $values['response'] = 2;
                $values['msg'] = $error_message;
            }
        }else{
            $values['response'] = 3;
            $errors = implode('',$errormsg);
            $values['errormsg'] = $errors;
        }
    }
    echo json_encode($values);
