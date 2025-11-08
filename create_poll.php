<?php
session_start();

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "db_connect.php";

$title = $description = $expires_at = "";
$is_public = 0;
$title_err = $options_err = "";
$options_input = array_fill(0, 5, ''); // Default 5 opsi kosong

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $expires_at = !empty(trim($_POST["expires_at"])) ? trim($_POST["expires_at"]) : NULL;
    $is_public = isset($_POST["is_public"]) ? 1 : 0;

    // 1. Validasi Judul
    if(empty($title)){
        $title_err = "Judul polling tidak boleh kosong.";
    }

    // 2. Validasi Pilihan Jawaban
    $options_post = $_POST["option"];
    $valid_options = [];

    foreach ($options_post as $option_text) {
        $option_text = trim($option_text);
        if (!empty($option_text)) {
            $valid_options[] = $option_text;
        }
    }
    
    $options_input = $options_post; // Simpan kembali input
    if (count($valid_options) < 2 || count($valid_options) > 5) {
        $options_err = "Pilihan jawaban harus berjumlah antara 2 hingga 5.";
    }

    // 3. Simpan Polling
    if(empty($title_err) && empty($options_err)){
        $sql_poll = "INSERT INTO polls (creator_id, title, description, expires_at, is_public) VALUES (?, ?, ?, ?, ?)";
        
        if($stmt_poll = mysqli_prepare($conn, $sql_poll)){
            mysqli_stmt_bind_param($stmt_poll, "isssi", $creator_id, $param_title, $param_description, $param_expires_at, $param_is_public);
            
            $creator_id = $_SESSION["user_id"]; 
            $param_title = $title;
            $param_description = $description;
            $param_expires_at = $expires_at;
            $param_is_public = $is_public;

            if(mysqli_stmt_execute($stmt_poll)){
                $poll_id = mysqli_insert_id($conn); 
                mysqli_stmt_close($stmt_poll);

                // INSERT ke tabel 'options'
                $sql_option = "INSERT INTO options (poll_id, option_text) VALUES (?, ?)";

                if($stmt_option = mysqli_prepare($conn, $sql_option)){
                    foreach ($valid_options as $option_text) {
                        mysqli_stmt_bind_param($stmt_option, "is", $param_poll_id, $param_option_text);
                        $param_poll_id = $poll_id;
                        $param_option_text = $option_text;
                        mysqli_stmt_execute($stmt_option);
                    }
                    mysqli_stmt_close($stmt_option);
                    
                    header("location: dashboard.php?status=success");
                    exit;
                }
            }
        }
    }
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Buat Polling Baru - VOTI</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>Buat Polling Baru</h1>
        <p>Isi detail polling dan pilihan jawaban.</p>
        
        <a href="dashboard.php" class="btn">← Kembali ke Dashboard</a>
        <hr>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            
            <div class="form-group">
                <label for="title">Judul Polling *</label>
                <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($title); ?>" required>
                <span class="help-block"><?php echo $title_err; ?></span>
            </div>

            <div class="form-group">
                <label for="description">Deskripsi Singkat (Opsional)</label>
                <textarea name="description" id="description" rows="3"><?php echo htmlspecialchars($description); ?></textarea>
            </div>

            <div class="form-group">
                <label>Pilihan Jawaban * (Min 2, Maks 5)</label>
                <div id="options-container" class="option-group">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <div class="option-input">
                            <label>Pilihan <?php echo $i + 1; ?>:</label>
                            <input type="text" name="option[]" value="<?php echo htmlspecialchars($options_input[$i] ?? ''); ?>" placeholder="<?php echo $i < 2 ? 'Wajib diisi' : 'Opsional'; ?>">
                        </div>
                    <?php endfor; ?>
                </div>
                <span class="help-block"><?php echo $options_err; ?></span>
            </div>

            <div class="form-group">
                <h3>Pengaturan Polling</h3>
                
                <label for="expires_at">Waktu Kedaluwarsa</label>
                <input type="datetime-local" name="expires_at" id="expires_at" value="<?php echo htmlspecialchars($expires_at); ?>">
                <small>Kosongkan jika polling tidak memiliki batas waktu.</small>

                <div style="margin-top: 15px;">
                    <label>
                        <input type="checkbox" name="is_public" value="1" <?php echo ($is_public == 1) ? 'checked' : ''; ?>>
                        Polling Terbuka (Hasil terlihat sebelum polling ditutup)
                    </label>
                </div>
            </div>

            <div class="form-group">
                <input type="submit" value="Buat Polling" class="btn-success">
            </div>
        </form>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const optionInputs = document.querySelectorAll('#options-container input[type="text"]');
                let filledCount = 0;
                
                optionInputs.forEach(input => {
                    if (input.value.trim() !== '') {
                        filledCount++;
                    }
                });

                if (filledCount < 2) {
                    alert('Anda harus mengisi minimal 2 pilihan jawaban.');
                    e.preventDefault(); 
                }
            });
        });
    </script>
</body>
</html>