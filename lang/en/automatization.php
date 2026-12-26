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
        'footer' => 'Invoicius sent you this e-mail automatically. You can change the settings in [Automatizations](:url).',
        'generated' => [
            'subject' => 'New invoice :number to review',
            'status' => 'Draft',
            'title' => 'Your new invoice is ready',
            'body' => 'Hello, we created an invoice based on your automatization. Review it and send it to the recipient.',
            'number' => 'Invoice number',
            'recipient' => 'Recipient',
            'due_date' => 'Due date',
            'amount' => 'Amount',
            'button' => 'Review invoice',
        ],
        'report' => [
            'title' => 'Invoice report for :month',
            'body' => 'Hello, here is how your invoices issued from :from to :to are doing.',
            'total_invoiced' => 'Total invoiced',
            'paid' => 'Paid',
            'awaiting' => 'Awaiting payment',
            'overdue' => 'Overdue',
            'draft' => 'Drafts',
            'invoice_count' => 'Number of invoices',
            'button' => 'Open overview',
        ],
        'reminder' => [
            'status' => 'Overdue',
            'title' => '{1} An invoice is overdue|[2,*] :count invoices are overdue',
            'body' => '{1} Hello, this invoice is not marked as paid. If the payment has arrived, mark it as paid.|[2,*] Hello, these invoices are not marked as paid. If the payment has arrived, mark them as paid.',
            'due' => 'Due :date',
            'total' => 'Total unpaid',
            'button' => 'Open invoices',
        ],
    ],
];
