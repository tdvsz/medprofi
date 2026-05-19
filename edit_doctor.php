<?php
session_start();
require_once 'config/connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'worker') {
    header("Location: about.php");
    exit();
}

$clinic_id = $_SESSION['user_clinic_id'];
$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'];
    $specialty = $_POST['specialty'];
    $description = $_POST['description'];
    $experience = (int)$_POST['experience'];

    // Обработка фото
    $photo_url = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['photo']['type'];

        if (in_array($file_type, $allowed_types)) {
            $target_dir = "public/images/";
            $filename = uniqid() . '_' . basename($_FILES["photo"]["name"]);
            $target_file = $target_dir . $filename;

            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
                $photo_url = $target_file;
            }
        }
    }

    // Сохраняем или обновляем врача
    if ($doctor_id > 0) {
        // Обновление существующего врача
        $update_sql = "UPDATE doctors SET fullname = ?, specialty = ?, description = ?, 
                       experience = ?, photo_url = COALESCE(?, photo_url) WHERE doctor_id = ? AND clinic_id = ?";
        $stmt = mysqli_prepare($connect, $update_sql);
        mysqli_stmt_bind_param(
            $stmt,
            "sssissi",
            $fullname,
            $specialty,
            $description,
            $experience,
            $photo_url,
            $doctor_id,
            $clinic_id
        );
    } else {
        // Добавление нового врача
        $insert_sql = "INSERT INTO doctors (clinic_id, fullname, specialty, description, experience, photo_url) 
                       VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($connect, $insert_sql);
        mysqli_stmt_bind_param(
            $stmt,
            "isssis",
            $clinic_id,
            $fullname,
            $specialty,
            $description,
            $experience,
            $photo_url
        );
    }

    mysqli_stmt_execute($stmt);

    // Получаем ID врача (если это новый врач)
    if ($doctor_id == 0) {
        $doctor_id = mysqli_insert_id($connect);
    }

    // Обработка расписания
    $days_of_week = ['Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье'];

    // Удаляем старое расписание
    $delete_sql = "DELETE FROM doctor_schedules WHERE doctor_id = ?";
    $stmt_delete = mysqli_prepare($connect, $delete_sql);
    mysqli_stmt_bind_param($stmt_delete, "i", $doctor_id);
    mysqli_stmt_execute($stmt_delete);

    // Добавляем новое расписание
    foreach ($days_of_week as $index => $day) {
        $day_num = $index + 1;

        if (isset($_POST["day_{$day_num}_working"]) && $_POST["day_{$day_num}_working"] == '1') {
            $start_time = $_POST["day_{$day_num}_start"];
            $end_time = $_POST["day_{$day_num}_end"];
            $duration = (int)$_POST["day_{$day_num}_duration"];
            $break_start = !empty($_POST["day_{$day_num}_break_start"]) ? $_POST["day_{$day_num}_break_start"] : null;
            $break_end = !empty($_POST["day_{$day_num}_break_end"]) ? $_POST["day_{$day_num}_break_end"] : null;

            $schedule_sql = "INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, 
                           break_start_time, break_end_time, appointment_duration, is_working_day) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
            $stmt_schedule = mysqli_prepare($connect, $schedule_sql);
            mysqli_stmt_bind_param(
                $stmt_schedule,
                "isssssi",
                $doctor_id,
                $day_num,
                $start_time,
                $end_time,
                $break_start,
                $break_end,
                $duration
            );
            mysqli_stmt_execute($stmt_schedule);
        }
    }

    $_SESSION['message'] = $doctor_id ? "Данные врача обновлены" : "Врач успешно добавлен";
    header("Location: worker_doctors.php");
    exit();
}

// Загружаем данные врача (если редактирование)
$doctor = null;
if ($doctor_id > 0) {
    $sql = "SELECT * FROM doctors WHERE doctor_id = ? AND clinic_id = ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $doctor_id, $clinic_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $doctor = mysqli_fetch_assoc($result);

    // Загружаем расписание врача
    $schedule_sql = "SELECT * FROM doctor_schedules WHERE doctor_id = ?";
    $stmt_schedule = mysqli_prepare($connect, $schedule_sql);
    mysqli_stmt_bind_param($stmt_schedule, "i", $doctor_id);
    mysqli_stmt_execute($stmt_schedule);
    $schedule_result = mysqli_stmt_get_result($stmt_schedule);
    $schedules = [];
    while ($row = mysqli_fetch_assoc($schedule_result)) {
        $schedules[$row['day_of_week']] = $row;
    }
}

// Получаем информацию о клинике
$clinic_sql = "SELECT name FROM clinics WHERE clinic_id = ?";
$stmt_clinic = mysqli_prepare($connect, $clinic_sql);
mysqli_stmt_bind_param($stmt_clinic, "i", $clinic_id);
mysqli_stmt_execute($stmt_clinic);
$clinic_result = mysqli_stmt_get_result($stmt_clinic);
$clinic = mysqli_fetch_assoc($clinic_result);
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $doctor_id ? 'Редактирование врача' : 'Добавление врача'; ?> - МедПрофи</title>
    <link rel="stylesheet" href="public/styles/doctors.css">
    <style>
        .edit-form {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .image-preview {
            width: 200px;
            height: 250px;
            margin-bottom: 10px;
            border: 2px dashed #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }

        .time-inputs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .time-inputs input {
            width: 100%;
        }

        .btn-primary {
            background: #2c7fb8;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
            margin-top: 10px;
        }

        .btn-primary:hover {
            background: #1d5a8a;
        }

        .break-toggle {
            margin-top: 10px;
        }

        .break-fields {
            margin-top: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            display: none;
        }

        .break-fields.active {
            display: block;
        }

        .day-schedule {
            margin-bottom: 15px;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            background: white;
        }

        .day-header {
            margin-bottom: 10px;
            font-size: 16px;
        }

        .day-header label {
            display: flex;
            align-items: center;
            cursor: pointer;
        }

        .day-header input[type="checkbox"] {
            margin-right: 10px;
            width: 16px;
            height: 16px;
        }

        .day-fields {
            border-left: 3px solid #2c7fb8;
            padding-left: 15px;
        }

        .break-section {
            margin-top: 15px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 3px;
        }
    </style>
</head>

<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <h1><?php echo $doctor_id ? 'Редактирование врача' : 'Добавление врача'; ?></h1>
                </div>
                <nav class="nav-menu">
                    <ul>
                        <li><a href="worker.php">Талоны</a></li>
                        <li><a href="edit_clinic.php">Клиника</a></li>
                        <li><a href="worker_doctors.php">Врачи</a></li>
                        <li><a href="logout.php">Выйти</a></li>
                    </ul>
                </nav>
                <div class="user-info">
                    <span>Работник: <?php echo htmlspecialchars($_SESSION['user_fullname']); ?></span>
                </div>
                <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
            </div>
        </div>
    </header>

    <main class="doctors-page">
        <div class="container">
            <div class="page-header">
                <h1><?php echo $doctor_id ? 'Редактирование данных врача' : 'Добавление нового врача'; ?></h1>
                <p>Клиника: <?php echo htmlspecialchars($clinic['name']); ?></p>
                <a href="worker_doctors.php" class="back-btn">← Назад к списку врачей</a>
            </div>

            <div class="edit-form">
                <?php if (isset($_SESSION['message'])): ?>
                    <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                        <?php echo $_SESSION['message'];
                        unset($_SESSION['message']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="fullname">ФИО врача *</label>
                            <input type="text" id="fullname" name="fullname"
                                value="<?php echo $doctor ? htmlspecialchars($doctor['fullname']) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="specialty">Специальность *</label>
                            <input type="text" id="specialty" name="specialty"
                                value="<?php echo $doctor ? htmlspecialchars($doctor['specialty']) : ''; ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="experience">Стаж (лет)</label>
                            <input type="number" id="experience" name="experience" min="0"
                                value="<?php echo $doctor ? $doctor['experience'] : '0'; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Описание (образование, достижения)</label>
                        <textarea id="description" name="description"><?php echo $doctor ? htmlspecialchars($doctor['description']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <h3>Расписание работы</h3>
                        <p>Укажите рабочие часы для каждого дня недели</p>

                        <?php
                        $days_of_week = [
                            1 => 'Понедельник',
                            2 => 'Вторник',
                            3 => 'Среда',
                            4 => 'Четверг',
                            5 => 'Пятница',
                            6 => 'Суббота',
                            7 => 'Воскресенье'
                        ];

                        foreach ($days_of_week as $day_num => $day_name):
                            $schedule = $schedules[$day_num] ?? null;
                            $is_working = $schedule ? 1 : 0;
                            $start_time = $schedule['start_time'] ?? '09:00';
                            $end_time = $schedule['end_time'] ?? '17:00';
                            $duration = $schedule['appointment_duration'] ?? 30;
                            $break_start = $schedule['break_start_time'] ?? '';
                            $break_end = $schedule['break_end_time'] ?? '';
                        ?>
                            <div class="day-schedule">
                                <div class="day-header">
                                    <label>
                                        <input type="checkbox" name="day_<?php echo $day_num; ?>_working" value="1"
                                            <?php echo $is_working ? 'checked' : ''; ?>
                                            class="day-working-toggle">
                                        <strong><?php echo $day_name; ?></strong>
                                    </label>
                                </div>

                                <div class="day-fields" style="display: <?php echo $is_working ? 'block' : 'none'; ?>; margin-left: 20px;">
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                        <div>
                                            <label>Начало работы:</label>
                                            <input type="time" name="day_<?php echo $day_num; ?>_start"
                                                value="<?php echo substr($start_time, 0, 5); ?>" class="day-field">
                                        </div>
                                        <div>
                                            <label>Окончание работы:</label>
                                            <input type="time" name="day_<?php echo $day_num; ?>_end"
                                                value="<?php echo substr($end_time, 0, 5); ?>" class="day-field">
                                        </div>
                                    </div>

                                    <div style="margin-bottom: 10px;">
                                        <label>Длительность приема (минут):</label>
                                        <select name="day_<?php echo $day_num; ?>_duration" class="day-field">
                                            <option value="15" <?php echo $duration == 15 ? 'selected' : ''; ?>>15 мин</option>
                                            <option value="20" <?php echo $duration == 20 ? 'selected' : ''; ?>>20 мин</option>
                                            <option value="30" <?php echo $duration == 30 ? 'selected' : ''; ?>>30 мин</option>
                                            <option value="45" <?php echo $duration == 45 ? 'selected' : ''; ?>>45 мин</option>
                                            <option value="60" <?php echo $duration == 60 ? 'selected' : ''; ?>>60 мин</option>
                                        </select>
                                    </div>

                                    <div class="break-section">
                                        <label>
                                            <input type="checkbox" class="break-toggle"
                                                data-day="<?php echo $day_num; ?>"
                                                <?php echo !empty($break_start) ? 'checked' : ''; ?>>
                                            Установить перерыв
                                        </label>

                                        <div class="break-times" style="display: <?php echo !empty($break_start) ? 'block' : 'none'; ?>; 
                     margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                                <div>
                                                    <label>Начало перерыва:</label>
                                                    <input type="time" name="day_<?php echo $day_num; ?>_break_start"
                                                        value="<?php echo $break_start ? substr($break_start, 0, 5) : '13:00'; ?>"
                                                        class="day-field break-field">
                                                </div>
                                                <div>
                                                    <label>Окончание перерыва:</label>
                                                    <input type="time" name="day_<?php echo $day_num; ?>_break_end"
                                                        value="<?php echo $break_end ? substr($break_end, 0, 5) : '14:00'; ?>"
                                                        class="day-field break-field">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <hr style="margin: 10px 0;">
                        <?php endforeach; ?>
                    </div>

                    <div class="form-group">
                        <label>Фотография врача</label>
                        <div class="image-preview">
                            <?php if ($doctor && $doctor['photo_url']): ?>
                                <img src="<?php echo htmlspecialchars($doctor['photo_url']); ?>" alt="Текущее фото">
                            <?php else: ?>
                                <span>Нет фото</span>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="photo" accept="image/*">
                        <small>Загрузите фото врача (JPG, PNG, GIF)</small>
                    </div>

                    <button type="submit" class="btn-primary">
                        <?php echo $doctor_id ? 'Сохранить изменения' : 'Добавить врача'; ?>
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script>
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.querySelector('.nav-menu');

        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuBtn.classList.toggle('active');
        });

        // Предпросмотр изображения
        const photoInput = document.querySelector('input[name="photo"]');
        const photoPreview = document.querySelector('.image-preview');

        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    photoPreview.innerHTML = `<img src="${e.target.result}" alt="Предпросмотр">`;
                }
                reader.readAsDataURL(file);
            }
        });

        // Добавить в script секцию
        // Управление отображением полей дня
        document.querySelectorAll('.day-working-toggle').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const dayFields = this.closest('.day-schedule').querySelector('.day-fields');
                const dayInputs = dayFields.querySelectorAll('.day-field');

                if (this.checked) {
                    dayFields.style.display = 'block';
                    dayInputs.forEach(input => input.disabled = false);
                } else {
                    dayFields.style.display = 'none';
                    dayInputs.forEach(input => input.disabled = true);
                }
            });
        });

        // Управление перерывом
        document.querySelectorAll('.break-toggle').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const dayNum = this.getAttribute('data-day');
                const breakTimes = this.closest('.break-section').querySelector('.break-times');
                const breakInputs = breakTimes.querySelectorAll('.break-field');

                if (this.checked) {
                    breakTimes.style.display = 'block';
                    breakInputs.forEach(input => input.disabled = false);
                } else {
                    breakTimes.style.display = 'none';
                    breakInputs.forEach(input => {
                        input.disabled = true;
                        input.value = '';
                    });
                }
            });
        });

        // Валидация времени
        document.querySelector('form').addEventListener('submit', function(e) {
            let isValid = true;

            // Проверяем каждый день
            for (let day = 1; day <= 7; day++) {
                const isWorking = document.querySelector(`input[name="day_${day}_working"]`);

                if (isWorking && isWorking.checked) {
                    const startTime = document.querySelector(`input[name="day_${day}_start"]`).value;
                    const endTime = document.querySelector(`input[name="day_${day}_end"]`).value;

                    if (startTime >= endTime) {
                        alert(`Ошибка в ${getDayName(day)}: Время окончания должно быть позже времени начала`);
                        isValid = false;
                        break;
                    }

                    // Проверка перерыва
                    const breakToggle = document.querySelector(`input[data-day="${day}"].break-toggle`);
                    if (breakToggle && breakToggle.checked) {
                        const breakStart = document.querySelector(`input[name="day_${day}_break_start"]`).value;
                        const breakEnd = document.querySelector(`input[name="day_${day}_break_end"]`).value;

                        if (!breakStart || !breakEnd) {
                            alert(`Ошибка в ${getDayName(day)}: Укажите время начала и окончания перерыва`);
                            isValid = false;
                            break;
                        }

                        if (breakStart >= breakEnd) {
                            alert(`Ошибка в ${getDayName(day)}: Время окончания перерыва должно быть позже времени начала`);
                            isValid = false;
                            break;
                        }

                        if (breakStart < startTime || breakEnd > endTime) {
                            alert(`Ошибка в ${getDayName(day)}: Перерыв должен быть в пределах рабочего времени`);
                            isValid = false;
                            break;
                        }
                    }
                }
            }

            if (!isValid) {
                e.preventDefault();
            }
        });

        function getDayName(dayNum) {
            const days = {
                1: 'Понедельник',
                2: 'Вторник',
                3: 'Среда',
                4: 'Четверг',
                5: 'Пятница',
                6: 'Суббота',
                7: 'Воскресенье'
            };
            return days[dayNum] || 'День';
        }

        // Валидация всей формы
        document.querySelector('form').addEventListener('submit', function(e) {
            if (!validateBreakTimes()) {
                e.preventDefault();
            }
        });
    </script>
</body>

</html>
<?php mysqli_close($connect); ?>