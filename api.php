<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

require_once __DIR__ . "/db.php";
//me kte funk sion po dergok json response payload vazhdimisht 
function respond($statusCode, $success, $message = "", $extra = array())
{
    http_response_code($statusCode);

    $response = array("success" => $success);
    if ($message !== "") {
        $response["message"] = $message;
    }

    foreach ($extra as $key => $value) {
        $response[$key] = $value;
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

//lexon post value si string me fallback po fallbacku esht vetem 
function post_string($key, $defaultValue = "")
{
    if (!isset($_POST[$key])) {
        return $defaultValue;
    }

    return trim((string)$_POST[$key]);
}

//si funksioni me siperm po thjesht si integer ksaj here 
function post_int($key, $defaultValue = 0)
{
    if (!isset($_POST[$key])) {
        return $defaultValue;
    }

    return (int)$_POST[$key];
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(405, false, "Method not allowed.");
}

try {
    $conn = db_config("127.0.0.1", "root", "", "todo_app", 3307);
    $action = post_string("action");
//mund ta bej dhe me prepared statement po po i bie shkurt 

    if ($action === "list") {
        $result = $conn->query("SELECT id, task, is_completed FROM todos ORDER BY id DESC");
        if ($result === false) {
            throw new RuntimeException("Failed to fetch todos.");
        }

        $todos = array();
        while ($row = $result->fetch_assoc()) {
            $todos[] = array(
                "id" => (int)$row["id"],
                "task" => $row["task"],
                "is_completed" => (int)$row["is_completed"],
            );
        }

        respond(200, true, "", array("todos" => $todos));
    }

    if ($action === "add") {
        $task = post_string("task");
        if ($task === "") {
            respond(422, false, "Task is required.");
        }

        $stmt = $conn->prepare("INSERT INTO todos (task, is_completed) VALUES (?, 0)");
        if ($stmt === false) {
            throw new RuntimeException("Failed to prepare add statement.");
        }

        $stmt->bind_param("s", $task);
        if (!$stmt->execute()) {
            throw new RuntimeException("Failed to add task.");
        }

        $todo = array(
            "id" => (int)$conn->insert_id,
            "task" => $task,
            "is_completed" => 0,
        );

        respond(201, true, "", array("todo" => $todo));
    }

    if ($action === "toggle") {
        $id = post_int("id");
        $isCompleted = post_int("is_completed");

        if ($id <= 0) {
            respond(422, false, "Valid task id is required.");
        }

        if ($isCompleted !== 0 && $isCompleted !== 1) {
            respond(422, false, "Invalid completed value.");
        }

        $stmt = $conn->prepare("UPDATE todos SET is_completed = ? WHERE id = ?");
        if ($stmt === false) {
            throw new RuntimeException("Failed to prepare toggle statement.");
        }

        $stmt->bind_param("ii", $isCompleted, $id);
        if (!$stmt->execute()) {
            throw new RuntimeException("Failed to update task status.");
        }

        respond(200, true);
    }

    if ($action === "delete") {
        $id = post_int("id");
        if ($id <= 0) {
            respond(422, false, "Valid task id is required.");
        }

        $stmt = $conn->prepare("DELETE FROM todos WHERE id = ?");
        if ($stmt === false) {
            throw new RuntimeException("Failed to prepare delete statement.");
        }

        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            throw new RuntimeException("Failed to delete task.");
        }

        respond(200, true);
    }

    respond(400, false, "Unknown action.");
} catch (Throwable $e) {
    $debugMode = getenv("APP_DEBUG") === "1";
    $message = $debugMode ? $e->getMessage() : "Server error. Check DB settings and schema.";
    respond(500, false, $message);
}
