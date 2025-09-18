<?php
// view-pdf.php

if (!isset($_GET['file'])) {
    die("PDF file not specified.");
}

$filename = basename($_GET['file']);
$pdfPath = "./admin/article-file/pdf/$filename";

// Allow Tamil, English, numbers, dash, underscore, dot, ending in .pdf
if (!preg_match('/^[\p{Tamil}a-zA-Z0-9_\-\.]+\.pdf$/u', $filename)) {
    die("Invalid file name.");
}

if (!file_exists($pdfPath)) {
    die("PDF file not found.");
}

$pdfURL = "./admin/article-file/pdf/" . rawurlencode($filename);
include("header.php");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Viewing PDF - <?= htmlspecialchars($filename) ?></title>
    <style>
        .pdf-container {
            width: 100%;
            height: 90vh;
            border: none;
        }

        .pdf-header {
            text-align: center;
            padding: 20px;
        }

        .pdf-download {
            display: flex;
            justify-content: center;
            margin-bottom: 10px;
        }

        .pdf-download a {
            background-color: #222a48;
            color: #fff;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
        }

        .pdf-download a:hover {
            background-color: #ef7f19;
        }
    </style>
</head>

<body>

    <div class="pdf-header">
        <h2>பார்ப்பது: <?= htmlspecialchars($filename) ?></h2>
    </div>

    <!-- <div class="pdf-download">
        <a href="<?= $pdfURL ?>" download>Download PDF</a>
    </div> -->
    <div class="pdf-download">
        <a href="article-file.php">கட்டுரை</a>
        <!-- <button id="prev">Previous</button>
        <button id="next">Next</button> -->
    </div>
    <div style="margin-bottom:40px">
        <iframe src="<?= $pdfURL ?>" class="pdf-container"></iframe>
    </div>


    <?php include("footer.php"); ?>
</body>

</html>