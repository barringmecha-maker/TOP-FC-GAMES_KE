<?php
// init_db.php — run once to create database & default admin

$db = new SQLite3('db.sqlite');

// Create users table
$db->exec("
  CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE,
    password_hash TEXT,
    is_admin INTEGER DEFAULT 0
  );
");

// Create teams and matches tables
$db->exec("
  CREATE TABLE IF NOT EXISTS teams (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE
  );
  CREATE TABLE IF NOT EXISTS matches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    home_team INTEGER,
    away_team INTEGER,
    score_home INTEGER,
    score_away INTEGER
  );
");

// Insert default admin user
$adminUser = 'admin';
$adminPass = 'admin123';  // <-- change this to a strong password
$pwHash = password_hash($adminPass, PASSWORD_DEFAULT);
$db->exec(\"INSERT OR IGNORE INTO users(username, password_hash, is_admin) VALUES (
    '\$adminUser', '\$pwHash', 1
);\");
echo \"Database initialized. Admin login: \$adminUser / \$adminPass\\n\";
?>
