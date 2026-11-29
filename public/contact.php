<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/mailer.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'message' => 'Use the contact form to send a message.']);
}

try {
    verify_csrf($_POST['csrf_token'] ?? null);

    // Honeypot: real visitors never see or fill this field; bots usually do.
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        respond(200, ['ok' => true, 'message' => 'Thanks — your note is safely with us. We’ll be in touch soon.']);
    }
    if (!rate_limit_hit('contact-form', 5, 3600)) {
        respond(429, ['ok' => false, 'message' => 'You have sent several messages recently. Please try again later or reach us on WhatsApp.']);
    }

    $name = safe_text((string) ($_POST['name'] ?? ''), 120);
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $business = trim((string) ($_POST['business_name'] ?? ''));
    $service = trim((string) ($_POST['service_interested'] ?? ''));
    $budget = trim((string) ($_POST['budget'] ?? ''));
    $message = safe_text((string) ($_POST['message'] ?? ''), 5000);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        respond(422, ['ok' => false, 'message' => 'Please check the form and enter a valid email address.', 'field' => 'email']);
    }
    if (strlen($phone) > 40 || strlen($business) > 160 || strlen($service) > 120 || strlen($budget) > 80) {
        respond(422, ['ok' => false, 'message' => 'One or more fields are longer than allowed.']);
    }

    $inquiry = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'business_name' => $business,
        'service_interested' => $service,
        'budget' => $budget,
        'message' => $message,
    ];

    $statement = db()->prepare(
        'INSERT INTO inquiries (name, email, phone, business_name, service_interested, budget, message)
         VALUES (:name, :email, :phone, :business_name, :service_interested, :budget, :message)'
    );
    $statement->execute($inquiry);

    if (send_inquiry_notification($inquiry) || is_production()) {
        // In production the visitor gets the same message either way; a failed
        // email alert is logged and the inquiry is still in the dashboard.
        respond(200, ['ok' => true, 'message' => 'Thanks — your note is safely with us. We’ll be in touch soon.']);
    }

    respond(200, [
        'ok' => true,
        'email_unavailable' => true,
        'message' => 'Your inquiry has been saved. Email alerts are not available yet, so please also WhatsApp us if your request is time-sensitive.',
    ]);
} catch (RuntimeException $exception) {
    respond(422, ['ok' => false, 'message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('Growmarr inquiry could not be processed (' . get_class($exception) . ').');
    respond(503, ['ok' => false, 'message' => 'We could not save your note right now. Please try WhatsApp or email us directly.']);
}
