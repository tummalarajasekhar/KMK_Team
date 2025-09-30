<?php
require_once("header.php");
require_once("nav.php");
require_once("../functions.php");

// Fetch dropdowns
$branches = exeSql("SELECT branch_id, branch_name FROM branches");
$vendors  = exeSql("SELECT vendor_id, vendor_name FROM vendors");
$taxTypes = exeSql("SELECT * FROM tax_types");
$gstSlabs = exeSql("SELECT * FROM gst_slabs");
$po_id = $_POST['po_id'] ?? null;


if($po_id) {
    $po = getSubject("purchase_orders","po_id=$po_id")[0];
    // print_r($po);
    $items = exeSql("SELECT * FROM purchase_order_items WHERE po_id=$po_id");
} else {
    $po = null;
    $items = [];
}
?>
<section class="container-fluid section">
  <div class="row g-4">
    <div class="col-md-12">
      <div class="card shadow-sm border-0">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
          <span>Create Purchase Order</span>
          <a href="purchase_order_view.php" class="btn btn-danger">View Purchase Orders</a>
        </div>
        <!-- <div class="card-header bg-success text-white">Create Purchase Order</div> -->
        <div class="card-body">
<form id="poForm">
    <input type="hidden" name="po_id" value="<?= $po_id ?? '' ?>">

    <div class="row mb-3">
        <div class="col-md-4">
            <label>PO Number</label>
            <input type="text" name="po_number" class="form-control" 
                   value="<?= $po['order_number'] ?? '' ?>" readonly>
        </div>
        <div class="col-md-4">
            <label>Branch</label>
            <select name="branch_id" class="form-select" disabled>
                <option value="">Select Branch</option>
                <?php foreach($branches as $b): ?>
                    <option value="<?= $b['branch_id'] ?>" <?= isset($po['branch_id']) && $po['branch_id']==$b['branch_id'] ? 'selected':'' ?>>
                        <?= $b['branch_name'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label>Vendor</label>
            <select name="vendor_id" class="form-select" disabled>
                <option value="">Select Vendor</option>
                <?php foreach($vendors as $v): ?>
                    <option value="<?= $v['vendor_id'] ?>" <?= isset($po['vendor_id']) && $po['vendor_id']==$v['vendor_id'] ? 'selected':'' ?>>
                        <?= $v['vendor_name'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <label>PO Date</label>
            <input type="date" name="po_date" class="form-control" 
                   value="<?= $po['po_date'] ?? '' ?>" readonly>
        </div>
        <div class="col-md-4">
            <label>Expected Delivery</label>
            <input type="date" name="expected_delivery_date" class="form-control" 
                   value="<?= $po['expected_delivery_date'] ?? '' ?>" readonly>
        </div>
        <div class="col-md-4">
            <label>Transportation (₹)</label>
            <input type="number" step="0.01" name="transportation" class="form-control" 
                   value="<?= $po['transportation'] ?? 0 ?>" readonly>
        </div>
    </div>

    <h5>Items</h5>
    <table class="table table-bordered" id="itemsTable">
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Discount %</th>
                <th>Discount ₹</th>
                <th>Tax Type</th>
                <th>GST Slab</th>
                <th>Tax ₹</th>
                <th>Subtotal ₹</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="itemsTableBody">
            <?php if(!empty($items)): 
                $i=0;
                foreach($items as $it): $i++; ?>
                <tr data-item-id="<?= $it['item_id'] ?>">
                    <td><?= getField("items", $it['item_id'], "item_name", "item_id"); ?><input type="hidden" name="items[<?= $i ?>][item_id]" value="<?= $it['item_id'] ?>"></td>
                    <td><input type="number" step="0.01" name="items[<?= $i ?>][quantity]" class="form-control item-quantity" value="<?= $it['quantity'] ?>" readonly></td>
                    <td><input type="number" step="0.01" name="items[<?= $i ?>][unit_price]" class="form-control item-unit-price" value="<?= $it['unit_price'] ?>" readonly></td>
                    <td><input type="number" step="0.01" name="items[<?= $i ?>][discount_percentage]" class="form-control item-discount-pct" value="<?= $it['discount_percentage'] ?>" readonly></td>
                    <td><input type="number" step="0.01" name="items[<?= $i ?>][discount_amount]" class="form-control item-discount-amt" value="<?= $it['discount_amount'] ?>" readonly></td>
                    <td>
                        <select name="items[<?= $i ?>][tax_type]" class="form-select item-tax-type">
                            <option value="">Select Tax Type</option>
                            <?php foreach($taxTypes as $t): ?>
                                <option value="<?= $t['tax_type_id'] ?>" <?= $it['tax_type_id']==$t['tax_type_id']?'selected':'' ?>>
                                    <?= $t['tax_type_name'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select name="items[<?= $i ?>][gst_slab]" class="form-select item-gst-slab">
                            <option value="">Select GST Slab</option>
                            <?php foreach($gstSlabs as $g): ?>
                                <option value="<?= $g['gst_slab_id'] ?>" <?= $it['gst_slab_id']==$g['gst_slab_id']?'selected':'' ?>>
                                    <?= $g['rate'] ?>%
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="number" step="0.01" name="items[<?= $i ?>][tax_amount]" class="form-control item-tax-amt" value="<?= $it['tax_amount'] ?>" readonly></td>
                    <td><input type="number" step="0.01" name="items[<?= $i ?>][subjective_amount]" class="form-control item-sub-amt" value="<?= $it['subjective_amount'] ?>" readonly></td>
                    <td>
                        
                        <!-- <button type="button" class="btn btn-info btn-sm viewItemBtn">Get Data</button> -->
                        <button type="button" class="btn btn-danger btn-sm removeItemBtn">Remove</button>
                        
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <button type="button" class="btn btn-primary" id="addItemRowBtn">Add Item</button>

    <div class="mt-3">
        <label>Total Amount (₹)</label>
        <input type="number" step="0.01" name="total_amount" class="form-control" 
               value="<?= $po['total_amount'] ?? 0 ?>" readonly>
    </div>
    <button type="submit" class="btn btn-success mt-3">Update PO </button>
</form>
     </div>
      </div>
    </div>
  </div>
</section>
<script>
$(document).ready(function() {
    let itemCount = $('#itemsTableBody tr').length;
    const gstSlabs = <?= json_encode($gstSlabs) ?>;
const taxTypes = <?= json_encode($taxTypes) ?>;
function populateGST(row) {
    const selectedTaxId = parseInt(row.find('.item-tax-type').val()) || 0;
    const gstSelect = row.find('.item-gst-slab');
    gstSelect.empty().append('<option value="">Select GST Slab</option>');

    gstSlabs.forEach(g => {
        if (g.tax_type_id === selectedTaxId) {
            gstSelect.append(`<option value="${g.gst_slab_id}">${g.rate}%</option>`);
        }
    });

    // Restore previously selected GST if it exists
    const currentGstId = row.find('.item-gst-slab').data('selected') || '';
    if(currentGstId) gstSelect.val(currentGstId);
}


    // Initialize existing rows
    $('#itemsTableBody tr').each(function() {
    const row = $(this);

    // Store current GST selection
    const selectedGst = row.find('.item-gst-slab').val();
    row.find('.item-gst-slab').data('selected', selectedGst);

    // Filter GST options based on tax type
    populateGST(row);

    // Attach change event
    row.find('.item-tax-type').on('change', function() {
        populateGST(row);
        calculateRow(row);
    });
});

    // Add row dynamically
    $('#addItemRowBtn').on('click', function() {
        itemCount++;
        const row = $(`
          <tr data-item-id="">
            <td><input type="text" name="items[${itemCount}][item_name]" class="form-control"></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][quantity]" class="form-control item-quantity"></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][unit_price]" class="form-control item-unit-price"></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][discount_percentage]" class="form-control item-discount-pct"></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][discount_amount]" class="form-control item-discount-amt" readonly></td>
            <td>
              <select name="items[${itemCount}][tax_type]" class="form-select item-tax-type">
                <option value="">Select Tax Type</option>
                <?php foreach($taxTypes as $t): ?>
                <option value="<?= $t['tax_type_id'] ?>"><?= $t['tax_type_name'] ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <select name="items[${itemCount}][gst_slab]" class="form-select item-gst-slab">
                <option value="">Select GST Slab</option>
              </select>
            </td>
            <td><input type="number" step="0.01" name="items[${itemCount}][tax_amount]" class="form-control item-tax-amt" readonly></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][subjective_amount]" class="form-control item-sub-amt" readonly></td>
            <td>
              <button type="button" class="btn btn-info btn-sm viewItemBtn">Get Data</button>
              <button type="button" class="btn btn-danger btn-sm removeItemBtn">Remove</button>
            </td>
          </tr>`);

        // Attach change event for dynamic row tax type
        row.find('.item-tax-type').on('change', function() {
            populateGST(row);
            calculateRow(row);
        });

        $('#itemsTableBody').append(row);
    });

    // Remove row
    $(document).on('click', '.removeItemBtn', function() {
        $(this).closest('tr').remove();
        recalcTotal();
    });

    // View row data
    $(document).on('click', '.viewItemBtn', function() {
        const row = $(this).closest('tr');
        const itemData = {
            quantity: row.find('.item-quantity').val(),
            unit_price: row.find('.item-unit-price').val(),
            discount_pct: row.find('.item-discount-pct').val(),
            discount_amt: row.find('.item-discount-amt').val(),
            tax_type: row.find('.item-tax-type').val(),
            gst_slab: row.find('.item-gst-slab').val(),
            tax_amt: row.find('.item-tax-amt').val(),
            subtotal: row.find('.item-sub-amt').val(),
        };
        console.log("Row Data:", itemData);
        alert("Check console for row data");
    });

    // Auto calculate
    $(document).on('input change', '.item-quantity, .item-unit-price, .item-discount-pct, .item-tax-type, .item-gst-slab', function() {
        const row = $(this).closest('tr');
        calculateRow(row);
        recalcTotal();
    });

    function calculateRow(row) {
        const qty = parseFloat(row.find('.item-quantity').val()) || 0;
        const price = parseFloat(row.find('.item-unit-price').val()) || 0;
        const discountPct = parseFloat(row.find('.item-discount-pct').val()) || 0;
        let discountAmt = (qty * price) * (discountPct / 100);
        row.find('.item-discount-amt').val(discountAmt.toFixed(2));

        const taxable = (qty * price) - discountAmt;

        // GST %
        const gstPct = parseFloat(row.find('.item-gst-slab option:selected').text()) || 0;
        const taxAmt = taxable * (gstPct/100);
        row.find('.item-tax-amt').val(taxAmt.toFixed(2));

        const subtotal = taxable + taxAmt;
        row.find('.item-sub-amt').val(subtotal.toFixed(2));
    }

    function recalcTotal() {
        let total = 0;
        $('.item-sub-amt').each(function() {
            total += parseFloat($(this).val()) || 0;
        });
        $('input[name="total_amount"]').val(total.toFixed(2));
    }

    // Submit form
    $('#poForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'update');
        $.ajax({
            url: './api/purchase_order_api.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if(res.status === 'success') {
                    showAlert('PO updated successfully', 'success');
                    $('#poModal').modal('hide');
                    $('#poTable').DataTable().ajax.reload();
                } else {
                    showAlert('Error: ' + res.message, 'danger');
                }
            },
            error: function(_, __, err) {
                showAlert('Failed to update PO: ' + err, 'danger');
            }
        });
    });
});
</script>
