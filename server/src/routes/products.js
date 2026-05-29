import { Router } from 'express';
import { db } from '../db.js';
import { authRequired, requirePermission } from '../middleware/auth.js';
import { getProducts, mapProductRow, logInventoryChange, updateProductQuantity } from '../services/inventory.js';
import { roundMoney } from '../utils/stock.js';

const router = Router();
router.use(authRequired);

router.get('/', requirePermission('view_inventory'), (req, res) => {
  res.json({ success: true, data: getProducts(req.query.search || '') });
});

router.get('/barcode/:code', requirePermission('view_inventory', 'use_pos', 'add_products'), (req, res) => {
  const row = db.prepare(`
    SELECT p.*, c.name AS category_name, s.name AS supplier_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    WHERE p.barcode = ?
  `).get(req.params.code.trim());
  if (!row) return res.json({ success: true, exists: false });
  res.json({ success: true, exists: true, data: mapProductRow(row) });
});

router.post('/', requirePermission('add_products'), (req, res) => {
  const b = req.body;
  const existing = db.prepare('SELECT id, quantity FROM products WHERE barcode = ?').get(b.barcode?.trim());
  try {
    if (existing) {
      const addQty = parseInt(b.quantity, 10) || 0;
      const newQty = existing.quantity + addQty;
      db.prepare(`
        UPDATE products SET purchase_price = ?, wholesale_price = COALESCE(?, wholesale_price),
        retail_price = COALESCE(?, retail_price), quantity = ?
        WHERE id = ?
      `).run(
        roundMoney(b.purchase_price),
        b.wholesale_price != null ? roundMoney(b.wholesale_price) : null,
        b.retail_price != null ? roundMoney(b.retail_price) : null,
        newQty,
        existing.id
      );
      logInventoryChange({
        productId: existing.id,
        employeeId: req.user.id,
        actionType: 'شراء',
        qtyBefore: existing.quantity,
        qtyAfter: newQty,
        reason: 'إضافة مخزون — منتج موجود',
        referenceType: 'manual_add',
      });
      return res.json({ success: true, message: 'تم تحديث المخزون', id: existing.id });
    }

    let categoryId = b.category_id;
    if (!categoryId && b.category) {
      db.prepare('INSERT OR IGNORE INTO categories (name) VALUES (?)').run(b.category.trim());
      categoryId = db.prepare('SELECT id FROM categories WHERE name = ?').get(b.category.trim())?.id;
    }

    const r = db.prepare(`
      INSERT INTO products (name, barcode, category_id, supplier_id, purchase_price, wholesale_price, retail_price, quantity, safety_threshold)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    `).run(
      b.name.trim(),
      b.barcode.trim(),
      categoryId || null,
      b.supplier_id || null,
      roundMoney(b.purchase_price),
      roundMoney(b.wholesale_price),
      roundMoney(b.retail_price),
      parseInt(b.quantity, 10) || 0,
      parseInt(b.safety_threshold, 10) || 5
    );
    const id = r.lastInsertRowid;
    logInventoryChange({
      productId: id,
      employeeId: req.user.id,
      actionType: 'تعديل يدوي',
      qtyBefore: 0,
      qtyAfter: parseInt(b.quantity, 10) || 0,
      reason: 'إضافة منتج جديد',
      referenceType: 'product_create',
      referenceId: id,
    });
    res.json({ success: true, message: 'تم إضافة المنتج', id });
  } catch (e) {
    res.status(400).json({ success: false, message: e.message });
  }
});

router.put('/:id', requirePermission('edit_inventory'), (req, res) => {
  const b = req.body;
  const cur = db.prepare('SELECT * FROM products WHERE id = ?').get(req.params.id);
  if (!cur) return res.status(404).json({ success: false, message: 'غير موجود' });

  const newQty = b.quantity != null ? parseInt(b.quantity, 10) : cur.quantity;
  if (newQty !== cur.quantity) {
    updateProductQuantity(cur.id, newQty, {
      employeeId: req.user.id,
      actionType: 'تعديل يدوي',
      reason: 'تعديل يدوي للكمية',
      referenceType: 'product_edit',
      referenceId: cur.id,
    });
  }

  db.prepare(`
    UPDATE products SET name=?, category_id=?, supplier_id=?, purchase_price=?, wholesale_price=?, retail_price=?, safety_threshold=?
    WHERE id=?
  `).run(
    b.name ?? cur.name,
    b.category_id ?? cur.category_id,
    b.supplier_id ?? cur.supplier_id,
    roundMoney(b.purchase_price ?? cur.purchase_price),
    roundMoney(b.wholesale_price ?? cur.wholesale_price),
    roundMoney(b.retail_price ?? cur.retail_price),
    b.safety_threshold ?? cur.safety_threshold,
    cur.id
  );
  res.json({ success: true, message: 'تم التحديث' });
});

router.delete('/:id', requirePermission('delete_products'), (req, res) => {
  db.prepare('DELETE FROM products WHERE id = ?').run(req.params.id);
  res.json({ success: true, message: 'تم الحذف' });
});

router.get('/meta/categories', (req, res) => {
  res.json({ success: true, data: db.prepare('SELECT * FROM categories ORDER BY name').all() });
});

router.get('/meta/suppliers', (req, res) => {
  res.json({ success: true, data: db.prepare('SELECT * FROM suppliers ORDER BY name').all() });
});

export default router;
