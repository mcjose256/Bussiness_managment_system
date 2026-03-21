<?php
/**
 * Expense Class
 * Handles all expense-related operations
 */

class Expense {
    private $conn;
    private $table_name = "expenses";

    // Expense properties
    public $expense_id;
    public $description;
    public $amount;
    public $category;
    public $expense_date;
    public $recorded_by;
    public $created_at;

    /**
     * Constructor
     * @param PDO $db
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create new expense
     * @return bool
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET description = :description,
                    amount = :amount,
                    category = :category,
                    expense_date = :expense_date,
                    recorded_by = :recorded_by";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->category = htmlspecialchars(strip_tags($this->category));

        // Bind values
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':amount', $this->amount);
        $stmt->bindParam(':category', $this->category);
        $stmt->bindParam(':expense_date', $this->expense_date);
        $stmt->bindParam(':recorded_by', $this->recorded_by);

        if ($stmt->execute()) {
            $this->expense_id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    /**
     * Read all expenses
     * @param int $limit
     * @param int $offset
     * @return PDOStatement
     */
    public function read($limit = 50, $offset = 0) {
        $query = "SELECT 
                    e.*,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " e
                LEFT JOIN users u ON e.recorded_by = u.user_id
                ORDER BY e.expense_date DESC, e.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Read single expense by ID
     * @return bool
     */
    public function readOne() {
        $query = "SELECT 
                    e.*,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " e
                LEFT JOIN users u ON e.recorded_by = u.user_id
                WHERE e.expense_id = :expense_id
                LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':expense_id', $this->expense_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $this->description = $row['description'];
            $this->amount = $row['amount'];
            $this->category = $row['category'];
            $this->expense_date = $row['expense_date'];
            $this->recorded_by = $row['recorded_by'];
            $this->created_at = $row['created_at'];
            
            return true;
        }

        return false;
    }

    /**
     * Update expense
     * @return bool
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET description = :description,
                    amount = :amount,
                    category = :category,
                    expense_date = :expense_date
                WHERE expense_id = :expense_id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->category = htmlspecialchars(strip_tags($this->category));
        $this->expense_id = htmlspecialchars(strip_tags($this->expense_id));

        // Bind values
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':amount', $this->amount);
        $stmt->bindParam(':category', $this->category);
        $stmt->bindParam(':expense_date', $this->expense_date);
        $stmt->bindParam(':expense_id', $this->expense_id);

        return $stmt->execute();
    }

    /**
     * Delete expense
     * @return bool
     */
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE expense_id = :expense_id";

        $stmt = $this->conn->prepare($query);
        $this->expense_id = htmlspecialchars(strip_tags($this->expense_id));
        $stmt->bindParam(':expense_id', $this->expense_id);

        return $stmt->execute();
    }

    /**
     * Get expenses by date range
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getByDateRange($start_date, $end_date) {
        $query = "SELECT 
                    e.*,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " e
                LEFT JOIN users u ON e.recorded_by = u.user_id
                WHERE e.expense_date BETWEEN :start_date AND :end_date
                ORDER BY e.expense_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get expenses by category
     * @param string $category
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getByCategory($category, $start_date = null, $end_date = null) {
        $query = "SELECT 
                    e.*,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " e
                LEFT JOIN users u ON e.recorded_by = u.user_id
                WHERE e.category = :category";

        if ($start_date && $end_date) {
            $query .= " AND e.expense_date BETWEEN :start_date AND :end_date";
        }

        $query .= " ORDER BY e.expense_date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':category', $category);

        if ($start_date && $end_date) {
            $stmt->bindParam(':start_date', $start_date);
            $stmt->bindParam(':end_date', $end_date);
        }

        $stmt->execute();

        return $stmt;
    }

    /**
     * Get today's expenses
     * @return PDOStatement
     */
    public function getTodayExpenses() {
        $query = "SELECT 
                    e.*,
                    u.name as recorded_by_name
                FROM " . $this->table_name . " e
                LEFT JOIN users u ON e.recorded_by = u.user_id
                WHERE e.expense_date = CURDATE()
                ORDER BY e.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get expense summary by date range
     * @param string $start_date
     * @param string $end_date
     * @return array
     */
    public function getExpenseSummary($start_date, $end_date) {
        $query = "SELECT 
                    COUNT(*) as total_expenses,
                    SUM(amount) as total_amount,
                    AVG(amount) as average_expense,
                    MAX(amount) as highest_expense,
                    MIN(amount) as lowest_expense
                FROM " . $this->table_name . "
                WHERE expense_date BETWEEN :start_date AND :end_date";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
public function getTotalExpenses($start_date, $end_date) {
    $query = "SELECT IFNULL(SUM(amount), 0) as total FROM expenses 
              WHERE expense_date BETWEEN :start AND :end";
    $stmt = $this->conn->prepare($query);
    $stmt->execute([':start' => $start_date, ':end' => $end_date]);
    return $stmt->fetchColumn();
}
    /**
     * Get expenses by category summary
     * @param string $start_date
     * @param string $end_date
     * @return PDOStatement
     */
    public function getExpensesByCategory($start_date, $end_date) {
        $query = "SELECT 
                    category,
                    COUNT(*) as expense_count,
                    SUM(amount) as total_amount,
                    AVG(amount) as average_amount
                FROM " . $this->table_name . "
                WHERE expense_date BETWEEN :start_date AND :end_date
                GROUP BY category
                ORDER BY total_amount DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();

        return $stmt;
    }

    /**
     * Get all expense categories
     * @return array
     */
    public function getCategories() {
        $query = "SELECT DISTINCT category FROM " . $this->table_name . "
                WHERE category IS NOT NULL AND category != ''
                ORDER BY category ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        $categories = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $categories[] = $row['category'];
        }

        return $categories;
    }

    /**
     * Count total expenses
     * @return int
     */
    public function countExpenses() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row['total'];
    }

    /**
     * Get monthly expense trend
     * @param int $months
     * @return PDOStatement
     */
    public function getMonthlyTrend($months = 6) {
        $query = "SELECT 
                    DATE_FORMAT(expense_date, '%Y-%m') as month,
                    COUNT(*) as expense_count,
                    SUM(amount) as total_amount
                FROM " . $this->table_name . "
                WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
                GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
                ORDER BY month ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':months', $months);
        $stmt->execute();

        return $stmt;
    }
}
?>