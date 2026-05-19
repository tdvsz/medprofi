<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title, " - МедПрофи"?></title>
    <link rel="stylesheet" href="public/styles/header.css">
    <link rel="stylesheet" href="public/styles/footer.css">
    <link type="image/x-icon" href="public/images/favicon.ico" rel="shortcut icon">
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
                        <!-- <li><a href="#profile">Профиль</a></li> -->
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
</body>