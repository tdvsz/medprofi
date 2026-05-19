<?php
session_start();

//обработка формы входва
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone']) && isset($_POST['password'])) {
    require_once 'config/connect.php';

    $phone = $_POST['phone'];
    $password = $_POST['password'];

    //поиск пользователя по телефону
    $sql = "SELECT * FROM users WHERE phone = ?";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, "s", $phone);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        //проверка пароля
        if (password_verify($password, $user['passwordhash'])) {
            //успешный вход
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['user_city'] = $user['city_id'];
            $_SESSION['user_fullname'] = $user['fullname'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_clinic_id'] = $user['clinic_id'];

            // Переход в зависимости от роли
            if ($user['role'] == 'worker') {
                header("Location: worker.php");
            } else {
                header("Location: clinics.php?city_id=" . $user['city_id']);
            }
            exit();
        } else {
            $login_error = "Неверный пароль";
        }
    } else {
        $login_error = "Пользователь с таким телефоном не найден";
    }

    mysqli_close($connect);

    // Запись в лог неудачных попыток
$log_message = date('Y-m-d H:i:s') . " - Неудачная попытка входа: $phone - " . $_SERVER['REMOTE_ADDR'];
file_put_contents('logs/login_attempts.log', $log_message . PHP_EOL, FILE_APPEND);
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>МедПрофи - Сеть частных клиник</title>
    <link rel="stylesheet" href="public/styles/about.css">
    <link type="image/x-icon" href="public/images/favicon.ico" rel="shortcut icon">
</head>

<body>
    <!-- Шапка сайта -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <h1>МедПрофи</h1>
                </div>
                <nav class="nav-menu">
                    <ul>
                        <li><a href="#about">О компании</a></li>
                        <li><a href="#advantages">Преимущества</a></li>
                        <li><a href="#clinics">Наши клиники</a></li>
                        <li><a href="#contacts">Контакты</a></li>
                    </ul>
                </nav>
                <button class="register-btn" id="openRegisterBtn">Зарегистрироваться</button>
                <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
            </div>
        </div>
    </header>

    <!-- Модальное окно регистрации -->
    <div class="modal" id="registerModal">
        <div class="modal-content">
            <span class="close-btn" id="closeRegisterBtn">&times;</span>
            <h2 class="form-title">Регистрация</h2>
            <form id="registerForm" action="register.php" method="POST">
                <div class="form-group">
                    <label for="fullname">ФИО</label>
                    <input type="text" id="fullname" name="fullname" required>
                </div>
                <div class="form-group">
                    <label for="phone">Телефон</label>
                    <input type="tel" id="phone" name="phone" required>
                </div>
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="city">Город</label>
                    <select id="city" name="city" required>
                        <option value="">Выберите город</option>
                        <!-- Города будут загружены из БД -->
                    </select>
                </div>
                <button type="submit" class="submit-btn">Зарегистрироваться</button>
            </form>
            <div class="switch-form">
                Уже есть аккаунт? <a id="switchToLogin">Войти</a>
            </div>
        </div>
    </div>

    <!-- Модальное окно входа -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <span class="close-btn" id="closeLoginBtn">&times;</span>
            <h2 class="form-title">Вход в аккаунт</h2>

            <?php if (isset($login_error)): ?>
                <div class="error-message" style="background-color: #ffebee; color: #c62828; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center;">
                    <?php echo htmlspecialchars($login_error); ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" method="POST">
                <div class="form-group">
                    <label for="phone">Телефон</label>
                    <input type="tel" id="phone" name="phone" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Пароль</label>
                    <input type="password" id="loginPassword" name="password" required>
                </div>
                <button type="submit" class="submit-btn">Войти</button>
            </form>
            <div class="switch-form">
                Нет аккаунта? <a id="switchToRegister">Зарегистрироваться</a>
            </div>
        </div>
    </div>

    <!-- Герой-секция -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h2>МедПрофи - забота о вашем здоровье</h2>
                <p>Сеть частных клиник с современным оборудованием и квалифицированными специалистами. Мы предоставляем полный спектр медицинских услуг для всей семьи.</p>
                <button class="cta-btn">Узнать больше</button>
            </div>
        </div>
    </section>

    <!-- О компании -->
    <section class="about" id="about">
        <div class="container">
            <h2 class="section-title">О компании</h2>
            <div class="about-content">
                <div class="about-text">
                    <h3>МедПрофи - лидер в сфере частной медицины</h3>
                    <p>Наша компания была основана в 2005 году с целью предоставления высококачественных медицинских услуг в комфортных условиях. За годы работы мы выросли в крупнейшую сеть частных клиник в регионе.</p>
                    <p>Сегодня МедПрофи - это 15 современных медицинских центров, оснащенных передовым диагностическим и лечебным оборудованием. В наших клиниках работают более 500 высококвалифицированных специалистов, включая врачей высшей категории и кандидатов медицинских наук.</p>
                    <p>Мы постоянно развиваемся, внедряем новые технологии и методики лечения, чтобы предоставлять нашим пациентам медицинскую помощь на уровне мировых стандартов.</p>
                </div>
                <div class="about-image">
                    <img src="public/images/about1.webp" alt="Современная клиника МедПрофи">
                </div>
            </div>
        </div>
    </section>

    <!-- Преимущества -->
    <section class="advantages" id="advantages">
        <div class="container">
            <h2 class="section-title">Наши преимущества</h2>
            <div class="advantages-grid">
                <div class="advantage-card">
                    <div class="advantage-icon">⚕️</div>
                    <h3>Высококвалифицированные врачи</h3>
                    <p>В нашей сети работают только опытные специалисты с подтвержденной квалификацией и регулярным повышением квалификации.</p>
                </div>
                <div class="advantage-card">
                    <div class="advantage-icon">🔬</div>
                    <h3>Современное оборудование</h3>
                    <p>Мы используем передовое медицинское оборудование от ведущих мировых производителей для точной диагностики и эффективного лечения.</p>
                </div>
                <div class="advantage-card">
                    <div class="advantage-icon">⏱️</div>
                    <h3>Минимальное время ожидания</h3>
                    <p>Запись на удобное время, отсутствие очередей и быстрое обслуживание - мы ценим ваше время.</p>
                </div>
                <div class="advantage-card">
                    <div class="advantage-icon">💳</div>
                    <h3>Доступные цены</h3>
                    <p>Мы предлагаем конкурентные цены на все виды медицинских услуг и различные программы лояльности для наших пациентов.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Клиники -->
    <section class="clinics" id="clinics">
        <div class="container">
            <h2 class="section-title">Наши клиники</h2>
            <div class="clinics-grid">
                <div class="clinic-card">
                    <div class="clinic-image">
                        <img src="public/images/grodno1.png" alt="">
                    </div>
                    <div class="clinic-info">
                        <h3>МедПрофи Центр</h3>
                        <p>г. Минск, ул. Пулихова, 10</p>
                    </div>
                </div>
                <div class="clinic-card">
                    <div class="clinic-image">
                        <img src="public/images/grodno1.png" alt="">
                    </div>
                    <div class="clinic-info">
                        <h3>МедПрофи Центр</h3>
                        <p>г. Минск, ул. Пулихова, 10</p>
                    </div>
                </div>
                <div class="clinic-card">
                    <div class="clinic-image">
                        <img src="public/images/grodno1.png" alt="">
                    </div>
                    <div class="clinic-info">
                        <h3>МедПрофи Центр</h3>
                        <p>г. Минск, ул. Пулихова, 10</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php require_once('footer.php'); ?>

    <script>
        // Элементы модальных окон
        const registerModal = document.getElementById('registerModal');
        const loginModal = document.getElementById('loginModal');
        const openRegisterBtn = document.getElementById('openRegisterBtn');
        const closeRegisterBtn = document.getElementById('closeRegisterBtn');
        const closeLoginBtn = document.getElementById('closeLoginBtn');
        const switchToLogin = document.getElementById('switchToLogin');
        const switchToRegister = document.getElementById('switchToRegister');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.querySelector('.nav-menu');

        // Открытие модального окна регистрации
        openRegisterBtn.addEventListener('click', () => {
            registerModal.style.display = 'flex';
            loadCities();
        });

        // Закрытие модальных окон
        closeRegisterBtn.addEventListener('click', () => {
            registerModal.style.display = 'none';
        });

        closeLoginBtn.addEventListener('click', () => {
            loginModal.style.display = 'none';
        });

        // Переключение между формами
        switchToLogin.addEventListener('click', () => {
            registerModal.style.display = 'none';
            loginModal.style.display = 'flex';
        });

        switchToRegister.addEventListener('click', () => {
            loginModal.style.display = 'none';
            registerModal.style.display = 'flex';
            loadCities();
        });

        // Мобильное меню
        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuBtn.classList.toggle('active');
        });

        // Закрытие модальных окон при клике вне их
        window.addEventListener('click', (e) => {
            if (e.target === registerModal) {
                registerModal.style.display = 'none';
            }
            if (e.target === loginModal) {
                loginModal.style.display = 'none';
            }
        });

        // Загрузка городов из БД
        function loadCities() {
            fetch('get_cities.php')
                .then(response => response.json())
                .then(data => {
                    const citySelect = document.getElementById('city');
                    citySelect.innerHTML = '<option value="">Выберите город</option>';

                    data.forEach(city => {
                        const option = document.createElement('option');
                        option.value = city.city_id;
                        option.textContent = city.name;
                        citySelect.appendChild(option);
                    });
                })
                .catch(error => {
                    console.error('Ошибка загрузки городов:', error);
                });
        }

        // Обработчик для кнопки CTA
        document.querySelector('.cta-btn').addEventListener('click', function() {
            document.querySelector('#about').scrollIntoView({
                behavior: 'smooth'
            });
        });

        // Плавная прокрутка для навигационных ссылок
        document.querySelectorAll('nav a').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                document.querySelector(targetId).scrollIntoView({
                    behavior: 'smooth'
                });
                // Закрываем мобильное меню после клика
                navMenu.classList.remove('active');
                mobileMenuBtn.classList.remove('active');
            });
        });

        // Закрытие мобильного меню при ресайзе
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                navMenu.classList.remove('active');
                mobileMenuBtn.classList.remove('active');
            }
        });
    </script>
</body>

</html>