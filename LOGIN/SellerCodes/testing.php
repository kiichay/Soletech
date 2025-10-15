<?php
$api_key = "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"; // replace with your API key
$model = "meta-llama/llama-3-8b-instruct";

$ch = curl_init("https://openrouter.ai/api/v1/chat/completions");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer $api_key",
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    "model" => $model,
    "messages" => [
        ["role" => "system", "content" => "You are a test assistant."],
        ["role" => "user", "content" => "Hello, can you respond?"]
    ],
    "temperature" => 0.2,
    "max_tokens" => 50
]));

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    echo "cURL error: $err\n";
} else {
    echo "HTTP code: $httpcode\n";
    echo "Response:\n$response\n";
}
?>