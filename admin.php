<?php
session_start();

function adminDataFilePath() {
  return __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'admins.json';
}

function loadAdmins() {
  $file = adminDataFilePath();
  if (!file_exists($file)) {
    return [];
  }

  $json = file_get_contents($file);
  $admins = json_decode($json, true);
  return is_array($admins) ? $admins : [];
}

function saveAdmins($admins) {
  $dir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
  if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
  }

  $file = adminDataFilePath();
  return file_put_contents($file, json_encode($admins, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "joblinklocal";

// Create connection (optional - can use later for database)
// $conn = new mysqli($servername, $username, $password, $dbname);

// Check if admin is logged in
$isLoggedIn = isset($_SESSION['adminUsername']);
$adminUsername = isset($_SESSION['adminUsername']) ? $_SESSION['adminUsername'] : '';
$adminFullname = isset($_SESSION['adminFullname']) ? $_SESSION['adminFullname'] : '';

// Handle logout
if (isset($_GET['logout'])) {
  session_destroy();
  header("Location: admin.php");
  exit();
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'login') {
  $username = isset($_POST['username']) ? trim($_POST['username']) : '';
  $normalizedUsername = strtolower($username);
  $password = isset($_POST['password']) ? $_POST['password'] : '';
  
  // Default admin credentials
  if ($username === 'admin123' && $password === '123') {
    $_SESSION['adminUsername'] = $username;
    $_SESSION['adminFullname'] = 'System Administrator';
    $_SESSION['isNewAdmin'] = false;
    echo json_encode(['success' => true, 'message' => 'Login successful', 'username' => $username]);
    exit();
  }

  $admins = loadAdmins();
  foreach ($admins as $admin) {
    $storedUsername = isset($admin['username']) ? $admin['username'] : '';
    $storedEmail = isset($admin['email']) ? strtolower(trim($admin['email'])) : '';
    $storedHash = isset($admin['passwordHash']) ? $admin['passwordHash'] : '';
    $identifierMatches = $storedUsername === $username || (!empty($storedEmail) && $storedEmail === $normalizedUsername);
    if ($identifierMatches && !empty($storedHash) && password_verify($password, $storedHash)) {
      $_SESSION['adminUsername'] = $storedUsername;
      $_SESSION['adminFullname'] = isset($admin['fullName']) ? $admin['fullName'] : $storedUsername;
      $_SESSION['isNewAdmin'] = false;
      echo json_encode(['success' => true, 'message' => 'Login successful', 'username' => $storedUsername]);
      exit();
    }
  }

  echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
  exit();
}

// Handle admin account creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'addAdmin') {
  if (!$isLoggedIn) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
  }

  $fullName = isset($_POST['fullName']) ? trim($_POST['fullName']) : '';
  $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
  $newUsername = isset($_POST['newUsername']) ? trim($_POST['newUsername']) : '';
  $newPassword = isset($_POST['newPassword']) ? $_POST['newPassword'] : '';
  $confirmPassword = isset($_POST['confirmPassword']) ? $_POST['confirmPassword'] : '';

  if (empty($fullName) || empty($email) || empty($newUsername) || empty($newPassword) || empty($confirmPassword)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
  }

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid email address']);
    exit();
  }

  if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $newUsername)) {
    echo json_encode(['success' => false, 'message' => 'Username must be 4-30 characters and use letters, numbers, or underscore']);
    exit();
  }

  if (strlen($newPassword) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit();
  }

  if ($newPassword !== $confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit();
  }

  if ($newUsername === 'admin123') {
    echo json_encode(['success' => false, 'message' => 'This username is reserved']);
    exit();
  }

  $admins = loadAdmins();
  foreach ($admins as $admin) {
    if (isset($admin['username']) && $admin['username'] === $newUsername) {
      echo json_encode(['success' => false, 'message' => 'Username already exists']);
      exit();
    }

    if (isset($admin['email']) && strtolower($admin['email']) === $email) {
      echo json_encode(['success' => false, 'message' => 'Email already exists']);
      exit();
    }
  }

  $admins[] = [
    'fullName' => htmlspecialchars($fullName),
    'email' => $email,
    'username' => $newUsername,
    'passwordHash' => password_hash($newPassword, PASSWORD_DEFAULT),
    'createdBy' => $adminUsername,
    'createdAt' => date('Y-m-d H:i:s')
  ];

  if (saveAdmins($admins) === false) {
    echo json_encode(['success' => false, 'message' => 'Failed to save new admin']);
    exit();
  }

  echo json_encode(['success' => true, 'message' => 'New admin account created successfully']);
  exit();
}

// Handle job upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'uploadJob') {
  if (!$isLoggedIn) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
  }
  
  $jobTitle = isset($_POST['jobTitle']) ? $_POST['jobTitle'] : '';
  $jobCompany = isset($_POST['jobCompany']) ? $_POST['jobCompany'] : '';
  $jobCategory = isset($_POST['jobCategory']) ? $_POST['jobCategory'] : '';
  $jobPositions = isset($_POST['jobPositions']) ? $_POST['jobPositions'] : '';
  $jobLocation = isset($_POST['jobLocation']) ? $_POST['jobLocation'] : '';
  $jobDescription = isset($_POST['jobDescription']) ? $_POST['jobDescription'] : '';
  $jobRequirements = isset($_POST['jobRequirements']) ? $_POST['jobRequirements'] : '';
  
  // Validate
  if (empty($jobTitle) || empty($jobCompany) || empty($jobCategory) || empty($jobPositions) || empty($jobLocation) || empty($jobDescription)) {
    echo json_encode(['success' => false, 'message' => 'Required fields missing']);
    exit();
  }
  
  // In production, save to database
  // For now, save to a JSON file
  $job = [
    'id' => 'JOB-' . time(),
    'title' => htmlspecialchars($jobTitle),
    'company' => htmlspecialchars($jobCompany),
    'category' => htmlspecialchars($jobCategory),
    'positions' => (int)$jobPositions,
    'location' => htmlspecialchars($jobLocation),
    'description' => htmlspecialchars($jobDescription),
    'requirements' => htmlspecialchars($jobRequirements),
    'postedDate' => date('Y-m-d H:i:s'),
    'postedBy' => $adminUsername,
    'status' => 'Published'
  ];
  
  // Save job to file
  $jobsFile = 'data/jobs.json';
  if (!is_dir('data')) {
    mkdir('data', 0755, true);
  }
  
  $jobs = [];
  if (file_exists($jobsFile)) {
    $jobs = json_decode(file_get_contents($jobsFile), true);
  }
  
  $jobs[] = $job;
  file_put_contents($jobsFile, json_encode($jobs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
  
  echo json_encode(['success' => true, 'message' => 'Job listing published successfully']);
  exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel - Job Link Local</title>
  <link rel="stylesheet" href="style.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Open Sans', Arial, sans-serif;
      background: #f8f9fa;
      color: #333;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }

    .navbar {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .navbar h2 {
      font-size: 24px;
      font-weight: 700;
    }

    .navbar-right {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .admin-info {
      display: flex;
      flex-direction: column;
      text-align: right;
    }

    .admin-info p {
      font-size: 14px;
      opacity: 0.9;
    }

    .logout-btn {
      background: rgba(255, 255, 255, 0.2);
      color: white;
      border: 1px solid white;
      padding: 8px 16px;
      border-radius: 6px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .logout-btn:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    .dashboard-actions {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 30px;
      margin-top: 40px;
      margin-bottom: 50px;
    }

    .action-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 12px;
      padding: 30px;
      color: white;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
    }

    .action-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
    }

    .action-card.upload {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .action-card.review {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }

    .action-card.settings {
      background: linear-gradient(135deg, #34d399 0%, #0ea5e9 100%);
    }

    .action-card h2 {
      font-size: 24px;
      font-weight: 700;
      margin: 15px 0;
    }

    .action-card p {
      font-size: 14px;
      opacity: 0.95;
    }

    .form-section {
      background: white;
      border-radius: 12px;
      padding: 30px;
      margin-bottom: 30px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
      border: 1px solid #e2e8f0;
      display: none;
    }

    .form-section.active {
      display: block;
      animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .form-section h3 {
      font-size: 24px;
      font-weight: 700;
      color: #0f4fdc;
      margin: 0 0 20px 0;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      font-weight: 600;
      color: #333;
      margin-bottom: 8px;
      font-size: 14px;
    }

    .form-group input,
    .form-group textarea,
    .form-group select {
      width: 100%;
      padding: 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-family: 'Open Sans', sans-serif;
      font-size: 14px;
    }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
      outline: none;
      border-color: #0f4fdc;
      box-shadow: 0 0 0 3px rgba(15, 79, 220, 0.1);
    }

    .form-group textarea {
      resize: vertical;
      min-height: 100px;
    }

    .form-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
    }

    .submit-btn {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border: none;
      padding: 12px 30px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      font-size: 14px;
    }

    .submit-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .cancel-btn {
      background: #e2e8f0;
      color: #333;
      border: none;
      padding: 12px 30px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      font-size: 14px;
      margin-left: 10px;
    }

    .cancel-btn:hover {
      background: #cbd5e1;
    }

    .alert {
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      animation: slideIn 0.3s ease;
    }

    .alert-success {
      background: #dcfce7;
      color: #166534;
      border: 1px solid #86efac;
    }

    .alert-error {
      background: #fee2e2;
      color: #dc2626;
      border: 1px solid #fca5a5;
    }

    .login-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .login-form {
      background: white;
      padding: 40px;
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      max-width: 400px;
      width: 100%;
    }

    .login-form h2 {
      font-size: 24px;
      font-weight: 700;
      color: #0f4fdc;
      margin-bottom: 30px;
      text-align: center;
    }

    .login-form input {
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 14px;
    }

    .login-form input:focus {
      outline: none;
      border-color: #0f4fdc;
      box-shadow: 0 0 0 3px rgba(15, 79, 220, 0.1);
    }

    .login-form button {
      width: 100%;
      padding: 12px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .login-form button:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .form-tabs {
      display: flex;
      gap: 10px;
      margin-bottom: 30px;
    }

    .tab-btn {
      flex: 1;
      padding: 10px;
      background: #e2e8f0;
      color: #333;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .tab-btn.active {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
  </style>
</head>
<body>

<?php if (!$isLoggedIn): ?>
  <!-- Login/Signup Page -->
  <div class="login-container">
    <div class="login-form">
      <h2>Admin Access</h2>

      <div id="alertBox"></div>

      <!-- Login Form -->
      <form id="loginForm" onsubmit="handleLogin(event)">
        <input type="text" placeholder="Enter Email" id="loginUsername" required>
        <input type="password" placeholder="Enter Password" id="loginPassword" required>
        <button type="submit">Login</button>
      </form>
    </div>
  </div>

<?php else: ?>
  <!-- Admin Dashboard -->
  <div class="navbar">
    <h2>Job Link Local - Admin Panel</h2>
    <div class="navbar-right">
      <div class="admin-info">
        <p>Welcome, <strong><?php echo htmlspecialchars($adminFullname); ?></strong></p>
        <p style="font-size: 12px;">Admin Account</p>
      </div>
      <a href="admin.php?logout" class="logout-btn">Logout</a>
    </div>
  </div>

  <div class="container">
    <div id="alertContainer"></div>

    <?php if (isset($_SESSION['isNewAdmin']) && $_SESSION['isNewAdmin']): ?>
      <div class="alert alert-success">
        ✓ <strong>Welcome!</strong> Your admin account has been created successfully. You can now manage jobs and review applications.
      </div>
    <?php endif; ?>

    <!-- Main Actions -->
    <div class="dashboard-actions">
      <!-- Upload Job Card -->
      <div class="action-card upload" onclick="openSection('uploadJob')">
        <h2>Upload Job Listing</h2>
        <p>Post new job opportunities for job seekers</p>
      </div>

      <!-- Review CVs Card -->
      <div class="action-card review" onclick="openSection('reviewCV')">
        <h2>Review Applicant CVs</h2>
        <p>Review and manage job applicant profiles</p>
      </div>

      <!-- Settings Card -->
      <div class="action-card settings" onclick="openSection('settings')">
        <h2>Settings</h2>
        <p>Add and manage administrator accounts</p>
      </div>
    </div>

    <!-- Upload Job Section -->
    <div class="form-section" id="uploadJobSection">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3>Upload Job Listing</h3>
        <button class="cancel-btn" onclick="closeSection('uploadJob')">Close</button>
      </div>

      <form onsubmit="handleJobUpload(event)">
        <div class="form-row">
          <div class="form-group">
            <label for="jobTitle">Job Title *</label>
            <input type="text" id="jobTitle" placeholder="e.g., Software Developer" required>
          </div>
          <div class="form-group">
            <label for="jobCompany">Company Name *</label>
            <input type="text" id="jobCompany" placeholder="e.g., Tech Company Inc." required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="jobCategory">Job Category *</label>
            <select id="jobCategory" required>
              <option value="">Select a category</option>
              <option value="IT">Information Technology</option>
              <option value="Healthcare">Healthcare</option>
              <option value="Education">Education</option>
              <option value="Finance">Finance</option>
              <option value="Manufacturing">Manufacturing</option>
              <option value="Retail">Retail & Sales</option>
              <option value="Hospitality">Hospitality</option>
            </select>
          </div>
          <div class="form-group">
            <label for="jobPositions">Number of Positions *</label>
            <input type="number" id="jobPositions" placeholder="1" min="1" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="jobLocation">Location *</label>
            <input type="text" id="jobLocation" placeholder="e.g., Olongapo City" required>
          </div>
        </div>

        <div class="form-group">
          <label for="jobDescription">Job Description *</label>
          <textarea id="jobDescription" placeholder="Describe the job role, responsibilities, and requirements..." required></textarea>
        </div>

        <div class="form-group">
          <label for="jobRequirements">Requirements *</label>
          <textarea id="jobRequirements" placeholder="List key requirements and qualifications..." required></textarea>
        </div>

        <div style="display: flex;">
          <button type="submit" class="submit-btn">Publish Job Listing</button>
          <button type="button" class="cancel-btn" onclick="closeSection('uploadJob')">Cancel</button>
        </div>
      </form>
    </div>

    <!-- Review CVs Section -->
    <div class="form-section" id="reviewCVSection">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3>Review Applicant CVs</h3>
        <button class="cancel-btn" onclick="closeSection('reviewCV')">Close</button>
      </div>
      <p>Applicant CVs will appear here when applications are received.</p>
    </div>

    <!-- Settings Section -->
    <div class="form-section" id="settingsSection">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3>Settings - Add Admin</h3>
        <button class="cancel-btn" onclick="closeSection('settings')">Close</button>
      </div>

      <form onsubmit="handleAddAdmin(event)">
        <div class="form-row">
          <div class="form-group">
            <label for="adminFullName">Full Name *</label>
            <input type="text" id="adminFullName" placeholder="e.g., Juan Dela Cruz" required>
          </div>
          <div class="form-group">
            <label for="adminUsername">Username *</label>
            <input type="text" id="adminUsername" placeholder="e.g., admin_jc" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="adminPassword">Password *</label>
            <input type="password" id="adminPassword" minlength="6" placeholder="Minimum 6 characters" required>
          </div>
          <div class="form-group">
            <label for="adminConfirmPassword">Confirm Password *</label>
            <input type="password" id="adminConfirmPassword" minlength="6" placeholder="Re-enter password" required>
          </div>
        </div>

        <div style="display: flex;">
          <button type="submit" class="submit-btn">Create Admin</button>
          <button type="button" class="cancel-btn" onclick="closeSection('settings')">Cancel</button>
        </div>
      </form>
    </div>
  </div>

<?php endif; ?>

  <script>
    function showAlert(message, type) {
      const alertBox = document.getElementById('alertBox') || document.getElementById('alertContainer');
      if (!alertBox) {
        return;
      }

      const alertDiv = document.createElement('div');
      alertDiv.className = `alert alert-${type}`;
      alertDiv.textContent = message;
      alertBox.innerHTML = '';
      alertBox.appendChild(alertDiv);
      
      setTimeout(() => {
        alertDiv.remove();
      }, 5000);
    }

    function handleLogin(event) {
      event.preventDefault();
      
      const username = document.getElementById('loginUsername').value;
      const password = document.getElementById('loginPassword').value;
      
      const formData = new FormData();
      formData.append('action', 'login');
      formData.append('username', username);
      formData.append('password', password);
      
      fetch('admin.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showAlert('Login successful! Redirecting...', 'success');
          setTimeout(() => {
            window.location.reload();
          }, 1000);
        } else {
          showAlert(data.message, 'error');
        }
      });
    }

    function handleAddAdmin(event) {
      event.preventDefault();

      const fullName = document.getElementById('adminFullName').value;
      const newUsername = document.getElementById('adminUsername').value;
      const newPassword = document.getElementById('adminPassword').value;
      const confirmPassword = document.getElementById('adminConfirmPassword').value;

      const formData = new FormData();
      formData.append('action', 'addAdmin');
      formData.append('fullName', fullName);
      formData.append('newUsername', newUsername);
      formData.append('newPassword', newPassword);
      formData.append('confirmPassword', confirmPassword);

      fetch('admin.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showAlert(data.message, 'success');
          event.target.reset();
          closeSection('settings');
        } else {
          showAlert(data.message, 'error');
        }
      });
    }

    function handleJobUpload(event) {
      event.preventDefault();
      
      const jobTitle = document.getElementById('jobTitle').value;
      const jobCompany = document.getElementById('jobCompany').value;
      const jobCategory = document.getElementById('jobCategory').value;
      const jobPositions = document.getElementById('jobPositions').value;
      const jobLocation = document.getElementById('jobLocation').value;
      const jobDescription = document.getElementById('jobDescription').value;
      const jobRequirements = document.getElementById('jobRequirements').value;
      
      const formData = new FormData();
      formData.append('action', 'uploadJob');
      formData.append('jobTitle', jobTitle);
      formData.append('jobCompany', jobCompany);
      formData.append('jobCategory', jobCategory);
      formData.append('jobPositions', jobPositions);
      formData.append('jobLocation', jobLocation);
      formData.append('jobDescription', jobDescription);
      formData.append('jobRequirements', jobRequirements);
      
      fetch('admin.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showAlert(data.message, 'success');
          event.target.reset();
          closeSection('uploadJob');
        } else {
          showAlert(data.message, 'error');
        }
      });
    }

    function openSection(section) {
      if (section === 'uploadJob') {
        document.getElementById('uploadJobSection').classList.add('active');
        document.getElementById('reviewCVSection').classList.remove('active');
        document.getElementById('settingsSection').classList.remove('active');
      } else if (section === 'reviewCV') {
        document.getElementById('reviewCVSection').classList.add('active');
        document.getElementById('uploadJobSection').classList.remove('active');
        document.getElementById('settingsSection').classList.remove('active');
      } else if (section === 'settings') {
        document.getElementById('settingsSection').classList.add('active');
        document.getElementById('uploadJobSection').classList.remove('active');
        document.getElementById('reviewCVSection').classList.remove('active');
      }
      
      document.querySelector('.dashboard-actions').style.display = 'none';
    }

    function closeSection(section) {
      document.getElementById('uploadJobSection').classList.remove('active');
      document.getElementById('reviewCVSection').classList.remove('active');
      document.getElementById('settingsSection').classList.remove('active');
      document.querySelector('.dashboard-actions').style.display = 'grid';
    }
  </script>

</body>
</html>
