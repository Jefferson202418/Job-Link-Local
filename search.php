<?php
include 'config.php';

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$jobs = [];
if (!empty($query)) {
    $sql = "SELECT title, positions, location FROM jobs WHERE location = 'Olongapo City' AND title LIKE ? ORDER BY positions DESC";
    $stmt = $conn->prepare($sql);
    $searchTerm = "%" . $query . "%";
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $jobs[] = $row;
    }
    $stmt->close();
} else {
    // If no query, show all Olongapo City jobs
    $result = $conn->query("SELECT title, positions, location FROM jobs WHERE location = 'Olongapo City' ORDER BY positions DESC");
    while ($row = $result->fetch_assoc()) {
        $jobs[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Search Results - Job Link Local Olongapo City</title>
  <style>
    body {
      font-family: 'Open Sans', sans-serif, Arial, sans-serif;
      background: #f7f9fb;
      margin: 0; padding: 20px;
      color: #222;
    }
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: white;
      padding: 15px 30px;
      box-shadow: 0 2px 8px rgb(0 0 0 / 0.05);
      margin-bottom: 20px;
    }
    .logo {
      font-weight: 700;
      font-size: 22px;
      color: #0f4fdc;
    }
    .search {
      display: flex;
      gap: 8px;
      align-items: center;
    }
    .srch {
      padding: 10px 14px;
      border: 1.6px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
      width: 220px;
    }
    .btn {
      background: #0f4fdc;
      color: white;
      border-radius: 6px;
      border: none;
      font-weight: 600;
      font-size: 14px;
      padding: 10px 22px;
    }
    .vacancy-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit,minmax(180px,1fr));
      gap: 14px 30px;
      font-size: 14px;
      color: #222;
      max-width: 960px;
      margin: 0 auto;
    }
    .vacancy-item {
      background: white;
      padding: 15px;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgb(0 0 0 / 0.1);
    }
    .vacancy-title {
      font-weight: 600;
      margin-bottom: 3px;
      color: #0f4fdc;
    }
    .vacancy-info {
      font-size: 12px;
      color: #777;
    }
    h1 {
      text-align: center;
      color: #0f4fdc;
    }
  </style>
</head>
<body>
  <div class="navbar">
    <div class="logo">Job Link Local<br><span style="font-size: 11px; color: #666;">Olongapo City, Zambales</span></div>
    <div class="search">
      <form method="GET" action="search.php" style="display: flex; gap: 8px;">
        <input class="srch" type="search" name="q" placeholder="Job title, company" value="<?php echo htmlspecialchars($query); ?>" />
        <button class="btn" type="submit">Search</button>
      </form>
    </div>
  </div>

  <h1>Job Openings in Olongapo City<?php if (!empty($query)) echo ' - "' . htmlspecialchars($query) . '"'; ?></h1>
  <p style="text-align: center; color: #666; font-size: 13px; margin-bottom: 20px;"><i class="fas fa-map-marker-alt"></i> All jobs listed are based in Olongapo City only</p>

  <div class="vacancy-grid">
    <?php if (empty($jobs)): ?>
      <p>No jobs found matching your search.</p>
    <?php else: ?>
      <?php foreach ($jobs as $job): ?>
        <div class="vacancy-item">
          <p class="vacancy-title"><?php echo htmlspecialchars($job['title']); ?></p>
          <p class="vacancy-info"><?php echo number_format($job['positions']); ?> Open Positions</p>
          <p class="vacancy-info"><strong>📍</strong> <?php echo htmlspecialchars($job['location']); ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <p style="text-align: center; margin-top: 20px;"><a href="index.php">Back to Home</a></p>
</body>
</html>