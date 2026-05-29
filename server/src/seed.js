import bcrypt from 'bcryptjs';
import { db, initSchema } from './db.js';
import { ALL_PERMISSION_KEYS } from './constants/permissions.js';

initSchema();

const existing = db.prepare('SELECT id FROM employees WHERE username = ?').get('admin');
if (existing) {
  console.log('البيانات موجودة مسبقاً — admin / admin123');
  process.exit(0);
}

const hash = bcrypt.hashSync('admin123', 10);
const ins = db.prepare(
  'INSERT INTO employees (name, username, password_hash, is_active) VALUES (?, ?, ?, 1)'
).run('مدير النظام', 'admin', hash);
const id = ins.lastInsertRowid;

const permIns = db.prepare(
  'INSERT INTO employee_permissions (employee_id, permission_key) VALUES (?, ?)'
);
for (const key of ALL_PERMISSION_KEYS) {
  permIns.run(id, key);
}

db.prepare(`INSERT INTO categories (name) VALUES ('عام'), ('مشروبات'), ('بقالة')`).run();
db.prepare(`INSERT INTO suppliers (name, phone) VALUES ('مورد عام', '0600000000')`).run();

console.log('تم إنشاء قاعدة البيانات');
console.log('تسجيل الدخول: admin / admin123');
