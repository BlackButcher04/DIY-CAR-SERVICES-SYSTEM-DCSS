<?php include 'header.php';
$staffRows = mysqli_query($conn, "SELECT u.userID,u.firstName,u.lastName,u.email,a.access_status FROM user u JOIN admin a ON a.userID=u.userID WHERE u.userType='Subadmin' ORDER BY u.userID DESC");
$permissionLabels = ['dashboard'=>'Dashboard (sensitive data)', 'bookings'=>'Bookings and workflow actions', 'payment_records'=>'Payment records', 'service_pdf_report'=>'Service PDF report', 'services_crud'=>'Services catalogue and edits', 'website_preferences'=>'Website preferences', 'operations_settings'=>'Operations settings', 'payment_gateway'=>'Payment gateway', 'email_settings'=>'Email settings'];
$grants = [];
$grantedRows = mysqli_query($conn, 'SELECT userID, permission_key FROM staff_permission');
while ($grant = mysqli_fetch_assoc($grantedRows)) $grants[(int)$grant['userID']][$grant['permission_key']] = true;
?>
<section class="card" style="padding:24px">
<h2>User Access Control</h2><p>New subadmins stay pending until you approve them.</p>
<?php if (isset($_SESSION['access_message'])): ?><p class="notice notice-info"><?= htmlspecialchars($_SESSION['access_message']) ?></p><?php unset($_SESSION['access_message']); endif; ?>
<form method="post" action="actions/user_access_action.php">
<?= dcss_csrf_field() ?><input type="hidden" name="operation" value="create">
<div class="field"><label>First name</label><input name="first_name" required maxlength="100"></div>
<div class="field"><label>Last name</label><input name="last_name" required maxlength="100"></div>
<div class="field"><label>Email</label><input name="email" type="email" required maxlength="190"></div>
<div class="field"><label>Temporary password</label><input name="password" type="password" required minlength="8" autocomplete="new-password"></div>
<button class="btn btn-primary" type="submit">Create pending subadmin</button>
</form></section>
<section class="card" style="padding:24px;margin-top:20px"><h2>Subadmin accounts</h2>
<table class="table"><thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php while ($row=mysqli_fetch_assoc($staffRows)): ?>
<tr><td><?= htmlspecialchars(trim($row['firstName'].' '.$row['lastName'])) ?></td><td><?= htmlspecialchars($row['email']) ?></td><td><?= htmlspecialchars($row['access_status']) ?></td><td>
<form method="post" action="actions/user_access_action.php"><?= dcss_csrf_field() ?><input type="hidden" name="operation" value="permissions"><input type="hidden" name="user_id" value="<?= (int)$row['userID'] ?>">
<?php foreach ($permissionLabels as $key=>$label): ?><label style="display:block"><input type="checkbox" name="permissions[]" value="<?= htmlspecialchars($key) ?>" <?= isset($grants[(int)$row['userID']][$key]) ? 'checked' : '' ?>> <?= htmlspecialchars($label) ?></label><?php endforeach; ?>
<button class="btn btn-sm btn-primary" type="submit">Save permissions</button></form>
<?php foreach (['approve'=>'Approve','reject'=>'Reject','revoke'=>'Revoke'] as $op=>$label): ?>
<?php if (($op==='approve' && $row['access_status']==='Pending') || ($op==='reject' && $row['access_status']==='Pending') || ($op==='revoke' && $row['access_status']==='Approved')): ?>
<form method="post" action="actions/user_access_action.php" style="display:inline"><?= dcss_csrf_field() ?><input type="hidden" name="operation" value="<?= $op ?>"><input type="hidden" name="user_id" value="<?= (int)$row['userID'] ?>"><button class="btn btn-sm btn-soft" type="submit"><?= $label ?></button></form>
<?php endif; endforeach; ?></td></tr>
<?php endwhile; ?></tbody></table></section>
<?php mysqli_close($conn); ?></body></html>
