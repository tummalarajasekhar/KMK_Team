<?php
session_start();
if (!isset($_SESSION['userId'])) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../functions.php'; // exeSql($sql)

function h($v){ return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function moneyf($n){ return number_format((float)$n, 2, '.', ''); }

/* ================== Vendors Query ================== */
$sqlVendors = "
    SELECT
        v.vendor_id,
        v.vendor_name,
        v.email,
        v.phone,
        vb.total_bill,
        vb.total_paid,
        vb.balance
    FROM vendors v
    LEFT JOIN vendor_bills vb
           ON vb.vendor_id = v.vendor_id
    LEFT JOIN vendor_bills newer
           ON newer.vendor_id = vb.vendor_id
          AND (
                newer.last_updated > vb.last_updated
                OR (newer.last_updated = vb.last_updated AND newer.bill_id > vb.bill_id)
              )
    WHERE newer.vendor_id IS NULL
    ORDER BY v.vendor_id DESC
";
$vendorData = exeSql($sqlVendors) ?: [];

/* ================== Clients Query ================== */
$sqlClients = "
    SELECT
        c.client_id,
        c.client_name,
        c.company_name,
        c.email,
        c.mobile_number,
        cb.total_bill,
        cb.total_paid,
        cb.balance
    FROM clients c
    LEFT JOIN client_bills cb
           ON cb.client_id = c.client_id
    LEFT JOIN client_bills newer
           ON newer.client_id = cb.client_id
          AND (
                newer.last_updated > cb.last_updated
                OR (newer.last_updated = cb.last_updated AND newer.bill_id > cb.bill_id)
              )
    WHERE newer.client_id IS NULL
    ORDER BY c.client_id DESC
";
$clientData = exeSql($sqlClients) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Finance Dashboard</title>

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
</head>
<body class="bg-gray-50">

<?php include 'nav.php'; ?>

<section class="container mx-auto mt-10 px-4">

    <!-- Vendors Section -->
    <div class="mb-10">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-semibold">Vendor Dashboard</h2>
            <a href="vendor.php" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded shadow">
                View Vendors
            </a>
        </div>

        <div class="overflow-x-auto bg-white rounded shadow">
            <table id="vendorsTable" class="min-w-full divide-y divide-gray-200 display">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-4 py-2 text-left text-gray-700">Vendor Name</th>
                        <th class="px-4 py-2 text-left text-gray-700">Email</th>
                        <th class="px-4 py-2 text-left text-gray-700">Phone</th>
                        <th class="px-4 py-2 text-right text-gray-700">Total Bill</th>
                        <th class="px-4 py-2 text-right text-gray-700">Total Paid</th>
                        <th class="px-4 py-2 text-right text-gray-700">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($vendorData)): ?>
                        <?php foreach ($vendorData as $v): ?>
                            <tr class="border-b">
                                <td class="px-4 py-2"><?= h($v['vendor_name']) ?></td>
                                <td class="px-4 py-2"><?= h($v['email']) ?></td>
                                <td class="px-4 py-2"><?= h($v['phone']) ?></td>
                                <td class="px-4 py-2 text-right"><?= moneyf($v['total_bill'] ?? 0) ?></td>
                                <td class="px-4 py-2 text-right"><?= moneyf($v['total_paid'] ?? 0) ?></td>
                                <td class="px-4 py-2 text-right"><?= moneyf($v['balance'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-4 py-2 text-center text-gray-500">No vendor data found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Clients Section -->
    <div>
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-semibold">Client Dashboard</h2>
            <a href="clients.php" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded shadow">
                View Clients
            </a>
        </div>

        <div class="overflow-x-auto bg-white rounded shadow">
            <table id="clientsTable" class="min-w-full divide-y divide-gray-200 display">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-4 py-2 text-left text-gray-700">Client Name</th>
                        <th class="px-4 py-2 text-left text-gray-700">Company Name</th>
                        <th class="px-4 py-2 text-left text-gray-700">Email</th>
                        <th class="px-4 py-2 text-left text-gray-700">Phone Number</th>
                        <th class="px-4 py-2 text-right text-gray-700">Total Amount</th>
                        <th class="px-4 py-2 text-right text-gray-700">Total Paid</th>
                        <th class="px-4 py-2 text-right text-gray-700">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($clientData)): ?>
                        <?php foreach ($clientData as $c): ?>
                            <tr class="border-b">
                                <td class="px-4 py-2"><?= h($c['client_name']) ?></td>
                                <td class="px-4 py-2"><?= h($c['company_name']) ?></td>
                                <td class="px-4 py-2"><?= h($c['email']) ?></td>
                                <td class="px-4 py-2"><?= h($c['mobile_number']) ?></td>
                                <td class="px-4 py-2 text-right"><?= moneyf($c['total_bill'] ?? 0) ?></td>
                                <td class="px-4 py-2 text-right"><?= moneyf($c['total_paid'] ?? 0) ?></td>
                                <td class="px-4 py-2 text-right"><?= moneyf($c['balance'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="px-4 py-2 text-center text-gray-500">No client data found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</section>

<script>
$(document).ready(function() {
    $('#vendorsTable').DataTable({
        pageLength: 10,
        lengthChange: true,
        ordering: true,
        order: [[0, 'asc']],
        responsive: true,
        dom: 'Bfrtip',
        buttons: [
            { extend: 'excelHtml5', text: 'Excel', className: 'bg-green-500 hover:bg-green-600 text-white py-1 px-3 rounded' },
            { extend: 'csvHtml5',   text: 'CSV',   className: 'bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded' },
            { extend: 'print',      text: 'Print', className: 'bg-gray-500 hover:bg-gray-600 text-white py-1 px-3 rounded' }
        ]
    });

    $('#clientsTable').DataTable({
        pageLength: 10,
        lengthChange: true,
        ordering: true,
        order: [[0, 'asc']],
        responsive: true,
        dom: 'Bfrtip',
        buttons: [
            { extend: 'excelHtml5', text: 'Excel', className: 'bg-green-500 hover:bg-green-600 text-white py-1 px-3 rounded' },
            { extend: 'csvHtml5',   text: 'CSV',   className: 'bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded' },
            { extend: 'print',      text: 'Print', className: 'bg-gray-500 hover:bg-gray-600 text-white py-1 px-3 rounded' }
        ]
    });
});
</script>
</body>
</html>
