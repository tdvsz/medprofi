<?php
session_start();
require_once 'config/connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: about.php");
    exit();
}

// Получаем данные из GET-параметров
$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$appointment_date = isset($_GET['date']) ? $_GET['date'] : '';
$appointment_time = isset($_GET['time']) ? $_GET['time'] : '';

// Получаем информацию о враче
$doctor_name = "Неизвестный врач";
$doctor_specialty = "";
if ($doctor_id > 0) {
    $doctor_sql = "SELECT fullname, specialty FROM doctors WHERE doctor_id = ?";
    $stmt = mysqli_prepare($connect, $doctor_sql);
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($doc = mysqli_fetch_assoc($result)) {
        $doctor_name = htmlspecialchars($doc['fullname']);
        $doctor_specialty = htmlspecialchars($doc['specialty']);
    }
}

// Получаем информацию о пользователе
$user_id = $_SESSION['user_id'];
$user_sql = "SELECT fullname FROM users WHERE user_id = ?";
$stmt_user = mysqli_prepare($connect, $user_sql);
mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$user_result = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($user_result);

// Форматируем дату
$display_date = date('d.m.Y', strtotime($appointment_date));

// Генерируем изображение с помощью GD
$width = 600;
$height = 400;
$image = imagecreate($width, $height);

// Цвета
$background = imagecolorallocate($image, 102, 126, 234); // Синий
$white = imagecolorallocate($image, 255, 255, 255);
$light_blue = imagecolorallocate($image, 118, 75, 162); // Фиолетовый

// Заполняем фон градиентом (простой вариант)
imagefilledrectangle($image, 0, 0, $width, $height, $background);

// Заголовок
imagestring($image, 5, 200, 50, "Талон на прием", $white);

// Информация
$info = [
    "Пациент: " . $user['fullname'],
    "Врач: " . $doctor_name,
    "Специальность: " . $doctor_specialty,
    "Дата: " . $display_date,
    "Время: " . $appointment_time
];

$y = 120;
foreach ($info as $text) {
    imagestring($image, 4, 60, $y, $text, $white);
    $y += 50;
}

// Подпись
imagestring($image, 3, 200, $y + 40, "МедПрофи", $white);
imagestring($image, 2, 180, $y + 70, date('d.m.Y H:i'), $light_blue);

// Отправляем заголовки и изображение
header('Content-Type: image/png');
header('Content-Disposition: attachment; filename="talon_' . $user['fullname'] . '_' . $display_date . '_' . $appointment_time . '.png"');
imagepng($image);
imagedestroy($image);
exit;
?>