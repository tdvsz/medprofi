<?php
session_start();
require_once 'config/connect.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: about.php");
    exit();
}

// Получение ID клиники
if (!isset($_GET['clinic_id'])) {
    header("Location: clinics.php");
    exit();
}

$clinic_id = (int)$_GET['clinic_id'];
$user_id = $_SESSION['user_id'];

// Параметры фильтрации из GET-запроса
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$specialty_filter = isset($_GET['specialty']) ? $_GET['specialty'] : '';
$experience_filter = isset($_GET['experience']) ? (int)$_GET['experience'] : 0;

// 1. Получаем информацию о клинике
$clinic_sql = "SELECT * FROM clinics WHERE clinic_id = ?";
$stmt_clinic = mysqli_prepare($connect, $clinic_sql);
mysqli_stmt_bind_param($stmt_clinic, "i", $clinic_id);
mysqli_stmt_execute($stmt_clinic);
$clinic = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_clinic));

if (!$clinic) {
    header("Location: clinics.php");
    exit();
}

// 2. Получаем список уникальных специальностей для этой клиники (для выпадающего списка)
$spec_sql = "SELECT DISTINCT specialty FROM doctors WHERE clinic_id = ? ORDER BY specialty";
$stmt_spec = mysqli_prepare($connect, $spec_sql);
mysqli_stmt_bind_param($stmt_spec, "i", $clinic_id);
mysqli_stmt_execute($stmt_spec);
$specialties_result = mysqli_stmt_get_result($stmt_spec);

// 3. Формируем основной SQL запрос для врачей с учетом фильтров
$doctors_sql = "SELECT * FROM doctors WHERE clinic_id = ?";
$params = [$clinic_id];
$types = "i";

if (!empty($search)) {
    $doctors_sql .= " AND fullname LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

if (!empty($specialty_filter)) {
    $doctors_sql .= " AND specialty = ?";
    $params[] = $specialty_filter;
    $types .= "s";
}

if ($experience_filter > 0) {
    $doctors_sql .= " AND experience >= ?";
    $params[] = $experience_filter;
    $types .= "i";
}

$doctors_sql .= " ORDER BY specialty, fullname";

$stmt_doctors = mysqli_prepare($connect, $doctors_sql);
mysqli_stmt_bind_param($stmt_doctors, $types, ...$params);
mysqli_stmt_execute($stmt_doctors);
$doctors_result = mysqli_stmt_get_result($stmt_doctors);

// Информация о пользователе для шапки
$user_sql = "SELECT fullname FROM users WHERE user_id = ?";
$stmt_user = mysqli_prepare($connect, $user_sql);
mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_user));
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Врачи - МедПрофи</title>
    <link rel="stylesheet" href="public/styles/doctors.css">
    <style>
        /* Дополнительные стили для фильтров */
        .filters-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        .filters-form .form-group {
            margin-bottom: 0;
        }
        .filters-form label {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
            display: block;
        }
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        .btn-reset {
            background-color: #f8f9fa;
            color: #333;
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 5px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-reset:hover {
            background-color: #e9ecef;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <h1>МедПрофи</h1>
                </div>
                <nav class="nav-menu">
                    <ul>
                        <li><a href="about.php">Главная</a></li>
                        <li><a href="clinics.php">Клиники</a></li>
                        <li><a href="logout.php">Выйти</a></li>
                    </ul>
                </nav>
                <div class="user-info">
                    <span>Добро пожаловать, <?php echo htmlspecialchars($user['fullname']); ?>!</span>
                </div>
                <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
            </div>
        </div>
    </header>

    <main class="doctors-page">
        <div class="container">
            <div class="page-header">
                <h1>Врачи клиники "<?php echo htmlspecialchars($clinic['name']); ?>"</h1>
                <p class="clinic-info">📍 <?php echo htmlspecialchars($clinic['address']); ?> | 📞 <?php echo htmlspecialchars($clinic['phone']); ?></p>
                <a href="clinics.php" class="back-btn">← Назад к клиникам</a>
            </div>

            <!-- Секция поиска и фильтрации -->
            <section class="filters-section">
                <form method="GET" class="filters-form">
                    <input type="hidden" name="clinic_id" value="<?php echo $clinic_id; ?>">
                    
                    <div class="form-group">
                        <label for="search">Поиск по ФИО</label>
                        <input type="text" name="search" id="search" placeholder="Имя врача..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>

                    <div class="form-group">
                        <label for="specialty">Специальность</label>
                        <select name="specialty" id="specialty">
                            <option value="">Все специальности</option>
                            <?php while($spec = mysqli_fetch_assoc($specialties_result)): ?>
                                <option value="<?php echo htmlspecialchars($spec['specialty']); ?>" 
                                    <?php echo ($specialty_filter == $spec['specialty']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($spec['specialty']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="experience">Стаж от (лет)</label>
                        <select name="experience" id="experience">
                            <option value="0">Любой стаж</option>
                            <option value="5" <?php echo ($experience_filter == 5) ? 'selected' : ''; ?>>Более 5 лет</option>
                            <option value="10" <?php echo ($experience_filter == 10) ? 'selected' : ''; ?>>Более 10 лет</option>
                            <option value="15" <?php echo ($experience_filter == 15) ? 'selected' : ''; ?>>Более 15 лет</option>
                            <option value="20" <?php echo ($experience_filter == 20) ? 'selected' : ''; ?>>Более 20 лет</option>
                        </select>
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn-primary" style="margin-top:0">Найти</button>
                        <a href="doctors.php?clinic_id=<?php echo $clinic_id; ?>" class="btn-reset">Сбросить</a>
                    </div>
                </form>
            </section>

            <!-- Сетка врачей -->
            <div class="doctors-grid">
                <?php if (mysqli_num_rows($doctors_result) > 0): ?>
                    <?php while($doctor = mysqli_fetch_assoc($doctors_result)): ?>
                        <div class="doctor-card">
                            <div class="doctor-image">
                                <img src="<?php echo htmlspecialchars($doctor['photo_url'] ?? 'public/images/doctornone.png'); ?>" 
                                     alt="<?php echo htmlspecialchars($doctor['fullname']); ?>">
                            </div>
                            <div class="doctor-info">
                                <h3><?php echo htmlspecialchars($doctor['fullname']); ?></h3>
                                <p class="doctor-specialty"><?php echo htmlspecialchars($doctor['specialty']); ?></p>
                                <?php if ($doctor['experience']): ?>
                                    <p class="doctor-experience">Стаж: <?php echo $doctor['experience']; ?> лет</p>
                                <?php endif; ?>
                                <?php if ($doctor['description']): ?>
                                    <p class="doctor-description"><?php echo htmlspecialchars($doctor['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="doctor-actions">
                                    <button class="btn-primary" onclick="window.location.href='appointment.php?doctor_id=<?php echo $doctor['doctor_id']; ?>'">
                                        Записаться на прием
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-doctors">
                        <h3>Врачи не найдены</h3>
                        <p>Попробуйте изменить параметры поиска или фильтрации</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php require_once('footer.php'); ?>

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