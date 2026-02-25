<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/review-storage.php';
require_once __DIR__ . '/contact-storage.php';

function admin_esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$adminUser = getenv('ADMIN_USERNAME') ?: 'admin';
$adminPass = getenv('ADMIN_PASSWORD') ?: 'Admin@12345';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: admin.php');
    exit;
}

$error = '';
if (($_POST['action'] ?? '') === 'login') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (hash_equals($adminUser, $username) && hash_equals($adminPass, $password)) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    }

    $error = 'نام کاربری یا رمز عبور نادرست است.';
}

$isLoggedIn = (bool)($_SESSION['admin_logged_in'] ?? false);

if ($isLoggedIn && ($_POST['action'] ?? '') === 'moderate_review') {
    $id = trim((string)($_POST['id'] ?? ''));
    $decision = trim((string)($_POST['decision'] ?? ''));
    if ($id !== '' && in_array($decision, ['approved', 'rejected'], true)) {
        $reviews = load_reviews();
        foreach ($reviews as &$review) {
            if (($review['id'] ?? '') === $id) {
                $review['status'] = $decision;
                $review['moderated_at'] = gmdate('c');
                break;
            }
        }
        unset($review);
        save_reviews($reviews);
    }

    header('Location: admin.php#reviews');
    exit;
}

if (!$isLoggedIn):
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود پنل مدیریت | Ehsanstone</title>
    <style>
        body{font-family:Vazirmatn,Tahoma,sans-serif;background:#0f1115;color:#e7e7e7;display:grid;place-items:center;min-height:100vh;margin:0;padding:16px}
        .box{width:100%;max-width:420px;background:#171a22;border:1px solid #2a3140;border-radius:14px;padding:24px}
        h1{font-size:1.2rem;margin:0 0 16px}
        .input{width:100%;padding:12px;border-radius:10px;border:1px solid #364055;background:#10131a;color:#fff;margin-top:10px}
        .btn{width:100%;margin-top:16px;padding:12px;background:#0089a7;color:#fff;border:0;border-radius:10px;font-weight:700;cursor:pointer}
        .help{margin-top:14px;color:#a6b1c4;font-size:.9rem}
        .err{background:#472627;color:#ffb6b6;padding:10px;border-radius:8px;margin-bottom:8px}
    </style>
</head>
<body>
    <form class="box" method="post" action="admin.php">
        <h1>ورود به پنل مدیریت</h1>
        <?php if ($error !== ''): ?><div class="err"><?= admin_esc($error) ?></div><?php endif; ?>
        <input type="hidden" name="action" value="login">
        <label>نام کاربری</label>
        <input class="input" name="username" required>
        <label>رمز عبور</label>
        <input class="input" name="password" type="password" required>
        <button class="btn" type="submit">ورود</button>
        <div class="help">آدرس پنل: <code>/admin.php</code></div>
    </form>
</body>
</html>
<?php
exit;
endif;

$messages = load_contact_messages();
$reviews = load_reviews();
$pendingReviews = array_values(array_filter($reviews, static fn(array $review): bool => ($review['status'] ?? '') === 'pending'));
$approvedReviews = array_values(array_filter($reviews, static fn(array $review): bool => ($review['status'] ?? '') === 'approved'));
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>پنل مدیریت | Ehsanstone</title>
    <style>
        body{font-family:Vazirmatn,Tahoma,sans-serif;background:#0b0d12;color:#ecf1fa;margin:0}
        .top{padding:14px 18px;display:flex;justify-content:space-between;align-items:center;background:#111522;border-bottom:1px solid #283349;position:sticky;top:0;z-index:5}
        .top a{color:#9ad8ff;text-decoration:none}
        .wrap{max-width:1100px;margin:20px auto;padding:0 16px}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .card{background:#141a26;border:1px solid #2b3750;border-radius:12px;padding:14px}
        .card h2{margin:0 0 10px;font-size:1.1rem;color:#9ad8ff}
        .item{border:1px solid #2b3750;border-radius:10px;padding:10px;margin-bottom:10px;background:#0f131d}
        .meta{font-size:.85rem;color:#a8b7d1;margin-bottom:8px;display:flex;flex-wrap:wrap;gap:12px}
        .msg{white-space:pre-wrap;line-height:1.9}
        .actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
        .btn{border:0;border-radius:8px;padding:8px 12px;cursor:pointer;font-weight:700}
        .ok{background:#0f8f52;color:#fff}
        .no{background:#a33b3b;color:#fff}
        .pill{display:inline-block;padding:3px 8px;border-radius:999px;font-size:.8rem;background:#25324a;color:#c9dcff}
        @media (max-width: 900px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <div class="top">
        <strong>پنل مدیریت Ehsanstone</strong>
        <a href="admin.php?logout=1">خروج</a>
    </div>

    <div class="wrap">
        <div class="grid">
            <section class="card" id="messages">
                <h2>پیام‌های تماس با ما (<?= count($messages) ?>)</h2>
                <?php if ($messages === []): ?>
                    <p>هنوز پیامی ثبت نشده است.</p>
                <?php else: foreach ($messages as $message): ?>
                    <article class="item">
                        <div class="meta">
                            <span><strong>نام:</strong> <?= admin_esc((string)($message['name'] ?? '')) ?></span>
                            <span><strong>ایمیل:</strong> <?= admin_esc((string)($message['email'] ?? '')) ?></span>
                            <span><strong>تلفن:</strong> <?= admin_esc((string)($message['phone'] ?? '-')) ?></span>
                            <span><strong>تاریخ:</strong> <?= admin_esc((string)($message['created_at'] ?? '')) ?></span>
                        </div>
                        <div class="msg"><?= admin_esc((string)($message['message'] ?? '')) ?></div>
                    </article>
                <?php endforeach; endif; ?>
            </section>

            <section class="card" id="reviews">
                <h2>نظرات در انتظار تایید (<?= count($pendingReviews) ?>)</h2>
                <?php if ($pendingReviews === []): ?>
                    <p>نظری در انتظار تایید نیست.</p>
                <?php else: foreach ($pendingReviews as $review): ?>
                    <article class="item">
                        <div class="meta">
                            <span><strong><?= admin_esc((string)($review['name'] ?? '')) ?></strong></span>
                            <span class="pill">امتیاز: <?= admin_esc((string)($review['rating'] ?? '')) ?>/5</span>
                            <span><?= admin_esc((string)($review['created_at'] ?? '')) ?></span>
                        </div>
                        <div class="msg"><?= admin_esc((string)($review['message'] ?? '')) ?></div>
                        <form class="actions" method="post" action="admin.php#reviews">
                            <input type="hidden" name="action" value="moderate_review">
                            <input type="hidden" name="id" value="<?= admin_esc((string)($review['id'] ?? '')) ?>">
                            <button class="btn ok" type="submit" name="decision" value="approved">تایید</button>
                            <button class="btn no" type="submit" name="decision" value="rejected">رد</button>
                        </form>
                    </article>
                <?php endforeach; endif; ?>

                <h2 style="margin-top:18px">نظرات تاییدشده (<?= count($approvedReviews) ?>)</h2>
                <?php if ($approvedReviews === []): ?>
                    <p>نظری تایید نشده است.</p>
                <?php else: foreach (array_slice($approvedReviews, 0, 8) as $review): ?>
                    <article class="item">
                        <div class="meta">
                            <span><strong><?= admin_esc((string)($review['name'] ?? '')) ?></strong></span>
                            <span class="pill">امتیاز: <?= admin_esc((string)($review['rating'] ?? '')) ?>/5</span>
                        </div>
                        <div class="msg"><?= admin_esc((string)($review['message'] ?? '')) ?></div>
                    </article>
                <?php endforeach; endif; ?>
            </section>
        </div>
    </div>
</body>
</html>
