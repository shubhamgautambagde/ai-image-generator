<?php
/**
 * Temporary web setup wizard. Delete/lock this file and install/.lock after success.
 * Served only while config/env.php does not exist and install/.lock is absent.
 */
require dirname(__DIR__) . '/install/Installer.php';

if (Installer::isLocked()) {
    http_response_code(403);
    echo '<h1>Installer locked</h1><p>The setup wizard has been locked. Remove <code>install/.lock</code> only for an intentional reinstall after backing up the database.</p><p><a href="/">Back to site</a></p>';
    exit;
}

session_start();
$token = $_SESSION['install_token'] ?? bin2hex(random_bytes(16));
$_SESSION['install_token'] = $token;
$errors = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, $_POST['token'] ?? '')) {
        $errors[] = 'Form session expired; please submit again.';
    } else {
        $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
        $dbPort = (int)($_POST['db_port'] ?? 3306);
        $dbName = trim($_POST['db_name'] ?? '');
        $dbUser = trim($_POST['db_user'] ?? '');
        $dbPass = (string)($_POST['db_pass'] ?? '');
        $adminEmail = trim($_POST['admin_email'] ?? '');
        $adminPass = (string)($_POST['admin_password'] ?? '');
        $adminName = trim($_POST['admin_name'] ?? 'Administrator');
        $appUrl = trim($_POST['app_url'] ?? 'http://localhost:8000');

        if ($dbName === '' || $dbUser === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 10) {
            $errors[] = 'Provide database name/user, a valid admin email and a password of at least 10 characters.';
        }
        if (!$errors) {
            try {
                $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
                Installer::writeEnv([
                    'app_url' => $appUrl,
                    'db_dsn' => $dsn,
                    'db_user' => $dbUser,
                    'db_pass' => $dbPass,
                ]);
                $pdo = Installer::connect($dsn, $dbUser, $dbPass);
                Installer::importSchema($pdo);
                Installer::seedReference($pdo);
                Installer::createAdmin($pdo, $adminEmail, $adminPass, $adminName);
                Installer::lock();
                $done = true;
            } catch (Throwable $e) {
                $errors[] = 'Installation failed: ' . $e->getMessage();
                @unlink(dirname(__DIR__) . '/config/env.php');
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup wizard — PixelForge</title>
    <style>
        body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:2rem}
        .card{max-width:640px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.5rem;box-shadow:0 8px 24px rgba(15,23,42,.06)}
        label{display:block;font-weight:600;font-size:.9rem;margin:.7rem 0 .25rem}
        input{width:100%;padding:.55rem .7rem;border:1px solid #e2e8f0;border-radius:8px;font:inherit}
        button{margin-top:1rem;background:#4f46e5;color:#fff;border:0;border-radius:8px;padding:.6rem 1.1rem;font-weight:600;cursor:pointer}
        .ok{color:#15803d}.bad{color:#b91c1c}
        table{width:100%;font-size:.9rem;border-collapse:collapse}td,th{padding:.35rem .5rem;border-bottom:1px solid #e2e8f0;text-align:left}
        .flash{padding:.7rem 1rem;border-radius:8px;margin:.6rem 0}.flash-err{background:#fee2e2;color:#b91c1c}
    </style>
</head>
<body>
<div class="card">
    <h1>PixelForge setup wizard</h1>
    <?php if ($done): ?>
        <div class="flash" style="background:#dcfce7;color:#15803d">Installation complete. <strong>Delete or keep locked:</strong> <code>public/install.php</code> and <code>install/</code>. <a href="/">Open the site</a>.</div>
    <?php else: ?>
        <h2>Requirements</h2>
        <table>
            <?php foreach (Installer::check() as $c): ?>
                <tr><td><?= htmlspecialchars($c['label']) ?></td>
                    <td class="<?= $c['ok'] ? 'ok' : 'bad' ?>"><?= $c['ok'] ? 'OK' : 'FAIL' ?></td>
                    <td class="bad"><?= htmlspecialchars($c['detail']) ?></td></tr>
            <?php endforeach; ?>
        </table>
        <?php foreach ($errors as $err): ?><div class="flash flash-err"><?= htmlspecialchars($err) ?></div><?php endforeach; ?>
        <form method="post">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <h2>Database</h2>
            <label>Host</label><input name="db_host" value="127.0.0.1">
            <label>Port</label><input name="db_port" value="3306">
            <label>Database name</label><input name="db_name" required>
            <label>Database user</label><input name="db_user" required>
            <label>Database password</label><input name="db_pass" type="password" autocomplete="off">
            <h2>Administrator</h2>
            <label>Email</label><input name="admin_email" type="email" required>
            <label>Name</label><input name="admin_name" value="Administrator">
            <label>Password (min 10 characters)</label><input name="admin_password" type="password" required minlength="10">
            <label>Public site URL</label><input name="app_url" value="http://localhost:8000">
            <button type="submit">Install database and create admin</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
