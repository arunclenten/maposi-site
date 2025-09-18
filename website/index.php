<?php
include("header.php")
    ?>
<style>
    .read-more {
        background: black;
        padding: 6px 20px;
        border-radius: 10px;
        color: #fff;
    }

    .read-more:hover {
        background-color: #f94f22;
        color: #fff;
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

    .pdf-title {
        margin: 20px 0px;
    }

    .card-box {
        border: none;
        /* background-color: #f94f22; */
        box-shadow: 0px 0px 3px 3px #eee;
    }

    @media (max-width: 992px) {
        .gallery-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .view-more-btn {
            margin: 30px auto;
            display: block;
            padding: 7px 11px;
            font-size: 16px;
            background: #ff0000;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            width: 50% !important;
        }
    }

    @media (max-width: 600px) {
        .gallery-grid {
            grid-template-columns: 1fr;
        }

        .gallery-item img {
            height: 200px;
        }

        .video-row {
            display: block !important;
            gap: 0px;
            margin: 20px auto;
        }

        .video-card {
            margin-top: 20px;
        }

        .video-card {
            flex: 1 1 calc((100% / 3) - 13.33px);
            cursor: pointer;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            transition: box-shadow 0.3s, border-color 0.3s;
            height: 300px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            position: relative;
        }

    }
</style>
<style>
    .video-row {
        display: flex;
        gap: 20px;
        margin: 20px auto;
    }

    .video-card {
        flex: 1 1 calc((100% / 3) - 13.33px);
        cursor: pointer;
        border: 1px solid #ddd;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        transition: box-shadow 0.3s, border-color 0.3s;
        height: 360px;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        position: relative;
    }

    .video-thumb iframe {
        width: 100%;
        height: 170px;
        display: block;
        border: none;
        flex-shrink: 0;
        object-fit: cover;
    }

    .play-icon {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 25px;
        color: white;
        opacity: 0.8;
        pointer-events: none;
        z-index: 2;
        background: red;
        border-radius: 50px;
        padding: 0px 10px;
    }

    .video-title {
        padding: 10px;
        font-weight: bold;
        text-align: center;
        flex-grow: 1;
    }

    .youtube-link {
        text-align: center;
        margin-bottom: 10px;
    }

    .youtube-link a {
        color: #ff0000;
        font-size: 14px;
        text-decoration: none;
    }

    .view-more-btn {
        margin: 30px auto;
        display: block;
        padding: 7px 11px;
        font-size: 16px;
        background: #ff0000;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        width: 20%;
    }
</style>
<!-- BANNER
        ================================================== -->
<section class="p-0 main-banner">
    <div class="">
        <div class="slider-fade owl-carousel owl-theme w-100 alt-font">

            <div class="text-start item bg-img cover-background pt-6 pb-14 py-md-16 py-lg-20 py-xxl-24 rounded-lg main-font"
                data-overlay-dark="6" data-background="./assets/banner6.jpg">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-md-10 col-lg-8 col-xl-7 col-xxl-6 mb-1-9 mb-lg-0 py-5">

                        </div>
                    </div>
                </div>
            </div>


        </div>
    </div>
</section>

<section>

    <div class="container my-5">
        <div class="section-heading">
            <span class="d-block text-primary display-22 display-md-21 display-lg-20 alt-font wow "
                data-in-effect="fadeInRight">செங்கோல்</span>
            <!-- <h2>What we do</h2> -->
        </div>
        <!-- <div class="row row-cols-1 row-cols-md-4 g-4"> -->
        <?php include 'article-files.php'; ?>
        <!-- </div> -->
    </div>
    <div class="section-heading">
        <a href="article.php" class="view-more-btn">மேலும் ஆராயுங்கள்</a>
    </div>
    <img src="https://charity.websitelayout.net/img/icons/icon-9.png" alt=""
        class="position-absolute right-5 top-75 ani-top-bottom opacity7 d-none d-lg-block">

</section>

<section>

    <div class="container my-5">
        <div class="section-heading">
            <span class="d-block text-primary display-22 display-md-21 display-lg-20 alt-font wow "
                data-in-effect="fadeInRight"> புத்தகங்கள்</span>
            <!-- <h2>What we do</h2> -->
        </div>
        <div class="row row-cols-1 row-cols-md-4 g-4">
            <?php
            require './admin/db.php';
            $stmt = $pdo->query("SELECT * FROM books ORDER BY upload_date DESC LIMIT 4");
            $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($books as $book):
                $pdfFile = "./admin/pdf/" . $book['pdf_file'];
                if (!file_exists($pdfFile))
                    continue;
                ?>
                <div class="col">
                    <div class="card h-100 text-center card-box">
                        <div class="wow fadeIn" data-wow-delay="200ms">
                            <div style="height: 300px; overflow: auto;">
                                <iframe src="<?php echo $pdfFile; ?>#toolbar=0&navpanes=0&scrollbar=0" width="100%"
                                    height="100%" style="border: none;"></iframe>
                            </div>
                            <h6 class="mt-3 pdf-title"><?php echo htmlspecialchars($book['title']); ?></h6>
                            <div class="mt-2">
                                <a href="books-view.php?file=<?php echo urlencode($book['pdf_file']); ?>"
                                    class="read-more">Read More</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="section-heading">
        <a href="books.php" class="view-more-btn"> மேலும் பார்க்க</a>
    </div>
    <img src="https://charity.websitelayout.net/img/icons/icon-9.png" alt=""
        class="position-absolute right-5 top-75 ani-top-bottom opacity7 d-none d-lg-block">

</section>

<section class="pt-0">
    <div class="container my-5">
        <div class="section-heading">
            <span class="d-block text-primary display-22 display-md-21 display-lg-20 alt-font wow "
                data-in-effect="fadeInRight">புகைப்படங்கள்</span>
            <!-- <h2>Our Gallery</h2> -->
        </div>



        <?php
        include './admin/db.php'; // Database connection
        
        // Fetch latest 3 uploaded images from image_uploads with joined title
        $previewStmt = $pdo->prepare("
    SELECT iu.filename, it.title
    FROM image_uploads iu
    JOIN image_titles it ON iu.title_id = it.id
    ORDER BY iu.created_at DESC
    LIMIT 3
");
        $previewStmt->execute();
        $previewImages = $previewStmt->fetchAll(PDO::FETCH_ASSOC);
        ?>

        <div class="container">
            <div class="gallery-grid">
                <?php foreach ($previewImages as $img): ?>
                    <div class="gallery-item">
                        <!-- <img src="./admin/images/<?= htmlspecialchars($img['image']) ?>"
                            alt="<?= htmlspecialchars($img['title']) ?>"> -->
                        <img src="./admin/images/<?= htmlspecialchars($img['title']) ?>/<?= htmlspecialchars($img['filename']) ?>"
                            alt="<?= htmlspecialchars($img['title']) ?>">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center">
                <a href="gallery.php" class="view-more-btn"> மேலும் காட்டு</a>
            </div>
        </div>
    </div>
    <img src="https://charity.websitelayout.net/img/icons/icon-10.png" alt=""
        class="position-absolute left-5 top-15 ani-top-bottom opacity4 d-none d-lg-block">
</section>


<!-- BLOG
        ================================================== -->
<section>
    <div class="container my-5">
        <div class="section-heading">
            <span class="d-block text-primary display-22 display-md-21 display-lg-20 alt-font wow "
                data-in-effect="fadeInRight">காணொளி</span>
            <!-- <h2></h2> -->
        </div>
        <div class="row mt-n1-9">
            <?php
            include './admin/db.php';
            function getYoutubeID($url)
            {
                $parts = parse_url($url);
                if (!isset($parts['query']))
                    return null;
                parse_str($parts['query'], $query);
                return $query['v'] ?? null;
            }

            // Fetch first 6 videos
            $stmt = $pdo->prepare("SELECT * FROM videos ORDER BY id ASC LIMIT 3");
            $stmt->execute();
            $videos_to_show = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <?php
            // Split videos into chunks of 3 for rows
            $video_chunks = array_chunk($videos_to_show, 3);

            foreach ($video_chunks as $rowIndex => $video_row): ?>
                <div class="video-row">
                    <?php foreach ($video_row as $index => $video):
                        $video_id = getYoutubeID($video['youtube_url']);
                        if (!$video_id)
                            continue;
                        $title = htmlspecialchars($video['title']);
                        $overall_index = $rowIndex * 3 + $index;
                        $extraClass = ($overall_index === 5) ? ' special-video' : '';
                        ?>
                        <div class="video-card<?= $extraClass ?>" data-video-id="<?= htmlspecialchars($video_id) ?>"
                            data-video-title="<?= $title ?>">
                            <img class="video-thumb"
                                src="https://img.youtube.com/vi/<?= htmlspecialchars($video_id) ?>/hqdefault.jpg"
                                alt="<?= $title ?>" />
                            <div class="play-icon">&#9658;</div>
                            <div class="video-title"><?= $title ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <button class="view-more-btn" onclick="window.location.href='videos.php'"> மேலும் காணுங்கள்</button>



        </div>
    </div>
    <img src="https://charity.websitelayout.net/img/icons/icon-10.png" alt=""
        class="position-absolute left-5 top-15 ani-top-bottom opacity4 d-none d-lg-block">
</section>

<script>
    document.querySelectorAll('.video-card').forEach(card => {
        card.addEventListener('click', () => {
            const videoId = card.getAttribute('data-video-id');
            const title = card.getAttribute('data-video-title') || '';
            const youtubeUrl = `https://www.youtube.com/watch?v=${videoId}`;

            const iframe = document.createElement('iframe');
            iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0`;
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
            iframe.allowFullscreen = true;
            iframe.style.width = '100%';
            iframe.style.height = '170px';

            // Clear the card and append new content
            card.innerHTML = '';
            card.appendChild(iframe);

            const titleDiv = document.createElement('div');
            titleDiv.className = 'video-title';
            titleDiv.textContent = title;
            card.appendChild(titleDiv);

            const linkWrapper = document.createElement('div');
            linkWrapper.className = 'youtube-link';

            const youtubeLink = document.createElement('a');
            youtubeLink.href = youtubeUrl;
            youtubeLink.target = '_blank';
            youtubeLink.textContent = 'Watch on YouTube';

            linkWrapper.appendChild(youtubeLink);
            card.appendChild(linkWrapper);
        });
    });
</script>

<?php
include("footer.php");
?>