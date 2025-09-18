<?php include("header.php"); ?>
<style>
    .pdf-title {
        margin: 20px 0px;
    }

    .card-box {
        border: none;
        box-shadow: 0px 0px 3px 3px #eee;
    }

    .read-button {
        margin: 20px 0px;
    }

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

    .input-group-text {
        display: flex;
        align-items: center;
        padding: .375rem .75rem;
        font-size: 1rem;
        font-weight: 400;
        line-height: 1.5;
        color: #fff;
        text-align: center;
        white-space: nowrap;
        background-color: #f94f22;
        border: 1px solid #f94f22;
        border-radius: .25rem;
    }
</style>

<section>
    <div class="container my-5">
        <div class="section-heading">
            <span class="d-block text-primary display-22 display-md-21 display-lg-20 alt-font wow text-animation"
                data-in-effect="fadeInRight">புத்தகங்கள்</span>
        </div>

        <!-- Search bar -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

        <!-- Search box -->
        <div class="mb-4 d-flex justify-content-end">
            <div class="input-group w-auto">
                <input type="text" id="searchInput" class="form-control" placeholder="தலைப்பின் மூலம் தேடுங்கள்"
                    style="min-width: 250px;">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
            </div>
        </div>

        <!-- Books container -->
        <div class="row row-cols-1 row-cols-md-4 g-4" id="booksContainer">
            <?php
            require './admin/db.php';
            $stmt = $pdo->query("SELECT * FROM books ORDER BY upload_date DESC");
            $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($books as $book):
                $pdfFile = "./admin/pdf/" . $book['pdf_file'];
                if (!file_exists($pdfFile)) continue;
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
                                <a href="books-view.php?file=<?= urlencode($book['pdf_file']); ?>" class="read-more">
                                    மேலும் படிக்க
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- FontAwesome icon -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

        <!-- AJAX script -->
        <script>
            $(document).ready(function () {
                $('#searchInput').on('input', function () {
                    var searchQuery = $(this).val();

                    $.ajax({
                        url: 'fetch-books.php',
                        method: 'POST',
                        data: { query: searchQuery },
                        success: function (response) {
                            $('#booksContainer').html(response);
                        }
                    });
                });
            });
        </script>
    </div>

    <!-- Optional: View More Button -->
    <!--
    <div class="section-heading text-center">
        <a href="books.php" class="btn btn-primary">மேலும் பார்க்க</a>
    </div>
    -->
</section>

<?php include("footer.php"); ?>
