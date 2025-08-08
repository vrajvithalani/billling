<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$type = $_GET['type'] ?? 'summary';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

switch ($type) {
    case 'financial':
        // Financial report CSV
        fputcsv($output, ['Dr. Vishva Invoice System - Financial Report']);
        fputcsv($output, ['Period', $startDate . ' to ' . $endDate]);
        fputcsv($output, []);

        // Revenue summary
        $stats = DB::queryFirst("
            SELECT 
                COUNT(*) as total_invoices,
                SUM(total_amount) as gross_revenue,
                SUM(CASE WHEN payment_status = 'Paid' THEN total_amount ELSE 0 END) as net_revenue,
                SUM(tax_amount) as total_tax,
                SUM(discount) as total_discounts
            FROM invoices WHERE invoice_date BETWEEN ? AND ?
        ", [$startDate, $endDate]);

        fputcsv($output, ['Revenue Summary']);
        fputcsv($output, ['Metric', 'Amount']);
        fputcsv($output, ['Total Invoices', $stats['total_invoices']]);
        fputcsv($output, ['Gross Revenue', '₹' . number_format($stats['gross_revenue'], 2)]);
        fputcsv($output, ['Net Revenue', '₹' . number_format($stats['net_revenue'], 2)]);
        fputcsv($output, ['Total Tax', '₹' . number_format($stats['total_tax'], 2)]);
        fputcsv($output, ['Total Discounts', '₹' . number_format($stats['total_discounts'], 2)]);
        fputcsv($output, []);

        // Invoice details
        fputcsv($output, ['Invoice Details']);
        fputcsv($output, ['Invoice Number', 'Patient Name', 'Date', 'Amount', 'Tax', 'Discount', 'Status']);

        $invoices = DB::query("
            SELECT i.invoice_number, p.name as patient_name, i.invoice_date, 
                   i.total_amount, i.tax_amount, i.discount, i.payment_status
            FROM invoices i
            LEFT JOIN patients p ON i.patient_id = p.id
            WHERE i.invoice_date BETWEEN ? AND ?
            ORDER BY i.invoice_date DESC
        ", [$startDate, $endDate]);

        foreach ($invoices as $invoice) {
            fputcsv($output, [
                $invoice['invoice_number'],
                $invoice['patient_name'],
                $invoice['invoice_date'],
                '₹' . number_format($invoice['total_amount'], 2),
                '₹' . number_format($invoice['tax_amount'], 2),
                '₹' . number_format($invoice['discount'], 2),
                $invoice['payment_status']
            ]);
        }
        break;

    case 'patients':
        // Patient report CSV
        fputcsv($output, ['Dr. Vishva Invoice System - Patient Report']);
        fputcsv($output, ['Generated on', date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        fputcsv($output, ['Name', 'Phone', 'Email', 'Age', 'Gender', 'Total Spent', 'Last Visit', 'Registration Date']);

        $patients = DB::query("
            SELECT p.*, 
                   COALESCE(SUM(CASE WHEN i.payment_status = 'Paid' THEN i.total_amount ELSE 0 END), 0) as total_spent,
                   MAX(i.invoice_date) as last_visit
            FROM patients p
            LEFT JOIN invoices i ON p.id = i.patient_id
            GROUP BY p.id
            ORDER BY p.name ASC
        ");

        foreach ($patients as $patient) {
            fputcsv($output, [
                $patient['name'],
                $patient['phone'],
                $patient['email'] ?: 'N/A',
                $patient['age'] ?: 'N/A',
                $patient['gender'] ?: 'N/A',
                '₹' . number_format($patient['total_spent'], 2),
                $patient['last_visit'] ?: 'Never',
                date('Y-m-d', strtotime($patient['created_at']))
            ]);
        }
        break;

    case 'services':
        // Services report CSV
        fputcsv($output, ['Dr. Vishva Invoice System - Services Report']);
        fputcsv($output, ['Period', $startDate . ' to ' . $endDate]);
        fputcsv($output, []);
        fputcsv($output, ['Service Name', 'Category', 'Price', 'Times Used', 'Total Revenue']);

        $services = DB::query("
            SELECT s.name, s.category, s.price,
                   COUNT(ii.id) as usage_count,
                   SUM(ii.total_price) as total_revenue
            FROM services s
            LEFT JOIN invoice_items ii ON s.id = ii.service_id
            LEFT JOIN invoices i ON ii.invoice_id = i.id
            WHERE s.is_active = 1 AND (i.invoice_date IS NULL OR i.invoice_date BETWEEN ? AND ?)
            GROUP BY s.id
            ORDER BY usage_count DESC
        ", [$startDate, $endDate]);

        foreach ($services as $service) {
            fputcsv($output, [
                $service['name'],
                $service['category'] ?: 'Uncategorized',
                '₹' . number_format($service['price'], 2),
                $service['usage_count'],
                '₹' . number_format($service['total_revenue'], 2)
            ]);
        }
        break;

    default:
        // Summary report
        fputcsv($output, ['Dr. Vishva Invoice System - Summary Report']);
        fputcsv($output, ['Period', $startDate . ' to ' . $endDate]);
        fputcsv($output, ['Generated on', date('Y-m-d H:i:s')]);
        fputcsv($output, []);

        $summary = DB::queryFirst("
            SELECT 
                COUNT(DISTINCT p.id) as total_patients,
                COUNT(i.id) as total_invoices,
                SUM(CASE WHEN i.payment_status = 'Paid' THEN i.total_amount ELSE 0 END) as revenue
            FROM patients p
            LEFT JOIN invoices i ON p.id = i.patient_id AND i.invoice_date BETWEEN ? AND ?
        ", [$startDate, $endDate]);

        fputcsv($output, ['Summary']);
        fputcsv($output, ['Total Patients', $summary['total_patients']]);
        fputcsv($output, ['Total Invoices', $summary['total_invoices']]);
        fputcsv($output, ['Total Revenue', '₹' . number_format($summary['revenue'], 2)]);
}

fclose($output);
exit;
