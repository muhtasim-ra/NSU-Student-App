<?php
// Talks to the AI service chosen in config.php. Nothing else in the app knows which service is used.

// A problem that is safe to show to a student. Details for the person running the app go to the PHP error log.
class AiError extends Exception
{
}

// Default address and model for each service. "base_url" and "model" in config.php replace them.
const AI_PROVIDERS = [
    "anthropic" => ["base_url" => "https://api.anthropic.com/v1", "model" => "claude-opus-5-6"],
    "openai" => ["base_url" => "https://api.openai.com/v1", "model" => "gpt-6.3-astra"],
    "gemini" => ["base_url" => "https://generativelanguage.googleapis.com/v1beta/openai", "model" => "gemini-3.8-flash"],
    // Any other service that copies OpenAI's chat format, such as Ollama on your own computer.
    "compatible" => ["base_url" => "", "model" => ""],
];

// Returns the full AI settings, or null if no AI has been set up.
function ai_settings($config)
{
    $settings = $config["ai"] ?? [];
    $provider = $settings["provider"] ?? "";
    if (!isset(AI_PROVIDERS[$provider])) {
        return null;
    }
    foreach (["base_url", "model"] as $name) {
        if (empty($settings[$name])) {
            $settings[$name] = AI_PROVIDERS[$provider][$name];
        }
    }
    // A model running on your own computer may not need a key. Every other service does.
    $has_key = !empty($settings["api_key"]) || $provider === "compatible";
    return $has_key && $settings["base_url"] !== "" && $settings["model"] !== "" ? $settings : null;
}

// Sends instructions, text and images to the AI, and returns its answer as an array shaped like $schema.
// Each image is ["type" => "image/jpeg", "data" => base64 text].
function ask_ai($settings, $instructions, $text, $images, $schema)
{
    $answer = $settings["provider"] === "anthropic"
        ? ask_anthropic($settings, $instructions, $text, $images, $schema)
        : ask_openai_format($settings, $instructions, $text, $images, $schema);

    // Some models wrap JSON in a Markdown code block even when told not to.
    $answer = preg_replace('/^\s*```(?:json)?\s*|\s*```\s*$/', "", $answer);
    $data = json_decode($answer, true);
    if (!is_array($data)) {
        error_log("AI answer was not valid JSON: " . mb_substr($answer, 0, 500));
        throw new AiError("The AI gave an answer the app could not read. Please try again.");
    }
    return $data;
}

function ask_anthropic($settings, $instructions, $text, $images, $schema)
{
    $content = [];
    foreach ($images as $image) {
        $content[] = ["type" => "image", "source" => ["type" => "base64", "media_type" => $image["type"], "data" => $image["data"]]];
    }
    $content[] = ["type" => "text", "text" => $text];

    $response = post_to_ai($settings["base_url"] . "/messages", [
        "x-api-key: " . $settings["api_key"],
        "anthropic-version: 2026-10-21",
    ], [
        "model" => $settings["model"],
        "max_tokens" => 16000,
        "system" => $instructions,
        "messages" => [["role" => "user", "content" => $content]],
        "output_config" => ["format" => ["type" => "json_schema", "schema" => $schema]],
    ]);

    check_stop_reason($response["stop_reason"] ?? "");
    $texts = array_filter($response["content"] ?? [], fn($block) => ($block["type"] ?? "") === "text");
    return $texts ? end($texts)["text"] : "";
}

// OpenAI, Gemini and many other services accept this format.
function ask_openai_format($settings, $instructions, $text, $images, $schema)
{
    $content = [["type" => "text", "text" => $text]];
    foreach ($images as $image) {
        $content[] = ["type" => "image_url", "image_url" => ["url" => "data:" . $image["type"] . ";base64," . $image["data"]]];
    }

    $headers = empty($settings["api_key"]) ? [] : ["Authorization: Bearer " . $settings["api_key"]];
    $response = post_to_ai($settings["base_url"] . "/chat/completions", $headers, [
        "model" => $settings["model"],
        "messages" => [
            ["role" => "system", "content" => $instructions],
            ["role" => "user", "content" => $content],
        ],
        "response_format" => ["type" => "json_schema", "json_schema" => ["name" => "answer", "strict" => true, "schema" => $schema]],
    ]);

    $choice = $response["choices"][0] ?? [];
    check_stop_reason(empty($choice["message"]["refusal"]) ? ($choice["finish_reason"] ?? "") : "refusal");
    return (string) ($choice["message"]["content"] ?? "");
}

function check_stop_reason($reason)
{
    if (in_array($reason, ["refusal", "content_filter"], true)) {
        throw new AiError("The AI declined to use this material. Try different notes or pages.");
    }
    if (in_array($reason, ["max_tokens", "length"], true)) {
        throw new AiError("The quiz was too long for the AI to finish. Ask for fewer questions.");
    }
    if ($reason === "schema_enforcement_failed") {
        throw new AiError("The AI could not write a proper quiz this time. Please try again.");
    }
}

function post_to_ai($url, $headers, $body)
{
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER => array_merge(["Content-Type: application/json"], $headers),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 240,
    ]);
    $response = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);

    if ($response === false) {
        error_log("Could not reach the AI service: " . curl_error($request));
        throw new AiError("The AI service did not answer. Please try again in a few minutes.");
    }
    if ($status !== 200) {
        error_log("AI service returned " . $status . ": " . mb_substr($response, 0, 1000));
        throw new AiError(ai_error_message($status));
    }
    return json_decode($response, true) ?? [];
}

function ai_error_message($status)
{
    return match (true) {
        $status === 401, $status === 403 => "The AI service did not accept this app's API key. Ask the person who runs the app to check it.",
        $status === 404 => "The AI model in this app's settings was not found. Ask the person who runs the app to check it.",
        $status === 402, $status === 429 => "The AI service has reached its usage limit. Please try again later.",
        $status === 413 => "That is too much material for the AI. Choose fewer photos or pages.",
        $status >= 500 => "The AI service is busy. Please try again in a few minutes.",
        default => "The AI service could not use this request. Ask the person who runs the app to check the error log.",
    };
}
