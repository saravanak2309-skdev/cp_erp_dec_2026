<?php
session_start(); 
include_once "connect_db.php";
include_once "page_guard.php";
?>
<style>
div.dt-container div.dt-length select {
    width: 35%; 
}
div.dt-container div.dt-length label {
	width: 55%; 
}
#userForm label{
	font-weight:bold;
}
#userTable td,#userTable th{
	padding:3px;
}
</style>
<div class="mt-2" style="display:none;">
	<nav aria-label="breadcrumb">
	  <ol class="breadcrumb">
		<li class="breadcrumb-item"><a href="javascript:void(0)" onclick="fnSideMenu(1)">Dashboard</a></li>
		<li class="breadcrumb-item active" aria-current="page">User Master</li>
	  </ol>
	</nav>
	</div> 
<div class="container ">
  <h5 class="mb-1 mt-1" style="width:50%;float:left;">User Master</h5>
  <div style="float:right;" class="mt-1 d-flex align-items-center gap-2">
    <?php if($_SESSION['user_type'] == 'ADMIN' || $_SESSION['user_type'] == 'SUPERADMIN') { ?>
    <label style="font-size:0.8rem;font-weight:600;cursor:pointer;white-space:nowrap;">
      <input type="checkbox" id="showHiddenChk" style="margin-right:4px;"> Show Hidden
    </label>
    <?php } ?>
    <button class="btn btn-sm btn-primary" id="addUserBtn">Add User</button>
  </div>
	<div id="table_holder" style="padding:0px;height:83vh !important;width:100%;overflow:auto;font-size:12px;">
	  <div class="table-responsive" id="userDiv">
		
	  </div>
    </div>
</div>

<!-- Bootstrap Modal -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="userForm" class="modal-content">
      <div class="modal-header bg_blue">
        <h5 class="modal-title" id="userModalLabel">Add User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="actionId" value=""> 
		<div class="mb-3">
          <label>User Name</label>
          <input type="text" autocomplete="off" id="user_name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Password</label>
          <input type="text" autocomplete="off" id="pass_word" class="form-control" required>
        </div>
		<div class="mb-3">
			<label>User Type</label> 
			<select class="form-select" id="user_type" >
				<option value="Select">-Select-</option>
				<option value="ADMIN">ADMIN</option>
				<option value="OPERATOR">OPERATOR</option>
				<option value="ACCOUNTANT">ACCOUNTANT</option>
			</select>
        </div>
		<div class="mb-3">
          <label>User Display Name</label>
          <input type="text" autocomplete="off" id="user_display_name" class="form-control" required>
        </div> 
        
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-sm btn-success">Save</button>
        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>
 
<script >

$(document).ready(function () {
	SetUpBasics();
  loadUsers();


  $('#addUserBtn').click(function () {
	
    $('#userForm')[0].reset();
    $('#actionId').val('create');
    $('#userModalLabel').text('Add User');
	$('#user_name').attr("disabled",false); 
    $('#userModal').modal('show');
  });

  $('#userForm').submit(function (e) {
    e.preventDefault();
    //const id = $('#cust-code').val();
   
	 
	if($('#user_type :selected').val() == "Select")
	{
		toastr.error("Select User Type");
		return;
	}
	
    const payload = {
      username:$('#user_name').val(),
      password: $('#pass_word').val(), 
      usertype: $('#user_type :selected').val(),
      displayname: $('#user_display_name').val() 
    };
    var action = $('#actionId').val(); //id ? 'update' : 'create';
    $.ajax({
      url: `api/crud_user_api.php?action=${action}`,
      method: 'POST',
      data: JSON.stringify(payload),
      contentType: 'application/json',
      success: function (response) { 
		   if (response.status == "Success") {
			   toastr.success("Successfully updated.");
				$('#userModal').modal('hide');
				 
				loadUsers();
			}
			else
			{  
				toastr.error(response.status);
				return;
				
			}
        
      } 
    });
  });

  $('#userDiv').on('click', '.editBtn', function () {
    const row = $(this).closest('tr');
	 
    var code = row.attr('data-id'); 
	 
	$('#actionId').val('update');
	$.get('api/crud_user_api.php?action=editrow&code='+encodeURIComponent(code), function (data) {
      let rows = ''; 
	  for(var i=0;i<data.length;i++)
	  { 
			$('#user_name').val(data[i].user_name);
			$('#pass_word').val(data[i].pass_word);
			$('#user_display_name').val(data[i].user_display_name);
			$('#user_type').val(data[i].user_type); 
			 
			$('#user_name').attr("disabled",true);
	  }
	});
    $('#userModalLabel').text('Edit User');
    $('#userModal').modal('show');
  });

  $('#userDiv').on('click', '.deleteBtn', function () {
    if (!confirm('Delete this user?')) return;
    const id = $(this).closest('tr').attr('data-id');
    $.get(`api/crud_user_api.php?action=delete&code=${encodeURIComponent(id)}`, function () {
      loadUsers();
    });
  });

  $('#userDiv').on('click', '.hideBtn', function () {
    const id = $(this).closest('tr').attr('data-id');
    const action = $(this).text().trim();
    if (!confirm(action + ' user "' + id + '"?')) return;
    $.get('api/crud_user_api.php?action=toggle_hide&code=' + encodeURIComponent(id), function (resp) {
      if (resp.status == 'Success') {
        toastr.success('User ' + action.toLowerCase() + ' successfully.');
        loadUsers();
      } else {
        toastr.error(resp.status);
      }
    });
  });
});

  var isAdmin = <?php echo ($_SESSION['user_type'] == 'ADMIN' || $_SESSION['user_type'] == 'SUPERADMIN') ? 'true' : 'false'; ?>;

  if($('#showHiddenChk').length){
    $('#showHiddenChk').on('change', function(){ loadUsers(); });
  }

  function loadUsers() {
    var showHidden = $('#showHiddenChk').is(':checked') ? '1' : '0';
    $.get('api/crud_user_api.php?action=read&show_hidden=' + showHidden, function (data) {
      let rows = '';
	   $('#userDiv').html('');
		rows = '<table class="table table-bordered table-hover" id="userTable">';
		rows += '  <thead class="table-dark">';
		rows += ' <tr> <th>User Name</th><th>Password</th><th>Type</th><th>Display Name</th><th>Actions</th></tr>';
		rows += '</thead><tbody>';

	  for(var i=0;i<data.length;i++)
	  {
		var isHidden = data[i].is_hidden == '1';
		var rowStyle = isHidden ? ' style="opacity:0.5;background:#f1f5f9;"' : '';
		rows += ' <tr data-id="'+data[i].user_name+'"'+rowStyle+'>';
        rows += '     <td>'+ data[i].user_name +'</td>';
        rows += '     <td>'+data[i].pass_word +'</td>';
        rows += '     <td>'+data[i].user_type +'</td>';
        rows += '     <td>'+data[i].user_display_name +'</td>';
        rows += '     <td>';
        rows += '       <button class="btn btn-sm btn-warning editBtn mt-1">Edit</button>';
        rows += '       <button class="btn btn-sm btn-danger deleteBtn mt-1">Delete</button>';
        if(isAdmin){
          if(isHidden){
            rows += '       <button class="btn btn-sm btn-success hideBtn mt-1">Unhide</button>';
          } else {
            rows += '       <button class="btn btn-sm btn-secondary hideBtn mt-1">Hide</button>';
          }
        }
        rows += '     </td>';
        rows += '   </tr>';
	  }
      rows += ' </tbody></table>';
      $('#userDiv').html(rows);
		var table = $('#userTable').DataTable({  "lengthMenu": [[5,10, 25, 50, -1], [5,10, 25, 50, "All"]] });
    });
  }
</script>
 
