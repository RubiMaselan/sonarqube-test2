<?php
require_once '../includes/config.php';
requireDoctor();

$appointment_id = $_GET['id'] ?? '';

if (empty($appointment_id)) {
    header("Location: appointments.php");
    exit();
}

// Get doctor ID
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);
$doctor_id = $doctor['id'];

// Get appointment details
$stmt = $pdo->prepare("
    SELECT a.*, 
           u.first_name, u.last_name, u.email, u.phone, u.date_of_birth, u.address
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.id = ? AND a.doctor_id = ?
");
$stmt->execute([$appointment_id, $doctor_id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    header("Location: appointments.php");
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    $status = $_POST['status'];
    $notes = $_POST['doctor_notes'];
    
    $update_stmt = $pdo->prepare("UPDATE appointments SET status = ?, notes = ? WHERE id = ?");
    $update_stmt->execute([$status, $notes, $appointment_id]);
    
    header("Location: appointment_details.php?id=" . $appointment_id . "&updated=1");
    exit();
}

// Calculate patient age
$age = '';
if ($appointment['date_of_birth']) {
    $birthDate = new DateTime($appointment['date_of_birth']);
    $today = new DateTime();
    $age = $today->diff($birthDate)->y;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Details - MediBook</title>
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
                    <a href="index.php" class="text-gray-600 hover:text-blue-600">Dashboard</a>
                    <a href="appointments.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        My Appointments
                    </a>
                    <a href="../logout.php" class="text-gray-600 hover:text-blue-600">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <!-- Header -->
            <div class="bg-blue-600 text-white px-6 py-4">
                <div class="flex justify-between items-center">
                    <h1 class="text-2xl font-bold">Appointment Details</h1>
                    <?php
                    $statusColors = [
                        'scheduled' => 'bg-yellow-400',
                        'confirmed' => 'bg-blue-400',
                        'completed' => 'bg-green-400',
                        'cancelled' => 'bg-red-400'
                    ];
                    ?>
                    <span class="px-3 py-1 rounded-full text-sm font-semibold <?php echo $statusColors[$appointment['status']]; ?>">
                        <?php echo ucfirst($appointment['status']); ?>
                    </span>
                </div>
            </div>

            <div class="p-6">
                <?php if (isset($_GET['updated'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                        Appointment updated successfully!
                    </div>
                <?php endif; ?>

                <div class="grid md:grid-cols-2 gap-8 mb-8">
                    <!-- Patient Information -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Patient Information</h2>
                        <div class="space-y-3">
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Name:</span>
                                <span class="font-semibold"><?php echo $appointment['first_name'] . ' ' . $appointment['last_name']; ?></span>
                            </div>
                            <?php if ($age): ?>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Age:</span>
                                <span class="font-semibold"><?php echo $age; ?> years</span>
                            </div>
                            <?php endif; ?>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Email:</span>
                                <span class="font-semibold"><?php echo $appointment['email']; ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Phone:</span>
                                <span class="font-semibold"><?php echo $appointment['phone'] ?: 'Not provided'; ?></span>
                            </div>
                            <?php if ($appointment['address']): ?>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Address:</span>
                                <span class="font-semibold text-right"><?php echo nl2br(htmlspecialchars($appointment['address'])); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Appointment Information -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Appointment Information</h2>
                        <div class="space-y-3">
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Date:</span>
                                <span class="font-semibold"><?php echo date('F j, Y', strtotime($appointment['appointment_date'])); ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Time:</span>
                                <span class="font-semibold"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Status:</span>
                                <span class="font-semibold"><?php echo ucfirst($appointment['status']); ?></span>
                            </div>
                            <div class="flex justify-between border-b pb-2">
                                <span class="text-gray-600">Booked On:</span>
                                <span class="font-semibold"><?php echo date('F j, Y g:i A', strtotime($appointment['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Symptoms and Notes -->
                <div class="grid md:grid-cols-2 gap-8 mb-8">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Patient Symptoms</h2>
                        <div class="bg-gray-50 rounded-lg p-4">
                            <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($appointment['symptoms'])); ?></p>
                        </div>
                    </div>

                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Doctor's Notes</h2>
                        <form method="POST">
                            <textarea name="doctor_notes" rows="6" 
                                      placeholder="Enter your clinical notes, diagnosis, or treatment plan..."
                                      class="w-full border rounded-lg p-4 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($appointment['notes'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Status Update -->
                <div class="bg-blue-50 rounded-lg p-6 mb-8">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Update Appointment Status</h2>
                    <div class="flex items-center space-x-4">
                        <select name="status" class="border rounded px-4 py-2">
                            <option value="scheduled" <?php echo $appointment['status'] == 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                            <option value="confirmed" <?php echo $appointment['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        <button type="submit" name="update_status" 
                                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-300">
                            Update Status & Notes
                        </button>
                        </form>
                    </div>
                </div>

                <!-- Actions -->
                <div class="border-t pt-6">
                    <a href="appointments.php" 
                       class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition duration-300">
                        Back to Appointments
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>