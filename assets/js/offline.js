/**
 * PosUltra1 — عمل دون إنترنت + استعادة السلة + مزامنة
 */
const OfflineStore = (() => {
  const DB_NAME = 'posultra_offline';
  const DB_VER = 1;
  const CART_KEY = 'posultra_cart';
  const QUEUE_KEY = 'posultra_queue';

  function openDb() {
    return new Promise((resolve, reject) => {
      const req = indexedDB.open(DB_NAME, DB_VER);
      req.onerror = () => reject(req.error);
      req.onsuccess = () => resolve(req.result);
      req.onupgradeneeded = (e) => {
        const db = e.target.result;
        if (!db.objectStoreNames.contains('catalog')) db.createObjectStore('catalog');
        if (!db.objectStoreNames.contains('queue')) db.createObjectStore('queue', { keyPath: 'client_id' });
      };
    });
  }

  function lsGet(key, def = null) {
    try {
      const v = localStorage.getItem(key);
      return v ? JSON.parse(v) : def;
    } catch { return def; }
  }
  function lsSet(key, val) {
    localStorage.setItem(key, JSON.stringify(val));
  }

  return {
    isOnline: () => navigator.onLine,

    saveCart(branchId, cart, extras = {}) {
      lsSet(`${CART_KEY}_${branchId}`, { cart, extras, savedAt: Date.now() });
    },
    loadCart(branchId) {
      return lsGet(`${CART_KEY}_${branchId}`, { cart: [], extras: {} });
    },
    clearCart(branchId) {
      localStorage.removeItem(`${CART_KEY}_${branchId}`);
    },

    async cacheCatalog(branchId, products) {
      const db = await openDb();
      return new Promise((res, rej) => {
        const tx = db.transaction('catalog', 'readwrite');
        tx.objectStore('catalog').put({ branchId, products, at: Date.now() }, String(branchId));
        tx.oncomplete = () => res();
        tx.onerror = () => rej(tx.error);
      });
    },

    async getCatalog(branchId) {
      const db = await openDb();
      return new Promise((res) => {
        const tx = db.transaction('catalog', 'readonly');
        const req = tx.objectStore('catalog').get(String(branchId));
        req.onsuccess = () => res(req.result?.products || null);
        req.onerror = () => res(null);
      });
    },

    async enqueueSale(payload) {
      const client_id = payload.client_id || `off-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
      payload.client_id = client_id;
      const db = await openDb();
      await new Promise((res, rej) => {
        const tx = db.transaction('queue', 'readwrite');
        tx.objectStore('queue').put({ client_id, payload, createdAt: Date.now() });
        tx.oncomplete = res;
        tx.onerror = () => rej(tx.error);
      });
      const q = lsGet(QUEUE_KEY, []);
      if (!q.find((x) => x.client_id === client_id)) {
        q.push({ client_id, payload, createdAt: Date.now() });
        lsSet(QUEUE_KEY, q);
      }
      return client_id;
    },

    async getQueue() {
      return lsGet(QUEUE_KEY, []);
    },

    async removeFromQueue(client_id) {
      const q = lsGet(QUEUE_KEY, []).filter((x) => x.client_id !== client_id);
      lsSet(QUEUE_KEY, q);
      try {
        const db = await openDb();
        await new Promise((res) => {
          const tx = db.transaction('queue', 'readwrite');
          tx.objectStore('queue').delete(client_id);
          tx.oncomplete = res;
        });
      } catch (_) {}
    },

    async syncQueue(syncUrl) {
      if (!navigator.onLine) return { synced: 0, pending: (await this.getQueue()).length };
      const queue = await this.getQueue();
      let synced = 0;
      for (const item of queue) {
        try {
          const r = await fetch(syncUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(item.payload),
          });
          const j = await r.json();
          if (j.status === 'success' || j.success) {
            await this.removeFromQueue(item.client_id);
            synced++;
          }
        } catch (_) {}
      }
      return { synced, pending: (await this.getQueue()).length };
    },

    async fetchCatalog(url, branchId) {
      if (!navigator.onLine) return this.getCatalog(branchId);
      try {
        const r = await fetch(`${url}?branch_id=${branchId}`);
        const j = await r.json();
        if (j.success && j.data) {
          await this.cacheCatalog(branchId, j.data);
          return j.data;
        }
      } catch (_) {}
      return this.getCatalog(branchId);
    },

    updateStatusBadge() {
      const q = lsGet(QUEUE_KEY, []);
      let className, html;
      if (!navigator.onLine) {
        className = 'text-xs px-2 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-200';
        html = '<i class="fa-solid fa-wifi-slash ml-1"></i> دون اتصال';
      } else if (q.length > 0) {
        className = 'text-xs px-2 py-1 rounded-full bg-orange-100 text-orange-800 border border-orange-200';
        html = `<i class="fa-solid fa-cloud-arrow-up ml-1"></i> ${q.length} بانتظار المزامنة`;
      } else {
        className = 'text-xs px-2 py-1 rounded-full bg-green-50 text-green-700 border border-green-100';
        html = '<i class="fa-solid fa-circle ml-1 text-green-500 text-[8px]"></i> متصل';
      }
      ['offline-status-badge', 'offline-status-badge-mobile'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
          el.className = className;
          el.innerHTML = html;
        }
      });
    },
  };
})();

window.addEventListener('online', () => {
  OfflineStore.updateStatusBadge();
  if (typeof window.posUltraSync === 'function') window.posUltraSync();
});
window.addEventListener('offline', () => OfflineStore.updateStatusBadge());
document.addEventListener('DOMContentLoaded', () => OfflineStore.updateStatusBadge());
