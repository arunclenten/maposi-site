<!-- <?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_name = $_POST['user_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $user_type = $_POST['user_type'];

    // Image Upload
    $image = $_FILES['image']['name'];
    $target = "user-image/" . basename($image);
    move_uploaded_file($_FILES['image']['tmp_name'], $target);

    // Insert User
    $stmt = $pdo->prepare("INSERT INTO users (user_name, email, password, image, user_type) VALUES (?, ?, ?, ?, ?)");
    if ($stmt->execute([$user_name, $email, $password, $image, $user_type])) {
        echo "<script>alert('User Registered Successfully!'); window.location='login.php';</script>";
    } else {
        echo "<script>alert('Registration Failed!');</script>";
    }
}
?>
<form method="POST" enctype="multipart/form-data">
    <input type="text" name="user_name" placeholder="User Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <input type="file" name="image" required>
    <select name="user_type">
        <option value="admin">Admin</option>
        <option value="user">User</option>
    </select>
    <button type="submit">Register</button>
</form> -->
