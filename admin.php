<?php
session_start();
if (empty(\$_SESSION['is_admin'])) {
    header('Location: login.php');
    exit;
}
$db = new SQLite3('db.sqlite');

// Handle adding a team
if (isset(\$_POST['add_team']) && !empty(trim(\$_POST['team_name']))) {
    \$name = trim(\$_POST['team_name']);
    \$stmt = \$db->prepare(\"INSERT OR IGNORE INTO teams(name) VALUES (:n)\");
    \$stmt->bindValue(':n', \$name, SQLITE3_TEXT);
    \$stmt->execute();
}

// Handle schedule generation (single round‑robin)
if (isset(\$_POST['gen_schedule'])) {
    // fetch teams
    \$teams = [];
    \$res = \$db->query(\"SELECT id, name FROM teams\");
    while (\$r = \$res->fetchArray(SQLITE3_ASSOC)) {
        \$teams[] = \$r;
    }

    // clear old matches
    \$db->exec(\"DELETE FROM matches\");

    // generate schedule
    \$n = count(\$teams);
    \$ids = array_column(\$teams, 'id');
    if (\$n % 2 == 1) {
        \$ids[] = null; // bye
        \$n++;
    }

    for (\$round = 0; \$round < \$n - 1; \$round++) {
      for (\$i = 0; \$i < \$n/2; \$i++) {
        \$a = \$ids[\$i];
        \$b = \$ids[\$n - 1 - \$i];
        if (\$a !== null && \$b !== null) {
          \$stmt = \$db->prepare(\"INSERT INTO matches(home_team, away_team, score_home, score_away) VALUES (:h, :a, NULL, NULL)\");
          \$stmt->bindValue(':h', \$a, SQLITE3_INTEGER);
          \$stmt->bindValue(':a', \$b, SQLITE3_INTEGER);
          \$stmt->execute();
        }
      }
      // rotate (except first)
      \$last = array_pop(\$ids);
      array_splice(\$ids, 1, 0, [\$last]);
    }
}

// Handle saving a match result
if (isset(\$_POST['save_result'])) {
    \$mID = (int)\$_POST['match_id'];
    \$home = (isset(\$_POST['score_home']) ? (int)\$_POST['score_home'] : null);
    \$away = (isset(\$_POST['score_away']) ? (int)\$_POST['score_away'] : null);
    \$stmt = \$db->prepare(\"UPDATE matches SET score_home = :h, score_away = :a WHERE id = :id\");
    \$stmt->bindValue(':h', \$home, SQLITE3_INTEGER);
    \$stmt->bindValue(':a', \$away, SQLITE3_INTEGER);
    \$stmt->bindValue(':id', \$mID, SQLITE3_INTEGER);
    \$stmt->execute();
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Admin — League Manager</title>
</head>
<body>
  <h1>Admin Dashboard</h1>
  <p><a href="index.php">View League</a> | <a href="logout.php">Logout</a></p>

  <h2>Add Team</h2>
  <form method="post">
    <input type="text" name="team_name" placeholder="Team name" required>
    <button name="add_team">Add Team</button>
  </form>

  <h2>Generate Schedule (round‑robin)</h2>
  <form method="post">
    <button name="gen_schedule">Generate / Reset Schedule</button>
  </form>

  <h2>Enter Match Results</h2>
  <table border="1" cellpadding="5" cellspacing="0">
    <tr><th>Match ID</th><th>Home</th><th>Away</th><th>Score Home</th><th>Score Away</th><th>Save</th></tr>
    <?php
      \$res = \$db->query(\"
        SELECT m.id, t1.name as home_name, t2.name as away_name, m.score_home, m.score_away
        FROM matches m
        JOIN teams t1 ON t1.id = m.home_team
        JOIN teams t2 ON t2.id = m.away_team
        ORDER BY m.id
      \");
      while (\$m = \$res->fetchArray(SQLITE3_ASSOC)) {
        echo \"<tr>
          <form method='post'>
            <td>{\$m['id']}<input type='hidden' name='match_id' value='{ \$m['id'] }'></td>
            <td>{\$m['home_name']}</td>
            <td>{\$m['away_name']}</td>
            <td><input type='number' name='score_home' min='0' value='{ \$m['score_home'] }'></td>
            <td><input type='number' name='score_away' min='0' value='{ \$m['score_away'] }'></td>
            <td><button name='save_result'>Save</button></td>
          </form>
        </tr>\";
      }
    ?>
  </table>
</body>
</html>
