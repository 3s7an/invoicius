<?php

return [
    'invoice_created' => 'Invoice was created.',
    'invoice_updated' => 'Invoice was updated.',
    'invoice_status_updated' => 'Invoice status was updated.',
    'invoice_deleted' => 'Invoice was deleted.',
    'too_many_registrations' => 'Too many accounts were created from this network. Please try again in an hour.',
    'invoice_number_taken' => 'An invoice with this number already exists. Please try again.',
    'invoice_number_exists' => 'Invoice number already exists.',
    'invoice_vat_rate_missing' => 'The item ":item" has no VAT rate and the profile has no default one. Enter the rate.',
    'app_disconnected' => 'The app was disconnected.',
    'duplicate_invoice_number' => 'Invoice number [:number] is already in use.',

    'recipient_created' => 'Client was created.',
    'recipient_updated' => 'Client was updated.',
    'recipient_deleted' => 'Client was deleted.',
    'recipient_not_owned' => 'The selected client does not belong to your account.',

    'automatization_created' => 'Helper was added.',
    'automatization_updated' => 'Helper was updated.',
    'automatization_deleted' => 'Helper was deleted.',
    'automatization_reminder_exists' => 'You already have a Due Date Guard. Turn it on or off in the list.',
    'automatization_report_exists' => 'You already have a Reporter. Turn it on or off in the list.',
    'automatization_already_processed' => 'The helper has already done its job.',
    'automatization_missing_user' => 'The helper has no assigned user.',
    'automatization_missing_recipient' => 'The helper has no assigned client.',
    'automatization_missing_user_or_recipient' => 'The helper\'s user or client could not be found.',
];
