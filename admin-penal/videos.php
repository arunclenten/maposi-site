<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'db.php';

// Insert
if (isset($_POST['upload'])) {
    $title = $_POST['title'];
    $desc = $_POST['description'];
    $url = $_POST['youtube_url'];
    $date = $_POST['upload_date'];

    $stmt = $pdo->prepare("INSERT INTO videos (title, description, youtube_url, upload_date) VALUES (?, ?, ?, ?)");
    $stmt->execute([$title, $desc, $url, $date]);

    header("Location: videos.php?success=1");
    exit;
}

// Update
if (isset($_POST['update'])) {
    $id = $_POST['video_id'];
    $title = $_POST['title'];
    $desc = $_POST['description'];
    $url = $_POST['youtube_url'];
    $date = $_POST['upload_date'];

    $stmt = $pdo->prepare("UPDATE videos SET title = ?, description = ?, youtube_url = ?, upload_date = ? WHERE id = ?");
    $stmt->execute([$title, $desc, $url, $date, $id]);

    header("Location: videos.php?updated=1");
    exit;
}

// Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
    $stmt->execute([$_GET['delete']]);

    header("Location: videos.php?deleted=1");
    exit;
}

// Get single video for edit
$edit_video = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_video = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch all
$videos = $pdo->query("SELECT * FROM videos ORDER BY id DESC");
$video_titles = $pdo->query("SELECT * FROM video_titles ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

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

    .book-heading {
        text-align: center;
        padding: 20px 0px;
    }

    .table-heading {
        text-align: left;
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

    td.description-cell {
        white-space: pre-wrap;
        word-wrap: break-word;
        max-width: 300px;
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
            <li class="active">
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
                    <h1>காணொளி சேர்க்கவும்</h1>
                    <ul class="breadcrumb">
                        <li>
                            <a class="active" href="dashborad.php">டாஷ்போர்ட்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="videos.php">காணொளி சேர்க்கவும்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="video-title.php">தலைப்பை சேர்க்கவும்</a>
                        </li>
                    </ul>
                </div>

            </div>
            <h2 class="book-heading"><?= $edit_video ? "Edit Video" : "Upload New Video" ?></h2>
            <form method="post" class="post-form">
                <input type="hidden" name="video_id" value="<?= $edit_video['id'] ?? '' ?>">

                <!-- <label>Title:</label>
                <input type="text" name="title" required value="<?= $edit_video['title'] ?? '' ?>"><br> -->
                <label>Title:</label>
                <select name="title" required>
                    <option value="">-- Select Title --</option>
                    <?php foreach ($video_titles as $vt): ?>
                        <option value="<?= htmlspecialchars($vt['title']) ?>" <?= isset($edit_video['title']) && $edit_video['title'] === $vt['title'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($vt['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Description:</label>
                <textarea name="description" required><?= $edit_video['description'] ?? '' ?></textarea><br>

                <label>YouTube URL:</label>
                <input type="url" name="youtube_url" required value="<?= $edit_video['youtube_url'] ?? '' ?>"><br>

                <label>Upload Date:</label>
                <input type="date" name="upload_date" required
                    value="<?= $edit_video['upload_date'] ?? date('Y-m-d') ?>"><br>

                <button type="submit" class="btn submit" name="<?= $edit_video ? 'update' : 'upload' ?>">
                    <?= $edit_video ? 'Update' : 'Upload' ?>
                </button>
            </form>
            <!-- <h2 class="table-heading">Uploaded Videos</h2> -->
            <?php
            // Pagination setup
            $limit = 10;
            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $start = ($page - 1) * $limit;

            // Count total videos
            $total = $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
            $pages = ceil($total / $limit);

            // Fetch videos for current page
            $stmt = $pdo->prepare("SELECT * FROM videos ORDER BY id DESC LIMIT ?, ?");
            $stmt->bindValue(1, $start, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $videosList = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>

            <div class="table-data">
                <div class="order">
                    <div class="head">
                        <h3>Uploaded Videos</h3>
                        <i class="bx bx-search"></i>
                        <i class="bx bx-filter"></i>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>YouTube</th>
                                <th>Upload Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sno = $start + 1;
                            foreach ($videosList as $row):
                                ?>
                                <tr>
                                    <td><?= $sno++ ?></td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td class="description-cell"><?= nl2br(htmlspecialchars($row['description'])) ?></td>
                                    <td><a href="<?= htmlspecialchars($row['youtube_url']) ?>" target="_blank"
                                            class="btn view-btn">Watch</a></td>
                                    <td><?= htmlspecialchars($row['upload_date']) ?></td>
                                    <td>
                                        <a class='btn edit' href='?edit=<?= $row['id'] ?>'><i
                                                class='fa-solid fa-pen-to-square'></i></a>
                                        <a class='btn delete' href='#' onclick='confirmDelete(<?= $row['id'] ?>)'><i
                                                class='fa-solid fa-trash'></i></a>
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


            <script>
                $(document).ready(function () {
                    $('#videoTable').DataTable();
                });

                function confirmDelete(id) {
                    Swal.fire({
                        title: 'Are you sure?',
                        text: "This will delete the video entry!",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, delete it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = '?delete=' + id;
                        }
                    });
                }

                // SweetAlert feedback
                <?php if (isset($_GET['success'])): ?>
                    Swal.fire('Uploaded!', 'Video added successfully.', 'success');
                <?php elseif (isset($_GET['updated'])): ?>
                    Swal.fire('Updated!', 'Video updated successfully.', 'success');
                <?php elseif (isset($_GET['deleted'])): ?>
                    Swal.fire('Deleted!', 'Video deleted.', 'success');
                <?php endif; ?>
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