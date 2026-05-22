<?php
require_once 'includes/config.php';

// Get all active doctors
$doctors = $pdo->query("
    SELECT d.*, u.first_name, u.last_name, u.email, s.name as specialty_name
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specialties s ON d.specialty_id = s.id
    WHERE d.status = 'active'
    ORDER BY u.first_name, u.last_name
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Doctors - MediBook</title>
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
                
                <div class="hidden md:flex space-x-8">
                    <a href="index.php" class="text-gray-600 hover:text-blue-600">Home</a>
                    <a href="doctors.php" class="text-blue-600 font-semibold">Doctors</a>
                </div>

                <div class="flex items-center space-x-4">
                    <?php if(isLoggedIn()): ?>
                        <?php if(isAdmin()): ?>
                            <a href="admin/index.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                                Admin Panel
                            </a>
                        <?php else: ?>
                            <span class="text-gray-700">Welcome, <?php echo $_SESSION['first_name']; ?>!</span>
                        <?php endif; ?>
                        <a href="logout.php" class="text-gray-600 hover:text-blue-600">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="text-gray-600 hover:text-blue-600">Login</a>
                        <a href="register.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                            Sign Up
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Our Doctors</h1>

        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($doctors as $doctor): ?>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center space-x-4 mb-4">
                        <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-user-md text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-semibold">
                                Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                            </h3>
                            <p class="text-blue-600"><?php echo htmlspecialchars($doctor['specialty_name']); ?></p>
                        </div>
                    </div>
                    
                    <div class="space-y-2 mb-4">
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-graduation-cap mr-2"></i>
                            <span><?php echo htmlspecialchars($doctor['qualification']); ?></span>
                        </div>
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-briefcase mr-2"></i>
                            <span><?php echo $doctor['experience_years']; ?> years experience</span>
                        </div>
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-calendar mr-2"></i>
                            <span>Available: <?php echo htmlspecialchars($doctor['available_days']); ?></span>
                        </div>
                    </div>
                    
                    <p class="text-gray-600 text-sm mb-4">
                        <?php echo htmlspecialchars($doctor['bio']); ?>
                    </p>
                    
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-2xl font-bold text-gray-800">$<?php echo $doctor['consultation_fee']; ?></span>
                            <span class="text-gray-600 text-sm">/consultation</span>
                        </div>
                        
                    <?php if(isLoggedIn() && isPatient()): ?>
                        <a href="book_appointment.php?doctor_id=<?php echo $doctor['id']; ?>" 
                        class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm font-semibold">
                            Book Appointment
                        </a>
                    <?php elseif(!isLoggedIn()): ?>
                        <a href="login.php" 
                        class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 text-sm font-semibold">
                            Login to Book
                        </a>
                    <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>