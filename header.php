<?php require_once "helpers.php"; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($page_title ?? "ReliefPlus") ?></title>
<?php if (!empty($bootstrap_page)): ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"><?php endif; ?>
<?php if (!empty($leaflet_page)): ?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php"><span class="brand-mark">✚</span> ReliefPlus</a>
  <nav>
    <a href="index.php">Home</a>
    <a href="request_relief.php">Request Relief</a>
    <a href="volunteer.php">Volunteer</a>
    <?php if (!empty($_SESSION["user_id"])): ?>
      <a href="dashboard.php">Dashboard</a>
      <a href="profile.php">Profile</a>
      <?php if (($_SESSION["role"] ?? "")==="admin"): ?><a href="admin.php">Admin</a><a href="reports.php">Reports</a><a href="donors.php">Donors</a><a href="donations.php">Donations</a><a href="map.php">Map</a><a href="admin_activity.php">Activity</a><?php endif; ?>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a><a href="admin_login.php">Admin</a><a class="nav-cta" href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php show_flash(); ?>
