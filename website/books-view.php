<?php
// view-pdf.php

if (!isset($_GET['file'])) {
    die("PDF file not specified.");
}

$filename = basename($_GET['file']);
$pdfPath = "./admin/pdf/$filename";

if (!file_exists($pdfPath)) {
    die("PDF file not found.");
}

include("header.php");
?>

<style>
    #app {
        margin: 20px auto;
        border: 1px solid #ccc;
        width: 100%;
        max-width: 1400px;
        aspect-ratio: 7 / 3;
        position: relative;
    }

    h2 {
        text-align: center;
        margin-top: 20px;
    }

    .page-indicator {
        text-align: center;
        font-size: 1.1rem;
        margin: 10px 0;
        font-weight: bold;
    }

    .controls {
        display: flex;
        justify-content: center;
        gap: 20px;
        margin: 20px 0;
    }

    .controls button {
        padding: 10px 20px;
        font-size: 16px;
        background-color: #222a48;
        color: white;
        border: none;
        cursor: pointer;
        border-radius: 5px;
    }

    .controls button:hover {
        background-color: #ef7f19;
    }

    @media (max-width: 768px) {
        #app {
            aspect-ratio: 4 / 3;
        }

        .controls button {
            padding: 8px 16px;
            font-size: 14px;
        }
    }
</style>

<h2>பார்ப்பது: <?= htmlspecialchars($filename) ?></h2>
<div id="page-indicator" class="page-indicator">Page 1 of ?</div>

<div class="controls">
    <a href="books.php"><button id="home">புத்தகங்கள்</button></a>
    <button id="prev">முந்தையது</button>
    <button id="next">அடுத்தது</button>
</div>

<div id="app"></div>

<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@2.6.347/build/pdf.min.js"></script>

<script type="module">
    import flipbookViewer from "https://esm.sh/flipbook-viewer";

    const url = "<?= $pdfPath ?>";
    const pdfjsLib = window['pdfjs-dist/build/pdf'];
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@2.6.347/build/pdf.worker.min.js';

    const app = document.getElementById("app");
    const pageIndicator = document.getElementById("page-indicator");
    let viewerInstance = null;

    const loadPDF = async (url, cb) => {
        const cache = [];

        const warmCache = (pdf, n) => {
            if (n <= pdf.numPages) {
                getPage(pdf, n, () => warmCache(pdf, n + 1));
            }
        };

        const getPage = async (pdf, n, cb) => {
            if (!n || n > pdf.numPages) return cb();
            if (cache[n]) return cb(null, cache[n]);

            try {
                const page = await pdf.getPage(n);
                const scale = 1.2;
                const viewport = page.getViewport({ scale });
                const outputScale = window.devicePixelRatio || 1;

                const canvas = document.createElement("canvas");
                canvas.width = Math.floor(viewport.width * outputScale);
                canvas.height = Math.floor(viewport.height * outputScale);
                canvas.style.width = `${Math.floor(viewport.width)}px`;
                canvas.style.height = `${Math.floor(viewport.height)}px`;

                const transform = outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null;

                const context = canvas.getContext("2d");
                const renderContext = {
                    canvasContext: context,
                    transform,
                    viewport,
                };
                await page.render(renderContext).promise;

                const img = new Image();
                img.src = canvas.toDataURL();
                img.onload = () => {
                    cache[n] = {
                        img,
                        num: n,
                        width: img.width,
                        height: img.height,
                    };
                    cb(null, cache[n]);
                };
            } catch (err) {
                cb(err);
            }
        };

        try {
            const pdf = await pdfjsLib.getDocument(url).promise;
            warmCache(pdf, 1);
            cb(null, {
                pdf,
                numPages: () => pdf.numPages,
                getPage: (n, cb) => getPage(pdf, n, cb),
            });
        } catch (err) {
            cb(err || "PDF parsing failed");
        }
    };

    const loadAndRenderPDF = async () => {
        app.innerHTML = "";
        const width = app.clientWidth;
        const height = app.clientHeight;

        const opts = { width, height };

        await loadPDF(url, (err, book) => {
            if (err) {
                console.error(err);
            } else {
                flipbookViewer.init(book, app, opts, (err, viewer) => {
                    if (err) return console.error(err);
                    viewerInstance = viewer;

                    const updatePageIndicator = (pageNumber) => {
                        const total = book.numPages();
                        pageIndicator.textContent = `Page ${pageNumber} of ${total}`;
                    };

                    updatePageIndicator(1);
                    viewer.on("seen", (pageNumber) => updatePageIndicator(pageNumber));

                    document.getElementById("next").addEventListener("click", () => {
                        if (viewerInstance) viewerInstance.flip_forward();
                    });

                    document.getElementById("prev").addEventListener("click", () => {
                        if (viewerInstance) viewerInstance.flip_back();
                    });

                    app.addEventListener("click", () => {
                        if (viewerInstance) viewerInstance.flip_forward();
                    });

                    window.addEventListener("keydown", (e) => {
                        if (!viewerInstance) return;
                        if (e.key === "ArrowRight") viewerInstance.flip_forward();
                        else if (e.key === "ArrowLeft") viewerInstance.flip_back();
                    });
                });
            }
        });
    };

    loadAndRenderPDF();
</script>

<?php include("footer.php"); ?>
