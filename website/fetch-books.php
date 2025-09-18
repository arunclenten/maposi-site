<?php
require './admin/db.php';

$query = isset($_POST['query']) ? trim($_POST['query']) : '';

if ($query !== '') {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE title LIKE ? ORDER BY upload_date DESC");
    $stmt->execute(["%$query%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM books ORDER BY upload_date DESC");
}

$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($books) === 0) {
    echo '<div class="col-12"><p>No books found.</p></div>';
    exit;
}

foreach ($books as $book):
    $pdfFile = "./admin/pdf/" . $book['pdf_file'];
    if (!file_exists($pdfFile))
        continue;
    ?>
    <div class="col">
        <div class="card h-100 text-center card-box">
            <div class="wow fadeIn" data-wow-delay="200ms">
                <div style="height: 300px; overflow: auto;">
                    <iframe src="<?= $pdfFile; ?>#toolbar=0&navpanes=0&scrollbar=0" width="100%" height="100%"
                        style="border: none;"></iframe>
                </div>
                <h6 class="mt-3 pdf-title"><?= htmlspecialchars($book['title']); ?></h6>
                <div class="mt-2 read-button">
                    <a href="books-view.php?file=<?= urlencode($book['pdf_file']); ?>" class="read-more">மேலும் படிக்க</a>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>