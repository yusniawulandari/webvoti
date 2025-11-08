<?php
session_start();

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "db_connect.php";

$poll = null;
$options = [];
$has_voted = false;
$error_message = "";

if(isset($_GET["id"]) && !empty(trim($_GET["id"]))){
    $poll_id = trim($_GET["id"]);
    $user_id = $_SESSION["user_id"];

    // Cek apakah user sudah pernah vote
    $sql_check_vote = "SELECT vote_id FROM votes WHERE poll_id = ? AND user_id = ?";
    if($stmt_check = mysqli_prepare($conn, $sql_check_vote)){
        mysqli_stmt_bind_param($stmt_check, "ii", $poll_id, $user_id);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);
        if(mysqli_stmt_num_rows($stmt_check) > 0){
            $has_voted = true;
        }
        mysqli_stmt_close($stmt_check);
    }

    // Ambil detail polling
    $sql_poll = "SELECT p.title, p.description, p.expires_at, u.username AS creator_name 
                 FROM polls p 
                 LEFT JOIN users u ON p.creator_id = u.user_id 
                 WHERE p.poll_id = ?";
    
    if($stmt_poll = mysqli_prepare($conn, $sql_poll)){
        mysqli_stmt_bind_param($stmt_poll, "i", $poll_id);
        if(mysqli_stmt_execute($stmt_poll)){
            $result = mysqli_stmt_get_result($stmt_poll);
            $poll = mysqli_fetch_assoc($result);
        }
        mysqli_stmt_close($stmt_poll);
    }

    // Ambil pilihan jawaban
    $sql_options = "SELECT option_id, option_text FROM options WHERE poll_id = ?";
    if($stmt_opt = mysqli_prepare($conn, $sql_options)){
        mysqli_stmt_bind_param($stmt_opt, "i", $poll_id);
        if(mysqli_stmt_execute($stmt_opt)){
            $result_opt = mysqli_stmt_get_result($stmt_opt);
            while($row = mysqli_fetch_assoc($result_opt)){
                $options[] = $row;
            }
        }
        mysqli_stmt_close($stmt_opt);
    }

    if(!$poll){
        $error_message = "Polling tidak ditemukan atau ID tidak valid.";
    }

} else {
    $error_message = "ID Polling tidak diberikan.";
}


// Proses Voting
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["vote_option"])){
    if($has_voted){
        $error_message = "Anda sudah berpartisipasi dalam voting ini.";
    } else {
        $option_id = trim($_POST["vote_option"]);
        
        // INSERT ke tabel 'votes'
        $sql_insert_vote = "INSERT INTO votes (poll_id, user_id, option_id) VALUES (?, ?, ?)";
        if($stmt_insert = mysqli_prepare($conn, $sql_insert_vote)){
            mysqli_stmt_bind_param($stmt_insert, "iii", $poll_id, $user_id, $option_id);
            if(mysqli_stmt_execute($stmt_insert)){
                header("location: results.php?id=" . $poll_id . "&voted=true");
                exit;
            } else {
                // Error 1062 = Duplicate entry (double voting), yang seharusnya dicegah oleh UNIQUE KEY
                if(mysqli_errno($conn) == 1062) {
                     header("location: results.php?id=" . $poll_id . "&voted=true");
                     exit;
                }
                $error_message = "Gagal menyimpan suara: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_insert);
        }
    }
}

mysqli_close($conn);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $poll ? htmlspecialchars($poll['title']) : 'Detail Polling'; ?> - VOTI</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn">← Kembali ke Dashboard</a>
        <hr>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php elseif ($poll): ?>
            
            <h1><?php echo htmlspecialchars($poll['title']); ?></h1>
            <p>Dibuat oleh: *<?php echo htmlspecialchars($poll['creator_name'] ?? 'Pengguna Dihapus'); ?>*</p>
            
            <?php 
            $is_expired = ($poll['expires_at'] && strtotime($poll['expires_at']) < time());
            if ($is_expired): 
            ?>
                <div class="alert alert-error">Polling ini *TELAH KEDALUWARSA*.</div>
                <a href="results.php?id=<?php echo $poll_id; ?>" class="btn">Lihat Hasil Akhir</a>
            <?php elseif ($has_voted): ?>
                <div class="alert alert-success">Anda *SUDAH MEMILIH* dalam polling ini. Terima kasih!</div>
                <a href="results.php?id=<?php echo $poll_id; ?>" class="btn btn-success">Lihat Hasil Sementara</a>
            <?php else: ?>
                
                <h2>Silakan Berikan Suara Anda</h2>
                <form action="vote.php?id=<?php echo $poll_id; ?>" method="post">
                    
                    <?php if (!empty($options)): ?>
                        <?php foreach ($options as $option): ?>
                            <div class="vote-option">
                                <label>
                                    <input type="radio" name="vote_option" value="<?php echo $option['option_id']; ?>" required>
                                    <?php echo htmlspecialchars($option['option_text']); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        <input type="submit" value="Kirim Suara Saya" class="btn-success">
                    <?php else: ?>
                        <div class="alert alert-error">Polling ini belum memiliki pilihan jawaban.</div>
                    <?php endif; ?>
                </form>

            <?php endif; ?>

        <?php endif; ?>
    </div>
</body>
</html>