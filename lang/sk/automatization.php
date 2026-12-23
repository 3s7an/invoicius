<?php

return [
    'types' => [
        'invoice_auto_gen' => [
            'label' => 'Automatické generovanie faktúr',
            'description' => 'Faktúra sa vytvorí automaticky v zvolený deň.',
        ],
        'invoice_report' => [
            'label' => 'Mesačný report faktúr',
            'description' => 'Zhrnutie fakturácie za uplynulý mesiac zasielané e-mailom.',
        ],
        'invoice_due_reminder' => [
            'label' => 'Upozornenie na splatnosť',
            'description' => 'Upozornenie klienta na splatnosť faktúry.',
        ],
        'invoice_status_auto_update' => [
            'label' => 'Automatická zmena stavu faktúry',
            'description' => 'Faktúry po splatnosti so stavom „Odoslaná“ sa automaticky označia ako „Po splatnosti“.',
        ],
    ],
    'mail' => [
        'greeting' => 'Dobrý deň,',
        'signature' => 'S pozdravom,',
        'open_app' => 'Otvoriť Invoicius',
        'generated' => [
            'subject' => 'Automatická faktúra bola vytvorená',
            'body' => 'bola pre vás automaticky vytvorená nová faktúra č. :number pre odberateľa :recipient.',
        ],
        'report' => [
            'subject' => 'Mesačný prehľad faktúr (:from – :to)',
            'body' => 'zasielame mesačný prehľad faktúr za obdobie :from – :to:',
            'total_invoiced' => 'Celkom fakturované',
            'paid' => 'Zaplatené',
            'awaiting' => 'Čakajúce na úhradu',
            'overdue' => 'Po splatnosti',
            'invoice_count' => 'Počet faktúr v období',
        ],
        'reminder' => [
            'subject' => 'Upozornenie na splatnosť – počet faktúr: :count (:date)',
            'before' => 'Blíži sa splatnosť týchto faktúr. Počet dní do splatnosti: :days.',
            'after' => 'Tieto faktúry sú po splatnosti. Počet dní po splatnosti: :days.',
            'today' => 'Dnes je splatnosť týchto faktúr.',
            'number' => 'Faktúra',
            'recipient' => 'Odberateľ',
            'due_date' => 'Splatnosť',
            'status' => 'Stav',
        ],
    ],
];
