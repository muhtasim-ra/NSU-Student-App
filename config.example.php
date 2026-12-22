<?php
// Copy this file to config.php and change the values to match your computer.
// The database values below are the XAMPP defaults. config.php is never uploaded to GitHub.
return [
    "db_host" => "localhost",
    "db_port" => 3306,
    "db_user" => "root",
    "db_password" => "",
    "db_name" => "studentapp",

    // The AI that writes practice quizzes. Leave provider empty to run the app without it.
    "ai" => [
        "provider" => "",   // "anthropic", "openai", "gemini" or "compatible"
        "api_key" => "",    // your own key from that service
        "model" => "",      // empty uses the default in includes/ai/client.php. It must be able to read images.
        "base_url" => "",   // only needed for "compatible", for example http://localhost:11434/v1 for Ollama
        "daily_limit" => 10, // quizzes each student can make in 24 hours, because you pay for them
    ],
];
