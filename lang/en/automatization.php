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
            'label' => 'Overdue invoice reminder',
            'description' => 'An e-mail to you when a sent invoice passes its due date and is not marked as paid.',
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
            'subject' => 'Overdue invoices: :count',
            'body' => 'these invoices are past their due date and not marked as paid:',
            'hint' => 'Check whether the payment has arrived. If it has, mark the invoice as paid.',
            'number' => 'Invoice',
            'recipient' => 'Recipient',
            'due_date' => 'Due date',
            'amount' => 'Amount',
        ],
    ],
];
