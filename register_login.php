<?php
// register_login.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$host = "127.0.0.1";
$dbname = "cybercrime";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"DB connection failed","error"=>$e->getMessage()]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) $data = $_POST;

$action = $data["action"] ?? "";
$user = trim($data["username"] ?? "");
$pass = trim($data["password"] ?? "");

if ($action === "" || $user === "" || $pass === "") {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Missing fields"]);
    exit;
}

try {
    if ($action === "register") {
        // Check if username exists
        $check = $pdo->prepare("SELECT * FROM users WHERE username=?");
        $check->execute([$user]);
        if ($check->rowCount() > 0) {
            echo json_encode(["status"=>"error","message"=>"Username already exists"]);
            exit;
        }

        // Hash the password before storing (secure)
        $hashed = password_hash($pass, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->execute([$user, $hashed]);

        echo json_encode(["status"=>"success","message"=>"Registration successful"]);

    } elseif ($action === "login") {
        // Check credentials
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
        $stmt->execute([$user]);
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($userData && password_verify($pass, $userData["password"])) {
            echo json_encode(["status"=>"success","message"=>"Login successful","user"=>$user]);
        } else {
            echo json_encode(["status"=>"error","message"=>"Invalid username or password"]);
        }

    } else {
        http_response_code(400);
        echo json_encode(["status"=>"error","message"=>"Invalid action"]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"Query failed","error"=>$e->getMessage()]);
}
?>
