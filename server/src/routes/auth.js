import { Router } from 'express';
import bcrypt from 'bcryptjs';
import { db } from '../db.js';
import { signToken, authRequired } from '../middleware/auth.js';
import { PERMISSIONS } from '../constants/permissions.js';

const router = Router();

router.post('/login', (req, res) => {
  const { username, password } = req.body;
  if (!username || !password) {
    return res.status(400).json({ success: false, message: 'أدخل اسم المستخدم وكلمة المرور' });
  }
  const emp = db.prepare(
    'SELECT * FROM employees WHERE username = ? AND is_active = 1'
  ).get(username.trim());
  if (!emp || !bcrypt.compareSync(password, emp.password_hash)) {
    return res.status(401).json({ success: false, message: 'بيانات الدخول غير صحيحة' });
  }
  const permissions = db.prepare(
    'SELECT permission_key FROM employee_permissions WHERE employee_id = ?'
  ).all(emp.id).map((r) => r.permission_key);

  const token = signToken({ id: emp.id, name: emp.name, username: emp.username, permissions });
  res.json({
    success: true,
    token,
    user: { id: emp.id, name: emp.name, username: emp.username, permissions },
    permissionLabels: PERMISSIONS,
  });
});

router.get('/me', authRequired, (req, res) => {
  const emp = db.prepare('SELECT id, name, username FROM employees WHERE id = ?').get(req.user.id);
  res.json({ success: true, user: { ...emp, permissions: req.user.permissions } });
});

export default router;
