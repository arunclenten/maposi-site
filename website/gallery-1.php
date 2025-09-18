<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery Grid</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f4f4f4;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            padding: 20px;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .gallery-item {
            overflow: hidden;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .gallery-item img {
            width: 100%;
            height: 240px;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }

        .gallery-item:hover img {
            transform: scale(1.05);
        }

        .gallery-item:hover {
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }

        .text-center {
            text-align: center;
            margin-top: 30px;
        }

        .btn.show-more {
            padding: 12px 25px;
            background-color: #333;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 16px;
            transition: background 0.3s;
        }

        .btn.show-more:hover {
            background-color: #555;
        }

        @media (max-width: 992px) {
            .gallery-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .gallery-grid {
                grid-template-columns: 1fr;
            }

            .gallery-item img {
                height: 200px;
            }
        }
    </style>
</head>

<body>

    <?php
    include './admin/db.php'; // ✅ Database connection
    
    $previewStmt = $pdo->query("SELECT * FROM posts ORDER BY created_at DESC LIMIT 9");
    $previewImages = $previewStmt->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <div class="container">
        <div class="gallery-grid">
            <?php foreach ($previewImages as $img): ?>
                <div class="gallery-item">
                    <img src="./admin/images/<?= htmlspecialchars($img['image']) ?>"
                        alt="<?= htmlspecialchars($img['title']) ?>">
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center">
            <a href="gallery.php" class="btn show-more">Show More</a>
        </div>
    </div>

</body>

</html>