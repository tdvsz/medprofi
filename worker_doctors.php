<?php
session_start();
require_once 'config/connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'worker') {
    header("Location: about.php");
    exit();
}

$clinic_id = $_SESSION['user_clinic_id'];

// Удаление врача
if (isset($_GET['delete_doctor'])) {
    $doctor_id = (int)$_GET['delete_doctor'];
    
    // Проверяем, что врач принадлежит клинике работника
    $check_sql = "SELECT doctor_id FROM doctors WHERE doctor_id = ? AND clinic_id = ?";
    $stmt = mysqli_prepare($connect, $check_sql);
    mysqli_stmt_bind_param($stmt, "ii", $doctor_id, $clinic_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        // Проверяем, есть ли у врача будущие записи
        $check_appointments = "SELECT appointment_id FROM appointments WHERE doctor_id = ? AND appointment_date >= CURDATE()";
        $stmt_check = mysqli_prepare($connect, $check_appointments);
        mysqli_stmt_bind_param($stmt_check, "i", $doctor_id);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);
        
        if (mysqli_stmt_num_rows($stmt_check) == 0) {
            // Удаляем врача
            $delete_sql = "DELETE FROM doctors WHERE doctor_id = ?";
            $stmt_delete = mysqli_prepare($connect, $delete_sql);
            mysqli_stmt_bind_param($stmt_delete, "i", $doctor_id);
            mysqli_stmt_execute($stmt_delete);
            $_SESSION['message'] = "Врач успешно удален";
        } else {
            $_SESSION['error'] = "Нельзя удалить врача, у которого есть будущие записи";
        }
    } else {
        $_SESSION['error'] = "Врач не найден или у вас нет прав на его удаление";
    }
    header("Location: worker_doctors.php");
    exit();
}

// Поиск врачей
$search = '';
$where_conditions = array("clinic_id = ?");
$params = array($clinic_id);
$types = "i";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $_GET['search'];
    $where_conditions[] = "(fullname LIKE ? OR specialty LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$where_clause = implode(' AND ', $where_conditions);

// Получаем список врачей
$sql = "SELECT * FROM doctors WHERE $where_clause ORDER BY specialty, fullname";
$stmt = mysqli_prepare($connect, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$doctors = mysqli_fetch_all($result, MYSQLI_ASSOC);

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
    <title>Управление врачами - МедПрофи</title>
    <link rel="stylesheet" href="public/styles/doctors.css">
    <style>
        .doctors-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .search-form input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .search-form button {
            background: #2c7fb8;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
        }
        .doctor-card {
            display: flex;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .doctor-image {
            width: 150px;
            height: 180px;
            flex-shrink: 0;
        }
        .doctor-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .doctor-details {
            flex: 1;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }
        .doctor-main-info {
            flex: 1;
        }
        .doctor-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        .btn-edit {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-add {
            background: #2c7fb8;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .work-hours {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 14px;
        }
        .work-hours span {
            display: block;
            margin-bottom: 3px;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <h1>Управление врачами</h1>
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
            <div class="doctors-header">
                <div>
                    <h1>Врачи клиники "<?php echo htmlspecialchars($clinic['name']); ?>"</h1>
                    <p>Управление врачами и их рабочим графиком</p>
                </div>
                <a href="edit_doctor.php" class="btn-add">+ Добавить врача</a>
            </div>

            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Поиск по имени или специальности..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">🔍 Найти</button>
                <?php if ($search): ?>
                    <a href="worker_doctors.php" class="btn-secondary">Сбросить</a>
                <?php endif; ?>
            </form>

            <?php if (isset($_SESSION['message'])): ?>
                <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (count($doctors) > 0): ?>
                <div class="doctors-list">
                    <?php foreach ($doctors as $doctor): ?>
                        <div class="doctor-card">
                            <div class="doctor-image">
                                <img src="<?php echo htmlspecialchars($doctor['photo_url'] ?? 'public/images/doctornone.png'); ?>" 
                                     alt="<?php echo htmlspecialchars($doctor['fullname']); ?>">
                            </div>
                            <div class="doctor-details">
                                <div class="doctor-main-info">
                                    <h3><?php echo htmlspecialchars($doctor['fullname']); ?></h3>
                                    <p class="doctor-specialty"><?php echo htmlspecialchars($doctor['specialty']); ?></p>
                                    <?php if ($doctor['experience']): ?>
                                        <p class="doctor-experience">Стаж: <?php echo $doctor['experience']; ?> лет</p>
                                    <?php endif; ?>
                                    <?php if ($doctor['description']): ?>
                                        <p class="doctor-description"><?php echo htmlspecialchars($doctor['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="doctor-actions">
                                    <a href="edit_doctor.php?doctor_id=<?php echo $doctor['doctor_id']; ?>" class="btn-edit">
                                        Редактировать
                                    </a>
                                    <button class="btn-delete" onclick="if(confirm('Удалить врача? Все его будущие записи будут отменены.')) window.location.href='?delete_doctor=<?php echo $doctor['doctor_id']; ?>'">
                                        Удалить
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-doctors">
                    <h3>В клинике пока нет врачей</h3>
                    <p>Добавьте первого врача, нажав кнопку "Добавить врача"</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.querySelector('.nav-menu');
        
        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuBtn.classList.toggle('active');
        });
    </script>
</body>
</html>
<?php mysqli_close($connect); ?>