<?php
session_start();
require_once 'config/connect.php';

// Проверяем, вошел ли пользователь и является ли работником
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'worker') {
    header("Location: about.php");
    exit();
}

$clinic_id = $_SESSION['user_clinic_id'];

// Обработка удаления талона
if (isset($_GET['delete_appointment'])) {
    $appointment_id = (int)$_GET['delete_appointment'];
    
    // Проверяем, что талон принадлежит врачу из клиники работника
    $check_sql = "SELECT a.appointment_id 
                  FROM appointments a
                  JOIN doctors d ON a.doctor_id = d.doctor_id
                  WHERE a.appointment_id = ? AND d.clinic_id = ?";
    $stmt = mysqli_prepare($connect, $check_sql);
    mysqli_stmt_bind_param($stmt, "ii", $appointment_id, $clinic_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        // Удаляем
        $delete_sql = "DELETE FROM appointments WHERE appointment_id = ?";
        $stmt_delete = mysqli_prepare($connect, $delete_sql);
        mysqli_stmt_bind_param($stmt_delete, "i", $appointment_id);
        mysqli_stmt_execute($stmt_delete);
        $_SESSION['message'] = "Талон успешно удален";
    } else {
        $_SESSION['error'] = "Талон не найден или у вас нет прав на его удаление";
    }
    header("Location: worker.php");
    exit();
}

// Поиск
$search = '';
$where_conditions = array("d.clinic_id = ?");
$params = array($clinic_id);
$types = "i";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $_GET['search'];
    $where_conditions[] = "(u.fullname LIKE ? OR d.fullname LIKE ? OR a.appointment_date LIKE ? OR a.appointment_time LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

$where_clause = implode(' AND ', $where_conditions);

// Запрос на получение талонов
$sql = "SELECT a.*, d.fullname as doctor_name, u.fullname as patient_name, u.phone as patient_phone
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.doctor_id
        JOIN users u ON a.user_id = u.user_id
        WHERE $where_clause
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = mysqli_prepare($connect, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$appointments = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Получаем информацию о клинике
$clinic_sql = "SELECT * FROM clinics WHERE clinic_id = ?";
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
    <title>Панель работника - МедПрофи</title>
    <link rel="stylesheet" href="public/styles/doctors.css">
    <style>
        .worker-container {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 30px;
            margin-top: 30px;
        }
        .worker-sidebar {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .worker-sidebar h3 {
            color: #2c7fb8;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2c7fb8;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
        }
        .sidebar-menu li {
            margin-bottom: 10px;
        }
        .sidebar-menu a {
            display: block;
            padding: 12px 15px;
            background: #f8f9fa;
            color: #333;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #2c7fb8;
            color: white;
        }
        .worker-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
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
        .appointments-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .appointments-table th,
        .appointments-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .appointments-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c7fb8;
        }
        .appointments-table tr:hover {
            background: #f5f9ff;
        }
        .delete-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
        }
        .delete-btn:hover {
            background: #c82333;
        }
        .no-appointments {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .clinic-info-box {
            background: #f0f8ff;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <h1>МедПрофи - Панель работника</h1>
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
                <h1>Управление талонами</h1>
                <div class="clinic-info-box">
                    <p><strong>Клиника:</strong> <?php echo htmlspecialchars($clinic['name']); ?></p>
                    <p><strong>Адрес:</strong> <?php echo htmlspecialchars($clinic['address']); ?></p>
                </div>
            </div>

            <div class="worker-container">
                <div class="worker-sidebar">
                    <h3>Меню</h3>
                    <ul class="sidebar-menu">
                        <li><a href="worker.php" class="active">📋 Талоны</a></li>
                        <li><a href="edit_clinic.php">🏢 Клиника</a></li>
                        <li><a href="worker_doctors.php">👨‍⚕️ Врачи</a></li>
                    </ul>
                </div>

                <div class="worker-content">
                    <form method="GET" class="search-form">
                        <input type="text" name="search" placeholder="Поиск по пациенту, врачу или дате..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit">🔍 Найти</button>
                        <?php if ($search): ?>
                            <a href="worker.php" class="btn-secondary">Сбросить</a>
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

                    <?php if (count($appointments) > 0): ?>
                        <table class="appointments-table">
                            <thead>
                                <tr>
                                    <th>Дата</th>
                                    <th>Время</th>
                                    <th>Пациент</th>
                                    <th>Телефон</th>
                                    <th>Врач</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $appointment): ?>
                                    <tr>
                                        <td><?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?></td>
                                        <td><?php echo substr($appointment['appointment_time'], 0, 5); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['patient_phone']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                        <td>
                                            <button class="delete-btn" onclick="if(confirm('Удалить талон?')) window.location.href='?delete_appointment=<?php echo $appointment['appointment_id']; ?>'">
                                                Удалить
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-appointments">
                            <h3>Нет записей на прием</h3>
                            <p>В вашей клинике пока нет забронированных талонов</p>
                        </div>
                    <?php endif; ?>
                </div>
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
    </script>
</body>
</html>
<?php mysqli_close($connect); ?>