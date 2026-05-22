<?php
require_once 'includes/config.php';

if (!isLoggedIn() || isAdmin()) {
    header("Location: login.php");
    exit();
}

$doctor_id = $_GET['doctor_id'] ?? '';
$error = '';
$success = '';

// Get doctor details
if (empty($doctor_id)) {
    header("Location: doctors.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT d.*, u.first_name, u.last_name, u.email, s.name as specialty_name
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specialties s ON d.specialty_id = s.id
    WHERE d.id = ? AND d.status = 'active'
");
$stmt->execute([$doctor_id]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    header("Location: doctors.php");
    exit();
}

// Handle appointment booking
if ($_POST) {
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $symptoms = $_POST['symptoms'];
    $notes = $_POST['notes'];
    
    // Check if the time slot is available
    $check_stmt = $pdo->prepare("
        SELECT id FROM appointments 
        WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? 
        AND status IN ('scheduled', 'confirmed')
    ");
    $check_stmt->execute([$doctor_id, $appointment_date, $appointment_time]);
    
    if ($check_stmt->rowCount() > 0) {
        $error = "This time slot is already booked. Please choose another time.";
    } else {
        // Create appointment
        $stmt = $pdo->prepare("
            INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, symptoms, notes) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$_SESSION['user_id'], $doctor_id, $appointment_date, $appointment_time, $symptoms, $notes])) {
            $success = "Appointment booked successfully!";
            header("Location: my_appointments.php?success=1");
            exit();
        } else {
            $error = "Failed to book appointment. Please try again.";
        }
    }
}

// Generate available time slots
$available_times = [];
$start = strtotime($doctor['available_time_start']);
$end = strtotime($doctor['available_time_end']);

while ($start < $end) {
    $available_times[] = date('H:i:s', $start);
    $start += 1800; // 30 minutes interval
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-stethoscope text-blue-600 text-2xl"></i>
                    <span class="text-xl font-bold text-gray-800">MediBook</span>
                </div>
                
                <div class="flex items-center space-x-4">
                    <a href="doctors.php" class="text-gray-600 hover:text-blue-600">Back to Doctors</a>
                    <a href="my_appointments.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        My Appointments
                    </a>
                    <a href="logout.php" class="text-gray-600 hover:text-blue-600">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-md p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Book Appointment</h1>
            <p class="text-gray-600 mb-8">Schedule your consultation with the doctor</p>

            <!-- Doctor Info -->
            <div class="bg-blue-50 rounded-lg p-6 mb-8">
                <div class="flex items-center space-x-4">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-user-md text-blue-600 text-2xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-semibold text-gray-800">
                            Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                        </h3>
                        <p class="text-blue-600 font-medium"><?php echo htmlspecialchars($doctor['specialty_name']); ?></p>
                        <p class="text-gray-600">Consultation Fee: $<?php echo $doctor['consultation_fee']; ?></p>
                        <p class="text-gray-600 text-sm">Available: <?php echo $doctor['available_days']; ?> from 
                            <?php echo date('g:i A', strtotime($doctor['available_time_start'])); ?> to 
                            <?php echo date('g:i A', strtotime($doctor['available_time_end'])); ?>
                        </p>
                    </div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-gray-700 text-sm font-medium mb-2">Appointment Date</label>
                        <input type="date" name="appointment_date" required 
                               min="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition duration-200">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-medium mb-2">Appointment Time</label>
                        <select name="appointment_time" required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition duration-200">
                            <option value="">Select Time</option>
                            <?php foreach ($available_times as $time): ?>
                                <option value="<?php echo $time; ?>">
                                    <?php echo date('g:i A', strtotime($time)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-medium mb-2">Symptoms / Reason for Visit</label>
                    <textarea name="symptoms" rows="4" required
                              placeholder="Please describe your symptoms or reason for the appointment..."
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition duration-200"></textarea>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-medium mb-2">Additional Notes (Optional)</label>
                    <textarea name="notes" rows="3"
                              placeholder="Any additional information you'd like to share..."
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition duration-200"></textarea>
                </div>

                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <div class="flex items-start space-x-3">
                        <i class="fas fa-info-circle text-yellow-600 mt-1"></i>
                        <div>
                            <h4 class="font-semibold text-yellow-800">Important Information</h4>
                            <p class="text-yellow-700 text-sm mt-1">
                                • Please arrive 15 minutes before your scheduled appointment time<br>
                                • Bring your ID and insurance card if applicable<br>
                                • Cancellations must be made at least 24 hours in advance<br>
                                • Consultation fee: $<?php echo $doctor['consultation_fee']; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex space-x-4 pt-6">
                    <a href="doctors.php" 
                       class="flex-1 bg-gray-600 text-white py-3 px-4 rounded-lg font-semibold hover:bg-gray-700 text-center transition duration-200">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="flex-1 bg-blue-600 text-white py-3 px-4 rounded-lg font-semibold hover:bg-blue-700 focus:ring-4 focus:ring-blue-200 transition duration-200">
                        Confirm Booking
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>