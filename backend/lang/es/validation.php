<?php

/*
| Spanish messages for the validation rules used by the API.
| The SPA shows them next to each field, so they must read naturally.
*/

return [
    'array' => 'El campo :attribute debe ser una lista.',
    'distinct' => 'El campo :attribute tiene un valor duplicado.',
    'email' => 'El campo :attribute debe ser un correo válido.',
    'exists' => 'El :attribute seleccionado no existe.',
    'in' => 'El :attribute seleccionado no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'present' => 'El campo :attribute debe estar presente.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'Ya existe un registro con ese :attribute.',

    'max' => [
        'array' => 'El campo :attribute no debe tener más de :max elementos.',
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],

    'min' => [
        'array' => 'El campo :attribute debe tener al menos :min elemento(s).',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],

    'custom' => [
        'name' => [
            'regex' => 'El nombre solo puede tener minúsculas, números, guiones y guiones bajos.',
        ],
    ],

    'attributes' => [
        'name' => 'nombre',
        'email' => 'correo',
        'password' => 'contraseña',
        'roles' => 'roles',
        'roles.*' => 'rol',
        'permissions' => 'permisos',
        'permissions.*' => 'permiso',
        'search' => 'búsqueda',
        'status' => 'estado',
        'role' => 'rol',
        'per_page' => 'elementos por página',
        'competition' => 'competición',
        'team' => 'equipo',
        'position' => 'posición',
    ],
];
