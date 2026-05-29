import { db } from '../db.js';
import { stockStatus } from '../utils/stock.js';

export function logInventoryChange({
  productId,
  employeeId,
  actionType,
  qtyBefore,
  qtyAfter,
  reason = null,
  referenceType = null,
  referenceId = null,
}) {
  db.prepare(`
    INSERT INTO inventory_log (product_id, employee_id, action_type, qty_before, qty_after, reason, reference_type, reference_id)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
  `).run(productId, employeeId ?? null, actionType, qtyBefore, qtyAfter, reason, referenceType, referenceId);
}

export function updateProductQuantity(productId, newQty, meta) {
  const before = db.prepare('SELECT quantity FROM products WHERE id = ?').get(productId);
  if (!before) throw new Error('المنتج غير موجود');
  db.prepare('UPDATE products SET quantity = ? WHERE id = ?').run(newQty, productId);
  logInventoryChange({
    productId,
    employeeId: meta.employeeId,
    actionType: meta.actionType,
    qtyBefore: before.quantity,
    qtyAfter: newQty,
    reason: meta.reason,
    referenceType: meta.referenceType,
    referenceId: meta.referenceId,
  });
}

export function mapProductRow(row) {
  if (!row) return null;
  const category = row.category_name || row.category || 'عام';
  return {
    ...row,
    category,
    stock_status: stockStatus(row.quantity, row.safety_threshold),
  };
}

export function getProducts(search = '') {
  let sql = `
    SELECT p.*, c.name AS category_name, s.name AS supplier_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN suppliers s ON p.supplier_id = s.id
  `;
  const params = [];
  if (search.trim()) {
    sql += ` WHERE p.name LIKE ? OR p.barcode LIKE ? OR c.name LIKE ?`;
    const like = `%${search.trim()}%`;
    params.push(like, like, like);
  }
  sql += ' ORDER BY p.name';
  return db.prepare(sql).all(...params).map(mapProductRow);
}
