<?php
// save_report.php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight OPTIONS request (for CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Database connection
$host = "127.0.0.1";
$dbname = "cybercrime";
$username = "root"; // Default XAMPP username
$password = "";     // Keep empty unless you set one

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed",
        "error" => $e->getMessage()
    ]);
    exit;
}

// Read POST data (JSON or form)
$input = file_get_contents("php://input");
$data = json_decode($input, true);
if (!$data) {
    $data = $_POST; // fallback if JSON not used
}

// Extract and sanitize inputs
$name = trim($data["name"] ?? "");
$email = trim($data["email"] ?? "");
$details = trim($data["details"] ?? "");
$lat = isset($data["latitude"]) ? floatval($data["latitude"]) : null;
$lon = isset($data["longitude"]) ? floatval($data["longitude"]) : null;

// Validate inputs
if ($name === "" || $email === "" || $details === "") {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

// Optional: Email format check
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid email format"]);
    exit;
}

try {
    // Ensure reports table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL,
            details TEXT NOT NULL,
            latitude DECIMAL(10,6) NULL,
            longitude DECIMAL(10,6) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Insert the report safely
    $stmt = $pdo->prepare("
        INSERT INTO reports (name, email, details, latitude, longitude)
        VALUES (:name, :email, :details, :lat, :lon)
    ");
    $stmt->execute([
        ":name" => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
        ":email" => htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
        ":details" => htmlspecialchars($details, ENT_QUOTES, 'UTF-8'),
        ":lat" => $lat,
        ":lon" => $lon
    ]);

    echo json_encode([
        "status" => "success",
        "message" => "Report saved successfully"
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database insert failed",
        "error" => $e->getMessage()
    ]);
}
?>
