<?php

return [
    'types' => [
        'invoice_auto_gen' => [
            'label' => 'Automatické generovanie faktúr',
            'description' => 'Faktúra sa vytvorí automaticky v zvolený deň každý mesiac, s položkami a cenou, ktoré nastavíte.',
        ],
        'invoice_report' => [
            'label' => 'Mesačný report faktúr',
            'description' => 'Zhrnutie fakturácie za uplynulý mesiac zasielané e-mailom.',
        ],
        'invoice_due_reminder' => [
            'label' => 'Upozornenie na faktúry po splatnosti',
            'description' => 'E-mail pre vás, keď odoslaná faktúra prekročí splatnosť a nie je označená ako uhradená.',
        ],
    ],
    'item_attributes' => [
        'name' => 'názov položky',
        'quantity' => 'množstvo',
        'unit' => 'jednotka',
        'unit_price' => 'cena',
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
            'subject' => 'Faktúry po splatnosti: :count',
            'body' => 'tieto faktúry sú po splatnosti a nie sú označené ako uhradené:',
            'hint' => 'Skontrolujte platbu. Ak už prišla, označte faktúru ako uhradenú.',
            'number' => 'Faktúra',
            'recipient' => 'Odberateľ',
            'due_date' => 'Splatnosť',
            'amount' => 'Suma',
        ],
    ],
];
