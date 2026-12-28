<?php
/**
 * Admin Panel — Contact Messages
 */
require_once __DIR__ . '/includes/admin-auth.php';

$adminPage = 'messages';
$adminTitle = 'Messages';

// Handle actions via POST (CSRF-protected, not GET)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $action = $_POST['action'] ?? '';
    $msgId = (int) ($_POST['msg_id'] ?? 0);

    if ($msgId) {
        if ($action === 'read') {
            dbExecute('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$msgId]);
        } elseif ($action === 'delete') {
            dbExecute('DELETE FROM contact_messages WHERE id = ?', [$msgId]);
        }
    }
    redirect(siteUrl('admin/messages.php'));
}

$messages = dbFetchAll('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 100');
$csrfToken = generateCsrfToken();

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-card">
    <?php if (empty($messages)): ?>
    <div class="empty-state">
        <div class="empty-state__icon"><?= icon('message', 64) ?></div>
        <h2 class="empty-state__title">No messages yet</h2>
        <p class="empty-state__text">Contact form submissions will appear here.</p>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr><th>Status</th><th>Name</th><th>Email</th><th>Message</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($messages as $msg): ?>
                <tr style="<?= !$msg['is_read'] ? 'background:rgba(var(--clr-accent-rgb),0.03);' : '' ?>">
                    <td>
                        <?php if (!$msg['is_read']): ?>
                        <span class="status status--unread">New</span>
                        <?php else: ?>
                        <span class="status status--active">Read</span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e($msg['name']) ?></strong></td>
                    <td><a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a></td>
                    <td style="max-width:300px;">
                        <p class="body-sm" style="white-space:pre-wrap;"><?= e(truncate($msg['message'], 150)) ?></p>
                        <?php if ($msg['phone']): ?>
                        <span class="body-sm text-muted">📱 <?= e($msg['phone']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><span class="body-sm text-muted"><?= timeAgo($msg['created_at']) ?></span></td>
                    <td>
                        <div class="admin-table__actions">
                            <?php if (!$msg['is_read']): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="read">
                                <input type="hidden" name="msg_id" value="<?= (int) $msg['id'] ?>">
                                <button type="submit" class="btn btn--sm btn-ghost" style="border:1px solid var(--clr-border);" aria-label="Mark message from <?= e($msg['name']) ?> as read">
                                    <?= icon('check', 14) ?> Read
                                </button>
                            </form>
                            <?php endif; ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this message?')">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="msg_id" value="<?= (int) $msg['id'] ?>">
                                <button type="submit" class="btn btn--sm btn-ghost" style="border:1px solid var(--clr-border);color:var(--clr-error);" aria-label="Delete message from <?= e($msg['name']) ?>">
                                    <?= icon('trash', 14) ?>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
