<?php
require './admin/db.php';

// Fetch 8 latest articles
$stmt = $pdo->prepare("SELECT * FROM article_files ORDER BY created_at DESC LIMIT 4");
$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Article Gallery</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        h2 {
            text-align: center;
        }

        .gallery-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
        }

        .article-card {
            flex: 1 1 calc(25% - 20px);
            /* 4 columns with gap */
            max-width: calc(25% - 20px);
            border: 1px solid #ccc;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 2px 2px 5px rgba(0, 0, 0, 0.1);
            background: #fff;
        }

        .media-wrapper {
            width: 100%;
            height: 200px;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .media-wrapper img,
        .media-wrapper iframe {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border: none;
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .article-card {
                flex: 1 1 calc(50% - 20px);
                /* 2 columns */
                max-width: calc(50% - 20px);
            }
        }

        @media (max-width: 600px) {
            .article-card {
                flex: 1 1 100%;
                /* 1 column */
                max-width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="gallery-container" id="articleSection">
        <?php foreach ($articles as $row): ?>
            <div class="article-card">
                <div class="media-wrapper">
                    <?php if ($row['upload_type'] === 'image'): ?>
                        <img src="./admin/uploads/image/<?= htmlspecialchars($row['file_name']) ?>" alt="Image">
                    <?php else: ?>
                        <iframe src="./admin/uploads/pdf/<?= htmlspecialchars($row['file_name']) ?>#toolbar=0"></iframe>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</body>

</html>