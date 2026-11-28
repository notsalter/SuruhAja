<?php
include 'config.php'; // Sertakan koneksi database
include 'csrf.php'; // CSRF utilities
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$successMessage = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF protection
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf_token)) {
        $error = "Invalid CSRF token";
    } else {
    $name = htmlspecialchars($_POST['name']);
    $email = htmlspecialchars($_POST['email']);
    $phone = htmlspecialchars($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Mempersiapkan query untuk memasukkan data pengguna
    $role = $_POST['role'] ?? 'customer';
    $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $name, $email, $phone, $password, $role);

    if ($stmt->execute()) {
        $successMessage = "Registrasi berhasil! Anda sekarang bisa login.";
    } else {
        $error = "Terjadi kesalahan saat pendaftaran. Silakan coba lagi.";
    }

    // Tutup koneksi
    $stmt->close();
    $conn->close();
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link rel="manifest" href="manifest.webmanifest">
<meta name="theme-color" content="#683ce1">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="apple-touch-icon" href="apple-touch-icon.png">
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('sw.js').catch(function (err) {
            console.error('Service worker registration failed:', err);
        });
    });
}
</script>
</head>
<body class="bg-gray-100">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-md mx-4">
            <h2 class="text-2xl font-bold mb-6 text-center">Daftar</h2>
            <form method="POST" action="register.php">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <?php if (isset($error)): ?>
                    <div class="mb-4 text-red-500"><?php echo $error; ?></div>
                <?php endif; ?>
                <div class="mb-4">
                    <label class="block text-gray-700">Nama</label>
                    <input type="text" name="name" required class="mt-1 p-2 border border-gray-300 rounded w-full" />
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700">Email</label>
                    <input type="email" name="email" required class="mt-1 p-2 border border-gray-300 rounded w-full" />
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700">Nomor Telepon</label>
                    <input type="text" name="phone" required class="mt-1 p-2 border border-gray-300 rounded w-full" />
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700">Password</label>
                <div class="mb-4">
                    <label class="block text-gray-700">Daftar sebagai</label>
                    <div class="flex space-x-4">
                        <label><input type="radio" name="role" value="customer" checked class="mr-1"> Pelanggan</label>
                        <label><input type="radio" name="role" value="driver" class="mr-1"> Driver</label>
                    </div>
                </div>
                    <input type="password" name="password" required class="mt-1 p-2 border border-gray-300 rounded w-full" />
                </div>
                <button type="submit" class="w-full bg-blue-500 text-white p-2 rounded hover:bg-blue-600">Daftar</button>
            </form>
            <p class="mt-4 text-center">Sudah punya akun? <a href="login.php" class="text-blue-500 hover:underline">Login di sini</a></p>
        </div>
    </div>

    <!-- Popup Success Message -->
    <?php if (!empty($successMessage)): ?>
    <div id="success-popup" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50">
        <div class="bg-white p-4 rounded-lg shadow-lg">
            <h3 class="text-lg font-bold"><?php echo $successMessage; ?></h3>
            <button onclick="document.getElementById('success-popup').style.display='none'" class="mt-4 bg-blue-500 text-white py-2 px-4 rounded">OK</button>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Function to automatically hide the popup after a few seconds (optional)
        <?php if (!empty($successMessage)): ?>
            setTimeout(function() {
                document.getElementById('success-popup').style.display = 'none';
            }, 5000); // Hide after 5 seconds
        <?php endif; ?>
    </script>
</body>
</html>
