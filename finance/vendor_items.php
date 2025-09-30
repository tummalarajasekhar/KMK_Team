<?php
// vendor_items.php — FRONTEND (uses api/vendor_items_api.php + get_item_details.php)
session_start();

// Dev errors (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_GET['vendor_id']) || !ctype_digit($_GET['vendor_id'])) {
    echo 'Invalid vendor_id.';
    exit;
}
$vendorId = (int)$_GET['vendor_id'];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Item for Vendor</title>
<style>
  body{font-family:Arial,sans-serif;background:#f4f4f4;padding:20px;margin:0}
  .container{max-width:900px;margin:20px auto;background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.1)}
  .card-header{font-size:20px;background:#0d6efd;color:#fff;padding:10px;border-radius:8px}
  .form-group{margin-bottom:16px}
  .form-group label{font-weight:bold;display:block;margin-bottom:6px}
  .form-group select,.form-group input{width:100%;padding:10px;border-radius:6px;border:1px solid #ddd;font-size:14px}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .actions{display:flex;gap:12px}
  .btn{padding:10px 16px;background:#ff9800;color:#fff;border:none;border-radius:6px;cursor:pointer}
  .btn.secondary{background:#6c757d}
  .error,.note{padding:10px;border-radius:6px;margin-bottom:12px}
  .error{background:#ffe5e5;color:#c00;display:none;white-space:pre-wrap}
  .note{background:#eef7ff;color:#084298}
  table{width:100%;border-collapse:collapse;margin-top:16px}
  th,td{padding:8px;border-bottom:1px solid #eee;text-align:left}
</style>
</head>
<body>

<?php include 'nav.php'; ?> <!-- ✅ Navbar included -->

<div class="container">
  <div class="card-header">Add Item for Vendor</div>
  <div class="card-body">
    <div id="msg" class="error"></div>

    <form id="addForm" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
      <input type="hidden" name="vendor_id" value="<?= $vendorId ?>">

      <div class="form-group">
        <label for="item_id">Select Item</label>
        <select id="item_id" name="item_id" required>
          <option value="">Loading items...</option>
        </select>
      </div>

      <div class="form-group">
        <label for="item_code">Item Code</label>
        <input type="text" id="item_code" name="item_code" readonly>
      </div>

      <div class="grid">
        <div class="form-group">
          <label for="quantity">Quantity</label>
          <input type="number" id="quantity" name="quantity" value="1" min="1" required>
        </div>
        <div class="form-group">
          <label for="unit_price">Unit Price</label>
          <input type="number" id="unit_price" name="unit_price" step="0.01" min="0" value="0" required>
        </div>
      </div>

      <div class="grid">
        <div class="form-group">
          <label for="tax_percentage">Tax Percentage</label>
          <input type="number" id="tax_percentage" name="tax_percentage" step="0.01" min="0" value="0" required>
        </div>
        <div class="form-group">
          <label for="total_preview">Total (incl. tax)</label>
          <input type="text" id="total_preview" readonly value="0.00">
        </div>
      </div>

      <div class="actions">
        <button type="submit" class="btn">Add Item</button>
        <a class="btn secondary" href="vendor.php?vendor_id=<?= $vendorId ?>">Cancel</a>
      </div>
    </form>

    <h3 style="margin-top:24px;">Recent Items for this Vendor</h3>
    <div class="note">This table refreshes after you add an item.</div>
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Item</th>
          <th>Code</th>
          <th>Qty</th>
          <th>Price</th>
          <th>Tax %</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody id="itemsTbody"></tbody>
    </table>
  </div>
</div>

<script>
const apiBase = 'api/vendor_items_api.php';
const detailsEndpoint = 'get_item_details.php';
const vendorId = <?= $vendorId ?>;

const sel = id => document.getElementById(id);
const msgBox = sel('msg');

function showMsg(text){
  if (!text) { msgBox.style.display = 'none'; msgBox.textContent = ''; return; }
  msgBox.textContent = text;
  msgBox.style.display = 'block';
}
function fmt2(n){ return (isFinite(n)? Number(n).toFixed(2): '0.00'); }

function updateTotal(){
  const q = parseFloat(sel('quantity').value || 0);
  const p = parseFloat(sel('unit_price').value || 0);
  const t = parseFloat(sel('tax_percentage').value || 0);
  const total = q * p * (1 + t/100);
  sel('total_preview').value = fmt2(total);
}
['quantity','unit_price','tax_percentage'].forEach(id => {
  sel(id).addEventListener('input', updateTotal);
});

async function readJSONorText(res){
  const text = await res.text();
  try { return { ok:true, json: JSON.parse(text) }; }
  catch { return { ok:false, text }; }
}

async function loadItemsDropdown(){
  try {
    const res = await fetch(`${apiBase}?action=getActiveItems&ts=${Date.now()}`);
    const parsed = await readJSONorText(res);
    if (!parsed.ok) { showMsg("Invalid JSON while loading items:\n"+parsed.text); return; }
    const json = parsed.json;
    if (json.status !== 'success') { showMsg(json.message || 'Could not load items.'); return; }
    const select = sel('item_id');
    select.innerHTML = `<option value="">Select Item</option>`;
    json.data.forEach(it => {
      const opt = document.createElement('option');
      opt.value = it.item_id;
      opt.textContent = it.item_name;
      select.appendChild(opt);
    });
  } catch {
    showMsg('Network error while loading items.');
  }
}

async function loadVendorItems(){
  try {
    const res = await fetch(`${apiBase}?action=getVendorItems&vendor_id=${vendorId}&ts=${Date.now()}`);
    const parsed = await readJSONorText(res);
    if (!parsed.ok) { showMsg("Invalid JSON while loading vendor items:\n"+parsed.text); return; }
    const json = parsed.json;
    if (json.status !== 'success') { showMsg(json.message || 'Could not load vendor items.'); return; }
    const tbody = sel('itemsTbody');
    tbody.innerHTML = '';
    json.data.forEach(r => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${r.date_added ?? ''}</td>
        <td>${r.item_name ?? ''}</td>
        <td>${r.item_code ?? ''}</td>
        <td>${r.quantity ?? ''}</td>
        <td>${fmt2(r.price)}</td>
        <td>${fmt2(r.tax_percentage)}</td>
        <td>${fmt2(r.total_amount)}</td>
      `;
      tbody.appendChild(tr);
    });
  } catch {
    showMsg('Network error while loading vendor items.');
  }
}

sel('item_id').addEventListener('change', async function(){
  const id = this.value;
  if(!id){ sel('item_code').value=''; return; }
  try{
    const res = await fetch(`${detailsEndpoint}?item_id=${encodeURIComponent(id)}&ts=${Date.now()}`);
    const parsed = await readJSONorText(res);
    if (!parsed.ok) { showMsg("Invalid JSON while fetching details:\n"+parsed.text); return; }
    const data = parsed.json;
    if (data.error) throw new Error(data.error);
    sel('item_code').value = data.item_code || '';
    if (data.tax_percentage != null) sel('tax_percentage').value = data.tax_percentage;
    updateTotal();
  }catch{
    showMsg('Could not fetch item details.');
    sel('item_code').value='';
  }
});

sel('addForm').addEventListener('submit', async (e)=>{
  e.preventDefault();
  showMsg('');
  const form = new FormData(e.target);
  form.append('action','create');
  try{
    const res = await fetch(apiBase, { method:'POST', body: form });
    const parsed = await readJSONorText(res);
    if (!parsed.ok) { showMsg("Invalid JSON on insert:\n"+parsed.text); return; }
    const json = parsed.json;
    if(json.status !== 'success'){ showMsg(json.message || 'Failed to add item'); return; }
    // ✅ Redirect to vendor.php instead of staying here
    window.location.href = `vendor.php?vendor_id=${vendorId}&added=1`;
  }catch{
    showMsg('Network error. Please try again.');
  }
});

(async function init(){
  await loadItemsDropdown();
  await loadVendorItems();
  updateTotal();
})();
</script>
</body>
</html>
