<?php
include './admin/db.php';

// Get all titles for the dropdown
$titleStmt = $pdo->query("SELECT * FROM image_titles ORDER BY title ASC");
$titles = $titleStmt->fetchAll(PDO::FETCH_ASSOC);

// If a title filter is applied
$filter = $_GET['title'] ?? null;

if ($filter) {
    $stmt = $pdo->prepare("
        SELECT iu.filename, it.title
        FROM image_uploads iu
        JOIN image_titles it ON iu.title_id = it.id
        WHERE it.id = ?
        ORDER BY iu.created_at DESC
    ");
    $stmt->execute([$filter]);
} else {
    $stmt = $pdo->query("
        SELECT iu.filename, it.title
        FROM image_uploads iu
        JOIN image_titles it ON iu.title_id = it.id
        ORDER BY iu.created_at DESC
    ");
}
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!-- CSS -->
<style>
    .modal {
        display: none;
        position: fixed;
        z-index: 9999;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.9);
        justify-content: center;
        align-items: center;
    }

    .modal img {
        max-width: 90%;
        max-height: 90%;
        border-radius: 10px;
        box-shadow: 0 0 20px rgba(255, 255, 255, 0.3);
    }

    .close {
        position: absolute;
        top: 20px;
        right: 30px;
        font-size: 40px;
        color: white;
        cursor: pointer;
        z-index: 10000;
    }

    .dropdown-filter {
        text-align: right;
        margin-bottom: 20px;
    }

    .dropdown-filter select {
        padding: 6px 12px;
        font-size: 16px;
    }

    .gallery-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-top: 30px;
        margin-bottom: 50px;
    }

    .gallery-item {
        overflow: hidden;
        border-radius: 10px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        text-align: center;
    }

    .gallery-item img {
        width: 100%;
        height: 250px;
        object-fit: cover;
        transition: transform 0.3s ease;
        cursor: pointer;
    }

    .gallery-item img:hover {
        transform: scale(1.05);
    }

    @media (max-width: 1024px) {
        .gallery-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 768px) {
        .gallery-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 480px) {
        .gallery-grid {
            grid-template-columns: 1fr;
        }
    }

    .modal {
        display: none;
        position: fixed;
        z-index: 10000;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.9);
        justify-content: center;
        align-items: center;
    }

    .modal-content {
        position: relative;
        max-width: 90%;
        max-height: 90%;
    }

    .modal-content img {
        width: 100%;
        max-height: auto;
        border-radius: 10px;
    }

    .close,
    .prev,
    .next {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        font-size: 2rem;
        color: white;
        background-color: rgba(0, 0, 0, 0.5);
        padding: 10px;
        cursor: pointer;
        border-radius: 50%;
    }

    .close {
        top: 30px;
        right: 30px;
        transform: none;
        font-size: 2.5rem;
    }

    .prev {
        left: -60px;
    }

    .next {
        right: -60px;
    }
</style>

<?php include("header.php"); ?>

<div class="container my-5">
    <div class="section-heading">
        <span class="d-block text-primary display-22 display-md-21 display-lg-20 alt-font wow text-animation"
            data-in-effect="fadeInRight">புகைப்படங்கள்</span>
    </div>

    <!-- Title Filter Dropdown -->
    <div class="dropdown-filter mb-4">
        <form method="GET">
            <select name="title" onchange="this.form.submit()" class="">
                <option value="">அனைத்து தலைப்புகள்</option>
                <?php foreach ($titles as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= ($filter == $t['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- Gallery Grid -->
    <div class="row g-4" id="gallery">
        <?php foreach ($images as $index => $img): ?>
            <div class="col-6 col-md-4 col-lg-3 gallery-item text-center">
                <img src="./admin/images/<?= htmlspecialchars($img['title']) ?>/<?= htmlspecialchars($img['filename']) ?>"
                    alt="<?= htmlspecialchars($img['title']) ?>" class="img-fluid rounded shadow-sm"
                    style="cursor:pointer; height: 200px; object-fit: cover;" onclick="openModal(<?= $index ?>)">
                <p class="mt-2 fw-bold"><?= htmlspecialchars($img['title']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Fullscreen Modal Image Viewer -->
<div class="modal" id="imageModal">
    <span class="close" onclick="closeModal()">&times;</span>
    <img id="modalImage" src="" alt="Preview">
</div>



<!-- JS -->
<script>
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const images = [...document.querySelectorAll('.gallery-item img')];

    function openModal(index) {
        modalImg.src = images[index].src;
        modal.style.display = "flex";
        document.body.style.overflow = "hidden"; // prevent background scroll
    }

    function closeModal() {
        modal.style.display = "none";
        modalImg.src = "";
        document.body.style.overflow = "auto"; // restore scroll
    }

    window.addEventListener("keydown", (e) => {
        if (e.key === "Escape") closeModal();
    });

    modal.addEventListener("click", (e) => {
        if (e.target === modal) closeModal();
    });
</script>

<?php include("footer.php"); ?>



