<?php
require_once 'config/database.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $task = trim($_POST['task']);
        if ($task) { $conn->query("INSERT INTO todos (task) VALUES ('".mysqli_real_escape_string($conn, $task)."')"); }
    }
    if (isset($_POST['toggle'])) {
        $conn->query("UPDATE todos SET is_completed = NOT is_completed WHERE id = ".(int)$_POST['id']);
    }
    if (isset($_POST['delete'])) {
        $conn->query("DELETE FROM todos WHERE id = ".(int)$_POST['id']);
    }
    header("Location: ".$_SERVER['PHP_SELF']); exit();
}
$todos = $conn->query("SELECT * FROM todos ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todo App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea, #764ba2); min-height: 100vh; padding: 40px 0; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); max-width: 500px; margin: auto; }
        .completed { text-decoration: line-through; color: #888; }
    </style>
</head>
<body>
<div class="container">
    <div class="card p-4">
        <h2 class="text-center mb-4"><i class="bi bi-check2-square"></i> Todo List</h2>
        <form method="POST" class="mb-3">
            <div class="input-group">
                <input type="text" name="task" class="form-control" placeholder="Add new task..." required>
                <button type="submit" name="add" class="btn btn-primary"><i class="bi bi-plus-lg"></i></button>
            </div>
        </form>
        <ul class="list-group">
            <?php foreach ($todos as $t): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <form method="POST" class="d-flex align-items-center flex-grow-1">
                    <input type="hidden" name="id" value="<?=$t['id']?>">
                    <button type="submit" name="toggle" class="btn btn-sm me-2 <?=$t['is_completed']?'btn-success':'btn-outline-secondary'?>">
                        <i class="bi <?=$t['is_completed']?'bi-check-lg':'bi-circle'?>"></i>
                    </button>
                    <span class="<?=$t['is_completed']?'completed':''?>"><?=htmlspecialchars($t['task'])?></span>
                </form>
                <form method="POST">
                    <input type="hidden" name="id" value="<?=$t['id']?>">
                    <button type="submit" name="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
            </li>
            <?php endforeach; ?>
            <?php if (empty($todos)): ?>
            <li class="list-group-item text-center text-muted">No tasks yet!</li>
            <?php endif; ?>
        </ul>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>
