<?php defined('BASEPATH') OR exit('No direct script access allowed');
$home = rtrim((string) config_item('base_url'), '/') . '/';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= (int) $code ?> | Expense Tracker</title>
<style>
    body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f6fb;color:#0f172a;
         font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
    .box{background:#fff;border:1px solid #e8ebf5;border-radius:16px;padding:2.5rem 2rem;max-width:480px;width:calc(100% - 2rem);
         text-align:center;box-shadow:0 10px 30px rgba(15,23,42,.08)}
    .code{font-size:4rem;font-weight:800;color:#4f46e5;line-height:1}
    h1{font-size:1.35rem;margin:.75rem 0 .5rem}
    .text{color:#64748b;line-height:1.5}
    .text p{margin:.25rem 0}
    pre{text-align:left;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.75rem;font-size:.8rem;overflow:auto}
    a.btn{display:inline-block;margin-top:1.25rem;background:#4f46e5;color:#fff;text-decoration:none;padding:.6rem 1.25rem;border-radius:10px;font-weight:600}
</style>
</head>
<body>
<main class="box">
    <div class="code"><?= (int) $code ?></div>
    <h1><?= $title ?></h1>
    <div class="text"><?= $text ?></div>
    <?php if (!empty($detail)): ?><pre><?= $detail ?></pre><?php endif; ?>
    <a class="btn" href="<?= htmlspecialchars($home, ENT_QUOTES) ?>">Back to dashboard</a>
</main>
</body>
</html>