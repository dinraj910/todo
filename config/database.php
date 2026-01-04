<?php
$conn = new mysqli('localhost', 'todo_user', 'YourPassword123!', 'todo_db');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");
?>
