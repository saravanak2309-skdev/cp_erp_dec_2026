<?php
session_start();
require __DIR__ . '/require_login.php';
include '../connect_db.php';
header('Content-Type: application/json');
$action = $_GET['action'] ?? '';

$col_check = $connection->query("SHOW COLUMNS FROM user_master LIKE 'is_hidden'");
if ($col_check->num_rows == 0) {
    $connection->query("ALTER TABLE user_master ADD COLUMN is_hidden TINYINT(1) NOT NULL DEFAULT 0");
}

$sess_user_type = $_SESSION['user_type'] ?? '';
$is_admin = ($sess_user_type == 'ADMIN' || $sess_user_type == 'SUPERADMIN');

if ($action == 'read') {
    $show_hidden = ($_GET['show_hidden'] ?? '0') == '1' && $is_admin;
    $sql = "SELECT * FROM user_master";
    if (!$show_hidden) {
        $sql .= " WHERE is_hidden = 0";
    }
    $stmt = $connection->query($sql);
    $data = [];
    while ($row = $stmt->fetch_assoc()) {
        $data[] = array_map('strval', $row);
    }
    echo json_encode($data);
}
elseif ($action == 'create') {
    $data = cp_sql_safe(json_decode(file_get_contents('php://input'), true));
	$error=false;
	$sql="SELECT * from user_master where user_name='".$data['username']."'";	 
	if($query=mysqli_query($connection,$sql))
	{
		if(mysqli_num_rows($query)>0)
		{ 
			echo json_encode(['status'=>'User Name Already Exists']);
			return;
		} 
	}	 
	 
    $sql="INSERT INTO user_master (user_name,pass_word,user_type,user_display_name) VALUES('".$data['username']."','".$data['password']."','".$data['usertype']."','".$data['displayname']."')";
			   mysqli_query($connection,$sql);
	echo json_encode(['status'=>'Success']);
			//echo "Success";
	 
}
elseif ($action == 'update') {
	 $data = cp_sql_safe(json_decode(file_get_contents('php://input'), true));
  
     $sql="UPDATE user_master SET  pass_word='".$data['password']."', user_type='".$data['usertype']."', user_display_name='".$data['displayname']."' WHERE user_name='".$data['username']."'" ; 
	 mysqli_query($connection,$sql);
   echo json_encode(['status'=>'Success']);
}
elseif ($action == 'delete') { 
	$sql="DELETE FROM  user_master where user_name='".cp_sql_safe($_GET['code'])."'";
	mysqli_query($connection,$sql); 
     
    echo json_encode(['status'=>'ok']);
}
elseif ($action == 'editrow') {
	$id = cp_sql_safe($_GET['code']);
	$data = [];
	$stmt = $connection->query("SELECT * FROM user_master where user_name='".$id."'");
     while ($row = $stmt->fetch_assoc()) {

		$data[] = array_map('strval', $row);
    }
    echo json_encode($data);

}
elseif ($action == 'toggle_hide') {
    if (!$is_admin) {
        echo json_encode(['status' => 'Access Denied']);
        exit;
    }
    $code = mysqli_real_escape_string($connection, $_GET['code'] ?? '');
    $connection->query("UPDATE user_master SET is_hidden = IF(is_hidden=1, 0, 1) WHERE user_name='" . $code . "'");
    echo json_encode(['status' => 'Success']);
}
?>