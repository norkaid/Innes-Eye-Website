<?php

return [

    /*
    | Feature flags. Customer accounts are a proposed feature that still needs
    | business confirmation; switch off with FEATURE_CUSTOMER_ACCOUNTS=false.
    */
    'features' => [
        'customer_accounts' => (bool) env('FEATURE_CUSTOMER_ACCOUNTS', true),
        // Online shop for products marked "sell online". Also needs Paystack keys.
        'shop' => (bool) env('FEATURE_SHOP', true),
        // Online payment of a service's booking fee. Also needs Paystack keys.
        'appointment_payments' => (bool) env('FEATURE_APPOINTMENT_PAYMENTS', true),
    ],

    /*
    | Show a site-wide banner reminding reviewers that the content is demo data.
    | Turn off only once all demo content has been replaced with verified content.
    */
    'demo_notice' => (bool) env('SHOW_DEMO_NOTICE', true),

    /*
    | Optional first super-admin credentials, used by `php bin/innes create-admin --from-env`.
    | Never commit real values. Remove them from the server .env after first use.
    */
    'initial_admin' => [
        'email' => env('INITIAL_ADMIN_EMAIL'),
        'password' => env('INITIAL_ADMIN_PASSWORD'),
        'first_name' => env('INITIAL_ADMIN_FIRST_NAME', 'System'),
        'last_name' => env('INITIAL_ADMIN_LAST_NAME', 'Administrator'),
    ],

    'uploads' => [
        // Largest file accepted (phone photos are often 3–8 MB). Photos are then shrunk
        // to max_dimension pixels on their longest side before being stored.
        'max_kb' => (int) env('UPLOAD_MAX_KB', 10240),
        'max_dimension' => (int) env('UPLOAD_MAX_DIMENSION', 2000),
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    /*
    | Media library folders (Admin → Media library). Files are stored in
    | storage/app/public/media/<folder>/ and served from /storage/media/<folder>/.
    */
    'media_folders' => [
        'logo' => 'Logo & branding',
        'products' => 'Glasses & products',
        'services' => 'Services',
        'branches' => 'Branches & premises',
        'team' => 'Team & practitioners',
        'articles' => 'Articles',
        'general' => 'General',
    ],

    /*
    | Permission catalogue. Each permission is checked through a Gate of the same name.
    */
    'permissions' => [
        'dashboard.view' => 'View the admin dashboard',
        'appointments.view' => 'View appointment requests',
        'appointments.manage' => 'Confirm, reschedule, decline and cancel appointments',
        'customers.view' => 'View customer contact details',
        'customers.manage' => 'Edit and deactivate customer accounts',
        'enquiries.view' => 'View enquiries',
        'enquiries.manage' => 'Update, assign and annotate enquiries',
        'services.manage' => 'Manage services',
        'products.manage' => 'Manage products and categories',
        'branches.manage' => 'Manage branches and opening hours',
        'articles.manage' => 'Manage health articles',
        'team.manage' => 'Manage team profiles on the About page',
        'staff.manage' => 'Manage staff accounts and roles',
        'settings.general' => 'Manage public business details',
        'settings.system' => 'Manage appointment rules and notification settings',
        'reports.view' => 'View reports',
        'reports.export' => 'Export report summaries',
        'audit.view' => 'View the administrative activity log',
        'media.manage' => 'Upload, edit and delete media library images',
        'database.view' => 'Browse database tables (read-only, sensitive columns hidden)',
        'content.transfer' => 'Export website content to a file and import it on another copy of the site',
        'orders.view' => 'View shop orders',
        'orders.manage' => 'Update shop orders (prepare, hand over, cancel, record refunds)',
        'payments.view' => 'View online payments',
    ],

    /*
    | Roles and the permissions each grants. Super Admin implicitly has every permission.
    | Rank prevents staff from assigning roles more privileged than their own.
    */
    'roles' => [
        'super-admin' => [
            'name' => 'Super Admin',
            'rank' => 100,
            'description' => 'Full system configuration, staff management and all modules.',
            'permissions' => ['*'],
        ],
        'administrator' => [
            'name' => 'Administrator',
            'rank' => 80,
            'description' => 'Day-to-day business content, appointments, enquiries, products, services and branches.',
            'permissions' => [
                'dashboard.view', 'appointments.view', 'appointments.manage', 'customers.view', 'customers.manage',
                'enquiries.view', 'enquiries.manage', 'services.manage', 'products.manage', 'branches.manage',
                'articles.manage', 'settings.general', 'reports.view', 'reports.export', 'audit.view',
                'media.manage', 'team.manage', 'orders.view', 'orders.manage', 'payments.view',
            ],
        ],
        'receptionist' => [
            'name' => 'Receptionist',
            'rank' => 40,
            'description' => 'Appointment requests and customer enquiries, with the customer details needed for those tasks.',
            'permissions' => [
                'dashboard.view', 'appointments.view', 'appointments.manage', 'customers.view',
                'enquiries.view', 'enquiries.manage', 'orders.view', 'orders.manage',
            ],
        ],
        'content-manager' => [
            'name' => 'Content Manager',
            'rank' => 40,
            'description' => 'Website content: services, products and articles. No access to private appointment information.',
            'permissions' => [
                'dashboard.view', 'services.manage', 'products.manage', 'articles.manage', 'media.manage', 'team.manage',
            ],
        ],
    ],

    /*
    | Defaults for business settings. Editable in Admin → Settings; these are only fallbacks.
    */
    'settings_defaults' => [
        'business_name' => 'Innes Eye & Visioncare Centre',
        'logo_path' => null,
        'hero_image_path' => null,
        'about_image_path' => null,
        'tagline' => 'Trusted eye care and stylish vision solutions',
        'contact_email' => null,
        'contact_phone' => null,
        'whatsapp' => null,
        'facebook_url' => null,
        'instagram_url' => null,
        'response_time_note' => null,
        'about_intro' => null,
        'mission' => null,
        'vision' => null,
        'values' => null,
        'booking_lead_time_hours' => 24,
        'booking_window_days' => 60,
        'slot_duration_minutes' => 30,
        'slot_capacity' => 1,
        'cancellation_cutoff_hours' => 24,
        'notify_customer_emails' => true,
        'notify_staff_email' => null,
        // Appointment payments: every request pays deposit_percent % of the consultation fee online
        // (a service can set its own fee). The balance is paid at the clinic.
        'consultation_fee' => 500,
        'deposit_percent' => 30,
        'notify_customer_sms' => true,
        'shop_pickup_enabled' => true,
        'shop_delivery_enabled' => false,
        'shop_delivery_fee' => 0,
        'shop_delivery_note' => null,
    ],
];
