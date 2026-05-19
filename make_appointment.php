<?php
session_start();
require_once 'config/connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: about.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = (int)$_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $patient_notes = $_POST['patient_notes'];
    $user_id = $_SESSION['user_id'];

    if (empty($doctor_id) || empty($appointment_date) || empty($appointment_time)) {
        $_SESSION['error_message'] = "Пожалуйста, выберите врача, дату и время приема.";
        header("Location: appointment.php?doctor_id=" . $doctor_id);
        exit();
    }

    $check_sql = "SELECT appointment_id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?";
    $stmt_check = mysqli_prepare($connect, $check_sql);
    mysqli_stmt_bind_param($stmt_check, "iss", $doctor_id, $appointment_date, $appointment_time);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);

    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        $_SESSION['error_message'] = "Выбранное время уже занято. Пожалуйста, выберите другое время.";
        header("Location: appointment.php?doctor_id=" . $doctor_id . "&date=" . $appointment_date);
        exit();
    }

    $sql_insert = "INSERT INTO appointments (doctor_id, user_id, appointment_date, appointment_time, notes) VALUES (?, ?, ?, ?, ?)";
    $stmt_insert = mysqli_prepare($connect, $sql_insert);
    mysqli_stmt_bind_param($stmt_insert, "iissi", $doctor_id, $user_id, $appointment_date, $appointment_time, $patient_notes);

    if (mysqli_stmt_execute($stmt_insert)) {
        $_SESSION['success_message'] = "Вы успешно записаны на прием!";
        header("Location: confirmation.php?doctor_id=" . $doctor_id . "&date=" . $appointment_date . "&time=" . $appointment_time);
        exit();
    } else {
        $_SESSION['error_message'] = "Ошибка при записи на прием: " . mysqli_error($connect);
        header("Location: appointment.php?doctor_id=" . $doctor_id . "&date=" . $appointment_date);
        exit();
    }

    mysqli_close($connect);
} else {
    header("Location: about.php");
    exit();
}
?>