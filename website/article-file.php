<?php
require './admin/db.php';

// Filters
$currentYear = date('Y');
$selectedYear = $_GET['year'] ?? '';
$selectedMonth = $_GET['month'] ?? '';
$filterRange = $_GET['filter_range'] ?? '';
$selectedTitle = $_GET['title_id'] ?? '';
$isSearchPerformed = !empty($selectedYear) || !empty($selectedMonth) || !empty($filterRange) || !empty($selectedTitle);

// Fetch titles
$stmt2 = $pdo->query("SELECT * FROM article1_title ORDER BY created_at DESC");
$articlesTitle = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// Fetch articles with filters
$query = "SELECT article1_files.* FROM article1_files
          LEFT JOIN article1_title ON article1_files.title_id = article1_title.id 
          WHERE 1=1";
$params = [];

if (!empty($selectedYear)) {
    $query .= " AND article1_files.year = ?";
    $params[] = $selectedYear;
}
if (!empty($selectedMonth)) {
    $query .= " AND article1_files.month = ?";
    $params[] = $selectedMonth;
}
if (in_array($filterRange, ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10'])) {
    $query .= " AND article1_files.week = ?";
    $params[] = $filterRange;
}
if (!empty($selectedTitle)) {
    $query .= " AND article1_files.title_id = ?";
    $params[] = $selectedTitle;
}

$query .= " ORDER BY article1_files.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$articleNewList = $stmt->fetchAll(PDO::FETCH_ASSOC);

include("header.php");
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="container my-5">
    <!-- Filter Form -->
    <form method="GET" class="filter-section d-flex flex-wrap gap-3 justify-content-center mb-4" autocomplete="off">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <!-- Year Dropdown -->
            <!-- <div>
                <select name="year" class="form-select">
                    <option value="">ஆண்டு தேர்வு</option>
                    <?php for ($y = 1950; $y <= $currentYear; $y++): ?>
                        <option value="<?= $y ?>" <?= ($selectedYear == $y) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div> -->

            <!-- Month Dropdown -->
            <!-- <div>
                <select name="month" class="form-select">
                    <option value="">மாதம் தேர்வு</option>
                    <?php
                    $months = [
                        1 => "ஜனவரி",
                        2 => "பிப்ரவரி",
                        3 => "மார்ச்",
                        4 => "ஏப்ரல்",
                        5 => "மே",
                        6 => "ஜூன்",
                        7 => "ஜூலை",
                        8 => "ஆகஸ்ட்",
                        9 => "செப்டம்பர்",
                        10 => "அக்டோபர்",
                        11 => "நவம்பர்",
                        12 => "டிசம்பர்"
                    ];
                    foreach ($months as $num => $name): ?>
                        <option value="<?= $num ?>" <?= ($selectedMonth == $num) ? 'selected' : '' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
            </div> -->

            <!-- Week Dropdown -->
            <!-- <div>
                <select name="filter_range" class="form-select">
                    <option value="">வாரம் தேர்வு</option>
                    <?php for ($i = 1; $i <= 10; $i++): ?>
                        <option value="<?= $i ?>" <?= ($filterRange == $i) ? 'selected' : '' ?>>வாரம் <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div> -->

            <!-- Title Dropdown -->
            <div>
                <select name="title_id" class="form-select">
                    <option value="">தலைப்பு தேர்வு</option>
                    <?php foreach ($articlesTitle as $articleTitle): ?>
                        <option value="<?= $articleTitle['id'] ?>" <?= ($selectedTitle == $articleTitle['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($articleTitle['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Buttons -->
            <div>
                <button type="submit" name="search_btn" class="view-more-btn">தேடு</button>
                <a href="article-file.php" class="view-more-btn">
                    <i class="fas fa-sync-alt"></i>
                </a>

            </div>
        </div>
    </form>

    <!-- Content Section -->
    <?php
    foreach ($articlesTitle as $articleTitle):
        $titleID = $articleTitle['id'];
        $titleName = $articleTitle['title'];
        $titleImage = $articleTitle['image'] ?? 'default.jpg';

        // If no search is made, just show title and image
        if (!$isSearchPerformed):
            ?>
            <section class="my-5 text-center">
                <h3 class="mb-3"><?= htmlspecialchars($titleName) ?></h3>
                <img src="./admin/article/<?= htmlspecialchars($titleImage) ?>" class="img-fluid" style="max-height: 250px;"
                    alt="Title Image">
            </section>
            <?php
            continue;
        endif;

        // Filter article list for this title
        $filteredArticles = array_filter($articleNewList, function ($item) use ($titleID) {
            return $item['title_id'] == $titleID;
        });

        if (count($filteredArticles) === 0)
            continue;
        ?>
        <section class="my-5">
            <h3 class="mb-4 section-heading"><?= htmlspecialchars($titleName) ?></h3>

            <div class="gallery-container" id="gallery-<?= $titleID ?>">
                <?php
                $index = 0;
                foreach ($filteredArticles as $row):
                    $isHidden = $index >= 8;
                    ?>
                    <div class="article-card" data-title="<?= $titleID ?>" data-index="<?= $index ?>"
                        style="<?= $isHidden ? 'display:none;' : '' ?>">

                        <div class="media-wrapper">
                            <?php if ($row['upload_type'] === 'image'): ?>
                                <img src="./admin/article-file/image/<?= htmlspecialchars($row['file_name']) ?>" alt="Image"
                                    onclick="openImageModal(this.src)" style="cursor:pointer;">
                            <?php else: ?>
                                <iframe
                                    src="./admin/article-file/pdf/<?= htmlspecialchars($row['file_name']) ?>#toolbar=0"></iframe>
                            <?php endif; ?>
                        </div>

                        <?php if ($row['upload_type'] !== 'image'): ?>
                            <div class="card-footer">
                                <div class="file-title" style="font-weight:bold; margin-bottom:5px;">
                                    <?= htmlspecialchars($row['file_name']) ?>
                                </div>
                                <a href="article1-pdf.php?file=<?= urlencode($row['file_name']) ?>" class="view-more-btn">மேலும்
                                    காண்க</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php
                    $index++;
                endforeach;
                ?>
            </div>

            <?php if ($index > 8): ?>
                <div class="text-center mt-3">
                    <button class="btn-toggle btn-show-more" id="show-more-btn-<?= $titleID ?>"
                        onclick="togglePosts('<?= $titleID ?>', true)">
                        மேலும் காண்க
                    </button>
                    <button class="btn-toggle btn-show-less" id="show-less-btn-<?= $titleID ?>" style="display:none;"
                        onclick="togglePosts('<?= $titleID ?>', false)">
                        குறைவாக காண்க
                    </button>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

<!-- Image Modal -->
<div id="imageModal"
    style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:9999; align-items:center; justify-content:center;">
    <span onclick="closeImageModal()"
        style="position:absolute; top:20px; right:30px; font-size:30px; color:white; cursor:pointer;">&times;</span>
    <img id="modalImage" src="" style="max-width:90%; max-height:90%;">
</div>

<script>
    function openImageModal(src) {
        document.getElementById('modalImage').src = src;
        document.getElementById('imageModal').style.display = 'flex';
    }

    function closeImageModal() {
        document.getElementById('imageModal').style.display = 'none';
        document.getElementById('modalImage').src = '';
    }

    window.addEventListener('click', function (event) {
        const modal = document.getElementById('imageModal');
        if (event.target === modal) {
            closeImageModal();
        }
    });

    function togglePosts(titleID, showMore) {
        const cards = document.querySelectorAll(`.article-card[data-title="${titleID}"]`);
        cards.forEach(card => {
            const index = parseInt(card.getAttribute('data-index'));
            if (showMore) {
                card.style.display = "block";
            } else {
                card.style.display = index < 8 ? "block" : "none";
            }
        });
        document.getElementById(`show-more-btn-${titleID}`).style.display = showMore ? 'none' : 'inline-block';
        document.getElementById(`show-less-btn-${titleID}`).style.display = showMore ? 'inline-block' : 'none';
    }
</script>

<?php include("footer.php"); ?>



<style>
    .btn-toggle {
        padding: 8px 20px;
        font-size: 14px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.3s ease-in-out;
    }

    /* Show More button: Blue */
    .btn-show-more {
        background-color: #f94f22;
        color: white;
    }

    .btn-show-more:hover {
        background-color: black;
    }

    /* Show Less button: Gray */
    .btn-show-less {
        background-color: black;
        color: white;
    }

    .btn-show-less:hover {
        background-color: #f94f22;
    }
</style>

<style>
    .gallery-container {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        justify-content: center;
    }

    .article-card {
        flex: 1 1 calc(25% - 20px);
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

    .card-footer {
        text-align: center;
        margin-top: 10px;
    }

    .view-more-btn {
        display: inline-block;
        background: black;
        padding: 6px 20px;
        border-radius: 10px;
        color: #fff;
        text-decoration: none;
        font-size: 14px;
        transition: background-color 0.3s ease;
    }

    .view-more-btn:hover {
        background-color: #f94f22;
    }

    @media (max-width: 992px) {
        .article-card {
            flex: 1 1 calc(50% - 20px);
            max-width: calc(50% - 20px);
        }
    }

    @media (max-width: 600px) {
        .article-card {
            flex: 1 1 100%;
            max-width: 100%;
        }
    }

    .filter-section {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }

    .filter-btn {
        padding: 6px 12px;
        margin-right: 10px;
        background-color: #f94f22;
        color: #fff;
        border-radius: 5px;
        text-decoration: none;
        /* border: 1px solid #ccc; */
        transition: background-color 0.3s ease;
    }

    .filter-btn:hover {
        background-color: black;
        color: white;
    }

    .filter-btn.active {
        background-color: #f94f22;
        color: white;
        border-color: #f94f22;
    }

    .filter-section input,
    .filter-section select {
        padding: 6px 10px;
        border-radius: 5px;
        border: 1px solid #ccc;
    }

    .filter-section input,
    .filter-section select {
        padding: 6px 30px 6px 10px;
        border-radius: 5px;
        border: 1px solid #ccc;
    }

    .section-heading {
        margin-bottom: 50px;
        text-align: center;
        position: relative;
        color: #f94f22;
    }

    .filter-section button {
        padding: 6px 13px;
        border-radius: 6px;
        border: none;
        background-color: #f94f22;
        color: white;
        cursor: pointer;
        /* margin-left: -16px; */
    }

    .gallery-container {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        justify-content: center;
    }

    .article-card {
        flex: 1 1 calc(25% - 20px);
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

    .card-footer {
        text-align: center;
        margin-top: 10px;
    }

    .view-more-btn {
        display: inline-block;
        background: black;
        padding: 6px 20px;
        border-radius: 10px;
        color: #fff;
        text-decoration: none;
        font-size: 14px;
        transition: background-color 0.3s ease;
    }

    .view-more-btn:hover {
        background-color: #f94f22;
    }

    @media (max-width: 992px) {
        .article-card {
            flex: 1 1 calc(50% - 20px);
            max-width: calc(50% - 20px);
        }

        .filter-section {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    @media (max-width: 600px) {
        .article-card {
            flex: 1 1 100%;
            max-width: 100%;
        }

        .filter-section {
            align-items: stretch;
        }
    }
</style>