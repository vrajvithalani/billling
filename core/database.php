<?php
require_once __DIR__ . '/bootstrap.php';

/**
 * Core Database Helper Functions
 * Secure, reusable database operations for the entire system
 */
class DB
{
    /* ========== SELECT OPERATIONS ========== */

    /**
     * Get single record by ID
     */
    public static function find(string $table, int $id): ?array
    {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get all records from table
     */
    public static function getAll(string $table, string $orderBy = 'id DESC'): array
    {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM {$table} ORDER BY {$orderBy}");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get records with WHERE condition
     */
    public static function getWhere(string $table, array $conditions, string $orderBy = 'id DESC'): array
    {
        global $pdo;
        $whereClause = implode(' AND ', array_map(fn($col) => "{$col} = ?", array_keys($conditions)));
        $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE {$whereClause} ORDER BY {$orderBy}");
        $stmt->execute(array_values($conditions));
        return $stmt->fetchAll();
    }

    /**
     * Get single record with WHERE condition
     */
    public static function getFirst(string $table, array $conditions): ?array
    {
        global $pdo;
        $whereClause = implode(' AND ', array_map(fn($col) => "{$col} = ?", array_keys($conditions)));
        $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE {$whereClause} LIMIT 1");
        $stmt->execute(array_values($conditions));
        return $stmt->fetch() ?: null;
    }

    /**
     * Search records (LIKE query)
     */
    public static function search(string $table, array $searchFields, string $searchTerm, string $orderBy = 'id DESC'): array
    {
        global $pdo;
        $whereClause = implode(' OR ', array_map(fn($field) => "{$field} LIKE ?", $searchFields));
        $searchValue = "%{$searchTerm}%";
        $params = array_fill(0, count($searchFields), $searchValue);

        $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE {$whereClause} ORDER BY {$orderBy}");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /* ========== COUNT OPERATIONS ========== */

    /**
     * Count all records
     */
    public static function count(string $table): int
    {
        global $pdo;
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table}");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /**
     * Count with conditions
     */
    public static function countWhere(string $table, array $conditions): int
    {
        global $pdo;
        $whereClause = implode(' AND ', array_map(fn($col) => "{$col} = ?", array_keys($conditions)));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$whereClause}");
        $stmt->execute(array_values($conditions));
        return (int) $stmt->fetchColumn();
    }

    /* ========== INSERT OPERATIONS ========== */

    /**
     * Insert new record
     */
    public static function insert(string $table, array $data): int
    {
        global $pdo;
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $stmt = $pdo->prepare("INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})");
        $stmt->execute(array_values($data));

        return (int) $pdo->lastInsertId();
    }

    /* ========== UPDATE OPERATIONS ========== */

    /**
     * Update record by ID
     */
    public static function update(string $table, int $id, array $data): bool
    {
        global $pdo;
        $setClause = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));

        $stmt = $pdo->prepare("UPDATE {$table} SET {$setClause} WHERE id = ?");
        $params = array_values($data);
        $params[] = $id;

        return $stmt->execute($params);
    }

    /**
     * Update records with conditions
     */
    public static function updateWhere(string $table, array $data, array $conditions): bool
    {
        global $pdo;
        $setClause = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));
        $whereClause = implode(' AND ', array_map(fn($col) => "{$col} = ?", array_keys($conditions)));

        $stmt = $pdo->prepare("UPDATE {$table} SET {$setClause} WHERE {$whereClause}");
        $params = array_merge(array_values($data), array_values($conditions));

        return $stmt->execute($params);
    }

    /* ========== DELETE OPERATIONS ========== */

    /**
     * Delete record by ID
     */
    public static function delete(string $table, int $id): bool
    {
        global $pdo;
        $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Delete records with conditions
     */
    public static function deleteWhere(string $table, array $conditions): bool
    {
        global $pdo;
        $whereClause = implode(' AND ', array_map(fn($col) => "{$col} = ?", array_keys($conditions)));
        $stmt = $pdo->prepare("DELETE FROM {$table} WHERE {$whereClause}");
        return $stmt->execute(array_values($conditions));
    }

    /**
     * Safe delete with error handling
     */
    public static function safeDelete(string $table, int $id): array
    {
        global $pdo;

        try {
            // Check if record exists
            $record = self::find($table, $id);
            if (!$record) {
                return ['success' => false, 'error' => 'Record not found'];
            }

            // Attempt delete
            $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = ?");
            $success = $stmt->execute([$id]);

            if ($success && $stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Record deleted successfully'];
            } else {
                return ['success' => false, 'error' => 'No records were deleted'];
            }
        } catch (PDOException $e) {
            // Handle foreign key constraint errors
            if ($e->getCode() == '23000') {
                return ['success' => false, 'error' => 'Cannot delete: This record is referenced by other data'];
            }

            return ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
        }
    }

    /* ========== CUSTOM QUERIES ========== */

    /**
     * Execute custom query and return results
     */
    public static function query(string $sql, array $params = []): array
    {
        global $pdo;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Execute custom query and return single result
     */
    public static function queryFirst(string $sql, array $params = []): ?array
    {
        global $pdo;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /**
     * Execute custom query and return single value
     */
    public static function queryValue(string $sql, array $params = [])
    {
        global $pdo;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}

/**
 * Invoice System Specific Helper Functions
 */
class InvoiceDB
{
    /**
     * Get dashboard statistics
     */
    public static function getDashboardStats(): array
    {
        return [
            'total_patients' => DB::count('patients'),
            'total_invoices' => DB::count('invoices'),
            'pending_invoices' => DB::countWhere('invoices', ['payment_status' => 'Pending']),
            'today_revenue' => self::getTodayRevenue(),
            'today_appointments' => self::getTodayAppointments(),
            'recent_patients' => DB::getAll('patients', 'created_at DESC LIMIT 5')
        ];
    }

    /**
     * Get today's revenue
     */
    public static function getTodayRevenue(): float
    {
        $today = date('Y-m-d');
        $result = DB::queryValue(
            "SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE invoice_date = ? AND payment_status = 'Paid'",
            [$today]
        );
        return (float) $result;
    }

    /**
     * Get today's appointments count
     */
    public static function getTodayAppointments(): int
    {
        $today = date('Y-m-d');
        return DB::countWhere('invoices', ['invoice_date' => $today]);
    }

    /**
     * Generate next invoice number
     */
    public static function getNextInvoiceNumber(): string
    {
        $prefix = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'invoice_prefix'") ?: 'INV';
        $nextNum = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'next_invoice_number'") ?: '1001';

        // Update next number
        DB::updateWhere(
            'settings',
            ['setting_value' => (string)((int)$nextNum + 1)],
            ['setting_key' => 'next_invoice_number']
        );

        return $prefix . $nextNum;
    }

    /**
     * Get patient with invoice history
     */
    public static function getPatientWithHistory(int $patientId): ?array
    {
        $patient = DB::find('patients', $patientId);
        if (!$patient) return null;

        $patient['invoices'] = DB::getWhere('invoices', ['patient_id' => $patientId], 'invoice_date DESC');
        $patient['total_spent'] = DB::queryValue(
            "SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE patient_id = ? AND payment_status = 'Paid'",
            [$patientId]
        );

        return $patient;
    }

    /**
     * Get invoice with items and patient details
     */
    public static function getInvoiceDetails(int $invoiceId): ?array
    {
        $invoice = DB::find('invoices', $invoiceId);
        if (!$invoice) return null;

        // Get patient details
        $invoice['patient'] = DB::find('patients', $invoice['patient_id']);

        // Get invoice items
        $invoice['items'] = DB::query(
            "SELECT ii.*, s.name as service_name, s.description 
             FROM invoice_items ii 
             LEFT JOIN services s ON ii.service_id = s.id 
             WHERE ii.invoice_id = ?",
            [$invoiceId]
        );

        // Get payments
        $invoice['payments'] = DB::getWhere('payments', ['invoice_id' => $invoiceId], 'payment_date DESC');

        return $invoice;
    }
}
