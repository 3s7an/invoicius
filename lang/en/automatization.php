<?php

return [
    'types' => [
        'invoice_auto_gen' => [
            'label' => 'Automatic invoice generation',
            'description' => 'The invoice is created automatically every month on the chosen day, with the items and prices you set.',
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
    'item_attributes' => [
        'name' => 'item name',
        'quantity' => 'quantity',
        'unit' => 'unit',
        'unit_price' => 'price',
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
