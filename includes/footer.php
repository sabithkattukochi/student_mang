<?php
/**
 * ============================================================
 * Reusable Layout Footer & Global Delete Confirmation Modal
 * ============================================================
 */
?>
    </main><!-- /.app-content -->

    <footer class="app-footer d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
      <span>&copy; <?= date('Y') ?> <strong><?= e(INSTITUTION_NAME) ?></strong> &mdash; <?= e(APP_NAME) ?></span>
      <span class="text-muted">Version <?= e(APP_VERSION) ?> &middot; Academic Management Platform</span>
    </footer>
  </div><!-- /.app-main -->
</div><!-- /.app-wrapper -->

<!-- Global Reusable Delete Confirmation Modal (POST + CSRF) -->
<div class="modal fade" id="globalDeleteModal" tabindex="-1" aria-labelledby="globalDeleteTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <form method="POST" id="globalDeleteForm" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="globalDeleteId" value="">
        <div class="modal-header border-0 pb-0">
          <div class="d-flex align-items-center gap-2">
            <span class="kpi-icon icon-red" style="width:40px;height:40px;font-size:1.15rem;">
              <i class="bi bi-trash3-fill"></i>
            </span>
            <h5 class="modal-title fw-bold text-dark" id="globalDeleteTitle">Confirm Deletion</h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body text-muted">
          <p class="mb-0" id="globalDeleteMessage">Are you sure you want to permanently delete this record? This action cannot be undone.</p>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger px-4">
            <i class="bi bi-trash3 me-1"></i> Delete
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Main App Script -->
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
