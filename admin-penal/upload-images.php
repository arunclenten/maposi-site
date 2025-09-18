<?php
require 'db.php';
session_start();

// Delete image
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT iu.filename, it.title FROM image_uploads iu JOIN image_titles it ON iu.title_id = it.id WHERE iu.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $filePath = "images/{$row['title']}/{$row['filename']}";
        if (file_exists($filePath)) unlink($filePath);
        $pdo->prepare("DELETE FROM image_uploads WHERE id = ?")->execute([$id]);
        $_SESSION['alert'] = ['type' => 'success', 'message' => 'Image has been deleted.'];
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Image not found.'];
    }
    header("Location: upload-images.php");
    exit;
}

// Upload image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $title_id = $_POST['title_id'];
    $file = $_FILES['image'];

    if ($file['name'] && $title_id) {
        $stmt = $pdo->prepare("SELECT title FROM image_titles WHERE id = ?");
        $stmt->execute([$title_id]);
        $titleRow = $stmt->fetch();
        if ($titleRow) {
            $folder = "images/" . $titleRow['title'];
            $filename = basename($file['name']);
            $target = $folder . '/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $target)) {
                $pdo->prepare("INSERT INTO image_uploads (title_id, filename) VALUES (?, ?)")->execute([$title_id, $filename]);
                $_SESSION['alert'] = ['type' => 'success', 'message' => 'Image uploaded successfully.'];
            } else {
                $_SESSION['alert'] = ['type' => 'error', 'message' => 'Image upload failed.'];
            }
        } else {
            $_SESSION['alert'] = ['type' => 'error', 'message' => 'Invalid title selected.'];
        }
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Please select a title and image.'];
    }
    header("Location: upload-images.php");
    exit;
}

// Fetch data
$titles = $pdo->query("SELECT * FROM image_titles ORDER BY title ASC")->fetchAll();
$uploads = $pdo->query("SELECT iu.*, it.title FROM image_uploads iu JOIN image_titles it ON iu.title_id = it.id ORDER BY iu.id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Images</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        table { border-collapse: collapse; width: 100%; margin-top: 30px; }
        th, td { border: 1px solid #ccc; padding: 8px; }
    </style>
</head>
<body>

<?php if (isset($_SESSION['alert'])): ?>
<script>
    Swal.fire({
        icon: '<?= $_SESSION['alert']['type'] ?>',
        title: '<?= $_SESSION['alert']['type'] === 'success' ? 'Success!' : 'Oops...' ?>',
        text: '<?= $_SESSION['alert']['message'] ?>'
    });
</script>
<?php unset($_SESSION['alert']); endif; ?>

<h2>Upload Image to a Title Folder</h2>
<form method="POST" enctype="multipart/form-data">
    <label>Select Title:</label>
    <select name="title_id" required>
        <option value="">-- Select Title --</option>
        <?php foreach ($titles as $t): ?>
            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['title']) ?></option>
        <?php endforeach; ?>
    </select><br><br>

    <label>Select Image:</label>
    <input type="file" name="image" required accept="image/*"><br><br>

    <button type="submit" name="upload">Upload Image</button>
</form>

<h2>Uploaded Images</h2>
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Title</th>
            <th>Image</th>
            <th>Uploaded On</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($uploads as $index => $row): ?>
        <tr>
            <td><?= $index + 1 ?></td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><img src="images/<?= htmlspecialchars($row['title']) ?>/<?= htmlspecialchars($row['filename']) ?>" width="100"></td>
            <td><?= $row['created_at'] ?></td>
            <td><a href="#" onclick="deleteImage(<?= $row['id'] ?>)">Delete</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<script>
function deleteImage(id) {
    Swal.fire({
        title: "Are you sure?",
        text: "This image will be permanently deleted!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        confirmButtonText: "Yes, delete it!"
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "?delete=" + id;
        }
    });
}
</script>

</body>
</html>
