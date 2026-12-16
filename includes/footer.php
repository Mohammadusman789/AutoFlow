</main>
<footer class="app-footer small text-muted">&copy; <?= date('Y') ?> <?= e(setting('workshop_name', 'AutoFlow')) ?> &middot; AutoFlow Enterprise Management System &middot; Developed by <strong>Muhammad Usman</strong> (INFT231102087, KFUEIT)</footer>
</div><!-- /app-main -->
</div><!-- /app-shell -->

<div class="modal fade" id="confirmModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
    <div class="modal-body text-center p-4">
      <div class="display-5 text-warning"><i class="bi bi-exclamation-triangle"></i></div>
      <h6 class="mt-2">Please confirm</h6>
      <p class="small text-muted mb-3" id="confirmText">Are you sure?</p>
      <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-danger btn-sm" id="confirmYes">Yes, continue</button>
    </div>
  </div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/theme.js')) ?>"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
