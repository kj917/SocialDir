<?php
session_start();
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/layout.php';

// ── Auto-create tables if missing ─────────────────────────
$pdo->exec("CREATE TABLE IF NOT EXISTS `comment` (
  `id` int(11) NOT NULL AUTO_INCREMENT, `article_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL, `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`article_id`) REFERENCES `article`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`member_id`) REFERENCES `member`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS `user_article` (
  `id` int(11) NOT NULL AUTO_INCREMENT, `article_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL, `title` varchar(255) NOT NULL, `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`article_id`) REFERENCES `article`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`member_id`) REFERENCES `member`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$is_admin = !empty($_SESSION['user_id']) && ($_SESSION['username'] === 'admin');
$msg = '';
$msg_type = 'success';

// ── HANDLE: Add new platform ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add' && $is_admin) {
    $title      = trim($_POST['title'] ?? '');
    $summary    = trim($_POST['summary'] ?? '');
    $content    = trim($_POST['content'] ?? '');
    $history    = trim($_POST['history'] ?? '');
    $owner      = trim($_POST['owner'] ?? '');
    $cat_id     = (int)($_POST['category_id'] ?? 1);

    if (!$title || !$summary || !$content) {
        $msg = 'Title, summary and content are required.';
        $msg_type = 'error';
    } else {
        $image_id = null;

        // Handle image upload
        if (!empty($_FILES['image']['name'])) {
            $ext      = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed  = ['png','jpg','jpeg','gif','webp','svg'];
            if (!in_array($ext, $allowed)) {
                $msg = 'Invalid image type. Use PNG, JPG, GIF, WEBP or SVG.';
                $msg_type = 'error';
            } else {
                $filename = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['image']['name']));
                $dest     = __DIR__ . '/pics/' . $filename;
                if (!is_dir(__DIR__ . '/pics/')) mkdir(__DIR__ . '/pics/', 0755, true);
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $ins = $pdo->prepare("INSERT INTO image (file, alt) VALUES (:file, :alt)");
                    $ins->execute(['file' => $filename, 'alt' => $title . ' Logo']);
                    $image_id = $pdo->lastInsertId();
                } else {
                    $msg = 'Failed to upload image.';
                    $msg_type = 'error';
                }
            }
        }

        if (!$msg) {
            $ins = $pdo->prepare("INSERT INTO article (title, summary, content, history, owner, category_id, member_id, image_id, published)
                                  VALUES (:title,:summary,:content,:history,:owner,:cat,1,:img,1)");
            $ins->execute(['title'=>$title,'summary'=>$summary,'content'=>$content,
                           'history'=>$history,'owner'=>$owner,'cat'=>$cat_id,'img'=>$image_id]);
            $msg = "✓ Platform \"$title\" added successfully!";
        }
    }
}

// ── HANDLE: Delete platform ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete' && $is_admin) {
    $del_id = (int)($_POST['del_id'] ?? 0);
    if ($del_id) {
        $pdo->prepare("DELETE FROM article WHERE id = :id")->execute(['id' => $del_id]);
        $msg = '✓ Platform deleted.';
    }
}

// ── HANDLE: Update image for existing platform ────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_image' && $is_admin) {
    $upd_id = (int)($_POST['upd_id'] ?? 0);
    if ($upd_id && !empty($_FILES['new_image']['name'])) {
        $ext     = strtolower(pathinfo($_FILES['new_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['png','jpg','jpeg','gif','webp','svg'];
        if (in_array($ext, $allowed)) {
            $filename = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['new_image']['name']));
            $dest     = __DIR__ . '/pics/' . $filename;
            if (!is_dir(__DIR__ . '/pics/')) mkdir(__DIR__ . '/pics/', 0755, true);
            if (move_uploaded_file($_FILES['new_image']['tmp_name'], $dest)) {
                // Check if image record exists for this article
                $check = $pdo->prepare("SELECT image_id FROM article WHERE id = :id");
                $check->execute(['id' => $upd_id]);
                $row = $check->fetch();
                if ($row['image_id']) {
                    $pdo->prepare("UPDATE image SET file=:f WHERE id=:i")->execute(['f'=>$filename,'i'=>$row['image_id']]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO image (file, alt) VALUES (:file, :alt)");
                    $art = $pdo->prepare("SELECT title FROM article WHERE id=:id")->execute(['id'=>$upd_id]);
                    $ins->execute(['file'=>$filename,'alt'=>$filename]);
                    $new_img_id = $pdo->lastInsertId();
                    $pdo->prepare("UPDATE article SET image_id=:img WHERE id=:id")->execute(['img'=>$new_img_id,'id'=>$upd_id]);
                }
                $msg = '✓ Image updated!';
            }
        }
    }
}

// ── Fetch categories for form ─────────────────────────────
$categories = $pdo->query("SELECT id, name FROM category ORDER BY id ASC")->fetchAll();

// ── Fetch articles ────────────────────────────────────────
$cat_map = [
    'social'       => 'Social Media',
    'media'        => 'Media Sharing',
    'ai'           => 'AI Tools',
    'forums'       => 'Discussion Forums',
    'professional' => 'Professional Networking',
    'video'        => 'Video Content',
];

$cat_filter = isset($_GET['cat']) && isset($cat_map[$_GET['cat']]) ? $cat_map[$_GET['cat']] : null;
$active_key = $_GET['cat'] ?? '';

if ($cat_filter) {
    $sql  = "SELECT a.id, a.title, a.summary, c.name AS category, i.file AS image_file, i.alt
             FROM article a JOIN category c ON a.category_id=c.id
             LEFT JOIN image i ON a.image_id=i.id
             WHERE a.published=1 AND c.name=:cat ORDER BY a.id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['cat' => $cat_filter]);
} else {
    $stmt = $pdo->query("SELECT a.id, a.title, a.summary, c.name AS category, i.file AS image_file, i.alt
                         FROM article a JOIN category c ON a.category_id=c.id
                         LEFT JOIN image i ON a.image_id=i.id
                         WHERE a.published=1 ORDER BY a.id ASC");
}
$articles = $stmt->fetchAll();

$hero_titles = [
    'social'       => ['title'=>'Social <em>Networking</em>',       'sub'=>'Platforms that connect billions of people worldwide.'],
    'media'        => ['title'=>'Media <em>Sharing</em>',           'sub'=>'Where photos, videos and creativity go viral.'],
    'ai'           => ['title'=>'<em>AI</em> Tools',                'sub'=>'The most powerful artificial intelligence assistants.'],
    'forums'       => ['title'=>'Discussion <em>Forums</em>',       'sub'=>'Communities built on conversation and shared interests.'],
    'professional' => ['title'=>'Professional <em>Networking</em>', 'sub'=>'Tools for career growth and business connections.'],
];
$hero = $hero_titles[$active_key] ?? ['title'=>'The <em>Social</em> Web','sub'=>'Explore the platforms shaping how billions of people connect, share, and communicate.'];

render_header($active_key);
?>

<div class="page-hero">
    <h1><?php echo $hero['title']; ?></h1>
    <p><?php echo $hero['sub']; ?></p>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msg_type === 'error' ? 'error' : 'success'; ?>" style="max-width:900px;margin:0 auto 28px;">
    <?php echo htmlspecialchars($msg); ?>
</div>
<?php endif; ?>

<!-- ══════════ ADMIN PANEL ══════════ -->
<?php if ($is_admin): ?>
<div class="admin-panel">
    <div class="admin-panel-header" onclick="toggleAdmin()">
        <span>⚙️ Admin Panel — Add / Manage Platforms</span>
        <span class="admin-toggle-icon" id="adminIcon">▼</span>
    </div>
    <div class="admin-panel-body" id="adminBody">

        <!-- Add new platform form -->
        <form method="POST" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="action" value="add">
            <h3 class="admin-form-title">➕ Add New Platform</h3>

            <div class="admin-form-grid">
                <div class="form-group">
                    <label>Platform Name *</label>
                    <input type="text" name="title" placeholder="e.g. LinkedIn" required>
                </div>
                <div class="form-group">
                    <label>Owner / Company *</label>
                    <input type="text" name="owner" placeholder="e.g. Microsoft">
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id">
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Logo Image</label>
                    <div class="file-upload-wrap">
                        <input type="file" name="image" id="imageUpload" accept="image/*" onchange="previewImage(this)">
                        <label for="imageUpload" class="file-upload-btn">📁 Choose Image</label>
                        <span class="file-name" id="fileName">No file chosen</span>
                    </div>
                    <img id="imagePreview" style="display:none;margin-top:10px;max-height:60px;border-radius:8px;">
                </div>
            </div>

            <div class="form-group">
                <label>Summary * <small style="color:var(--text-muted)">(shown on card — max 254 chars)</small></label>
                <input type="text" name="summary" placeholder="One-line description of the platform" maxlength="254" required>
            </div>
            <div class="form-group">
                <label>About / Content *</label>
                <textarea name="content" rows="3" placeholder="Full description of the platform..." required></textarea>
            </div>
            <div class="form-group">
                <label>History</label>
                <textarea name="history" rows="3" placeholder="History and background of the platform..."></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">➕ Add Platform</button>
            </div>
        </form>

        <!-- Manage existing platforms -->
        <div class="admin-divider">
            <span>Manage Existing Platforms</span>
        </div>

        <div class="admin-manage-list">
            <?php
            $all = $pdo->query("SELECT a.id, a.title, c.name AS category, i.file AS image_file
                                 FROM article a JOIN category c ON a.category_id=c.id
                                 LEFT JOIN image i ON a.image_id=i.id
                                 ORDER BY a.id ASC")->fetchAll();
            foreach ($all as $p):
            ?>
            <div class="admin-manage-row">
                <div class="admin-manage-info">
                    <?php if ($p['image_file'] && file_exists(__DIR__.'/pics/'.$p['image_file'])): ?>
                        <img src="pics/<?php echo htmlspecialchars($p['image_file']); ?>" class="admin-thumb">
                    <?php else: ?>
                        <div class="admin-thumb-placeholder">?</div>
                    <?php endif; ?>
                    <div>
                        <strong><?php echo htmlspecialchars($p['title']); ?></strong>
                        <span class="category-tag" style="margin-left:8px;font-size:0.65rem;"><?php echo htmlspecialchars($p['category']); ?></span>
                        <?php if (!$p['image_file'] || !file_exists(__DIR__.'/pics/'.$p['image_file'])): ?>
                            <div style="color:var(--danger);font-size:0.75rem;margin-top:3px;">⚠ Image missing</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="admin-manage-actions">
                    <!-- Replace image -->
                    <form method="POST" enctype="multipart/form-data" style="display:inline-flex;align-items:center;gap:8px;">
                        <input type="hidden" name="action" value="update_image">
                        <input type="hidden" name="upd_id" value="<?php echo $p['id']; ?>">
                        <label class="btn btn-ghost" style="cursor:pointer;font-size:0.78rem;padding:6px 12px;">
                            🖼 Replace Image
                            <input type="file" name="new_image" accept="image/*" style="display:none;" onchange="this.closest('form').submit()">
                        </label>
                    </form>
                    <!-- Delete -->
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete <?php echo addslashes($p['title']); ?>?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="del_id" value="<?php echo $p['id']; ?>">
                        <button type="submit" class="btn btn-danger" style="font-size:0.78rem;padding:6px 12px;">🗑 Delete</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div><!-- /admin-panel-body -->
</div>
<?php endif; ?>

<!-- ══════════ GALLERY ══════════ -->
<?php if (empty($articles)): ?>
    <div class="no-comments" style="max-width:500px;margin:40px auto;">No platforms found in this category yet.</div>
<?php else: ?>
<div class="gallery">
    <?php foreach ($articles as $row): ?>
        <a href="article.php?id=<?php echo $row['id']; ?>" class="card-link">
            <div class="card">
                <div class="img-wrap">
                    <?php if ($row['image_file'] && file_exists(__DIR__.'/pics/'.$row['image_file'])): ?>
                        <img src="pics/<?php echo htmlspecialchars($row['image_file']); ?>"
                             alt="<?php echo htmlspecialchars($row['alt'] ?? $row['title']); ?>">
                    <?php else: ?>
                        <div class="img-placeholder"><?php echo strtoupper(substr($row['title'],0,2)); ?></div>
                    <?php endif; ?>
                </div>
                <span class="category-tag"><?php echo htmlspecialchars($row['category']); ?></span>
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                <p><?php echo htmlspecialchars($row['summary']); ?></p>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<script>
function toggleAdmin() {
    const body = document.getElementById('adminBody');
    const icon = document.getElementById('adminIcon');
    const open = body.style.display !== 'none';
    body.style.display = open ? 'none' : 'block';
    icon.textContent = open ? '▶' : '▼';
}

function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const fileName = document.getElementById('fileName');
    if (input.files && input.files[0]) {
        fileName.textContent = input.files[0].name;
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php render_footer(); ?>