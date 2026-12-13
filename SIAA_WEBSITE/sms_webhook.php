<?php
// sms_webhook.php

// Optional: If you want to log incoming texts, include your database connection
include 'db.php';

// Twilio sends data via HTTP POST
$senderNumber = $_POST['number'] ?? '';
$messageBody = $_POST['Body'] ?? '';

// (Optional) Save the incoming message to your database here...

// Set the content-type header to XML so Twilio knows how to read it
header("Content-Type: text/xml");
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<Response>
    <Message>Hi, how can we help you?</Message>
</Response>