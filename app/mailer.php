<?php
declare(strict_types=1);

function send_inquiry_notification(array $inquiry): bool
{
    $host = env('SMTP_HOST');
    $username = env('SMTP_USERNAME');
    $password = env('SMTP_PASSWORD');

    if ($host === '' || $username === '' || $password === '') {
        return false;
    }

    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        return false;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Port = (int) env('SMTP_PORT', '587');
        $mail->Timeout = 10;
        $encryption = strtolower(env('SMTP_ENCRYPTION', 'tls'));
        if ($encryption === 'ssl' || $encryption === 'smtps') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'none') {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        } else {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(env('MAIL_FROM_ADDRESS', $username), env('MAIL_FROM_NAME', 'Growmarr Media Website'));
        $mail->addAddress(env('MAIL_TO_ADDRESS', $username), 'Growmarr Media');
        $mail->addReplyTo($inquiry['email'], $inquiry['name']);
        $mail->isHTML(true);
        $mail->Subject = 'New website inquiry for Growmarr Media';
        $mail->Body = '<h2>New Growmarr Media inquiry</h2>'
            . '<p><strong>Name:</strong> ' . h($inquiry['name']) . '</p>'
            . '<p><strong>Email:</strong> ' . h($inquiry['email']) . '</p>'
            . '<p><strong>Phone:</strong> ' . h($inquiry['phone'] ?: 'Not provided') . '</p>'
            . '<p><strong>Business:</strong> ' . h($inquiry['business_name'] ?: 'Not provided') . '</p>'
            . '<p><strong>Interested in:</strong> ' . h($inquiry['service_interested'] ?: 'Not specified') . '</p>'
            . '<p><strong>Budget:</strong> ' . h($inquiry['budget'] ?: 'Not specified') . '</p>'
            . '<p><strong>Message:</strong><br>' . nl2br(h($inquiry['message'])) . '</p>';
        $mail->AltBody = "New inquiry from {$inquiry['name']} ({$inquiry['email']})\n\n{$inquiry['message']}";
        $mail->send();
        return true;
    } catch (Throwable $exception) {
        $detail = isset($mail) && $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $exception->getMessage();
        error_log('Growmarr SMTP delivery failed (' . get_class($exception) . ': ' . $detail . ').');
        return false;
    }
}
