<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); } 

// Dynamic Base Path Calculation
$script_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$project_name = 'RoomKH';
$pos = stripos($script_path, $project_name);
$base_url = ($pos !== false) ? substr($script_path, 0, $pos + strlen($project_name)) . '/' : '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RoomKH | Find Room for Rent in Phnom Penh</title>
    
    <!-- Inline Theme Initializer (Prevents FOUC) -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=DM+Sans:wght@300..700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/style.css">

    <!-- Auth State for JS -->
    <script>
        window.isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
        window.userRole = "<?php echo $_SESSION['role'] ?? ''; ?>";
        window.baseUrl = "<?php echo $base_url; ?>";
    </script>
</head>
<body>

<header>
  <nav class="container">
    <a href="<?php echo $base_url; ?>" class="nav-logo">
      <svg width="32" height="32" viewBox="0 0 32 32" fill="none" aria-label="RoomKH Logo">
        <rect width="32" height="32" rx="8" fill="currentColor"/>
        <path d="M6 22V13l10-7 10 7v9" stroke="var(--color-bg)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <rect x="12" y="16" width="8" height="6" rx="1" fill="var(--color-bg)"/>
        <circle cx="16" cy="19" r="1.5" fill="currentColor"/>
      </svg>
      RoomKH
    </a>
    
    <ul class="nav-links" role="list">
      <li><a href="<?php echo $base_url; ?>#rooms">Rooms</a></li>
      <li><a href="<?php echo $base_url; ?>#areas">Districts</a></li>
      <li><a href="<?php echo $base_url; ?>#how-it-works">How It Works</a></li>
      <li><a href="<?php echo $base_url; ?>#about">About</a></li>
    </ul>

    <div class="nav-actions">
      <?php if (isset($_SESSION['user_id'])): ?>
        <?php 
          $has_dashboard = in_array($_SESSION['role'], ['landlord', 'admin']);
          $nav_link = $has_dashboard ? 'dashboard.php' : 'profile.php';
          $nav_text = $has_dashboard ? 'Dashboard' : 'Profile';
        ?>
        <a href="<?php echo $base_url . $_SESSION['role'] . '/' . $nav_link; ?>" class="btn btn-outline"><?php echo $nav_text; ?></a>
        <a href="<?php echo $base_url; ?>auth/logout.php" class="btn btn-primary">Logout</a>
      <?php else: ?>
        <a href="<?php echo $base_url; ?>auth/login.php" class="btn btn-outline">Sign In</a>
        <a href="<?php echo $base_url; ?>auth/register.php" class="btn btn-primary">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
          Register
        </a>
      <?php endif; ?>
      
      <button class="nav-hamburger" aria-label="Menu" onclick="toggleMobileMenu()">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>
  </nav>
</header>

<main>
