<?php
session_start();
require_once 'config/connect.php';

//проверка авторизации пользователя
if (!isset($_SESSION['user_id'])) {
    header("Location: about.php");
    exit();
}

//получение информации о пользователе
$user_id = $_SESSION['user_id'];
$user_sql = "SELECT u.*, c.name as city_name FROM users u 
             LEFT JOIN cities c ON u.city_id = c.city_id 
             WHERE u.user_id = ?";
$stmt = mysqli_prepare($connect, $user_sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_result);

//получение клиник из города пользователя
$city_id = $_GET['city_id'] ?? $user['city_id'];
$clinics_sql = "SELECT * FROM clinics WHERE city_id = ?";
$stmt_clinics = mysqli_prepare($connect, $clinics_sql);
mysqli_stmt_bind_param($stmt_clinics, "i", $city_id);
mysqli_stmt_execute($stmt_clinics);
$clinics_result = mysqli_stmt_get_result($stmt_clinics);

//получение всех городов для фильтра
$cities_sql = "SELECT * FROM cities ORDER BY name";
$cities_result = mysqli_query($connect, $cities_sql);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="public/styles/clinics.css">
</head>
<body>
    <!-- <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <h1>МедПрофи</h1>
                </div>
                <nav class="nav-menu">
                    <ul>
                        <li><a href="about.php">Главная</a></li>
                        <li><a href="#profile">Профиль</a></li>
                        <li><a href="logout.php">Выйти</a></li>
                    </ul>
                </nav>
                <div class="user-info">
                    <span>Добро пожаловать, <?php echo htmlspecialchars($user['fullname']); ?>!</span>
                </div>
                <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
            </div>
        </div>
    </header> -->
    <?php
        $page_title = 'Клиники вашего города';
        require_once('header.php');
    ?>

    <!-- Основной контент -->
    <main class="clinics-page">
        <div class="container">
            <div class="page-header">
                <h1>Клиники в вашем городе</h1>
                <p>Вы находитесь в городе: <strong><?php echo htmlspecialchars($user['city_name']); ?></strong></p>
                
                <!-- Фильтр по городам -->
                <div class="city-filter">
                    <label for="citySelect">Показать клиники в другом городе:</label>
                    <select id="citySelect">
                        <option value="">Все города</option>
                        <?php while($city = mysqli_fetch_assoc($cities_result)): ?>
                            <option value="<?php echo $city['city_id']; ?>" 
                                <?php echo $city['city_id'] == $city_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($city['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <!-- Сетка клиник -->
            <div class="clinics-grid">
                <?php if (mysqli_num_rows($clinics_result) > 0): ?>
                    <?php while($clinic = mysqli_fetch_assoc($clinics_result)): ?>
                        <div class="clinic-card">
                            <div class="clinic-image">
                                <img src="<?php echo htmlspecialchars($clinic['image_url'] ?? 'public/images/clinicnone.png'); ?>" 
                                     alt="<?php echo htmlspecialchars($clinic['name']); ?>">
                            </div>
                            <div class="clinic-info">
                                <h3><?php echo htmlspecialchars($clinic['name']); ?></h3>
                                <p class="clinic-address">📍 <?php echo htmlspecialchars($clinic['address']); ?></p>
                                <p class="clinic-phone">📞 <?php echo htmlspecialchars($clinic['phone']); ?></p>
                                <p class="clinic-description"><?php echo htmlspecialchars($clinic['description']); ?></p>
                                
                                <div class="clinic-actions">
                                    <button class="btn-primary" onclick="window.location.href='doctors.php?clinic_id=<?php echo $clinic['clinic_id']; ?>'">
                                        Записаться на прием
                                    </button>
                                    <!-- <button class="btn-secondary">Подробнее</button> -->
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-clinics">
                        <h3>К сожалению, в выбранном городе пока нет клиник</h3>
                        <p>Попробуйте выбрать другой город или обратитесь в наш центральный офис</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php 
        require_once('footer.php');
    ?>
    
    <script>
        // Фильтр по городам
        document.getElementById('citySelect').addEventListener('change', function() {
            const cityId = this.value;
            if (cityId) {
                window.location.href = `clinics.php?city_id=${cityId}`;
            }
        });

        // Мобильное меню
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.querySelector('.nav-menu');
        
        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuBtn.classList.toggle('active');
        });
    </script>
</body>
</html>

<?php
mysqli_close($connect);
?>