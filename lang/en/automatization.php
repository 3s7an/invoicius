<?php

return [
    'types' => [
        'invoice_auto_gen' => [
            'label' => 'Invoice Maker',
            'description' => 'Prepares an invoice with your items and prices every month.',
        ],
        'invoice_report' => [
            'label' => 'Reporter',
            'description' => 'Sends you an e-mail summary of last month\'s invoicing.',
        ],
        'invoice_due_reminder' => [
            'label' => 'Due Date Guard',
            'description' => 'Watches your invoices and e-mails you when one is late.',
        ],
    ],
    'item_attributes' => [
        'name' => 'item name',
        'quantity' => 'quantity',
        'unit' => 'unit',
        'unit_price' => 'price',
    ],
    'mail' => [
        'footer' => 'Invoicius sent you this e-mail automatically. You can change the settings in [Helpers](:url).',
        'generated' => [
            'subject' => 'New invoice :number to review',
            'status' => 'Draft',
            'title' => 'Your new invoice is ready',
            'body' => 'Hello, your helper Invoice Maker prepared an invoice. Review it and send it to the recipient.',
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
