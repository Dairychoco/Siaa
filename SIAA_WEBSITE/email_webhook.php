<?php
// email_webhook.php
include 'db.php';

// Grab the sender's email address sent by the email parsing webhook
$senderEmail = $_POST['email'] ?? '';
$emailSubject = $_POST['subject'] ?? '';

if (!empty($senderEmail)) {
    $to = $senderEmail;
    $subject = "Re: " . ($emailSubject ? $emailSubject : "Inquiry Received");
    $message = "Hi, how can we help you?";
    
    // Always set content-type when sending HTML/Text emails
    $headers = "From: R88Trading@gmail.com\r\n" .
               "Reply-To: " . $senderEmail . "\r\n" .
               "X-Mailer: PHP/" . phpversion();

    // Send the automated email reply
    mail($to, $subject, $message, $headers);
}

// Respond to the webhook provider with a 200 OK status
http_response_code(200);
echo "Email processed successfully.";
?>