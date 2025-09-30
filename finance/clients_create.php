<?php /* clients_manage.php (or your file name) */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Clients Management</title>
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <style>
    body{background:#f4f6f9; margin:0;}
    .card{box-shadow:0 2px 12px rgba(0,0,0,.06)}
    .form-control,.form-select{font-size:.875rem;padding:.375rem .5rem}
    .form-label{font-weight:600;font-size:.85rem;color:#444}
    .table thead th{background:#f1f3f6}
    .sidebar-card{max-height:86vh;overflow:auto}
    .search-bar .form-control{flex:1}
  </style>
</head>
<body>

<?php include 'nav.php'; ?> <!-- ✅ Navbar -->

<div class="container-fluid py-3">
  <div class="row g-3">
    
    <!-- Left: Form (1/2) -->
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-primary text-white fw-semibold">Clients Form</div>
        <div class="card-body">
          <form id="clientForm" autocomplete="off">
            <input type="hidden" id="client_id" name="client_id">
            <input type="hidden" id="id" name="id">
            
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Client Name*</label>
                <input type="text" class="form-control" id="client_name" name="client_name" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Company Name</label>
                <input type="text" class="form-control" id="company_name" name="company_name">
              </div>
              <div class="col-md-6">
                <label class="form-label">City</label>
                <input type="text" class="form-control" id="city" name="city">
              </div>
              <div class="col-md-6">
                <label class="form-label">State</label>
                <input type="text" class="form-control" id="state" name="state">
              </div>
              <div class="col-md-6">
                <label class="form-label">Pin Code</label>
                <input type="text" class="form-control" id="pin_code" name="pin_code">
              </div>
              <div class="col-md-6">
                <label class="form-label">Mobile Number*</label>
                <input type="text" class="form-control" id="mobile_number" name="mobile_number" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email*</label>
                <input type="email" class="form-control" id="email" name="email" required>
              </div>

              <div class="col-12">
                <label class="form-label">Address</label>
                <textarea class="form-control" id="address" name="address" rows="2"></textarea>
              </div>
              <div class="col-12">
                <label class="form-label">Billing Address</label>
                <textarea class="form-control" id="billing_address" name="billing_address" rows="2"></textarea>
              </div>
              <div class="col-12">
                <label class="form-label">Shipping Address</label>
                <textarea class="form-control" id="shipping_address" name="shipping_address" rows="2"></textarea>
              </div>

              <div class="col-12 d-flex gap-2">
                <button type="submit" id="saveBtn" class="btn btn-primary btn-sm px-3">Save</button>
                <button type="button" id="resetBtn" class="btn btn-secondary btn-sm px-3">Reset</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Right: Search + Table (1/2) -->
    <div class="col-lg-6">
      <div class="card sidebar-card">
        <div class="card-header bg-dark text-white fw-semibold">Clients</div>
        <div class="card-body">
          
          <!-- Simple Search Bar -->
          <div class="search-bar d-flex gap-2 mb-3">
            <input type="text" class="form-control" id="searchInput" placeholder="Search by name, company, mobile, or email">
            <button class="btn btn-primary btn-sm" id="searchBtn">Search</button>
            <button class="btn btn-outline-secondary btn-sm" id="clearBtn">Clear</button>
          </div>

          <!-- Table -->
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" id="clientsTable">
              <thead>
                <tr>
                  <th>S.No</th>
                  <th>Client Name</th>
                  <th>Company</th>
                  <th>City</th>
                  <th>State</th>
                  <th>Mobile</th>
                  <th>Email</th>
                  <th style="width:140px">Actions</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

        </div>
      </div>
    </div>

  </div>
</div>

<script>
$(function () {
  const apiUrl = 'api/clients_api.php';

  // ---- Load table with optional search ----
  function loadClients(search = '') {
    $.post(apiUrl, { action: 'list', search: search }, function(res) {
      const rows = (res && res.data) ? res.data : [];
      let html = '';
      rows.forEach(c => {
        html += `<tr>
          <td>${c.sno ?? ''}</td>
          <td>${c.client_name ?? ''}</td>
          <td>${c.company_name ?? ''}</td>
          <td>${c.city ?? ''}</td>
          <td>${c.state ?? ''}</td>
          <td>${c.mobile_number ?? ''}</td>
          <td>${c.email ?? ''}</td>
          <td class="d-flex gap-1">
            <button class="btn btn-outline-primary btn-sm editBtn" data-id="${c.id}">Edit</button>
            
          </td>
        </tr>`;
      });
      $('#clientsTable tbody').html(html);
    }, 'json');
  }
// <button class="btn btn-outline-danger btn-sm deleteBtn" data-id="${c.id}">Delete</button> Can be added  line 149

  // Initial load
  loadClients();

  // ---- Search ----
  $('#searchBtn').on('click', function() {
    const keyword = $('#searchInput').val().trim();
    loadClients(keyword);
  });

  // Enter key in search bar triggers search
  $('#searchInput').on('keydown', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      $('#searchBtn').click();
    }
  });

  // ---- Clear ----
  $('#clearBtn').on('click', function() {
    $('#searchInput').val('');
    loadClients();
  });

  // ---- Reset form ----
  $('#resetBtn').on('click', function() {
    $('#clientForm')[0].reset();
    $('#client_id').val('');
    $('#id').val('');
    $('#saveBtn').text('Save');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // ---- Create / Edit Submit with Redirect ----
  $('#clientForm').on('submit', function(e) {
    e.preventDefault();
    const hasId = $('#client_id').val();
    const action = hasId ? 'edit' : 'create';

    // ensure `id` is also sent on edit
    if (hasId && !$('#id').val()) {
      $('#id').val($('#client_id').val());
    }

    const formData = $(this).serialize() + '&action=' + action;

    $.post(apiUrl, formData, function(res) {
      if (res && res.status === 'success') {
        alert(hasId ? 'Updated successfully' : 'Saved successfully');
        window.location.href = 'clients.php'; // redirect after save/update
      } else {
        alert((res && res.message) || 'Error saving client');
      }
    }, 'json');
  });

  // ---- Edit ----
  $(document).on('click', '.editBtn', function() {
    const id = $(this).data('id');
    $.post(apiUrl, { action: 'getClient', id }, function(res) {
      if (res && res.status === 'success') {
        const c = res.data || {};
        $('#client_id').val(c.client_id || c.id || id);
        $('#id').val(c.id || c.client_id || id);

        $('#client_name').val(c.client_name || '');
        $('#company_name').val(c.company_name || '');
        $('#city').val(c.city || '');
        $('#state').val(c.state || '');
        $('#pin_code').val(c.pin_code || '');
        $('#mobile_number').val(c.mobile_number || '');
        $('#email').val(c.email || '');
        $('#address').val(c.address || '');
        $('#billing_address').val(c.billing_address || '');
        $('#shipping_address').val(c.shipping_address || '');

        $('#saveBtn').text('Update');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      } else {
        alert((res && res.message) || 'Failed to load client');
      }
    }, 'json');
  });

  // ---- Delete with Redirect ----
  $(document).on('click', '.deleteBtn', function() {
    if (!confirm('Delete this client?')) return;
    const id = $(this).data('id');
    $.post(apiUrl, { action: 'delete', id }, function(res) {
      if (res && res.status === 'success') {
        alert('Deleted successfully');
        window.location.href = 'clients.php'; // redirect after delete
      } else {
        alert((res && res.message) || 'Error deleting client');
      }
    }, 'json');
  });
});
</script>

<!-- Bootstrap 5 JS (optional) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
