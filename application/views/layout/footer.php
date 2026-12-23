        </div><!-- /.content -->
    </div><!-- /.main -->
</div><!-- /.app-shell -->
<script src="<?= base_url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<?php if (!empty($scripts)): foreach ($scripts as $s): ?>
<script src="<?= base_url($s) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>