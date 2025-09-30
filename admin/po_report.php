<?php
require_once("header.php");
require_once("nav.php");
?>

<div class="container-fluid py-3">
  <div class="card shadow">
    <!-- Card Header -->
    <div class="card-header d-flex justify-content-between align-items-center bg-success">
      <h5 class="mb-0">Purchase Orders</h5>
      <div>
        <button id="exportExcel" class="btn btn-success btn-sm me-2">
          <i class="bi bi-file-earmark-excel"></i> Excel
        </button>
        <button id="exportPdf" class="btn btn-danger btn-sm">
          <i class="bi bi-file-earmark-pdf"></i> PDF
        </button>
      </div>
    </div>

    <!-- Card Body -->
    <div class="card-body">
    <!-- Filters -->
    <div class="row g-2 mb-3">
      <div class="col-md-2">
        <input type="text" id="filterPoNumber" class="form-control" placeholder="PO Number">
      </div>
      <div class="col-md-2">
        <select id="filterPoType" class="form-select">
          <option value="">All Types</option>
          <option value="WITH INDENT">WITH INDENT</option>
          <option value="WITHOUT INDENT">WITHOUT INDENT</option>
        </select>
      </div>
      <div class="col-md-2">
        <select id="filterBranch" class="form-select"></select>
      </div>
      <div class="col-md-2">
        <select id="filterVendor" class="form-select"></select>
      </div>
      <div class="col-md-2">
        <input type="date" id="filterStartDate" class="form-control">
      </div>
      <div class="col-md-2">
        <input type="date" id="filterEndDate" class="form-control">
      </div>
    </div>

    <!-- Reset Button row aligned to right -->
    <div class="row mb-3">
      <div class="col text-end">
        <button id="resetFilters" class="btn btn-outline-secondary">Reset Filters</button>
      </div>
    </div>

      <!-- DataTable -->
      <table id="purchaseOrdersTable" class="table table-bordered table-striped w-100">
        <thead class="table-light">
          <tr>
            <th>PO No</th>
            <th>Date</th>
            <th>Type</th>
            <th>Branch</th>
            <th>Vendor</th>
            <th>Expected Delivery</th>
            <th>Total</th>
            <th>Details</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>

<!-- Export Loading Modal -->
<div class="modal fade" id="exportLoadingModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-body text-center">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading...</span>
        </div>
        <p class="mt-2">Preparing export data. Please wait...</p>
      </div>
    </div>
  </div>
</div>

<!-- Hidden export table (used only for DataTables export) -->
<div class="d-none">
  <table id="poExportTable" class="table">
    <thead>
      <tr>
        <th>PO No</th>
        <th>Date</th>
        <th>Type</th>
        <th>Branch</th>
        <th>Vendor</th>
        <th>Expected Delivery</th>
        <th>Total</th>
        <th>Remarks</th>
        <th>Items</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>
</div>

<?php require_once("footer.php"); ?>

<script>
$(document).ready(function () {

  // Load Branches
  $.getJSON('./api/branches_api.php?action=getActiveBranches', function (res) {
    if (res.status === 'success') {
      $('#filterBranch').append('<option value="">All Branches</option>');
      res.data.forEach(b => $('#filterBranch').append(`<option value="${b.branch_id}">${b.branch_name}</option>`));
    }
  });

  // Load Vendors
  $.getJSON('./api/vendors_api.php?action=simpleList', function (res) {
    if (res.status === 'success') {
      $('#filterVendor').append('<option value="">All Vendors</option>');
      res.data.forEach(v => $('#filterVendor').append(`<option value="${v.vendor_id}">${v.vendor_name}</option>`));
    }
  });

  // --- EXPORT: hidden DataTable instance ---
  let exportDT = null;
  function initExportDT(){
    if (exportDT) { exportDT.destroy(); }
    exportDT = $('#poExportTable').DataTable({
      paging: false,
      searching: false,
      ordering: false,
      info: false,
      dom: 'Bfrtip',
      buttons: [
        { 
          extend: 'excelHtml5', 
          className: 'd-none', 
          title: 'PurchaseOrders',
          customize: function(xlsx) {
            var sheet = xlsx.xl.worksheets['sheet1.xml'];
            
            // Find the header row and make it bold
            $('row c', sheet).each(function() {
              if ($(this).attr('r') === '1') {
                $(this).attr('s', '2'); // '2' is the style index for bold
              }
            });
          }
        },
        { extend: 'pdfHtml5',   className: 'd-none',   title: 'PurchaseOrders', orientation: 'landscape', pageSize: 'A4' }
      ],
      destroy: true
    });
    // Hide the auto-rendered buttons UI
    $('.dt-buttons').hide();
  }
  
  // Modified fillExportTable to include details
  function fillExportTable(){
    const $et = $('#poExportTable tbody').empty();
    
    // Check if all details are loaded
    const allLoaded = $('.po-details-container').length === $('.po-details-container.loaded').length;
    
    if (!allLoaded) {
      // Show loading modal
      const loadingModal = new bootstrap.Modal(document.getElementById('exportLoadingModal'));
      loadingModal.show();
      
      // Wait for all details to load
      const checkInterval = setInterval(() => {
        if ($('.po-details-container').length === $('.po-details-container.loaded').length) {
          clearInterval(checkInterval);
          loadingModal.hide();
          buildExportTable();
        }
      }, 500);
    } else {
      buildExportTable();
    }
    
    function buildExportTable() {
      // Use the visible table rows to get the details
      $('#purchaseOrdersTable tbody tr').each(function() {
        const $row = $(this);
        const $detailsContainer = $row.find('.po-details-container');
        
        // Get basic row data
        const poNo = $row.find('td').eq(0).text();
        const date = $row.find('td').eq(1).text();
        const type = $row.find('td').eq(2).text();
        const branch = $row.find('td').eq(3).text();
        const vendor = $row.find('td').eq(4).text();
        const expectedDelivery = $row.find('td').eq(5).text();
        const total = $row.find('td').eq(6).text();
        
        // Get details if loaded
        let remarks = '';
        let items = '';
        
        if ($detailsContainer.hasClass('loaded')) {
          // Extract remarks
          remarks = $detailsContainer.find('.po-details .mb-2 p').text();
          
          // Extract items
          const $items = $detailsContainer.find('.po-details .table tbody tr');
          const itemsArray = [];
          $items.each(function() {
            const $item = $(this);
            const itemName = $item.find('td').eq(0).text();
            const qty = $item.find('td').eq(1).text();
            const unitPrice = $item.find('td').eq(2).text();
            const discount = $item.find('td').eq(3).text();
            const tax = $item.find('td').eq(4).text();
            const amount = $item.find('td').eq(5).text();
            itemsArray.push(`${itemName}: ${qty} x ${unitPrice} (Discount: ${discount}%, Tax: ${tax}%) = ${amount}`);
          });
          items = itemsArray.join('; ');
        }
        
        $et.append(`
          <tr>
            <td>${poNo}</td>
            <td>${date}</td>
            <td>${type}</td>
            <td>${branch}</td>
            <td>${vendor}</td>
            <td>${expectedDelivery}</td>
            <td>${total}</td>
            <td>${remarks}</td>
            <td>${items}</td>
          </tr>
        `);
      });
      
      initExportDT();
    }
  }

  // Init DataTable
  let table = $('#purchaseOrdersTable').DataTable({
    processing: true,
    serverSide: true,
    searching: false,   // disable built-in search box
    ajax: {
      url: './api/purchase_order_api.php?action=list',
      type: 'POST',
      data: function (d) {
        d.po_number  = $('#filterPoNumber').val();
        d.po_type    = $('#filterPoType').val();
        d.branch_id  = $('#filterBranch').val();
        d.vendor_id  = $('#filterVendor').val();
        d.start_date = $('#filterStartDate').val();
        d.end_date   = $('#filterEndDate').val();
      }
    },
    columns: [
      { data: 'order_number' },
      { data: 'po_date' },
      { data: 'po_type' },
      { data: 'branch_name' },
      { data: 'vendor_name' },
      { data: 'expected_delivery_date' },
      { data: 'total_amount' },
      { 
        data: 'po_id',
        render: function (data, type, row, meta) {
          // Create a container for the items
          return `<div class="po-details-container" data-po-id="${data}">
                    <div class="text-center">
                      <div class="spinner-border spinner-border-sm" role="status">
                        <span class="visually-hidden">Loading...</span>
                      </div>
                    </div>
                  </div>`;
        }
      }
    ],
    dom: 'Bfrtip',
    buttons: [
      { extend: 'excelHtml5', className: 'd-none', title: 'PurchaseOrders' },
      { extend: 'pdfHtml5', className: 'd-none', title: 'PurchaseOrders' }
    ],
    drawCallback: function(settings) {
      // Load items for each row after the table is drawn
      $('.po-details-container').each(function() {
        const container = $(this);
        const poId = container.data('po-id');
        
        // Skip if already loaded
        if(container.hasClass('loaded')) return;
        
        // Fetch PO details including items
        $.getJSON('./api/purchase_order_api.php?action=get&po_id=' + poId, function (res) {
          if (res.status === 'success') {
            let po = res.data.po[0];
            let items = res.data.items;
            
            let detailsHtml = `
              <div class="po-details">
                <div class="mb-2">
                  <strong>Remarks:</strong>
                  <p class="bg-light p-2 rounded small mb-0">${po.remarks || 'No remarks'}</p>
                </div>
                <div class="mb-2">
                  <strong>Items:</strong>
                  <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                      <thead class="table-light">
                        <tr>
                          <th>Item</th>
                          <th>Qty</th>
                          <th>Unit Price</th>
                          <th>Discount %</th>
                          <th>Tax %</th>
                          <th>Amount</th>
                        </tr>
                      </thead>
                      <tbody>`;
            
            items.forEach(i => {
              detailsHtml += `
                <tr>
                  <td>${i.item_name}</td>
                  <td>${i.quantity}</td>
                  <td>${i.unit_price}</td>
                  <td>${i.discount_percentage}</td>
                  <td>${i.tax_percentage}</td>
                  <td>${i.subjective_amount}</td>
                </tr>`;
            });
            
            // Add total amount row below items
            detailsHtml += `
                      </tbody>
                      <tfoot>
                        <tr>
                          <td colspan="5" class="text-end"><strong>Total Amount:</strong></td>
                          <td><strong>${Number(po.total_amount || 0).toFixed(2)}</strong></td>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                </div>
              </div>`;
            
            container.html(detailsHtml).addClass('loaded');
          }
        });
      });
    }
  });

  // Export
  $('#exportExcel').on('click', function () {
    fillExportTable();
    setTimeout(() => {
      if (exportDT) exportDT.button('.buttons-excel').trigger();
    }, 500);
  });
  $('#exportPdf').on('click', function () {
    fillExportTable();
    setTimeout(() => {
      if (exportDT) exportDT.button('.buttons-pdf').trigger();
    }, 500);
  });

  // Filters
  $('#filterPoNumber').on('keyup', function () {
    clearTimeout($.data(this, 'timer'));
    let wait = setTimeout(() => table.ajax.reload(), 500);
    $(this).data('timer', wait);
  });

  $('#filterPoType, #filterBranch, #filterVendor, #filterStartDate, #filterEndDate').on('change', function () {
    table.ajax.reload();
  });

  // Reset filters
  $('#resetFilters').on('click', function(e){
    e.preventDefault();
    // Clear all filters
    $('#filterPoNumber').val('');
    $('#filterPoType').val('');
    $('#filterBranch').val('');
    $('#filterVendor').val('');
    $('#filterStartDate').val('');
    $('#filterEndDate').val('');
    // Reload DataTable
    table.ajax.reload();
  });

});
</script>

<style>
.po-details-container {
  max-height: 400px;
  overflow-y: auto;
}

.po-details {
  font-size: 0.85rem;
}

.po-details .table {
  font-size: 0.8rem;
}

.po-details .table th {
  background-color: #f8f9fa;
  position: sticky;
  top: 0;
  z-index: 1;
}

.po-details .table tfoot tr {
  background-color: #f8f9fa;
}

.po-details img {
  max-width: 100%;
  display: block;
  margin: 0 auto;
}

.cursor-pointer {
  cursor: pointer;
}
</style>