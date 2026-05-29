<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';
require_once '../class/Message.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../");
    exit();
}

$messageObj = new Message();
$conversations = $messageObj->getAllConversations($_SESSION['user_id']);

// Mark all as read when opening the inbox
$stmt_read = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ?");
$stmt_read->execute([$_SESSION['user_id']]);

// Fetch all messages in the system for auditing
$stmt = $pdo->query("SELECT m.*, r.title as room_title, 
                    s.first_name as s_first, s.last_name as s_last, s.role as s_role,
                    rv.first_name as r_first, rv.last_name as r_last, rv.role as r_role
                    FROM messages m 
                    JOIN rooms r ON m.room_id = r.id 
                    JOIN users s ON m.sender_id = s.id 
                    JOIN users rv ON m.receiver_id = rv.id 
                    ORDER BY m.created_at DESC");
$all_messages = $stmt->fetchAll();

// Grouped system conversations
$all_system_convs = $messageObj->getAllSystemConversations();

include '../includes/header.php';
?>

<style>
    /* Tab Navigation Styles */
    .tab-navigation {
        display: flex;
        gap: 15px;
        margin-bottom: 30px;
        border-bottom: 2px solid var(--color-divider);
        padding-bottom: 10px;
    }
    .tab-btn {
        background: none;
        border: none;
        padding: 12px 24px;
        font-size: 15px;
        font-weight: 700;
        color: var(--color-text-muted);
        cursor: pointer;
        border-radius: 12px;
        transition: all 0.2s;
    }
    .tab-btn:hover {
        color: var(--color-primary);
        background: var(--color-primary-highlight);
    }
    .tab-btn.active {
        color: white;
        background: var(--color-primary);
    }

    /* Inbox Styles */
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
        border-color: var(--color-primary);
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
        background: var(--color-primary);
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
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px var(--color-primary-highlight);
    }
    .reply-btn {
        background: var(--color-primary);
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
        box-shadow: 0 4px 10px var(--color-primary-highlight);
    }
    .reply-btn:hover {
        transform: scale(1.05);
    }
</style>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-label">Communication Center</p>
                <h2 class="section-title">Messages & Logs</h2>
                <p class="section-subtitle">Manage direct support messages and monitor all system communications.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline">Back to Panel</a>
        </div>

        <!-- Tab Navigation -->
        <div class="tab-navigation">
            <button id="tab-btn-inbox" class="tab-btn active" onclick="switchTab('inbox')">My Inbox</button>
            <button id="tab-btn-audit" class="tab-btn" onclick="switchTab('audit')">System Audit Log</button>
        </div>

        <!-- TAB CONTENT 1: MY INBOX -->
        <div id="tab-content-inbox" class="tab-content">
            <?php 
                $latest_activity = 0;
                if (count($conversations) > 0) {
                    $keys = array_keys($conversations);
                    $latest_activity = strtotime($conversations[$keys[0]]['last_activity']);
                }
            ?>
            <div id="inbox-container" data-latest="<?php echo $latest_activity; ?>">
                <?php if (count($conversations) > 0): ?>
                    <?php foreach ($conversations as $convKey => $conv): ?>
                        <details class="conversation-card">
                            <summary class="conversation-header">
                                <div style="width: 56px; height: 56px; background: var(--color-primary-highlight); color: var(--color-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
                                    <?php echo htmlspecialchars($conv['other_user_initial']); ?>
                                </div>
                                <div style="flex: 1;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                        <div>
                                            <h4 style="font-size: 18px; font-weight: 800; color: var(--color-text); margin-bottom: 4px; font-family: var(--font-body);"><?php echo htmlspecialchars($conv['other_user_name']); ?></h4>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span class="badge <?php echo $conv['other_user_role'] === 'admin' ? 'badge-primary' : ($conv['other_user_role'] === 'landlord' ? 'badge-secondary' : 'badge-highlight'); ?>" style="padding: 4px 10px; font-size: 11px; border-radius: 8px; font-weight: 700; background: var(--color-surface-2); text-transform: uppercase;">
                                                    <?php echo htmlspecialchars($conv['other_user_role']); ?>
                                                </span>
                                                <span style="font-size: 13px; font-weight: 600; color: var(--color-primary);">
                                                    Support Ticket
                                                </span>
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
                                <div style="position: absolute; right: 25px; bottom: 25px; color: var(--color-primary);">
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
                        <p style="color: var(--color-text-muted); font-size: 15px;">When landlords or students send support messages directly to you, they will appear here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB CONTENT 2: SYSTEM AUDIT LOG -->
        <div id="tab-content-audit" class="tab-content" style="display: none;">
            <div id="audit-container">
                <?php if (count($all_system_convs) > 0): ?>
                    <?php foreach ($all_system_convs as $sysConv): ?>
                        <?php 
                            $is_support = ($sysConv['participant1_role'] === 'admin' || $sysConv['participant2_role'] === 'admin');
                        ?>
                        <details class="conversation-card">
                            <summary class="conversation-header">
                                <div style="display: flex; gap: 10px;">
                                    <div style="width: 50px; height: 50px; background: var(--color-primary-highlight); color: var(--color-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
                                        <?php echo htmlspecialchars($sysConv['participant1_initial']); ?>
                                    </div>
                                    <div style="width: 50px; height: 50px; background: var(--color-surface-2); color: var(--color-text-muted); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(0,0,0,0.05); margin-left: -20px; border: 2px solid white;">
                                        <?php echo htmlspecialchars($sysConv['participant2_initial']); ?>
                                    </div>
                                </div>
                                <div style="flex: 1; padding-left: 15px;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                        <div>
                                            <h4 style="font-size: 16px; font-weight: 800; color: var(--color-text); margin-bottom: 4px; font-family: var(--font-body);">
                                                <?php echo htmlspecialchars($sysConv['participant1_name']); ?> 
                                                <span style="color: var(--color-text-faint); font-weight: 400; font-size: 14px;">&</span> 
                                                <?php echo htmlspecialchars($sysConv['participant2_name']); ?>
                                            </h4>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span class="badge <?php echo $is_support ? 'badge-primary' : 'badge-highlight'; ?>" style="padding: 4px 10px; font-size: 11px; border-radius: 8px; font-weight: 700; background: var(--color-surface-2); text-transform: uppercase;">
                                                    <?php echo $is_support ? 'SUPPORT TICKET' : 'INQUIRY'; ?>
                                                </span>
                                                <span style="font-size: 13px; font-weight: 600; color: var(--color-text-muted);">
                                                    Room: <span style="color: var(--color-primary);"><?php echo htmlspecialchars($sysConv['room_title']); ?></span>
                                                </span>
                                            </div>
                                        </div>
                                        <span style="font-size: 12px; color: var(--color-text-muted); font-weight: 600; background: var(--color-surface-2); padding: 6px 12px; border-radius: 20px;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px; vertical-align: -2px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                            <?php echo date("M d, Y • h:i A", strtotime($sysConv['last_activity'])); ?>
                                        </span>
                                    </div>
                                    <div style="color: var(--color-text-muted); font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 600px;">
                                        <?php 
                                            $lastMsg = end($sysConv['messages']);
                                            echo "<strong>" . htmlspecialchars($lastMsg['sender_name']) . ":</strong> " . htmlspecialchars($lastMsg['message']);
                                        ?>
                                    </div>
                                </div>
                                <div style="position: absolute; right: 25px; bottom: 25px; color: var(--color-primary);">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                                </div>
                            </summary>
                            
                            <div class="conversation-body">
                                <div class="chat-history">
                                    <?php foreach ($sysConv['messages'] as $msg): ?>
                                        <?php $is_p1 = ($msg['sender_id'] == $sysConv['participant1_id']); ?>
                                        <div class="chat-bubble <?php echo $is_p1 ? 'sent' : 'received'; ?>" style="<?php echo $is_p1 ? 'background: var(--color-surface-2); color: var(--color-text); border: 1px solid var(--color-divider); align-self: flex-end; border-bottom-right-radius: 4px; border-bottom-left-radius: 18px;' : 'background: white; color: var(--color-text); border: 1px solid var(--color-divider); align-self: flex-start; border-bottom-left-radius: 4px; border-bottom-right-radius: 18px;'; ?>">
                                            <div style="font-size: 11px; font-weight: 700; color: var(--color-text-muted); margin-bottom: 4px; text-transform: uppercase;">
                                                <?php echo htmlspecialchars($msg['sender_name']); ?>
                                            </div>
                                            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                            <div class="chat-time" style="text-align: <?php echo $is_p1 ? 'right' : 'left'; ?>">
                                                <?php echo date("M d, h:i A", strtotime($msg['created_at'])); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </details>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding: 80px 20px; text-align: center; background: var(--color-surface); border: 2px dashed var(--color-divider); border-radius: 24px;">
                        <div style="width: 80px; height: 80px; background: var(--color-surface-2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px; color: var(--color-text-faint);">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </div>
                        <h4 style="font-size: 20px; font-weight: 800; margin-bottom: 10px;">Audit log is empty</h4>
                        <p style="color: var(--color-text-muted); font-size: 15px;">No communications have been recorded in the system yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
// Tab Switching logic
function switchTab(tabId) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(content => content.style.display = 'none');
    
    document.getElementById('tab-btn-' + tabId).classList.add('active');
    document.getElementById('tab-content-' + tabId).style.display = 'block';
    
    localStorage.setItem('admin_messages_tab', tabId);
}

// Restore Tab state
document.addEventListener('DOMContentLoaded', function() {
    const activeTab = localStorage.getItem('admin_messages_tab') || 'inbox';
    switchTab(activeTab);
});

// Inline replies submission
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

// Polling for new chats in real-time
function fetchUpdates() {
    // Only poll when inbox tab is active
    if (!document.getElementById('tab-btn-inbox').classList.contains('active')) return;
    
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

// Real-time Inbox Polling (every 3 seconds)
setInterval(fetchUpdates, 3000);
</script>

<?php include '../includes/footer.php'; ?>
