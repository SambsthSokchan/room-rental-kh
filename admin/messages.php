<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../");
    exit();
}

// Fetch all messages in the system for auditing
$stmt = $pdo->query("SELECT m.*, r.title as room_title, 
                    s.first_name as s_first, s.last_name as s_last, 
                    rv.first_name as r_first, rv.last_name as r_last
                    FROM messages m 
                    JOIN rooms r ON m.room_id = r.id 
                    JOIN users s ON m.sender_id = s.id 
                    JOIN users rv ON m.receiver_id = rv.id 
                    ORDER BY m.created_at DESC");
$all_messages = $stmt->fetchAll();

include '../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-label">Platform Audit</p>
                <h2 class="section-title">Global Message Log</h2>
                <p class="section-subtitle">Monitor all student-landlord communications for quality and safety.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline">Back to Panel</a>
        </div>

        <div class="detail-card" style="padding: 0; overflow: hidden;">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="background: var(--color-surface-2); text-align: left; border-bottom: 1px solid var(--color-divider);">
                            <th style="padding: 15px 20px;">Sender</th>
                            <th style="padding: 15px 20px;">Recipient</th>
                            <th style="padding: 15px 20px;">Related Room</th>
                            <th style="padding: 15px 20px;">Message Content</th>
                            <th style="padding: 15px 20px;">Sent At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_messages as $m): ?>
                            <tr style="border-bottom: 1px solid var(--color-divider);">
                                <td style="padding: 15px 20px; font-weight: 600;"><?php echo htmlspecialchars($m['s_first'] . ' ' . $m['s_last']); ?></td>
                                <td style="padding: 15px 20px; font-weight: 600;"><?php echo htmlspecialchars($m['r_first'] . ' ' . $m['r_last']); ?></td>
                                <td style="padding: 15px 20px; color: var(--color-primary);"><?php echo htmlspecialchars($m['room_title']); ?></td>
                                <td style="padding: 15px 20px; color: var(--color-text-muted); max-width: 400px;"><?php echo htmlspecialchars($m['message']); ?></td>
                                <td style="padding: 15px 20px; white-space: nowrap;"><?php echo date("Y-m-d H:i", strtotime($m['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
