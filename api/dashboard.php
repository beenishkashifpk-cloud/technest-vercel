<?php
require __DIR__ . '/_lib.php';
if (!is_authed()) redirect('/login');

// ---------- Add / Update / Delete (plain PHP form posts, no API) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $a = $_POST['action'] ?? '';
  try {
    $pdo = db();
    if ($a === 'delete') {
      $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
      $msg = 'Product deleted.';
    } elseif ($a === 'add' || $a === 'update') {
      $d = [];
      foreach (['sku','name','category','brand','price','stock','rating','description','status'] as $f) $d[$f] = trim($_POST[$f] ?? '');
      foreach (['sku','name','category','brand','price','stock','rating','status'] as $f)
        if ($d[$f] === '') throw new RuntimeException('Please fill in all required fields.');
      if (!is_numeric($d['price']) || !is_numeric($d['stock']) || !is_numeric($d['rating']))
        throw new RuntimeException('Price, stock and rating must be numbers.');
      $img = $_POST['image_url'] ?? '';
      if ($img !== '' && !preg_match('/^data:image\/(jpeg|png|webp|gif);base64,[A-Za-z0-9+\/=]++$/', $img))
        throw new RuntimeException('Invalid image.');
      $vals = [$d['sku'], $d['name'], $d['category'], $d['brand'], $d['price'], $d['stock'], $d['rating'], $img, $d['description'], $d['status']];
      if ($a === 'add') {
        $pdo->prepare('INSERT INTO products (sku,name,category,brand,price,stock,rating,image_url,description,status)
                       VALUES (?,?,?,?,CAST(? AS NUMERIC),CAST(? AS INT),CAST(? AS NUMERIC),?,?,?)')->execute($vals);
        $msg = 'Product added.';
      } else {
        $vals[] = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE products SET sku=?, name=?, category=?, brand=?, price=CAST(? AS NUMERIC), stock=CAST(? AS INT),
                       rating=CAST(? AS NUMERIC), image_url=COALESCE(NULLIF(?, ''), image_url), description=?, status=? WHERE id=?")->execute($vals);
        $msg = 'Product updated.';
      }
    } else { throw new RuntimeException('Unknown action.'); }
    redirect('/dashboard?ok=' . urlencode($msg));
  } catch (PDOException $ex) {
    redirect('/dashboard?err=' . urlencode($ex->getCode() === '23505' ? 'SKU already exists.' : 'Database error: ' . $ex->getMessage()));
  } catch (RuntimeException $ex) {
    redirect('/dashboard?err=' . urlencode($ex->getMessage()));
  }
}

// ---------- Read ----------
$products = []; $loadError = '';
try { $products = db()->query('SELECT * FROM products ORDER BY id DESC')->fetchAll(); }
catch (Throwable $ex) { $loadError = $ex->getMessage(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php page_head('Admin Dashboard — TechNest'); ?>
<link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark sticky-top shadow-sm">
  <div class="container py-1">
    <span class="navbar-brand d-flex align-items-center gap-2 fw-bold mb-0"><i class="bi bi-box-seam text-primary-emphasis"></i> TechNest Admin</span>
    <div class="d-flex gap-2">
      <a href="/" target="_blank" class="btn btn-outline-light btn-sm"><i class="bi bi-shop me-1"></i><span class="d-none d-sm-inline">View Store</span></a>
      <a href="/logout" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right me-1"></i><span class="d-none d-sm-inline">Logout</span></a>
    </div>
  </div>
</nav>

<main class="container py-4">
  <?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?= e($_GET['ok']) ?></div><?php endif; ?>
  <?php if (!empty($_GET['err'])): ?><div class="alert alert-danger"><?= e($_GET['err']) ?></div><?php endif; ?>
  <?php if ($loadError): ?><div class="alert alert-danger">Database error: <?= e($loadError) ?></div><?php endif; ?>

  <section class="card shadow-sm border overflow-hidden rounded-3">
    <header class="card-header bg-primary text-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-4">
      <h1 class="h4 mb-0">Products</h1>
      <button class="btn btn-light text-primary fw-semibold" id="btnAdd">+ Add Product</button>
    </header>
    <div class="card-body p-3 p-md-4">
      <div class="table-responsive">
        <table id="tbl" class="table table-hover align-middle w-100">
          <thead class="table-light">
            <tr><th>ID</th><th>SKU</th><th>Name</th><th>Category</th><th>Brand</th><th>Price</th><th>Stock</th><th>Rating</th><th>Image</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td><?= (int)$p['id'] ?></td>
              <td class="font-monospace small"><?= e($p['sku']) ?></td>
              <td><strong><?= e($p['name']) ?></strong></td>
              <td><?= e($p['category']) ?></td>
              <td><?= e($p['brand']) ?></td>
              <td data-order="<?= e($p['price']) ?>">$<?= number_format((float)$p['price'], 2) ?></td>
              <td><?= (int)$p['stock'] ?></td>
              <td>★ <?= e($p['rating']) ?></td>
              <td><?php if ($p['image_url']): ?><img src="<?= e($p['image_url']) ?>" width="44" height="44" class="rounded border object-fit-cover" alt=""><?php endif; ?></td>
              <td><span class="badge rounded-pill bg-<?= $p['status'] === 'Active' ? 'success' : 'secondary' ?>"><?= e($p['status']) ?></span></td>
              <td class="text-nowrap">
                <button type="button" class="btn btn-sm btn-warning btn-edit"
                  data-p="<?= e(json_encode(array_diff_key($p, ['image_url' => 1, 'created_at' => 1]))) ?>">Edit</button>
                <form method="post" action="/dashboard" class="d-inline" onsubmit="return confirm('Delete this product? It will disappear from the store.')">
                  <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button class="btn btn-sm btn-danger">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</main>

<div class="modal fade" id="modal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="post" action="/dashboard" class="modal-content overflow-hidden rounded-3">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalTitle">Add Product</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" name="action" id="action" value="add">
        <input type="hidden" name="id" id="id">
        <input type="hidden" name="image_url" id="image_url">
        <div class="row g-3">
          <div class="col-sm-6"><label class="form-label fw-semibold small">SKU</label><input class="form-control" name="sku" id="sku" placeholder="TN-AUD-101" required></div>
          <div class="col-sm-6"><label class="form-label fw-semibold small">Product Name</label><input class="form-control" name="name" id="name" required></div>
          <div class="col-sm-6"><label class="form-label fw-semibold small">Category</label>
            <select class="form-select" name="category" id="category"><option>Audio</option><option>Wearables</option><option>Peripherals</option><option>Accessories</option><option>Power</option></select></div>
          <div class="col-sm-6"><label class="form-label fw-semibold small">Brand</label><input class="form-control" name="brand" id="brand" required></div>
          <div class="col-sm-4"><label class="form-label fw-semibold small">Price ($)</label><input type="number" step="0.01" min="0" class="form-control" name="price" id="price" required></div>
          <div class="col-sm-4"><label class="form-label fw-semibold small">Stock</label><input type="number" min="0" class="form-control" name="stock" id="stock" required></div>
          <div class="col-sm-4"><label class="form-label fw-semibold small">Rating (0-5)</label><input type="number" step="0.1" min="0" max="5" class="form-control" name="rating" id="rating" required></div>
          <div class="col-sm-8"><label class="form-label fw-semibold small">Product Image <span class="text-secondary fw-normal">(choose from your device)</span></label>
            <input type="file" class="form-control" id="image" accept="image/*">
            <img id="preview" class="mt-2 rounded border d-none object-fit-cover" width="90" height="90" alt=""></div>
          <div class="col-sm-4"><label class="form-label fw-semibold small">Status</label>
            <select class="form-select" name="status" id="status"><option>Active</option><option>Inactive</option></select></div>
          <div class="col-12"><label class="form-label fw-semibold small">Description</label><textarea class="form-control" name="description" id="description" rows="3"></textarea></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
const fields = ['sku','name','category','brand','price','stock','rating','description','status'];
const modal = new bootstrap.Modal('#modal');
$('#tbl').DataTable({
  order: [[0, 'desc']],
  columnDefs: [{ orderable: false, targets: [8, 10] }],
  language: { searchPlaceholder: 'Search products, SKU, brand...' }
});

const setPreview = s => s ? $('#preview').attr('src', s).removeClass('d-none') : $('#preview').addClass('d-none').attr('src', '');

// shrink the chosen image so it can be stored in the database
function shrink(file, max = 600) {
  return new Promise(resolve => {
    const img = new Image();
    img.onload = () => {
      const r = Math.min(1, max / Math.max(img.width, img.height));
      const c = document.createElement('canvas');
      c.width = Math.round(img.width * r); c.height = Math.round(img.height * r);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      resolve(c.toDataURL('image/jpeg', 0.8));
    };
    img.src = URL.createObjectURL(file);
  });
}
$('#image').on('change', async function () {
  if (!this.files[0]) return;
  const d = await shrink(this.files[0]);
  $('#image_url').val(d); setPreview(d);
});

$('#btnAdd').on('click', () => {
  $('#modalTitle').text('Add Product'); $('#action').val('add'); $('#id').val('');
  fields.forEach(f => $('#' + f).val(''));
  $('#category,#status').each(function () { this.selectedIndex = 0; });
  $('#image_url').val(''); $('#image').val(''); setPreview('');
  modal.show();
});

$('#tbl tbody').on('click', '.btn-edit', function () {
  const d = $(this).data('p');
  $('#modalTitle').text('Edit Product'); $('#action').val('update'); $('#id').val(d.id);
  fields.forEach(f => $('#' + f).val(d[f]));
  $('#image_url').val(''); $('#image').val('');           // empty = keep the old image
  setPreview($(this).closest('tr').find('img').attr('src') || '');
  modal.show();
});
</script>
</body>
</html>
