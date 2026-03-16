<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


// public/upload.php
require_once __DIR__ . "/../config/db.php";

function fail($msg) {
  http_response_code(400);
  echo "<h3>Hata</h3><p>" . htmlspecialchars($msg) . "</p>";
  exit;
}

if (isset($_GET["show"])) {
  $id = (int)$_GET["show"];
  $stmt = $pdo->prepare("SELECT * FROM analyses WHERE id=?");
  $stmt->execute([$id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) fail("Kayıt bulunamadı.");

  $result = json_decode($row["result_json"], true);
  ?>
  <!doctype html><html lang="tr"><head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Analiz Sonucu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  </head><body class="bg-light">
  
<?php
$pageTitle = "Forest Analysis Dashboard";
$pageSub   = "Canopy Coverage • Dryness Detection • Density Estimation • Seasonal Hint";
$rightTop  = "Analysis ID: #" . htmlspecialchars($_GET["show"] ?? "");
$rightBot  = date("d M Y • H:i");
require __DIR__ . "/partials/header.php";
?>

    <div>
      <h4 class="mb-1">Forest Analysis Dashboard</h4>
      <small class="opacity-75">
        Canopy Coverage • Dryness Detection • Density Estimation • Seasonal Hint
      </small>
    </div>

    <div class="text-end">
      <?php if (isset($_GET["show"])): ?>
        <div style="font-size:13px; opacity:0.8;">
          Analysis ID: #<?php echo htmlspecialchars($_GET["show"]); ?>
        </div>
      <?php endif; ?>
      <div style="font-size:12px; opacity:0.7;">
        <?php echo date("d M Y • H:i"); ?>
      </div>
    </div>

  </div>

</div>

  <div class="container py-4">
    <a class="btn btn-outline-secondary mb-3" href="index.php">← Geri</a>
    <div class="row g-3">
      <div class="col-lg-6">
        <div class="card shadow-sm h-100"><div class="card-body">
          <h5>Orijinal</h5>
          <?php if ($row["media_type"] === "image"): ?>
            <img class="img-fluid rounded" src="<?php echo htmlspecialchars($row["original_path"]); ?>">
          <?php else: ?>
            <video class="w-100 rounded" controls src="<?php echo htmlspecialchars($row["original_path"]); ?>"></video>
          <?php endif; ?>
        </div></div>
      </div>
      <div class="col-lg-6">
        <div class="card shadow-sm h-100"><div class="card-body">
          <h5>Overlay / Çıktı</h5>
          <?php if ($row["overlay_path"]): ?>
            <img class="img-fluid rounded" src="<?php echo htmlspecialchars($row["overlay_path"]); ?>">
          <?php else: ?>
            <p class="text-muted">Video analizinde overlay tek frame olarak üretilmiş olabilir.</p>
          <?php endif; ?>
        </div></div>
      </div>
<?php
$canopy  = isset($result["canopy_coverage"]) ? number_format((float)$result["canopy_coverage"], 3) : "";
$dryness = isset($result["dryness_score"]) ? number_format((float)$result["dryness_score"], 3) : "";
$density = isset($result["density_score"]) ? number_format((float)$result["density_score"], 3) : "";
$season  = $result["season_hint"] ?? "";
?>
      <div class="col-12">
        <div class="row g-3">
          <div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted">Canopy</div>
            <?php
$canopy = isset($result["canopy_coverage"]) ? (float)$result["canopy_coverage"] : 0;
$canopyPercent = round($canopy * 100);
?>

<div class="fs-4 mb-2">
  <?php echo number_format($canopy, 3, '.', ''); ?>
</div>

<div class="progress" style="height:8px;">
  <div class="progress-bar bg-success"
       role="progressbar"
       style="width: <?php echo $canopyPercent; ?>%;"
       aria-valuenow="<?php echo $canopyPercent; ?>"
       aria-valuemin="0"
       aria-valuemax="100">
  </div>
</div>
          </div></div></div>
          <div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted">Dryness</div>
            <?php
$dry = isset($result["dryness_score"]) ? (float)$result["dryness_score"] : 0;

$badgeClass = "bg-success";
$label = "Nemli";

if ($dry > 0.6) {
    $badgeClass = "bg-danger";
    $label = "Kuru";
} elseif ($dry > 0.3) {
    $badgeClass = "bg-warning text-dark";
    $label = "Orta";
}
?>

<div class="fs-4">
  <?php echo number_format($dry, 3, '.', ''); ?>
  <span class="badge <?php echo $badgeClass; ?> ms-2">
    <?php echo $label; ?>
  </span>
</div>
          </div></div></div>
          <div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted">Density</div>
            <?php
$density = isset($result["density_score"]) ? (float)$result["density_score"] : 0;
$densityPercent = round($density * 100);
?>

<div class="fs-4 mb-2">
  <?php echo number_format($density, 3, '.', ''); ?>
</div>

<div class="progress" style="height:8px;">
  <div class="progress-bar bg-info"
       role="progressbar"
       style="width: <?php echo $densityPercent; ?>%;"
       aria-valuenow="<?php echo $densityPercent; ?>"
       aria-valuemin="0"
       aria-valuemax="100">
  </div>
</div>
          </div></div></div>
          <div class="col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted">Season</div>
            <div class="fs-4"><?php echo htmlspecialchars($season); ?></div>
          </div></div></div>
        </div>

        <div class="card shadow-sm mt-3">
          <div class="card-body">
            <h6>JSON Sonuç</h6>
            <?php
$resultView = $result; // sadece ekranda göstermek için

if (isset($resultView["canopy_coverage"])) $resultView["canopy_coverage"] = number_format((float)$resultView["canopy_coverage"], 3, '.', '');
if (isset($resultView["dryness_score"]))   $resultView["dryness_score"]   = number_format((float)$resultView["dryness_score"], 3, '.', '');
if (isset($resultView["density_score"]))   $resultView["density_score"]   = number_format((float)$resultView["density_score"], 3, '.', '');

if (isset($resultView["overlay_web_path"])) {
  $resultView["overlay_web_path"] = str_replace("\\", "/", $resultView["overlay_web_path"]); // sadece görüntü için
}
?>
            <pre class="mb-0"><?php echo htmlspecialchars(json_encode($resultView, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)); ?></pre>
          </div>
        </div>
      </div>
    </div>
  </div>
  </body></html>
  <?php
  exit;
}

// POST upload
if (!isset($_FILES["media"])) fail("Dosya yok.");

$sampleEvery = isset($_POST["sample_every_sec"]) ? (int)$_POST["sample_every_sec"] : 2;
if ($sampleEvery < 1) $sampleEvery = 2;

$tmp = $_FILES["media"]["tmp_name"];
$name = $_FILES["media"]["name"];
$mime = mime_content_type($tmp);

$isImage = str_starts_with($mime, "image/");
$isVideo = str_starts_with($mime, "video/");
if (!$isImage && !$isVideo) fail("Sadece image/video kabul ediliyor.");

$ext = pathinfo($name, PATHINFO_EXTENSION);
$safeBase = bin2hex(random_bytes(8));
$mediaType = $isImage ? "image" : "video";

$destRel = $mediaType === "image" ? "../uploads/images/{$safeBase}.{$ext}" : "../uploads/videos/{$safeBase}.{$ext}";
$destAbs = realpath(__DIR__) . "/$destRel";

@mkdir(realpath(__DIR__) . "/../uploads/images", 0775, true);
@mkdir(realpath(__DIR__) . "/../uploads/videos", 0775, true);
@mkdir(realpath(__DIR__) . "/../results/overlays", 0775, true);
@mkdir(realpath(__DIR__) . "/../results/frames", 0775, true);

if (!move_uploaded_file($tmp, $destAbs)) fail("Dosya taşınamadı.");

$python = "arch -x86_64 /Applications/XAMPP/xamppfiles/htdocs/sky_demo/venv/bin/python";
$script = realpath(__DIR__ . "/../scripts/analyze.py");
$inputPath = realpath($destAbs);
$outDir = realpath(__DIR__ . "/../results");

$cmd = escapeshellcmd($python) . " " .
       escapeshellarg($script) . " " .
       "--input " . escapeshellarg($inputPath) . " " .
       "--outdir " . escapeshellarg($outDir) . " " .
       "--type " . escapeshellarg($mediaType) . " " .
       "--sample_every " . escapeshellarg((string)$sampleEvery) . " 2>&1";

$output = shell_exec($cmd);
if ($output === null) fail("Python çalıştırılamadı.");

$data = json_decode($output, true);
if (!is_array($data)) {
  fail("Python JSON döndürmedi. Çıktı: " . $output);
}

$overlayRelWeb = isset($data["overlay_web_path"]) ? $data["overlay_web_path"] : null;

// DB insert
$stmt = $pdo->prepare("INSERT INTO analyses (original_path, overlay_path, media_type, result_json) VALUES (?,?,?,?)");
$webOriginal = str_replace(realpath(__DIR__ . "/.."), "..", $inputPath); // basit web path dönüşümü
// Daha sağlamı: kendi base url/path mantığını kurmak ama demo için yeterli.

$stmt->execute([$webOriginal, $overlayRelWeb, $mediaType, json_encode($data, JSON_UNESCAPED_UNICODE)]);
$id = (int)$pdo->lastInsertId();

header("Location: index.php?id=".$id);
exit;