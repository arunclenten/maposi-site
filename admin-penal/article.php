<?php
// Start the session
session_start();

// Check if user is logged in; if not, redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Include the database connection
require 'db.php';

/**
 * Custom error function to set error message in session and redirect back
 */
function errorMsg($msg)
{
    $_SESSION['message'] = $msg;
    $_SESSION['type'] = 'error';
    header('Location: article.php');
    exit;
}

// --- HANDLE DELETE ACTION ---

// If ?delete=ID is present in the URL, delete that file entry
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM article_files WHERE id = ?")->execute([$_GET['delete']]);
    $_SESSION['message'] = 'Deleted successfully';
    $_SESSION['type'] = 'success';
    header('Location: article.php');
    exit;
}

// --- FETCH TITLES FOR SELECT BOX (IF NEEDED) ---

$titleOptions = $pdo->query("SELECT id, title FROM articles_title ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

// --- HANDLE FILE UPLOAD ---

if (isset($_POST['submit'])) {
    extract($_POST); // Extract form fields like year, month, title, upload_type, etc.

    // Define base directories for uploads
    $base_dir_pdf = 'uploads/pdf/';
    $base_dir_img = 'uploads/image/';

    // Ensure upload folders exist
    foreach ([$base_dir_pdf, $base_dir_img] as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
    }

    // Get the raw title name for use in filename
    $titleStmt = $pdo->prepare("SELECT title FROM articles_title WHERE id = ?");
    $titleStmt->execute([$title]);
    $titleRaw = $titleStmt->fetchColumn();

    // Sanitize the title for use in file name
    $titleName = preg_replace('/[^\p{Tamil}a-zA-Z0-9 ]/u', '', $titleRaw);
    $titleName = preg_replace('/\s+/', '', $titleName);

    // Loop through week 1 to 5 to handle multiple uploads
    for ($w = 1; $w <= 5; $w++) {
        $weekLabel = (string) $w;
        $fileName = null;
        $finalUploadType = null;

        // Case 1: Multi image converted to PDF and uploaded as base64
        if ($upload_type === 'multi_image') {
            $generated_key = "generated_pdf_w$w";
            $generated_pdf = $_POST[$generated_key] ?? '';

            if ($generated_pdf) {
                $fileName = "{$titleName}_{$year}_{$month}_W{$weekLabel}.pdf";
                file_put_contents($base_dir_pdf . $fileName, base64_decode($generated_pdf));
                $finalUploadType = 'pdf';
            } else {
                continue; // Skip this week if no data
            }
        }
        // Case 2: Single image or PDF file upload
        elseif ($upload_type === 'image' || $upload_type === 'pdf') {
            $input = "file_w$w";

            if (!empty($_FILES[$input]['name'])) {
                $ext = strtolower(pathinfo($_FILES[$input]['name'], PATHINFO_EXTENSION));

                // Validate image formats
                if ($upload_type === 'image' && !in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    errorMsg("W$w: Only image files allowed");
                }

                // Validate PDF format
                if ($upload_type === 'pdf' && $ext !== 'pdf') {
                    errorMsg("W$w: Only PDF files allowed");
                }

                // Generate the file name
                $fileName = "{$titleName}_{$year}_{$month}_W{$weekLabel}." . ($upload_type === 'image' ? $ext : 'pdf');
                $uploadPath = ($upload_type === 'image') ? $base_dir_img : $base_dir_pdf;

                // Move the uploaded file to its directory
                move_uploaded_file($_FILES[$input]['tmp_name'], $uploadPath . $fileName);
                $finalUploadType = $upload_type;
            } else {
                continue;
            }
        }

        // Save the upload record in the database
        if ($fileName && isset($finalUploadType)) {
            $stmt = $pdo->prepare("INSERT INTO article_files (year, month, week, title_id, upload_type, file_name) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$year, $month, $weekLabel, $title, $finalUploadType, $fileName]);
        }
    }

    // Set success message and redirect
    $_SESSION['message'] = 'Uploaded successfully';
    $_SESSION['type'] = 'success';
    header('Location: article.php');
    exit;
}

// --- SEARCH & PAGINATION SETUP ---

$search = trim($_GET['search'] ?? '');  // Keyword search input
$limit = 10;                            // Items per page
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1; // Current page
$start = ($page - 1) * $limit;          // Offset for LIMIT

$whereClause = '';
$params = [];

// Optional sorting direction from URL (?order_dir=ASC or DESC)
$orderDir = strtoupper($_GET['order_dir'] ?? 'DESC');
if (!in_array($orderDir, ['ASC', 'DESC'])) {
    $orderDir = 'DESC';
}

// --- HANDLE SEARCH FUNCTIONALITY ---

if ($search !== '') {
    // Support input like "2024-05-2", "2024-W3", etc.
    $parts = preg_split('/[-W]+/', $search);
    $year = $parts[0] ?? null;
    $month = $parts[1] ?? null;
    $week = $parts[2] ?? null;

    $conditions = [];

    // Match only year
    if ($year && !$month && !$week) {
        $conditions[] = 'a.year = ?';
        $params[] = $year;
    }

    // Match year and month
    if ($year && $month && !$week) {
        $conditions[] = '(a.year = ? AND a.month = ?)';
        $params[] = $year;
        $params[] = $month;
    }

    // Match year and week
    if ($year && !$month && $week) {
        $conditions[] = '(a.year = ? AND a.week = ?)';
        $params[] = $year;
        $params[] = $week;
    }

    // Match year, month, and week
    if ($year && $month && $week) {
        $conditions[] = '(a.year = ? AND a.month = ? AND a.week = ?)';
        $params[] = $year;
        $params[] = $month;
        $params[] = $week;
    }

    // Always allow partial title match
    $conditions[] = 't.title LIKE ?';
    $params[] = "%$search%";

    // Create WHERE clause
    $whereClause = 'WHERE ' . implode(' OR ', $conditions);

    // Count total results for pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM article_files a
        JOIN articles_title t ON a.title_id = t.id
        $whereClause");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();

    // Fetch the filtered records with pagination
    $stmt = $pdo->prepare("SELECT a.*, t.title FROM article_files a
        JOIN articles_title t ON a.title_id = t.id
        $whereClause
        ORDER BY a.year $orderDir, a.month $orderDir, a.week $orderDir
        LIMIT ?, ?");

    // Bind values for WHERE and LIMIT
    foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param);
    }
    $stmt->bindValue(count($params) + 1, $start, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, $limit, PDO::PARAM_INT);
    $stmt->execute();
} else {
    // If no search: get total count
    $total = $pdo->query("SELECT COUNT(*) FROM article_files")->fetchColumn();

    // Get paginated data without filters
    $stmt = $pdo->prepare("SELECT a.*, t.title FROM article_files a
        JOIN articles_title t ON a.title_id = t.id
        ORDER BY a.year $orderDir, a.month $orderDir, a.week $orderDir
        LIMIT ?, ?");
    $stmt->bindValue(1, $start, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
}

// --- FINAL RESULT SETS AND PAGINATION SETUP ---

$articles = $stmt->fetchAll();                  // The paginated article list
$pages = ceil($total / $limit);                 // Total number of pages
$message = $_SESSION['message'] ?? null;        // Session flash message
$type = $_SESSION['type'] ?? null;              // Message type: success or error
unset($_SESSION['message'], $_SESSION['type']); // Clear flash message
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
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

    .search {
        padding: 6px 0px;
        margin-top: 10px;
    }

    .search-button {
        background: #1bbca3;
        border: none;
        padding: 5px 6px;
        font-size: 17px;
        color: #fff;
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

    .search-container {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
        gap: 8px;
    }

    .search-input {
        padding: 8px 12px;
        font-size: 16px;
        border: 1px solid #ccc;
        border-radius: 6px;
        width: 250px;
    }

    .search-button {
        background-color: #1bbca3;
        color: white;
        border: none;
        padding: 8px 8px;
        border-radius: 6px;
        cursor: pointer;
        display: flex;
        align-items: center;
        font-size: 16px;
        transition: background-color 0.2s ease-in-out;
    }

    .search-button:hover {
        background-color: #1bbca3;
    }

    .search-button i {
        margin-right: 5px;
        font-size: 18px;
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

            <li class="active">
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
                    <h1>செங்கோல் சேர்க்கவும்</h1>
                    <ul class="breadcrumb">
                        <li>
                            <a class="active" href="dashborad.php">டாஷ்போர்ட்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="article.php">செங்கோல் சேர்க்கவும்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="article-manage.php">தலைப்பை சேர்க்கவும்</a>
                        </li>
                    </ul>

                </div>

            </div>
            <?php if ($message): ?>
                <script>
                    Swal.fire({
                        icon: '<?= $type ?>',
                        title: '<?= ucfirst($type) ?>',
                        text: '<?= $message ?>'
                    });
                </script>
            <?php endif; ?>

            <h2 class="book-heading"><?= isset($edit_data['id']) ? 'Edit Article' : 'Upload Article' ?></h2>

            <form method="post" enctype="multipart/form-data" class="post-form">
                <label>Title:</label>
                <select name="title" required>
                    <option value="">-- Select Title --</option>
                    <?php foreach ($titleOptions as $opt): ?>
                        <option value="<?= $opt['id'] ?>"> <?= htmlspecialchars($opt['title']) ?> </option>
                    <?php endforeach; ?>
                </select>

                <label>Year:</label><input type="text" name="year" required>

                <label>Month:</label>
                <select name="month" required>
                    <?php
                    $months = [
                        1 => 'January',
                        2 => 'February',
                        3 => 'March',
                        4 => 'April',
                        5 => 'May',
                        6 => 'June',
                        7 => 'July',
                        8 => 'August',
                        9 => 'September',
                        10 => 'October',
                        11 => 'November',
                        12 => 'December'
                    ];
                    foreach ($months as $num => $name) {
                        echo "<option value='$num'>$name</option>";
                    }
                    ?>
                </select>

                <label>Upload Type:</label>
                <select name="upload_type" id="upload_type" onchange="toggleInputType()" required>
                    <option value="">Select Type</option>
                    <option value="pdf">PDF File</option>
                    <option value="image">Single Image</option>
                    <option value="multi_image" selected>Multiple Images to PDF</option>
                </select>

                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="week-block">
                        <strong>Week <?= $i ?>:</strong><br>
                        <div class="input-single">
                            <label>Upload PDF/Image:</label>
                            <input type="file" name="file_w<?= $i ?>" accept="application/pdf,image/*">
                        </div>
                        <div class="input-multi" style="display:none">
                            <label>Select Multiple Images:</label>
                            <input type="file" accept="image/*" id="multi_images_<?= $i ?>" multiple>
                            <input type="hidden" name="generated_pdf_w<?= $i ?>" id="generated_pdf_w<?= $i ?>">
                            <button type="button" class="btn submit" onclick="generatePDF(<?= $i ?>)">Generate PDF</button>
                            <small id="status_w<?= $i ?>" style="color:green;"></small>
                        </div>
                    </div>
                <?php endfor; ?>

                <button type="submit" name="submit" class="btn submit">Submit All</button>
            </form>
            <!-- Display message -->
            <?php if ($message): ?>
                <div class="alert <?= $type ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>



            <div class="table-data">
                <div class="order">
                    <div class="head">
                        <h3>Uploaded Article</h3>
                        <!-- Search Form -->
                        <form method="GET" class="search-container">
                            <input type="text" name="search" placeholder="YYYY or YYYY-M or YYYY-M-W"
                                value="<?= htmlspecialchars($search) ?>" pattern="\d{4}(-\d{1,2}){0,2}"
                                title="Format: YYYY, YYYY-M, or YYYY-M-W" class="search-input" required />
                            <button type="submit" class="search-button">
                                <i class="bx bx-search"></i>
                            </button>
                        </form>

                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Year</th>
                                <th>Month</th>
                                <th>Week</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>File</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $index => $row): ?>
                                <tr>
                                    <td><?= $start + $index + 1 ?></td> <!-- Serial number -->
                                    <td><?= $row['year'] ?></td>
                                    <td><?= $row['month'] ?></td>
                                    <td><?= $row['week'] ?></td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td><?= $row['upload_type'] ?></td>
                                    <td>
                                        <?php
                                        $uploadType = $row['upload_type'];
                                        $fileName = htmlspecialchars($row['file_name']);
                                        if ($uploadType === 'pdf') {
                                            $filePath = "uploads/pdf/$fileName";
                                            echo "<a href=\"$filePath\" target=\"_blank\" class=\"btn view-btn\">View</a>";
                                        } elseif ($uploadType === 'image') {
                                            $filePath = "uploads/image/$fileName";
                                            echo "<a href=\"$filePath\" target=\"_blank\" class=\"btn view-btn\">View</a>";
                                        } else {
                                            echo "None";
                                        }
                                        ?>
                                    </td>
                                    <td><a class='btn delete' href="?delete=<?= $row['id'] ?>"
                                            onclick="return confirm('Delete?')"><i class='fa-solid fa-trash'></i></a></td>
                                </tr>
                            <?php endforeach; ?>

                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <div class="pagination" style="margin-top: 20px;">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">&laquo; Prev</a>
                        <?php endif; ?>

                        <!--<?php for ($i = 1; $i <= $pages; $i++): ?>-->
                            <!--    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" <?= $i == $page ? 'style="font-weight:bold;"' : '' ?>><?= $i ?></a>-->
                            <!--<?php endfor; ?>-->

                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
                                style="margin-top:10px; display:inline-block; <?= $i == $page ? 'font-weight:bold;' : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $pages): ?>
                            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next &raquo;</a>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

    </section>


    <script>
        function toggleInputType() {
            const type = document.getElementById('upload_type').value;
            const isMulti = type === 'multi_image';
            document.querySelectorAll('.input-single').forEach(el => el.style.display = isMulti ? 'none' : 'block');
            document.querySelectorAll('.input-multi').forEach(el => el.style.display = isMulti ? 'block' : 'none');
        }

        // Enhanced image to PDF generation for each week
        async function generatePDF(week) {
            const { jsPDF } = window.jspdf;
            const files = document.getElementById("multi_images_" + week).files;
            if (files.length === 0) {
                Swal.fire('Warning', 'Please select images.', 'warning');
                return;
            }

            const pageWidth = 300;
            const gap = 10;
            const images = [];
            let totalHeight = 0;

            for (let i = 0; i < files.length; i++) {
                const base64 = await toBase64(files[i]);
                const img = new Image();
                img.src = base64;
                await new Promise(resolve => {
                    img.onload = () => {
                        const scaledHeight = (img.height * pageWidth) / img.width;
                        images.push({ base64, height: scaledHeight });
                        totalHeight += scaledHeight + gap;
                        resolve();
                    };
                });
            }

            const pdf = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: [pageWidth, totalHeight]
            });

            let yOffset = 0;
            for (const img of images) {
                pdf.addImage(img.base64, 'JPEG', 0, yOffset, pageWidth, img.height);
                yOffset += img.height + gap;
            }

            const blob = pdf.output('blob');
            const reader = new FileReader();
            reader.onloadend = function () {
                const base64 = reader.result.split(',')[1];
                document.getElementById('generated_pdf_w' + week).value = base64;
                document.getElementById('status_w' + week).innerText = "PDF generated ✅";
            };
            reader.readAsDataURL(blob);
        }

        function toBase64(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = reject;
                reader.readAsDataURL(file);
            });
        }

        window.addEventListener('DOMContentLoaded', () => {
            toggleInputType(); // ensures multi image UI is visible on load
        });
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
    <script>
        document.querySelector('.search-container').addEventListener('submit', function (e) {
            const input = this.querySelector('.search-input');
            if (!input.value.trim()) {
                e.preventDefault(); // Stop form submission
                alert('Please enter a search term in the format YYYY, YYYY-M or YYYY-M-W.');
            }
        });
    </script>

    <script src="script.js"></script>
</body>

</html>