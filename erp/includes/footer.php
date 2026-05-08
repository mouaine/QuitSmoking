  </main>
</div><!-- .main-wrapper -->

<script src="<?= APP_BASE_URL ?>/assets/js/main.js"></script>
<?php if (isset($extraScripts)): foreach ($extraScripts as $s): ?>
<script src="<?= $s ?>"></script>
<?php endforeach; endif; ?>
<?php if (isset($inlineScript)): ?>
<script><?= $inlineScript ?></script>
<?php endif; ?>
</body>
</html>
