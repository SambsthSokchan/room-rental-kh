<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); } 

// Dynamic Base Path Calculation
$project_root = str_replace('\\', '/', dirname(__DIR__));
$doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$relative_path = str_ireplace($doc_root, '', $project_root);
$base_url = '/' . ltrim($relative_path, '/') . '/';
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
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/style.css?v=<?php echo time(); ?>">

    <!-- Auth State for JS -->
    <script>
        window.isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
        window.userRole = "<?php echo $_SESSION['role'] ?? ''; ?>";
        window.baseUrl = "<?php echo $base_url; ?>";

        function swapCardImage(cardId, src, thumb) {
            const card = document.querySelector(`.room-card[data-id="${cardId}"]`);
            if (!card) return;
            const mainImg = card.querySelector('.gallery-main img');
            if (mainImg) mainImg.src = src;
            
            card.querySelectorAll('.card-thumb-item').forEach(el => el.classList.remove('active'));
            thumb.classList.add('active');
        }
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
      <?php if (isset($_SESSION['user_id'])): 
          // Fetch unread message count for the dot
          $stmt_unread = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
          $stmt_unread->execute([$_SESSION['user_id']]);
          $unread_count = $stmt_unread->fetchColumn();
      ?>
        <div class="nav-profile-dropdown">
            <button class="nav-profile-trigger" onclick="toggleProfileMenu()">
              <?php if (!empty($_SESSION['profile_image'])): ?>
                <img src="<?php echo $base_url . $_SESSION['profile_image']; ?>" alt="Profile">
              <?php else: ?>
                <div class="avatar-placeholder"><?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?></div>
              <?php endif; ?>
              <?php if ($unread_count > 0): ?>
                <span class="notification-dot"></span>
              <?php endif; ?>
            </button>
            
            <div class="profile-menu" id="profileMenu">
                <div class="menu-header">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <p class="menu-name"><?php echo htmlspecialchars($_SESSION['name']); ?></p>
                            <p class="menu-role"><?php echo ucfirst($_SESSION['role']); ?></p>
                        </div>
                        <a href="<?php echo $base_url . $_SESSION['role']; ?>/profile.php" title="Quick Edit" style="padding: 5px; color: var(--color-primary); background: var(--color-primary-highlight); border-radius: 8px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                    </div>
                </div>
                <hr>
                <div class="menu-items">
                    <a href="<?php echo $base_url . $_SESSION['role']; ?>/dashboard.php">
                        <div class="menu-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></div>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?php echo $base_url . $_SESSION['role']; ?>/messages.php">
                        <div class="menu-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
                        <span>Messages</span>
                        <?php if ($unread_count > 0): ?>
                            <span class="menu-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?php echo $base_url . $_SESSION['role']; ?>/profile.php">
                        <div class="menu-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
                        <span>My Profile</span>
                    </a>
                </div>
                <hr>
                <a href="<?php echo $base_url; ?>auth/logout.php" class="menu-logout">
                    <div class="menu-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div>
                    <span>Logout</span>
                </a>
            </div>
        </div>
      <?php else: ?>
        <a href="<?php echo $base_url; ?>auth/login.php" class="btn btn-outline">Sign In</a>
        <a href="<?php echo $base_url; ?>auth/register.php" class="btn btn-primary">Register</a>
      <?php endif; ?>
      
      <button class="nav-hamburger" aria-label="Menu" onclick="toggleMobileMenu()">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>
  </nav>
</header>

<style>
.nav-profile-dropdown { position: relative; }
.nav-profile-trigger { 
    background: none; border: none; padding: 0; cursor: pointer; position: relative; 
    width: 48px; height: 48px; border-radius: 50%; overflow: visible;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.nav-profile-trigger:hover { transform: scale(1.08) rotate(2deg); }
.nav-profile-trigger img, .avatar-placeholder { 
    width: 100%; height: 100%; border-radius: 50%; object-fit: cover; 
    display: flex; align-items: center; justify-content: center;
    background: var(--color-surface-2); border: 2.5px solid var(--color-border);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08); font-size: 18px; font-weight: 800;
}
.notification-dot { 
    position: absolute; top: 2px; right: 2px; width: 12px; height: 12px; 
    background: var(--color-error); border-radius: 50%; border: 2.5px solid white;
    z-index: 2; box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}
.profile-menu { 
    position: absolute; top: calc(100% + 15px); right: 0; width: 260px; 
    background: color-mix(in oklab, var(--color-surface) 95%, transparent); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px);
    border-radius: 24px; border: 1px solid var(--color-border);
    box-shadow: 0 20px 50px rgba(0,0,0,0.15); padding: 12px; display: none; z-index: 1000;
    transform-origin: top right;
}
.profile-menu.active { display: block; animation: menuShow 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28); }

.menu-header { padding: 12px 15px; }
.menu-name { font-weight: 800; font-size: 16px; color: var(--color-text); margin: 0; }
.menu-role { font-size: 11px; text-transform: uppercase; color: var(--color-text-muted); font-weight: 700; margin-top: 2px; letter-spacing: 0.05em; }

.profile-menu hr { border: none; border-top: 1px solid var(--color-divider); margin: 8px 0; opacity: 0.6; }

.menu-items a, .menu-logout { 
    display: flex; align-items: center; gap: 12px; padding: 12px 15px; 
    text-decoration: none; color: var(--color-text); font-size: 14px; 
    font-weight: 600; border-radius: 16px; transition: all 0.2s;
}
.menu-icon { 
    width: 32px; height: 32px; background: var(--color-surface-2); 
    border-radius: 10px; display: flex; align-items: center; justify-content: center;
    color: var(--color-text-muted); transition: all 0.2s;
}
.menu-items a:hover { background: var(--color-primary-highlight); color: var(--color-primary); }
.menu-items a:hover .menu-icon { background: white; color: var(--color-primary); transform: scale(1.1); }

.menu-badge { 
    background: var(--color-primary); color: white; border-radius: 20px; 
    padding: 2px 8px; font-size: 10px; font-weight: 800; margin-left: auto;
}
.menu-logout:hover { background: #fee2e2; color: #ef4444; }
.menu-logout:hover .menu-icon { background: white; color: #ef4444; }

@keyframes menuShow { from { opacity: 0; transform: scale(0.9) translateY(-10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
</style>

<script>
function toggleProfileMenu() {
    document.getElementById('profileMenu').classList.toggle('active');
}
// Close menu when clicking outside
window.addEventListener('click', function(e) {
    if (!document.querySelector('.nav-profile-dropdown').contains(e.target)) {
        document.getElementById('profileMenu').classList.remove('active');
    }
});
</script>

<main>
