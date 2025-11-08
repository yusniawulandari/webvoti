<?php
session_start();

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "db_connect.php";

$poll = null;
$options = [];
$error_message = "";
$total_votes = 0;
$user_id = $_SESSION["user_id"];

$show_results = false;
$user_has_voted = false;

if(isset($_GET["id"]) && !empty(trim($_GET["id"]))){
    $poll_id = trim($_GET["id"]);

    // Ambil detail polling
    $sql_poll = "SELECT title, description, expires_at, is_public FROM polls WHERE poll_id = ?";
    
    if($stmt_poll = mysqli_prepare($conn, $sql_poll)){
        mysqli_stmt_bind_param($stmt_poll, "i", $poll_id);
        mysqli_stmt_execute($stmt_poll);
        $result = mysqli_stmt_get_result($stmt_poll);
        $poll = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt_poll);
    }

    if(!$poll){
        $error_message = "Polling tidak ditemukan.";
    } else {
        $is_expired = ($poll['expires_at'] && strtotime($poll['expires_at']) < time());

        // Cek apakah user sudah vote
        $sql_check_vote = "SELECT vote_id FROM votes WHERE poll_id = ? AND user_id = ?";
        if($stmt_check = mysqli_prepare($conn, $sql_check_vote)){
            mysqli_stmt_bind_param($stmt_check, "ii", $poll_id, $user_id);
            mysqli_stmt_execute($stmt_check);
            mysqli_stmt_store_result($stmt_check);
            if(mysqli_stmt_num_rows($stmt_check) > 0){
                $user_has_voted = true;
            }
            mysqli_stmt_close($stmt_check);
        }

        // Tentukan apakah hasil bisa ditampilkan: (Public) OR (Sudah Kedaluwarsa) OR (User sudah vote)
        if ($poll['is_public'] == 1 || $is_expired || $user_has_voted) {
            $show_results = true;

            // Ambil dan hitung total suara
            $sql_options = "SELECT o.option_id, o.option_text, COUNT(v.vote_id) AS vote_count 
                            FROM options o
                            LEFT JOIN votes v ON o.option_id = v.option_id
                            WHERE o.poll_id = ?
                            GROUP BY o.option_id
                            ORDER BY vote_count DESC";

            if($stmt_opt = mysqli_prepare($conn, $sql_options)){
                mysqli_stmt_bind_param($stmt_opt, "i", $poll_id);
                mysqli_stmt_execute($stmt_opt);
                $result_opt = mysqli_stmt_get_result($stmt_opt);
                while($row = mysqli_fetch_assoc($result_opt)){
                    $options[] = $row;
                    $total_votes += $row['vote_count'];
                }
                mysqli_stmt_close($stmt_opt);
            }
        }
    }
} else {
    $error_message = "ID Polling tidak diberikan.";
}

mysqli_close($conn);

function format_percentage($count, $total) {
    if ($total == 0) return "0%";
    return number_format(($count / $total) * 100, 2) . "%";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $poll ? htmlspecialchars($poll['title']) : 'Hasil Polling'; ?> - Hasil VOTI</title>
    <link rel="stylesheet" href="css/style.css">
    <style> 
        /* Styling spesifik untuk bar hasil */
        .bar-container { background-color: #e9ecef; border-radius: 5px; height: 25px; margin-top: 5px; overflow: hidden; }
        .vote-bar { height: 100%; background-color: #007bff; color: white; text-align: right; padding-right: 10px; line-height: 25px; transition: width 0.5s; }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn">← Kembali ke Dashboard</a>
        <hr>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php elseif ($poll): ?>
            
            <h1>Hasil: <?php echo htmlspecialchars($poll['title']); ?></h1>
            <p><?php echo nl2br(htmlspecialchars($poll['description'])); ?></p>
            
            <?php if (!$show_results): ?>
                <div class="alert alert-info">
                    Hasil polling ini *TERTUTUP*. Anda harus berpartisipasi (vote) atau menunggu polling ditutup untuk melihat hasilnya. 
                    <a href="vote.php?id=<?php echo $poll_id; ?>">Vote Sekarang</a>.
                </div>
            <?php else: ?>
                
                <div class="total-info alert alert-info">
                    Total Suara Masuk: *<?php echo $total_votes; ?>*
                </div>
                
                <?php foreach ($options as $option): 
                    $percentage = format_percentage($option['vote_count'], $total_votes);
                    $percentage_value = ($total_votes == 0) ? 0 : ($option['vote_count'] / $total_votes) * 100;
                ?>
                    <div class="result-item">
                        <h4><?php echo htmlspecialchars($option['option_text']); ?></h4>
                        <p style="margin-top: -5px; color: #666; font-size: 0.9em;">
                            <?php echo $option['vote_count']; ?> suara (<?php echo $percentage; ?>)
                        </p>
                        <div class="bar-container">
                            <div class="vote-bar" style="width: <?php echo $percentage_value; ?>%;">
                                <?php echo $percentage; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if ($poll['expires_at'] && strtotime($poll['expires_at']) < time()): ?>
                    <div class="alert alert-error" style="margin-top: 25px;">
                        Polling ini *TELAH DITUTUP* pada <?php echo date('d M Y H:i', strtotime($poll['expires_at'])); ?>. Hasil bersifat final.
                    </div>
                <?php endif; ?>

            <?php endif; ?>

        <?php endif; ?>
    </div>
</body>
</html>