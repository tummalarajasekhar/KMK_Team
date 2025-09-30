<?php
// clients.php
require_once(__DIR__ . '/../functions.php');

// Fetch clients
$rows = exeSql("SELECT * FROM clients ORDER BY client_id DESC");

// Escape helper
function h($v){ return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

// Numeric formatter helpers
function nf($n){ return number_format((float)$n, 2, '.', ''); }
function sum_col(array $rows, string $key){
    $sum = 0.0;
    foreach ($rows as $r) { $sum += (float)($r[$key] ?? 0); }
    return $sum;
}

// (Optional) You don't need this if nav.php calculates it itself,
// but leaving here doesn't hurt other logic.
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Clients</title>

<!-- Bootstrap CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.10/css/dataTables.bootstrap5.min.css">

<style>
.items-table { width: 100%; font-size: 0.85rem; border-collapse: collapse; }
.items-table th, .items-table td { padding: 4px; border: 1px solid #ccc; text-align: center; white-space: nowrap; }
.items-table tfoot td { font-weight: 700; background: #f8f9fa; }
.table-responsive { overflow-x: auto; }
.action-btns a { margin-right: 5px; }
.dataTables_wrapper .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
</style>
</head>
<body class="bg-light">

<?php include 'nav.php'; ?> <!-- ✅ Reusable navbar -->

<div class="container-fluid p-4">
    <h2 class="mb-4 text-center">Clients</h2>
    <div class="table-responsive">
        <table id="clientsTable" class="table table-bordered table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Client S.No</th>
                    <th>Client Name</th>
                    <th>Company Name</th>
                    <th>City</th>
                    <th>State</th>
                    <th>Address</th>
                    <th>Pin Code</th>
                    <th>Mobile Number</th>
                    <th>Email</th>
                    <th>Billing Address</th>
                    <th>Shipping Address</th>
                    <th>Details</th>
                    <th>Total Bill</th>
                    <th>Total Paid</th>
                    <th>Due</th>
                    <th>Add Item</th>
                    <th>Update Paid Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows)): $i=1;?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= $i;  $i++;?></td>
                         
                            <td><?= h($r['client_name']) ?></td>
                            <td><?= h($r['company_name']) ?></td>
                            <td><?= h($r['city']) ?></td>
                            <td><?= h($r['state']) ?></td>
                            <td><?= h($r['address']) ?></td>
                            <td><?= h($r['pin_code']) ?></td>
                            <td><?= h($r['mobile_number']) ?></td>
                            <td>
                                <?php if (!empty($r['email'])): ?>
                                    <a href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a>
                                <?php endif; ?>
                            </td>
                            <td><?= h($r['billing_address']) ?></td>
                            <td><?= h($r['shipping_address']) ?></td>

                            <!-- Details column (items table) -->
                            <td>
                                <div class="table-responsive">
                                    <?php
                                    $cid = (int)($r['client_id'] ?? 0);
                                    $items = $cid ? exeSql("SELECT * FROM client_items WHERE client_id = {$cid}") : [];
                                    $detail_total_due = 0.0;
                                    ?>
                                    <table class="items-table table table-bordered table-sm mb-0">
                                        <thead class="table-secondary">
                                            <tr>
                                                <th>Item</th>
                                                <th>Item Code</th>
                                                <th>Qty</th>
                                                <th>Unit Price</th>
                                                <th>Tax (%)</th>
                                                <th>Total Amount</th>
                                                <th>Amount Paid</th>
                                                <th>Due Amount</th>
                                                <th>Remark</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($items)): ?>
                                                <?php foreach ($items as $it): ?>
                                                    <?php
                                                    $row_due = isset($it['balance_amount'])
                                                        ? (float)$it['balance_amount']
                                                        : ((float)($it['total_amount'] ?? 0) - (float)($it['amount_paid'] ?? 0));
                                                    $detail_total_due += $row_due;
                                                    ?>
                                                    <tr>
                                                        <td><?= h($it['item_name'] ?? '') ?></td>
                                                        <td><?= h($it['item_code'] ?? '') ?></td>
                                                        <td><?= h($it['quantity'] ?? '') ?></td>
                                                        <td><?= h(($it['unit_price'] ?? $it['price'] ?? '')) ?></td>
                                                        <td><?= h($it['Tax_percentage'] ?? '0') ?></td>
                                                        <td><?= h(nf($it['total_amount'] ?? 0)) ?></td>
                                                        <td><?= h(nf($it['amount_paid'] ?? 0)) ?></td>
                                                        <td><?= h(nf($row_due)) ?></td>
                                                        <td><?= h($it['remark'] ?? '') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr><td colspan="9" class="text-muted">No items</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="8" class="text-end">Total Due Amount:</td>
                                                <td><?= h(nf($detail_total_due)) ?></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </td>

                            <!-- Totals across all items for this client -->
                            <?php
                                $total_bill = sum_col($items ?? [], 'total_amount');
                                $total_paid = sum_col($items ?? [], 'amount_paid');
                                $has_balance_col = !empty($items) && array_key_exists('balance_amount', $items[0]);
                                $due = $has_balance_col ? sum_col($items, 'balance_amount') : ($total_bill - $total_paid);
                            ?>
                            <td><?= h(nf($total_bill)) ?></td>
                            <td><?= h(nf($total_paid)) ?></td>
                            <td><?= h(nf($due)) ?></td>

                            <!-- Action buttons -->
                            <td><a class="btn btn-sm btn-success" href="client_items.php?client_id=<?= h($r['client_id']) ?>">Add Item</a></td>
                            <td><a class="btn btn-sm btn-primary" href="client_pay.php?client_id=<?= h($r['client_id']) ?>">Update Paid Amount Now</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="17" class="text-center">No clients found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- jQuery -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.jsdelivr.net/npm/datatables.net@1.13.10/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.10/js/dataTables.bootstrap5.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = new DataTable('#clientsTable', {
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'desc']],
        scrollX: true,
        dom: '<"top-bar"lf>rtip'
    });

    // Add Client button injected into DataTables toolbar
    const btn = document.createElement('a');
    btn.href = "clients_create.php";
    btn.className = "btn btn-primary";
    btn.textContent = "Add Client";

    document.querySelector('.top-bar').prepend(btn);
});
</script>

</body>
</html>
