<?php
session_start();
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/layout.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $forename = trim($_POST['forename'] ?? '');
    $surname  = trim($_POST['surname']  ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (!$forename || !$surname || !$username || !$password) {
        $error = 'All fields are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check username taken
        $chk = $pdo->prepare("SELECT id FROM member WHERE username = :u LIMIT 1");
        $chk->execute(['u' => $username]);
        if ($chk->fetch()) {
            $error = 'That username is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare(
                "INSERT INTO member (forename, surname, username, password_hash)
                 VALUES (:f, :s, :u, :h)"
            );
            $ins->execute(['f'=>$forename,'s'=>$surname,'u'=>$username,'h'=>$hash]);
            $success = 'Account created! <a href="login.php" style="color:var(--accent)">Sign in now →</a>';
        }
    }
}

render_header();
?>

<div class="auth-wrap">
    <div class="auth-card">
        <h2>Create account</h2>
        <p class="subtitle">Join the community and start commenting on your favourite platforms.</p>

        <?php if ($error): ?>
            <div class="alert alert-error">✕ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">✓ <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="forename" placeholder="Jane"
                           value="<?php echo htmlspecialchars($_POST['forename'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="surname" placeholder="Doe"
                           value="<?php echo htmlspecialchars($_POST['surname'] ?? ''); ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="jane_doe"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Min. 6 characters">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm" placeholder="Repeat password">
                </div>
            </div>
            <div class="form-actions" style="margin-top:8px;">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Create Account</button>
            </div>
        </form>
        <?php endif; ?>

        <div class="divider"></div>
        <p style="text-align:center;font-size:0.85rem;color:var(--text-muted);">
            Already have an account? <a href="login.php" style="color:var(--accent);text-decoration:none;font-weight:600;">Sign in</a>
        </p>
    </div>
</div>

<?php render_footer(); ?>