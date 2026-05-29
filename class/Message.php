<?php
require_once __DIR__ . '/Database.php';

class Message {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function sendMessage($senderId, $receiverId, $roomId, $messageContent) {
        try {
            $sql = "INSERT INTO messages (sender_id, receiver_id, room_id, message) VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([$senderId, $receiverId, $roomId, $messageContent]);
        } catch (PDOException $e) {
            error_log("Message insertion error: " . $e->getMessage());
            return false;
        }
    }

    public function getMessagesForUser($userId) {
        try {
            $sql = "SELECT m.*, r.title as room_title, u.first_name, u.last_name 
                    FROM messages m 
                    JOIN rooms r ON m.room_id = r.id 
                    JOIN users u ON m.sender_id = u.id 
                    WHERE m.receiver_id = ? 
                    ORDER BY m.created_at DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Message retrieval error: " . $e->getMessage());
            return [];
        }
    }

    public function getAllConversations($userId) {
        try {
            // Fetch all messages where user is either sender or receiver
            $sql = "SELECT m.*, r.title as room_title, 
                           u_sender.first_name as sender_first, u_sender.last_name as sender_last, u_sender.role as sender_role,
                           u_receiver.first_name as receiver_first, u_receiver.last_name as receiver_last, u_receiver.role as receiver_role
                    FROM messages m 
                    JOIN rooms r ON m.room_id = r.id 
                    JOIN users u_sender ON m.sender_id = u_sender.id 
                    JOIN users u_receiver ON m.receiver_id = u_receiver.id 
                    WHERE m.sender_id = ? OR m.receiver_id = ? 
                    ORDER BY m.created_at ASC"; // Ascending so oldest is first in the chat log
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$userId, $userId]);
            $allMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Group into conversations
            $conversations = [];
            foreach ($allMessages as $msg) {
                // Determine who the "other" user is in this conversation
                $is_sender = ($msg['sender_id'] == $userId);
                $other_user_id = $is_sender ? $msg['receiver_id'] : $msg['sender_id'];
                
                $other_first = $is_sender ? $msg['receiver_first'] : $msg['sender_first'];
                $other_last = $is_sender ? $msg['receiver_last'] : $msg['sender_last'];
                $other_role = $is_sender ? $msg['receiver_role'] : $msg['sender_role'];

                $convKey = $msg['room_id'] . '_' . $other_user_id;

                if (!isset($conversations[$convKey])) {
                    $conversations[$convKey] = [
                        'room_id' => $msg['room_id'],
                        'room_title' => $msg['room_title'],
                        'other_user_id' => $other_user_id,
                        'other_user_name' => $other_first . ' ' . $other_last,
                        'other_user_initial' => strtoupper(substr($other_first, 0, 1)),
                        'other_user_role' => $other_role,
                        'messages' => [],
                        'last_activity' => $msg['created_at']
                    ];
                }

                $conversations[$convKey]['messages'][] = [
                    'id' => $msg['id'],
                    'message' => $msg['message'],
                    'created_at' => $msg['created_at'],
                    'is_mine' => $is_sender
                ];
                
                // Update last activity so we can sort conversations by most recent
                if (strtotime($msg['created_at']) > strtotime($conversations[$convKey]['last_activity'])) {
                    $conversations[$convKey]['last_activity'] = $msg['created_at'];
                }
            }

            // Sort conversations by last activity descending
            usort($conversations, function($a, $b) {
                return strtotime($b['last_activity']) - strtotime($a['last_activity']);
            });

            return $conversations;

        } catch (PDOException $e) {
            error_log("Conversation retrieval error: " . $e->getMessage());
            return [];
        }
    }

    public function getAllSystemConversations() {
        try {
            $sql = "SELECT m.*, r.title as room_title, 
                           u_sender.first_name as sender_first, u_sender.last_name as sender_last, u_sender.role as sender_role,
                           u_receiver.first_name as receiver_first, u_receiver.last_name as receiver_last, u_receiver.role as receiver_role
                    FROM messages m 
                    JOIN rooms r ON m.room_id = r.id 
                    JOIN users u_sender ON m.sender_id = u_sender.id 
                    JOIN users u_receiver ON m.receiver_id = u_receiver.id 
                    ORDER BY m.created_at ASC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $allMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $conversations = [];
            foreach ($allMessages as $msg) {
                // Group by room and the two participants (order-independent)
                $user1 = min($msg['sender_id'], $msg['receiver_id']);
                $user2 = max($msg['sender_id'], $msg['receiver_id']);
                $convKey = $msg['room_id'] . '_' . $user1 . '_' . $user2;

                if (!isset($conversations[$convKey])) {
                    $conversations[$convKey] = [
                        'room_id' => $msg['room_id'],
                        'room_title' => $msg['room_title'],
                        'participant1_id' => $msg['sender_id'],
                        'participant1_name' => $msg['sender_first'] . ' ' . $msg['sender_last'],
                        'participant1_initial' => strtoupper(substr($msg['sender_first'], 0, 1)),
                        'participant1_role' => $msg['sender_role'],
                        'participant2_id' => $msg['receiver_id'],
                        'participant2_name' => $msg['receiver_first'] . ' ' . $msg['receiver_last'],
                        'participant2_initial' => strtoupper(substr($msg['receiver_first'], 0, 1)),
                        'participant2_role' => $msg['receiver_role'],
                        'messages' => [],
                        'last_activity' => $msg['created_at']
                    ];
                }

                $conversations[$convKey]['messages'][] = [
                    'id' => $msg['id'],
                    'message' => $msg['message'],
                    'created_at' => $msg['created_at'],
                    'sender_id' => $msg['sender_id'],
                    'sender_name' => $msg['sender_first'] . ' ' . $msg['sender_last']
                ];
                
                if (strtotime($msg['created_at']) > strtotime($conversations[$convKey]['last_activity'])) {
                    $conversations[$convKey]['last_activity'] = $msg['created_at'];
                }
            }

            // Sort conversations by last activity descending
            usort($conversations, function($a, $b) {
                return strtotime($b['last_activity']) - strtotime($a['last_activity']);
            });

            return $conversations;

        } catch (PDOException $e) {
            error_log("System Conversation retrieval error: " . $e->getMessage());
            return [];
        }
    }
}
?>
