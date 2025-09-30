<?php
// vendor_pay.php — payments against vendor_items (amount_paid + remark)
session_start();

// Dev errors (disable in prod)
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
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width,initial-scale=1.0" />
<title>Apply Payment for Vendor</title>
<style>
  body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0}
  .page-wrap{padding:20px}
  .container{max-width:900px;margin:0 auto;background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.1)}
  .card-header{font-size:20px;background:#198754;color:#fff;padding:10px;border-radius:8px}
  .form-group{margin-bottom:16px}
  .form-group label{font-weight:bold;display:block;margin-bottom:6px}
  .form-group input,.form-group select{width:100%;padding:10px;border-radius:6px;border:1px solid #ddd;font-size:14px}
  .actions{display:flex;gap:12px}
  .btn{padding:10px 16px;background:#0d6efd;color:#fff;border:none;border-radius:6px;cursor:pointer;text-decoration:none}
  .btn.secondary{background:#6c757d}
  .error,.note{padding:10px;border-radius:6px;margin-bottom:12px}
  .error{background:#ffe5e5;color:#c00;display:none;white-space:pre-wrap}
  .note{background:#eef7ff;color:#084298}
  table{width:100%;border-collapse:collapse;margin-top:16px}
  th,td{padding:8px;border-bottom:1px solid #eee;text-align:left}
</style>
</head>
<body>

<?php include 'nav.php'; ?>

<div class="page-wrap">
  <div class="container">
    <div class="card-header">Apply Payment for Vendor</div>
    <div class="card-body">
      <div id="msg" class="error"></div>

      <form id="payForm" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <input type="hidden" name="vendor_id" value="<?= $vendorId ?>">

        <div class="form-group">
          <label for="item_row_id">Select Item (for this vendor)</label>
          <select id="item_row_id" name="item_id" required>
            <option value="">Loading items…</option>
          </select>
                    <span><small>*Select the item you want to apply payment against.</small></span>

        </div>

        <div class="form-group">
          <label for="payable">Payable (Balance/Due) Amount</label>
          <input type="number" id="payable" step="0.01" min="0" readonly>
        </div>

        <div class="form-group">
          <label for="amount">Amount to Pay</label>
          <input type="number" id="amount" name="amount" step="0.01" min="0" value="0.00" required>
          <span><small> *Enter Paid Amount </small></span>

        </div>

        <div class="form-group">
          <label for="remark">Remark</label>
          <input type="text" id="remark" name="remark" maxlength="255" placeholder="optional note">
        </div>

        <div class="actions">
          <button type="submit" class="btn">Apply Payment</button>
          <a class="btn secondary" href="vendor.php">Cancel</a>
        </div>
      </form>

      <h3 style="margin-top:24px;">Recent Items & Payments (this vendor)</h3>
      <div class="note">Shows current totals from <code>vendor_items</code>: amount paid & remaining balance.</div>
      <table>
        <thead>
          <tr>
            <th>Item</th>
            <th>Qty</th>
            <th>Total (incl. tax)</th>
            <th>Paid</th>
            <th>Balance</th>
            <th>Remark</th>
          </tr>
        </thead>
        <tbody id="rowsTbody"></tbody>
      </table>
    </div>
  </div>
</div>

<script>
const apiBase = 'api/vendor_pay_api.php';
const vendorId = <?= $vendorId ?>;

const $ = id => document.getElementById(id);
const msgBox = $('msg');

function showMsg(text){
  if (!text) { msgBox.style.display = 'none'; msgBox.textContent = ''; return; }
  msgBox.textContent = text;
  msgBox.style.display = 'block';
}
function fmt2(n){ return (isFinite(n)? Number(n).toFixed(2): '0.00'); }

async function readJSONorText(res){
  const text = await res.text();
  try { return { ok:true, json: JSON.parse(text) }; }
  catch { return { ok:false, text }; }
}

async function loadItemsDropdown(){
  try{
    const res = await fetch(`${apiBase}?action=getVendorItemsForPay&vendor_id=${vendorId}&ts=${Date.now()}`);
    const parsed = await readJSONorText(res);
    if (!parsed.ok) { showMsg("Invalid JSON while loading items:\n"+parsed.text); return; }
    const json = parsed.json;
    if (json.status !== 'success'){ showMsg(json.message || 'Could not load items.'); return; }
    const sel = $('item_row_id');
    sel.innerHTML = `<option value="">Select item…</option>`;
    json.data.forEach(r=>{
      const o = document.createElement('option');
      o.value = r.item_id;
      o.textContent = `${r.item_name} — Bal: ${fmt2(r.balance_amount)}`;
      sel.appendChild(o);
    });
  }catch{
    showMsg('Network error while loading items.');
  }
}

$('item_row_id').addEventListener('change', async function(){
  const id = this.value;
  if(!id){ $('payable').value='0.00'; $('amount').value='0.00'; $('remark').value=''; return; }
  try{
    const res = await fetch(`${apiBase}?action=getItemPayable&vendor_id=${vendorId}&item_id=${encodeURIComponent(id)}&ts=${Date.now()}`);
    const parsed = await readJSONorText(res);
    if (!parsed.ok) { showMsg("Invalid JSON while fetching item details:\n"+parsed.text); return; }
    const json = parsed.json;
    if (json.status !== 'success'){ showMsg(json.message || 'Could not fetch item details.'); return; }
    $('payable').value = fmt2(json.data.balance_amount);
    $('amount').value = fmt2(json.data.balance_amount);
    $('remark').value = json.data.remark || '';
  }catch{
    showMsg('Network error while fetching item details.');
  }
});

async function loadVendorItemsTable(){
  try{
    const res = await fetch(`${apiBase}?action=listItemsSummary&vendor_id=${vendorId}&ts=${Date.now()}`);
    const parsed = await readJSONorText(res);
    if (!parsed.ok) { showMsg("Invalid JSON while loading table:\n"+parsed.text); return; }
    const json = parsed.json;
    if (json.status !== 'success'){ showMsg(json.message || 'Could not load table.'); return; }
    const tbody = $('rowsTbody');
    tbody.innerHTML = '';
    json.data.forEach(r=>{
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${r.item_name}</td>
        <td>${r.quantity}</td>
        <td>${fmt2(r.total_amount)}</td>
        <td>${fmt2(r.amount_paid)}</td>
        <td>${fmt2(r.balance_amount)}</td>
        <td>${r.remark ? r.remark : ''}</td>
      `;
      tbody.appendChild(tr);
    });
  }catch{
    showMsg('Network error while loading table.');
  }
}

$('payForm').addEventListener('submit', async (e)=>{
  e.preventDefault();
  showMsg('');
  const form = new FormData(e.target);
  form.append('action','applyPayment');
  try{
    const res = await fetch(apiBase, { method:'POST', body: form });
    const parsed = await readJSONorText(res);
    if (!parsed.ok) { showMsg("Invalid JSON on apply:\n"+parsed.text); return; }
    const json = parsed.json;
    if (json.status !== 'success'){ showMsg(json.message || 'Failed to apply payment'); return; }
    window.location.href = "vendor.php";
  }catch{
    showMsg('Network error. Please try again.');
  }
});

(async function init(){
  await loadItemsDropdown();
  await loadVendorItemsTable();
})();
</script>
</body>
</html>
