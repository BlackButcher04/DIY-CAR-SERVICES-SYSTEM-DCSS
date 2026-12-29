<?php
if (!isset($auditStream) || !in_array($auditStream,['Customer','Staff'],true) || basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) { http_response_code(404); exit; }
include 'header.php';
dcss_require_staff($conn,true);
$stmt=mysqli_prepare($conn,'SELECT event_id,actor_id,actor_role,action,resource,resource_id,outcome,occurred_at FROM audit_event WHERE stream=? ORDER BY event_id DESC LIMIT 200');
mysqli_stmt_bind_param($stmt,'s',$auditStream); mysqli_stmt_execute($stmt);
$events=mysqli_stmt_get_result($stmt);
?>
<section class="card" style="padding:24px"><h2><?= htmlspecialchars($pageTitle) ?></h2><p>Most recent 200 events. Times use the database timezone.</p>
<table class="table"><thead><tr><th>Time</th><th>Actor ID</th><th>Role</th><th>Action</th><th>Resource ID</th><th>Outcome</th></tr></thead><tbody>
<?php while($event=mysqli_fetch_assoc($events)): ?><tr><td><?= htmlspecialchars($event['occurred_at']) ?></td><td><?= htmlspecialchars((string)($event['actor_id'] ?? '—')) ?></td><td><?= htmlspecialchars($event['actor_role']) ?></td><td><?= htmlspecialchars($event['action']) ?></td><td><?= htmlspecialchars($event['resource']) ?> #<?= htmlspecialchars((string)($event['resource_id'] ?? '—')) ?></td><td><?= htmlspecialchars($event['outcome']) ?></td></tr><?php endwhile; ?>
</tbody></table></section>
<?php mysqli_close($conn); ?></body></html>
