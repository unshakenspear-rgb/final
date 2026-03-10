<?php
declare(strict_types=1);
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';

function sms_enabled(): bool {
    return (bool)(getenv('SDA_TWILIO_SID') && getenv('SDA_TWILIO_TOKEN') && getenv('SDA_TWILIO_FROM'));
}

function sms_send(string $to, string $message, ?string &$error = null): bool {
    $to = preg_replace('/\s+/', '', $to);
    if (!$to) { $error = 'no-destination'; return false; }
    if (!sms_enabled()) {
        $line = sprintf("[%s] TO:%s MSG:%s\n", date('c'), $to, $message);
        @file_put_contents(STORAGE_PATH . DIRECTORY_SEPARATOR . 'sms.log', $line, FILE_APPEND);
        return true;
    }
    $sid = getenv('SDA_TWILIO_SID');
    $token = getenv('SDA_TWILIO_TOKEN');
    $from = getenv('SDA_TWILIO_FROM');
    $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";
    $data = http_build_query(['From' => $from, 'To' => $to, 'Body' => $message]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_USERPWD => $sid . ':' . $token,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($code >= 200 && $code < 300) return true;
    $error = $err ?: ('http ' . $code . ' ' . $resp);
    return false;
}

