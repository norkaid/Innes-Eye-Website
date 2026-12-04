<?php /** HTML email. Data: $message (App\Services\MailMessage). */ use App\Services\MailMessage; ?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($message->subject) ?></title></head>
<body style="margin:0;padding:0;background:#e8eef3;font-family:Arial,Helvetica,sans-serif;color:#123047;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e8eef3;padding:24px 0;">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr><td style="background:#123047;color:#ffffff;padding:20px 28px;font-size:18px;font-weight:bold;"><?= e(settings()->get('business_name')) ?></td></tr>
            <tr><td style="padding:28px;font-size:15px;line-height:24px;">
                <?php if ($message->greeting): ?><h1 style="margin:0 0 16px;font-size:20px;line-height:28px;"><?= e($message->greeting) ?></h1><?php endif ?>
                <?php foreach ($message->blocks as $b): ?>
                    <?php if ($b['type'] === 'action'): ?>
                        <p style="margin:24px 0;"><a href="<?= e($b['url']) ?>" style="display:inline-block;background:#168c8c;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:8px;"><?= e($b['text']) ?></a></p>
                    <?php else: ?>
                        <p style="margin:0 0 14px;"><?= MailMessage::format($b['text']) ?></p>
                    <?php endif ?>
                <?php endforeach ?>
                <p style="margin:24px 0 0;"><?= nl2br(e($message->salutation ?? "Regards,\n".settings()->get('business_name'))) ?></p>
            </td></tr>
            <tr><td style="padding:16px 28px;background:#f4ebdd;font-size:12px;line-height:18px;color:#52616b;">This message was sent by <?= e(settings()->get('business_name')) ?>, Ghana. It does not contain medical advice.</td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
