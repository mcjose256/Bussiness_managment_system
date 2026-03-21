<?php
/**
 * User Class
 * Handles all user-related operations
 */

class User {
    private $conn;
    private $table_name = "users";

    // User properties
    public $user_id;
    public $name;
    public $username;
    public $password;
    public $role;
    public $is_active;
    public $created_at;

    /**
     * Constructor
     * @param PDO $db
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create new user
     * @return bool
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET name = :name,
                    username = :username,
                    password = :password,
                    role = :role,
                    is_active = 1";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->role = htmlspecialchars(strip_tags($this->role));

        // Hash password
        $hashed_password = password_hash($this->password, PASSWORD_BCRYPT);

        // Bind values
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':role', $this->role);

        if ($stmt->execute()) {
            $this->user_id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    /**
     * Read all users
     * @return PDOStatement
     */
    public function read($include_developers = false) {
        $query = "SELECT user_id, name, username, role, is_active, created_at
                FROM " . $this->table_name;

        if (!$include_developers && defined('DEVELOPER_USERNAMES') && !empty(DEVELOPER_USERNAMES)) {
            $placeholders = implode(',', array_fill(0, count(DEVELOPER_USERNAMES), '?'));
            $query .= " WHERE username NOT IN (" . $placeholders . ")";
        }

        $query .= " ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        if (!$include_developers && defined('DEVELOPER_USERNAMES') && !empty(DEVELOPER_USERNAMES)) {
            $stmt->execute(DEVELOPER_USERNAMES);
        } else {
            $stmt->execute();
        }

        return $stmt;
    }

    /**
     * Read active users only
     * @return PDOStatement
     */
    public function readActive() {
        $query = "SELECT user_id, name, username, role, is_active, created_at
                FROM " . $this->table_name . "
                WHERE is_active = 1
                ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Read single user by ID
     * @return bool
     */
    public function readOne() {
        $query = "SELECT user_id, name, username, role, is_active, created_at
                FROM " . $this->table_name . "
                WHERE user_id = :user_id
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->name = $row['name'];
            $this->username = $row['username'];
            $this->role = $row['role'];
            $this->is_active = $row['is_active'];
            $this->created_at = $row['created_at'];
            return true;
        }

        return false;
    }

    /**
     * Update user
     * @return bool
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET name = :name,
                    username = :username,
                    role = :role,
                    is_active = :is_active
                WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->role = htmlspecialchars(strip_tags($this->role));
        $this->is_active = htmlspecialchars(strip_tags($this->is_active));
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));

        // Bind values
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':role', $this->role);
        $stmt->bindParam(':is_active', $this->is_active);
        $stmt->bindParam(':user_id', $this->user_id);

        return $stmt->execute();
    }

    /**
     * Delete user (soft delete - set is_active to 0)
     * @return bool
     */
    public function delete() {
        $query = "UPDATE " . $this->table_name . "
                SET is_active = 0
                WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $stmt->bindParam(':user_id', $this->user_id);

        return $stmt->execute();
    }

    /**
     * Change password
     * @param string $new_password
     * @return bool
     */
    public function changePassword($new_password) {
        $query = "UPDATE " . $this->table_name . "
                SET password = :password
                WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':user_id', $this->user_id);

        return $stmt->execute();
    }

    /**
     * Login - authenticate user
     * @param string $username
     * @param string $password
     * @return array|false
     */
    public function login($username, $password) {
        $query = "SELECT user_id, name, username, password, role, is_active
                FROM " . $this->table_name . "
                WHERE username = :username AND is_active = 1
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verify password
            if (password_verify($password, $row['password'])) {
                // Remove password from return data
                unset($row['password']);
                return $row;
            }
        }

        return false;
    }

    /**
     * Check if username exists
     * @param string $username
     * @param int $exclude_user_id
     * @return bool
     */
    public function usernameExists($username, $exclude_user_id = null) {
        $query = "SELECT user_id FROM " . $this->table_name . "
                WHERE username = :username";
        
        if ($exclude_user_id) {
            $query .= " AND user_id != :exclude_user_id";
        }
        
        $query .= " LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        
        if ($exclude_user_id) {
            $stmt->bindParam(':exclude_user_id', $exclude_user_id);
        }
        
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Get users by role
     * @param string $role
     * @return PDOStatement
     */
    public function getUsersByRole($role) {
        $query = "SELECT user_id, name, username, role, is_active, created_at
                FROM " . $this->table_name . "
                WHERE role = :role AND is_active = 1
                ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':role', $role);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Count total users
     * @return int
     */
    public function countUsers() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . "
                WHERE is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row['total'];
    }

    /**
     * Get user statistics
     * @return array
     */
    public function getStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_users,
                    SUM(CASE WHEN role = 'Admin' THEN 1 ELSE 0 END) as total_admins,
                    SUM(CASE WHEN role = 'Cashier' THEN 1 ELSE 0 END) as total_cashiers,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_users
                FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $params = [];
        if (defined('DEVELOPER_USERNAMES') && !empty(DEVELOPER_USERNAMES)) {
            $placeholders = implode(',', array_fill(0, count(DEVELOPER_USERNAMES), '?'));
            $query .= " WHERE username NOT IN (" . $placeholders . ")";
            $stmt = $this->conn->prepare($query);
            $params = DEVELOPER_USERNAMES;
        }
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Check if the current loaded user is a protected developer account
     * @return bool
     */
    public function isProtectedDeveloper() {
        return defined('DEVELOPER_USERNAMES')
            && !empty($this->username)
            && in_array($this->username, DEVELOPER_USERNAMES, true);
    }
}
?>
