<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../../includes/functions.php';
chkSession();
$values = array();
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
}else{
	echo "<script> swal({ title: 'Error!' , text: 'Sorry, you dont have permission to access this page.', button: false, closeOnClickOutside: false, icon: 'error' })  </script>";
	$db->RedirectToURL($db->base_url());
	exit;
}
    $id          = $db->Sanitize(trim($_POST['id'] ?? ''));
    $key         = $db->encryptor('decrypt', $_POST['_key']);
    $get_key     = $db->Sanitize($key);
    $title       = $db->Sanitize(trim($_POST['title'] ?? ''));
    $version     = $db->Sanitize(trim($_POST['version'] ?? ''));
    $description = $db->Sanitize(trim($_POST['description'] ?? ''));
    $app_url     = $db->Sanitize(trim($_POST['app_url'] ?? ''));

    $logopath  = "../../../uploads/application/logo/";
    $descpath  = "../../../uploads/application/description/";
    $logo_max_size    = 5000000;
    $logo_allowedExts = array("gif","jpeg","jpg","png");

    define('resize_width', 300);
    define('resize_height', 300);

    // Fetch existing record
    $row = $db->sql_fetchrow($db->sql_query("SELECT * FROM applications WHERE id='$id'"));
    $desc_title       = $row['app_description'];
    $current_logo     = $row['logo'];

    if(isset($_POST['submitted']) == 'update_application'){
        $valid = true;
        $errormsg = array();

        if(empty($title))         { $errormsg[] = '<li>Title is required.</li>';   $valid = false; }
        if(strlen($title) < 3)    { $errormsg[] = '<li>Title is too short.</li>';  $valid = false; }
        if(empty($version))       { $errormsg[] = '<li>Version is required.</li>'; $valid = false; }
        if(empty($description))   { $errormsg[] = '<li>Description is required.</li>'; $valid = false; }
        if(empty($app_url))       { $errormsg[] = '<li>App URL is required.</li>'; $valid = false; }

        // Logo file (optional on update)
        $new_logo = $current_logo; // default: keep existing
        $has_new_logo = !empty($_FILES['imidz']['name']);
        if($has_new_logo){
            $image_name = str_replace(' ', '_', $_FILES['imidz']['name']);
            $image_ext  = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));
            $image_size = $_FILES['imidz']['size'];
            $image_tmp  = $_FILES['imidz']['tmp_name'];
            $image_data = @getimagesize($image_tmp);
            $iname      = time().'.'.$image_ext;
            if($image_size > $logo_max_size)         { $errormsg[] = '<li>Logo exceeds 5MB max size.</li>'; $valid = false; }
            if(!in_array($image_ext,$logo_allowedExts)){ $errormsg[] = '<li>Invalid logo extension.</li>'; $valid = false; }
            if($image_data && ($image_data[0]!=300 || $image_data[1]!=300)){
                $errormsg[] = '<li>Invalid image resolution (must be 300x300).</li>'; $valid = false;
            }
        }

        if($valid){
            if($get_key == 'firenetdev'){
                // Upload new logo if provided
                if($has_new_logo){
                    if(is_dir($logopath) == false){ mkdir($logopath, 0777, true); }
                    if(move_uploaded_file($image_tmp, $logopath.$iname)){
                        // Remove old logo file
                        if($current_logo && file_exists($logopath.$current_logo)){ @unlink($logopath.$current_logo); }
                        $new_logo = $iname;
                    }else{
                        $values['response'] = 2; $values['msg'] = 'Failed uploading logo!'; echo json_encode($values); exit;
                    }
                }

                // Update description file
                $desc_file = "../../../uploads/application/description/".$desc_title;
                $fh = fopen($desc_file, "w");
                fwrite($fh, $description);
                fclose($fh);

                $update = $db->sql_query("UPDATE applications SET
                    app_title='".$db->SanitizeForSQL($title)."',
                    app_version='".$db->SanitizeForSQL($version)."',
                    logo='".$db->SanitizeForSQL($new_logo)."',
                    filename='".$db->SanitizeForSQL($app_url)."',
                    date_uploaded='".date('Y-m-d H:i:s')."'
                    WHERE id='$id'");

                if($update){
                    $action = 'Updated application <code>'.$title.'</code>.';
                    $db->sql_query("INSERT INTO activity_logs (user_id,date,action,ipaddress,device_os,device_client)
                        VALUES ('$user_id_2','".date('Y-m-d H:i:s')."','$action','".$_SERVER['REMOTE_ADDR']."','$deviceOS','$device_client')");
                    $values['response'] = 1;
                    $values['msg'] = 'Application updated successfully.';
                }else{
                    $values['response'] = 2;
                    $values['msg'] = 'Failed updating application!';
                }
            }else{
                $values['response'] = 2; $values['msg'] = 'Site key invalid!';
            }
        }else{
            $values['response'] = 3;
            $values['errormsg'] = implode('', $errormsg);
        }
    }
    echo json_encode($values);
