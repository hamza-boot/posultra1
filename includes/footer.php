    </div>
</main>
<script>
window.POS_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
(function() {
  const _fetch = window.fetch;
  window.fetch = function(url, opts) {
    opts = opts || {};
    const method = (opts.method || 'GET').toUpperCase();
    if (method !== 'GET' && method !== 'HEAD' && window.POS_CSRF) {
      if (opts.body instanceof FormData) {
        if (!opts.body.has('csrf_token')) opts.body.append('csrf_token', window.POS_CSRF);
      } else {
        opts.headers = opts.headers || {};
        if (opts.headers instanceof Headers) {
          opts.headers.set('X-CSRF-Token', window.POS_CSRF);
        } else {
          opts.headers['X-CSRF-Token'] = window.POS_CSRF;
        }
      }
    }
    return _fetch(url, opts);
  };
})();
function openMobileMenu() {
  document.getElementById('mobile-drawer-backdrop')?.classList.add('open');
  document.getElementById('mobile-drawer')?.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeMobileMenu() {
  document.getElementById('mobile-drawer-backdrop')?.classList.remove('open');
  document.getElementById('mobile-drawer')?.classList.remove('open');
  document.body.style.overflow = '';
}
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') closeMobileMenu();
});
</script>
<script src="assets/js/offline.js"></script>
<script>
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('sw.js').catch(() => {});
}
window.posUltraSync = async function() {
  const r = await OfflineStore.syncQueue('api/sync_offline.php');
  OfflineStore.updateStatusBadge();
  if (r.synced > 0 && typeof window.onOfflineSynced === 'function') window.onOfflineSynced(r);
};
document.addEventListener('DOMContentLoaded', () => {
  OfflineStore.updateStatusBadge();
  if (navigator.onLine) window.posUltraSync();
});
</script>
</body>
</html>
