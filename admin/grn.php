<?php
require_once("header.php");
require_once("nav.php");
?>
<section class="container-fluid section">
    <div class="row g-4">
        <div class="col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white">Create Goods Received Note (GRN)</div>
                <div class="card-body">
                    <form id="grnForm">
                        <div class="row g-4">
                            <!-- Vendor -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select id="vendor" name="vendor_id" class="form-select select2">
                                        <option value="">Select Vendor</option>
                                    </select>
                                    <label for="vendor">Vendor</label>
                                </div>
                            </div>

                            <!-- Purchase Order -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select id="purchaseOrder" name="po_id" class="form-select select2" required>
                                        <option value="">Select PO</option>
                                    </select>
                                    <label for="purchaseOrder">Purchase Order</label>
                                </div>
                            </div>

                            <!-- GRN Date -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="date" id="grnDate" name="grn_date" class="form-control" required>
                                    <label for="grnDate">GRN Date</label>
                                </div>
                            </div>
                            
              
                            <!-- Invoice Date -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="date" id="invoiceDate" name="invoice_date" class="form-control" required>
                                    <label for="invoiceDate">Invoice Date</label>
                                </div>
                            </div>

                            <!-- Invoice Number -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="text" id="invoiceNumber" name="invoice_number" class="form-control" required>
                                    <label for="invoiceNumber">Invoice Number</label>
                                </div>
                            </div>

                            <!-- Total Amount -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <input type="number" id="totalAmount" name="total_amount" class="form-control" readonly>
                                    <label for="totalAmount">Total Amount (₹)</label>
                                </div>
                            </div>
<!-- Discount Amount -->
              <div class="col-md-4">
                <div class="form-floating">
                  <input type="number" step="0.01" min="0" inputmode="decimal"
                    id="discountAmount" name="discount_amount"
                    class="form-control" placeholder="Discount Amount">
                  <label for="discountAmount">Discount Amount(₹)</label>
                </div>
              </div>

              <!-- Transportation -->
              <div class="col-md-4">
                <div class="form-floating">
                  <input type="number" step="0.01" id="transportation" name="transportation" class="form-control" placeholder="Transportation">
                  <label for="transportation">Transportation Charges(₹)</label>
                </div>
              </div>

                            <!-- Remarks -->
                            <div class="col-md-12">
                                <div class="form-floating">
                                    <textarea id="remarks" name="remarks" class="form-control" placeholder="Remarks"></textarea>
                                    <label for="remarks">Remarks</label>
                                </div>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <table id="itemsTable" class="table mt-4 table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th>Received Qty</th>
                                    <th>Unit Price</th>
                                    <th>Discount %</th>
                                    <th>Discount Amt</th>
                                    <th>Tax Type</th>
                                    <th>GST %</th>
                                    <th>Tax Amt</th>
                                    <th>Line Total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="itemsTableBody"></tbody>
                        </table>

                        <!-- Document Upload -->
                        <div class="mt-4">
                            <h5>Document Upload</h5>
                            <div class="mb-3">
                                <input type="file" id="documentUpload" name="document_upload" class="form-control" accept=".png,.jpg,.jpeg,.pdf" required>
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" id="resetBtn" class="btn btn-secondary">Reset</button>
                            <button type="submit" class="btn btn-success">Create GRN</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
$(document).ready(function() {
    const today = new Date().toISOString().split('T')[0];
    $('#grnDate').val(today);
    $('#invoiceDate').val(today);

    let taxTypes = [], gstSlabs = [];

    // Load Tax Types & GST Slabs once
    $.getJSON('./api/tax_api.php', function(res) {
        if (res.status === 'success') {
            taxTypes = res.data.tax_types;
            gstSlabs = res.data.gst_slabs;
        }
    });

    // Load Vendors
    $.getJSON('./api/vendors_api.php?action=list', function(res) {
        const vendorSelect = $('#vendor');
        vendorSelect.empty().append('<option value="">Select Vendor</option>');
        res.data.forEach(v => vendorSelect.append(`<option value="${v.vendor_id}">${v.vendor_name}</option>`));
    });

    // Load POs when vendor selected
    $('#vendor').on('change', function() {
        const vendorId = $(this).val();
        const purchaseSelect = $('#purchaseOrder');
        purchaseSelect.empty().append('<option value="">Select PO</option>');
        if (!vendorId) return;
        $.getJSON('./api/purchase_order_api.php?action=list', { vendor_id: vendorId }, function(res) {
            res.data.forEach(p => purchaseSelect.append(`<option value="${p.po_id}">${p.order_number}</option>`));
        });
    });

    // Load Items when PO selected
   // Load Items when PO selected
$('#purchaseOrder').on('change', function() {
    const poId = $(this).val();
    $('#itemsTableBody').empty();
    if (!poId) return;
    $.post('./api/purchase_order_api.php', { action: 'getByPO', po_id: poId }, function(res) {
        if (res.status === 'success') {
            let count = 0;
            res.data.forEach(item => {
                count++;
                const row = $(`
                    <tr>
                        <td>
                            <input type="hidden" name="items[${count}][item_id]" value="${item.item_id}">
                            ${item.item_name}
                        </td>
                        <td><input type="number" name="items[${count}][quantity]" class="form-control item-quantity" value="${item.quantity}" min="1" ></td>
                        <td><input type="number" name="items[${count}][unit_price]" class="form-control item-unit-price" value="${item.unit_price}"></td>
                        <td><input type="number" name="items[${count}][discount_pct]" class="form-control item-discount-pct" value="${item.discount_percentage||0}"></td>
                        <td><input type="number" name="items[${count}][discount_amt]" class="form-control item-discount-amt" value="${item.discount_amount||0}" readonly></td>
                        <td>
                            <select name="items[${count}][tax_type]" class="form-select item-tax-type">
                                <option value="">Select Tax Type</option>
                            </select>
                        </td>
                        <td>
                            <select name="items[${count}][gst_slab]" class="form-select item-gst-slab">
                                <option value="">Select GST Slab</option>
                            </select>
                        </td>
                        <td><input type="number" name="items[${count}][tax_amt]" class="form-control item-tax-amt" value="0" readonly></td>
                        <td><input type="number" name="items[${count}][line_total]" class="form-control item-line-total" value="0" readonly></td>
                        <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
                    </tr>
                `);

                // Populate tax types
                taxTypes.forEach(t => {
                    row.find('.item-tax-type').append(`<option value="${t.tax_type_id}">${t.tax_type_name}</option>`);
                });

                // Select default tax type from API response
                if (item.tax_type_id) {
                    row.find('.item-tax-type').val(item.tax_type_id);
                }

                // Populate GST slabs for this tax type
                const gstSelect = row.find('.item-gst-slab');
                gstSlabs.forEach(g => {
                    if (g.tax_type_id == item.tax_type_id) {
                        gstSelect.append(`<option value="${g.gst_slab_id}" data-rate="${g.rate}">${g.rate}%</option>`);
                    }
                });

                // Select default GST slab from API response
                if (item.gst_slab_id) {
                    gstSelect.val(item.gst_slab_id);
                }

                // Trigger calculation
                calculateRow(row);

                // Events
                row.find('.item-tax-type').on('change', function() {
                    const selectedTaxId = $(this).val();
                    gstSelect.empty().append('<option value="">Select GST Slab</option>');
                    gstSlabs.forEach(g => {
                        if (g.tax_type_id == selectedTaxId) {
                            gstSelect.append(`<option value="${g.gst_slab_id}" data-rate="${g.rate}">${g.rate}%</option>`);
                        }
                    });
                    calculateRow(row);
                });

                row.find('.item-quantity, .item-unit-price, .item-discount-pct, .item-gst-slab').on('input change', function() {
                    calculateRow(row);
                });

                row.find('.remove-row').on('click', function() {
                    row.remove();
                    calculateTotals();
                });

                $('#itemsTableBody').append(row);
            });
            calculateTotals();
        }
    }, 'json');
});

    // Row calculation
    function calculateRow(row) {
        const qty = parseFloat(row.find('.item-quantity').val()) || 0;
        const unitPrice = parseFloat(row.find('.item-unit-price').val()) || 0;
        const discountPct = parseFloat(row.find('.item-discount-pct').val()) || 0;
        const gstRate = parseFloat(row.find('.item-gst-slab option:selected').data('rate')) || 0;

        const base = qty * unitPrice;
        const discountAmt = (discountPct / 100) * base;
        const taxable = base - discountAmt;
        const taxAmt = (gstRate / 100) * taxable;
        const total = taxable + taxAmt;

        row.find('.item-discount-amt').val(discountAmt.toFixed(2));
        row.find('.item-tax-amt').val(taxAmt.toFixed(2));
        row.find('.item-line-total').val(total.toFixed(2));

        calculateTotals();
    }

    // Grand total
    function calculateTotals() {
        let total = 0;
        let discount = 0;
        $('#itemsTableBody tr').each(function() {
            total += parseFloat($(this).find('.item-line-total').val()) || 0;
            discount += parseFloat($(this).find('.item-discount-amt').val()) || 0;
        });
        $('#totalAmount').val(total.toFixed(2));
        $('#discountAmount').val(discount.toFixed(2));
    }

    // Reset
    $('#resetBtn').on('click', function() {
        $('#grnForm')[0].reset();
        $('#itemsTableBody').empty();
        $('#grnDate').val(today);
        $('#invoiceDate').val(today);
        calculateTotals();
    });

    // Submit
    $('#grnForm').on('submit', function(e) {
        e.preventDefault();
        if ($('#itemsTableBody tr').length === 0) {
            showAlert('Please add at least one item.', 'danger');
            return;
        }
        let items = [];
        $('#itemsTableBody tr').each(function() {
            const row = $(this);
            items.push({
                item_id: row.find('input[name$="[item_id]"]').val(),
                quantity: parseFloat(row.find('.item-quantity').val()) || 0,
                unit_price: parseFloat(row.find('.item-unit-price').val()) || 0,
                discount_pct: parseFloat(row.find('.item-discount-pct').val()) || 0,
                discount_amt: parseFloat(row.find('.item-discount-amt').val()) || 0,
                gst_slab: row.find('.item-gst-slab').val(),
                tax_type: row.find('.item-tax-type').val(),
                tax_amt: parseFloat(row.find('.item-tax-amt').val()) || 0,
                line_total: parseFloat(row.find('.item-line-total').val()) || 0
            });
        });
        const formData = new FormData(this);
        formData.append('action', 'create');
        formData.append('total_amount', $('#totalAmount').val());
        formData.append('transportation', $('#transportation').val());
        formData.append('items', JSON.stringify(items));

        $.ajax({
            url: './api/grn_api.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.status === 'success') {
                    showAlert('GRN Created! No: ' + res.grn_number, 'success');
                    $('#grnForm')[0].reset();
                    $('#itemsTableBody').empty();
                    calculateTotals();
                } else {
                    showAlert('Error: ' + res.message, 'danger');
                }
            },
            error: function() {
                showAlert('Failed to create GRN.', 'danger');
            }
        });
    });
});
</script>
<script src="./js/showAlert.js"></script>
<?php require_once("footer.php"); ?>