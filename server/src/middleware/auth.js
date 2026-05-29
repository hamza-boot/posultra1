import jwt from 'jsonwebtoken';

const JWT_SECRET = process.env.JWT_SECRET || 'posultra-dev-secret-change-in-production';

export function signToken(payload) {
  return jwt.sign(payload, JWT_SECRET, { expiresIn: '12h' });
}

export function authRequired(req, res, next) {
  const header = req.headers.authorization;
  if (!header?.startsWith('Bearer ')) {
    return res.status(401).json({ success: false, message: 'يجب تسجيل الدخول' });
  }
  try {
    req.user = jwt.verify(header.slice(7), JWT_SECRET);
    next();
  } catch {
    return res.status(401).json({ success: false, message: 'انتهت الجلسة' });
  }
}

export function requirePermission(...keys) {
  return (req, res, next) => {
    const perms = req.user?.permissions || [];
    const ok = keys.some((k) => perms.includes(k));
    if (!ok) {
      return res.status(403).json({ success: false, message: 'ليس لديك صلاحية لهذا الإجراء' });
    }
    next();
  };
}
