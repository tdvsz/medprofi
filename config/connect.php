<?php
	$connect = mysqli_connect('localhost', 'root', 'root', 'medical_system');
	if(!$connect) {
		die("Ошибка: Не удалось подключиться к БД");
	}