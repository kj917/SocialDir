<?php
// ============================================================
//  includes/header.php — Navigation header
//  Call: render_header('social');
// ============================================================
function render_header(string $active = '') {
    $username = $_SESSION['username'] ?? null;
    $pages = [
        'social'       => ['label' => 'Social Networking',       'icon' => '👥'],
        'media'        => ['label' => 'Media Sharing',           'icon' => '📸'],
        'ai'           => ['label' => 'AI Tools',                'icon' => '🤖'],
        'forums'       => ['label' => 'Discussion Forums',       'icon' => '💬'],
        'professional' => ['label' => 'Professional Networking', 'icon' => '💼'],
    ];

    // Detect if called from pages/ subfolder
    $in_pages = (strpos(str_replace('\\','/',__DIR__), '/pages') !== false
              || strpos(str_replace('\\','/',getcwd()), '/pages') !== false);
    $root     = $in_pages ? '../' : '';
    $css      = $in_pages ? '../assets/css/style.css' : 'assets/css/style.css';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Platforms Directory</title>
    <link rel="stylesheet" href="<?php echo $css; ?>">
</head>
<body>

<header>
    <div class="header-inner">
        <a href="<?php echo $root; ?>index.php" class="logo">Social<span>Dir</span></a>
        <nav>
            <?php foreach ($pages as $key => $info): ?>
            <a href="<?php echo $root; ?>index.php?cat=<?php echo $key; ?>"
               class="nav-link <?php echo ($active === $key) ? 'active' : ''; ?>">
                <?php echo $info['icon']; ?> <?php echo $info['label']; ?>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <?php if ($username): ?>
                <span class="user-badge">@<?php echo htmlspecialchars($username); ?></span>
                <a href="<?php echo $root; ?>pages/logout.php" class="btn btn-danger">Sign Out</a>
            <?php else: ?>
                <a href="<?php echo $root; ?>pages/login.php"    class="btn btn-ghost">Sign In</a>
                <a href="<?php echo $root; ?>pages/register.php" class="btn btn-primary">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main>
<?php
} // end render_header