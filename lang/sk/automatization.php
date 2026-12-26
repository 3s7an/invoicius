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
        'footer' => 'Tento e-mail vám Invoicius poslal automaticky. Nastavenia zmeníte v časti [Automatizácie](:url).',
        'generated' => [
            'subject' => 'Nová faktúra :number na kontrolu',
            'status' => 'Koncept',
            'title' => 'Pripravili sme vám novú faktúru',
            'body' => 'Dobrý deň, podľa vašej automatizácie sme vytvorili faktúru. Skontrolujte ju a odošlite odberateľovi.',
            'number' => 'Číslo faktúry',
            'recipient' => 'Odberateľ',
            'due_date' => 'Splatnosť',
            'amount' => 'Suma',
            'button' => 'Skontrolovať faktúru',
        ],
        'report' => [
            'title' => 'Prehľad faktúr za :month',
            'body' => 'Dobrý deň, takto dopadli vaše faktúry vystavené od :from do :to.',
            'total_invoiced' => 'Celkom fakturované',
            'paid' => 'Zaplatené',
            'awaiting' => 'Čakajúce na úhradu',
            'overdue' => 'Po splatnosti',
            'draft' => 'Koncepty',
            'invoice_count' => 'Počet faktúr',
            'button' => 'Otvoriť prehľad',
        ],
        'reminder' => [
            'status' => 'Po splatnosti',
            'title' => '{1} Faktúra je po splatnosti|[2,4] :count faktúry sú po splatnosti|[5,*] :count faktúr je po splatnosti',
            'body' => '{1} Dobrý deň, táto faktúra nie je označená ako uhradená. Ak už platba prišla, označte ju ako uhradenú.|[2,*] Dobrý deň, tieto faktúry nie sú označené ako uhradené. Ak už platba prišla, označte ich ako uhradené.',
            'due' => 'Splatná :date',
            'total' => 'Spolu neuhradené',
            'button' => 'Otvoriť faktúry',
        ],
    ],
];
