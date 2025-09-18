<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf'])) {
    $year = $_POST['year'];
    $month = $_POST['month'];
    $week = $_POST['week'];
    $title_id = $_POST['title'];

    $upload_dir = 'article/pdf/';
    if (!is_dir($upload_dir))
        mkdir($upload_dir, 0777, true);

    $filename = time() . '_from_js.pdf';
    $destination = $upload_dir . $filename;

    if (move_uploaded_file($_FILES['pdf']['tmp_name'], $destination)) {
        $stmt = $pdo->prepare("INSERT INTO article_new (year, month, week, title_id, upload_type, file_name)
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$year, $month, $week, $title_id, 'pdf', $filename]);

        echo "PDF uploaded and saved successfully!";
    } else {
        echo "Failed to move uploaded file.";
    }
} else {
    echo "No PDF received.";
}
?>