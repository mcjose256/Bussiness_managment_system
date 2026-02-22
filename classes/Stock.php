<?php
/**
 * Stock Class
 * Handles all stock movement operations
 */

class Stock {
    private $conn;
    private $table_name = "stock_movements";
    private $products_table = "products";

    // Stock movement properties
    public $movement_id;
    public $product_id;
    public $movement_type;
    public $quantity;
    public $reference;
    public $notes;
    public $movement_date;
    public $recorded_by;

    /**
     * Constructor
     * @param PDO $db
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Record stock movement (IN/OUT/ADJUSTMENT)
     * @return bool
     */
    public function create() {
        try {
            // Begin transaction
            $this->conn->beginTransaction();

            // Insert stock movement
            $query = "INSERT INTO " . $this->table_name . "
                    SET product_id = :product_id,
                        movement_type = :movement_type,
                        quantity = :quantity,
                        reference = :reference,
                        notes = :notes,
                        recorded_by = :recorded_by";

            $stmt = $this->conn->prepare($query);

            // Sanitize
            $this->movement_type = htmlspecialchars(strip_tags($this->movement_type));
            $this->reference = htmlspecialchars(strip_tags($this->reference));
            $this->notes = htmlspecialchars(strip_tags($this->notes));

            // Bind values
            $stmt->bindParam(':product_id', $this->product_id);
            $stmt->bindParam(':movement_type', $this->movement_type);
            $stmt->bindParam(':quantity', $this->quantity);
            $stmt->bindParam(':reference', $this->reference);
            $stmt->bindParam(':notes', $this->notes);
            $stmt->bindParam(':recorded_by', $this->recorded_by);

            if (!$stmt->execute()) {
                $this->conn->rollBack();
                return false;
            }

            $this->movement_id = $this->conn->lastInsertId();

            // Update product stock based on movement type
            if ($this->movement_type == 'IN') {
                $stock_query = "UPDATE " . $this->products_table . "
                              SET stock_quantity = stock_quantity + :quantity
                              WHERE product_id = :product_id";
            } elseif ($this->movement_type == 'OUT') {
                $stock_query = "UPDATE " . $this->products_table . "
                              SET stock_quantity = stock_quantity - :quantity
                              WHERE product_id = :product_id";
            } else { // ADJUSTMENT
                $stock_query = "UPDATE " . $this->products_table . "
                              SET stock_quantity = :quantity
                              WHERE product_id = :product_id";
            }

            $stock_stmt = $this->conn->prepare($stock_query);
            $stock_stmt->bindParam(':quantity', $this->quantity);
            $stock_stmt->bindParam(':product_id', $this->product_id);

            if (!$stock_stmt->execute()) {
                $this->conn->rollBack();
                return false;
            }

            // Commit transaction
            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Stock movement error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Read all stock movements
     * @param int $limit
     * @param int $offset
     * @return PDOStatement
     */
    public function read($limit = 50, $offset = 0) {
        $query = "SELECT 
                    sm.*,
                    p.product_name,
                    p.barcode,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " sm
                LEFT JOIN " . $this->products_table . " p ON sm.product_id = p.product_id
                LEFT JOIN users u ON sm.recorded_by = u.user_id
                ORDER BY sm.movement_date DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get stock movements by product
     * @param int $product_id
     * @return PDOStatement
     */
    public function getByProduct($product_id) {
        $query = "SELECT 
                    sm.*,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " sm
                LEFT JOIN users u ON sm.recorded_by = u.user_id
                WHERE sm.product_id = :product_id
                ORDER BY sm.movement_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get stock movements by date range
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getByDateRange($start_date, $end_date) {
        $query = "SELECT 
                    sm.*,
                    p.product_name,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " sm
                LEFT JOIN " . $this->products_table . " p ON sm.product_id = p.product_id
                LEFT JOIN users u ON sm.recorded_by = u.user_id
                WHERE DATE(sm.movement_date) BETWEEN :start_date AND :end_date
                ORDER BY sm.movement_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get stock movements by type
     * @param string $movement_type
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getByType($movement_type, $start_date = null, $end_date = null) {
        $query = "SELECT 
                    sm.*,
                    p.product_name,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " sm
                LEFT JOIN " . $this->products_table . " p ON sm.product_id = p.product_id
                LEFT JOIN users u ON sm.recorded_by = u.user_id
                WHERE sm.movement_type = :movement_type";

        if ($start_date && $end_date) {
            $query .= " AND DATE(sm.movement_date) BETWEEN :start_date AND :end_date";
        }

        $query .= " ORDER BY sm.movement_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':movement_type', $movement_type);

        if ($start_date && $end_date) {
            $stmt->bindParam(':start_date', $start_date);
            $stmt->bindParam(':end_date', $end_date);
        }

        $stmt->execute();

        return $stmt;
    }

    /**
     * Get stock summary
     * @return array
     */
    public function getStockSummary() {
        $query = "SELECT 
                    COUNT(DISTINCT product_id) as total_products,
                    SUM(CASE WHEN movement_type = 'IN' THEN quantity ELSE 0 END) as total_stock_in,
                    SUM(CASE WHEN movement_type = 'OUT' THEN quantity ELSE 0 END) as total_stock_out,
                    SUM(CASE WHEN movement_type = 'ADJUSTMENT' THEN quantity ELSE 0 END) as total_adjustments
                FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get current stock levels for all products
     * @return PDOStatement
     */
    public function getCurrentStockLevels() {
        $query = "SELECT 
                    product_id,
                    product_name,
                    category,
                    stock_quantity,
                    cost_price,
                    selling_price,
                    (stock_quantity * cost_price) as stock_value,
                    CASE 
                        WHEN stock_quantity <= " . LOW_STOCK_THRESHOLD . " THEN 'Low'
                        WHEN stock_quantity <= " . (LOW_STOCK_THRESHOLD * 2) . " THEN 'Medium'
                        ELSE 'Good'
                    END as stock_status
                FROM " . $this->products_table . "
                WHERE is_active = 1
                ORDER BY stock_quantity ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get stock movement statistics
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    public function getMovementStatistics($start_date, $end_date) {
        $query = "SELECT 
                    movement_type,
                    COUNT(*) as movement_count,
                    SUM(quantity) as total_quantity
                FROM " . $this->table_name . "
                WHERE DATE(movement_date) BETWEEN :start_date AND :end_date
                GROUP BY movement_type";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        $stats = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats[$row['movement_type']] = [
                'count' => $row['movement_count'],
                'quantity' => $row['total_quantity']
            ];
        }

        return $stats;
    }

    /**
     * Add stock (shortcut for IN movement)
     * @param int $product_id
     * @param int $quantity
     * @param string $reference
     * @param string $notes
     * @param int $recorded_by
     * @return bool
     */
    public function addStock($product_id, $quantity, $reference, $notes, $recorded_by) {
        $this->product_id = $product_id;
        $this->movement_type = 'IN';
        $this->quantity = $quantity;
        $this->reference = $reference;
        $this->notes = $notes;
        $this->recorded_by = $recorded_by;

        return $this->create();
    }

    /**
     * Remove stock (shortcut for OUT movement)
     * @param int $product_id
     * @param int $quantity
     * @param string $reference
     * @param string $notes
     * @param int $recorded_by
     * @return bool
     */
    public function removeStock($product_id, $quantity, $reference, $notes, $recorded_by) {
        $this->product_id = $product_id;
        $this->movement_type = 'OUT';
        $this->quantity = $quantity;
        $this->reference = $reference;
        $this->notes = $notes;
        $this->recorded_by = $recorded_by;

        return $this->create();
    }

    /**
     * Adjust stock (set to specific quantity)
     * @param int $product_id
     * @param int $quantity
     * @param string $reference
     * @param string $notes
     * @param int $recorded_by
     * @return bool
     */
    public function adjustStock($product_id, $quantity, $reference, $notes, $recorded_by) {
        $this->product_id = $product_id;
        $this->movement_type = 'ADJUSTMENT';
        $this->quantity = $quantity;
        $this->reference = $reference;
        $this->notes = $notes;
        $this->recorded_by = $recorded_by;

        return $this->create();
    }

    /**
     * Check if product has sufficient stock
     * @param int $product_id
     * @param int $required_quantity
     * @return bool
     */
    public function checkStockAvailability($product_id, $required_quantity) {
        $query = "SELECT stock_quantity FROM " . $this->products_table . "
                WHERE product_id = :product_id AND is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['stock_quantity'] >= $required_quantity;
        }

        return false;
    }

    /**
     * Get low stock alerts
     * @param int $threshold
     * @return PDOStatement
     */
    public function getLowStockAlerts($threshold = LOW_STOCK_THRESHOLD) {
        $query = "SELECT 
                    product_id,
                    product_name,
                    category,
                    stock_quantity,
                    barcode
                FROM " . $this->products_table . "
                WHERE stock_quantity <= :threshold 
                AND is_active = 1
                ORDER BY stock_quantity ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':threshold', $threshold);
        $stmt->execute();

        return $stmt;
    }
}
?>