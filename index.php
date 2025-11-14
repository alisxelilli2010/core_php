<?php
$dbfile = __DIR__ . '/db.txt';
if (!file_exists($dbfile)) {
    file_put_contents($dbfile, "");
}

function read_users($dbfile)
{
    $users = [];
    $fp = fopen($dbfile, 'r');
    if ($fp) {
        while (($line = fgets($fp)) !== false) {
            $line = trim($line);
            if ($line === '') continue;
            $obj = json_decode($line, true);
            if ($obj) $users[] = $obj;
        }
        fclose($fp);
    }
    return $users;
}

function find_user_by_email($email, $users)
{
    foreach ($users as $u) {
        if (isset($u['email']) && strtolower($u['email']) === strtolower($email)) return $u;
    }
    return null;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'register') {
        $ad = trim($_POST['ad'] ?? '');
        $soyad = trim($_POST['soyad'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($ad === '' || $soyad === '' || $email === '' || $password === '') {
            $message = 'Bütün xanaları doldurun.';
        } else {
            $users = read_users($dbfile);
            if (find_user_by_email($email, $users)) {
                $message = 'Bu email ilə artıq istifadəçi mövcuddur.';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $user = ['ad' => $ad, 'soyad' => $soyad, 'email' => $email, 'password' => $password_hash];
                $fp = fopen($dbfile, 'a');
                if ($fp) {
                    fwrite($fp, json_encode($user, JSON_UNESCAPED_UNICODE) . "\n");
                    fclose($fp);
                    setcookie('user_email', $email, time() + 86400, '/');
                    header('Location: ?page=dashboard');
                    exit;
                } else {
                    $message = 'db.txt faylı aça bilmədim.';
                }
            }
        }
    } elseif ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($email === '' || $password === '') {
            $message = 'Email və password daxil edin.';
        } else {
            $users = read_users($dbfile);
            $u = find_user_by_email($email, $users);
            if (!$u) {
                $message = 'Belə istifadəçi tapılmadı.';
            } else {
                if (isset($u['password']) && password_verify($password, $u['password'])) {
                    setcookie('user_email', $email, time() + 86400, '/');
                    header('Location: ?page=dashboard');
                    exit;
                } else {
                    $message = 'Yanlış password.';
                }
            }
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    setcookie('user_email', '', time() - 3600, '/');
    header('Location: ./');
    exit;
}

$current_user = null;
if (!empty($_COOKIE['user_email'])) {
    $users = read_users($dbfile);
    $current_user = find_user_by_email($_COOKIE['user_email'], $users);
}

$page = $_GET['page'] ?? 'home';

?>

<!doctype html>
<html lang="az">
<head>
    <meta charset="utf-8">
    <title>Qeydiyyat</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="nav">
    <a href="index.php">Ana</a> |
    <a href="?page=register">Qeydiyyat</a> |
    <a href="?page=login">Login</a> |
    <a href="?page=dashboard">Dashboard</a>
    <?php if ($current_user): ?> | <a href="?action=logout">Çıxış</a><?php endif; ?>
</div>

<?php if ($message): ?>
    <div class="card" style="background:#fee; border-color:#f99;">
        <strong><?php echo htmlspecialchars($message); ?></strong></div>
<?php endif; ?>

<?php if ($page === 'register'): ?>
    <div class="card">
        <h2>Qeydiyyat</h2>
        <form method="post">
            <input type="hidden" name="action" value="register">
            <label for="name">Ad</label>
            <input type="text" id="name" name="ad">
            <label for="lastname">Soyad</label>
            <input type="text" id="lastname" name="soyad">
            <label for="email">Email</label>
            <input type="email" id="email" name="email">
            <label for="password">Password</label>
            <input type="password" id="password" name="password">
            <div style="margin-top:10px; cursor: pointer">
                <button type="submit">Qeydiyyatdan keç</button>
            </div>
        </form>
    </div>
<?php elseif ($page === 'login'): ?>
    <div class="card">
        <h2>Login</h2>
        <form method="post">
            <input type="hidden" name="action" value="login">
            <label>Email</label>
            <input type="email" name="email">
            <label>Password</label>
            <input type="password" name="password">
            <div style="margin-top:10px;">
                <button type="submit">Daxil ol</button>
            </div>
        </form>
    </div>
<?php elseif ($page === 'dashboard'): ?>
    <div class="card">
        <h2>Dashboard</h2>
        <?php if ($current_user): ?>
            <p>Hörmətli
                <strong><?php echo htmlspecialchars($current_user['ad'] . ' ' . $current_user['soyad']); ?></strong>,
                xoş gəlmisiniz.</p>
            <p class="small">Email: <?php echo htmlspecialchars($current_user['email']); ?></p>
        <?php else: ?>
            <p>Giriş etməmisiniz. <a href="?page=login">Daxil olun</a> və ya <a href="?page=register">qeydiyyatdan
                    keçin</a>.</p>
        <?php endif; ?>
        <p>İstifadəçiləri görmək üçün <a href="db.txt">db faylına</a> daxil olun.</p>
    </div>
<?php else: ?>
    <div class="card">
        <h2>Ana Səhifə</h2>
        <?php if ($current_user): ?>
            <p>Aktiv istifadəçi:
                <strong><?php echo htmlspecialchars($current_user['ad'] . ' ' . $current_user['soyad']); ?></strong></p>
        <?php else: ?>
            <p>Heç bir istifadəçi aktiv deyil.</p>
        <?php endif; ?>
        <p class="small">İstifadəçiləri görmək üçün dashboarda keçin.</p>
    </div>
<?php endif; ?>


</body>
</html>
