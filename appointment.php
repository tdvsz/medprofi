<?php
session_start();
require_once 'config/connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: about.php");
    exit();
}

// Get doctor_id from GET request
if (!isset($_GET['doctor_id'])) {
    header("Location: clinics.php"); // Redirect if no doctor ID is provided
    exit();
}

$doctor_id = $_GET['doctor_id'];
$user_id = $_SESSION['user_id'];

// Fetch doctor's information
$doctor_sql = "SELECT d.*, c.name as clinic_name, c.address as clinic_address, c.phone as clinic_phone 
               FROM doctors d 
               JOIN clinics c ON d.clinic_id = c.clinic_id 
               WHERE d.doctor_id = ?";
$stmt_doctor = mysqli_prepare($connect, $doctor_sql);
mysqli_stmt_bind_param($stmt_doctor, "i", $doctor_id);
mysqli_stmt_execute($stmt_doctor);
$doctor_result = mysqli_stmt_get_result($stmt_doctor);
$doctor = mysqli_fetch_assoc($doctor_result);

if (!$doctor) {
    echo "Врач не найден.";
    exit();
}

// Fetch user's information for header
$user_sql = "SELECT fullname FROM users WHERE user_id = ?";
$stmt_user = mysqli_prepare($connect, $user_sql);
mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$user_result = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($user_result);

// Default selected date to today or a future date
$selected_date = isset($_GET['date']) ? htmlspecialchars($_GET['date']) : date('Y-m-d');

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Запись на прием к <?php echo htmlspecialchars($doctor['fullname']); ?> - МедПрофи</title>
    <link rel="stylesheet" href="public/styles/doctors.css">
    <link rel="stylesheet" href="public/styles/appointment.css">
</head>
<body>
    <!-- Header -->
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
                        <li><a href="doctors.php?clinic_id=<?php echo $doctor['clinic_id']; ?>">Врачи</a></li>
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

    <!-- Main Content -->
    <main class="doctors-page">
        <div class="container">
            <div class="page-header">
                <h1>Запись на прием</h1>
                <a href="doctors.php?clinic_id=<?php echo $doctor['clinic_id']; ?>" class="back-btn">← Назад к врачам</a>
            </div>

            <div class="appointment-container">
                <!-- Левая колонка с информацией о враче -->
                <div class="doctor-info-sidebar">
                    <div class="info-section">
                        <div class="doctor-image">
                            <img src="<?php echo htmlspecialchars($doctor['photo_url'] ?? 'public/images/doctornone.png'); ?>" 
                                 alt="<?php echo htmlspecialchars($doctor['fullname']); ?>">
                        </div>
                    </div>
                    
                    <div class="info-section">
                        <h2><?php echo htmlspecialchars($doctor['fullname']); ?></h2>
                        <p class="doctor-specialty"><?php echo htmlspecialchars($doctor['specialty']); ?></p>
                        
                        <?php if ($doctor['experience']): ?>
                            <p class="doctor-experience">Стаж: <?php echo $doctor['experience']; ?> лет</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="info-section">
                        <div class="doctor-clinic">
                            <i>🏥</i>
                            <span><strong>Клиника:</strong> <?php echo htmlspecialchars($doctor['clinic_name']); ?><br>
                            <?php echo htmlspecialchars($doctor['clinic_address']); ?></span>
                        </div>
                        
                        <div class="doctor-clinic">
                            <i>📞</i>
                            <span><strong>Телефон клиники:</strong> <?php echo htmlspecialchars($doctor['clinic_phone']); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($doctor['description']): ?>
                    <div class="info-section">
                        <p class="doctor-description"><?php echo htmlspecialchars($doctor['description']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Правая колонка с календарем и формой -->
                <div class="calendar-main-section">
                    <div class="calendar-container">
                        <div class="calendar-header">
                            <h2 id="currentMonthDisplay"></h2>
                            <div class="calendar-nav">
                                <button id="todayBtn">Сегодня</button>
                                <button id="nextMonth">Следующий месяц &gt;</button>
                            </div>
                        </div>
                        <table class="calendar" id="calendar">
                            <thead>
                                <tr>
                                    <th>Пн</th>
                                    <th>Вт</th>
                                    <th>Ср</th>
                                    <th>Чт</th>
                                    <th>Пт</th>
                                    <th>Сб</th>
                                    <th>Вс</th>
                                </tr>
                            </thead>
                            <tbody id="calendarBody">
                                <!-- Calendar will be generated by JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <div class="select-time-container">
                        <div id="selectedDateDisplay" style="text-align: center; margin: 10px 0; font-size: 18px; color: #2c7fb8; font-weight: 600;">
                        <!-- Selected date will be displayed here -->
                    </div>

                    <div id="availableTimes" class="appointment-times">
                        <!-- Time slots will be loaded here via AJAX -->
                        <div class="no-times-message">Выберите дату для просмотра доступного времени</div>
                    </div>

                    <form id="bookingForm" action="make_appointment.php" method="POST" style="display: none;">
                        <input type="hidden" name="doctor_id" value="<?php echo htmlspecialchars($doctor_id); ?>">
                        <input type="hidden" id="selectedDateInput" name="appointment_date" value="<?php echo $selected_date; ?>">
                        <input type="hidden" id="selectedTimeInput" name="appointment_time">
                        
                        <div id="appointmentDetails" style="margin-bottom: 20px;">
                            Вы выбрали: Врач <span><?php echo htmlspecialchars($doctor['fullname']); ?></span>, Дата <span id="displayDate"></span>, Время <span id="displayTime"></span>
                        </div>

                        <div class="form-group">
                            <label for="patientNotes">Примечания (необязательно):</label>
                            <textarea id="patientNotes" name="patient_notes" rows="3" placeholder="Опишите ваши симптомы или пожелания..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn-primary">Подтвердить запись</button>
                    </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php require_once('footer.php'); ?>

    <script>
        const doctorId = <?php echo json_encode($doctor_id); ?>;
        let currentDate = new Date('<?php echo $selected_date; ?>');
        const calendarBody = document.getElementById('calendarBody');
        const currentMonthDisplay = document.getElementById('currentMonthDisplay');
        const nextMonthBtn = document.getElementById('nextMonth');
        const todayBtn = document.getElementById('todayBtn');
        const selectedDateDisplay = document.getElementById('selectedDateDisplay');
        const availableTimesDiv = document.getElementById('availableTimes');
        const bookingForm = document.getElementById('bookingForm');
        const selectedDateInput = document.getElementById('selectedDateInput');
        const selectedTimeInput = document.getElementById('selectedTimeInput');
        const displayDate = document.getElementById('displayDate');
        const displayTime = document.getElementById('displayTime');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.querySelector('.nav-menu');

        // Mobile menu toggle
        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuBtn.classList.toggle('active');
        });

        function formatDate(date) {
            const yyyy = date.getFullYear();
            const mm = String(date.getMonth() + 1).padStart(2, '0');
            const dd = String(date.getDate()).padStart(2, '0');
            return `${yyyy}-${mm}-${dd}`;
        }

        function displayFormattedDate(date) {
            const options = { day: '2-digit', month: '2-digit', year: 'numeric' };
            return date.toLocaleDateString('ru-RU', options);
        }

        function isNextMonthAvailable() {
            const today = new Date();
            const nextMonth = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 1);
            const maxAllowedMonth = new Date(today.getFullYear(), today.getMonth() + 1, 1);
            
            return nextMonth <= maxAllowedMonth;
        }

        function updateNextMonthButton() {
            nextMonthBtn.disabled = !isNextMonthAvailable();
        }

        function generateCalendar(year, month) {
            calendarBody.innerHTML = '';
            
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const startingDay = firstDay.getDay();
            const monthLength = lastDay.getDate();
            
            // Adjust starting day for Monday as first day of week
            const startDay = startingDay === 0 ? 6 : startingDay - 1;
            
            let date = 1;
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            for (let i = 0; i < 6; i++) {
                const row = document.createElement('tr');
                
                for (let j = 0; j < 7; j++) {
                    const cell = document.createElement('td');
                    
                    if (i === 0 && j < startDay) {
                        // Days from previous month - disabled
                        const prevMonthDay = new Date(year, month, 0).getDate() - startDay + j + 1;
                        cell.textContent = prevMonthDay;
                        cell.classList.add('other-month');
                    } else if (date > monthLength) {
                        // Days from next month - check if allowed
                        const nextMonthDay = date - monthLength;
                        cell.textContent = nextMonthDay;
                        
                        const cellDate = new Date(year, month + 1, nextMonthDay);
                        const maxAllowedDate = new Date(today.getFullYear(), today.getMonth() + 1, today.getDate());
                        
                        if (cellDate <= maxAllowedDate) {
                            cell.addEventListener('click', () => selectDate(cellDate, cell));
                        } else {
                            cell.classList.add('other-month');
                        }
                        
                        date++;
                    } else {
                        // Current month days
                        cell.textContent = date;
                        const cellDate = new Date(year, month, date);
                        
                        // Check if this is today
                        if (cellDate.toDateString() === today.toDateString()) {
                            cell.classList.add('today');
                        }
                        
                        // Check if this is a past date
                        if (cellDate < today) {
                            cell.classList.add('past');
                        } else {
                            // Add click event for future dates
                            cell.addEventListener('click', () => selectDate(cellDate, cell));
                        }
                        
                        // Check if this is the selected date
                        if (formatDate(cellDate) === formatDate(currentDate)) {
                            cell.classList.add('selected');
                            updateSelectedDateDisplay(cellDate);
                        }
                        
                        date++;
                    }
                    
                    row.appendChild(cell);
                }
                
                calendarBody.appendChild(row);
                
                // Stop if we've displayed all days
                if (date > monthLength) {
                    break;
                }
            }
            
            // Update month display
            const monthNames = [
                'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь',
                'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'
            ];
            currentMonthDisplay.textContent = `${monthNames[month]} ${year}`;
            
            // Update next month button state
            updateNextMonthButton();
        }

        function updateSelectedDateDisplay(date) {
            selectedDateDisplay.textContent = `Выбранная дата: ${displayFormattedDate(date)}`;
        }

        function selectDate(date, element) {
            // Remove 'selected' from all cells
            document.querySelectorAll('.calendar td').forEach(cell => {
                cell.classList.remove('selected');
            });
            
            // Add 'selected' to the clicked cell
            element.classList.add('selected');
            
            // Update current date and display
            currentDate = date;
            updateSelectedDateDisplay(date);
            
            // Load available times for selected date
            loadAvailableTimes(date);
        }

        function loadAvailableTimes(date) {
            const formattedDate = formatDate(date);
            availableTimesDiv.innerHTML = '<div class="no-times-message">Загрузка доступных времен...</div>';
            bookingForm.style.display = 'none'; // Hide form until time is selected

            fetch(`get_available_times.php?doctor_id=${doctorId}&date=${formattedDate}`)
                .then(response => response.json())
                .then(data => {
                    availableTimesDiv.innerHTML = ''; // Clear previous times
                    if (data.length > 0) {
                        data.forEach(slot => {
                            const timeSlot = document.createElement('div');
                            timeSlot.classList.add('time-slot');
                            timeSlot.textContent = slot.time;
                            if (slot.booked) {
                                timeSlot.classList.add('booked');
                                timeSlot.title = 'Занято';
                            } else {
                                timeSlot.addEventListener('click', () => selectTime(slot.time, timeSlot));
                            }
                            availableTimesDiv.appendChild(timeSlot);
                        });
                    } else {
                        availableTimesDiv.innerHTML = '<div class="no-times-message">На этот день нет доступных времен для записи.</div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading available times:', error);
                    availableTimesDiv.innerHTML = '<div class="no-times-message" style="color: red;">Ошибка при загрузке времени. Пожалуйста, попробуйте еще раз.</div>';
                });
        }

        function selectTime(time, element) {
            // Remove 'selected' from all slots
            document.querySelectorAll('.time-slot').forEach(slot => slot.classList.remove('selected'));
            // Add 'selected' to the clicked slot
            element.classList.add('selected');

            // Update form inputs and display
            selectedDateInput.value = formatDate(currentDate);
            selectedTimeInput.value = time;
            displayDate.textContent = displayFormattedDate(currentDate);
            displayTime.textContent = time;
            bookingForm.style.display = 'block'; // Show the booking form
        }

        // Navigation event listeners
        nextMonthBtn.addEventListener('click', () => {
            if (isNextMonthAvailable()) {
                currentDate.setMonth(currentDate.getMonth() + 1);
                generateCalendar(currentDate.getFullYear(), currentDate.getMonth());
                updateSelectedDateDisplay(currentDate);
                loadAvailableTimes(currentDate);
            }
        });

        todayBtn.addEventListener('click', () => {
            currentDate = new Date();
            generateCalendar(currentDate.getFullYear(), currentDate.getMonth());
            updateSelectedDateDisplay(currentDate);
            loadAvailableTimes(currentDate);
        });

        // Initialize calendar
        generateCalendar(currentDate.getFullYear(), currentDate.getMonth());
        updateSelectedDateDisplay(currentDate);
        loadAvailableTimes(currentDate);
    </script>
</body>
</html>

<?php
mysqli_close($connect);
?>