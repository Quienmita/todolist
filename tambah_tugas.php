<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

if (isset($_POST['simpan'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $deadline = mysqli_real_escape_string($conn, $_POST['deadline']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $assigned_to = mysqli_real_escape_string($conn, $_POST['assigned_to']);
    
    // Upload file
    $nama_baru = NULL;
    if ($_FILES['file']['name'] != "") {
        $nama_file = $_FILES['file']['name'];
        $tmp_file = $_FILES['file']['tmp_name'];
        $error_file = $_FILES['file']['error'];
        $folder = "upload/";

        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        if ($error_file == 0) {
            $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            
            if (!in_array($ekstensi, $allowed_extensions)) {
                echo "<script>alert('Format file tidak didukung!'); window.location='tambah_tugas.php';</script>";
                exit;
            }
            
            $max_size = 5 * 1024 * 1024;
            if ($_FILES['file']['size'] > $max_size) {
                echo "<script>alert('Ukuran file maksimal 5MB!'); window.location='tambah_tugas.php';</script>";
                exit;
            }
            
            $nama_baru = time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', $nama_file);
            move_uploaded_file($tmp_file, $folder . $nama_baru);
        }
    }

    // PERUBAHAN 1: created_by → user_id
    $query = "INSERT INTO tasks (title, description, status, deadline, file, user_id) 
              VALUES ('$title','$desc','$status','$deadline','$nama_baru','$assigned_to')";
    
    if(mysqli_query($conn, $query)) {
        echo "<script>
            alert('Tugas berhasil ditambahkan untuk user');
            window.location='admin.php';
        </script>";
    } else {
        echo "<script>
            alert('Gagal: " . mysqli_error($conn) . "');
            window.location='tambah_tugas.php';
        </script>";
    }
}

// PERUBAHAN 2: role='staff' → role='users'
$users = mysqli_query($conn, "SELECT * FROM users WHERE role='users' ORDER BY username");
?>

<!DOCTYPE html>
<html>
<head>
<title>Tambah Tugas - Admin</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
body { background: #8B9DAF; min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
.card { width: 450px; background: #D7CEC8; padding: 25px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-left: 3px solid #4D6270; }
.card h2 { text-align: center; margin-bottom: 20px; font-size: 18px; font-weight: 600; color: #3E4A53; }
label { font-size: 12px; font-weight: 500; color: #4A5A66; margin-top: 12px; display: block; }
input, textarea, select { width: 100%; padding: 8px 12px; margin-top: 5px; margin-bottom: 10px; border-radius: 10px; border: 1px solid #B7AA9D; font-size: 12px; outline: none; background-color: #EAE5DF; color: #2E3B43; }
textarea { height: 65px; resize: vertical; }
button { width: 100%; margin-top: 20px; padding: 10px; border: none; border-radius: 30px; background: #6B7F8C; color: white; font-size: 13px; font-weight: 600; cursor: pointer; }
button:hover { background: #4D6270; }
.back { display: block; text-align: center; margin-top: 16px; font-size: 12px; color: #5D6F7A; text-decoration: none; }
.back:hover { color: #2C404E; text-decoration: underline; }
</style>
</head>
<body>
<div class="card">
    <h2>Tambah Tugas</h2>
    <form method="POST" enctype="multipart/form-data">
        <label>Pilih Staff</label>
        <select name="assigned_to" required>
            <option value="">-- Pilih Staff --</option>
            <?php while($user = mysqli_fetch_assoc($users)): ?>
            <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['username']) ?></option>
            <?php endwhile; ?>
        </select>

        <label>Nama Tugas</label>
        <input type="text" name="title" required placeholder="Contoh: Laporan Bulanan">

        <label>Deskripsi</label>
        <textarea name="description" placeholder="Jelaskan detail tugas..."></textarea>

        <label>Deadline</label>
        <input type="date" name="deadline">

        <label>Status</label>
        <select name="status">
            <option value="Open">Open</option>
            <option value="In Progress">In Progress</option>
            <option value="Done">Done</option>
        </select>

        <label>Upload File</label>
        <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">

        <button type="submit" name="simpan">Simpan Tugas</button>
    </form>
    <a class="back" href="admin.php">Kembali ke Dashboard</a>
</div>
</body>
</html>