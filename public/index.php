<?php
// public/index.php
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sky Innovators | Drone Image/Video Analysis Demo</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php
$pageTitle = "Sky Innovators Demo";
$pageSub   = "Fotoğraf/Video yükle • Analiz et • Sonuçları görüntüle";
$rightTop  = "";
$rightBot  = date("d M Y • H:i");
require __DIR__ . "/partials/header.php";
?>

<div class="container py-4">
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Fotoğraf / Video Yükle</h5>
          <p class="text-muted mb-3">Sunucuda Python çalıştırıp analiz ederek sonuçları gösterir.</p>

          <form action="upload.php" method="post" enctype="multipart/form-data">
            <div class="mb-3">
              <label class="form-label">Medya seç</label>
              <input class="form-control" type="file" name="media" accept="image/*,video/*" required>
              <div class="form-text">Image (jpg/png) veya Video (mp4/mov)</div>
            </div>

            <div class="mb-3">
              <label class="form-label">Video için örnekleme (sn)</label>
              <input class="form-control" type="number" name="sample_every_sec" value="2" min="1" max="10">
              <div class="form-text">Video ise her N saniyede 1 frame analiz edilir.</div>
            </div>

            <button class="btn btn-primary">Analiz Et</button>
          </form>

          <?php if (isset($_GET["id"])): ?>
            <div class="alert alert-success mt-3">Analiz tamamlandı. Sonuçlar aşağıda.</div>
            <a class="btn btn-outline-secondary" href="upload.php?show=<?php echo (int)$_GET["id"]; ?>">Sonucu Gör</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Demo Kapsamı</h5>
          <ul class="mb-0">
            <li>Statik görüntü: canopy/yeşillik oranı, kuruluk skoru, yoğunluk proxy</li>
            <li>Video: frame örnekleme + ortalama skor</li>
            <li>Python çıktılarını web’e taşıma (JSON + overlay görsel)</li>
            <li>DB’ye analiz kaydı + geçmiş</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>