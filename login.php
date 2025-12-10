<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new SQLite3('db.sqlite');
    $stmt = $db->prepare('SELECT id, password_hash, is_admin FROM users WHERE username = :u');
    $stmt->bindValue(':u', $_POST['username'], SQLITE3_TEXT);
    $res = $stmt->execute();
    $row = $res->fetchArray(SQLITE3_ASSOC);
    if ($row && password_verify($_POST['password'], $row['password_hash'])) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['is_admin'] = (bool)$row['is_admin'];
        header('Location: admin.php');
        exit;
    } else {
        $error = \"Invalid credentials.\";
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Login</title></head>
<body>
  <h2>Admin Login</h2>
  <?php if (!empty(\$error)) echo \"<p style='color:red;'>\$error</p>\"; ?>
  <form method="post">
    <label>Username: <input type="text" name="username" required></label><br>
    <label>Password: <input type="password" name="password" required></label><br>
    <button type="submit">Login</button>
  </form>
</body>
</html>
