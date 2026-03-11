<?php
//krijojme lidhjen me databazen
function db_config($host = "127.0.0.1", $user = "root", $pass = "", $db = "todo_app", $port = 3307)
{
    $conn = new mysqli($host, $user, $pass, $db, (int)$port);
    if ($conn->connect_error) {
        throw new RuntimeException("Database connection failed.");
    }

    return $conn;
}
?>
