<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$invoiceId = (int)($_GET['invoice_id'] ?? 0);
if (!$invoiceId) {
    header('Location: invoices.php');
    exit;
}

$invoice = InvoiceDB::getInvoiceDetails($invoiceId);
if (!$invoice) {
    header('Location: invoices.php');
    exit;
}

$error = '';
$success = '';

// Calculate remaining balance
$totalPaid = 0;
if (!empty($invoice['payments'])) {
    foreach ($invoice['payments'] as $payment) {
        $totalPaid += $payment['amount'];
    }
}
$remainingBalance = $invoice['total_amount'] - $totalPaid;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentMethod = trim($_POST['payment_method'] ?? '');
    $paymentDate = trim($_POST['payment_date'] ?? '');
    $transactionRef = trim($_POST['transaction_ref'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    // Validation
    if (!$amount || $amount <= 0) {
        $error = 'Please enter a valid payment amount.';
    } elseif ($amount > $remainingBalance) {
        $error = 'Payment amount cannot exceed the remaining balance of ₹' . number_format($remainingBalance, 2);
    } elseif (!$paymentMethod || !$paymentDate) {
        $error = 'Payment method and date are required.';
    } else {
        try {
            // Insert payment record
            $paymentData = [
                'invoice_id' => $invoiceId,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'payment_date' => $paymentDate,
                'transaction_reference' => $transactionRef ?: null,
                'notes' => $notes ?: null,
                'recorded_by' => $_SESSION['uid']
            ];

            $paymentRecordId = DB::insert('payments', $paymentData);

            if ($paymentRecordId) {
                // Update invoice payment status
                $newTotalPaid = $totalPaid + $amount;
                $newStatus = 'Pending';

                if ($newTotalPaid >= $invoice['total_amount']) {
                    $newStatus = 'Paid';
                } elseif ($newTotalPaid > 0) {
                    $newStatus = 'Partially Paid';
                }

                DB::update('invoices', $invoiceId, ['payment_status' => $newStatus]);

                $success = 'Payment recorded successfully!';
                header("refresh:2;url=invoice-view.php?id=$invoiceId");
            } else {
                $error = 'Failed to record payment. Please try again.';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Record Payment - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="goBack()">‹</button>
        <span class="header-title">Record Payment</span>
        <div></div>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <?php if ($error): ?>
                <div class="message message-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="message message-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <!-- Invoice Summary -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📄 Invoice Summary</h3>
                </div>
                <div class="card-body">
                    <div style="display: grid; gap: 8px;">
                        <div><strong>Invoice:</strong> <?= htmlspecialchars($invoice['invoice_number']) ?></div>
                        <div><strong>Patient:</strong> <?= htmlspecialchars($invoice['patient']['name']) ?></div>
                        <div><strong>Total Amount:</strong> ₹<?= number_format($invoice['total_amount'], 2) ?></div>
                        <div><strong>Already Paid:</strong> ₹<?= number_format($totalPaid, 2) ?></div>
                        <div style="color: #dc2626;"><strong>Remaining Balance:</strong> ₹<?= number_format($remainingBalance, 2) ?></div>
                        <div><strong>Current Status:</strong>
                            <span class="badge badge-<?= getStatusColor($invoice['payment_status']) ?>">
                                <?= $invoice['payment_status'] ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Form -->
            <form method="POST" id="paymentForm" class="card">
                <div class="card-header">
                    <h3 class="card-title">💰 Record New Payment</h3>
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Amount (₹) *</label>
                    <input type="number" name="amount" class="form-input"
                        placeholder="Enter payment amount"
                        step="0.01" min="0.01" max="<?= $remainingBalance ?>"
                        value="<?= htmlspecialchars($_POST['amount'] ?? $remainingBalance) ?>" required>
                    <small class="text-muted">Maximum: ₹<?= number_format($remainingBalance, 2) ?></small>
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Method *</label>
                    <select name="payment_method" class="form-select" required>
                        <option value="">Select payment method...</option>
                        <option value="Cash" <?= ($_POST['payment_method'] ?? '') === 'Cash' ? 'selected' : '' ?>>Cash</option>
                        <option value="Card" <?= ($_POST['payment_method'] ?? '') === 'Card' ? 'selected' : '' ?>>Credit/Debit Card</option>
                        <option value="UPI" <?= ($_POST['payment_method'] ?? '') === 'UPI' ? 'selected' : '' ?>>UPI</option>
                        <option value="Net Banking" <?= ($_POST['payment_method'] ?? '') === 'Net Banking' ? 'selected' : '' ?>>Net Banking</option>
                        <option value="Cheque" <?= ($_POST['payment_method'] ?? '') === 'Cheque' ? 'selected' : '' ?>>Cheque</option>
                        <option value="Bank Transfer" <?= ($_POST['payment_method'] ?? '') === 'Bank Transfer' ? 'selected' : '' ?>>Bank Transfer</option>
                        <option value="Other" <?= ($_POST['payment_method'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Payment Date *</label>
                    <input type="date" name="payment_date" class="form-input"
                        value="<?= $_POST['payment_date'] ?? date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Transaction Reference</label>
                    <input type="text" name="transaction_ref" class="form-input"
                        placeholder="Transaction ID, Cheque No., etc."
                        value="<?= htmlspecialchars($_POST['transaction_ref'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-textarea"
                        placeholder="Additional payment notes..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" data-original-text="💰 Record Payment">
                    💰 Record Payment
                </button>
            </form>

            <!-- Previous Payments -->
            <?php if (!empty($invoice['payments'])): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📊 Payment History</h3>
                    </div>
                    <div class="list-container">
                        <?php foreach ($invoice['payments'] as $payment): ?>
                            <div class="list-item">
                                <div class="list-item-content">
                                    <div class="list-item-title">₹<?= number_format($payment['amount'], 2) ?></div>
                                    <div class="list-item-subtitle">
                                        <?= htmlspecialchars($payment['payment_method']) ?> •
                                        <?= date('M j, Y', strtotime($payment['payment_date'])) ?>
                                        <?php if ($payment['transaction_reference']): ?>
                                            <br>Ref: <?= htmlspecialchars($payment['transaction_reference']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <script src="assets/js/mobile-base.js"></script>
    <script>
        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const amount = parseFloat(document.querySelector('input[name="amount"]').value);
            const maxAmount = <?= $remainingBalance ?>;

            if (amount > maxAmount) {
                e.preventDefault();
                showMessage('error', `Payment amount cannot exceed ₹${maxAmount.toFixed(2)}`);
                return;
            }

            if (!validateForm('paymentForm')) {
                e.preventDefault();
                showMessage('error', 'Please fill in all required fields.');
            }
        });

        function goBack() {
            window.location.href = 'invoice-view.php?id=<?= $invoiceId ?>';
        }
    </script>
</body>

</html>

<?php
function getStatusColor($status)
{
    switch ($status) {
        case 'Paid':
            return 'success';
        case 'Pending':
            return 'warning';
        case 'Overdue':
            return 'danger';
        case 'Partially Paid':
            return 'info';
        default:
            return 'info';
    }
}
?>