<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html>
<body style="margin:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#0f172a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">
<table role="presentation" width="480" cellpadding="0" cellspacing="0" style="max-width:480px;width:100%;background:#ffffff;border-radius:12px">
<tr><td style="padding:32px">
    <div style="font-weight:700;color:#4f46e5;margin-bottom:16px">Expense Tracker</div>
    <h1 style="font-size:20px;margin:0 0 16px"><?= html_escape($heading) ?></h1>
    <?php foreach ($lines as $line): ?>
        <p style="line-height:1.5;margin:0 0 12px"><?= html_escape($line) ?></p>
    <?php endforeach; ?>
    <?php if ($url): ?>
        <p style="margin:24px 0">
            <a href="<?= html_escape($url) ?>" style="background:#4f46e5;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:700;display:inline-block"><?= html_escape($button) ?></a>
        </p>
        <p style="font-size:12px;color:#64748b;word-break:break-all">Or paste this link into your browser:<br><?= html_escape($url) ?></p>
    <?php endif; ?>
    <?php if ($note): ?>
        <p style="font-size:13px;color:#64748b;margin-top:20px"><?= html_escape($note) ?></p>
    <?php endif; ?>
</td></tr></table>
</td></tr></table>
</body>
</html>