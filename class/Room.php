<?php
require_once __DIR__ . '/Database.php';

class Room {
    private $conn;
    private $table = "rooms";

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAllRooms() {
        $query = "SELECT r.*, u.first_name, u.last_name, u.phone, u.email,
                         (SELECT COALESCE(AVG(rating), 5.0) FROM reviews WHERE room_id = r.id) as avg_rating,
                         (SELECT COUNT(*) FROM reviews WHERE room_id = r.id) as review_count,
                         (SELECT image_path FROM room_images
                          WHERE room_id = r.id LIMIT 1) AS cover_image
                  FROM " . $this->table . " r
                  JOIN users u ON r.landlord_id = u.id
                  WHERE r.status = 'approved'
                  ORDER BY r.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchRooms($district = '', $max_price = '', $type = '', $min_price = '') {
        $query = "SELECT r.*, u.first_name, u.last_name, u.phone, u.email,
                         (SELECT COALESCE(AVG(rating), 5.0) FROM reviews WHERE room_id = r.id) as avg_rating,
                         (SELECT COUNT(*) FROM reviews WHERE room_id = r.id) as review_count,
                         (SELECT image_path FROM room_images
                          WHERE room_id = r.id LIMIT 1) AS cover_image
                  FROM " . $this->table . " r
                  JOIN users u ON r.landlord_id = u.id
                  WHERE r.status = 'approved'";

        $params = [];

        if (!empty($district)) {
            $query .= " AND r.district = :district";
            $params[':district'] = $district;
        }
        if (!empty($min_price) || $min_price === 0) {
            $query .= " AND r.price >= :min_price";
            $params[':min_price'] = $min_price;
        }
        if (!empty($max_price)) {
            $query .= " AND r.price <= :max_price";
            $params[':max_price'] = $max_price;
        }
        if (!empty($type)) {
            $query .= " AND r.type = :type";
            $params[':type'] = $type;
        }

        $query .= " ORDER BY r.price ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRoomById($id, $ignore_status = false) {
        $status_check = $ignore_status ? "" : "AND r.status = 'approved'";
        $query = "SELECT r.*, u.first_name, u.last_name, u.phone, u.email,
                         (SELECT COALESCE(AVG(rating), 5.0) FROM reviews WHERE room_id = r.id) as avg_rating,
                         (SELECT COUNT(*) FROM reviews WHERE room_id = r.id) as review_count
                  FROM " . $this->table . " r
                  JOIN users u ON r.landlord_id = u.id
                  WHERE r.id = :id $status_check
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRoomImages($room_id) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM room_images WHERE room_id = :room_id"
        );
        $stmt->execute([':room_id' => $room_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createRoom($data) {
        $query = "INSERT INTO rooms
                    (landlord_id, title, description, price, type, district, address, status)
                  VALUES
                    (:landlord_id, :title, :description, :price, :type, :district, :address, 'pending')";

        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':landlord_id' => $data['landlord_id'],
            ':title'       => $data['title'],
            ':description' => $data['description'],
            ':price'       => $data['price'],
            ':type'        => $data['type'],
            ':district'    => $data['district'],
            ':address'     => $data['address'],
        ]);
    }

    public function deleteRoom($id, $landlord_id) {
        try {
            // Only the owner can delete
            $check = $this->conn->prepare("SELECT id FROM rooms WHERE id = :id AND landlord_id = :landlord_id");
            $check->execute([':id' => $id, ':landlord_id' => $landlord_id]);
            if (!$check->fetch()) {
                return 'PERMISSION_DENIED';
            }

            $this->conn->beginTransaction();

            // Delete related saved_rooms (no cascade in DB)
            $stmt1 = $this->conn->prepare("DELETE FROM saved_rooms WHERE room_id = :id");
            $stmt1->execute([':id' => $id]);

            // Delete related messages (no cascade in DB)
            $stmt2 = $this->conn->prepare("DELETE FROM messages WHERE room_id = :id");
            $stmt2->execute([':id' => $id]);

            // Delete related images and physical files
            $stmtImages = $this->conn->prepare("SELECT image_path FROM room_images WHERE room_id = :id");
            $stmtImages->execute([':id' => $id]);
            $images = $stmtImages->fetchAll(PDO::FETCH_ASSOC);

            foreach ($images as $img) {
                // Remove the leading slash if present to avoid absolute path issues on some systems, 
                // but since we prepended it in save-room.php, we handle it carefully.
                $relativePath = ltrim($img['image_path'], '/');
                $filePath = __DIR__ . '/../' . $relativePath;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }

            $stmtDelImages = $this->conn->prepare("DELETE FROM room_images WHERE room_id = :id");
            $stmtDelImages->execute([':id' => $id]);

            // Delete the room itself
            $stmt3 = $this->conn->prepare("DELETE FROM rooms WHERE id = :id AND landlord_id = :landlord_id");
            $result = $stmt3->execute([':id' => $id, ':landlord_id' => $landlord_id]);

            $this->conn->commit();
            return $result;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return "EXCEPTION: " . $e->getMessage();
        }
    }
}
?>
