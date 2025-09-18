<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require 'db.php';

// Delete image
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT iu.filename, it.title FROM image_uploads iu JOIN image_titles it ON iu.title_id = it.id WHERE iu.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $filePath = "images/{$row['title']}/{$row['filename']}";
        if (file_exists($filePath))
            unlink($filePath);
        $pdo->prepare("DELETE FROM image_uploads WHERE id = ?")->execute([$id]);
        $_SESSION['alert'] = ['type' => 'success', 'message' => 'Image has been deleted.'];
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Image not found.'];
    }
    header("Location: add-newpost.php");
    exit;
}

// Upload multiple images
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload'])) {
    $title_id = $_POST['title_id'];
    $files = $_FILES['image'];

    if (!empty($files['name'][0]) && $title_id) {
        $stmt = $pdo->prepare("SELECT title FROM image_titles WHERE id = ?");
        $stmt->execute([$title_id]);
        $titleRow = $stmt->fetch();

        if ($titleRow) {
            $folder = "images/" . $titleRow['title'];
            if (!is_dir($folder)) {
                mkdir($folder, 0777, true);
            }

            $uploadSuccess = 0;
            $uploadFail = 0;
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'tif', 'tiff'];

            foreach ($files['name'] as $index => $name) {
                $filename = basename($name);
                $tmpName = $files['tmp_name'][$index];
                $target = $folder . '/' . $filename;

                if (move_uploaded_file($tmpName, $target)) {
                    $pdo->prepare("INSERT INTO image_uploads (title_id, filename) VALUES (?, ?)")->execute([$title_id, $filename]);
                    $uploadSuccess++;
                } else {
                    $uploadFail++;
                }
            }

            $_SESSION['alert'] = ['type' => 'success', 'message' => "$uploadSuccess image(s) uploaded. $uploadFail failed."];
        } else {
            $_SESSION['alert'] = ['type' => 'error', 'message' => 'Invalid title selected.'];
        }
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Please select a title and image(s).'];
    }
    header("Location: add-newpost.php");
    exit;
}

// Fetch titles and uploaded images
$titles = $pdo->query("SELECT * FROM image_titles ORDER BY title ASC")->fetchAll();
$uploads = $pdo->query("SELECT iu.*, it.title FROM image_uploads iu JOIN image_titles it ON iu.title_id = it.id ORDER BY iu.id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>சிலம்புச் செல்வர் ம.பொ.சிவஞானம்</title>
    <meta name="description" content="">
    <meta name="keywords" content="">

    <!-- Favicons -->
    <link href="../assets/favicon.ico" rel="icon">
    <link href="../assets/favicon.ico" rel="apple-touch-icon">


    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<style>
    .table-data {
        width: 100%;
        background: #fff;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
    }

    .order .head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }

    th,
    td {
        padding: 10px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    th {
        background: #f4f4f4;
    }

    .table-img {
        border-radius: 5px;
    }

    .status {
        padding: 5px 10px;
        border-radius: 5px;
        font-weight: bold;
        text-transform: capitalize;
    }

    .status.show {
        background: #28a745;
        color: #fff;
    }

    .status.hide {
        background: red;
        color: #fff;
    }

    .status.process {
        background: #cce5ff;
        color: #004085;
    }

    .btn {
        padding: 8px 12px;
        border-radius: 5px;
        text-decoration: none;
        font-weight: bold;
        display: inline-block;
        text-align: center;
    }

    .btn.edit {
        background: #1bbca3;
        color: white;
    }

    .btn.delete {
        background: #dc3545;
        color: white;
    }

    .btn.submit {
        background: #1bbca3;
        color: white;
        border: none;
        cursor: pointer;
        display: block;
        width: 100%;
        margin-top: 10px;
    }

    .post-form {
        display: flex;
        flex-direction: column;
        gap: 10px;
        background: #f9f9f9;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        max-width: 500px;
        margin: auto;
    }

    .book-heading {
        text-align: center;
        padding: 20px 0px;
    }

    .post-form input,
    .post-form textarea,
    .post-form select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
    }

    .pagination a {
        padding: 6px 12px;
        border: 1px solid #ccc;
        margin: 0 2px;
        text-decoration: none;
        color: #333;
    }

    .pagination a:hover {
        background: #eee;
    }
</style>

<body>
    <section id="sidebar">
        <a href="#" class="brand">
            <i class="bx bxs-smile"></i>
   <span class="text">மபொசி</span>
        </a>
        <ul class="side-menu top">
            <li><a href="dashborad.php"><i class="bx bxs-dashboard"></i> டாஷ்போர்டு</a></li>
            <li class="active">
                <a href="add-newpost.php">
                    <i class='bx bx-notepad'></i>
                    <span class="text">புகைப்படம்</span>
                </a>
            </li>
            <li>
                <a href="books.php">
                    <i class='bx bx-notepad'></i>
                    <span class="text">புத்தகம்</span>
                </a>
            </li>
            <li>
                <a href="article.php">
                    <i class='bx bx-notepad'></i>
                    <span class="text">செங்கோல்</span>
                </a>
            </li>
            <li>
                <a href="article-1.php">
                    <i class='bx bx-notepad'></i>
                    <span class="text">கட்டுரை</span>
                </a>
            </li>
            <li>
                <a href="videos.php">
                    <i class='bx bx-notepad'></i>
                    <span class="text">காணொலி</span>
                </a>
            </li>
        </ul>

        <ul class="side-menu">
            <li><a href="logout.php" class="logout" id="logout-btn"><i class='bx bx-log-out'></i> Logout</a></li>
        </ul>
    </section>

    <section id="content">
        <nav>
            <i class="bx bx-menu"></i>
            <form action="#">
                <div class="form-input">
                    <input type="search" placeholder="Search..." hidden />
                </div>
            </form>
            <a href="#" class="profile">
                <?php if (isset($_SESSION['user_image']) && !empty($_SESSION['user_image'])): ?>
                    <img src="./user-image/<?php echo htmlspecialchars($_SESSION['user_image']); ?>" alt="User Image">
                <?php else: ?>
                    <img src="img/people.png" alt="Default Profile">
                <?php endif; ?>
            </a>
            <p><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>


        </nav>

        <main>
            <div class="head-title">
                <div class="left">
                    <h1>புதிய பதிவு சேர்க்கவும்</h1>
                    <ul class="breadcrumb">
                        <li>
                            <a class="active" href="dashborad.php">டாஷ்போர்ட்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="add-newpost.php">புதிய பதிவு சேர்க்கவும்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="image-title.php">பதிவிற்கான தலைப்பை சேர்க்கவும்</a>
                        </li>
                    </ul>
                </div>

            </div>


            <?php if (isset($_SESSION['alert'])): ?>
                <script>
                    Swal.fire({
                        icon: '<?= $_SESSION['alert']['type'] ?>',
                        title: '<?= $_SESSION['alert']['type'] === 'success' ? 'Success!' : 'Oops...' ?>',
                        text: '<?= $_SESSION['alert']['message'] ?>'
                    });
                </script>
                <?php unset($_SESSION['alert']); endif; ?>

            <h2 class="book-heading">Image Upload</h2>
            <!-- Upload Form -->
            <form method="POST" enctype="multipart/form-data" class="post-form">
                <div class="mb-3">
                    <label class="form-label">Select Title:</label>
                    <select name="title_id" class="form-select" required>
                        <option value="">Select Title</option>
                        <?php foreach ($titles as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Select Image(s):</label>
                    <input type="file" name="image[]" class="form-control" multiple
                        accept=".jpg,.jpeg,.png,.gif,.tif,.tiff" required>
                </div>

                <button type="submit" name="upload" class="btn submit">Upload Images</button>
            </form>

            <?php
            // Pagination setup
            $limit = 10;
            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $start = ($page - 1) * $limit;

            // Count total rows
            $total = $pdo->query("SELECT COUNT(*) FROM image_uploads")->fetchColumn();
            $pages = ceil($total / $limit);

            // Fetch current page uploads with title joined
            $stmt = $pdo->prepare("
    SELECT iu.*, it.title 
    FROM image_uploads iu
    JOIN image_titles it ON iu.title_id = it.id
    ORDER BY iu.id DESC 
    LIMIT ?, ?
");
            $stmt->bindValue(1, $start, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $uploads = $stmt->fetchAll();
            ?>

            <div class="table-data">
                <div class="order">
                    <div class="head">
                        <h3>Uploaded Photos</h3>
                        <i class="bx bx-search"></i>
                        <i class="bx bx-filter"></i>
                    </div>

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
                                    <td><?= $start + $index + 1 ?></td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td><a href="images/<?= htmlspecialchars($row['title']) ?>/<?= htmlspecialchars($row['filename']) ?>"
                                            target="_blank" class="btn edit">View</a></td>
                                    <td><img src="images/<?= htmlspecialchars($row['title']) ?>/<?= htmlspecialchars($row['filename']) ?>"
                                            width="100"></td>
                                    <td><?= $row['created_at'] ?></td>
                                    <td>
                                        <a href="#" class="btn delete" onclick="deleteImage(<?= $row['id'] ?>)">
                                            <i class='fa-solid fa-trash'></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <div class="pagination" style="margin-top: 20px;">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>">&laquo; Prev</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <a href="?page=<?= $i ?>" <?= $i == $page ? 'style="font-weight:bold;"' : '' ?>><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $pages): ?>
                            <a href="?page=<?= $page + 1 ?>">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


        </main>
    </section>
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
    </script>
    <script>
        document.getElementById("logout-btn").addEventListener("click", function (event) {
            event.preventDefault(); // Prevent default action

            Swal.fire({
                title: "Are you sure?",
                text: "You will be logged out!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "  #1bbca3",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, Logout!"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "logout.php"; // Redirect to logout
                }
            });
        });

    </script>
    <script src="script.js"></script>
</body>

</html>