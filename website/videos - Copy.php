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

// Fetch all videos
$stmt = $pdo->prepare("SELECT * FROM videos ORDER BY id ASC");
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php
include("header.php");
?>
<style>
  h1 {
    text-align: center;
  }

  .video-container {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    justify-content: center;
    /* max-width: 1200px; */
    margin: 0 auto;
  }

  .video-card {
    position: relative;
    width: 300px;
    cursor: pointer;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
    background: white;
    display: flex;
    flex-direction: column;
  }

  .video-thumb,
  iframe {
    width: 100%;
    height: 170px;
    display: block;
    border: none;
    object-fit: cover;
  }

  .play-icon {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 50px;
    color: white;
    opacity: 0.8;
    pointer-events: none;
    z-index: 2;
  }

  .video-title {
    padding: 10px;
    font-weight: bold;
    text-align: center;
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
</style>
</head>

<body>

  <div class="container my-5">
    <div class="section-heading">
      <span class="d-block text-primary display-22 display-md-21 display-lg-20 alt-font wow text-animation"
        data-in-effect="fadeInRight">காணொளிகள்</span>
      <!-- <h2>What we do</h2> -->
    </div>

    <div class="video-container">
      <?php foreach ($videos as $video):
        $video_id = getYoutubeID($video['youtube_url']);
        if (!$video_id)
          continue;
        $title = htmlspecialchars($video['title']);
        ?>
        <div class="video-card" data-video-id="<?= htmlspecialchars($video_id) ?>" data-video-title="<?= $title ?>">
          <img class="video-thumb" src="https://img.youtube.com/vi/<?= htmlspecialchars($video_id) ?>/hqdefault.jpg"
            alt="<?= $title ?>" />
          <div class="play-icon">&#9658;</div>
          <div class="video-title"><?= $title ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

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

        card.innerHTML = ''; // Clear existing content
        card.appendChild(iframe);

        const titleDiv = document.createElement('div');
        titleDiv.className = 'video-title';
        titleDiv.textContent = title;
        card.appendChild(titleDiv);

        const linkDiv = document.createElement('div');
        linkDiv.className = 'youtube-link';

        const link = document.createElement('a');
        link.href = youtubeUrl;
        link.target = '_blank';
        link.textContent = 'Watch on YouTube';
        linkDiv.appendChild(link);

        card.appendChild(linkDiv);
      });
    });
  </script>

  <?php
  include("footer.php");
  ?>