<?php
/**
 * Sale Class - Joetech Business System
 * Handles transaction logic, stock subtraction, reporting, and audit-safe voiding.
 */

class Sale {
    private $conn;
    private $sales_table = "sales";
    private $sale_items_table = "sale_items";
    private $schema_cache = [];

    public $sale_id;
    public $cashier_id;
    public $total_amount;
    public $total_profit;
    public $payment_method;
    public $customer_name;
    public $sale_date;
    public $status = 'Completed';
    public $void_reason;
    public $voided_by;
    public $voided_at;
    public $items = [];

    public function __construct($db) {
        $this->conn = $db;
    }

    private function hasSalesColumn($column) {
        if (!array_key_exists($column, $this->schema_cache)) {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*)
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = :table_name
                  AND COLUMN_NAME = :column_name
            ");
            $stmt->execute([
                ':table_name' => $this->sales_table,
                ':column_name' => $column
            ]);
            $this->schema_cache[$column] = (int) $stmt->fetchColumn() > 0;
        }

        return $this->schema_cache[$column];
    }

    private function buildStatusFilter($alias = 's', $include_voided = false) {
        if ($include_voided || !$this->hasSalesColumn('status')) {
            return '';
        }

        return " AND " . $alias . ".status = 'Completed'";
    }

    public function create() {
        try {
            $this->conn->beginTransaction();

            $query = "INSERT INTO " . $this->sales_table . "
                    SET cashier_id = :cashier_id,
                        total_amount = :total_amount,
                        total_profit = :total_profit,
                        payment_method = :payment_method,
                        sale_date = :sale_date";

            if ($this->hasSalesColumn('customer_name')) {
                $query .= ",
                        customer_name = :customer_name";
            }

            if ($this->hasSalesColumn('status')) {
                $query .= ",
                        status = :status";
            }

            $stmt = $this->conn->prepare($query);

            $stmt->bindParam(':cashier_id', $this->cashier_id);
            $stmt->bindParam(':total_amount', $this->total_amount);
            $stmt->bindParam(':total_profit', $this->total_profit);
            $stmt->bindParam(':payment_method', $this->payment_method);
            $stmt->bindParam(':sale_date', $this->sale_date);

            if ($this->hasSalesColumn('customer_name')) {
                $stmt->bindValue(':customer_name', $this->customer_name);
            }

            if ($this->hasSalesColumn('status')) {
                $stmt->bindParam(':status', $this->status);
            }

            if (!$stmt->execute()) {
                throw new Exception("Failed to insert main sale record.");
            }

            $this->sale_id = $this->conn->lastInsertId();

            foreach ($this->items as $item) {
                $profit_line = ($item['selling_price'] - $item['cost_price']) * $item['quantity'];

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
                    ':profit_per_item' => $profit_line
                ]);

                $type_query = "SELECT product_type FROM products WHERE product_id = :pid";
                $type_stmt = $this->conn->prepare($type_query);
                $type_stmt->execute([':pid' => $item['product_id']]);
                $product_type = $type_stmt->fetchColumn();

                if ($product_type === 'Product') {
                    $stock_query = "UPDATE products
                                  SET stock_quantity = stock_quantity - :quantity
                                  WHERE product_id = :product_id";

                    $stock_stmt = $this->conn->prepare($stock_query);
                    $stock_stmt->execute([
                        ':quantity' => $item['quantity'],
                        ':product_id' => $item['product_id']
                    ]);

                    $movement_query = "INSERT INTO stock_movements
                                    SET product_id = :product_id,
                                        movement_type = 'OUT',
                                        quantity = :quantity,
                                        reference = :reference,
                                        notes = 'Sale',
                                        recorded_by = :recorded_by,
                                        movement_date = :mdate";

                    $movement_stmt = $this->conn->prepare($movement_query);
                    $reference = 'SALE-' . $this->sale_id;

                    $movement_stmt->execute([
                        ':product_id' => $item['product_id'],
                        ':quantity' => $item['quantity'],
                        ':reference' => $reference,
                        ':recorded_by' => $this->cashier_id,
                        ':mdate' => $this->sale_date
                    ]);
                }
            }

            $this->conn->commit();

            return [
                'success' => true,
                'message' => 'Sale created successfully',
                'sale_id' => $this->sale_id
            ];

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return ['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()];
        }
    }

    public function read($limit = 100, $offset = 0, $start_date = null, $end_date = null, $include_voided = false) {
        $item_count_sub = "(SELECT COUNT(*) FROM " . $this->sale_items_table . " si WHERE si.sale_id = s.sale_id) as item_count";
        $items_summary_sub = "(SELECT GROUP_CONCAT(p.product_name, ' x', si.quantity_sold ORDER BY si.sale_item_id SEPARATOR ', ')
                 FROM " . $this->sale_items_table . " si
                 JOIN products p ON si.product_id = p.product_id
                 WHERE si.sale_id = s.sale_id) as items_summary";
        $select = "SELECT s.*, u.name as cashier_name, $item_count_sub, $items_summary_sub";
        if ($this->hasSalesColumn('voided_by')) {
            $select .= ", v.name as voided_by_name";
        }

        $query = $select . "
                FROM " . $this->sales_table . " s
                LEFT JOIN users u ON s.cashier_id = u.user_id";

        if ($this->hasSalesColumn('voided_by')) {
            $query .= "
                LEFT JOIN users v ON s.voided_by = v.user_id";
        }

        $where = [];
        $params = [];

        if ($start_date && $end_date) {
            $where[] = "DATE(s.sale_date) BETWEEN :start AND :end";
            $params[':start'] = $start_date;
            $params[':end'] = $end_date;
        }

        if (!$include_voided && $this->hasSalesColumn('status')) {
            $where[] = "s.status = 'Completed'";
        }

        if (!empty($where)) {
            $query .= " WHERE " . implode(' AND ', $where);
        }

        $query .= " ORDER BY s.sale_date DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $select = "SELECT s.*, u.name as cashier_name";
        if ($this->hasSalesColumn('voided_by')) {
            $select .= ", v.name as voided_by_name";
        }

        $query = $select . "
                FROM " . $this->sales_table . " s
                LEFT JOIN users u ON s.cashier_id = u.user_id";

        if ($this->hasSalesColumn('voided_by')) {
            $query .= "
                LEFT JOIN users v ON s.voided_by = v.user_id";
        }

        $query .= "
                WHERE s.sale_id = :sale_id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':sale_id', $id);
        $stmt->execute();

        $sale = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($sale) {
            $items_query = "SELECT si.*, p.product_name
                          FROM " . $this->sale_items_table . " si
                          JOIN products p ON si.product_id = p.product_id
                          WHERE si.sale_id = :sale_id";

            $items_stmt = $this->conn->prepare($items_query);
            $items_stmt->bindParam(':sale_id', $id);
            $items_stmt->execute();
            $sale['items'] = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $sale;
    }

    public function voidSale($sale_id, $voided_by, $reason = '') {
        if (!$this->hasSalesColumn('status')) {
            return ['success' => false, 'message' => 'Database migration required before safe voiding can be used.'];
        }

        try {
            $this->conn->beginTransaction();

            $sale = $this->readOne($sale_id);
            if (!$sale) {
                throw new Exception('Sale not found');
            }

            if (($sale['status'] ?? 'Completed') === 'Voided') {
                throw new Exception('Sale has already been voided');
            }

            $items = $sale['items'] ?? [];
            foreach ($items as $item) {
                $type_stmt = $this->conn->prepare("SELECT product_type FROM products WHERE product_id = :pid");
                $type_stmt->execute([':pid' => $item['product_id']]);
                $product_type = $type_stmt->fetchColumn();

                if ($product_type === 'Product') {
                    $stock_stmt = $this->conn->prepare("
                        UPDATE products
                        SET stock_quantity = stock_quantity + :quantity
                        WHERE product_id = :product_id
                    ");
                    $stock_stmt->execute([
                        ':quantity' => $item['quantity_sold'],
                        ':product_id' => $item['product_id']
                    ]);

                    $movement_stmt = $this->conn->prepare("
                        INSERT INTO stock_movements
                        SET product_id = :product_id,
                            movement_type = 'IN',
                            quantity = :quantity,
                            reference = :reference,
                            notes = :notes,
                            recorded_by = :recorded_by,
                            movement_date = NOW()
                    ");
                    $movement_stmt->execute([
                        ':product_id' => $item['product_id'],
                        ':quantity' => $item['quantity_sold'],
                        ':reference' => 'SALE-VOID-' . $sale_id,
                        ':notes' => 'Sale void reversal',
                        ':recorded_by' => $voided_by
                    ]);
                }
            }

            $void_reason = trim($reason) !== '' ? trim($reason) : 'Voided by administrator';
            $update_stmt = $this->conn->prepare("
                UPDATE " . $this->sales_table . "
                SET status = 'Voided',
                    void_reason = :void_reason,
                    voided_by = :voided_by,
                    voided_at = NOW()
                WHERE sale_id = :sale_id
            ");
            $update_stmt->execute([
                ':void_reason' => $void_reason,
                ':voided_by' => $voided_by,
                ':sale_id' => $sale_id
            ]);

            $this->conn->commit();

            return ['success' => true, 'message' => 'Sale voided successfully'];
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function getSalesSummary($start_date, $end_date) {
        $query = "SELECT
                    COUNT(sale_id) as total_transactions,
                    IFNULL(SUM(total_amount), 0) as total_sales,
                    IFNULL(SUM(total_profit), 0) as total_profit,
                    IFNULL(SUM(CASE WHEN payment_method = 'Cash' THEN total_amount ELSE 0 END), 0) as cash_sales,
                    IFNULL(SUM(CASE WHEN payment_method = 'Mobile Money' THEN total_amount ELSE 0 END), 0) as mobile_money_sales,
                    IFNULL(SUM(CASE WHEN payment_method = 'Card' THEN total_amount ELSE 0 END), 0) as card_sales
                FROM " . $this->sales_table . "
                WHERE DATE(sale_date) BETWEEN :start AND :end";

        if ($this->hasSalesColumn('status')) {
            $query .= " AND status = 'Completed'";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start', $start_date);
        $stmt->bindParam(':end', $end_date);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getTopSellingProducts($start_date, $end_date, $limit = 5) {
        $query = "SELECT
                    p.product_name,
                    p.category,
                    SUM(si.quantity_sold) as total_qty,
                    SUM(si.selling_price * si.quantity_sold) as total_revenue
                FROM " . $this->sale_items_table . " si
                JOIN products p ON si.product_id = p.product_id
                JOIN sales s ON si.sale_id = s.sale_id
                WHERE DATE(s.sale_date) BETWEEN :start AND :end";

        if ($this->hasSalesColumn('status')) {
            $query .= " AND s.status = 'Completed'";
        }

        $query .= "
                GROUP BY si.product_id
                ORDER BY total_qty DESC
                LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start', $start_date);
        $stmt->bindParam(':end', $end_date);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCashierPerformance($start_date, $end_date) {
        $query = "SELECT
                    u.name as cashier_name,
                    COUNT(s.sale_id) as transactions,
                    SUM(s.total_amount) as total_amount
                FROM " . $this->sales_table . " s
                JOIN users u ON s.cashier_id = u.user_id
                WHERE DATE(s.sale_date) BETWEEN :start AND :end";

        if ($this->hasSalesColumn('status')) {
            $query .= " AND s.status = 'Completed'";
        }

        $query .= "
                GROUP BY s.cashier_id
                ORDER BY total_amount DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start', $start_date);
        $stmt->bindParam(':end', $end_date);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByCashier($cashier_id, $start_date = null, $end_date = null, $include_voided = false) {
        $query = "SELECT s.*, u.name as cashier_name
                FROM " . $this->sales_table . " s
                JOIN users u ON s.cashier_id = u.user_id
                WHERE s.cashier_id = :cashier_id";

        if ($start_date && $end_date) {
            $query .= " AND DATE(s.sale_date) BETWEEN :start AND :end";
        }

        if (!$include_voided && $this->hasSalesColumn('status')) {
            $query .= " AND s.status = 'Completed'";
        }

        $query .= " ORDER BY s.sale_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':cashier_id', $cashier_id, PDO::PARAM_INT);
        if ($start_date && $end_date) {
            $stmt->bindParam(':start', $start_date);
            $stmt->bindParam(':end', $end_date);
        }
        $stmt->execute();

        return $stmt;
    }

    public function getByPaymentMethod($start_date, $end_date) {
        $query = "SELECT
                    payment_method,
                    COUNT(*) as transaction_count,
                    IFNULL(SUM(total_amount), 0) as total_amount
                FROM " . $this->sales_table . "
                WHERE DATE(sale_date) BETWEEN :start AND :end";

        if ($this->hasSalesColumn('status')) {
            $query .= " AND status = 'Completed'";
        }

        $query .= "
                GROUP BY payment_method
                ORDER BY total_amount DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start', $start_date);
        $stmt->bindParam(':end', $end_date);
        $stmt->execute();

        return $stmt;
    }
}
?>
