const sql = require('../lib/db');
const { sha256, makeToken, cookie } = require('../lib/auth');

module.exports = async (req, res) => {
  if (req.method !== 'POST') return res.status(405).json({ ok: false });
  try {
    const { username = '', password = '' } = req.body || {};
    const rows = await sql`SELECT id FROM admins WHERE username = ${String(username).trim()} AND password = ${sha256(String(password))}`;
    if (!rows.length) return res.status(401).json({ ok: false, msg: 'Invalid username or password. Please verify your admin credentials.' });
    res.setHeader('Set-Cookie', cookie(makeToken(rows[0].id), 86400));
    res.json({ ok: true });
  } catch (e) {
    res.status(500).json({ ok: false, msg: 'Database error: ' + e.message });
  }
};
