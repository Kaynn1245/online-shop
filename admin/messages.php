<?php
/* admin/messages.php - messages sent from the contact form */
$admin_title = 'Messages'; $admin_active = 'messages';
require 'includes/admin_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    run('DELETE FROM contact_messages WHERE id = ?', 'i', [(int)$_POST['id']]);
    set_flash('success', 'Message deleted.'); redirect('messages.php');
}
$rows = fetch_all('SELECT * FROM contact_messages ORDER BY id DESC');
?>
<?php foreach ($rows as $m): ?>
<div class="panel">
    <div class="row-actions" style="justify-content:space-between"><div><strong><?= e($m['subject']) ?></strong><br><small class="muted"><?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt; · <?= e($m['created_at']) ?></small></div>
        <form method="post" onsubmit="return confirm('Delete this message?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn btn-danger btn-sm">Delete</button></form></div>
    <p style="margin:12px 0 0"><?= nl2br(e($m['message'])) ?></p>
</div>
<?php endforeach; if (!$rows): ?><div class="panel empty-row">No messages yet.</div><?php endif; ?>
<?php require 'includes/admin_footer.php'; ?>
