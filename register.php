<?php
require_once 'config/connect.php';

//получение данных из формы
$fullname = $_POST['fullname'];
$phone = $_POST['phone'];
$passwordhash = password_hash($_POST['password'], PASSWORD_DEFAULT);
$city_id = $_POST['city'];

//проверка существования пользователя по телефону
$check_user_sql = "SELECT user_id FROM users WHERE phone = ?";
$stmt_user = mysqli_prepare($connect, $check_user_sql);
mysqli_stmt_bind_param($stmt_user, "s", $phone);
mysqli_stmt_execute($stmt_user);
$user_result = mysqli_stmt_get_result($stmt_user);

if (mysqli_num_rows($user_result) > 0) {
    echo "Пользователь с таким телефоном уже существует";
} else {
    //добавление нового пользователя
    $sql = "INSERT INTO users (fullname, phone, passwordhash, city_id) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "sssi", $fullname, $phone, $passwordhash, $city_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $user_id = mysqli_insert_id($connect);
        
        session_start();
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_phone'] = $phone;
        $_SESSION['user_city'] = $city_id;
        
        header("Location: clinics.php?city_id=" . $city_id);
        exit();
    } else {
        echo "Ошибка при регистрации: " . mysqli_error($connect);
    }
}

mysqli_close($connect);
?>