<?php
// vendors.php
require_once(__DIR__ . '/../functions.php');

// Fetch vendors (newest first)
$vendors = exeSql("
    SELECT vendor_id, vendor_name, email, phone, status, account_number, ifsc
    FROM vendors
    ORDER BY vendor_id DESC
");

// Helpers
function h($v){ return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function nf($n){ return number_format((float)$n, 2, '.', ''); }
function sum_col(array $rows, string $key){
    $sum = 0.0;
    foreach ($rows as $r) { $sum += (float)($r[$key] ?? 0); }
    return $sum;
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Vendors</title>

<!-- Bootstrap CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.10/css/dataTables.bootstrap5.min.css">

<style>
/* Table general styling */
.items-table { width: 100%; font-size: 0.85rem; border-collapse: collapse; }
.items-table th, .items-table td { padding: 4px; border: 1px solid #ccc; text-align: center; white-space: nowrap; }
.items-table tfoot td { font-weight: 700; background: #f8f9fa; }
.table-responsive { overflow-x: auto; }
.action-btns a { margin-right: 5px; }
.dataTables_wrapper .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }

/* ✅ Header color change */
table thead th {
    background-color: #cfe2ff !important;
    color: #000; /* text color for contrast */
}
</style>
</head>
<body class="bg-light">

<?php include 'nav.php'; ?> <!-- Navbar -->

<div class="container-fluid p-4">
    <h2 class="mb-4 ">Vendors List </h2>
    <div class="table-responsive">
        <table id="vendorsTable" class="table table-bordered table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th class="text-center">Vendor ID</th>
                    <th class="text-center">Vendor Name</th>
                    <th class="text-center">Email</th>
                    <th class="text-center">Phone</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Account Number</th>
                    <th class="text-center">IFSC</th>
                    <th class="text-center">Details</th>
                    <th class="text-center">Total Bill</th>
                    <th class="text-center">Total Paid</th>
                    <th class="text-center">Due</th>
                    <th class="text-center">Add Item</th>
                    <th class="text-center">Update Amount Paid</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($vendors)): $i=1; ?>
                    <?php foreach ($vendors as $v): ?>
                        <?php
                            $vid = $i++;
                            $items = $vid ? exeSql("
                                SELECT item_id, item_name, item_code, quantity, price, tax_percentage, date_added, amount_paid, balance_amount, remark
                                FROM vendor_items
                                WHERE vendor_id = {$vid}
                                ORDER BY date_added DESC, item_id DESC
                            ") : [];

                            $detail_total_due = 0.0;
                            $computed_rows = [];
                            foreach ($items as $it) {
                                $qty  = (float)($it['quantity'] ?? 0);
                                $price = (float)($it['price'] ?? 0);
                                $tax   = (float)($it['tax_percentage'] ?? 0);
                                $amount = $qty * $price * (1 + ($tax / 100.0));
                                $paid   = (float)($it['amount_paid'] ?? 0);
                                $row_due = isset($it['balance_amount']) ? (float)$it['balance_amount'] : ($amount - $paid);
                                $detail_total_due += $row_due;
                                $computed_rows[] = ['total_amount'=>$amount,'amount_paid'=>$paid,'balance_amount'=>$it['balance_amount'] ?? null];
                            }

                            $total_bill = sum_col($computed_rows,'total_amount');
                            $total_paid = sum_col($computed_rows,'amount_paid');
                            $has_balance_col = !empty($computed_rows) && array_key_exists('balance_amount',$computed_rows[0]);
                            $due = $has_balance_col ? sum_col($computed_rows,'balance_amount') : ($total_bill-$total_paid);
                        ?>
                        <tr>
                            <td><?= h($vid) ?></td>
                            <td><?= h($v['vendor_name']) ?></td>
                            <td><?php if(!empty($v['email'])): ?><a href="mailto:<?= h($v['email']) ?>"><?= h($v['email']) ?></a><?php endif; ?></td>
                            <td><?= h($v['phone']) ?></td>
                            <td><?= h($v['status']) ?></td>
                            <td><?= h($v['account_number']) ?></td>
                            <td><?= h($v['ifsc']) ?></td>
                            <td>
                                <div class="table-responsive">
                                    <table class="items-table table table-bordered table-sm mb-0">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Item Code</th>
                                                <th>Qty</th>
                                                <th>Unit Price</th>
                                                <th>Tax (%)</th>
                                                <th>Total Amount</th>
                                                <th>Amount Paid</th>
                                                <th>Due Amount</th>
                                                <th>Date Added</th>
                                                <th>Remark</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if(!empty($items)): foreach($items as $it): ?>
                                                <?php
                                                    $qty  = (float)($it['quantity'] ?? 0);
                                                    $price = (float)($it['price'] ?? 0);
                                                    $tax   = (float)($it['tax_percentage'] ?? 0);
                                                    $amount = $qty*$price*(1+($tax/100));
                                                    $paid = (float)($it['amount_paid'] ?? 0);
                                                    $row_due = isset($it['balance_amount']) ? (float)$it['balance_amount'] : ($amount-$paid);
                                                ?>
                                                <tr>
                                                    <td><?= h($it['item_name'] ?? '') ?></td>
                                                    <td><?= h($it['item_code'] ?? '') ?></td>
                                                    <td><?= h($it['quantity'] ?? '') ?></td>
                                                    <td><?= h(nf($it['price'] ?? 0)) ?></td>
                                                    <td><?= h(nf($it['tax_percentage'] ?? 0)) ?></td>
                                                    <td><?= h(nf($amount)) ?></td>
                                                    <td><?= h(nf($paid)) ?></td>
                                                    <td><?= h(nf($row_due)) ?></td>
                                                    <td><?= h($it['date_added'] ?? '') ?></td>
                                                    <td><?= h($it['remark'] ?? '') ?></td>
                                                </tr>
                                            <?php endforeach; else: ?>
                                                <tr><td colspan="10" class="text-muted">No items</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="9" class="text-end">Total Due Amount:</td>
                                                <td><?= h(nf($detail_total_due)) ?></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </td>
                            <td><?= h(nf($total_bill)) ?></td>
                            <td><?= h(nf($total_paid)) ?></td>
                            <td><?= h(nf($due)) ?></td>
                            <td><a class="btn btn-sm btn-success" href="vendor_items.php?vendor_id=<?= h($vid) ?>">Add Item</a></td>
                            <td><a class="btn btn-sm btn-primary" href="vendor_pay.php?vendor_id=<?= h($vid) ?>">Update Paid Amount Now</a></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="13" class="text-center">No vendors found</td></tr>
                    <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net@1.13.10/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.10/js/dataTables.bootstrap5.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    new DataTable('#vendorsTable', {
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'desc']],
        scrollX: true
    });
});
</script>
</body>
</html>
