<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}
require 'db.php';
// Fetch total post count
$stmtTotal = $pdo->query("SELECT COUNT(*) AS total_posts FROM image_uploads");
$totalPosts = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total_posts'];


$stmtbooks = $pdo->query("SELECT COUNT(*) AS total_books FROM books");
$totalbooks = $stmtbooks->fetch(PDO::FETCH_ASSOC)['total_books'];


$stmtvideos = $pdo->query("SELECT COUNT(*) AS total_videos FROM videos");
$totalvideos = $stmtvideos->fetch(PDO::FETCH_ASSOC)['total_videos'];


$stmtarticle = $pdo->query("SELECT COUNT(*) AS total_article FROM article_files");
$totalarticle = $stmtarticle->fetch(PDO::FETCH_ASSOC)['total_article'];

$stmtarticle1 = $pdo->query("SELECT COUNT(*) AS total_article1 FROM article1_files");
$totalarticle1 = $stmtarticle1->fetch(PDO::FETCH_ASSOC)['total_article1'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>சிலம்புச் செல்வர் ம.பொ.சிவஞானம்</title>
  <link href="../assets/favicon.ico" rel="icon">
  <link href="../assets/favicon.ico" rel="apple-touch-icon">

  <!-- Boxicons -->
  <link href="https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css" rel="stylesheet" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.3.0/chart.umd.min.js"></script>
  <!-- My CSS -->
  <link rel="stylesheet" href="style.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


</head>
<style>
  .chart-row {
    display: flex;
    justify-content: center;
  }

  .chart {
    margin-top: 50px;

    width: 500px !important;
    height: 500px !important;
  }

  @media(max-width:600px) {
    .chart {
      width: 250px !important;
      height: 250px !important;
    }
  }
</style>

<body>
  <!-- SIDEBAR -->
  <section id="sidebar">
    <a href="#" class="brand">
      <i class="bx bxs-smile"></i>
        <span class="text">மபொசி</span>
    </a>
    <ul class="side-menu top">
      <li class="active">
        <a href="dashboard.php">
          <i class="bx bxs-dashboard"></i>
          <span class="text">டாஷ்போர்டு</span>
        </a>
      </li>
      <li>
        <a href="add-newpost.php">
          <i class='bx bx-notepad'></i>
          <span class="text">புகைப்படம்</span>
        </a>
      </li>
      <li>
        <a href="books.php">
          <i class='bx bx-notepad'></i>
          <span class="text">புத்தகம்</span>
        </a>
      </li>
      <li>
        <a href="article.php">
          <i class='bx bx-notepad'></i>
          <span class="text">செங்கோல்</span>
        </a>
      </li>
      <li>
        <a href="article-1.php">
          <i class='bx bx-notepad'></i>
          <span class="text">கட்டுரை</span>
        </a>
      </li>
      <li>
        <a href="videos.php">
          <i class='bx bx-notepad'></i>
          <span class="text">காணொலி</span>
        </a>
      </li>

    </ul>
    <ul class="side-menu">
      <li id="logout-btn">
        <a href="logout.php" class="logout">
          <i class='bx bx-log-out'></i>
          <span class="text">Logout</span>
        </a>
      </li>
    </ul>
  </section>
  <!-- SIDEBAR -->

  <!-- CONTENT -->
  <section id="content">
    <!-- NAVBAR -->
    <nav>
      <i class="bx bx-menu"></i>
      <form action="#">
        <div class="form-input">
          <input type="search" placeholder="Search..." hidden />
        </div>
      </form>
      <a href="#" class="profile">
        <?php if (isset($_SESSION['user_image']) && !empty($_SESSION['user_image'])): ?>
          <img src="./user-image/<?php echo htmlspecialchars($_SESSION['user_image']); ?>" alt="User Image">
        <?php else: ?>
          <img src="img/people.png" alt="Default Profile">
        <?php endif; ?>
      </a>
      <p><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>


    </nav>
    <!-- NAVBAR -->

    <!-- MAIN -->
    <main>
      <div class="head-title">
        <div class="left">
          <h1>டாஷ்போர்டு</h1>
          <!-- <ul class="breadcrumb">
            <li>
              <a href="index.php">டாஷ்போர்டு</a>
            </li>
            <li><i class="bx bx-chevron-right"></i></li>
            <li>
              <a class="active" href="dashborad.php">டாஷ்போர்டு</a>
            </li>
          </ul> -->
        </div>
        <!-- <a href="#" class="btn-download">
          <i class="bx bxs-cloud-download"></i>
          <span class="text">Add New Post</span>
        </a> -->
      </div>

      <ul class="box-info">
        <li>
          <i class='bx bx-news'></i>
          <span class="text">
            <h3><?php echo $totalPosts; ?></h3>
            <p>மொத்த புகைப்படங்கள்</p>
          </span>
        </li>
        <li>
          <i class='bx bx-news'></i>
          <!-- <i class='bx bxs-show'></i> -->
          <span class="text">
            <h3><?php echo $totalbooks; ?></h3>
            <p>மொத்த புத்தகங்கள்</p>
          </span>
        </li>
        <li>
          <!-- <i class='bx bx-low-vision'></i> -->
          <i class='bx bx-news'></i>
          <span class="text">
            <h3><?php echo $totalvideos; ?></h3>
            <p>மொத்த காணொளிகள்</p>
          </span>
        </li>
        <li>
          <!-- <i class='bx bx-low-vision'></i> -->
          <i class='bx bx-news'></i>
          <span class="text">
            <h3><?php echo $totalarticle; ?></h3>
            <p>மொத்த செங்கோல்</p>
          </span>
        </li>

        <li>
          <!-- <i class='bx bx-low-vision'></i> -->
          <i class='bx bx-news'></i>
          <span class="text">
            <h3><?php echo $totalarticle1; ?></h3>
            <p>மொத்த கட்டுரைகள்</p>
          </span>
        </li>
      </ul>
      <!-- Pie Chart -->
      <div class="row mt-5 chart-row">
        <div class="col-md-6 offset-md-3 chart">
          <canvas id="postChart"></canvas>
        </div>
      </div>

    </main>
    <!-- MAIN -->
  </section>
  <!-- CONTENT -->
  <script>
    var ctx = document.getElementById('postChart').getContext('2d');
    var postChart = new Chart(ctx, {
      type: 'pie',
      data: {
        labels: ['மொத்த புகைப்படங்கள்', 'மொத்த புத்தகங்கள்', 'மொத்த காணொளிகள்', 'மொத்த செங்கோல் ','மொத்த கட்டுரைகள்'],
        datasets: [{
          data: [<?php echo $totalPosts; ?>, <?php echo $totalbooks; ?>, <?php echo $totalvideos; ?>, <?php echo $totalarticle; ?>,<?php echo $totalarticle1; ?>],
          backgroundColor: ['#1bbca3', '#28a745', '#dc3545', '#ffc107','#FD7238']
        }]
      }
    });
  </script>
  <script>

    document.getElementById("logout-btn").addEventListener("click", function (event) {
      event.preventDefault(); // Prevent default action

      Swal.fire({
        title: "Are you sure?",
        text: "You will be logged out!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "  #1bbca3",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, Logout!"
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = "logout.php"; // Redirect to logout
        }
      });
    });

  </script>
  <script src="script.js"></script>
</body>

</html>