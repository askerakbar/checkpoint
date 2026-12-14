<?php

return [
    'title' => 'Checkpoint',
    'group' => 'Settings',
    'back' => 'Back',
    'settings' => [
        'checkpoint' => [
            'title' => 'Checkpoint',
            'description' => 'Manage your checkpoint settings',
            'form' => [
                'seconds' => 'Seconds',
                'lockouts' => 'Lockouts',
                'attempts' => 'Attempts',
                'max_attempts' => [
                    'label' => 'Max Attempts',
                    'helper_text' => 'Failed sign-ins from an IP address in this panel before a lockout starts',
                ],
                'lockout_duration' => [
                    'label' => 'Lockout Duration',
                    'helper_text' => 'The failure window and the duration of a new lockout, in seconds',
                ],
                'notify_on_lockout' => [
                    'label' => 'Notify Admin on Lockout',
                ],
                'admin_notification_email' => [
                    'label' => 'Admin Notification Email',
                    'helper_text' => 'The email address to send lockout notifications to',
                ],
                'notify_after_lockouts' => [
                    'label' => 'Notify Admin after',
                    'helper_text' => 'New lockouts in this panel before an admin receives an email',
                ],
                'notification_time_frame' => [
                    'label' => 'Notification Time Frame',
                    'helper_text' => 'Specify the time frame (in seconds) during which the lockout notification will be sent to the admin. No additional notifications will be sent for subsequent lockouts until this time frame has passed',
                ],
            ],
        ],
        'mail' => [
            'subject' => 'Checkpoint Login Lockout Alert',
            'greeting' => 'Hello!',
            'line_1' => 'Checkpoint sent this alert automatically.',
            'line_2' => 'Multiple failed login attempts have been detected from an IP address.',
            'email' => 'Email',
            'ip_address' => 'IP Address',
            'user_agent' => 'User Agent',
            'last_attempted_email' => 'Last Attempted Email',
        ],
    ],
];
