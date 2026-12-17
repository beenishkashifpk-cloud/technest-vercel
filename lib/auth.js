const crypto = require('crypto');
const secret = () => process.env.AUTH_SECRET || process.env.DATABASE_URL || 'dev-secret';
const sign = p => crypto.createHmac('sha256', secret()).update(p).digest('base64url');

exports.sha256 = s => crypto.createHash('sha256').update(s).digest('hex');

exports.makeToken = id => {
  const p = Buffer.from(JSON.stringify({ id, exp: Date.now() + 864e5 })).toString('base64url');
  return p + '.' + sign(p);
};

exports.isAuthed = req => {
  const m = (req.headers.cookie || '').match(/(?:^|;\s*)session=([^;]+)/);
  if (!m) return false;
  const [p, s] = m[1].split('.');
  if (!p || !s) return false;
  const good = sign(p);
  if (s.length !== good.length || !crypto.timingSafeEqual(Buffer.from(s), Buffer.from(good))) return false;
  try { return JSON.parse(Buffer.from(p, 'base64url').toString()).exp > Date.now(); } catch { return false; }
};

exports.cookie = (v, age) => `session=${v}; HttpOnly; Secure; SameSite=Lax; Path=/; Max-Age=${age}`;
