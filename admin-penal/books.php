<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'db.php';

$maxFileSize = 100 * 1024 * 1024; // 100MB
$errorMsg = "";

// Handle upload


if (isset($_POST['upload'])) {
    $title = $_POST['title'];
    $upload_date = $_POST['upload_date'];

    // Max file size: 100MB
    $maxFileSize = 100 * 1024 * 1024;

    if (!empty($_FILES['pdf']['name'])) {
        $fileType = mime_content_type($_FILES['pdf']['tmp_name']);
        $fileExtension = strtolower(pathinfo($_FILES['pdf']['name'], PATHINFO_EXTENSION));

        if ($fileExtension !== 'pdf' || $fileType !== 'application/pdf') {
            $errorMsg = "Error: Only PDF files are allowed.";
        } elseif ($_FILES['pdf']['size'] > $maxFileSize) {
            $errorMsg = "Error: File is too large. Maximum allowed size is 100MB.";
        } else {
            // ❌ No cleaning - use title directly
            $pdf = $title . '.pdf';
            $uploadDir = "pdf/";
            $targetPath = $uploadDir . $pdf;

            // Upload the file using title as the filename (overwrite if exists)
            if (move_uploaded_file($_FILES['pdf']['tmp_name'], $targetPath)) {
                // Save to database
                $stmt = $pdo->prepare("INSERT INTO books (title, pdf_file, upload_date) VALUES (?, ?, ?)");
                $stmt->execute([$title, $pdf, $upload_date]);

                header("Location: books.php?success=1");
                exit;
            } else {
                $errorMsg = "Error: Failed to upload file.";
            }
        }
    } else {
        $errorMsg = "Error: No file selected.";
    }
}



// Handle update
if (isset($_POST['update'])) {
    $id = $_POST['book_id'];
    $title = $_POST['title'];
    $upload_date = $_POST['upload_date'];
    $pdf = $_POST['existing_pdf'];

    if (!empty($_FILES['pdf']['name'])) {
        if ($_FILES['pdf']['size'] > $maxFileSize) {
            $errorMsg = "Error: File is too large. Maximum allowed size is 100MB.";
        } else {
            $pdf = time() . "_" . basename($_FILES['pdf']['name']);
            move_uploaded_file($_FILES['pdf']['tmp_name'], "pdf/$pdf");
        }
    }

    if (!$errorMsg) {
        $stmt = $pdo->prepare("UPDATE books SET title = ?, pdf_file = ?, upload_date = ? WHERE id = ?");
        $stmt->execute([$title, $pdf, $upload_date, $id]);
        header("Location: books.php?updated=1");
        exit;
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: books.php?deleted=1");
    exit;
}

// Get book to edit
$edit_book = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_book = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all books
$books = $pdo->query("SELECT * FROM books");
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
            <li class="active">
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
                    <h1>புத்தகங்களைச் சேர்க்கவும்</h1>
                    <ul class="breadcrumb">
                        <li>
                            <a class="active" href="dashborad.php">டாஷ்போர்ட்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="books.php"> புத்தகங்களைச் சேர்க்கவும்</a>
                        </li>
                    </ul>
                </div>

            </div>


            <h2 class="book-heading"><?= $edit_book ? "Edit Book" : "Upload New Book" ?></h2>

            <?php if ($errorMsg): ?>
                <script>
                    Swal.fire('Error', '<?= $errorMsg ?>', 'error');
                </script>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="post-form">
                <input type="hidden" name="book_id" value="<?= $edit_book['id'] ?? '' ?>">
                <label>Title:</label>
                <input type="text" name="title" required value="<?= $edit_book['title'] ?? '' ?>"> <br>

                <label>Upload Date:</label>
                <input type="date" name="upload_date" required
                    value="<?= $edit_book['upload_date'] ?? date('Y-m-d') ?>"><br>

                <label>PDF File (Max 100MB):</label>
                <input type="file" name="pdf">
                <?php if ($edit_book): ?>
                    <input type="hidden" name="existing_pdf" value="<?= $edit_book['pdf_file'] ?>">
                    Current File: <?= $edit_book['pdf_file'] ?> <br>
                <?php endif; ?>

                <button type="submit" class="btn submit" name="<?= $edit_book ? 'update' : 'upload' ?>">
                    <?= $edit_book ? "Update" : "Upload" ?>
                </button>
            </form>
            <?php
            // Pagination setup
            $limit = 10;
            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $start = ($page - 1) * $limit;

            // Count total titles
            $total = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
            $pages = ceil($total / $limit);

            // Fetch titles for current page
            $stmt = $pdo->prepare("SELECT * FROM books ORDER BY id DESC LIMIT ?, ?");
            $stmt->bindValue(1, $start, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $books = $stmt->fetchAll();
            ?>

            <div class="table-data">
                <div class="order">
                    <div class="head">
                        <h3>Uploaded Books</h3>
                        <i class="bx bx-search"></i>
                        <i class="bx bx-filter"></i>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Title</th>
                                <th>PDF</th>
                                <th>Upload Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sno = $start + 1; // So it shows correct serial number per page
                            foreach ($books as $row):
                                ?>
                                <tr>
                                    <td><?= $sno++ ?></td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td>
                                        <a href="pdf/<?= htmlspecialchars($row['pdf_file']) ?>" target="_blank"
                                            class="btn view-btn">View</a>
                                    </td>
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
    </section>
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this delete!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?delete=' + id;
                }
            });
        }

        <?php if (isset($_GET['success'])): ?>
            Swal.fire('Uploaded!', 'Book uploaded successfully.', 'success');
        <?php elseif (isset($_GET['updated'])): ?>
            Swal.fire('Updated!', 'Book updated successfully.', 'success');
        <?php elseif (isset($_GET['deleted'])): ?>
            Swal.fire('Deleted!', 'Book deleted successfully.', 'success');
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