<?php

require_once __DIR__ . "/sms_config.php";

// Send a request to SMSHub
function smsHubRequest($endpoint, $payload)
{
    global $smsHubApiKey;

    $url = "https://api.smshub.et" . $endpoint;

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $smsHubApiKey,
            "Content-Type: application/json",
            "Accept: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($payload)
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        throw new Exception("SMS connection failed: " . $curlError);
    }

    $result = json_decode($response, true);

    if ($httpCode !== 200 || !is_array($result)) {
        throw new Exception("SMSHub request failed. HTTP: " . $httpCode);
    }

    if (!isset($result["status"]) || $result["status"] !== "success") {
        throw new Exception("SMSHub rejected the request.");
    }

    return $result["data"];
}

function smsHubSendVerification($phone)
{
    return smsHubRequest("/api/verify/send", [
        "msisdn" => $phone,
        "app_name" => "ETHIOPIA BOOK STORE",
        "code_length" => 6,
        "code_type" => "numeric",
        "expires_in" => 600
    ]);
}

function smsHubCheckVerification($verificationId, $code)
{
    return smsHubRequest("/api/verify/check", [
        "verification_id" => $verificationId,
        "code" => $code
    ]);
}