<?php
/**
 * Sale Class
 * Handles all sales-related operations
 */

class Sale {
    private $conn;
    private $sales_table = "sales";
    private $sale_items_table = "sale_items";

    // Sale properties
    public $sale_id;
    public $cashier_id;
    public $total_amount;
    public $total_profit;
    public $payment_method;
    public $sale_date;
    
    // Sale items
    public $items = [];

    /**
     * Constructor
     * @param PDO $db
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create new sale with items (Transaction)
     * @return array
     */
   public function create() {
    try {
        // Begin transaction
        $this->conn->beginTransaction();

        // 1. Insert the main sale record
        $query = "INSERT INTO " . $this->sales_table . "
                SET cashier_id = :cashier_id,
                    total_amount = :total_amount,
                    total_profit = :total_profit,
                    payment_method = :payment_method";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':cashier_id', $this->cashier_id);
        $stmt->bindParam(':total_amount', $this->total_amount);
        $stmt->bindParam(':total_profit', $this->total_profit);
        $stmt->bindParam(':payment_method', $this->payment_method);

        if (!$stmt->execute()) {
            throw new Exception("Failed to insert into sales table");
        }

        $this->sale_id = $this->conn->lastInsertId();

        // 2. Loop through items
        foreach ($this->items as $item) {
            
            // Calculate profit for this item based on the BARGAINED price
            // Profit = (Negotiated Selling Price - Cost Price) * Quantity
            $profit_per_item = ($item['selling_price'] - $item['cost_price']) * $item['quantity'];

            // Insert sale item
            $item_query = "INSERT INTO " . $this->sale_items_table . "
                        SET sale_id = :sale_id,
                            product_id = :product_id,
                            quantity_sold = :quantity_sold,
                            selling_price = :selling_price,
                            cost_price = :cost_price,
                            profit_per_item = :profit_per_item";

            $item_stmt = $this->conn->prepare($item_query);
            $item_stmt->execute([
                ':sale_id' => $this->sale_id,
                ':product_id' => $item['product_id'],
                ':quantity_sold' => $item['quantity'],
                ':selling_price' => $item['selling_price'],
                ':cost_price' => $item['cost_price'],
                ':profit_per_item' => $profit_per_item
            ]);

            // 3. SERVICE-AWARE LOGIC
            // Look up product type to see if we should subtract stock
            $type_query = "SELECT product_type FROM products WHERE product_id = :pid";
            $type_stmt = $this->conn->prepare($type_query);
            $type_stmt->execute([':pid' => $item['product_id']]);
            $product_type = $type_stmt->fetchColumn();

            // Only update stock and movement if it is a physical PRODUCT
            if ($product_type === 'Product') {
                // Update product stock
                $stock_query = "UPDATE products 
                              SET stock_quantity = stock_quantity - :quantity
                              WHERE product_id = :product_id";

                $stock_stmt = $this->conn->prepare($stock_query);
                $stock_stmt->execute([
                    ':quantity' => $item['quantity'],
                    ':product_id' => $item['product_id']
                ]);

                // Record stock movement (Audit trail)
                $movement_query = "INSERT INTO stock_movements
                                SET product_id = :product_id,
                                    movement_type = 'OUT',
                                    quantity = :quantity,
                                    reference = :reference,
                                    notes = 'Sale',
                                    recorded_by = :recorded_by";

                $movement_stmt = $this->conn->prepare($movement_query);
                $reference = 'SALE-' . $this->sale_id;
                
                $movement_stmt->execute([
                    ':product_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':reference' => $reference,
                    ':recorded_by' => $this->cashier_id
                ]);
            }
        }

        // Everything succeeded
        $this->conn->commit();

        return [
            'success' => true, 
            'message' => 'Sale created successfully',
            'sale_id' => $this->sale_id
        ];

    } catch (Exception $e) {
        $this->conn->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

    /**
     * Read all sales
     * @param int $limit
     * @param int $offset
     * @return PDOStatement
     */
    public function read($limit = 50, $offset = 0) {
        $query = "SELECT s.*, u.name as cashier_name
                FROM " . $this->sales_table . " s
                LEFT JOIN users u ON s.cashier_id = u.user_id
                ORDER BY s.sale_date DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Read single sale by ID with items
     * @return array|false
     */
    public function readOne() {
        // Get sale details
        $query = "SELECT s.*, u.name as cashier_name
                FROM " . $this->sales_table . " s
                LEFT JOIN users u ON s.cashier_id = u.user_id
                WHERE s.sale_id = :sale_id
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':sale_id', $this->sale_id);
        $stmt->execute();

        if ($stmt->rowCount() == 0) {
            return false;
        }

        $sale = $stmt->fetch(PDO::FETCH_ASSOC);

        // Get sale items
        $items_query = "SELECT si.*, p.product_name
                      FROM " . $this->sale_items_table . " si
                      LEFT JOIN products p ON si.product_id = p.product_id
                      WHERE si.sale_id = :sale_id";

        $items_stmt = $this->conn->prepare($items_query);
        $items_stmt->bindParam(':sale_id', $this->sale_id);
        $items_stmt->execute();

        $sale['items'] = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

        return $sale;
    }

    /**
     * Get sales by cashier
     * @param int $cashier_id
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getByCashier($cashier_id, $start_date = null, $end_date = null) {
        $query = "SELECT s.*, u.name as cashier_name
                FROM " . $this->sales_table . " s
                LEFT JOIN users u ON s.cashier_id = u.user_id
                WHERE s.cashier_id = :cashier_id";

        if ($start_date && $end_date) {
            $query .= " AND DATE(s.sale_date) BETWEEN :start_date AND :end_date";
        }

        $query .= " ORDER BY s.sale_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':cashier_id', $cashier_id);

        if ($start_date && $end_date) {
            $stmt->bindParam(':start_date', $start_date);
            $stmt->bindParam(':end_date', $end_date);
        }

        $stmt->execute();

        return $stmt;
    }

    /**
     * Get sales by date range
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getByDateRange($start_date, $end_date) {
        $query = "SELECT s.*, u.name as cashier_name
                FROM " . $this->sales_table . " s
                LEFT JOIN users u ON s.cashier_id = u.user_id
                WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
                ORDER BY s.sale_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get today's sales
     * @return PDOStatement
     */
    public function getTodaySales() {
        $query = "SELECT s.*, u.name as cashier_name
                FROM " . $this->sales_table . " s
                LEFT JOIN users u ON s.cashier_id = u.user_id
                WHERE DATE(s.sale_date) = CURDATE()
                ORDER BY s.sale_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get sales summary by date range
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    public function getSalesSummary($start_date, $end_date) {
        $query = "SELECT 
                    COUNT(*) as total_transactions,
                    SUM(total_amount) as total_sales,
                    SUM(total_profit) as total_profit,
                    AVG(total_amount) as average_sale,
                    SUM(CASE WHEN payment_method = 'Cash' THEN total_amount ELSE 0 END) as cash_sales,
                    SUM(CASE WHEN payment_method = 'Mobile Money' THEN total_amount ELSE 0 END) as mobile_money_sales,
                    SUM(CASE WHEN payment_method = 'Card' THEN total_amount ELSE 0 END) as card_sales
                FROM " . $this->sales_table . "
                WHERE DATE(sale_date) BETWEEN :start_date AND :end_date";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get sales by payment method
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getByPaymentMethod($start_date, $end_date) {
        $query = "SELECT 
                    payment_method,
                    COUNT(*) as transaction_count,
                    SUM(total_amount) as total_amount,
                    SUM(total_profit) as total_profit
                FROM " . $this->sales_table . "
                WHERE DATE(sale_date) BETWEEN :start_date AND :end_date
                GROUP BY payment_method";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get cashier performance
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getCashierPerformance($start_date, $end_date) {
        $query = "SELECT 
                    u.name as cashier_name,
                    COUNT(s.sale_id) as total_sales,
                    SUM(s.total_amount) as total_amount,
                    SUM(s.total_profit) as total_profit,
                    AVG(s.total_amount) as average_sale
                FROM " . $this->sales_table . " s
                LEFT JOIN users u ON s.cashier_id = u.user_id
                WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
                GROUP BY s.cashier_id, u.name
                ORDER BY total_amount DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get top selling products
     * @param string $start_date
     * @param string $end_date
     * @param int $limit
     * @return PDOStatement
     */
    public function getTopSellingProducts($start_date, $end_date, $limit = 10) {
        $query = "SELECT 
                    p.product_name,
                    p.category,
                    SUM(si.quantity_sold) as total_quantity,
                    SUM(si.selling_price * si.quantity_sold) as total_sales,
                    SUM(si.profit_per_item) as total_profit
                FROM " . $this->sale_items_table . " si
                LEFT JOIN products p ON si.product_id = p.product_id
                LEFT JOIN " . $this->sales_table . " s ON si.sale_id = s.sale_id
                WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
                GROUP BY si.product_id, p.product_name, p.category
                ORDER BY total_quantity DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Count total sales
     * @return int
     */
    public function countSales() {
        $query = "SELECT COUNT(*) as total FROM " . $this->sales_table;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row['total'];
    }
}
?>