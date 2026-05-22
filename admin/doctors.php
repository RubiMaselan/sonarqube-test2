<?php
require_once '../includes/config.php';
requireAdmin();

$message = '';

// Handle doctor actions
if (isset($_POST['add_doctor'])) {
    $user_id = $_POST['user_id'];
    $specialty_id = $_POST['specialty_id'];
    $qualification = $_POST['qualification'];
    $experience_years = $_POST['experience_years'];
    $consultation_fee = $_POST['consultation_fee'];
    $bio = $_POST['bio'];
    $available_days = $_POST['available_days'];
    $available_time_start = $_POST['available_time_start'];
    $available_time_end = $_POST['available_time_end'];
    
    $stmt = $pdo->prepare("INSERT INTO doctors (user_id, specialty_id, qualification, experience_years, consultation_fee, bio, available_days, available_time_start, available_time_end) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $specialty_id, $qualification, $experience_years, $consultation_fee, $bio, $available_days, $available_time_start, $available_time_end])) {
        $message = "Doctor added successfully!";
    } else {
        $message = "Error adding doctor.";
    }
}

if (isset($_POST['update_doctor'])) {
    $id = $_POST['id'];
    $specialty_id = $_POST['specialty_id'];
    $qualification = $_POST['qualification'];
    $experience_years = $_POST['experience_years'];
    $consultation_fee = $_POST['consultation_fee'];
    $bio = $_POST['bio'];
    $available_days = $_POST['available_days'];
    $available_time_start = $_POST['available_time_start'];
    $available_time_end = $_POST['available_time_end'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE doctors SET specialty_id = ?, qualification = ?, experience_years = ?, consultation_fee = ?, bio = ?, available_days = ?, available_time_start = ?, available_time_end = ?, status = ? WHERE id = ?");
    if ($stmt->execute([$specialty_id, $qualification, $experience_years, $consultation_fee, $bio, $available_days, $available_time_start, $available_time_end, $status, $id])) {
        $message = "Doctor updated successfully!";
    } else {
        $message = "Error updating doctor.";
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM doctors WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = "Doctor deleted successfully!";
    } else {
        $message = "Error deleting doctor.";
    }
}

// Get all doctors
$doctors = $pdo->query("
    SELECT d.*, u.first_name, u.last_name, u.email, s.name as specialty_name
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specialties s ON d.specialty_id = s.id
    ORDER BY d.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get all users for dropdown
$users = $pdo->query("SELECT id, first_name, last_name, email FROM users WHERE role = 'patient'")->fetchAll(PDO::FETCH_ASSOC);

// Get all specialties
$specialties = $pdo->query("SELECT * FROM specialties ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctors - MediBook Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'sidebar.php'; ?>

        <div class="flex-1 p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Manage Doctors</h1>

            <?php if ($message): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Add Doctor Form -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-xl font-semibold mb-4">Add New Doctor</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select User</label>
                        <select name="user_id" required class="w-full border rounded px-3 py-2">
                            <option value="">Select User</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo $user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['email'] . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Specialty</label>
                        <select name="specialty_id" required class="w-full border rounded px-3 py-2">
                            <option value="">Select Specialty</option>
                            <?php foreach ($specialties as $specialty): ?>
                                <option value="<?php echo $specialty['id']; ?>"><?php echo $specialty['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Qualification</label>
                        <input type="text" name="qualification" required class="w-full border rounded px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Experience (Years)</label>
                        <input type="number" name="experience_years" required class="w-full border rounded px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Consultation Fee</label>
                        <input type="number" step="0.01" name="consultation_fee" required class="w-full border rounded px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Available Days</label>
                        <input type="text" name="available_days" placeholder="e.g., Mon,Wed,Fri" class="w-full border rounded px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Time</label>
                        <input type="time" name="available_time_start" class="w-full border rounded px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Time</label>
                        <input type="time" name="available_time_end" class="w-full border rounded px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Bio</label>
                        <textarea name="bio" rows="3" class="w-full border rounded px-3 py-2"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" name="add_doctor" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                            Add Doctor
                        </button>
                    </div>
                </form>
            </div>

            <!-- Doctors Table -->
            <div class="bg-white rounded-lg shadow-md">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Specialty</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Experience</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fee</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($doctors as $doctor): ?>
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-medium">Dr. <?php echo $doctor['first_name'] . ' ' . $doctor['last_name']; ?></div>
                                    <div class="text-gray-500 text-sm"><?php echo $doctor['email']; ?></div>
                                </td>
                                <td class="px-6 py-4"><?php echo $doctor['specialty_name']; ?></td>
                                <td class="px-6 py-4"><?php echo $doctor['experience_years']; ?> years</td>
                                <td class="px-6 py-4">$<?php echo $doctor['consultation_fee']; ?></td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php echo $doctor['status'] == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo ucfirst($doctor['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex space-x-2">
                                        <button onclick="editDoctor(<?php echo $doctor['id']; ?>)" 
                                                class="bg-yellow-600 text-white px-3 py-1 rounded text-sm hover:bg-yellow-700">
                                            Edit
                                        </button>
                                        <a href="?delete=<?php echo $doctor['id']; ?>" 
                                           class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700"
                                           onclick="return confirm('Are you sure you want to delete this doctor?')">
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    function editDoctor(id) {
        // Implement edit functionality
        alert('Edit functionality for doctor ID: ' + id);
    }
    </script>
</body>
</html>