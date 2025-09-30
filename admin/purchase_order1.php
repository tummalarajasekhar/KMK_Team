<?php
require_once("header.php");
require_once("nav.php");
?>
<style>
.select2-container--open .select2-dropdown {
    z-index: 9999;
}
</style>

<section class="container-fluid section">
  <div class="row g-4">
    <div class="col-md-12">
      <div class="card shadow-sm border-0">
        <div class="card-header bg-success text-white">Create Purchase Order</div>
        <div class="card-body">
          <form id="poForm">
            <div class="row g-4">
              <!-- PO Type -->
              <div class="col-md-3">
                <div class="form-floating">
                  <select id="poType" name="po_type" class="form-select select2">
                    <option value="WITHOUT INDENT">WITHOUT INDENT</option>
                    <option value="WITH INDENT">WITH INDENT</option>
                  </select>
                </div>
              </div>

              <!-- Branch -->
              <div class="col-md-3">
                <div class="form-floating">
                  <select id="branch" name="branch_id" class="form-select select2">
                    <option value="">Select Branch</option>
                  </select>
                </div>
              </div>

              <!-- Indent Number -->
              <div class="col-md-3">
                <div class="form-floating">
                  <select id="indentNumber" name="indent_number" class="form-select select2" disabled>
                    <option value="">Select Indent</option>
                  </select>
                </div>
              </div>

              <!-- Vendor -->
              <div class="col-md-3">
                <div class="form-floating">
                  <select id="vendor" name="vendor_id" class="form-select select2">
                    <option value="">Select Vendor</option>
                  </select>
                </div>
              </div>

              <!-- PO Date -->
              <div class="col-md-3">
                <div class="form-floating">
                  <input type="date" id="poDate" name="po_date" class="form-control" placeholder="PO Date" required>
                  <label for="poDate">PO Date</label>
                </div>
              </div>

              <!-- Expected Date -->
              <div class="col-md-3">
                <div class="form-floating">
                  <input type="date" id="expectedDate" name="expected_delivery_date" class="form-control" placeholder="Expected Date">
                  <label for="expectedDate">Expected Delivery Date</label>
                </div>
              </div>

              <!-- Item Location -->
              <div class="col-md-3">
                <label class="form-label">Item Location</label><br>
                <div class="form-check form-check-inline">
                  <input type="radio" name="item_location" value="Store" id="storeLocation" class="form-check-input" checked>
                  <label for="storeLocation" class="form-check-label">Store</label>
                </div>
                <div class="form-check form-check-inline">
                  <input type="radio" name="item_location" value="Venue" id="venueLocation" class="form-check-input">
                  <label for="venueLocation" class="form-check-label">Venue</label>
                </div>
              </div>

              <!-- Delivery Address -->
              <div class="col-md-3" id="deliveryAddressDiv">
                <div class="form-floating">
                  <select id="deliveryAddress" name="delivery_address" class="form-select select2-address">
                    <option value="">Select Delivery Address</option>
                  </select>
                  <label for="deliveryAddress">Delivery Address</label>
                </div>
              </div>

              <!-- Venue Address -->
              <div class="col-md-3" id="venueAddressDiv" style="display: none;">
                <div class="form-floating">
                  <textarea id="venueAddress" name="venue_location_address" class="form-control" placeholder="Venue Address" rows="2" style="height: 100px;"></textarea>
                  <label for="venueAddress">Venue Location Address</label>
                </div>
              </div>

              <!-- Billing Address -->
              <div class="col-md-3" id="billingAddressDiv">
                <div class="form-floating">
                  <select id="billingAddress" name="billing_address" class="form-select select2-address">
                    <option value="">Select Billing Address</option>
                  </select>
                  <label for="billingAddress">Billing Address</label>
                </div>
              </div>

              <!-- Total Amount -->
              <div class="col-md-3">
                <div class="form-floating">
                  <input type="number" step="0.01" id="totalAmount" name="total_amount" class="form-control" placeholder="Total Amount" readonly>
                  <label for="totalAmount">Total Amount(₹)</label>
                </div>
              </div>

              <!-- Discount Amount -->
              <div class="col-md-3">
                <div class="form-floating">
                  <input type="number" step="0.01" min="0" inputmode="decimal" id="discountAmount" name="discount_amount" class="form-control" placeholder="Discount Amount">
                  <label for="discountAmount">Discount Amount(₹)</label>
                </div>
              </div>

              <!-- Transportation -->
              <div class="col-md-3">
                <div class="form-floating">
                  <input type="number" step="0.01" id="transportation" name="transportation" class="form-control" placeholder="Transportation">
                  <label for="transportation">Transportation Charges(₹)</label>
                </div>
              </div>

              <!-- Remarks -->
              <div class="col-md-3">
                <div class="form-floating">
                  <textarea id="remarks" name="remarks" class="form-control" placeholder="Remarks" rows="2" style="height: 100px;"></textarea>
                  <label for="remarks">Remarks</label>
                </div>
              </div>
            </div>

            <!-- Items Section -->
            <div class="mt-4">
              <h5>Purchase Order Items</h5>
              <div class="table-responsive">
                <table class="table table-bordered" id="itemsTable">
                  <thead>
                    <tr>
                      <th>Item</th>
                      <th>Quantity</th>
                      <th>Unit Price(₹)</th>
                      <th>Discount %</th>
                      <th>Discount Amt(₹)</th>
                      <th>Tax Type</th>
                      <th>GST Slab</th>
                      <th>Tax Amt(₹)</th>
                      <th>Line Total</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody id="itemsTableBody"></tbody>
                </table>
              </div>

              <div class="d-flex justify-content-between mt-4">
                <button type="button" id="addItemBtn" class="btn btn-primary">Add Item</button>
                <div>
                  <button type="submit" class="btn btn-success">Create PO</button>
                </div>
              </div>
            </div>

          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="./js/showAlert.js"></script>
<script>
$(document).ready(function() {
    // Default PO date
    $('#poDate').val(new Date().toISOString().split('T')[0]);

    // Select2 initialization
    $('.select2').select2({ theme: 'bootstrap-5', placeholder: 'Select', allowClear: true });
    $('.select2-address').select2({ theme: 'bootstrap-5', placeholder: 'Select Address', allowClear: true });

    // Toggle location fields
    function toggleLocation() {
        if ($('#storeLocation').is(':checked')) {
            $('#deliveryAddressDiv').show();
            $('#venueAddressDiv').hide();
        } else {
            $('#deliveryAddressDiv').hide();
            $('#venueAddressDiv').show();
        }
    }
    $('input[name="item_location"]').on('change', toggleLocation);
    toggleLocation();

    // PO Type → indent enable/disable
    $('#poType').on('change', function() {
        const selected = $(this).val();
        $('#indentNumber').prop('disabled', selected !== 'WITH INDENT').val('');
        if(selected !== 'WITH INDENT') clearItemsTable();
    });

    // Branch → load indents
    $('#branch').on('change', function() {
        const branchId = $(this).val();
        const indentSelect = $('#indentNumber');
        indentSelect.empty().append('<option value="">Select Indent</option>');
        if(!branchId) return;

        $.getJSON(`./api/indent_api.php?action=getIndentsByBranch&branch_id=${branchId}`, function(res) {
            if(res.status === 'success') {
                res.data.forEach(indent => {
                    indentSelect.append(`<option value="${indent.indent_id}">${indent.indent_number}</option>`);
                });
            }
        });
    });

    // Indent → load items
    $('#indentNumber').on('change', loadIndentItems);
    function loadIndentItems() {
        const indentId = $('#indentNumber').val();
        if(!indentId) return clearItemsTable();
        $.post('./api/indent_items_api.php', {action:'getByIndent', indent_id: indentId}, function(res) {
            if(res.status === 'success') {
                clearItemsTable();
                const items = JSON.parse(res.data);
                items.forEach(item => addItemRow({...item, quantity: item.qty_requested}));
            }
        }, 'json');
    }

    function clearItemsTable() {
        $('#itemsTableBody').empty();
    }

    // Fetch branches, vendors, items
    $.getJSON('./api/branches_api.php?action=getActiveBranches', function(res) {
        if(res.status==='success') {
            res.data.forEach(b => $('#branch').append(`<option value="${b.branch_id}">${b.branch_name}</option>`));
        }
    });
    $.getJSON('./api/vendors_api.php?action=list', function(res) {
        if(res.status==='success') res.data.forEach(v=>$('#vendor').append(`<option value="${v.vendor_id}">${v.vendor_name}</option>`));
    });

    // Tax types
    let taxTypes=[], gstSlabs=[];
    $.getJSON('./api/tax_api.php', function(res) {
        if(res.status==='success'){ taxTypes=res.data.tax_types; gstSlabs=res.data.gst_slabs; }
    });

    let itemCount = 0;
    function addItemRow(item) {
        itemCount++;
        const row = `<tr data-item-id="${item.item_id}">
            <td>${item.item_name}<input type="hidden" name="items[${itemCount}][item_id]" value="${item.item_id}"></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][quantity]" class="form-control item-quantity" value="${item.quantity}"></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][unit_price]" class="form-control item-unit-price" value="0"></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][discount_percentage]" class="form-control item-discount-pct" value="0"></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][discount_amount]" class="form-control item-discount-amt" value="0" readonly></td>
            <td><select name="items[${itemCount}][tax_type]" class="form-select item-tax-type"><option value="">Select Tax Type</option></select></td>
            <td><select name="items[${itemCount}][gst_slab]" class="form-select item-gst-slab"><option value="">Select GST Slab</option></select></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][tax_amount]" class="form-control item-tax-amt" value="0" readonly></td>
            <td><input type="number" step="0.01" name="items[${itemCount}][line_total]" class="form-control item-line-total" value="0" readonly></td>
            <td><button type="button" class="btn btn-danger btn-sm remove-item">Remove</button></td>
        </tr>`;
        $('#itemsTableBody').append(row);
        calculateTotals();
    }

    $(document).on('click','.remove-item', function(){ $(this).closest('tr').remove(); calculateTotals(); });
    $(document).on('input','.item-quantity,.item-unit-price,.item-discount-pct', calculateTotals);

    function calculateTotals() {
        let total=0, discount=0;
        $('#itemsTableBody tr').each(function(){
            const q=parseFloat($(this).find('.item-quantity').val())||0;
            const up=parseFloat($(this).find('.item-unit-price').val())||0;
            const pct=parseFloat($(this).find('.item-discount-pct').val())||0;
            const dam=(q*up*pct/100);
            $(this).find('.item-discount-amt').val(dam.toFixed(2));
            const line=(q*up-dam);
            $(this).find('.item-line-total').val(line.toFixed(2));
            total+=line; discount+=dam;
        });
        $('#totalAmount').val(total.toFixed(2));
        $('#discountAmount').val(discount.toFixed(2));
    }

    $('#poForm').on('submit', function(e){
        e.preventDefault();
        if($('#itemsTableBody tr').length===0){ showAlert('Add at least one item','warning'); return; }
        const formData=new FormData(this);
        formData.append('action','create');
        $.ajax({
            url:'./api/purchase_order_api.php',
            method:'POST',
            data: formData,
            processData:false,
            contentType:false,
            dataType:'json',
            success:function(res){
                if(res.status==='success'){
                    showAlert('PO created! No: '+res.po_number,'success');
                    $('#poForm')[0].reset();
                    clearItemsTable();
                    $('#poDate').val(new Date().toISOString().split('T')[0]);
                } else showAlert(res.message,'danger');
            }
        });
    });
});
</script>

<?php
require_once("footer.php");
?>
