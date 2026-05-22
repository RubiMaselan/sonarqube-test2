<?php
require_once '../includes/config.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <!-- Sidebar -->
    <div class="flex h-screen">
        <div class="bg-blue-800 text-white w-64">
            <div class="p-4">
                <h1 class="text-2xl font-bold">MediBook Admin</h1>
                <p class="text-blue-200 text-sm">Welcome, <?php echo $_SESSION['first_name']; ?></p>
            </div>
            <nav class="mt-6">
                <a href="index.php" class="block py-2 px-4 bg-blue-900 text-white">
                    <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                </a>
                <a href="appointments.php" class="block py-2 px-4 hover:bg-blue-700">
                    <i class="fas fa-calendar-alt mr-2"></i>Appointments
                </a>
                <a href="users.php" class="block py-2 px-4 hover:bg-blue-700">
                    <i class="fas fa-users mr-2"></i>Users
                </a>
                <a href="doctors.php" class="block py-2 px-4 hover:bg-blue-700">
                    <i class="fas fa-user-md mr-2"></i>Doctors
                </a>
                <a href="logout.php" class="block py-2 px-4 hover:bg-blue-700 mt-4">
                    <i class="fas fa-sign-out-alt mr-2"></i>Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Admin Dashboard</h1>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <?php
                // Get stats
                $users_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
                $doctors_count = $pdo->query("SELECT COUNT(*) FROM doctors WHERE status = 'active'")->fetchColumn();
                $appointments_count = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
                $today_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()")->fetchColumn();
                ?>
                
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center">
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-users text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600">Total Users</p>
                            <p class="text-2xl font-bold"><?php echo $users_count; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center">
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-user-md text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600">Active Doctors</p>
                            <p class="text-2xl font-bold"><?php echo $doctors_count; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center">
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-calendar-alt text-purple-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600">Total Appointments</p>
                            <p class="text-2xl font-bold"><?php echo $appointments_count; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center">
                        <div class="bg-orange-100 p-3 rounded-full">
                            <i class="fas fa-clock text-orange-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-gray-600">Today's Appointments</p>
                            <p class="text-2xl font-bold"><?php echo $today_appointments; ?></p>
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
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date & Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php
                            $stmt = $pdo->query("
                                SELECT a.*, 
                                       up.first_name as patient_first, up.last_name as patient_last,
                                       ud.first_name as doctor_first, ud.last_name as doctor_last
                                FROM appointments a
                                JOIN users up ON a.patient_id = up.id
                                JOIN doctors d ON a.doctor_id = d.id
                                JOIN users ud ON d.user_id = ud.id
                                ORDER BY a.created_at DESC LIMIT 5
                            ");
                            while ($appointment = $stmt->fetch(PDO::FETCH_ASSOC)):
                            ?>
                            <tr>
                                <td class="px-6 py-4"><?php echo $appointment['patient_first'] . ' ' . $appointment['patient_last']; ?></td>
                                <td class="px-6 py-4">Dr. <?php echo $appointment['doctor_first'] . ' ' . $appointment['doctor_last']; ?></td>
                                <td class="px-6 py-4">
                                    <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?><br>
                                    <span class="text-gray-500 text-sm"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php echo $appointment['status'] == 'confirmed' ? 'bg-green-100 text-green-800' : 
                                               ($appointment['status'] == 'scheduled' ? 'bg-yellow-100 text-yellow-800' : 
                                               ($appointment['status'] == 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')); ?>">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>