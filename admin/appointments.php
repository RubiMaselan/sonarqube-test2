<?php
require_once '../includes/config.php';
requireAdmin();

// Handle status updates
if (isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$status, $appointment_id]);
    
    header("Location: appointments.php?updated=1");
    exit();
}

// Get all appointments
$stmt = $pdo->query("
    SELECT a.*, 
           up.first_name as patient_first, up.last_name as patient_last, up.email as patient_email,
           ud.first_name as doctor_first, ud.last_name as doctor_last, s.name as specialty
    FROM appointments a
    JOIN users up ON a.patient_id = up.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users ud ON d.user_id = ud.id
    JOIN specialties s ON d.specialty_id = s.id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - MediBook Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>

        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Manage Appointments</h1>

            <?php if (isset($_GET['updated'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    Appointment status updated successfully!
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-lg shadow-md">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor & Specialty</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date & Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Symptoms</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-medium"><?php echo $appointment['patient_first'] . ' ' . $appointment['patient_last']; ?></div>
                                    <div class="text-gray-500 text-sm"><?php echo $appointment['patient_email']; ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium">Dr. <?php echo $appointment['doctor_first'] . ' ' . $appointment['doctor_last']; ?></div>
                                    <div class="text-gray-500 text-sm"><?php echo $appointment['specialty']; ?></div>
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
                                    <form method="POST" class="flex space-x-2">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                        <select name="status" class="text-sm border rounded px-2 py-1">
                                            <option value="scheduled" <?php echo $appointment['status'] == 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                            <option value="confirmed" <?php echo $appointment['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                            <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_status" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                                            Update
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>