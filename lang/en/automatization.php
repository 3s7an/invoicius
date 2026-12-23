<?php

return [
    'types' => [
        'invoice_auto_gen' => [
            'label' => 'Automatic invoice generation',
            'description' => 'An invoice is created automatically on the chosen day.',
        ],
        'invoice_report' => [
            'label' => 'Monthly invoice report',
            'description' => 'A summary of last month\'s billing sent by email.',
        ],
        'invoice_due_reminder' => [
            'label' => 'Due date reminder',
            'description' => 'Reminds the client that an invoice is due.',
        ],
        'invoice_status_auto_update' => [
            'label' => 'Automatic invoice status update',
            'description' => 'Overdue invoices with the "Sent" status are automatically marked as "Overdue".',
        ],
    ],
    'mail' => [
        'greeting' => 'Hello,',
        'signature' => 'Best regards,',
        'open_app' => 'Open Invoicius',
        'generated' => [
            'subject' => 'An automatic invoice was created',
            'body' => 'a new invoice no. :number was automatically created for :recipient.',
        ],
        'report' => [
            'subject' => 'Monthly invoice report (:from – :to)',
            'body' => 'here is your monthly invoice report for :from – :to:',
            'total_invoiced' => 'Total invoiced',
            'paid' => 'Paid',
            'awaiting' => 'Awaiting payment',
            'overdue' => 'Overdue',
            'invoice_count' => 'Invoices in this period',
        ],
        'reminder' => [
            'subject' => 'Due date reminder – invoices: :count (:date)',
            'before' => 'These invoices are due soon. Days until due: :days.',
            'after' => 'These invoices are overdue. Days overdue: :days.',
            'today' => 'These invoices are due today.',
            'number' => 'Invoice',
            'recipient' => 'Recipient',
            'due_date' => 'Due date',
            'status' => 'Status',
        ],
    ],
];
