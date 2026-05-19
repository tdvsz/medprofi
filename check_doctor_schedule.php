<?php
require_once 'config/connect.php';

header('Content-Type: application/json');

$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$day_of_week = isset($_GET['day_of_week']) ? (int)$_GET['day_of_week'] : 0;

if ($doctor_id === 0 || $day_of_week === 0) {
    echo json_encode(['has_schedule' => false]);
    exit();
}

$sql = "SELECT COUNT(*) as count FROM doctor_schedules 
        WHERE doctor_id = ? AND day_of_week = ? AND is_working_day = 1";
$stmt = mysqli_prepare($connect, $sql);
mysqli_stmt_bind_param($stmt, "ii", $doctor_id, $day_of_week);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

echo json_encode(['has_schedule' => $data['count'] > 0]);

mysqli_close($connect);
?>