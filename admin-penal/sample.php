<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require 'db.php';

function errorMsg($msg)
{
    $_SESSION['message'] = $msg;
    $_SESSION['type'] = 'error';
    header('Location: article.php');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM article_files WHERE id = ?")->execute([$_GET['delete']]);
    $_SESSION['message'] = 'Deleted successfully';
    $_SESSION['type'] = 'success';
    header('Location: article.php');
    exit;
}

$titleOptions = $pdo->query("SELECT id,title FROM articles_title ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);
$allUploads = $pdo->query("SELECT a.*, t.title FROM article_files a
    JOIN articles_title t ON a.title_id = t.id
    ORDER BY year DESC, month DESC, week ASC")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['submit'])) {
    extract($_POST);
    $base_dir_pdf = 'uploads/pdf/';
    $base_dir_img = 'uploads/image/';
    foreach ([$base_dir_pdf, $base_dir_img] as $dir) {
        if (!is_dir($dir)) mkdir($dir, 0777, true);
    }

    $titleStmt = $pdo->prepare("SELECT title FROM articles_title WHERE id = ?");
    $titleStmt->execute([$title]);
    $titleRaw = $titleStmt->fetchColumn();
    $titleName = preg_replace('/[^\p{Tamil}a-zA-Z0-9 ]/u', '', $titleRaw);
    $titleName = preg_replace('/\s+/', '', $titleName);

    for ($w = 1; $w <= 5; $w++) {
        $weekLabel = str_pad($w, 2, '0', STR_PAD_LEFT);
        $fileName = null;
        $finalUploadType = null;

        if ($upload_type === 'multi_image') {
            $generated_key = "generated_pdf_w$w";
            $generated_pdf = $_POST[$generated_key] ?? '';
            if ($generated_pdf) {
                $fileName = "{$titleName}_{$year}_{$month}_W{$weekLabel}.pdf";
                file_put_contents($base_dir_pdf . $fileName, base64_decode($generated_pdf));
                $finalUploadType = 'pdf';
            } else {
                continue;
            }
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
                move_uploaded_file($_FILES[$input]['tmp_name'], $uploadPath . $fileName);
                $finalUploadType = $upload_type;
            } else {
                continue;
            }
        }

        if ($fileName && isset($finalUploadType)) {
            $stmt = $pdo->prepare("INSERT INTO article_files (year, month, week, title_id, upload_type, file_name) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$year, $month, $weekLabel, $title, $finalUploadType, $fileName]);
        }
    }

    $_SESSION['message'] = 'Uploaded successfully';
    $_SESSION['type'] = 'success';
    header('Location: article.php');
    exit;
}

$message = $_SESSION['message'] ?? null;
$type = $_SESSION['type'] ?? null;
unset($_SESSION['message'], $_SESSION['type']);
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Upload</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .week-block {
            border: 1px solid #ccc;
            padding: 10px;
            margin: 10px 0;
        }
    </style>
</head>

<body>
    <?php if ($message): ?>
        <div style="color:<?= $type === 'success' ? 'green' : 'red' ?>"> <?= htmlspecialchars($message) ?> </div>
    <?php endif ?>
    <h2>Upload Articles (All 5 Weeks)</h2>
    <form method="post" enctype="multipart/form-data">
        <label>Title:</label>
        <select name="title" required>
            <option value="">-- Select Title --</option>
            <?php foreach ($titleOptions as $opt): ?>
                <option value="<?= $opt['id'] ?>"> <?= htmlspecialchars($opt['title']) ?> </option>
            <?php endforeach; ?>
        </select><br>

        <label>Year:</label><input type="text" name="year" required><br>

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
        </select><br>

        <label>Upload Type:</label>
        <select name="upload_type" id="upload_type" onchange="toggleInputType()" required>
            <option value="">Select Type</option>
            <option value="pdf">PDF File</option>
            <option value="image">Single Image</option>
            <option value="multi_image">Multiple Images to PDF</option>
        </select><br><br>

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
                    <button type="button" onclick="generatePDF(<?= $i ?>)">Generate PDF</button>
                    <small id="status_w<?= $i ?>" style="color:green;"></small>
                </div>
            </div>
        <?php endfor; ?>

        <button type="submit" name="submit">Submit All</button>
    </form>

    <hr>
    <h2>Uploaded Files</h2>
    <table border="1" cellpadding="5">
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
        <?php foreach ($allUploads as $row): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= $row['year'] ?></td>
                <td><?= $row['month'] ?></td>
                <td><?= $row['week'] ?></td>
                <td><?= htmlspecialchars($row['title']) ?></td>
                <td><?= $row['upload_type'] ?></td>
                <td>
                    <?php
                    $folder = ($row['upload_type'] === 'image') ? 'image' : 'pdf';
                    $filepath = "uploads/{$folder}/" . $row['file_name'];
                    ?>
                    <?= $row['file_name'] ? "<a href='$filepath' target='_blank'>{$row['file_name']}</a>" : 'None' ?>
                </td>
                <td><a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete?')">Delete</a></td>
            </tr>
        <?php endforeach; ?>
    </table>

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
    </script>
</body>

</html>