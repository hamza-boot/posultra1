    </div>
</main>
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
