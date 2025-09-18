<?php
session_start();
include 'db.php'; // Ensure this path is correct

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['user_name'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['user_image'] = $user['image'];

                $redirectPage = ($user['user_type'] == 'admin') ? 'dashborad.php' : 'dashborad.php';

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({ 
                            title: 'Login Successful!', 
                            text: 'Welcome, " . $_SESSION['user_name'] . "!',
                            icon: 'success' 
                        }).then(() => { window.location='$redirectPage'; });
                    });
                </script>";
            } else {
                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({ title: 'Login Failed!', text: 'Invalid Email or Password', icon: 'error' });
                    });
                </script>";
            }
        } else {
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({ title: 'Login Failed!', text: 'User not found!', icon: 'error' });
                });
            </script>";
        }
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>சிலம்புச் செல்வர் ம.பொ.சிவஞானம் | உள்நுழை</title>
    <meta name="description" content="">
    <meta name="keywords" content="">

    <!-- Favicons -->
    <link href="../assets/favicon.ico" rel="icon">
    <link href="../assets/favicon.ico" rel="apple-touch-icon">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            overflow: hidden;
        }

        .login-container {
            height: 100vh;
            background-color: #f2f5f4;
        }

        .login-image {
            background: url('../adminhub-master/img/arun-bg-1.jpg') no-repeat center center;
            background-size: cover;
        }

        .login-form {
            background-color: #fff;
            color: white;
            padding: 40px;
            border-radius: 10px;
            animation: fadeIn 1s ease-in-out;
            width: 75%;
            box-shadow: 0px 0px 13px -1px #b4fff3;
        }

        .form-control:focus {
            color: var(--bs-body-color);
            background-color: var(--bs-body-bg);
            outline: none;
            box-shadow: none;
        }

        @media(max-width:800px) {
            .login-form {
                background-color: #fff;
                color: white;
                padding: 40px;
                border-radius: 10px;
                animation: fadeIn 1s ease-in-out;
                width: 100%;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login {
            font-size: 20px;
            background-color: #1bbca3;
            border: none;
            color: #ffff;
        }

        .login:hover {
            border: 1px solid #1bbca3;
            color: #1bbca3;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row login-container">
            <div class="col-lg-6 d-none d-lg-block login-image"></div>
            <div class="col-lg-6 d-flex align-items-center justify-content-center">
                <div class="login-form">
                    <h2 class="text-center mb-4 text-dark">Login</h2>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label text-dark">Email address</label>
                            <input type="email" class="form-control" id="email" name="email"
                                placeholder="Enter your email" required>
                        </div>
                        <div class="mb-3 position-relative">
                            <label for="password" class="form-label text-dark">Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password" name="password"
                                    placeholder="Enter your password" required>
                                <span class="input-group-text" onclick="togglePassword()">
                                    <i class="fas fa-eye" id="eyeIcon"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn login px-5">Login</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>

</html>