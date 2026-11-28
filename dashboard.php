<?php
date_default_timezone_set('Asia/Jakarta');

// Mulai sesi untuk autentikasi pengguna
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Load DB config via shared config
include 'config.php';

// Ambil user_id dari sesi
$user_id = $_SESSION['user_id'];

// Ambil riwayat pesanan dari database
$sql = "SELECT id, service_name, order_date, order_time, status FROM orders WHERE user_id = ? ORDER BY order_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Tutup statement (connection will be closed later by script end)
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pengguna - SuruhAja</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .table thead th {
            background-color: #333;
            color: white;
        }
        .navbar-nav .nav-link, .dropdown-item {
            font-size: 1rem;
        }
    </style>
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
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-light bg-light">
            <div class="container">
                <a class="navbar-brand" href="index.php">SuruhAja</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="index.php#about">Tentang Kami</a></li>
                        <li class="nav-item"><a class="nav-link" href="index.php#services">Layanan</a></li>
                        <li class="nav-item"><a class="nav-link" href="order.php">Pesan Sekarang</a></li>
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                Hi, <?php echo htmlspecialchars($_SESSION['username']); ?>
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="userMenu">
                                <li><a class="dropdown-item" href="profile.php">Profil</a></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </div>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <section id="dashboard" class="container my-5">
        <h2>Dashboard Pengguna</h2>
        <p>Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['username']); ?>!</strong></p>

        <h3>Riwayat Pesanan</h3>
        <?php if ($result->num_rows > 0): ?>
            <div class="table-responsive">
            <table class="table table-striped" id="ordersTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Layanan</th>
                        <th>Tanggal</th>
                        <th>Jam Pemesanan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($order = $result->fetch_assoc()): ?>
                        <tr data-order-id="<?php echo $order['id']; ?>">
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($order['service_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                            <td><?php echo substr($order['order_time'], 0, 5); ?></td>
                            <?php
                            $status_classes = [
                                'Proses' => 'bg-secondary',
                                'Diterima' => 'bg-info text-dark',
                                'Dalam Perjalanan' => 'bg-warning text-dark',
                                'Selesai' => 'bg-success',
                                'Batal' => 'bg-danger',
                            ];
                            $st = $order['status'] ?? 'Belum ada status';
                            ?>
                            <td id="status-<?php echo $order['id']; ?>"><span class="badge <?php echo $status_classes[$st] ?? 'bg-secondary'; ?>"><?php echo htmlspecialchars($st); ?></span></td>
                            <td>
                                <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn btn-info btn-sm">Lihat Detail</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            </div>
        <?php else: ?>
            <p>Tidak ada riwayat pesanan.</p>
        <?php endif; ?>
    </section>

    <footer class="text-center p-3">
        <p>&copy; <?php echo date('Y'); ?> SuruhAja. Semua Hak Dilindungi.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Poll order status every 10 seconds
        function pollStatuses() {
            const rows = document.querySelectorAll('tr[data-order-id]');
            rows.forEach(row => {
                const orderId = row.getAttribute('data-order-id');
                fetch('order_status.php?order_id=' + orderId)
                    .then(res => res.json())
                    .then(data => {
                        if (data.status) {
                            const statusCell = document.getElementById('status-' + orderId);
                            if (statusCell) {
                                const classes = {
                                    'Proses': 'bg-secondary',
                                    'Diterima': 'bg-info text-dark',
                                    'Dalam Perjalanan': 'bg-warning text-dark',
                                    'Selesai': 'bg-success',
                                    'Batal': 'bg-danger'
                                };
                                statusCell.innerHTML = '<span class="badge ' + (classes[data.status] || 'bg-secondary') + '">' + data.status + '</span>';
                            }
                        }
                    })
                    .catch(() => {});
            });
        }
        setInterval(pollStatuses, 10000);
        // Initial poll
        pollStatuses();
    </script>
</body>
</html>
