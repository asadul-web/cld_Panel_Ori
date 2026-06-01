<?php
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '0');
require_once '../includes/functions.php';

$hash = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST['hash'] ?? '');
$data = $_POST['data'] ?? '';

if(!empty($hash) && isset($data)){
 
 	$file = fopen("../uploads/json/$hash.json","w");
                ob_end_clean();
                $fwrite = fwrite($file,$data);
                $fclose = fclose($file);
                
                if($fwrite && $fclose){
                    echo 'Success';
                }else{
                    echo 'Failed';
                }

}else{
 	echo 'Request denied';
}
