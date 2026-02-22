<?php
/**
 * ServiceOrder Class
 * Handles service order management and tracking
 */

class ServiceOrder {
    private $conn;
    private $table_name = "service_orders";
    private $payments_table = "service_payments";

    // Service order properties
    public $service_order_id;
    public $product_id;
    public $client_name;
    public $client_phone;
    public $client_email;
    public $order_details;
    public $order_status;
    public $deposit_amount;
    public $total_amount;
    public $balance_due;
    public $cost_price;
    public $profit;
    public $assigned_to;
    public $start_date;
    public $due_date;
    public $completion_date;
    public $payment_status;
    public $created_by;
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
     * Create new service order
     * @return bool
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET product_id = :product_id,
                    client_name = :client_name,
                    client_phone = :client_phone,
                    client_email = :client_email,
                    order_details = :order_details,
                    order_status = 'Pending',
                    deposit_amount = :deposit_amount,
                    total_amount = :total_amount,
                    balance_due = :balance_due,
                    cost_price = :cost_price,
                    profit = :profit,
                    assigned_to = :assigned_to,
                    start_date = :start_date,
                    due_date = :due_date,
                    payment_status = :payment_status,
                    created_by = :created_by";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->client_name = htmlspecialchars(strip_tags($this->client_name));
        $this->client_phone = htmlspecialchars(strip_tags($this->client_phone));
        $this->client_email = htmlspecialchars(strip_tags($this->client_email));
        $this->order_details = htmlspecialchars(strip_tags($this->order_details));

        // Calculate balance due
        $this->balance_due = $this->total_amount - $this->deposit_amount;

        // Determine payment status
        if ($this->deposit_amount == 0) {
            $this->payment_status = 'Unpaid';
        } elseif ($this->deposit_amount >= $this->total_amount) {
            $this->payment_status = 'Paid';
        } else {
            $this->payment_status = 'Partial';
        }

        // Bind values
        $stmt->bindParam(':product_id', $this->product_id);
        $stmt->bindParam(':client_name', $this->client_name);
        $stmt->bindParam(':client_phone', $this->client_phone);
        $stmt->bindParam(':client_email', $this->client_email);
        $stmt->bindParam(':order_details', $this->order_details);
        $stmt->bindParam(':deposit_amount', $this->deposit_amount);
        $stmt->bindParam(':total_amount', $this->total_amount);
        $stmt->bindParam(':balance_due', $this->balance_due);
        $stmt->bindParam(':cost_price', $this->cost_price);
        $stmt->bindParam(':profit', $this->profit);
        $stmt->bindParam(':assigned_to', $this->assigned_to);
        $stmt->bindParam(':start_date', $this->start_date);
        $stmt->bindParam(':due_date', $this->due_date);
        $stmt->bindParam(':payment_status', $this->payment_status);
        $stmt->bindParam(':created_by', $this->created_by);

        if ($stmt->execute()) {
            $this->service_order_id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    /**
     * Read all service orders
     * @return PDOStatement
     */
    public function read() {
        $query = "SELECT 
                    so.*,
                    p.product_name as service_name,
                    u1.name as assigned_to_name,
                    u2.name as created_by_name
                FROM " . $this->table_name . " so
                LEFT JOIN products p ON so.product_id = p.product_id
                LEFT JOIN users u1 ON so.assigned_to = u1.user_id
                LEFT JOIN users u2 ON so.created_by = u2.user_id
                ORDER BY so.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Read single service order
     * @return bool
     */
    public function readOne() {
        $query = "SELECT 
                    so.*,
                    p.product_name as service_name,
                    p.category,
                    u1.name as assigned_to_name,
                    u2.name as created_by_name
                FROM " . $this->table_name . " so
                LEFT JOIN products p ON so.product_id = p.product_id
                LEFT JOIN users u1 ON so.assigned_to = u1.user_id
                LEFT JOIN users u2 ON so.created_by = u2.user_id
                WHERE so.service_order_id = :service_order_id
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':service_order_id', $this->service_order_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $this->product_id = $row['product_id'];
            $this->client_name = $row['client_name'];
            $this->client_phone = $row['client_phone'];
            $this->client_email = $row['client_email'];
            $this->order_details = $row['order_details'];
            $this->order_status = $row['order_status'];
            $this->deposit_amount = $row['deposit_amount'];
            $this->total_amount = $row['total_amount'];
            $this->balance_due = $row['balance_due'];
            $this->cost_price = $row['cost_price'];
            $this->profit = $row['profit'];
            $this->assigned_to = $row['assigned_to'];
            $this->start_date = $row['start_date'];
            $this->due_date = $row['due_date'];
            $this->completion_date = $row['completion_date'];
            $this->payment_status = $row['payment_status'];
            $this->created_by = $row['created_by'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            
            return true;
        }

        return false;
    }

    /**
     * Update service order
     * @return bool
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET product_id = :product_id,
                    client_name = :client_name,
                    client_phone = :client_phone,
                    client_email = :client_email,
                    order_details = :order_details,
                    order_status = :order_status,
                    total_amount = :total_amount,
                    cost_price = :cost_price,
                    profit = :profit,
                    assigned_to = :assigned_to,
                    start_date = :start_date,
                    due_date = :due_date,
                    completion_date = :completion_date
                WHERE service_order_id = :service_order_id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->client_name = htmlspecialchars(strip_tags($this->client_name));
        $this->client_phone = htmlspecialchars(strip_tags($this->client_phone));
        $this->client_email = htmlspecialchars(strip_tags($this->client_email));
        $this->order_details = htmlspecialchars(strip_tags($this->order_details));
        $this->order_status = htmlspecialchars(strip_tags($this->order_status));

        // Bind values
        $stmt->bindParam(':product_id', $this->product_id);
        $stmt->bindParam(':client_name', $this->client_name);
        $stmt->bindParam(':client_phone', $this->client_phone);
        $stmt->bindParam(':client_email', $this->client_email);
        $stmt->bindParam(':order_details', $this->order_details);
        $stmt->bindParam(':order_status', $this->order_status);
        $stmt->bindParam(':total_amount', $this->total_amount);
        $stmt->bindParam(':cost_price', $this->cost_price);
        $stmt->bindParam(':profit', $this->profit);
        $stmt->bindParam(':assigned_to', $this->assigned_to);
        $stmt->bindParam(':start_date', $this->start_date);
        $stmt->bindParam(':due_date', $this->due_date);
        $stmt->bindParam(':completion_date', $this->completion_date);
        $stmt->bindParam(':service_order_id', $this->service_order_id);

        return $stmt->execute();
    }

    /**
     * Record payment for service order
     * @param float $amount
     * @param string $payment_method
     * @param int $received_by
     * @param string $notes
     * @return array
     */
    public function recordPayment($amount, $payment_method, $received_by, $notes = '') {
        try {
            $this->conn->beginTransaction();

            // Insert payment record
            $query = "INSERT INTO " . $this->payments_table . "
                    SET service_order_id = :service_order_id,
                        amount = :amount,
                        payment_method = :payment_method,
                        received_by = :received_by,
                        notes = :notes";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':service_order_id', $this->service_order_id);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':payment_method', $payment_method);
            $stmt->bindParam(':received_by', $received_by);
            $stmt->bindParam(':notes', $notes);

            if (!$stmt->execute()) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Failed to record payment'];
            }

            // Update service order balance and payment status
            $update_query = "UPDATE " . $this->table_name . "
                           SET deposit_amount = deposit_amount + :amount,
                               balance_due = balance_due - :amount
                           WHERE service_order_id = :service_order_id";

            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->bindParam(':amount', $amount);
            $update_stmt->bindParam(':service_order_id', $this->service_order_id);

            if (!$update_stmt->execute()) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Failed to update balance'];
            }

            // Get updated order details
            $this->readOne();

            // Update payment status
            if ($this->balance_due <= 0) {
                $status = 'Paid';
            } elseif ($this->deposit_amount > 0) {
                $status = 'Partial';
            } else {
                $status = 'Unpaid';
            }

            $status_query = "UPDATE " . $this->table_name . "
                           SET payment_status = :payment_status
                           WHERE service_order_id = :service_order_id";

            $status_stmt = $this->conn->prepare($status_query);
            $status_stmt->bindParam(':payment_status', $status);
            $status_stmt->bindParam(':service_order_id', $this->service_order_id);
            $status_stmt->execute();

            $this->conn->commit();

            return [
                'success' => true,
                'message' => 'Payment recorded successfully',
                'balance_due' => $this->balance_due
            ];

        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()];
        }
    }

    /**
     * Get payments for service order
     * @return PDOStatement
     */
    public function getPayments() {
        $query = "SELECT 
                    sp.*,
                    u.name as received_by_name
                FROM " . $this->payments_table . " sp
                LEFT JOIN users u ON sp.received_by = u.user_id
                WHERE sp.service_order_id = :service_order_id
                ORDER BY sp.payment_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':service_order_id', $this->service_order_id);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get orders by status
     * @param string $status
     * @return PDOStatement
     */
    public function getByStatus($status) {
        $query = "SELECT 
                    so.*,
                    p.product_name as service_name,
                    u1.name as assigned_to_name,
                    u2.name as created_by_name
                FROM " . $this->table_name . " so
                LEFT JOIN products p ON so.product_id = p.product_id
                LEFT JOIN users u1 ON so.assigned_to = u1.user_id
                LEFT JOIN users u2 ON so.created_by = u2.user_id
                WHERE so.order_status = :status
                ORDER BY so.due_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get orders by client phone
     * @param string $phone
     * @return PDOStatement
     */
    public function getByClient($phone) {
        $query = "SELECT 
                    so.*,
                    p.product_name as service_name
                FROM " . $this->table_name . " so
                LEFT JOIN products p ON so.product_id = p.product_id
                WHERE so.client_phone = :phone
                ORDER BY so.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':phone', $phone);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get service order statistics
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    public function getStatistics($start_date, $end_date) {
        $query = "SELECT 
                    COUNT(*) as total_orders,
                    SUM(total_amount) as total_revenue,
                    SUM(profit) as total_profit,
                    SUM(CASE WHEN order_status = 'Completed' THEN 1 ELSE 0 END) as completed_orders,
                    SUM(CASE WHEN order_status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_orders,
                    SUM(CASE WHEN order_status = 'Pending' THEN 1 ELSE 0 END) as pending_orders,
                    SUM(CASE WHEN payment_status = 'Paid' THEN 1 ELSE 0 END) as fully_paid_orders,
                    SUM(balance_due) as total_outstanding
                FROM " . $this->table_name . "
                WHERE DATE(created_at) BETWEEN :start_date AND :end_date";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get overdue orders
     * @return PDOStatement
     */
    public function getOverdueOrders() {
        $query = "SELECT 
                    so.*,
                    p.product_name as service_name,
                    u.name as assigned_to_name
                FROM " . $this->table_name . " so
                LEFT JOIN products p ON so.product_id = p.product_id
                LEFT JOIN users u ON so.assigned_to = u.user_id
                WHERE so.due_date < CURDATE()
                AND so.order_status NOT IN ('Completed', 'Cancelled')
                ORDER BY so.due_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Update order status
     * @param string $status
     * @return bool
     */
    public function updateStatus($status) {
        $query = "UPDATE " . $this->table_name . "
                SET order_status = :status";

        // If completing, set completion date
        if ($status == 'Completed') {
            $query .= ", completion_date = CURDATE()";
        }

        $query .= " WHERE service_order_id = :service_order_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':service_order_id', $this->service_order_id);

        return $stmt->execute();
    }
}
?>