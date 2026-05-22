<?php
require_once '../includes/config.php';
requireDoctor();

// Get doctor ID
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);
$doctor_id = $doctor['id'];

// Handle status updates
if (isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?");
    $stmt->execute([$status, $appointment_id, $doctor_id]);
    
    header("Location: appointments.php?updated=1");
    exit();
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$date_filter = $_GET['date'] ?? '';

// Build query
$query = "
    SELECT a.*, u.first_name, u.last_name, u.email, u.phone, u.date_of_birth
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.doctor_id = ?
";

$params = [$doctor_id];

if ($filter !== 'all') {
    $query .= " AND a.status = ?";
    $params[] = $filter;
}

if (!empty($date_filter)) {
    $query .= " AND a.appointment_date = ?";
    $params[] = $date_filter;
}

$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - MediBook</title>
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

    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">My Appointments</h1>

        <?php if (isset($_GET['updated'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                Appointment status updated successfully!
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-lg font-semibold mb-4">Filters</h2>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="filter" class="w-full border rounded px-3 py-2">
                        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Appointments</option>
                        <option value="scheduled" <?php echo $filter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                        <option value="confirmed" <?php echo $filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                    <input type="date" name="date" value="<?php echo $date_filter; ?>" class="w-full border rounded px-3 py-2">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        Apply Filters
                    </button>
                </div>
            </form>
        </div>

        <!-- Appointments Table -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Contact</th>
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
                                <div class="font-medium"><?php echo $appointment['first_name'] . ' ' . $appointment['last_name']; ?></div>
                                <div class="text-gray-500 text-sm">
                                    <?php 
                                    if ($appointment['date_of_birth']) {
                                        $birthDate = new DateTime($appointment['date_of_birth']);
                                        $today = new DateTime();
                                        $age = $today->diff($birthDate)->y;
                                        echo $age . ' years';
                                    }
                                    ?>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm"><?php echo $appointment['email']; ?></div>
                                <div class="text-gray-500 text-sm"><?php echo $appointment['phone'] ?: 'No phone'; ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium"><?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></div>
                                <div class="text-gray-500 text-sm"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="max-w-xs"><?php echo nl2br(htmlspecialchars($appointment['symptoms'])); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <form method="POST" class="flex items-center space-x-2">
                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                    <select name="status" class="text-sm border rounded px-2 py-1">
                                        <option value="scheduled" <?php echo $appointment['status'] == 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                        <option value="confirmed" <?php echo $appointment['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_status" class="bg-blue-600 text-white px-2 py-1 rounded text-sm hover:bg-blue-700">
                                        Update
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4">
                                <a href="appointment_details.php?id=<?php echo $appointment['id']; ?>" 
                                   class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                                    View Details
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (empty($appointments)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-calendar-times text-gray-400 text-6xl mb-4"></i>
                    <h3 class="text-2xl font-semibold text-gray-600 mb-2">No Appointments Found</h3>
                    <p class="text-gray-500">Try adjusting your filters</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>