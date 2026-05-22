<?php
require_once '../includes/config.php';
requireDoctor();

// Get doctor ID from users table
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);
$doctor_id = $doctor['id'];

// Get appointment stats
$total_appointments = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ?");
$total_appointments->execute([$doctor_id]);
$total_count = $total_appointments->fetchColumn();

$today_appointments = $pdo->prepare("
    SELECT COUNT(*) FROM appointments 
    WHERE doctor_id = ? AND appointment_date = CURDATE() AND status IN ('scheduled', 'confirmed')
");
$today_appointments->execute([$doctor_id]);
$today_count = $today_appointments->fetchColumn();

$upcoming_appointments = $pdo->prepare("
    SELECT COUNT(*) FROM appointments 
    WHERE doctor_id = ? AND appointment_date >= CURDATE() AND status IN ('scheduled', 'confirmed')
");
$upcoming_appointments->execute([$doctor_id]);
$upcoming_count = $upcoming_appointments->fetchColumn();

// Get recent appointments
$recent_stmt = $pdo->prepare("
    SELECT a.*, u.first_name, u.last_name, u.email, u.phone
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.doctor_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 5
");
$recent_stmt->execute([$doctor_id]);
$recent_appointments = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-stethoscope text-blue-600 text-2xl"></i>
                    <span class="text-xl font-bold text-gray-800">MediBook</span>
                </div>
                
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, Dr. <?php echo $_SESSION['first_name']; ?>!</span>
                    <a href="appointments.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        My Appointments
                    </a>
                    <a href="../logout.php" class="text-gray-600 hover:text-blue-600">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Doctor Dashboard</h1>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="bg-blue-100 p-3 rounded-full">
                        <i class="fas fa-calendar-alt text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-600">Total Appointments</p>
                        <p class="text-2xl font-bold"><?php echo $total_count; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="bg-green-100 p-3 rounded-full">
                        <i class="fas fa-clock text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-600">Today's Appointments</p>
                        <p class="text-2xl font-bold"><?php echo $today_count; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="bg-purple-100 p-3 rounded-full">
                        <i class="fas fa-calendar-check text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-600">Upcoming Appointments</p>
                        <p class="text-2xl font-bold"><?php echo $upcoming_count; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="px-6 py-4 border-b">
                <h2 class="text-xl font-semibold">Recent Appointments</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Symptoms</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($recent_appointments as $appointment): ?>
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-medium"><?php echo $appointment['first_name'] . ' ' . $appointment['last_name']; ?></div>
                                <div class="text-gray-500 text-sm"><?php echo $appointment['email']; ?></div>
                                <div class="text-gray-500 text-sm"><?php echo $appointment['phone'] ?: 'No phone'; ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium"><?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></div>
                                <div class="text-gray-500 text-sm"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="max-w-xs truncate"><?php echo $appointment['symptoms']; ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?php echo $appointment['status'] == 'confirmed' ? 'bg-green-100 text-green-800' : 
                                           ($appointment['status'] == 'scheduled' ? 'bg-yellow-100 text-yellow-800' : 
                                           ($appointment['status'] == 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')); ?>">
                                    <?php echo ucfirst($appointment['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <a href="appointment_details.php?id=<?php echo $appointment['id']; ?>" 
                                   class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                                    View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (empty($recent_appointments)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-calendar-times text-gray-400 text-4xl mb-2"></i>
                    <p class="text-gray-500">No appointments yet</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="appointments.php" class="block bg-blue-600 text-white py-2 px-4 rounded text-center hover:bg-blue-700">
                        View All Appointments
                    </a>
                    <a href="schedule.php" class="block bg-green-600 text-white py-2 px-4 rounded text-center hover:bg-green-700">
                        Manage Schedule
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold mb-4">Today's Schedule</h3>
                <?php
                $today_stmt = $pdo->prepare("
                    SELECT a.*, u.first_name, u.last_name
                    FROM appointments a
                    JOIN users u ON a.patient_id = u.id
                    WHERE a.doctor_id = ? AND a.appointment_date = CURDATE() AND a.status IN ('scheduled', 'confirmed')
                    ORDER BY a.appointment_time
                ");
                $today_stmt->execute([$doctor_id]);
                $today_schedule = $today_stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                
                <?php if (!empty($today_schedule)): ?>
                    <div class="space-y-2">
                        <?php foreach ($today_schedule as $appointment): ?>
                            <div class="flex justify-between items-center border-b pb-2">
                                <div>
                                    <div class="font-medium"><?php echo $appointment['first_name'] . ' ' . $appointment['last_name']; ?></div>
                                    <div class="text-gray-500 text-sm"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></div>
                                </div>
                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                    <?php echo ucfirst($appointment['status']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-center">No appointments today</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>