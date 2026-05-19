<?php
require_once 'config/connect.php';

//плучение списка городов из бд
$sql = "SELECT city_id, name FROM cities ORDER BY name";
$result = mysqli_query($connect, $sql);

$cities = array();

if (!$result) {
    die("Ошибка запроса: " . mysqli_error($connect));
}

if (mysqli_num_rows($result) > 0) {
    while($row = mysqli_fetch_assoc($result)) {
        $cities[] = $row;
    }
}

//возврат в виде json
header('Content-Type: application/json');
echo json_encode($cities, JSON_UNESCAPED_UNICODE);

mysqli_close($connect);
?>