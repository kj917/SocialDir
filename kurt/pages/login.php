<?php
session_start();
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/layout.php';

// Already logged in?
if (!empty($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT id, forename, surname, password_hash FROM member WHERE username = :u LIMIT 1");
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $username;
            $_SESSION['fullname'] = $user['forename'] . ' ' . $user['surname'];
            header('Location: ../index.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

render_header();
?>

<div class="auth-wrap">
    <div class="auth-card">
        <h2>Welcome back</h2>
        <p class="subtitle">Sign in to join discussions and leave comments.</p>

        <?php if ($error): ?>
            <div class="alert alert-error">✕ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="your_username"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" autocomplete="username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" autocomplete="current-password">
            </div>
            <div class="form-actions" style="margin-top:8px;">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Sign In</button>
            </div>
        </form>

        <div class="divider"></div>
        <p style="text-align:center;font-size:0.85rem;color:var(--text-muted);">
            No account? <a href="register.php" style="color:var(--accent);text-decoration:none;font-weight:600;">Register here</a>
        </p>
    </div>
</div>

<?php render_footer(); ?>