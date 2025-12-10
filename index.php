<?php
session_start();
$db = new SQLite3('db.sqlite');

// Fetch teams
$teams = [];
$resT = $db->query("SELECT id, name FROM teams");
while ($r = $resT->fetchArray(SQLITE3_ASSOC)) {
  $teams[$r['id']] = $r['name'];
}

// Fetch matches
$matches = [];
$resM = $db->query("SELECT * FROM matches ORDER BY id");
while ($m = $resM->fetchArray(SQLITE3_ASSOC)) {
  $matches[] = $m;
}

// Compute standings
$stats = [];
foreach ($teams as $tid => $n) {
  $stats[$tid] = ['name'=>$n, 'P'=>0, 'W'=>0, 'D'=>0, 'L'=>0, 'GF'=>0, 'GA'=>0, 'GD'=>0, 'Pts'=>0];
}
foreach ($matches as $m) {
  if ($m['score_home'] === null || $m['score_away'] === null) continue;
  $h = $m['home_team']; $a = $m['away_team'];
  $sh = (int)$m['score_home']; $sa = (int)$m['score_away'];
  $stats[$h]['P']++; $stats[$a]['P']++;
  $stats[$h]['GF'] += $sh; $stats[$h]['GA'] += $sa;
  $stats[$a]['GF'] += $sa; $stats[$a]['GA'] += $sh;
  if ($sh > $sa) {
    $stats[$h]['W']++; $stats[$h]['Pts'] += 3; $stats[$a]['L']++;
  } elseif ($sa > $sh) {
    $stats[$a]['W']++; $stats[$a]['Pts'] += 3; $stats[$h]['L']++;
  } else {
    $stats[$h]['D']++; $stats[$a]['D']++; $stats[$h]['Pts']++; $stats[$a]['Pts']++;
  }
}

foreach ($stats as &$s) {
  $s['GD'] = $s['GF'] - $s['GA'];
}

// Sort standings
usort($stats, function($a, $b) {
  if ($b['Pts'] !== $a['Pts']) return $b['Pts'] - $a['Pts'];
  if ($b['GD'] !== $a['GD']) return $b['GD'] - $a['GD'];
  return $b['GF'] - $a['GF'];
});
?>
<!DOCTYPE html>
<html>
<head>
  <title>League Standings & Schedule</title>
  <style>
    table { border-collapse: collapse; width: 100%; margin-bottom: 20px;}
    th, td { border: 1px solid #999; padding: 5px; text-align: center; }
    th { background: #eee; }
  </style>
</head>
<body>
  <h1>League — Schedule & Standings</h1>
  <?php if (!empty($_SESSION['is_admin'])): ?>
    <p><a href="admin.php">Admin Panel</a> | <a href="logout.php">Logout</a></p>
  <?php else: ?>
    <p><a href="login.php">Admin Login</a></p>
  <?php endif; ?>

  <h2>Schedule</h2>
  <table>
    <tr><th>Match ID</th><th>Home</th><th>Away</th><th>Score</th></tr>
    <?php foreach ($matches as $m): ?>
      <tr>
        <td><?= $m['id'] ?></td>
        <td><?= htmlspecialchars($teams[$m['home_team']]) ?></td>
        <td><?= htmlspecialchars($teams[$m['away_team']]) ?></td>
        <td><?php
          if ($m['score_home'] === null || $m['score_away'] === null) {
            echo "-";
          } else {
            echo "{$m['score_home']} – {$m['score_away']}";
          }
        ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <h2>Standings</h2>
  <table>
    <tr><th>Pos</th><th>Team</th><th>P</th><th>W</th><th>D</th><th>L</th><th>GF</th><th>GA</th><th>GD</th><th>Pts</th></tr>
    <?php foreach ($stats as $i => $s): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($s['name']) ?></td>
        <td><?= $s['P'] ?></td><td><?= $s['W'] ?></td><td><?= $s['D'] ?></td><td><?= $s['L'] ?></td>
        <td><?= $s['GF'] ?></td><td><?= $s['GA'] ?></td><td><?= $s['GD'] ?></td><td><?= $s['Pts'] ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>
