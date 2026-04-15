<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] == 'admin') {
    header("Location: " . ($_SESSION['role'] == 'admin' ? 'admin.php' : 'login.php'));
    exit;
}

$user_id = $_SESSION['user_id'] ?? mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM users WHERE username='{$_SESSION['username']}'"))['id'];
$_SESSION['user_id'] = $user_id;

// Update status
if(isset($_POST['status'])){
    $id = $_POST['id'];
    $status = $_POST['status'];
    mysqli_query($conn, "UPDATE tasks SET status='$status' WHERE id='$id' AND user_id='$user_id'");
    exit;
}

// Upload file
if(isset($_POST['upload_file'])){
    $id = $_POST['id'];
    $file = $_FILES['file_tugas'];
    $folder = "upload/";
    
    if($file['name']){
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf','doc','docx','jpg','jpeg','png'];
        
        if(in_array($ext, $allowed)){
            $nama_baru = time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
            if(move_uploaded_file($file['tmp_name'], $folder . $nama_baru)){
                mysqli_query($conn, "UPDATE tasks SET file='$nama_baru' WHERE id='$id' AND user_id='$user_id'");
                echo "success";
            } else echo "error";
        } else echo "format";
    }
    exit;
}

$tasks = mysqli_query($conn, "SELECT * FROM tasks WHERE user_id='$user_id' ORDER BY id DESC");
$tasks_arr = [];
while($row = mysqli_fetch_assoc($tasks)) $tasks_arr[] = $row;

$total = count($tasks_arr);
$open = $progress = $done = 0;
foreach($tasks_arr as $t){
    if($t['status'] == 'Open') $open++;
    elseif($t['status'] == 'In Progress') $progress++;
    else $done++;
}
?>

<!DOCTYPE html>
<html>
<head>
<title><?= $_SESSION['username'] ?> - Dashboard</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',system-ui;background:#8B9DAF;}
.header{background:#4D6270;padding:12px 20px;display:flex;justify-content:space-between;color:white;align-items:center;}
.logo{font-weight:bold;}
.user-name{background:#6B7F8C;padding:5px 15px;border-radius:40px;font-size:12px;}
.logout-btn{background:#8B7A6B;padding:5px 15px;border-radius:40px;text-decoration:none;color:white;font-size:12px;}
.dashboard-title{background:#D7CEC8;margin:15px;padding:12px 15px;border-radius:12px;}
.dashboard-title h2{color:#3E4A53;font-size:1.2rem;}
.stats{display:flex;gap:15px;margin:15px;}
.stat-card{background:#D7CEC8;flex:1;padding:12px;border-radius:12px;text-align:center;}
.stat-card .number{font-size:24px;font-weight:bold;color:#4D6270;}
.stat-card .label{font-size:11px;color:#5D6F7A;}
.board{display:flex;gap:15px;padding:15px;overflow-x:auto;}
.col{min-width:300px;flex:1;}
.col-title{padding:10px;text-align:center;color:white;border-radius:10px;font-weight:bold;font-size:13px;}
.open{background:#6B7F8C;}
.progress{background:#5D6F7A;}
.done{background:#4D6270;}
.col-body{background:#C5B9AE;padding:10px;margin-top:8px;border-radius:10px;min-height:450px;}
.card{background:#EAE5DF;padding:10px;border-radius:10px;margin-bottom:8px;border-left:3px solid;}
.card-title{font-weight:bold;font-size:13px;color:#3E4A53;}
.card-desc{font-size:11px;color:#5D6F7A;margin:5px 0;}
.status-badge{display:inline-block;padding:2px 10px;border-radius:40px;font-size:10px;font-weight:500;}
.status-open{background:#A3B5A5;color:#2A3B2F;}
.status-progress{background:#D4B896;color:#4A3A1A;}
.status-done{background:#9EADB8;color:#2C404E;}
.deadline{font-size:10px;color:#8B6B5E;margin:4px 0;}
.created{font-size:10px;color:#8B6B5E;margin:4px 0;}
.file-link{font-size:10px;color:#4D6270;text-decoration:none;display:inline-block;margin-top:5px;}
.file-link:hover{text-decoration:underline;}
.btn-pindah{background:#4D6270;color:white;border:none;padding:4px 10px;border-radius:30px;font-size:12px;cursor:pointer;margin-top:6px;}
.btn-pindah:hover{background:#3A4A55;}
.btn-pindah:disabled{opacity:0.5;cursor:not-allowed;}
.btn-upload{background:#f39c12;color:white;border:none;padding:4px 10px;border-radius:30px;font-size:11px;cursor:pointer;margin-top:6px;margin-left:5px;}
.btn-upload:hover{background:#e67e22;}
.empty-state{text-align:center;padding:30px;color:#5D6F7A;font-size:12px;}
.modal{display:none;position:fixed;z-index:1000;left:0;top:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center;}
.modal-content{background:#D7CEC8;padding:25px;border-radius:16px;width:380px;text-align:center;border-left:3px solid #4D6270;}
.modal-content h3{color:#3E4A53;margin-bottom:20px;}
.modal-content input{width:100%;padding:10px;margin:15px 0;border:1px solid #B7AA9D;border-radius:10px;background:#EAE5DF;}
.modal-content button{padding:10px 20px;margin:5px;border:none;border-radius:30px;cursor:pointer;font-size:13px;}
.btn-save{background:#27ae60;color:white;}
.btn-save:hover{background:#229954;}
.btn-cancel{background:#e74c3c;color:white;}
.btn-cancel:hover{background:#c0392b;}
.loading{display:none;color:#3498db;margin-top:10px;font-size:12px;}
.file-info{display:flex;align-items:center;gap:5px;flex-wrap:wrap;margin-top:5px;}
.btn-file{background:#4D6270;color:white;border:none;padding:4px 10px;border-radius:30px;font-size:11px;cursor:pointer;margin-top:5px;display:inline-block;}
.btn-file:hover{background:#3A4A55;}
</style>
</head>
<body>

<div class="header">
    <div class="logo">OfficeTask | Users</div>
    <div style="display:flex;gap:10px;align-items:center;">
        <div class="user-name"><?= $_SESSION['username'] ?></div>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="dashboard-title">
    <h2>Dashboard Staff</h2>
    <p>Tugas yang diberikan khusus untuk Anda</p>
</div>

<div class="stats">
    <div class="stat-card"><div class="number"><?= $total ?></div><div class="label">Total Tugas</div></div>
    <div class="stat-card"><div class="number"><?= $open ?></div><div class="label">Open</div></div>
    <div class="stat-card"><div class="number"><?= $progress ?></div><div class="label">Progress</div></div>
    <div class="stat-card"><div class="number"><?= $done ?></div><div class="label">Done</div></div>
</div>

<div class="board">
    <div class="col"><div class="col-title open">Open</div><div class="col-body" id="Open"></div></div>
    <div class="col"><div class="col-title progress">In Progress</div><div class="col-body" id="In_Progress"></div></div>
    <div class="col"><div class="col-title done">Done</div><div class="col-body" id="Done"></div></div>
</div>

<!-- Modal Upload -->
<div id="modalUpload" class="modal">
    <div class="modal-content">
        <h3> Upload File Tugas</h3>
        <input type="file" id="inputFile" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
        <div class="loading" id="loadingUpload">Mengupload...</div>
        <button class="btn-save" onclick="prosesUpload()">Upload</button>
        <button class="btn-cancel" onclick="tutupModal()">Batal</button>
    </div>
</div>

<!-- Modal Lihat File -->
<div id="modalFile" class="modal">
    <div class="modal-content">
        <h3> Lihat File</h3>
        <div id="previewFile" style="margin:15px 0; min-height:200px;">
            <iframe id="fileViewer" style="width:100%; height:400px; border:none;"></iframe>
        </div>
        <button class="btn-cancel" onclick="tutupModalFile()">Kembali ke Dashboard</button>
    </div>
</div>

<script>
const dataTugas = <?= json_encode($tasks_arr) ?>;
let idTugasUpload = null;

// Format tanggal untuk created_at
function formatDate(dateString) {
    if(!dateString) return '-';
    let date = new Date(dateString);
    let day = String(date.getDate()).padStart(2, '0');
    let month = String(date.getMonth() + 1).padStart(2, '0');
    let year = String(date.getFullYear()).slice(-2);
    let hours = String(date.getHours()).padStart(2, '0');
    let minutes = String(date.getMinutes()).padStart(2, '0');
    return `${day}/${month}/${year} ${hours}:${minutes}`;
}

// Pindah status via tombol
function pindahStatus(id, status){
    let baru = '';
    if(status == 'Open') baru = 'In Progress';
    else if(status == 'In Progress') baru = 'Done';
    else return;
    
    fetch('', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'id=' + id + '&status=' + baru
    }).then(() => location.reload());
}

// Modal Upload
function bukaModalUpload(id){
    idTugasUpload = id;
    document.getElementById('modalUpload').style.display = 'flex';
    document.getElementById('inputFile').value = '';
    document.getElementById('loadingUpload').style.display = 'none';
}

function tutupModal(){
    document.getElementById('modalUpload').style.display = 'none';
    idTugasUpload = null;
}

// Modal Lihat File
function bukaModalFile(filePath){
    document.getElementById('modalFile').style.display = 'flex';
    let viewer = document.getElementById('fileViewer');
    let ext = filePath.split('.').pop().toLowerCase();
    
    if(ext == 'pdf' || ext == 'jpg' || ext == 'jpeg' || ext == 'png'){
        viewer.src = filePath;
    } else {
        window.open(filePath, '_blank');
        tutupModalFile();
        return;
    }
}

function tutupModalFile(){
    document.getElementById('modalFile').style.display = 'none';
    document.getElementById('fileViewer').src = '';
}

function prosesUpload(){
    let file = document.getElementById('inputFile').files[0];
    if(!file){
        alert('Pilih file terlebih dahulu!');
        return;
    }
    
    let loading = document.getElementById('loadingUpload');
    loading.style.display = 'block';
    
    let formData = new FormData();
    formData.append('id', idTugasUpload);
    formData.append('file_tugas', file);
    formData.append('upload_file', '1');
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(data => {
        loading.style.display = 'none';
        if(data == 'success'){
            alert('File berhasil diupload!');
            location.reload();
        } else if(data == 'format'){
            alert('Format file tidak didukung! Gunakan: PDF, DOC, DOCX, JPG, PNG');
        } else {
            alert('Gagal mengupload file!');
        }
        tutupModal();
    })
    .catch(err => {
        loading.style.display = 'none';
        alert('Terjadi kesalahan!');
        tutupModal();
    });
}

// Tutup modal klik di luar
window.onclick = function(e){
    let modalUpload = document.getElementById('modalUpload');
    let modalFile = document.getElementById('modalFile');
    if(e.target == modalUpload) tutupModal();
    if(e.target == modalFile) tutupModalFile();
}

// Escape HTML
function escapeHtml(str){
    if(!str) return '';
    return str.replace(/[&<>]/g, function(m){
        if(m == '&') return '&amp;';
        if(m == '<') return '&lt;';
        if(m == '>') return '&gt;';
        return m;
    });
}

// Tampilkan tugas ke board
function tampilkanTugas(){
    document.getElementById('Open').innerHTML = '';
    document.getElementById('In_Progress').innerHTML = '';
    document.getElementById('Done').innerHTML = '';
    
    if(dataTugas.length == 0){
        document.getElementById('Open').innerHTML = '<div class="empty-state">Belum ada tugas</div>';
        document.getElementById('In_Progress').innerHTML = '<div class="empty-state">Belum ada tugas</div>';
        document.getElementById('Done').innerHTML = '<div class="empty-state">Belum ada tugas</div>';
        return;
    }
    
    for(let t of dataTugas){
        let warna = t.status == 'Open' ? '#6B7F8C' : (t.status == 'In Progress' ? '#5D6F7A' : '#4D6270');
        let badge = t.status == 'Open' ? 'status-open' : (t.status == 'In Progress' ? 'status-progress' : 'status-done');
        
        let tombol = '';
        if(t.status == 'Open'){
            tombol = `<button class="btn-pindah" onclick="pindahStatus(${t.id},'${t.status}')">→</button>`;
        } else if(t.status == 'In Progress'){
            tombol = `<button class="btn-pindah" onclick="pindahStatus(${t.id},'${t.status}')">→</button>`;
        } else {
            tombol = `<button class="btn-pindah" disabled>✓</button>`;
        }
        
        let fileHtml = '';
        if(t.file){
            fileHtml = `<div class="file-info">
                            <button class="btn-file" onclick="bukaModalFile('upload/${t.file}')"> File</button>
                            <button class="btn-upload" onclick="bukaModalUpload(${t.id})"> Ganti</button>
                        </div>`;
        } else {
            fileHtml = `<div class="file-info">
                            <button class="btn-upload" onclick="bukaModalUpload(${t.id})"> Upload File</button>
                        </div>`;
        }
        
        let card = document.createElement('div');
        card.className = 'card';
        card.id = 'task_' + t.id;
        card.style.borderLeftColor = warna;
        card.innerHTML = `
            <div class="card-title">${escapeHtml(t.title)}</div>
            <div class="card-desc">${escapeHtml(t.description) || '-'}</div>
            <span class="status-badge ${badge}">${t.status}</span>
            ${t.deadline ? `<div class="deadline"> Deadline: ${t.deadline}</div>` : ''}
            <div class="created"> Created_at: ${formatDate(t.created_at)}</div>
            ${fileHtml}
            <div>${tombol}</div>
        `;
        
        let target = t.status == 'Open' ? 'Open' : (t.status == 'In Progress' ? 'In_Progress' : 'Done');
        document.getElementById(target).appendChild(card);
    }
}

tampilkanTugas();
</script>

</body>
</html>