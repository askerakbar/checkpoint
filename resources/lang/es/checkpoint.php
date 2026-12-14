<?php

return [
    'title' => 'Punto de control',
    'group' => 'Configuración',
    'back' => 'Regresar',
    'settings' => [
        'checkpoint' => [
            'title' => 'Punto de control',
            'description' => 'Administra la configuración de tu punto de control',
            'form' => [
                'seconds' => 'Segundos',
                'lockouts' => 'Bloqueos',
                'attempts' => 'Intentos',
                'max_attempts' => [
                    'label' => 'Intentos máximos',
                    'helper_text' => 'Intentos fallidos desde una dirección IP en este panel antes de iniciar un bloqueo',
                ],
                'lockout_duration' => [
                    'label' => 'Duración del bloqueo',
                    'helper_text' => 'Ventana de intentos fallidos y duración de un bloqueo nuevo, en segundos',
                ],
                'notify_on_lockout' => [
                    'label' => 'Notificar al administrador en caso de bloqueo',
                ],
            ],
        ],
    ],
];
