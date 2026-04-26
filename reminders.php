<?php
header('Content-Type: application/json');
require 'db.php';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if($action==='list'){
    $stmt=$pdo->query("SELECT r.*,p.name as patient_name FROM reminders r JOIN patients p ON r.patient_id=p.id WHERE r.sent=0 AND r.send_at<=NOW() ORDER BY r.send_at ASC");
    echo json_encode(['status'=>'success','data'=>$stmt->fetchAll()]); exit;
}

if($action==='send'){
    $stmt=$pdo->query("SELECT r.*,p.phone,p.email,p.name as patient_name FROM reminders r JOIN patients p ON r.patient_id=p.id WHERE r.sent=0 AND r.send_at<=NOW()");
    $reminders=$stmt->fetchAll();
    foreach($reminders as $r){
        $message = $r['message'];
        $phone = $r['phone'];
        $email = $r['email'];
        // TODO: send SMS using Twilio or Email using PHPMailer
        // Example:
        // send_sms($phone,$message);
        // send_email($email,"Medicine Reminder",$message);
        $update=$pdo->prepare("UPDATE reminders SET sent=1 WHERE id=?");
        $update->execute([$r['id']]);
    }
    echo json_encode(['status'=>'success','sent_count'=>count($reminders)]);
}
?>
