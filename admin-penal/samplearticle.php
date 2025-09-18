<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require 'db.php';

// Compress PDF using Ghostscript (needs to be installed on server)
function compressPDF($source, $destination)
{
    if (!file_exists($source))
        return false;

    $cmd = "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH -sOutputFile=" . escapeshellarg($destination) . " " . escapeshellarg($source);
    exec($cmd, $output, $return_var);
    return $return_var === 0;
}

function errorMsg($msg)
{
    $_SESSION['message'] = $msg;
    $_SESSION['type'] = 'error';
    header('Location: samplearticle.php');
    exit;
}

// Delete
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM article1_files WHERE id = ?")->execute([$_GET['delete']]);
    $_SESSION['message'] = 'Deleted successfully';
    $_SESSION['type'] = 'success';
    header('Location: samplearticle.php');
    exit;
}

// Title options
$titleOptions = $pdo->query("SELECT id, title FROM article1_title ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

// Upload
if (isset($_POST['submit'])) {
    extract($_POST);
    $base_dir_pdf = 'article-file/pdf/';
    $base_dir_img = 'article-file/image/';
    foreach ([$base_dir_pdf, $base_dir_img] as $dir) {
        if (!is_dir($dir))
            mkdir($dir, 0777, true);
    }

    $titleStmt = $pdo->prepare("SELECT title FROM article1_title WHERE id = ?");
    $titleStmt->execute([$title]);
    $titleRaw = $titleStmt->fetchColumn();
    $titleName = preg_replace('/[^\p{Tamil}a-zA-Z0-9 ]/u', '', $titleRaw);
    $titleName = preg_replace('/\s+/', '', $titleName);

   for ($w = 1; $w <= 50; $w++) {
        $weekLabel = (string) $w;
        $fileName = null;
        $finalUploadType = null;

        if ($upload_type === 'multi_image') {
            $generated_key = "generated_pdf_w$w";
            $generated_pdf = $_POST[$generated_key] ?? '';
            if ($generated_pdf) {
                $fileName = "{$titleName}_{$year}_{$month}_W{$weekLabel}.pdf";
                $tempPath = $base_dir_pdf . $fileName;
                file_put_contents($tempPath, base64_decode($generated_pdf));

                // Compress
                $compressedPath = $base_dir_pdf . "compressed_" . $fileName;
                if (compressPDF($tempPath, $compressedPath)) {
                    unlink($tempPath);
                    rename($compressedPath, $tempPath);
                }

                $finalUploadType = 'pdf';
            } else
                continue;
        } elseif ($upload_type === 'image' || $upload_type === 'pdf') {
            $input = "file_w$w";
            if (!empty($_FILES[$input]['name'])) {
                $ext = strtolower(pathinfo($_FILES[$input]['name'], PATHINFO_EXTENSION));
                if ($upload_type === 'image' && !in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    errorMsg("W$w: Only image files allowed");
                }
                if ($upload_type === 'pdf' && $ext !== 'pdf') {
                    errorMsg("W$w: Only PDF files allowed");
                }

                $fileName = "{$titleName}_{$year}_{$month}_W{$weekLabel}." . ($upload_type === 'image' ? $ext : 'pdf');
                $uploadPath = ($upload_type === 'image') ? $base_dir_img : $base_dir_pdf;
                $finalPath = $uploadPath . $fileName;

                move_uploaded_file($_FILES[$input]['tmp_name'], $finalPath);

                // Compress if PDF
                if ($upload_type === 'pdf') {
                    $compressedPath = $base_dir_pdf . "compressed_" . $fileName;
                    if (compressPDF($finalPath, $compressedPath)) {
                        unlink($finalPath);
                        rename($compressedPath, $finalPath);
                    }
                }

                $finalUploadType = $upload_type;
            } else
                continue;
        }

        if ($fileName && $finalUploadType) {
            $stmt = $pdo->prepare("INSERT INTO article1_files (year, month, week, title_id, upload_type, file_name) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$year, $month, $weekLabel, $title, $finalUploadType, $fileName]);
        }
    }

    $_SESSION['message'] = 'Uploaded successfully';
    $_SESSION['type'] = 'success';
    header('Location: samplearticle.php');
    exit;
}

// Listing
$search = trim($_GET['search'] ?? '');
$limit = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));
$start = ($page - 1) * $limit;

$whereClause = '';
$params = [];
$orderDir = strtoupper($_GET['order_dir'] ?? 'DESC');
$orderDir = in_array($orderDir, ['ASC', 'DESC']) ? $orderDir : 'DESC';

if ($search !== '') {
    $parts = preg_split('/[-W]+/', $search);
    $year = $parts[0] ?? null;
    $month = $parts[1] ?? null;
    $week = $parts[2] ?? null;

    $conditions = [];
    if ($year && !$month && !$week) {
        $conditions[] = 'a.year = ?';
        $params[] = $year;
    }
    if ($year && $month && !$week) {
        $conditions[] = '(a.year = ? AND a.month = ?)';
        $params[] = $year;
        $params[] = $month;
    }
    if ($year && !$month && $week) {
        $conditions[] = '(a.year = ? AND a.week = ?)';
        $params[] = $year;
        $params[] = $week;
    }
    if ($year && $month && $week) {
        $conditions[] = '(a.year = ? AND a.month = ? AND a.week = ?)';
        $params[] = $year;
        $params[] = $month;
        $params[] = $week;
    }

    $conditions[] = 't.title LIKE ?';
    $params[] = "%$search%";
    $whereClause = 'WHERE ' . implode(' OR ', $conditions);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM article1_files a JOIN article1_title t ON a.title_id = t.id $whereClause");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT a.*, t.title FROM article1_files a JOIN article1_title t ON a.title_id = t.id $whereClause ORDER BY a.year $orderDir, a.month $orderDir, a.week $orderDir LIMIT ?, ?");
    foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param);
    }
    $stmt->bindValue(count($params) + 1, $start, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, $limit, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $total = $pdo->query("SELECT COUNT(*) FROM article1_files")->fetchColumn();
    $stmt = $pdo->prepare("SELECT a.*, t.title FROM article1_files a JOIN article1_title t ON a.title_id = t.id ORDER BY a.year $orderDir, a.month $orderDir, a.week $orderDir LIMIT ?, ?");
    $stmt->bindValue(1, $start, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
}

$articles = $stmt->fetchAll();
$pages = ceil($total / $limit);
$message = $_SESSION['message'] ?? null;
$type = $_SESSION['type'] ?? null;
unset($_SESSION['message'], $_SESSION['type']);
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
    <link href="favicon.png" rel="icon">
    <link href="favicon.png" rel="apple-touch-icon">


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
            <span class="text">மபோசி</span>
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
                <a href="samplearticle.php">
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
                    <h1>கட்டுரை சேர்க்கவும்</h1>
                    <ul class="breadcrumb">
                        <li>
                            <a class="active" href="dashborad.php">டாஷ்போர்ட்</a>
                        </li>
                        <li><i class="bx bx-chevron-right"></i></li>
                        <li>
                            <a class="active" href="samplearticle.php">கட்டுரை சேர்க்கவும்</a>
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

            <!-- HTML START -->
            <!-- HTML START -->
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
                    $months = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];
                    foreach ($months as $num => $name)
                        echo "<option value='$num'>$name</option>";
                    ?>
                </select>

                <label>Upload Type:</label>
                <select name="upload_type" id="upload_type" onchange="toggleInputType()" required>
                    <option value="">Select Type</option>
                    <option value="pdf">PDF File</option>
                    <option value="image">Single Image</option>
                    <option value="multi_image">Multiple Images to PDF</option>
                </select>

                <div id="weeks-container">
                    <!-- Initial 5 weeks -->
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <div class="week-block" id="week-block-<?= $i ?>">
                            <strong>Week <?= $i ?>:</strong><br>
                            <div class="input-single">
                                <label>Upload PDF/Image:</label>
                                <input type="file" name="file_w<?= $i ?>" accept="application/pdf,image/*">
                            </div>
                            <div class="input-multi" style="display:none">
                                <label>Select Multiple Images:</label>
                                <input type="file" accept="image/*" id="multi_images_<?= $i ?>" multiple>
                                <input type="hidden" name="generated_pdf_w<?= $i ?>" id="generated_pdf_w<?= $i ?>">
                                <button type="button" class="btn submit" onclick="generatePDF(<?= $i ?>)">Generate
                                    PDF</button>
                                <small id="status_w<?= $i ?>" style="color:green;"></small>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>

                <button type="button" class="btn submit" onclick="addWeekBlock()">Add Week</button>
                <button type="submit" name="submit" class="btn submit">Submit All</button>
            </form>

            <!-- Status message -->
            <?php if ($message): ?>
                <div class="alert <?= $type ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <!-- Table -->
            <div class="table-data">
                <div class="order">
                    <div class="head">
                        <h3>Uploaded Article</h3>
                        <form method="GET">
                            <input type="text" name="search" placeholder="YYYY or YYYY-M or YYYY-M-W"
                                value="<?= htmlspecialchars($search) ?>" pattern="\d{4}(-\d{1,2}){0,2}" required />
                            <button type="submit">Search</button>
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
                                    <td><?= $start + $index + 1 ?></td>
                                    <td><?= $row['year'] ?></td>
                                    <td><?= $row['month'] ?></td>
                                    <td><?= $row['week'] ?></td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td><?= $row['upload_type'] ?></td>
                                    <td>
                                        <?php
                                        $filePath = $row['upload_type'] === 'pdf' ? "article-file/pdf/{$row['file_name']}" : "article-file/image/{$row['file_name']}";
                                        echo "<a href=\"$filePath\" target=\"_blank\">View</a>";
                                        ?>
                                    </td>
                                    <td><a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">&laquo; Prev</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" <?= $i === $page ? 'style="font-weight:bold;"' : '' ?>><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $pages): ?>
                            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


    </section>


    <script>
        let currentWeek = 5;

        function addWeekBlock() {
            currentWeek++;
            const container = document.getElementById("weeks-container");
            const div = document.createElement("div");
            div.className = "week-block";
            div.id = `week-block-${currentWeek}`;
            div.innerHTML = `
            <strong>Week ${currentWeek}:</strong><br>
            <div class="input-single">
                <label>Upload PDF/Image:</label>
                <input type="file" name="file_w${currentWeek}" accept="application/pdf,image/*">
            </div>
            <div class="input-multi" style="display:none">
                <label>Select Multiple Images:</label>
                <input type="file" accept="image/*" id="multi_images_${currentWeek}" multiple>
                <input type="hidden" name="generated_pdf_w${currentWeek}" id="generated_pdf_w${currentWeek}">
                <button type="button" class="btn submit" onclick="generatePDF(${currentWeek})">Generate PDF</button>
                <small id="status_w${currentWeek}" style="color:green;"></small>
            </div>
        `;
            container.appendChild(div);
            toggleInputType();
        }

        function toggleInputType() {
            const type = document.getElementById('upload_type').value;
            const isMulti = type === 'multi_image';
            document.querySelectorAll('.input-single').forEach(el => el.style.display = isMulti ? 'none' : 'block');
            document.querySelectorAll('.input-multi').forEach(el => el.style.display = isMulti ? 'block' : 'none');
        }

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