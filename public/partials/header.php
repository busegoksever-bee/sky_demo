<div class="mb-4 p-4 rounded shadow-sm"
     style="
     background: linear-gradient(135deg,#0f2027,#203a43,#2c5364);
     color:white;
     ">

  <div class="d-flex justify-content-between align-items-center">

    <div>
      <h4 class="mb-1">Sky Innovators – Vegetation Analysis</h4>
      <small class="opacity-75">
        Canopy • Dryness • Density • Seasonal Insight
      </small>
    </div>

   <div class="text-end">

  <div class="mb-2">
    <a href="index.php"
       class="btn btn-sm btn-outline-light me-2 <?php echo basename($_SERVER['PHP_SELF'])=='index.php'?'active':''; ?>">
       Upload
    </a>

    <a href="history.php"
       class="btn btn-sm btn-outline-light <?php echo basename($_SERVER['PHP_SELF'])=='history.php'?'active':''; ?>">
       History
    </a>
  </div>

  <?php if ($rightTop): ?>
    <div style="font-size:13px; opacity:0.85;"><?php echo $rightTop; ?></div>
  <?php endif; ?>

  <?php if ($rightBot): ?>
    <div style="font-size:12px; opacity:0.7;"><?php echo htmlspecialchars($rightBot); ?></div>
  <?php endif; ?>

</div>

  </div>

</div>