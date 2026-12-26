<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// =====================================================================
// SKRIP RESET PASSWORD ADMIN - SEKALI PAKAI
// GANTI kode rahasia di bawah menjadi string acak sebelum push ke GitHub.
// Hapus file ini dari server dan dari repo setelah selesai dipakai.
// =====================================================================
$SECRET = 'f20a9ebc2f7fc3f545fb8b7621206b16';

$given = $_GET['kode'] ?? $_POST['kode'] ?? '';
if (!is_string($given) || !hash_equals($SECRET, $given)) {
    http_response_code(404);
    exit('Not found');
}

$error = null;
$done = false;
$resetUser = 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'reset';

    if ($action === 'delete') {
        @unlink(__FILE__);
        if (file_exists(__FILE__)) {
            $error = 'Gagal menghapus file secara otomatis. Hapus manual lewat File Manager/FTP.';
        } else {
            http_response_code(200);
            exit('Skrip reset-admin.php sudah dihapus dari server.');
        }
    } else {
        $resetUser = trim((string) ($_POST['username'] ?? 'admin'));
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if ($resetUser === '') {
            $error = 'Username tidak boleh kosong.';
        } elseif (strlen($new) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } elseif ($new !== $confirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } else {
            try {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = db()->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
                $stmt->execute([$resetUser]);
                $row = $stmt->fetch();
                if ($row) {
                    db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
                        ->execute([$hash, $row['id']]);
                } else {
                    db()->prepare('INSERT INTO admins (username, password_hash, full_name) VALUES (?, ?, ?)')
                        ->execute([$resetUser, $hash, 'Administrator']);
                }
                $done = true;
            } catch (Throwable $e) {
                $error = 'Gagal menyimpan ke database: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Poppins, sans-serif; background: linear-gradient(135deg, #0a1628, #0d6e4f); min-height: 100vh; display: flex; align-items: center; }
        .reset-card { max-width: 440px; border-radius: 12px; }
        .btn-gold { background: #d4a017; color: #0a1628; font-weight: 600; border: none; }
        .btn-gold:hover { background: #e8b422; color: #0a1628; }
    </style>
</head>
<body>
<div class="container">
    <div class="card reset-card shadow-lg mx-auto">
        <div class="card-body p-4">
            <h1 class="h4 text-center mb-1">Reset Password Admin</h1>
            <p class="text-center text-muted small mb-4">API Nailul Muna</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($done): ?>
                <div class="alert alert-success">
                    Password untuk <strong><?= e($resetUser) ?></strong> berhasil diubah.
                    Silakan login di <code>admin/login.php</code>.
                </div>
                <div class="alert alert-warning small">
                    Demi keamanan, hapus skrip ini sekarang.
                </div>
                <form method="post">
                    <input type="hidden" name="kode" value="<?= e($given) ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-danger w-100">Hapus skrip reset ini dari server</button>
                </form>
            <?php else: ?>
                <form method="post">
                    <input type="hidden" name="kode" value="<?= e($given) ?>">
                    <input type="hidden" name="action" value="reset">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" value="<?= e($resetUser) ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="new_password" class="form-control" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ulangi Password Baru</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-gold w-100">Reset Password</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
