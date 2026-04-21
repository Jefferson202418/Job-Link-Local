<?php
session_start();
include 'config.php';

// Check if user is logged in
$loggedIn = isset($_SESSION['user_id']);
$userName = $loggedIn ? $_SESSION['user_name'] : '';

// Get jobs from database
$conn = new mysqli($servername, $username, $password, $dbname);
$jobs = [];
$total_positions = 0;
$total_jobs = 0;

if (!$conn->connect_error) {
    // Get jobs for Olongapo City only
    $result = $conn->query("SELECT title, positions, location FROM jobs WHERE location = 'Olongapo City' ORDER BY positions DESC");
    while ($row = $result->fetch_assoc()) {
        $jobs[] = $row;
        $total_positions += $row['positions'];
    }
    $total_jobs = count($jobs);
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Job Link Local - Olongapo City</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Base */
    body {
      font-family: 'Open Sans', sans-serif, Arial, sans-serif;
      background: #f7f9fb;
      margin: 0; padding:0;
      color: #222;
    }
    a {
      text-decoration: none;
      color: #0f4fdc;
    }
    a:hover {
      text-decoration: underline;
    }
    button {
      font-family: inherit;
      cursor: pointer;
    }

    /* Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: white;
      padding: 15px 30px;
      box-shadow: 0 2px 8px rgb(0 0 0 / 0.05);
      user-select: none;
      position: sticky;
      top: 0;
      z-index: 1000;
    }
    .logo {
      font-weight: 700;
      font-size: 22px;
      color: #0f4fdc;
    }
    .menu ul {
      margin: 0; padding: 0;
      display: flex; list-style: none; gap: 26px;
      font-weight: 600;
      font-size: 14px;
    }
    .menu ul li a {
      color: #444;
      transition: color 0.3s;
    }
    .menu ul li a:hover {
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
      outline-offset: 1px;
      transition: border-color 0.3s;
    }
    .srch:focus {
      border-color: #0f4fdc;
      box-shadow: 0 0 8px rgb(15 79 220 / 0.3);
    }
    .btn {
      background: #0f4fdc;
      color: white;
      border-radius: 6px;
      border: none;
      font-weight: 600;
      font-size: 14px;
      padding: 10px 22px;
      user-select: none;
      transition: background-color 0.3s ease;
    }
    .btn:hover {
      background: #0b3aab;
    }

    /* Main content */
    .main {
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: calc(100vh - 64px);
      background: linear-gradient(115deg,#0f4fdc 2%,#0078ff 96%);
      color: white;
      flex-wrap: wrap;
      padding: 30px;
    } 
    .main > * {
      box-sizing: border-box;
    }

    /* Left content */
    .content {
      max-width: 460px;
      padding: 40px 36px;
      background: rgba(255 255 255 / 0.13);
      border-radius: 16px;
      box-shadow: 0 15px 35px rgb(0 0 0 / 0.15);
    }
    .content h1 {
      margin-top: 0;
      font-size: 32px;
      line-height: 1.15;
      font-weight: 900;
      color: white;
    }
    .content h1 span {
      color: #fff9;
    }
    .cn {
      background: #0099ff;
      border: none;
      padding: 12px 30px;
      font-weight: 600;
      font-size: 16px;
      border-radius: 10px;
      margin: 24px 0 40px;
      display: inline-block;
      cursor: pointer;
      transition: background-color 0.35s ease;
    }
    .cn a {
      color: white;
      text-decoration: none;
      user-select:none;
    }
    .cn:hover {
      background: #0075d1;
    }

    /* Login form */
    .form h2 {
      margin-top: 0;
      font-weight: 700;
      font-size: 24px;
      margin-bottom: 32px;
      color: #e2e8f0;
    }
    .form input {
      width: 100%;
      padding: 12px 16px;
      font-size: 14px;
      border-radius: 10px;
      border: 1.7px solid #cbd5e1;
      background: #f8fafc;
      color: #0f172a;
      margin-bottom: 26px;
      outline-offset: 1px;
      transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
    }
    .form input:focus {
      border-color: #1d4ed8;
      box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.15);
      background: white;
      color: #222;
    }
    .btnn {
      background: #1e3a8a;
      border-radius: 10px;
      border: none;
      width: 100%;
      padding: 14px 0;
      cursor: pointer;
      font-weight: 700;
      color: white;
      font-size: 16px;
      margin-bottom: 20px;
      user-select: none;
      transition: background 0.3s ease;
    }
    .btnn:hover {
      background: #1e40af;
    }

    .link {
      font-size: 14px;
      color: #cbd5e1;
      margin-bottom: 18px;
      line-height: 1.4;
    }
    .link a {
      color: #93c5fd;
      font-weight: 600;
    }
    .liw {
      font-size: 15px;
      user-select: none;
      margin-bottom: 14px;
      font-weight: 600;
      color: #dbeafe;
    }
    .icons {
      display: flex;
      gap: 14px;
      font-size: 26px;
      color: #cbd5e1;
      cursor: pointer;
    }

    /* Use Ionicons */
    ion-icon {
      transition: color 0.3s ease;
    }
    ion-icon:hover {
      color: #93c5fd;
    }

    /* Hide landing page initially */
    #landingPage {
      display: none;
      background: #fff;
      min-height: 100vh;
      color: #222;
      padding: 56px 40px;
      font-family: 'Open Sans', sans-serif;
    }

    /* Landing page styles */
    #landingPage h2 {
      font-weight: 700;
      font-size: 28px;
      margin-bottom: 28px;
      user-select: none;
    }
    #landingPage p {
      font-size: 15px;
      margin-bottom: 6px;
      user-select: text;
    }
    /* Stats area */
    .stats {
      display: flex;
      gap: 24px;
      justify-content: center;
      margin-bottom: 48px;
      flex-wrap: wrap;
    }
    .stat-card {
      background: #f0f8ff;
      border-radius: 14px;
      width: 160px;
      padding: 18px 12px;
      text-align: center;
      box-shadow: 0 10px 24px rgb(15 79 220 / 0.1);
      user-select: none;
      cursor: default;
      transition: box-shadow 0.3s ease;
    }
    .stat-card.active {
      background: #0f4fdc;
      color: #fff;
      box-shadow: 0 8px 26px rgb(15 79 220 / 0.34);
    }
    .stat-icon {
      font-size: 32px;
      margin-bottom: 16px;
      color: #0f4fdc;
    }
    .stat-card.active .stat-icon {
      color: white;
    }
    .stat-value {
      font-weight: 700;
      font-size: 20px;
      margin-bottom: 8px;
    }
    .stat-label {
      font-size: 13px;
    }

    /* Popular vacancies */
    .vacancies {
      max-width: 960px;
      margin: 0 auto 60px;
    }
    .vacancies h2 {
      font-weight: 700;
      font-size: 20px;
      margin-bottom: 22px;
      user-select: none;
    }
    .vacancy-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit,minmax(180px,1fr));
      gap: 14px 30px;
      font-size: 14px;
      color: #222;
    }
    .vacancy-item {
      position: relative;
      user-select: none;
      cursor: pointer;
      line-height: 1.3;
      border: 1px solid #e6e6e6;
      border-radius: 10px;
      padding: 12px;
      transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
      background: #fff;
    }
    .vacancy-item:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 18px rgba(15, 79, 220, 0.12);
      border-color: #0f4fdc;
    }
    .vacancy-title {
      font-weight: 600;
      margin-bottom: 3px;
    }

    .vacancy-title a {
      color: #0f4fdc;
      text-decoration: none;
    }
    .vacancy-title a:hover {
      text-decoration: underline;
    }
    .vacancy-info {
      font-size: 12px;
      color: #777;
    }

    #about ul {
      list-style-type: none;
      padding-left: 0;
    }

    #about li {
      padding-left: 25px;
      position: relative;
      line-height: 1.6;
      color: #444;
    }

    #about li:before {
      content: "✓";
      position: absolute;
      left: 0;
      color: #0f4fdc;
      font-weight: bold;
    }

    /* Responsive */
    @media (max-width: 900px) {
      .navbar {
        flex-wrap: wrap;
      }
      .menu ul {
        justify-content: center;
        width: 100%;
        margin: 14px 0 10px 0;
      }
      .search {
        justify-content: center;
        width: 100%;
        margin-bottom: 10px;
      }
      .main {
        flex-direction: column;
        min-height: auto;
        padding: 40px 20px;
      }
      .content {
        max-width: 100%;
        margin-bottom: 40px;
      }
      .stats {
        justify-content: space-around;
      }
      .vacancy-grid {
        grid-template-columns: repeat(auto-fit,minmax(140px,1fr));
      }
    }
  </style>
</head>
<body>

  <!-- Header -->
  <div class="navbar">
    <div class="icon">
      <h2 class="logo">Job Link Local</h2>
      <p style="font-size: 11px; color: #666; margin: 0; font-weight: 500;">Olongapo City</p>
    </div>

    <div class="menu" aria-label="Main menu">
      <ul>
        <li><a href="#home" tabindex="0">HOME</a></li>
        <li><a href="#about" tabindex="0">ABOUT</a></li>
        <li><a href="#contact" tabindex="0">CONTACT</a></li>
        <?php if ($loggedIn): ?>
          <li><a href="profile.php" tabindex="0">PROFILE</a></li>
        <?php endif; ?>
      </ul>
    </div>

    <div class="search" role="search">
      <form method="GET" action="search.php" style="display: flex; gap: 8px; align-items: center;">
        <input class="srch" type="search" name="q" placeholder="Job title, company" aria-label="Search job title or company" />
        <button class="btn" type="submit" aria-label="Search jobs">Search</button>
      </form>
    </div>
  </div>

  <!-- Main login area -->
  <div class="main" id="loginPage" role="main" aria-label="Login page content" style="display: <?php echo $loggedIn ? 'none' : 'flex'; ?>;">
    <div class="content">
      <h1>Find a job that suits your <br> <span> interest & Skills</span><br></h1>

      <button class="cn" id="joinUsBtn"><a href="#" tabindex="-1">JOIN US</a></button>

      <form method="POST" action="login.php" class="form" aria-label="Login form">
        <h2>Login Here</h2>
        <?php if (isset($_SESSION['error'])): ?>
          <p style="color: red; font-size: 14px;"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>
        <input type="email" name="email" placeholder="Enter Email Here" aria-required="true" required />
        <input type="password" name="password" placeholder="Enter Password Here" aria-required="true" required />
        <button type="submit" class="btnn" aria-label="Log in to your account">Login</button>

        <p class="link">Don't have an account<br><a href="#" id="signupLink" tabindex="0">Sign up</a> here</p>
        <p class="liw">Log in with</p>

        <div class="icons" role="list" aria-label="Social login options">
          <a href="#" aria-label="Login with Facebook" role="listitem" onclick="socialLogin('Facebook')"><ion-icon name="logo-facebook"></ion-icon></a>
          <a href="#" aria-label="Login with Instagram" role="listitem" onclick="socialLogin('Instagram')"><ion-icon name="logo-instagram"></ion-icon></a>
          <a href="#" aria-label="Login with Twitter" role="listitem" onclick="socialLogin('Twitter')"><ion-icon name="logo-twitter"></ion-icon></a>
          <a href="#" aria-label="Login with Google" role="listitem" onclick="socialLogin('Google')"><ion-icon name="logo-google"></ion-icon></a>
          <a href="#" aria-label="Login with Skype" role="listitem" onclick="socialLogin('Skype')"><ion-icon name="logo-skype"></ion-icon></a>
        </div>
      </form>

      <!-- Sign Up Form -->
      <form method="POST" action="signup.php" class="form" id="signupForm" aria-label="Sign up form" style="display: none;">
        <h2>Sign Up Here</h2>
        <?php if (isset($_SESSION['success'])): ?>
          <p style="color: green; font-size: 14px;"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
          <p style="color: red; font-size: 14px;"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>
        <input type="text" name="name" placeholder="Enter Full Name" aria-required="true" required />
        <input type="email" name="email" placeholder="Enter Email Here" aria-required="true" required />
        <input type="password" name="password" placeholder="Enter Password Here" aria-required="true" required />
        <p class="link">Already have an account<br><a href="#" id="loginLink" tabindex="0">Log in</a> here</p>
      </form>
    </div>
  </div>

  <!-- Landing page content after login -->
  <section id="landingPage" role="main" aria-label="Landing page content" style="display: <?php echo $loggedIn ? 'block' : 'none'; ?>;">
    <h2>Welcome to Job Link Local<?php if ($loggedIn) echo ', ' . htmlspecialchars($userName); ?>!</h2>

    <!-- Logout button -->
    <a href="logout.php" class="btn" style="margin-bottom: 20px;">Logout</a>

    <!-- Stats -->
    <div class="stats" aria-label="Site statistics summary">
      <div class="stat-card" aria-describedby="live-jobs">
        <div class="stat-icon"><i class="fas fa-briefcase"></i></div>
        <div class="stat-value" id="live-jobs"><?php echo number_format($total_positions); ?></div>
        <div class="stat-label">Live Job</div>
      </div>
      <div class="stat-card active" aria-describedby="companies-count">
        <div class="stat-icon"><i class="fas fa-building"></i></div>
        <div class="stat-value" id="companies-count">2,847</div>
        <div class="stat-label">Companies</div>
      </div>
      <div class="stat-card" aria-describedby="candidates-count">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-value" id="candidates-count">15,342</div>
        <div class="stat-label">Candidates</div>
      </div>
      <div class="stat-card" aria-describedby="new-jobs-count">
        <div class="stat-icon"><i class="fas fa-list"></i></div>
        <div class="stat-value" id="new-jobs-count"><?php echo $total_jobs; ?></div>
        <div class="stat-label">Job Types</div>
      </div>
    </div>

    <!-- Most Popular Vacancies -->
    <div class="vacancies" aria-label="Most popular vacancies">
      <h2>Most Popular Vacancies in Olongapo City</h2>
      <p style="font-size: 13px; color: #666; margin-bottom: 15px;"><i class="fas fa-map-marker-alt"></i> All job opportunities are based in Olongapo City, Zambales</p>
      <div class="vacancy-grid" id="vacancyGrid">
        <?php foreach ($jobs as $job): ?>
          <div class="vacancy-item" data-title="<?php echo htmlspecialchars($job['title']); ?>">
            <p class="vacancy-title"><?php echo htmlspecialchars($job['title']); ?></p>
            <p class="vacancy-info"><?php echo number_format($job['positions']); ?> Open Positions</p>
            <p class="vacancy-info"><i class="fas fa-map-marker-alt" style="margin-right: 6px; color: #0f4fdc;"></i> <?php echo htmlspecialchars($job['location']); ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- About Section -->
    <section id="about">
      <h2>About Job Link Local - Olongapo City</h2>
      <p><strong>Job Link Local</strong> is an exclusive employment platform dedicated solely to Olongapo City. We connect job seekers with local employment opportunities across various industries including manufacturing, hospitality, healthcare, technology, retail, and services. All job listings on our platform are based exclusively in Olongapo City, Zambales. Our mission is to help you find the perfect job match for your skills and interests right here in your city.</p>
      <p><strong>Why Job Link Local?</strong></p>
      <ul style="margin: 10px 0; padding-left: 20px;">
        <li>Exclusive jobs available only in Olongapo City</li>
        <li>Direct connections with local employers</li>
        <li>No time wasted on jobs outside the city</li>
        <li>Build your career in Olongapo City</li>
      </ul>
    </section>

    <!-- Contact Section -->
    <section id="contact">
      <h2>Contact Us</h2>
      <p><strong>Location:</strong> Olongapo City</p>
      <p><strong>Email:</strong> info@joblinklocal.com</p>
      <p><strong>Phone:</strong> (047) 224-3456</p>
      <p><strong>Business Hours:</strong> Monday - Friday, 8:00 AM - 5:00 PM</p>
    </section>
  </section>

<script src="https://unpkg.com/ionicons@5.4.0/dist/ionicons.js"></script>
<script>
  // Toggle between login and sign up forms
  document.getElementById('signupLink').addEventListener('click', (e) => {
    e.preventDefault();
    document.querySelector('.form[aria-label="Login form"]').style.display = 'none';
    document.getElementById('signupForm').style.display = 'block';
  });

  document.getElementById('loginLink').addEventListener('click', (e) => {
    e.preventDefault();
    document.getElementById('signupForm').style.display = 'none';
    document.querySelector('.form[aria-label="Login form"]').style.display = 'block';
  });

  // JOIN US button
  document.getElementById('joinUsBtn').addEventListener('click', (e) => {
    e.preventDefault();
    document.querySelector('.form[aria-label="Login form"]').style.display = 'none';
    document.getElementById('signupForm').style.display = 'block';
  });

  // Menu navigation
  document.querySelectorAll('.menu ul li a').forEach(link => {
    link.addEventListener('click', (e) => {
      const href = link.getAttribute('href');
      if (href.startsWith('#')) {
        e.preventDefault();
        const target = document.querySelector(href);
        if (target) {
          target.scrollIntoView({ behavior: 'smooth' });
        }
      }
    });
  });

  // Vacancy click functionality (smooth interactive live jobs)
  document.querySelectorAll('.vacancy-item').forEach(item => {
    item.addEventListener('click', () => {
      const vacancyTitle = item.querySelector('.vacancy-title').textContent.trim();
      const searchUrl = `search.php?q=${encodeURIComponent(vacancyTitle)}`;
      // Optional smooth transition before redirect
      item.style.transition = 'transform 0.25s ease, box-shadow 0.25s ease';
      item.style.transform = 'scale(1.02)';
      item.style.boxShadow = '0 10px 24px rgba(15, 79, 220, 0.25)';
      setTimeout(() => {
        window.location.href = searchUrl;
      }, 220);
    });
  });

  // Social login simulation
  function socialLogin(platform) {
    alert(`Logging in with ${platform}... (This is a simulation)`);
    // In a real app, this would redirect to OAuth
  }
</script>

</body>
</html>  