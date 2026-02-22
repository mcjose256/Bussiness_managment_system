<?php
/**
 * Product Class - Joetech Business System
 * Handles all logic for Products and Services
 */

class Product {
    private $conn;
    private $table_name = "products";

    // Product properties
    public $product_id;
    public $product_name;
    public $product_type; // 'Product' or 'Service'
    public $category;
    public $cost_price;
    public $selling_price;
    public $stock_quantity;
    public $barcode;
    public $description;
    public $is_active;
    public $created_at;
    public $updated_at;

    /**
     * Constructor
     * @param PDO $db
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create new product or service
     * Fix: Handles NULL barcodes to prevent "Duplicate entry ''" error
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET product_name = :product_name,
                    product_type = :product_type,
                    category = :category,
                    cost_price = :cost_price,
                    selling_price = :selling_price,
                    stock_quantity = :stock_quantity,
                    barcode = :barcode,
                    description = :description,
                    is_active = 1";

        $stmt = $this->conn->prepare($query);

        // Sanitize strings
        $this->product_name = htmlspecialchars(strip_tags($this->product_name));
        $this->product_type = htmlspecialchars(strip_tags($this->product_type));
        $this->category = htmlspecialchars(strip_tags($this->category));
        $this->description = htmlspecialchars(strip_tags($this->description));
        
        // Fix: If barcode is empty string, convert to NULL for DB
        $this->barcode = (!empty($this->barcode)) ? htmlspecialchars(strip_tags($this->barcode)) : null;

        // Bind values
        $stmt->bindParam(':product_name', $this->product_name);
        $stmt->bindParam(':product_type', $this->product_type);
        $stmt->bindParam(':category', $this->category);
        $stmt->bindParam(':cost_price', $this->cost_price);
        $stmt->bindParam(':selling_price', $this->selling_price);
        $stmt->bindParam(':stock_quantity', $this->stock_quantity);
        $stmt->bindParam(':barcode', $this->barcode, $this->barcode === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindParam(':description', $this->description);

        if ($stmt->execute()) {
            $this->product_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Update an existing product or service
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET product_name = :product_name,
                    product_type = :product_type,
                    category = :category,
                    cost_price = :cost_price,
                    selling_price = :selling_price,
                    stock_quantity = :stock_quantity,
                    barcode = :barcode,
                    description = :description,
                    is_active = :is_active
                WHERE product_id = :product_id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->product_name = htmlspecialchars(strip_tags($this->product_name));
        $this->product_type = htmlspecialchars(strip_tags($this->product_type));
        $this->category = htmlspecialchars(strip_tags($this->category));
        $this->description = htmlspecialchars(strip_tags($this->description));
        
        // Fix: If barcode is empty string, convert to NULL for DB
        $this->barcode = (!empty($this->barcode)) ? htmlspecialchars(strip_tags($this->barcode)) : null;

        // Bind values
        $stmt->bindParam(':product_name', $this->product_name);
        $stmt->bindParam(':product_type', $this->product_type);
        $stmt->bindParam(':category', $this->category);
        $stmt->bindParam(':cost_price', $this->cost_price);
        $stmt->bindParam(':selling_price', $this->selling_price);
        $stmt->bindParam(':stock_quantity', $this->stock_quantity);
        $stmt->bindParam(':barcode', $this->barcode, $this->barcode === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':is_active', $this->is_active);
        $stmt->bindParam(':product_id', $this->product_id);

        return $stmt->execute();
    }

    /**
     * Read all active products and services
     */
    public function read() {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE is_active = 1
                ORDER BY product_name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Read a single item's details into the class properties
     */
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE product_id = :product_id
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $this->product_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $this->product_name = $row['product_name'];
            $this->product_type = $row['product_type'] ?? 'Product';
            $this->category = $row['category'];
            $this->cost_price = $row['cost_price'];
            $this->selling_price = $row['selling_price'];
            $this->stock_quantity = $row['stock_quantity'];
            $this->barcode = $row['barcode'];
            $this->description = $row['description'];
            $this->is_active = $row['is_active'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            
            return true;
        }
        return false;
    }

    /**
     * Soft Delete: Marks product as inactive instead of deleting
     */
    public function delete() {
        $query = "UPDATE " . $this->table_name . " SET is_active = 0 WHERE product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        $this->product_id = intval($this->product_id);
        $stmt->bindParam(':product_id', $this->product_id);
        return $stmt->execute();
    }

    /**
     * Check if barcode already exists (to prevent duplicates)
     */
    public function barcodeExists($barcode, $exclude_id = null) {
        if (empty($barcode)) return false;

        $query = "SELECT product_id FROM " . $this->table_name . "
                WHERE barcode = :barcode AND is_active = 1";
        
        if ($exclude_id) { $query .= " AND product_id != :exclude_id"; }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':barcode', $barcode);
        if ($exclude_id) { $stmt->bindParam(':exclude_id', $exclude_id); }
        
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Get statistics for Admin Dashboard (Service-Aware)
     */
    public function getStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_items,
                    COUNT(CASE WHEN product_type = 'Product' THEN 1 END) as total_products,
                    COUNT(CASE WHEN product_type = 'Service' THEN 1 END) as total_services,
                    IFNULL(SUM(CASE WHEN product_type = 'Product' THEN stock_quantity ELSE 0 END), 0) as total_stock,
                    IFNULL(SUM(CASE WHEN product_type = 'Product' THEN stock_quantity * cost_price ELSE 0 END), 0) as total_stock_value,
                    COUNT(CASE WHEN product_type = 'Product' AND stock_quantity <= 10 THEN 1 END) as low_stock_count
                FROM " . $this->table_name . "
                WHERE is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get low stock physical products
     */
    public function getLowStock($threshold = 10) {
        $query = "SELECT * FROM " . $this->table_name . "
                WHERE stock_quantity <= :threshold 
                AND is_active = 1 
                AND product_type = 'Product' 
                ORDER BY stock_quantity ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':threshold', $threshold);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Adjust stock quantity (Add/Subtract) and record in movements
     */
    public function updateStock($qty, $operation = 'add', $notes = '', $user_id = 1) {
        try {
            $this->conn->beginTransaction();

            $sign = ($operation === 'add') ? '+' : '-';
            $query = "UPDATE " . $this->table_name . " SET stock_quantity = stock_quantity $sign :qty WHERE product_id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':qty' => $qty, ':id' => $this->product_id]);

            $m_query = "INSERT INTO stock_movements 
                        SET product_id = :pid, movement_type = :mtype, quantity = :qty, 
                            notes = :notes, reference = 'Manual Adjustment', recorded_by = :rb";
            $m_stmt = $this->conn->prepare($m_query);
            $m_stmt->execute([
                ':pid'   => $this->product_id,
                ':mtype' => ($operation === 'add' ? 'IN' : 'OUT'),
                ':qty'   => $qty,
                ':notes' => $notes,
                ':rb'    => $user_id
            ]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    /**
     * Get history of stock movements
     */
    public function getMovements() {
        $query = "SELECT m.*, p.product_name FROM stock_movements m
                  JOIN products p ON m.product_id = p.product_id
                  ORDER BY m.movement_date DESC LIMIT 100";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Get unique categories for dropdowns
     */
    public function getCategories() {
        $query = "SELECT DISTINCT category FROM " . $this->table_name . " 
                  WHERE category IS NOT NULL AND category != '' ORDER BY category ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}