<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../../includes/functions.php';
chkSession();
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$values = array();
if($user_id_2 == 1 || $user_level_2 == 'superadmin'){
}else{
	echo "<script> swal({ title: 'Error!' , text: 'Sorry, you dont have permission to access this page.', button: false, closeOnClickOutside: false, icon: 'error' })  </script>";
	$db->RedirectToURL($db->base_url());
	exit;
}
    $key = $db->encryptor('decrypt', $_POST['_key']);
	$get_key = $db->Sanitize($key);
	
	$title = isset($_POST['title']) ? $db->Sanitize(trim($_POST['title'])) : '';
	$description = isset($_POST['description']) ? $db->Sanitize(trim($_POST['description'])) : '';
	$owner = isset($_POST['owner']) ? $db->Sanitize(trim($_POST['owner'])) : '';
	$logo = isset($_POST['logo']) ? $db->Sanitize(trim($_POST['logo'])) : '';
	$logoshow = isset($_POST['logoshow']) ? $db->Sanitize(trim($_POST['logoshow'])) : '';
	$maintenance = isset($_POST['maintenance']) ? $db->Sanitize(trim($_POST['maintenance'])) : '';
	$theme = isset($_POST['theme']) ? $db->Sanitize(trim($_POST['theme'])) : '';
	$notetitle = isset($_POST['notetitle']) ? $db->Sanitize(trim($_POST['notetitle'])) : '';
	$content_ = isset($_POST['note']) ? $db->Sanitize(trim($_POST['note'])) : '';
	$dirpath = "../../uploads/images/";
	
	if(empty($content_)){
	    $content = 'EMPTY_VALUE_541';
	}else{
	    $content = $content_;
	}
	
	$ntitle = $db->encryptor('decrypt', $notetitle);
	$get_title = $db->Sanitize($ntitle);
	
    if(isset($_POST['submitted'])  == 'web_settings'){
        $valid = true;
        
        if(empty($title)){
            $errormsg[] = 'Enter a title.'.PHP_EOL;
            $valid = false;
        }
        
        if(empty($description)){
            $errormsg[] = 'Enter a description.'.PHP_EOL;
            $valid = false;
        }
        
        if(empty($owner)){
            $errormsg[] = 'Enter a owner name.'.PHP_EOL;
            $valid = false;
        }
    	
        if($valid){
            if($get_key == 'firenetdev'){
                
                if(is_dir($dirpath) == false)
        		{
        			mkdir($dirpath, 0777, true) or die('Error: ');
        		}
                
                // Detect uploaded file from images[] input
                $_uploadedFile = null;
                if (!empty($_FILES['images']['name'][0])) {
                    $_uploadedFile = [
                        'name'     => $_FILES['images']['name'][0],
                        'tmp_name' => $_FILES['images']['tmp_name'][0],
                        'error'    => $_FILES['images']['error'][0],
                        'size'     => $_FILES['images']['size'][0],
                    ];
                } elseif (!empty($_FILES['images']['name']) && !is_array($_FILES['images']['name'])) {
                    $_uploadedFile = [
                        'name'     => $_FILES['images']['name'],
                        'tmp_name' => $_FILES['images']['tmp_name'],
                        'error'    => $_FILES['images']['error'],
                        'size'     => $_FILES['images']['size'],
                    ];
                }

                if(!empty($_uploadedFile) && $_uploadedFile['error'] === UPLOAD_ERR_OK)
        		{
        			$allowedExts = array("gif", "jpeg", "jpg", "png");
        			$image_name  = $_uploadedFile['name'];
        			$ext         = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));
        			$name        = time() . '.' . $ext;
        			$image_size  = $_uploadedFile['size'] / 1024;
        			$max_size    = 2097152;
        			$image_flag  = true;

        			if (!in_array($ext, $allowedExts) || $image_size >= $max_size) {
        				$image_flag = false;
        				$values['response'] = 2;
        				$values['msg'] = 'File exceeds 2MB limit or unsupported extension (' . $ext . ')';
        			}

        			if($image_flag) {
        				$logo_qry = $db->sql_query("SELECT logo FROM site_options");
        				$logo_row = $db->sql_fetchrow($logo_qry);
        				$site_logo = $logo_row['logo'] ?? '';
        				if (!empty($site_logo)) { @unlink($dirpath . $site_logo); }

        				move_uploaded_file($_uploadedFile['tmp_name'], $dirpath . $name);
        				$original = $name;

                        // Write note file only if title is valid
                        if(!empty($get_title)){
        				    $files = "../../uploads/".$get_title;
                		    $fh = @fopen($files, "w");
                		    if($fh){ @fwrite($fh, $content); @fclose($fh); }
                        }
                        // Always update DB regardless of note file result
                        $_setExtra = "";
                        if(!empty($theme))      { $_setExtra .= ", theme='".$db->SanitizeForSQL($theme)."'"; }
                        if($logoshow !== '')    { $_setExtra .= ", logo_status='".$db->SanitizeForSQL($logoshow)."'"; }
                        if($maintenance !== '') { $_setExtra .= ", maintenance_status='".$db->SanitizeForSQL($maintenance)."'"; }
                        $update = $db->sql_query("UPDATE site_options SET 
                                    name='".$db->SanitizeForSQL($title)."', description='".$db->SanitizeForSQL($description)."',
                                    owner='".$db->SanitizeForSQL($owner)."',
                                    logo='".$db->SanitizeForSQL($original)."'".$_setExtra); 
                        if($update){
                            $success_message = 'Panel settings updated.';
                            $values['response'] = 1;
                            $values['msg'] = $success_message;
                        }else{
                            $error_message = 'Failed updating settings!';
                            $values['response'] = 2;
                            $values['msg'] = $error_message;
                        }
        			}
        	}else{
                    // Write note file only if title is valid
                    if(!empty($get_title)){
                        $files = "../../uploads/".$get_title;
            		    $fh = @fopen($files, "w");
            		    if($fh){ @fwrite($fh, $content); @fclose($fh); }
                    }
                    // Always update DB regardless of note file result
                    $_setExtra2 = "";
                    if(!empty($theme))      { $_setExtra2 .= ", theme='".$db->SanitizeForSQL($theme)."'"; }
                    if($logoshow !== '')    { $_setExtra2 .= ", logo_status='".$db->SanitizeForSQL($logoshow)."'"; }
                    if($maintenance !== '') { $_setExtra2 .= ", maintenance_status='".$db->SanitizeForSQL($maintenance)."'"; }
                    $update = $db->sql_query("UPDATE site_options SET 
                                name='".$db->SanitizeForSQL($title)."', description='".$db->SanitizeForSQL($description)."',
                                owner='".$db->SanitizeForSQL($owner)."'".$_setExtra2); 
                    if($update){
                        $success_message = 'Panel settings updated.';
                        $values['response'] = 1;
                        $values['msg'] = $success_message;
                    }else{
                        $error_message = 'Failed updating settings!';
                        $values['response'] = 2;
                        $values['msg'] = $error_message;
                    }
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
