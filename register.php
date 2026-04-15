<?php
include 'koneksi.php';

if(isset($_POST['register'])){
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'users'; // ROLE OTOMATIS STAFF

    // cek username sudah ada atau belum
    $cek = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");

    if(mysqli_num_rows($cek) > 0){
        echo "<script>alert('Username sudah digunakan!');</script>";
    } else {
        mysqli_query($conn, "INSERT INTO users (username,password,role) 
                             VALUES ('$username','$password','$role')");

        echo "<script>alert('Registrasi berhasil!'); window.location='login.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register OfficeTask</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #8B9DAF; 
        }
        .card {
            border: none;
            border-radius: 20px;
            background: #D7CEC8; 
        }
        .card-body {
            padding: 2rem;
        }
        h3 {
            color: #3E4A53;
            font-weight: 600;
            letter-spacing: 1px;
        }
        label {
            color: #4A5A66;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        .form-control {
            background-color: #EAE5DF;
            border: 1px solid #B7AA9D;
            border-radius: 12px;
            padding: 0.6rem 1rem;
            color: #2E3B43;
        }
        .form-control:focus {
            background-color: #F3EFEA;
            border-color: #8B7A6B;
            box-shadow: 0 0 0 0.2rem rgba(100, 90, 80, 0.2);
        }
        .btn-neutral {
            background-color: #6B7F8C;
            border: none;
            border-radius: 40px;
            padding: 0.7rem;
            font-weight: 500;
            transition: all 0.2s ease;
            color: white;
        }
        .btn-neutral:hover {
            background-color: #4D6270;
            transform: translateY(-1px);
        }
        a {
            color: #5D6F7A;
            text-decoration: none;
            font-weight: 500;
        }
        a:hover {
            color: #2C404E;
            text-decoration: underline;
        }
        .shadow {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15) !important;
        }
    </style>
</head>

<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-4">

            <div class="card shadow">
                <div class="card-body">

                    <h3 class="text-center mb-4">Register</h3>

                    <form method="POST">

                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <button name="register" class="btn-neutral w-100">
                            Daftar
                        </button>

                    </form>

                    <div class="text-center mt-3">
                        <a href="login.php">Sudah punya akun? Login</a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>