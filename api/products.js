const sql = require('../lib/db');
const { isAuthed } = require('../lib/auth');

module.exports = async (req, res) => {
  try {
    if (req.method === 'GET') {
      if (req.query.scope === 'public') {
        const rows = await sql`SELECT * FROM products WHERE status = 'Active' ORDER BY id DESC`;
        return res.json({ data: rows });
      }
      if (!isAuthed(req)) return res.status(401).json({ ok: false, msg: 'Login required' });
      return res.json({ data: await sql`SELECT * FROM products ORDER BY id DESC` });
    }

    if (req.method !== 'POST') return res.status(405).json({ ok: false });
    if (!isAuthed(req)) return res.status(401).json({ ok: false, msg: 'Login required' });

    const b = req.body || {};
    const img = b.image_url || '';

    if (b.action === 'add') {
      await sql`INSERT INTO products (sku,name,category,brand,price,stock,rating,image_url,description,status)
        VALUES (${b.sku}, ${b.name}, ${b.category}, ${b.brand}, ${b.price}::numeric, ${b.stock}::int,
                ${b.rating}::numeric, ${img}, ${b.description || ''}, ${b.status})`;
    } else if (b.action === 'update') {
      await sql`UPDATE products SET sku=${b.sku}, name=${b.name}, category=${b.category}, brand=${b.brand},
        price=${b.price}::numeric, stock=${b.stock}::int, rating=${b.rating}::numeric,
        image_url=COALESCE(NULLIF(${img}, ''), image_url),
        description=${b.description || ''}, status=${b.status} WHERE id=${b.id}::int`;
    } else if (b.action === 'delete') {
      await sql`DELETE FROM products WHERE id=${b.id}::int`;
    } else {
      return res.status(400).json({ ok: false, msg: 'Unknown action' });
    }
    res.json({ ok: true });
  } catch (e) {
    const dup = e.code === '23505';
    res.status(dup ? 400 : 500).json({ ok: false, msg: dup ? 'SKU already exists' : e.message });
  }
};
