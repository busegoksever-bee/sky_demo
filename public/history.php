<?php
require_once __DIR__ . "/../config/db.php";
$rows = $pdo->query("SELECT id, media_type, created_at FROM analyses ORDER BY id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="tr"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>History</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="bg-light">
<div class="container py-4">
  <a class="btn btn-outline-secondary mb-3" href="index.php">← Upload</a>
  <div class="card shadow-sm">
    <div class="card-body">
      <h5>Analiz Geçmişi</h5>
      <table class="table">
        <thead><tr><th>ID</th><th>Type</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?php echo (int)$r["id"]; ?></td>
            <td><?php echo htmlspecialchars($r["media_type"]); ?></td>
            <td><?php echo htmlspecialchars($r["created_at"]); ?></td>
            <td><a class="btn btn-sm btn-primary" href="upload.php?show=<?php echo (int)$r["id"]; ?>">View</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body></html>