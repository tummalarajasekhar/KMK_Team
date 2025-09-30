<?php
require_once("header.php");
require_once("nav.php");
?>
<section class="container-fluid section">
  <div class="row g-4">
    <div class="col-md-12">
      <div class="card shadow-sm border-0">
        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
          <h4 class="mb-0">Goods Received Notes (GRN) Report</h4>
          <div class="d-flex align-items-center gap-2">
            <button id="exportExcel" class="btn btn-success btn-sm">
              <i class="bi bi-file-earmark-excel"></i> Excel
            </button>
            <button id="exportPdf" class="btn btn-danger btn-sm">
              <i class="bi bi-file-earmark-pdf"></i> PDF
            </button>
            <a href="grn.php" class="btn btn-light">
              <i class="fas fa-plus me-2"></i>Create New GRN
            </a>
          </div>
        </div>

        <div class="card-body">
          <!-- Filters -->
          <div class="row g-3 mb-3 align-items-end">
            <div class="col-md-3">
              <label class="form-label fw-semibold">GRN Date</label>
              <div class="d-flex gap-2">
                <input type="date" id="grnFrom" class="form-control" placeholder="Start date">
                <input type="date" id="grnTo" class="form-control" placeholder="End date">
              </div>
            </div>

            <!-- PO Number as searchable datalist -->
            <div class="col-md-3">
              <label class="form-label fw-semibold">PO Number</label>
              <input type="text" id="filterPoNo" class="form-control" placeholder="Type PO Number" list="poNoList">
              <datalist id="poNoList"></datalist>
            </div>

            <div class="col-md-3">
              <label class="form-label fw-semibold">GRN Number</label>
              <input type="text" id="filterGrnNo" class="form-control" placeholder="Type GRN Number" list="grnNoList">
              <datalist id="grnNoList"></datalist>
            </div>

            <div class="col-md-3">
              <label class="form-label fw-semibold">Invoice Date</label>
              <div class="d-flex gap-2">
                <input type="date" id="invFrom" class="form-control" placeholder="Start date">
                <input type="date" id="invTo" class="form-control" placeholder="End date">
              </div>
            </div>

            <div class="col-md-3">
              <label class="form-label fw-semibold">Invoice Number</label>
              <input type="text" id="filterInvoiceNo" class="form-control" placeholder="Type Invoice Number" list="invNoList">
              <datalist id="invNoList"></datalist>
            </div>

            <div class="col-md-3">
              <label class="form-label fw-semibold">Branch</label>
              <select id="filterBranch" class="form-select">
                <option value="">Select Branch</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label fw-semibold">Vendor Name</label>
              <select id="filterVendor" class="form-select">
                <option value="">Select Vendor</option>
              </select>
            </div>

            <div class="col-md-3 d-flex gap-2 justify-content-end">
              <button id="resetFilters" class="btn btn-outline-secondary">Reset Filters</button>
            </div>
          </div>

          <!-- Table -->
          <div class="table-responsive">
            <table id="grnTable" class="table table-striped table-hover">
              <thead class="table-dark">
                <tr>
                  <th>GRN No</th>
                  <th>GRN Date</th>
                  <th>Vendor</th>
                  <th>Branch</th>
                  <th>PO No</th>
                  <th>Invoice No</th>
                  <th>Invoice Date</th>
                  <th>Total</th>
                  <th>Status</th>
                  <th>Details</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div class="d-flex justify-content-between align-items-center mt-3">
            <div>
              Showing <span id="from">0</span> to <span id="to">0</span> of <span id="total">0</span>
            </div>
            <nav>
              <ul class="pagination pagination-sm" id="pagination"></ul>
            </nav>
          </div>

          <!-- Hidden export table (used only for DataTables export) -->
          <div class="d-none">
            <table id="grnExportTable" class="table">
              <thead>
                <tr>
                  <th>GRN No</th>
                  <th>GRN Date</th>
                  <th>Vendor</th>
                  <th>Branch</th>
                  <th>PO No</th>
                  <th>Invoice No</th>
                  <th>Invoice Date</th>
                  <th>Total</th>
                  <th>Status</th>
                  <th>Remarks</th>
                  <th>Items</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

<!-- Document Preview Modal -->
<div class="modal fade" id="documentModal" tabindex="-1" aria-labelledby="documentModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="documentModalLabel">Document Preview</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="documentPreview" class="text-center">
          <!-- Document will be loaded here -->
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <a id="downloadDocument" href="#" target="_blank" class="btn btn-primary">Download</a>
      </div>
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

<script>
$(function(){
  let page=1, perPage=10, total=0;

  // --- EXPORT: hidden DataTable instance (never touch the visible table) ---
  let exportDT = null;
  function initExportDT(){
    if (exportDT) { exportDT.destroy(); }
    exportDT = $('#grnExportTable').DataTable({
      paging: false,
      searching: false,
      ordering: false,
      info: false,
      dom: 'Bfrtip',
      buttons: [
        { 
          extend: 'excelHtml5', 
          className: 'd-none', 
          title: 'GRN_Report',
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
        { extend: 'pdfHtml5',   className: 'd-none',   title: 'GRN_Report', orientation: 'landscape', pageSize: 'A4' }
      ],
      destroy: true
    });
    // Hide the auto-rendered buttons UI
    $('.dt-buttons').hide();
  }
  
  // Modified fillExportTable to include details
  function fillExportTable(rows){
    const $et = $('#grnExportTable tbody').empty();
    
    // Check if all details are loaded
    const allLoaded = $('.grn-details-container').length === $('.grn-details-container.loaded').length;
    
    if (!allLoaded) {
      // Show loading modal
      const loadingModal = new bootstrap.Modal(document.getElementById('exportLoadingModal'));
      loadingModal.show();
      
      // Wait for all details to load
      const checkInterval = setInterval(() => {
        if ($('.grn-details-container').length === $('.grn-details-container.loaded').length) {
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
      $('#grnTable tbody tr').each(function() {
        const $row = $(this);
        const $detailsContainer = $row.find('.grn-details-container');
        
        // Get basic row data
        const grnNo = $row.find('td').eq(0).text();
        const grnDate = $row.find('td').eq(1).text();
        const vendor = $row.find('td').eq(2).text();
        const branch = $row.find('td').eq(3).text();
        const poNo = $row.find('td').eq(4).text();
        const invoiceNo = $row.find('td').eq(5).text();
        const invoiceDate = $row.find('td').eq(6).text();
        const total = $row.find('td').eq(7).text();
        const status = $row.find('td').eq(8).text();
        
        // Get details if loaded
        let remarks = '';
        let items = '';
        
        if ($detailsContainer.hasClass('loaded')) {
          // Extract remarks
          remarks = $detailsContainer.find('.grn-details .mb-2 p').text();
          
          // Extract items
          const $items = $detailsContainer.find('.grn-details .table tbody tr');
          const itemsArray = [];
          $items.each(function() {
            const $item = $(this);
            const itemName = $item.find('td').eq(0).text();
            const qty = $item.find('td').eq(1).text();
            const unitPrice = $item.find('td').eq(2).text();
            const amount = $item.find('td').eq(3).text();
            itemsArray.push(`${itemName}: ${qty} x ${unitPrice} = ${amount}`);
          });
          items = itemsArray.join('; ');
        }
        
        $et.append(`
          <tr>
            <td>${grnNo}</td>
            <td>${grnDate}</td>
            <td>${vendor}</td>
            <td>${branch}</td>
            <td>${poNo}</td>
            <td>${invoiceNo}</td>
            <td>${invoiceDate}</td>
            <td>${total}</td>
            <td>${status}</td>
            <td>${remarks}</td>
            <td>${items}</td>
          </tr>
        `);
      });
      
      initExportDT();
    }
  }

  // Lookups
  $.getJSON('./api/branches_api.php', {action:'getActiveBranches'}, res=>{
    if(res?.status==='success'){ (res.data||[]).forEach(b=> $('#filterBranch').append(`<option value="${b.branch_id}">${b.branch_name}</option>`)); }
  });
  $.getJSON('./api/vendors_api.php', {action:'simpleList'}, res=>{
    if(res?.status==='success'){ (res.data||[]).forEach(v=> $('#filterVendor').append(`<option value="${v.vendor_id}">${v.vendor_name}</option>`)); }
  });

  // Build suggestions: PO, GRN, Invoice
  function loadSuggestions(){
    // PO numbers
    $.getJSON('./api/purchase_order_api.php', {action:'getActivePOs'}, res=>{
      const $p = $('#poNoList').empty();
      if(res?.status==='success'){
        const seen = new Set();
        (res.data||[]).forEach(po=>{
          const no = po.order_number || '';
          if(no && !seen.has(no)){
            seen.add(no);
            $p.append(`<option value="${no}">`);
          }
        });
      }
    });

    // GRN/Invoice numbers (from GRNs)
    $.post('./api/grn_api.php', {action:'list', start:0, length:500}, function(res){
      if(res?.status==='success' && Array.isArray(res.data)){
        const $g = $('#grnNoList').empty(), $i = $('#invNoList').empty();
        const gset=new Set(), iset=new Set();
        res.data.forEach(r=>{
          if(r.grn_number && !gset.has(r.grn_number)){ gset.add(r.grn_number); $g.append(`<option value="${r.grn_number}">`); }
          if(r.invoice_number && !iset.has(r.invoice_number)){ iset.add(r.invoice_number); $i.append(`<option value="${r.invoice_number}">`); }
        });
      }
    }, 'json');
  }
  loadSuggestions();

  function loadGRNs(p=1){
    page=p;

    $.post('./api/grn_api.php',{
      action:'list',
      start:(page-1)*perPage,
      length:perPage,

      // dedicated filters
      po_number: ($('#filterPoNo').val() || '').trim(),
      grn_number: ($('#filterGrnNo').val() || '').trim(),
      branch_id: $('#filterBranch').val(),
      vendor_id: $('#filterVendor').val(),
      invoice_number: ($('#filterInvoiceNo').val() || '').trim(),

      // date filters
      dateFrom: $('#grnFrom').val(),
      dateTo:   $('#grnTo').val(),
      invoice_from: $('#invFrom').val(),
      invoice_to:   $('#invTo').val()
    }, function(res){
      if(res?.status==='success'){
        total = Number(res.recordsFiltered ?? res.recordsTotal ?? 0);
        renderRows(res.data||[]);
        renderPager();
        fillExportTable(res.data||[]); // sync hidden export table with what you see
      } else {
        renderRows([]); total=0; renderPager();
        fillExportTable([]);
      }
    }, 'json');
  }

  function renderRows(rows){
    const $tb = $('#grnTable tbody').empty();
    if(!rows.length){ $tb.append('<tr><td colspan="10" class="text-center">No records</td></tr>'); }
    (rows||[]).forEach(r=>{
      // Determine status badge class
      const badgeClass = (s=>{
        s=String(s||'').toLowerCase();
        if(s==='approved') return 'success';
        if(s==='pending') return 'warning';
        if(s==='rejected'||s==='cancelled') return 'danger';
        return 'secondary';
      })(r.status);
      
      $tb.append(`
        <tr>
          <td>${r.grn_number||''}</td>
          <td>${r.grn_date||''}</td>
          <td>${r.vendor_name||''}</td>
          <td>${r.branch_name||''}</td>
          <td>${r.po_number||''}</td>
          <td>${r.invoice_number||''}</td>
          <td>${r.invoice_date||''}</td>
          <td>${r.total_amount ?? 0}</td>
          <td><span class="badge bg-${badgeClass}">${r.status||'Draft'}</span></td>
          <td>
            <div class="grn-details-container" data-id="${r.grn_id}">
              <div class="text-center">
                <div class="spinner-border spinner-border-sm" role="status">
                  <span class="visually-hidden">Loading...</span>
                </div>
              </div>
            </div>
          </td>
        </tr>
      `);
    });
    $('#from').text(rows.length ? (page-1)*perPage+1 : 0);
    $('#to').text(Math.min(page*perPage, total));
    $('#total').text(total);
    
    // Load details for each row
    $('.grn-details-container').each(function() {
      const container = $(this);
      const grnId = container.data('id');
      
      // Skip if already loaded
      if(container.hasClass('loaded')) return;
      
      // Fetch GRN details
      $.post('./api/grn_api.php',{action:'get',grn_id:grnId}, function(res){
        if(!(res?.status==='success' && res.data)){ return; }
        const g = res.data;

        // Build details HTML - only showing additional information not in main table
        let detailsHtml = `
          <div class="grn-details">
            <div class="mb-2">
              <strong>Remarks:</strong>
              <p class="bg-light p-2 rounded small mb-0">${g.remarks || 'No remarks'}</p>
            </div>
            <div class="mb-2">
              <strong>Items:</strong>
              <div class="table-responsive">
                <table class="table table-sm table-striped">
                  <thead>
                    <tr>
                      <th>Item Name</th>
                      <th>Quantity Received</th>
                      <th>Unit Price</th>
                      <th>Amount</th>
                    </tr>
                  </thead>
                  <tbody>
        `;
        
        // Fetch items for this GRN
        $.post('./api/grn_api.php', {action:'getItems', grn_id:grnId}, function(ri){
          if(ri?.status==='success' && Array.isArray(ri.data) && ri.data.length){
            ri.data.forEach(it=>{
              detailsHtml += `
                <tr>
                  <td>${it.item_name || 'N/A'}</td>
                  <td>${Number(it.qty_received ?? it.quantity ?? 0)}</td>
                  <td>${Number(it.unit_price ?? 0)}</td>
                  <td>${Number(it.amount ?? 0)}</td>
                </tr>
              `;
            });
          } else {
            detailsHtml += '<tr><td colspan="4" class="text-center">No items</td></tr>';
          }
          
          // Add total amount row below items
          detailsHtml += `
                  </tbody>
                  <tfoot>
                    <tr>
                      <td colspan="3" class="text-end"><strong>Total Amount:</strong></td>
                      <td><strong>${Number(g.total_amount || 0).toFixed(2)}</strong></td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>
            <div>
              <strong>Document:</strong>
              <div class="border rounded p-2 bg-light">
                ${g.document_path ? 
                    (function(){
                        const url = g.document_path;
                        const ext = String(url).split('.').pop().toLowerCase();
                        if (['png','jpg','jpeg','gif','webp'].includes(ext)) {
                            return `<div class="document-preview cursor-pointer" data-url="${url}">
                                      <img src="${url}" alt="Document" class="img-fluid rounded" style="max-height: 100px;">
                                    </div>`;
                        } else if (ext === 'pdf') {
                            return `<div class="document-preview cursor-pointer" data-url="${url}">
                                      <div class="pdf-preview bg-light border rounded p-2 text-center" style="height: 100px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-file-pdf fa-3x text-danger"></i>
                                        <div class="ms-2">Click to view PDF</div>
                                      </div>
                                    </div>`;
                        } else {
                            return `<div class="document-preview cursor-pointer" data-url="${url}">
                                      <div class="file-preview bg-light border rounded p-2 text-center" style="height: 100px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-file fa-3x text-secondary"></i>
                                        <div class="ms-2">Click to view file</div>
                                      </div>
                                    </div>`;
                        }
                    })() 
                    : '<p class="text-muted mb-0">No document attached</p>'
                }
              </div>
            </div>
          </div>
          `;
          
          container.html(detailsHtml).addClass('loaded');
        }, 'json');
      }, 'json');
    });
  }

  function renderPager(){
    const pages = Math.max(1, Math.ceil(total/perPage));
    const $p = $('#pagination').empty();
    for(let i=1;i<=pages;i++){
      $p.append(`<li class="page-item ${i===page?'active':''}"><a class="page-link" href="#" data-p="${i}">${i}</a></li>`);
    }
  }

  // Document preview click handler
  $(document).on('click', '.document-preview', function(){
    const url = $(this).data('url');
    const ext = String(url).split('.').pop().toLowerCase();
    
    $('#documentPreview').empty();
    $('#downloadDocument').attr('href', url);
    
    if (['png','jpg','jpeg','gif','webp'].includes(ext)) {
      $('#documentPreview').html(`<img src="${url}" alt="Document" class="img-fluid">`);
    } else if (ext === 'pdf') {
      $('#documentPreview').html(`<embed src="${url}" type="application/pdf" width="100%" height="500px" />`);
    } else {
      $('#documentPreview').html(`
        <div class="text-center py-5">
          <i class="fas fa-file fa-5x text-secondary mb-3"></i>
          <h4>File Preview Not Available</h4>
          <p class="text-muted">This file type cannot be previewed. Please download to view.</p>
        </div>
      `);
    }
    
    const modal = new bootstrap.Modal(document.getElementById('documentModal'));
    modal.show();
  });

  // Pagination click
  $(document).on('click', '#pagination .page-link', function(e){ e.preventDefault(); loadGRNs(parseInt($(this).data('p'),10)); });

  // Reset
  $('#resetFilters').on('click', function(e){
    e.preventDefault();
    $('#grnFrom').val('');
    $('#grnTo').val('');
    $('#filterPoNo').val('');
    $('#filterGrnNo').val('');
    $('#invFrom').val('');
    $('#invTo').val('');
    $('#filterInvoiceNo').val('');
    $('#filterBranch').val('');
    $('#filterVendor').val('');
    loadGRNs(1);
  });

  // Auto-apply on change/typing
  $('#grnFrom,#grnTo,#invFrom,#invTo,#filterPoNo,#filterGrnNo,#filterInvoiceNo,#filterBranch,#filterVendor')
    .on('change keyup', ()=>loadGRNs(1));

  // Export triggers (operate on hidden DataTable)
  $('#exportExcel').on('click', function(){ 
    fillExportTable();
    setTimeout(() => {
      if (exportDT) exportDT.button('.buttons-excel').trigger(); 
    }, 500);
  });
  $('#exportPdf').on('click',   function(){ 
    fillExportTable();
    setTimeout(() => {
      if (exportDT) exportDT.button('.buttons-pdf').trigger(); 
    }, 500);
  });

  // Init
  loadGRNs();
});
</script>

<style>
.grn-details-container {
  max-height: 400px;
  overflow-y: auto;
}

.grn-details {
  font-size: 0.85rem;
}

.grn-details .table {
  font-size: 0.8rem;
}

.grn-details .table th {
  background-color: #f8f9fa;
  position: sticky;
  top: 0;
  z-index: 1;
}

.grn-details .table tfoot tr {
  background-color: #f8f9fa;
}

.grn-details img {
  max-width: 100%;
  display: block;
  margin: 0 auto;
}

.document-preview {
  transition: transform 0.2s;
}

.document-preview:hover {
  transform: scale(1.02);
}

.cursor-pointer {
  cursor: pointer;
}
</style>
<?php require_once("footer.php"); ?>