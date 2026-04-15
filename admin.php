<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

if(isset($_GET['hapus'])){
    mysqli_query($conn, "DELETE FROM tasks WHERE id='{$_GET['hapus']}'");
    header("Location: admin.php");
    exit;
}

$tugas = mysqli_query($conn, "SELECT tasks.*, users.username FROM tasks LEFT JOIN users ON tasks.user_id = users.id");

$users = mysqli_query($conn, "SELECT * FROM users");

$status_open = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tasks WHERE status='Open'"))['total'];
$status_progress = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tasks WHERE status='In Progress'"))['total'];
$status_done = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tasks WHERE status='Done'"))['total'];

// Simpan data ke array
$data_tugas = [];
while($row = mysqli_fetch_assoc($tugas)) {
    $data_tugas[] = $row;
}

$total_task = count($data_tugas);
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Dashboard - OfficeTask</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', system-ui; background: #8B9DAF; }

.header {
    background: #4D6270;
    padding: 15px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.logo { font-size: 1.2rem; font-weight: bold; }
.logo span { font-weight: normal; }

.user-info { display: flex; align-items: center; gap: 15px; }
.user-greeting { background: #6B7F8C; padding: 6px 18px; border-radius: 40px; font-size: 13px; }
.btn-logout { background: #8B7A6B; padding: 6px 18px; border-radius: 40px; text-decoration: none; color: white; font-size: 13px; transition: 0.2s; }
.btn-logout:hover { background: #6B5E52; color: white; }

.hero {
    background: #6B7F8C;
    margin: 20px;
    padding: 25px;
    border-radius: 16px;
    color: white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.hero h2 { margin-bottom: 8px; font-weight: 600; }
.hero p { opacity: 0.9; }

.cards {
    display: flex;
    gap: 20px;
    margin: 20px;
}

.card {
    flex: 1;
    background: #D7CEC8;
    padding: 20px;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: transform 0.2s;
}
.card:hover { transform: translateY(-3px); }
.card h2 { color: #4D6270; font-size: 2rem; font-weight: 700; margin: 0; }
.card h4 { color: #5D6F7A; font-size: 13px; margin: 0 0 8px 0; }

.container-custom { margin: 20px; }

.box {
    background: #D7CEC8;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.box-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 12px;
    border-bottom: 2px solid #B7AA9D;
}
.box-header h3 { color: #3E4A53; font-weight: 600; margin: 0; }

.header-right { display: flex; align-items: center; gap: 10px; }

.status-badge-sm {
    padding: 6px 14px;
    border-radius: 40px;
    font-size: 12px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.status-badge-sm.open { background: #A3B5A5; color: #2A3B2F; }
.status-badge-sm.progress { background: #D4B896; color: #4A3A1A; }
.status-badge-sm.done { background: #9EADB8; color: #2C404E; }

.btn-tambah {
    background: #6B7F8C;
    color: white;
    padding: 6px 18px;
    border-radius: 40px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    transition: 0.2s;
}
.btn-tambah:hover { background: #4D6270; color: white; }

table { width: 100%; border-collapse: collapse; }
th, td { padding: 12px 10px; text-align: left; border-bottom: 1px solid #B7AA9D; }
th { background: #C5B9AE; color: #3E4A53; font-weight: 600; font-size: 14px; }
tr:hover { background: #C9BFB5; }

.status {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 40px;
    font-size: 11px;
    font-weight: 500;
}
.status-open { background: #A3B5A5; color: #2A3B2F; }
.status-progress { background: #D4B896; color: #4A3A1A; }
.status-done { background: #9EADB8; color: #2C404E; }

.btn-edit, .btn-delete {
    padding: 4px 12px;
    border-radius: 40px;
    font-size: 12px;
    text-decoration: none;
    display: inline-block;
    margin: 0 2px;
}
.btn-edit { background: #A3B5A5; color: #2A3B2F; }
.btn-edit:hover { background: #8DA08F; color: #1E2B22; }
.btn-delete { background: #C5A3A3; color: #5E3A3A; }
.btn-delete:hover { background: #B88B8B; color: #3E2525; }

.empty-data {
    text-align: center;
    padding: 40px;
    color: #6B5E52;
    font-style: italic;
}

.btn-file {
    background: #9EADB8;
    color: #2C404E;
    padding: 4px 12px;
    border-radius: 40px;
    font-size: 11px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.btn-file:hover { background: #8B9DAF; color: #1E2B22; }

.no-file {
    color: #8B7A6B;
    font-size: 11px;
    font-style: italic;
}

.desc-preview {
    min-width: 200px;
    max-width: 350px;
    word-wrap: break-word;
    white-space: normal;
    line-height: 1.4;
}

/* Style untuk kolom created_at agar tidak terlalu lebar */
.td-created {
    white-space: nowrap;
    font-size: 12px;
}
</style>
</head>
<body>

<div class="header">
    <div class="logo">OfficeTask | Admin</div>
    <div class="user-info">
        <div class="user-greeting"> <?= $_SESSION['username'] ?></div>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="hero">
    <h2>Dashboard Manager</h2>
    <p>Kelola semua data task & user</p>
</div>

<div class="cards">
    <div class="card"><h4>Total Task</h4><h2><?= $total_task ?></h2></div>
    <div class="card"><h4>Total User</h4><h2><?= mysqli_num_rows($users) ?></h2></div>
</div>

<div class="container-custom">
    <div class="box">
        <div class="box-header">
            <h3>Daftar Task</h3>
            <div class="header-right">
                <div class="status-badge-sm open">Open <?= $status_open ?></div>
                <div class="status-badge-sm progress">Progress <?= $status_progress ?></div>
                <div class="status-badge-sm done">Done <?= $status_done ?></div>
                <a href="tambah_tugas.php" class="btn-tambah">Tambah</a>
            </div>
        </div>
        
        <?php if(empty($data_tugas)): ?>
            <div class="empty-data">Belum ada task. Silakan tambah task baru.</div>
        <?php else: ?>
        <div style="overflow-x: auto;">
             <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Title</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Deadline</th>
                        <th>created_at</th>
                        <th>File</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($data_tugas as $t): ?>
                    <tr>
                        <td><?= $t['id'] ?></td>
                        <td><?= $t['username'] ?? '-' ?></td>
                        <td><?= htmlspecialchars($t['title']) ?></td>
                        <td class="desc-preview" title="<?= htmlspecialchars($t['description'] ?? '') ?>">
                            <?= htmlspecialchars($t['description'] ?? '-') ?>
                        </td>
                        <td>
                            <?php 
                            $class = '';
                            if($t['status'] == 'Open') $class = 'status-open';
                            elseif($t['status'] == 'In Progress') $class = 'status-progress';
                            else $class = 'status-done';
                            ?>
                            <span class="status <?= $class ?>"><?= $t['status'] ?></span>
                        </td>
                        <td><?= $t['deadline'] ?: '-' ?></td>
                        <td class="td-created"><?= date('d/m/y H:i', strtotime($t['created_at'])) ?></td>
                        <td>
                            <?php if(!empty($t['file'])): ?>
                                <a href="upload/<?= $t['file'] ?>" class="btn-file" target="_blank">File</a>
                            <?php else: ?>
                                <span class="no-file">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="edit_tugas.php?id=<?= $t['id'] ?>" class="btn-edit">Edit</a>
                            <a href="admin.php?hapus=<?= $t['id'] ?>" class="btn-delete" onclick="return confirm('Hapus task ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
             </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="box">
        <div class="box-header"><h3>Daftar User</h3></div>
        <div style="overflow-x: auto;">
             <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($users, 0);
                    while($u = mysqli_fetch_assoc($users)): 
                    ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= $u['username'] ?></td>
                        <td><?= $u['role'] == 'admin' ? 'Admin (Manager)' : 'Users (Staff)' ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
             </table>
        </div>
    </div>
</div>

</body>
</html>