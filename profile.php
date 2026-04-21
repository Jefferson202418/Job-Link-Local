<?php
session_start();
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch user profile
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$success_msg = '';
$error_msg = '';

// Create uploads directory if it doesn't exist
$upload_dir = 'uploads/profiles/';
$cv_upload_dir = 'uploads/cv/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
if (!is_dir($cv_upload_dir)) {
    mkdir($cv_upload_dir, 0777, true);
}

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $bio = trim($_POST['bio']);
    $location = trim($_POST['location']);
    $job_title = trim($_POST['job_title']);
    $company = trim($_POST['company']);
    $profile_image = $user['profile_image']; // Keep existing image by default
    $cv_file = $user['cv_file']; // Keep existing CV by default

    // Handle file upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $file_tmp = $_FILES['profile_picture']['tmp_name'];
        $file_name = $_FILES['profile_picture']['name'];
        $file_size = $_FILES['profile_picture']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // Allowed file types
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($file_ext, $allowed_exts)) {
            $error_msg = "Only JPG, PNG, and GIF files are allowed for profile picture.";
        } elseif ($file_size > 5 * 1024 * 1024) { // 5MB max
            $error_msg = "Profile picture size must be less than 5MB.";
        } else {
            // Generate unique filename
            $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;

            // Delete old profile picture if exists
            if ($user['profile_image'] && file_exists($user['profile_image'])) {
                unlink($user['profile_image']);
            }

            // Move uploaded file
            if (move_uploaded_file($file_tmp, $upload_path)) {
                $profile_image = $upload_path;
            } else {
                $error_msg = "Failed to upload profile picture. Please try again.";
            }
        }
    }

    // Handle CV upload
    if (isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] == 0) {
        $file_tmp = $_FILES['cv_file']['tmp_name'];
        $file_name = $_FILES['cv_file']['name'];
        $file_size = $_FILES['cv_file']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // Allowed file types for CV
        $allowed_cv_exts = ['pdf', 'doc', 'docx'];
        
        if (!in_array($file_ext, $allowed_cv_exts)) {
            $error_msg = "Only PDF, DOC, and DOCX files are allowed for CV.";
        } elseif ($file_size > 10 * 1024 * 1024) { // 10MB max
            $error_msg = "CV file size must be less than 10MB.";
        } else {
            // Generate unique filename
            $new_cv_filename = 'cv_' . $user_id . '_' . time() . '.' . $file_ext;
            $cv_upload_path = $cv_upload_dir . $new_cv_filename;

            // Delete old CV if exists
            if ($user['cv_file'] && file_exists($user['cv_file'])) {
                unlink($user['cv_file']);
            }

            // Move uploaded file
            if (move_uploaded_file($file_tmp, $cv_upload_path)) {
                $cv_file = $cv_upload_path;
            } else {
                $error_msg = "Failed to upload CV. Please try again.";
            }
        }
    }

    // Validate input
    if (empty($name)) {
        $error_msg = "Name cannot be empty.";
    } elseif (!$error_msg) {
        $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, bio = ?, location = ?, job_title = ?, company = ?, profile_image = ?, cv_file = ? WHERE id = ?");
        $stmt->bind_param("ssssssssi", $name, $phone, $bio, $location, $job_title, $company, $profile_image, $cv_file, $user_id);
        
        if ($stmt->execute()) {
            $success_msg = "Profile updated successfully!";
            // Refresh user data
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
        } else {
            $error_msg = "Error updating profile. Please try again.";
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Profile - Job Link Local Olongapo City</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Open Sans', sans-serif;
      background: #f7f9fb;
      color: #222;
    }

    /* Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: white;
      padding: 12px 20px;
      box-shadow: 0 2px 8px rgb(0 0 0 / 0.05);
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .logo {
      font-weight: 700;
      font-size: 18px;
      color: #0f4fdc;
    }

    .navbar-links {
      display: flex;
      gap: 20px;
      list-style: none;
    }

    .navbar-links a {
      color: #444;
      text-decoration: none;
      font-weight: 600;
      font-size: 13px;
      transition: color 0.3s;
    }

    .navbar-links a:hover {
      color: #0f4fdc;
    }

    .logout-btn {
      background: #0f4fdc;
      color: white;
      border: none;
      padding: 8px 14px;
      border-radius: 6px;
      font-weight: 600;
      font-size: 12px;
      cursor: pointer;
      text-decoration: none;
      transition: background 0.3s;
    }

    .logout-btn:hover {
      background: #0b3aab;
    }

    /* Main container */
    .container {
      max-width: 600px;
      margin: 20px auto;
      padding: 0 20px;
    }

    .profile-card {
      background: white;
      border-radius: 12px;
      padding: 30px;
      box-shadow: 0 4px 12px rgb(0 0 0 / 0.1);
    }

    .profile-card h1 {
      font-size: 20px;
      margin-bottom: 6px;
      color: #0f4fdc;
    }

    .profile-card p {
      color: #666;
      margin-bottom: 20px;
    }

    .alert {
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 16px;
      font-weight: 600;
      font-size: 13px;
    }

    .alert-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .alert-error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    .form-group {
      margin-bottom: 16px;
    }

    .form-group label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
      color: #333;
      font-size: 13px;
    }

    .form-group input,
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border: 1.5px solid #ddd;
      border-radius: 6px;
      font-size: 13px;
      font-family: inherit;
      transition: border-color 0.3s;
    }

    .form-group input:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #0f4fdc;
      box-shadow: 0 0 8px rgb(15 79 220 / 0.2);
    }

    .form-group textarea {
      resize: vertical;
      min-height: 80px;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }

    .button-group {
      display: flex;
      gap: 12px;
      margin-top: 20px;
    }

    .btn-submit {
      flex: 1;
      background: #0f4fdc;
      color: white;
      border: none;
      padding: 12px;
      border-radius: 6px;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
      transition: background 0.3s;
    }

    .btn-submit:hover {
      background: #0b3aab;
    }

    .btn-cancel {
      flex: 1;
      background: #ccc;
      color: #333;
      border: none;
      padding: 12px;
      border-radius: 6px;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
      text-decoration: none;
      text-align: center;
      transition: background 0.3s;
    }

    .btn-cancel:hover {
      background: #aaa;
    }

    .btn-view-cv {
      background: #28a745;
      color: white;
      border: none;
      padding: 8px 14px;
      border-radius: 6px;
      font-weight: 600;
      font-size: 12px;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: background 0.3s;
      margin-top: 6px;
    }

    .btn-view-cv:hover {
      background: #218838;
    }

    .cv-status {
      margin-top: 8px;
      padding: 8px;
      background: #f0f8ff;
      border-radius: 6px;
      border-left: 4px solid #0f4fdc;
      font-size: 12px;
    }

    .cv-status.success {
      background: #d4edda;
      border-left-color: #28a745;
      color: #155724;
    }

    .cv-status.warning {
      background: #fff3cd;
      border-left-color: #ffc107;
      color: #856404;
    }

    .profile-header {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 20px;
      padding-bottom: 12px;
      border-bottom: 2px solid #f0f0f0;
    }

    .profile-icon {
      width: 60px;
      height: 60px;
      background: #0f4fdc;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 32px;
      color: white;
      overflow: hidden;
      object-fit: cover;
      flex-shrink: 0;
    }

    .profile-icon.no-image {
      background: transparent;
      border-radius: 0;
      font-size: 40px;
      color: #0f4fdc;
    }

    .profile-icon img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .profile-info h2 {
      font-size: 16px;
      margin-bottom: 2px;
    }

    .profile-info p {
      color: #666;
      margin: 0;
      font-size: 13px;
    }

    @media (max-width: 600px) {
      .form-row {
        grid-template-columns: 1fr;
      }
      .button-group {
        flex-direction: column;
      }
      .profile-card {
        padding: 20px;
      }
    }
  </style>
</head>
<body>
  <!-- Navbar -->
  <div class="navbar">
    <div class="logo">Job Link Local<br><span style="font-size: 11px; color: #666; font-weight: 500;">Olongapo City</span></div>
    <ul class="navbar-links">
      <li><a href="index.php">Home</a></li>
      <li><a href="profile.php">Profile</a></li>
    </ul>
    <a href="logout.php" class="logout-btn">Logout</a>
  </div>

  <!-- Main container -->
  <div class="container">
    <div class="profile-card">
      <!-- Profile Header -->
      <div class="profile-header">
        <div class="profile-icon <?php echo (!$user['profile_image'] || !file_exists($user['profile_image'])) ? 'no-image' : ''; ?>">
          <?php if ($user['profile_image'] && file_exists($user['profile_image'])): ?>
            <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile Picture" />
          <?php else: ?>
            <i class="fas fa-user"></i>
          <?php endif; ?>
        </div>
        <div class="profile-info">
          <h2><?php echo htmlspecialchars($user['name']); ?></h2>
          <p><?php echo htmlspecialchars($user['email']); ?></p>
        </div>
      </div>

      <!-- Success/Error Messages -->
      <?php if ($success_msg): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
        </div>
      <?php endif; ?>
      <?php if ($error_msg): ?>
        <div class="alert alert-error">
          <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
        </div>
      <?php endif; ?>

      <!-- Profile Edit Form -->
      <form method="POST" action="profile.php" enctype="multipart/form-data">
        <div class="form-group">
          <label for="profile_picture">Profile Picture</label>
          <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/gif" />
          <small style="color: #666; display: block; margin-top: 5px;">Accepted formats: JPG, PNG, GIF (Max 5MB)</small>
        </div>

        <div class="form-group">
          <label for="name">Full Name *</label>
          <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required />
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="email">Email (Cannot be changed)</label>
            <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled />
          </div>
          <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" placeholder="(123) 456-7890" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="job_title">Job Title</label>
            <input type="text" id="job_title" name="job_title" placeholder="e.g., Software Developer" value="<?php echo htmlspecialchars($user['job_title'] ?? ''); ?>" />
          </div>
          <div class="form-group">
            <label for="company">Company</label>
            <input type="text" id="company" name="company" placeholder="e.g., Tech Corp" value="<?php echo htmlspecialchars($user['company'] ?? ''); ?>" />
          </div>
        </div>

        <div class="form-group">
          <label for="location">Location</label>
          <input type="text" id="location" name="location" placeholder="City, State" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>" />
        </div>

        <div class="form-group">
          <label for="bio">Bio</label>
          <textarea id="bio" name="bio" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
          <label for="cv_file">Upload CV (Resume)</label>
          <input type="file" id="cv_file" name="cv_file" accept=".pdf,.doc,.docx" />
          <small style="color: #666; display: block; margin-top: 5px;">Accepted formats: PDF, DOC, DOCX (Max 10MB)</small>
          <?php if ($user['cv_file'] && file_exists($user['cv_file'])): ?>
            <div class="cv-status success">
              <i class="fas fa-check-circle"></i> CV Uploaded
              <br><a href="download.php?file=<?php echo urlencode($user['cv_file']); ?>" class="btn-view-cv">
                <i class="fas fa-download"></i> Download CV
              </a>
              <br><a href="<?php echo htmlspecialchars($user['cv_file']); ?>" class="btn-view-cv" target="_blank">
                <i class="fas fa-eye"></i> View in Browser
              </a>
            </div>
          <?php else: ?>
            <div class="cv-status warning">
              <i class="fas fa-info-circle"></i> No CV uploaded yet
            </div>
          <?php endif; ?>
        </div>

        <div class="button-group">
          <button type="submit" class="btn-submit">
            <i class="fas fa-save"></i> Save Changes
          </button>
          <a href="index.php" class="btn-cancel">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
