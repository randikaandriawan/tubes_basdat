<?php
declare(strict_types=1);

if (!empty($useDashboardShell)): ?>
  </main>
</div>
<?php endif; ?>

<footer class="footer">
  <div class="container flex-between">
    <div>
      <strong><?= e(APP_NAME) ?></strong> — <?= e(APP_FULL_NAME) ?><br>
      <span><?= e(APP_INSTITUTION) ?></span>
    </div>
    <div style="text-align:right;">
      <span>&copy; <?= date('Y') ?> SIPRO-INFO UPI • Tema Merah Akademik (#9E1B32)</span>
    </div>
  </div>
</footer>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
