<?php
session_start();
require_once 'config/connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: about.php");
    exit();
}

$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$appointment_date = isset($_GET['date']) ? htmlspecialchars($_GET['date']) : '';
$appointment_time = isset($_GET['time']) ? htmlspecialchars($_GET['time']) : '';

// Fetch doctor details for confirmation
$doctor_name = "Неизвестный врач";
$doctor_specialty = "";
$clinic_name = "";
$clinic_address = "";
if ($doctor_id > 0) {
    $doctor_sql = "SELECT d.fullname, d.specialty, c.name as clinic_name, c.address as clinic_address 
                   FROM doctors d 
                   JOIN clinics c ON d.clinic_id = c.clinic_id 
                   WHERE d.doctor_id = ?";
    $stmt = mysqli_prepare($connect, $doctor_sql);
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($doc = mysqli_fetch_assoc($result)) {
        $doctor_name = htmlspecialchars($doc['fullname']);
        $doctor_specialty = htmlspecialchars($doc['specialty']);
        $clinic_name = htmlspecialchars($doc['clinic_name']);
        $clinic_address = htmlspecialchars($doc['clinic_address']);
    }
}

// Format date for display
$display_date = date('d.m.Y', strtotime($appointment_date));

// Get user info
$user_id = $_SESSION['user_id'];
$user_sql = "SELECT fullname, phone FROM users WHERE user_id = ?";
$stmt_user = mysqli_prepare($connect, $user_sql);
mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$user_result = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($user_result);

// Если запрос на скачивание PDF
if (isset($_GET['download']) && $_GET['download'] == 'pdf') {
    generatePDFTicket($user, $doctor_name, $doctor_specialty, $clinic_name, $clinic_address, $display_date, $appointment_time);
    exit();
}

function generatePDFTicket($user, $doctor_name, $doctor_specialty, $clinic_name, $clinic_address, $display_date, $appointment_time) {
    // Подключаем библиотеку TCPDF (должна быть установлена на сервере)
    // Если TCPDF не установлена, можно использовать FPDF или другую библиотеку
    
    // Временная реализация с использованием простого HTML для демонстрации
    // В реальном проекте нужно установить TCPDF или другую PDF библиотеку
    
    $html = "
    <!DOCTYPE html>
    <html lang='ru'>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: dejavusans, sans-serif; margin: 0; padding: 20px; }
            .ticket { border: 2px solid #2c7fb8; padding: 20px; max-width: 600px; margin: 0 auto; }
            .header { text-align: center; color: #2c7fb8; border-bottom: 2px solid #2c7fb8; padding-bottom: 15px; margin-bottom: 20px; }
            .info-section { margin-bottom: 15px; }
            .label { font-weight: bold; color: #555; }
            .value { margin-left: 10px; }
            .divider { border-top: 1px dashed #ccc; margin: 20px 0; }
            .footer { text-align: center; color: #666; font-size: 12px; margin-top: 20px; }
            .barcode { text-align: center; margin: 20px 0; font-family: 'Libre Barcode 128', monospace; font-size: 36px; }
        </style>
    </head>
    <body>
        <div class='ticket'>
            <div class='header'>
                <h1>Талон на прием</h1>
                <h2>МедПрофи</h2>
            </div>
            
            <div class='info-section'>
                <span class='label'>Пациент:</span>
                <span class='value'>{$user['fullname']}</span>
            </div>
            
            <div class='info-section'>
                <span class='label'>Телефон:</span>
                <span class='value'>{$user['phone']}</span>
            </div>
            
            <div class='divider'></div>
            
            <div class='info-section'>
                <span class='label'>Врач:</span>
                <span class='value'>{$doctor_name}</span>
            </div>
            
            <div class='info-section'>
                <span class='label'>Специальность:</span>
                <span class='value'>{$doctor_specialty}</span>
            </div>
            
            <div class='info-section'>
                <span class='label'>Клиника:</span>
                <span class='value'>{$clinic_name}</span>
            </div>
            
            <div class='info-section'>
                <span class='label'>Адрес:</span>
                <span class='value'>{$clinic_address}</span>
            </div>
            
            <div class='divider'></div>
            
            <div class='info-section'>
                <span class='label'>Дата приема:</span>
                <span class='value'>{$display_date}</span>
            </div>
            
            <div class='info-section'>
                <span class='label'>Время приема:</span>
                <span class='value'>{$appointment_time}</span>
            </div>
            
            <div class='barcode'>
                *" . strtoupper(substr(md5($user['fullname'] . $display_date . $appointment_time), 0, 12)) . "*
            </div>
            
            <div class='footer'>
                <p>Талон сгенерирован: " . date('d.m.Y H:i') . "</p>
                <p>Просьба прибыть за 10 минут до назначенного времени</p>
                <p>При отмене записи просим сообщить по телефону: +375 29 862 26 05</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Для реального проекта раскомментируйте код ниже и установите TCPDF

    require_once('config/tcpdf/tcpdf.php');
    
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator('МедПрофи');
    $pdf->SetAuthor('МедПрофи');
    $pdf->SetTitle('Талон на прием');
    $pdf->SetSubject('Талон на прием');
    
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    $pdf->AddPage();
    
    $pdf->writeHTML($html, true, false, true, false, '');
    
    $filename = 'talon_' . $user['fullname'] . '_' . $display_date . '_' . str_replace(':', '-', $appointment_time) . '.pdf';
    $pdf->Output($filename, 'D');
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Подтверждение записи - МедПрофи</title>
    <link rel="stylesheet" href="public/styles/doctors.css">
    <style>
        .confirmation-card {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 600px;
            margin: 60px auto;
        }
        .confirmation-card h1 {
            color: #28a745;
            margin-bottom: 20px;
            font-size: 32px;
        }
        .confirmation-card p {
            font-size: 18px;
            color: #555;
            margin-bottom: 15px;
        }
        .confirmation-card .highlight {
            font-weight: 600;
            color: #2c7fb8;
        }
        .confirmation-actions {
            margin-top: 30px;
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        .ticket-preview {
            background: white;
            border: 2px solid #2c7fb8;
            padding: 30px;
            border-radius: 10px;
            margin: 30px auto;
            max-width: 500px;
            text-align: left;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .ticket-header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #2c7fb8;
            padding-bottom: 15px;
        }
        .ticket-header h3 {
            margin: 0;
            font-size: 24px;
            color: #2c7fb8;
        }
        .ticket-info {
            display: grid;
            gap: 12px;
        }
        .ticket-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .ticket-label {
            font-weight: 500;
            color: #555;
        }
        .ticket-value {
            font-weight: 600;
            text-align: right;
            color: #333;
        }
        .ticket-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px solid #eee;
            font-size: 14px;
            color: #666;
        }
        .btn-download {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
            color: white;
        }
        .barcode-preview {
            text-align: center;
            margin: 20px 0;
            font-family: 'Courier New', monospace;
            font-size: 24px;
            letter-spacing: 2px;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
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
                    <span>Добро пожаловать, <?php echo htmlspecialchars($_SESSION['user_fullname'] ?? 'Гость'); ?>!</span>
                </div>
                <button class="mobile-menu-btn" id="mobileMenuBtn">☰</button>
            </div>
        </div>
    </header>

    <main class="doctors-page">
        <div class="container">
            <div class="confirmation-card">
                <h1>✅ Запись подтверждена!</h1>
                <p>Вы успешно записались на прием.</p>
                
                <!-- Предпросмотр талона -->
                <div class="ticket-preview" id="ticketPreview">
                    <div class="ticket-header">
                        <h3>Талон на прием</h3>
                        <p>МедПрофи</p>
                    </div>
                    <div class="ticket-info">
                        <div class="ticket-row">
                            <span class="ticket-label">Пациент:</span>
                            <span class="ticket-value"><?php echo htmlspecialchars($user['fullname']); ?></span>
                        </div>
                        <div class="ticket-row">
                            <span class="ticket-label">Телефон:</span>
                            <span class="ticket-value"><?php echo htmlspecialchars($user['phone']); ?></span>
                        </div>
                        <div class="ticket-row">
                            <span class="ticket-label">Врач:</span>
                            <span class="ticket-value"><?php echo $doctor_name; ?></span>
                        </div>
                        <div class="ticket-row">
                            <span class="ticket-label">Специальность:</span>
                            <span class="ticket-value"><?php echo $doctor_specialty; ?></span>
                        </div>
                        <div class="ticket-row">
                            <span class="ticket-label">Клиника:</span>
                            <span class="ticket-value"><?php echo $clinic_name; ?></span>
                        </div>
                        <div class="ticket-row">
                            <span class="ticket-label">Адрес:</span>
                            <span class="ticket-value"><?php echo $clinic_address; ?></span>
                        </div>
                        <div class="ticket-row">
                            <span class="ticket-label">Дата:</span>
                            <span class="ticket-value"><?php echo $display_date; ?></span>
                        </div>
                        <div class="ticket-row">
                            <span class="ticket-label">Время:</span>
                            <span class="ticket-value"><?php echo $appointment_time; ?></span>
                        </div>
                    </div>
                    <div class="barcode-preview">
                        *<?php echo strtoupper(substr(md5($user['fullname'] . $display_date . $appointment_time), 0, 12)); ?>*
                    </div>
                    <div class="ticket-footer">
                        Талон сгенерирован: <?php echo date('d.m.Y H:i'); ?><br>
                        Просьба прибыть за 10 минут до назначенного времени
                    </div>
                </div>

                <div class="confirmation-actions">
                    <a href="clinics.php" class="btn-primary">К списку клиник</a>
                    <a href="about.php" class="btn-secondary">На главную</a>
                    <a href="?doctor_id=<?php echo $doctor_id; ?>&date=<?php echo $appointment_date; ?>&time=<?php echo $appointment_time; ?>&download=pdf" class="btn-download">
                        📥 Сохранить талон (PDF)
                    </a>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <div class="copyright">
                <p>&copy; 2023 МедПрофи. Все права защищены.</p>
            </div>
        </div>
    </footer>

    <script>
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.querySelector('.nav-menu');
        
        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuBtn.classList.toggle('active');
        });

        // Показываем анимацию при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            const ticket = document.querySelector('.ticket-preview');
            ticket.style.transform = 'scale(0.8)';
            ticket.style.opacity = '0';
            
            setTimeout(() => {
                ticket.style.transition = 'all 0.5s ease';
                ticket.style.transform = 'scale(1)';
                ticket.style.opacity = '1';
            }, 300);
        });
    </script>
</body>
</html>
<?php mysqli_close($connect); ?>