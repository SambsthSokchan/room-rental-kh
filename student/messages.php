<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';
require_once '../class/Message.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: ../");
    exit();
}

$messageObj = new Message();
$conversations = $messageObj->getAllConversations($_SESSION['user_id']);

// Mark all as read when opening the inbox
$stmt_read = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ?");
$stmt_read->execute([$_SESSION['user_id']]);

include '../includes/header.php';
?>

<style>
    .conversation-card {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 20px;
        box-shadow: var(--shadow-sm);
        margin-bottom: 20px;
        overflow: hidden;
        transition: all 0.3s;
    }
    .conversation-card:hover {
        border-color: var(--color-secondary);
        box-shadow: var(--shadow-md);
    }
    .conversation-header {
        padding: 25px;
        display: flex;
        gap: 25px;
        cursor: pointer;
        position: relative;
    }
    .conversation-header::-webkit-details-marker {
        display: none;
    }
    details > summary {
        list-style: none;
    }
    .conversation-body {
        padding: 0 25px 25px 25px;
        border-top: 1px solid var(--color-divider);
        background: var(--color-surface-2);
    }
    .chat-history {
        display: flex;
        flex-direction: column;
        gap: 15px;
        max-height: 400px;
        overflow-y: auto;
        padding: 20px 0;
    }
    .chat-bubble {
        max-width: 80%;
        padding: 12px 18px;
        border-radius: 18px;
        font-size: 15px;
        line-height: 1.5;
        position: relative;
        word-break: break-word;
        overflow-wrap: break-word;
    }
    .chat-bubble.received {
        align-self: flex-start;
        background: white;
        border: 1px solid var(--color-divider);
        border-bottom-left-radius: 4px;
        color: var(--color-text);
    }
    .chat-bubble.sent {
        align-self: flex-end;
        background: var(--color-secondary);
        color: white;
        border-bottom-right-radius: 4px;
    }
    .chat-time {
        font-size: 11px;
        margin-top: 5px;
        opacity: 0.7;
    }
    .reply-box {
        display: flex;
        gap: 15px;
        margin-top: 20px;
    }
    .reply-box textarea {
        flex: 1;
        border-radius: 20px;
        padding: 15px;
        border: 1px solid var(--color-divider);
        resize: none;
        height: 60px;
        font-family: inherit;
    }
    .reply-box textarea:focus {
        outline: none;
        border-color: var(--color-secondary);
        box-shadow: 0 0 0 3px var(--color-secondary-highlight);
    }
    .reply-btn {
        background: var(--color-secondary);
        color: white;
        border: none;
        border-radius: 50%;
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.2s, box-shadow 0.2s;
        box-shadow: 0 4px 10px var(--color-secondary-highlight);
    }
    .reply-btn:hover {
        transform: scale(1.05);
    }
</style>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-label">Your Inbox</p>
                <h2 class="section-title">Messages</h2>
                <p class="section-subtitle">Read replies and coordinate your room visits.</p>
            </div>
            <div style="display: flex; gap: 12px; align-items: center;">
                <button onclick="openSupportModal()" class="btn btn-primary" style="background: var(--color-secondary); color: white; border: none; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    Contact Support
                </button>
                <a href="dashboard.php" class="btn btn-outline">Back to Dashboard</a>
            </div>
        </div>

        <?php 
            $latest_activity = 0;
            if (count($conversations) > 0) {
                // The first conversation is the most recent because we sorted them
                $keys = array_keys($conversations);
                $latest_activity = strtotime($conversations[$keys[0]]['last_activity']);
            }
        ?>
        <div id="inbox-container" data-latest="<?php echo $latest_activity; ?>">
            <?php if (count($conversations) > 0): ?>
                <?php foreach ($conversations as $convKey => $conv): ?>
                    <details class="conversation-card">
                        <summary class="conversation-header">
                            <div style="width: 56px; height: 56px; background: var(--color-secondary-highlight); color: var(--color-secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
                                <?php echo htmlspecialchars($conv['other_user_initial']); ?>
                            </div>
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                    <div>
                                        <h4 style="font-size: 18px; font-weight: 800; color: var(--color-text); margin-bottom: 4px; font-family: var(--font-body);"><?php echo htmlspecialchars($conv['other_user_name']); ?></h4>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <?php if ($conv['other_user_role'] === 'admin'): ?>
                                                <span class="badge" style="background: var(--color-secondary); color: white; font-size: 11px; padding: 4px 10px; font-weight: 700;">SUPPORT</span>
                                                <span style="font-size: 13px; font-weight: 600; color: var(--color-primary);">Support Ticket</span>
                                            <?php else: ?>
                                                <span class="badge" style="background: var(--color-surface-2); color: var(--color-text-muted); font-size: 11px; padding: 4px 10px; font-weight: 700;">LANDLORD</span>
                                                <span style="font-size: 13px; font-weight: 600; color: var(--color-primary);"><?php echo htmlspecialchars($conv['room_title']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <span style="font-size: 12px; color: var(--color-text-muted); font-weight: 600; background: var(--color-surface-2); padding: 6px 12px; border-radius: 20px;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px; vertical-align: -2px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        <?php echo date("M d, Y • h:i A", strtotime($conv['last_activity'])); ?>
                                    </span>
                                </div>
                                <div style="color: var(--color-text-muted); font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 600px;">
                                    <?php 
                                        $lastMsg = end($conv['messages']);
                                        if ($lastMsg['is_mine']) {
                                            echo "<strong>You:</strong> " . htmlspecialchars($lastMsg['message']);
                                        } else {
                                            echo htmlspecialchars($lastMsg['message']);
                                        }
                                    ?>
                                </div>
                            </div>
                            <div style="position: absolute; right: 25px; bottom: 25px; color: var(--color-secondary);">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                            </div>
                        </summary>
                        
                        <div class="conversation-body">
                            <div class="chat-history">
                                <?php foreach ($conv['messages'] as $msg): ?>
                                    <div class="chat-bubble <?php echo $msg['is_mine'] ? 'sent' : 'received'; ?>">
                                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                        <div class="chat-time" style="text-align: <?php echo $msg['is_mine'] ? 'right' : 'left'; ?>">
                                            <?php echo date("M d, h:i A", strtotime($msg['created_at'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <form class="inline-reply-form" onsubmit="sendInlineReply(event, this)">
                                <input type="hidden" name="receiver_id" value="<?php echo $conv['other_user_id']; ?>">
                                <input type="hidden" name="room_id" value="<?php echo $conv['room_id']; ?>">
                                <div class="reply-box">
                                    <textarea name="message" required placeholder="Type your reply to <?php echo htmlspecialchars($conv['other_user_name']); ?>..."></textarea>
                                    <button type="submit" class="reply-btn" title="Send Reply">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </details>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="padding: 80px 20px; text-align: center; background: var(--color-surface); border: 2px dashed var(--color-divider); border-radius: 24px;">
                    <div style="width: 80px; height: 80px; background: var(--color-surface-2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px; color: var(--color-text-faint);">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </div>
                    <h4 style="font-size: 20px; font-weight: 800; margin-bottom: 10px;">Your inbox is empty</h4>
                    <p style="color: var(--color-text-muted); font-size: 15px; margin-bottom: 25px;">When landlords reply to your inquiries, they will appear here.</p>
                    <a href="../rooms.php" class="btn btn-primary" style="padding: 12px 30px; border-radius: 14px;">Browse Rooms</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
function sendInlineReply(e, form) {
    e.preventDefault();
    const btn = form.querySelector('.reply-btn');
    const originalIcon = btn.innerHTML;
    const formData = new FormData(form);
    
    btn.disabled = true;
    btn.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>'; // Loading icon

    fetch('../process-message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            form.querySelector('textarea').value = '';
            // Immediately fetch updates to show the new message
            fetchUpdates();
        } else {
            window.showToast(data.message, 'error');
        }
    })
    .catch(error => {
        window.showToast('Something went wrong. Please try again.', 'error');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = originalIcon;
    });
}

function fetchUpdates() {
    fetch(window.location.href)
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newInbox = doc.getElementById('inbox-container');
            const oldInbox = document.getElementById('inbox-container');
            
            if (!newInbox || !oldInbox) return;

            const newLatest = newInbox.getAttribute('data-latest');
            const oldLatest = oldInbox.getAttribute('data-latest');

            if (newLatest !== oldLatest) {
                // Save state
                const openDetails = Array.from(oldInbox.querySelectorAll('details[open]')).map(d => d.querySelector('input[name="receiver_id"]').value + '_' + d.querySelector('input[name="room_id"]').value);
                
                const typedTexts = {};
                let activeId = null;
                
                oldInbox.querySelectorAll('textarea').forEach(ta => {
                    const id = ta.closest('form').querySelector('input[name="receiver_id"]').value + '_' + ta.closest('form').querySelector('input[name="room_id"]').value;
                    if (ta.value.trim() !== '') {
                        typedTexts[id] = ta.value;
                    }
                    if (document.activeElement === ta) {
                        activeId = id;
                    }
                });
                
                oldInbox.innerHTML = newInbox.innerHTML;
                oldInbox.setAttribute('data-latest', newLatest);
                
                // Restore state
                Array.from(oldInbox.querySelectorAll('details')).forEach(d => {
                    const id = d.querySelector('input[name="receiver_id"]').value + '_' + d.querySelector('input[name="room_id"]').value;
                    if (openDetails.includes(id)) {
                        d.setAttribute('open', '');
                    }
                    if (typedTexts[id]) {
                        d.querySelector('textarea').value = typedTexts[id];
                    }
                    if (activeId === id) {
                        d.querySelector('textarea').focus();
                    }
                });
            }
        })
        .catch(err => console.error('Polling error:', err));
}
</script>

<!-- Support Modal -->
<?php
// Fetch first room id to use as fallback/default
$room_stmt = $pdo->query("SELECT id FROM rooms LIMIT 1");
$default_room_id = $room_stmt->fetchColumn() ?: 1;
?>
<div class="modal-overlay" id="modal-support" role="dialog" aria-labelledby="modal-support-title">
  <div class="modal" style="max-width: 450px;">
    <div class="modal-header">
      <h3 id="modal-support-title">Contact Support / Admin</h3>
      <button class="modal-close" onclick="closeModal('support')" aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <form id="support-message-form" onsubmit="sendSupportMessage(event)">
        <input type="hidden" name="receiver_id" value="1">
        <input type="hidden" name="room_id" value="<?php echo $default_room_id; ?>">
        <div class="modal-body">
            <div class="form-group">
                <label for="support-msg-text">How can our support team help you?</label>
                <textarea name="message" id="support-msg-text" required placeholder="Type your message to the administrator here..." style="width: 100%; padding: 15px; border-radius: var(--radius-lg); border: 1px solid var(--color-border); background: var(--color-surface-2); font-family: inherit; resize: none; min-height: 120px;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('support')">Cancel</button>
            <button type="submit" class="btn btn-primary">Send Message</button>
        </div>
    </form>
  </div>
</div>

<script>
function openSupportModal() {
    openModal('support');
}
function sendSupportMessage(e) {
    e.preventDefault();
    const form = document.getElementById('support-message-form');
    const formData = new FormData(form);
    
    fetch('../process-message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('support');
            form.reset();
            window.showToast('✅ Message sent to Support! Admin will reply soon.', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            window.showToast(data.message, 'error');
        }
    })
    .catch(err => {
        window.showToast('Failed to send support message.', 'error');
    });
}
// Real-time Inbox Polling
setInterval(fetchUpdates, 3000);
</script>

<?php include '../includes/footer.php'; ?>
