<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];

if(!isset($_SESSION['user_id'])) {
    $username = $_SESSION['username'];
    $query_user = mysqli_query($conn, "SELECT id FROM users WHERE username='$username'");
    $user_data = mysqli_fetch_assoc($query_user);
    $_SESSION['user_id'] = $user_data['id'];
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$data = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM tasks WHERE id='$id'"));

// Cek apakah task ada
if(!$data) {
    header("Location: " . ($role == 'admin' ? 'admin.php' : 'users.php'));
    exit;
}

if(isset($_POST['update'])){
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $desc  = mysqli_real_escape_string($conn, $_POST['description']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $deadline = mysqli_real_escape_string($conn, $_POST['deadline']);
    
    $file_name = $data['file'];
    
    if($_FILES['new_file']['name'] != "") {
        $target_dir = "upload/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_name = time() . "_" . basename($_FILES['new_file']['name']);
        $target_file = $target_dir . $file_name;
        
        if(move_uploaded_file($_FILES['new_file']['tmp_name'], $target_file)) {
            if($data['file'] && file_exists("upload/".$data['file'])) {
                unlink("upload/".$data['file']);
            }
        } else {
            $file_name = $data['file'];
        }
    }

    mysqli_query($conn,"UPDATE tasks SET
        title='$title',
        description='$desc',
        status='$status',
        deadline='$deadline',
        file='$file_name'
        WHERE id='$id'
    ");

    echo "<script>
        alert('Berhasil diupdate');
        window.location='" . ($role == 'admin' ? 'admin.php' : 'users.php') . "';
    </script>";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Tugas - OfficeTask</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', sans-serif;
}

body {
    background: rgba(75, 98, 112, 0.85);
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}

.overlay {
    position: fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    display:flex;
    justify-content:center;
    align-items:center;
}

.modal {
    width: 380px;
    background: #D7CEC8;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    border-left: 3px solid #4D6270;
}

.modal h2 {
    margin-bottom: 16px;
    font-size: 18px;
    font-weight: 600;
    color: #3E4A53;
    text-align: center;
}

label {
    font-size: 12px;
    font-weight: 500;
    color: #4A5A66;
    display: block;
    margin-top: 10px;
}

input, textarea, select {
    width: 100%;
    padding: 7px 10px;
    margin-top: 4px;
    margin-bottom: 10px;
    border-radius: 10px;
    border: 1px solid #B7AA9D;
    font-size: 12px;
    outline: none;
    background-color: #EAE5DF;
    color: #2E3B43;
    transition: 0.2s;
}

input:focus, textarea:focus, select:focus {
    border-color: #6B7F8C;
    background-color: #F3EFEA;
    box-shadow: 0 0 0 2px rgba(75, 100, 115, 0.15);
}

textarea {
    height: 65px;
    resize: vertical;
}

.file-info {
    font-size: 11px;
    color: #5D6F7A;
    margin-bottom: 10px;
    padding: 5px 8px;
    background: #C5B9AE;
    border-radius: 8px;
}

.current-file {
    font-weight: 600;
    color: #4D6270;
    word-break: break-all;
}

.current-file a {
    color: #4D6270;
    text-decoration: none;
}

.current-file a:hover {
    text-decoration: underline;
}

.btn-group {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.save {
    flex: 1;
    background: #6B7F8C;
    color: white;
    border: none;
    padding: 8px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.save:hover {
    background: #4D6270;
    transform: translateY(-1px);
}

.cancel {
    flex: 1;
    background: #C5B9AE;
    border: none;
    padding: 8px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 500;
    color: #4A5A66;
    cursor: pointer;
    transition: all 0.2s;
}

.cancel:hover {
    background: #B7AA9D;
    transform: translateY(-1px);
}

select {
    appearance: none;
    background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%234A5A66' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'></polyline></svg>");
    background-repeat: no-repeat;
    background-position: right 10px center;
}

input[type="file"] {
    padding: 5px;
    font-size: 11px;
}

input[type="file"]::file-selector-button {
    background: #6B7F8C;
    color: white;
    border: none;
    padding: 4px 12px;
    border-radius: 30px;
    font-size: 11px;
    cursor: pointer;
    margin-right: 8px;
}

input[type="file"]::file-selector-button:hover {
    background: #4D6270;
}

small {
    display: block;
    font-size: 10px;
    color: #8B6B5E;
    margin-top: -8px;
    margin-bottom: 10px;
}
</style>

</head>

<body>

<div class="overlay">
    <div class="modal">

        <h2>Edit Tugas</h2>

        <form method="POST" enctype="multipart/form-data">

            <label>Nama Tugas</label>
            <input type="text" name="title" value="<?php echo htmlspecialchars($data['title']); ?>" required>

            <label>Deskripsi</label>
            <textarea name="description"><?php echo htmlspecialchars($data['description']); ?></textarea>

            <label>Deadline</label>
            <input type="date" name="deadline" value="<?php echo $data['deadline']; ?>">

            <label>File Saat Ini</label>
            <div class="file-info">
                <span class="current-file">
                    <?php if($data['file']): ?>
                        <a href="upload/<?php echo $data['file']; ?>" target="_blank"><?php echo htmlspecialchars($data['file']); ?></a>
                    <?php else: ?>
                        Tidak ada file
                    <?php endif; ?>
                </span>
            </div>

            <label>Ganti File (Opsional)</label>
            <input type="file" name="new_file">
            <small>Kosongkan jika tidak ingin mengganti file</small>

            <label>Status</label>
            <select name="status">
                <option value="Open" <?php if($data['status'] == "Open") echo "selected"; ?>>Open</option>
                <option value="In Progress" <?php if($data['status'] == "In Progress") echo "selected"; ?>>In Progress</option>
                <option value="Done" <?php if($data['status'] == "Done") echo "selected"; ?>>Done</option>
            </select>

            <div class="btn-group">
                <button class="save" name="update">Simpan</button>
                <button type="button" class="cancel" onclick="window.location='<?= $role == 'admin' ? 'admin.php' : 'users.php' ?>'">Batal</button>
            </div>

        </form>

    </div>
</div>

</body>
</html>