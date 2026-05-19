<?php
session_start();
require_once 'config/connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'worker') {
    header("Location: about.php");
    exit();
}

$clinic_id = $_SESSION['user_clinic_id'];

// Получаем данные клиники
$sql = "SELECT * FROM clinics WHERE clinic_id = ?";
$stmt = mysqli_prepare($connect, $sql);
mysqli_stmt_bind_param($stmt, "i", $clinic_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$clinic = mysqli_fetch_assoc($result);

if (!$clinic) {
    die("Клиника не найдена");
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $description = $_POST['description'];

    // Обработка загрузки фото
    $image_url = $clinic['image_url'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['image']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $target_dir = "public/images/";
            $filename = uniqid() . '_' . basename($_FILES["image"]["name"]);
            $target_file = $target_dir . $filename;
            
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                // Удаляем старое фото, если оно не дефолтное
                if ($image_url && $image_url != 'public/images/clinicnone.png' && file_exists($image_url)) {
                    unlink($image_url);
                }
                $image_url = $target_file;
            }
        }
    }

    $update_sql = "UPDATE clinics SET name = ?, address = ?, phone = ?, description = ?, image_url = ? WHERE clinic_id = ?";
    $stmt_update = mysqli_prepare($connect, $update_sql);
    mysqli_stmt_bind_param($stmt_update, "sssssi", $name, $address, $phone, $description, $image_url, $clinic_id);
    
    if (mysqli_stmt_execute($stmt_update)) {
        $_SESSION['message'] = "Данные клиники обновлены";
        header("Location: edit_clinic.php");
        exit();
    } else {
        $_SESSION['error'] = "Ошибка при обновлении: " . mysqli_error($connect);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование клиники - МедПрофи</title>
    <link rel="stylesheet" href="public/styles/doctors.css">
    <style>
        .edit-form {
            max-width: 600px;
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
        .form-group textarea {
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
        .image-preview {
            width: 200px;
            height: 150px;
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
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <span class="logo-icon">🏥</span>
                    <h1>Редактирование клиники</h1>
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
                <h1>Редактирование данных клиники</h1>
                <a href="worker.php" class="back-btn">← Назад к талонам</a>
            </div>

            <div class="edit-form">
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

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="name">Название клиники</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($clinic['name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="address">Адрес</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($clinic['address']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Телефон</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($clinic['phone']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Описание</label>
                        <textarea id="description" name="description"><?php echo htmlspecialchars($clinic['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Фотография клиники</label>
                        <div class="image-preview">
                            <?php if ($clinic['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($clinic['image_url']); ?>" alt="Текущее фото">
                            <?php else: ?>
                                <span>Нет фото</span>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="image" accept="image/*">
                        <small>Загрузите новое фото (JPG, PNG, GIF)</small>
                    </div>

                    <button type="submit" class="btn-primary">Сохранить изменения</button>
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
        const imageInput = document.querySelector('input[name="image"]');
        const imagePreview = document.querySelector('.image-preview');
        
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.innerHTML = `<img src="${e.target.result}" alt="Предпросмотр">`;
                }
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>
<?php mysqli_close($connect); ?>