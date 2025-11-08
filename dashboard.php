<?php
session_start();

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "db_connect.php";

$active_polls = [];
$sql = "SELECT p.poll_id, p.title, p.description, p.created_at, p.expires_at, u.username AS creator_name 
        FROM polls p
        LEFT JOIN users u ON p.creator_id = u.user_id 
        ORDER BY p.created_at DESC";

$result = mysqli_query($conn, $sql);

if($result && mysqli_num_rows($result) > 0){
    while($row = mysqli_fetch_assoc($result)){
        $active_polls[] = $row;
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - VOTI</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Halo, <?php echo htmlspecialchars($_SESSION["username"]); ?>! 👋</h1>
            <div>
                <a href="create_poll.php" class="btn btn-success">Buat Polling Baru</a>
                <a href="logout.php" class="btn">Logout</a>
            </div>
        </div>

        <h2>📊 Semua Polling</h2>

        <?php if (!empty($active_polls)): ?>
            <?php foreach ($active_polls as $poll): ?>
                <div class="poll-card">
                    <h3><?php echo htmlspecialchars($poll['title']); ?></h3>
                    <p style="font-size: 0.9em; color: #666;"><?php echo htmlspecialchars($poll['description'] ?? 'Tidak ada deskripsi.'); ?></p>
                    <p style="margin: 5px 0 10px 0; font-size: 0.9em;">
                        Dibuat oleh: *<?php echo htmlspecialchars($poll['creator_name'] ?? 'Pengguna Dihapus'); ?>* | 
                        Dibuat pada: <?php echo date('d M Y', strtotime($poll['created_at'])); ?> | 
                        Kedaluwarsa: <?php echo $poll['expires_at'] ? date('d M Y H:i', strtotime($poll['expires_at'])) : 'Tidak Ada Batas Waktu'; ?>
                    </p>
                    <div class="poll-actions">
                        <a href="vote.php?id=<?php echo $poll['poll_id']; ?>" class="btn">Lihat & Vote</a>
                        <a href="results.php?id=<?php echo $poll['poll_id']; ?>" class="btn btn-success">Lihat Hasil</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info">
                Tidak ada polling ditemukan. Mulailah dengan <a href="create_poll.php">membuat polling baru</a>!
            </div>
        <?php endif; ?>
    </div>
</body>
</html>