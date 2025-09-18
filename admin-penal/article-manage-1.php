<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require 'db.php';
// ADD
if (isset($_POST['add'])) {
    $title = $_POST['title'];
    $image = $_FILES['image']['name'];
    $target = 'article/' . basename($image);
    if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
        $stmt = $pdo->prepare("INSERT INTO article1_title (title, image) VALUES (?, ?)");
        $stmt->execute([$title, $image]);
        $_SESSION['status'] = ['type' => 'success', 'msg' => 'Article Added!'];
    } else {
        $_SESSION['status'] = ['type' => 'error', 'msg' => 'Image upload failed.'];
    }
    header("Location: article-manage-1.php");
    exit;
}

// DELETE
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT image FROM article1_title WHERE id = ?");
    $stmt->execute([$id]);
    $img = $stmt->fetchColumn();
    if ($img && file_exists("article/$img"))
        unlink("article/$img");

    $stmt = $pdo->prepare("DELETE FROM article1_title WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['status'] = ['type' => 'success', 'msg' => 'Article Removed!'];
    header("Location: article-manage-1.php");
    exit;
}

// EDIT/UPDATE
if (isset($_POST['edit'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];

    if (!empty($_FILES['image']['name'])) {
        // Delete old image
        $stmt = $pdo->prepare("SELECT image FROM article1_title WHERE id = ?");
        $stmt->execute([$id]);
        $oldImage = $stmt->fetchColumn();
        if ($oldImage && file_exists("article/$oldImage"))
            unlink("article/$oldImage");

        $image = $_FILES['image']['name'];
        $target = 'article/' . basename($image);
        move_uploaded_file($_FILES['image']['tmp_name'], $target);

        $stmt = $pdo->prepare("UPDATE article1_title SET title = ?, image = ? WHERE id = ?");
        $stmt->execute([$title, $image, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE article1_title SET title = ? WHERE id = ?");
        $stmt->execute([$title, $id]);
    }

    $_SESSION['status'] = ['type' => 'success', 'msg' => 'Article Updated!'];
    header("Location: article-manage-1.php");
    exit;
}

// FETCH
$articles = $pdo->query("SELECT * FROM article1_title ORDER BY created_at DESC")->fetchAll();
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
    <!-- SweetAlert2 CDN -->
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
        border: none;
    }

    .btn.edit {
        background: #1bbca3;
        color: white;
    }

    .btn.delete {
        background: #dc3545;
        color: white;
    }

    .book-heading {
        text-align: center;
        padding: 20px 0px;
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
        gap: 0px;
        background: #f9f9f9;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        max-width: 500px;
        margin: auto;
        margin-top: 23px;
    }

    .post-form input,
    .post-form textarea,
    .post-form select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
    }

    .btn.view-btn {
        background-color: #1bbca3;
        /* Blue */
        color: white;
        padding: 6px 12px;
        border-radius: 5px;
        text-decoration: none;
        font-weight: bold;
        display: inline-block;
        transition: background-color 0.3s ease;
    }

    .btn.view-btn:hover {
        background-color: #dc3545;
        /* Darker blue on hover */
    }

    .cencel {
        margin-top: 20px;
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
            <li><a href="dashborad.php"><i class="bx bxs-dashboard"></i>டாஷ்போர்டு</a></li>
            <li>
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

            <li >
                <a href="article.php">
                    <i class='bx bx-notepad'></i>
                    <span class="text">செங்கோல்</span>
                </a>
            </li>
            <li class="active">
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
                    <h1>தலைப்பை சேர்க்கவும்</h1>
                    <ul class="breadcrumb">
                        <li>
                            <a class="active" href="dashborad.php">டாஷ்போர்ட்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="article-1.php">கட்டுரை சேர்க்கவும்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="article-manage-1.php">தலைப்பை சேர்க்கவும்</a>
                        </li>
                    </ul>

                </div>

            </div>
            <?php if (isset($_SESSION['status'])): ?>
                <script>
                    Swal.fire({
                        icon: '<?= $_SESSION['status']['type'] ?>',
                        title: '<?= $_SESSION['status']['msg'] ?>',
                        confirmButtonText: 'OK'
                    });
                </script>
                <?php unset($_SESSION['status']); ?>
            <?php endif; ?>

            <h2 class="book-heading">Add Article</h2>
            <form method="post" enctype="multipart/form-data" class="post-form">
                <label>Title:</label>
                <input type="text" name="title" required placeholder="Enter title">
                <label>Title-Image:</label>
                <input type="file" name="image" accept="image/*" required>
                <button type="submit" class="btn submit" name="add">Add</button>
            </form>

            <!-- Edit Modal -->

            <form method="POST" enctype="multipart/form-data" id="editForm" style="display:none;" class="post-form"
                style="margin-top: 20px !importent;">
                <input type="hidden" name="id" id="editId">
                <label>Title:</label>
                <input type="text" name="title" id="editTitle" required>
                <label>Title-Image:</label>
                <input type="file" name="image" accept="image/*">
                <button type="submit" class="btn submit" name="edit">Update</button>
                <button type="button" class="btn delete cencel"
                    onclick="document.getElementById('editForm').style.display='none'">Cancel</button>
            </form>
            <?php
            // Pagination setup
            $limit = 10;
            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $start = ($page - 1) * $limit;

            // Count total titles
            $total = $pdo->query("SELECT COUNT(*) FROM article1_title")->fetchColumn();
            $pages = ceil($total / $limit);

            // Fetch titles for current page
            $stmt = $pdo->prepare("SELECT * FROM article1_title ORDER BY id DESC LIMIT ?, ?");
            $stmt->bindValue(1, $start, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $titles = $stmt->fetchAll();
            ?>

            <div class="table-data">
                <div class="order">
                    <div class="head">
                        <h3>Uploaded Title</h3>
                        <i class="bx bx-search"></i>
                        <i class="bx bx-filter"></i>
                    </div>

                    <table>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Image</th>
                            <th>Action</th>
                        </tr>
                        <?php foreach ($titles as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['title']) ?></td>
                                <td>
                                    <img src="article/<?= htmlspecialchars($row['image']) ?>" width="80">
                                </td>
                                <td>
                                    <button class="btn edit"
                                        onclick="editArticle(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['title'])) ?>')">
                                        <i class='fa-solid fa-pen-to-square'></i>
                                    </button>
                                    <button class="btn delete" onclick="confirmDelete(<?= $row['id'] ?>)">
                                        <i class='fa-solid fa-trash'></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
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



    </section>


    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: 'You want to delete this article?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location = '?delete=' + id;
                }
            });
        }

        function editArticle(id, title) {
            document.getElementById('editId').value = id;
            document.getElementById('editTitle').value = title;
            document.getElementById('editForm').style.display = 'block';
            window.scrollTo(0, 0);
        }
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