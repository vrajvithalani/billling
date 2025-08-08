<?php
// This file should be called every minute via cron job
require_once '../../core/auth.php';
require_once '../../core/database.php';

// Get emails that need to be sent
$pendingEmails = DB::query("
    SELECT eq.*, i.invoice_number, p.name as patient_name, p.email as patient_email
    FROM email_queue eq
    LEFT JOIN invoices i ON eq.invoice_id = i.id
    LEFT JOIN patients p ON eq.patient_id = p.id
    WHERE eq.status = 'pending' 
    AND eq.send_at <= NOW()
    ORDER BY eq.send_at ASC
    LIMIT 10
");

foreach ($pendingEmails as $email) {
    if ($email['patient_email']) {
        $result = sendInvoiceEmail($email['invoice_id']);

        if ($result['success']) {
            DB::update('email_queue', $email['id'], [
                'status' => 'sent',
                'sent_at' => date('Y-m-d H:i:s')
            ]);
            echo "Email sent for invoice #{$email['invoice_number']}\n";
        } else {
            DB::update('email_queue', $email['id'], ['status' => 'failed']);
            echo "Failed to send email for invoice #{$email['invoice_number']}: {$result['error']}\n";
        }
    } else {
        DB::update('email_queue', $email['id'], ['status' => 'failed']);
        echo "No email address for invoice #{$email['invoice_number']}\n";
    }
}

// Include the email function
function sendInvoiceEmail($invoiceId)
{
    $invoice = InvoiceDB::getInvoiceDetails($invoiceId);
    if (!$invoice || !$invoice['patient']['email']) {
        return ['success' => false, 'error' => 'Patient email not found'];
    }

    $clinicName = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_name'") ?: 'Dr. Vishva Medical Center';
    $clinicEmail = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_email'") ?: 'drvishvavithalani@gmail.com';

    $to = $invoice['patient']['email'];
    $subject = "Invoice #{$invoice['invoice_number']} from {$clinicName}";

    $message = "
    <html>
    <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='text-align: center; border-bottom: 2px solid #253858; padding-bottom: 20px; margin-bottom: 30px;'>
            <h1 style='color: #253858; margin-bottom: 10px;'>{$clinicName}</h1>
            <p style='color: #6b7280; margin: 0;'>Invoice #{$invoice['invoice_number']}</p>
        </div>
        
        <p>Dear {$invoice['patient']['name']},</p>
        <p>Thank you for visiting our clinic. Please find your invoice details below:</p>
        
        <table style='border-collapse: collapse; width: 100%; margin: 20px 0; border: 1px solid #ddd;'>
            <tr style='background: #f8f9fa;'>
                <td style='border: 1px solid #ddd; padding: 12px; font-weight: bold;'>Invoice Details</td>
                <td style='border: 1px solid #ddd; padding: 12px;'></td>
            </tr>
            <tr>
                <td style='border: 1px solid #ddd; padding: 12px;'>Invoice Number:</td>
                <td style='border: 1px solid #ddd; padding: 12px;'>{$invoice['invoice_number']}</td>
            </tr>
            <tr style='background: #f8f9fa;'>
                <td style='border: 1px solid #ddd; padding: 12px;'>Date:</td>
                <td style='border: 1px solid #ddd; padding: 12px;'>" . date('F j, Y', strtotime($invoice['invoice_date'])) . "</td>
            </tr>
            <tr>
                <td style='border: 1px solid #ddd; padding: 12px;'>Amount:</td>
                <td style='border: 1px solid #ddd; padding: 12px; font-weight: bold; font-size: 1.1em;'>₹" . number_format($invoice['total_amount'], 2) . "</td>
            </tr>
            <tr style='background: #f8f9fa;'>
                <td style='border: 1px solid #ddd; padding: 12px;'>Status:</td>
                <td style='border: 1px solid #ddd; padding: 12px;'>{$invoice['payment_status']}</td>
            </tr>
        </table>";

    if (!empty($invoice['items'])) {
        $message .= "
        <h3 style='color: #253858; margin-top: 30px;'>Services Provided:</h3>
        <table style='border-collapse: collapse; width: 100%; margin: 10px 0; border: 1px solid #ddd;'>
            <thead>
                <tr style='background: #253858; color: white;'>
                    <th style='border: 1px solid #ddd; padding: 10px; text-align: left;'>Service</th>
                    <th style='border: 1px solid #ddd; padding: 10px; text-align: center;'>Qty</th>
                    <th style='border: 1px solid #ddd; padding: 10px; text-align: right;'>Amount</th>
                </tr>
            </thead>
            <tbody>";

        foreach ($invoice['items'] as $item) {
            $message .= "
                <tr>
                    <td style='border: 1px solid #ddd; padding: 10px;'>{$item['service_name']}</td>
                    <td style='border: 1px solid #ddd; padding: 10px; text-align: center;'>{$item['quantity']}</td>
                    <td style='border: 1px solid #ddd; padding: 10px; text-align: right;'>₹" . number_format($item['total_price'], 2) . "</td>
                </tr>";
        }

        $message .= "
            </tbody>
        </table>";
    }

    $message .= "
        <div style='margin-top: 30px; padding: 20px; background: #f0f9ff; border-radius: 8px;'>
            <p style='margin: 0; color: #6b7280;'>For any questions about this invoice, please contact us at our clinic or reply to this email.</p>
        </div>
        
        <div style='margin-top: 30px; text-align: center; color: #6b7280; font-size: 0.9em;'>
            <p>Best regards,<br><strong>{$clinicName}</strong></p>
            <p>This is an automated email. Please do not reply directly to this message.</p>
        </div>
    </body>
    </html>";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: {$clinicName} <{$clinicEmail}>" . "\r\n";
    $headers .= "Reply-To: {$clinicEmail}" . "\r\n";

    if (mail($to, $subject, $message, $headers)) {
        return ['success' => true];
    } else {
        return ['success' => false, 'error' => 'Failed to send email'];
    }
}
