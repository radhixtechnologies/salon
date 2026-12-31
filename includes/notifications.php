<?php
/**
 * Notifications Layer: Email (PHPMailer / SMTP), SMS & WhatsApp Provider Abstraction
 */

function send_salon_email(string $to, string $subject, string $htmlBody): bool
{
    if (empty($to)) {
        return false;
    }
    $host = get_setting('smtp_host');
    $port = (int)get_setting('smtp_port', '587');
    $user = get_setting('smtp_user');
    $pass = get_setting('smtp_pass');
    $fromEmail = get_setting('smtp_from_email', 'concierge@lumieresalon.in');
    $fromName = get_setting('smtp_from_name', 'Lumière Luxe Salon');

    // Use PHPMailer if present in /vendor/phpmailer or /includes/PHPMailer
    $phpmailerPath = ROOT_PATH . '/includes/PHPMailer/src/PHPMailer.php';
    if (file_exists($phpmailerPath)) {
        require_once ROOT_PATH . '/includes/PHPMailer/src/Exception.php';
        require_once $phpmailerPath;
        require_once ROOT_PATH . '/includes/PHPMailer/src/SMTP.php';
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            if (!empty($host) && !empty($user)) {
                $mail->isSMTP();
                $mail->Host = $host;
                $mail->SMTPAuth = true;
                $mail->Username = $user;
                $mail->Password = $pass;
                $mail->SMTPSecure = $port === 465 ? 'ssl' : 'tls';
                $mail->Port = $port;
            }
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            return $mail->send();
        } catch (Throwable $e) {
            error_log('PHPMailer Error: ' . $e->getMessage());
            return false;
        }
    }

    // Standard PHP mail() fallback
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: {$fromName} <{$fromEmail}>\r\n";
    return @mail($to, $subject, $htmlBody, $headers);
}

/**
 * Selectable SMS Provider Layer (msg91 | twilio | textlocal)
 */
function send_salon_sms(string $phone, string $message): array
{
    $provider = get_setting('sms_provider', 'msg91');
    $apiKey = get_setting('sms_api_key');
    $senderId = get_setting('sms_sender_id', 'LUMIER');

    if (empty($apiKey) || empty($phone)) {
        return ['ok' => false, 'provider' => $provider, 'reason' => 'API key or phone missing'];
    }

    $cleanPhone = preg_replace('/\D+/', '', $phone);
    if (strlen($cleanPhone) === 10) {
        $cleanPhone = '91' . $cleanPhone;
    }

    if ($provider === 'msg91') {
        $ch = curl_init('https://control.msg91.com/api/v5/flow/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['authkey: ' . $apiKey, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'sender' => $senderId,
                'mobiles' => $cleanPhone,
                'message' => $message,
            ]),
            CURLOPT_TIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['ok' => $code >= 200 && $code < 300, 'provider' => 'msg91', 'response' => $res];
    }

    if ($provider === 'twilio') {
        // Expects apiKey formatted as SID:TOKEN
        $parts = explode(':', $apiKey, 2);
        if (count($parts) === 2) {
            [$sid, $token] = $parts;
            $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_USERPWD => $sid . ':' . $token,
                CURLOPT_POSTFIELDS => http_build_query([
                    'From' => $senderId,
                    'To' => '+' . $cleanPhone,
                    'Body' => $message,
                ]),
                CURLOPT_TIMEOUT => 10,
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ['ok' => $code >= 200 && $code < 300, 'provider' => 'twilio', 'response' => $res];
        }
    }

    if ($provider === 'textlocal') {
        $ch = curl_init('https://api.textlocal.in/send/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'apikey' => $apiKey,
                'numbers' => $cleanPhone,
                'sender' => $senderId,
                'message' => $message,
            ]),
            CURLOPT_TIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['ok' => $code >= 200 && $code < 300, 'provider' => 'textlocal', 'response' => $res];
    }

    return ['ok' => false, 'provider' => $provider, 'reason' => 'Unsupported or misconfigured provider'];
}

/**
 * Selectable WhatsApp Provider Layer (meta_cloud | interakt | twilio)
 */
function send_salon_whatsapp(string $phone, string $message): array
{
    $provider = get_setting('whatsapp_provider', 'meta_cloud');
    $apiKey = get_setting('whatsapp_api_key');
    $phoneId = get_setting('whatsapp_phone_id');

    if (empty($apiKey) || empty($phone)) {
        return ['ok' => false, 'provider' => $provider, 'reason' => 'API key or phone missing'];
    }

    $cleanPhone = preg_replace('/\D+/', '', $phone);
    if (strlen($cleanPhone) === 10) {
        $cleanPhone = '91' . $cleanPhone;
    }

    if ($provider === 'meta_cloud' && !empty($phoneId)) {
        $ch = curl_init("https://graph.facebook.com/v19.0/{$phoneId}/messages");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'messaging_product' => 'whatsapp',
                'to' => $cleanPhone,
                'type' => 'text',
                'text' => ['body' => $message],
            ]),
            CURLOPT_TIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['ok' => $code >= 200 && $code < 300, 'provider' => 'meta_cloud', 'response' => $res];
    }

    if ($provider === 'interakt') {
        $ch = curl_init('https://api.interakt.ai/v1/public/message/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'countryCode' => '+91',
                'phoneNumber' => substr($cleanPhone, -10),
                'type' => 'Text',
                'data' => ['message' => $message],
            ]),
            CURLOPT_TIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['ok' => $code >= 200 && $code < 300, 'provider' => 'interakt', 'response' => $res];
    }

    if ($provider === 'textlocal') {
        $ch = curl_init('https://api.textlocal.in/send/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'apikey' => $apiKey,
                'numbers' => $cleanPhone,
                'sender' => $senderId,
                'message' => $message,
            ]),
            CURLOPT_TIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['ok' => $code >= 200 && $code < 300, 'provider' => 'textlocal', 'response' => $res];
    }

    if ($provider === 'twilio') {
        $parts = explode(':', $apiKey, 2);
        if (count($parts) === 2) {
            [$sid, $token] = $parts;
            $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_USERPWD => $sid . ':' . $token,
                CURLOPT_POSTFIELDS => http_build_query([
                    'From' => 'whatsapp:' . $phoneId,
                    'To' => 'whatsapp:+' . $cleanPhone,
                    'Body' => $message,
                ]),
                CURLOPT_TIMEOUT => 10,
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ['ok' => $code >= 200 && $code < 300, 'provider' => 'twilio', 'response' => $res];
        }
    }

    return ['ok' => false, 'provider' => $provider, 'reason' => 'Unsupported or misconfigured provider'];
}

function notify_booking_confirmed(array $booking): void
{
    $subject = 'Booking Confirmed — ' . $booking['booking_code'] . ' | Lumière Luxe Salon';
    $html = '
    <div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #e8dfd5;border-radius:12px;overflow:hidden;">
      <div style="background:#1F1B18;color:#C59B6D;padding:24px;text-align:center;">
        <h2 style="margin:0;font-family:Georgia,serif;">Lumière Luxe Salon &amp; Spa</h2>
      </div>
      <div style="padding:24px;background:#FAF7F2;color:#2D2622;">
        <h3>Appointment Confirmed!</h3>
        <p>Dear ' . e($booking['customer_name']) . ',</p>
        <p>Your luxury ritual is confirmed. Here are your details:</p>
        <ul>
          <li><strong>Booking ID:</strong> ' . e($booking['booking_code']) . '</li>
          <li><strong>Date:</strong> ' . e($booking['booking_date']) . '</li>
          <li><strong>Time:</strong> ' . e(substr($booking['start_time'], 0, 5)) . '</li>
          <li><strong>Total Amount:</strong> ₹' . number_format((float)$booking['total_amount'], 0) . '</li>
        </ul>
        <p>We look forward to pampering you.</p>
      </div>
    </div>';

    if (!empty($booking['customer_email'])) {
        send_salon_email($booking['customer_email'], $subject, $html);
    }
    $smsText = "Lumiere Salon: Booking {$booking['booking_code']} confirmed for {$booking['booking_date']} at " . substr($booking['start_time'], 0, 5) . ".";
    send_salon_sms($booking['customer_phone'], $smsText);
    send_salon_whatsapp($booking['customer_phone'], $smsText);
}
