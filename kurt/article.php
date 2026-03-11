<?php
session_start();
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/layout.php';

// ── Auto-create missing tables ─────────────────────────────────────────────
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `comment` (
      `id`         int(11)  NOT NULL AUTO_INCREMENT,
      `article_id` int(11)  NOT NULL,
      `member_id`  int(11)  NOT NULL,
      `body`       text     NOT NULL,
      `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      FOREIGN KEY (`article_id`) REFERENCES `article`(`id`) ON DELETE CASCADE,
      FOREIGN KEY (`member_id`)  REFERENCES `member`(`id`)  ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `user_article` (
      `id`         int(11)      NOT NULL AUTO_INCREMENT,
      `article_id` int(11)      NOT NULL,
      `member_id`  int(11)      NOT NULL,
      `title`      varchar(255) NOT NULL,
      `body`       text         NOT NULL,
      `created_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      FOREIGN KEY (`article_id`) REFERENCES `article`(`id`) ON DELETE CASCADE,
      FOREIGN KEY (`member_id`)  REFERENCES `member`(`id`)  ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ── Fetch article ──────────────────────────────────────────────────────────
$sql = "SELECT a.*, i.file AS image_file
        FROM article AS a
        LEFT JOIN image AS i ON a.image_id = i.id
        WHERE a.id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $id]);
$article = $stmt->fetch();
if (!$article) { die("Article not found!"); }

// ── Handle user-contributed article submission ─────────────────────────────
$contrib_error = $contrib_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_contrib'])) {
    if (empty($_SESSION['user_id'])) {
        $contrib_error = 'You must be signed in to contribute.';
    } else {
        $ctitle = trim($_POST['contrib_title'] ?? '');
        $cbody  = trim($_POST['contrib_body']  ?? '');
        if (strlen($ctitle) < 3 || strlen($cbody) < 10) {
            $contrib_error = 'Please provide a title (3+ chars) and content (10+ chars).';
        } else {
            $ins = $pdo->prepare("INSERT INTO user_article (article_id, member_id, title, body, created_at) VALUES (:art,:mem,:title,:body,NOW())");
            $ins->execute(['art'=>$id,'mem'=>$_SESSION['user_id'],'title'=>$ctitle,'body'=>$cbody]);
            $contrib_success = 'Your contribution was posted!';
        }
    }
}

// ── Handle user-article deletion ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_contrib'])) {
    $cid = (int)($_POST['contrib_id'] ?? 0);
    if (!empty($_SESSION['user_id'])) {
        $pdo->prepare("DELETE FROM user_article WHERE id=:cid AND member_id=:mid")->execute(['cid'=>$cid,'mid'=>$_SESSION['user_id']]);
    }
}

// ── Handle comment submission ──────────────────────────────────────────────
$comment_error = $comment_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    if (empty($_SESSION['user_id'])) {
        $comment_error = 'You must be signed in to comment.';
    } else {
        $body = trim($_POST['body'] ?? '');
        if (strlen($body) < 2) {
            $comment_error = 'Comment is too short.';
        } else {
            $pdo->prepare("INSERT INTO comment (article_id,member_id,body,created_at) VALUES (:art,:mem,:body,NOW())")->execute(['art'=>$id,'mem'=>$_SESSION['user_id'],'body'=>$body]);
            $comment_success = 'Comment posted!';
        }
    }
}

// ── Handle comment deletion ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_comment'])) {
    $cid = (int)($_POST['comment_id'] ?? 0);
    if (!empty($_SESSION['user_id'])) {
        $pdo->prepare("DELETE FROM comment WHERE id=:cid AND member_id=:mid")->execute(['cid'=>$cid,'mid'=>$_SESSION['user_id']]);
    }
}

// ── Fetch user-contributed articles ───────────────────────────────────────
$ustmt = $pdo->prepare("SELECT ua.id,ua.title,ua.body,ua.created_at,m.forename,m.surname,m.id AS member_id FROM user_article ua JOIN member m ON ua.member_id=m.id WHERE ua.article_id=:art ORDER BY ua.created_at DESC");
$ustmt->execute(['art'=>$id]);
$user_articles = $ustmt->fetchAll();

// ── Fetch comments ─────────────────────────────────────────────────────────
$cstmt = $pdo->prepare("SELECT c.id,c.body,c.created_at,m.forename,m.surname,m.id AS member_id FROM comment c JOIN member m ON c.member_id=m.id WHERE c.article_id=:art ORDER BY c.created_at DESC");
$cstmt->execute(['art'=>$id]);
$comments = $cstmt->fetchAll();

$tab = in_array($_GET['tab'] ?? '', ['info','history','community','comments']) ? $_GET['tab'] : 'info';

render_header();
?>

<div class="article-wrap">

    <a href="index.php" class="back-btn">Back to Directory</a>

    <!-- ── HERO ── -->
    <div class="article-hero">
        <?php if ($article['image_file']): ?>
        <div class="article-hero-logo">
            <img src="pics/<?php echo htmlspecialchars($article['image_file']); ?>"
                 alt="<?php echo htmlspecialchars($article['title']); ?> logo">
        </div>
        <?php endif; ?>
        <div class="article-hero-text">
            <span class="category-tag" style="margin-bottom:10px;display:inline-block;">
                <?php echo htmlspecialchars($article['owner'] ?? 'Unknown Owner'); ?>
            </span>
            <h1><?php echo htmlspecialchars($article['title']); ?></h1>
            <p class="article-summary"><?php echo htmlspecialchars($article['summary']); ?></p>
            <div class="article-stats">
                <div class="stat-pill">
                    <span>💬</span>
                    <span><?php echo count($comments); ?> comment<?php echo count($comments)!==1?'s':''; ?></span>
                </div>
                <div class="stat-pill">
                    <span>✍️</span>
                    <span><?php echo count($user_articles); ?> contribution<?php echo count($user_articles)!==1?'s':''; ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- ── TABS ── -->
    <div class="tab-bar">
        <a href="?id=<?php echo $id; ?>&tab=info"      class="tab-btn <?php echo $tab==='info'?'active':''; ?>">📋 Information</a>
        <a href="?id=<?php echo $id; ?>&tab=history"   class="tab-btn <?php echo $tab==='history'?'active':''; ?>">📜 History</a>
        <a href="?id=<?php echo $id; ?>&tab=community" class="tab-btn <?php echo $tab==='community'?'active':''; ?>">
            ✍️ Community Articles<?php if(count($user_articles)): ?> <span class="tab-count"><?php echo count($user_articles); ?></span><?php endif; ?>
        </a>
        <a href="?id=<?php echo $id; ?>&tab=comments"  class="tab-btn <?php echo $tab==='comments'?'active':''; ?>">
            💬 Discussion<?php if(count($comments)): ?> <span class="tab-count"><?php echo count($comments); ?></span><?php endif; ?>
        </a>
    </div>

    <!-- ══════════ TAB: INFO ══════════ -->
    <?php if ($tab==='info'): ?>
    <div class="tab-content">
        <div class="info-grid">
            <div class="info-main">
                <div class="article-section">
                    <h2>About <?php echo htmlspecialchars($article['title']); ?></h2>
                    <p><?php echo nl2br(htmlspecialchars($article['content'])); ?></p>
                </div>
            </div>
            <aside class="info-sidebar">
                <div class="sidebar-card">
                    <h3>Quick Facts</h3>
                    <ul class="fact-list">
                        <li><span class="fact-label">Owner</span><span class="fact-value"><?php echo htmlspecialchars($article['owner']??'Unknown'); ?></span></li>
                        <li><span class="fact-label">Community Posts</span><span class="fact-value"><?php echo count($user_articles); ?></span></li>
                        <li><span class="fact-label">Discussions</span><span class="fact-value"><?php echo count($comments); ?></span></li>
                    </ul>
                </div>
                <div class="sidebar-card sidebar-cta">
                    <p>Know something about <?php echo htmlspecialchars($article['title']); ?>? Help the community!</p>
                    <a href="?id=<?php echo $id; ?>&tab=community" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:14px;">✍️ Write an Article</a>
                </div>
            </aside>
        </div>
    </div>

    <!-- ══════════ TAB: HISTORY ══════════ -->
    <?php elseif ($tab==='history'): ?>
    <div class="tab-content">
        <div class="info-grid">
            <div class="info-main">
                <div class="article-section">
                    <h2>History of <?php echo htmlspecialchars($article['title']); ?></h2>
                    <p class="history-text"><?php echo nl2br(htmlspecialchars($article['history']??'History details coming soon.')); ?></p>
                </div>
            </div>
            <aside class="info-sidebar">
                <div class="sidebar-card">
                    <h3>Key Years</h3>
                    <div class="timeline">
                        <?php
                        preg_match_all('/\b(1[0-9]{3}|20[0-9]{2})\b/', $article['history']??'', $years);
                        $unique_years = array_unique($years[0]); sort($unique_years);
                        if (!empty($unique_years)):
                            foreach ($unique_years as $yr): ?>
                            <div class="timeline-item">
                                <span class="timeline-year"><?php echo $yr; ?></span>
                                <span class="timeline-dot"></span>
                            </div>
                        <?php endforeach; else: ?>
                            <p style="color:var(--text-muted);font-size:0.85rem;">No dated events found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    <!-- ══════════ TAB: COMMUNITY ARTICLES ══════════ -->
    <?php elseif ($tab==='community'): ?>
    <div class="tab-content">

        <?php if ($contrib_success): ?><div class="alert alert-success">✓ <?php echo htmlspecialchars($contrib_success); ?></div><?php endif; ?>
        <?php if ($contrib_error):   ?><div class="alert alert-error">✕ <?php echo htmlspecialchars($contrib_error); ?></div><?php endif; ?>

        <?php if (!empty($_SESSION['user_id'])): ?>
        <div class="article-section contrib-form-section">
            <h2>Share Your Knowledge</h2>
            <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:20px;">
                Write an article, tip, or insight about <?php echo htmlspecialchars($article['title']); ?> to help the community.
            </p>
            <form method="POST">
                <div class="form-group">
                    <label>Article Title</label>
                    <input type="text" name="contrib_title" placeholder="e.g. How <?php echo htmlspecialchars($article['title']); ?>'s algorithm works...">
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="contrib_body" rows="6" placeholder="Share your information, history, or insights..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" name="add_contrib" class="btn btn-primary">✍️ Publish Article</button>
                </div>
            </form>
        </div>
        <?php else: ?>
        <div class="article-section" style="text-align:center;padding:40px;">
            <div style="font-size:3rem;margin-bottom:16px;">✍️</div>
            <h3 style="font-family:'Playfair Display',serif;font-size:1.4rem;margin-bottom:8px;">Contribute to the Community</h3>
            <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:24px;">Sign in to share articles and information about <?php echo htmlspecialchars($article['title']); ?>.</p>
            <a href="pages/login.php" class="btn btn-primary">Sign In</a>
            <a href="pages/register.php" class="btn btn-ghost" style="margin-left:8px;">Create Account</a>
        </div>
        <?php endif; ?>

        <?php if (empty($user_articles)): ?>
        <div class="no-comments" style="margin-top:24px;">No community articles yet — be the first to contribute!</div>
        <?php else: ?>
        <div class="contrib-list">
            <?php foreach ($user_articles as $ua): ?>
            <div class="contrib-card">
                <div class="contrib-header">
                    <div class="comment-avatar"><?php echo strtoupper(substr($ua['forename'],0,1).substr($ua['surname'],0,1)); ?></div>
                    <div class="contrib-meta">
                        <span class="comment-author"><?php echo htmlspecialchars($ua['forename'].' '.$ua['surname']); ?></span>
                        <span class="comment-time"><?php echo date('M j, Y · g:i a', strtotime($ua['created_at'])); ?></span>
                    </div>
                    <?php if (!empty($_SESSION['user_id']) && $_SESSION['user_id'] == $ua['member_id']): ?>
                    <form method="POST" style="margin:0 0 0 auto;">
                        <input type="hidden" name="contrib_id" value="<?php echo $ua['id']; ?>">
                        <button type="submit" name="delete_contrib" class="comment-delete" onclick="return confirm('Delete your article?')">✕ Delete</button>
                    </form>
                    <?php endif; ?>
                </div>
                <h4 class="contrib-title"><?php echo htmlspecialchars($ua['title']); ?></h4>
                <div class="contrib-body"><?php echo nl2br(htmlspecialchars($ua['body'])); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ══════════ TAB: DISCUSSION ══════════ -->
    <?php elseif ($tab==='comments'): ?>
    <div class="tab-content">

        <?php if ($comment_success): ?><div class="alert alert-success">✓ <?php echo htmlspecialchars($comment_success); ?></div><?php endif; ?>
        <?php if ($comment_error):   ?><div class="alert alert-error">✕ <?php echo htmlspecialchars($comment_error); ?></div><?php endif; ?>

        <?php if (!empty($_SESSION['user_id'])): ?>
        <div class="article-section" style="margin-bottom:24px;">
            <h2>Join the Discussion</h2>
            <form method="POST">
                <div class="form-group" style="margin-bottom:12px;">
                    <textarea name="body" rows="3" placeholder="Share a thought, fact, or question about <?php echo htmlspecialchars($article['title']); ?>..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" name="add_comment" class="btn btn-primary">💬 Post Comment</button>
                </div>
            </form>
        </div>
        <?php else: ?>
        <div class="article-section" style="text-align:center;padding:32px;margin-bottom:24px;">
            <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:16px;">Sign in to join the discussion</p>
            <a href="pages/login.php" class="btn btn-primary">Sign In</a>
            <a href="pages/register.php" class="btn btn-ghost" style="margin-left:8px;">Create Account</a>
        </div>
        <?php endif; ?>

        <?php if (empty($comments)): ?>
        <div class="no-comments">No comments yet. Start the conversation!</div>
        <?php else: ?>
        <ul class="comment-list">
            <?php foreach ($comments as $c): ?>
            <li class="comment-item">
                <div class="comment-meta">
                    <div class="comment-avatar"><?php echo strtoupper(substr($c['forename'],0,1).substr($c['surname'],0,1)); ?></div>
                    <span class="comment-author"><?php echo htmlspecialchars($c['forename'].' '.$c['surname']); ?></span>
                    <span class="comment-time"><?php echo date('M j, Y · g:i a', strtotime($c['created_at'])); ?></span>
                    <?php if (!empty($_SESSION['user_id']) && $_SESSION['user_id'] == $c['member_id']): ?>
                    <form method="POST" style="display:inline;margin:0;">
                        <input type="hidden" name="comment_id" value="<?php echo $c['id']; ?>">
                        <button type="submit" name="delete_comment" class="comment-delete" onclick="return confirm('Delete this comment?')">✕</button>
                    </form>
                    <?php endif; ?>
                </div>
                <div class="comment-body"><?php echo nl2br(htmlspecialchars($c['body'])); ?></div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<?php render_footer(); ?>