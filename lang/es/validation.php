<?php

declare(strict_types=1);

return [
    'accepted' => 'Debes aceptar el campo :attribute.',
    'after_or_equal' => 'La fecha de :attribute debe ser igual o posterior a :date.',
    'between' => [
        'numeric' => 'El valor de :attribute debe estar entre :min y :max.',
        'string' => 'El campo :attribute debe tener entre :min y :max caracteres.',
    ],
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña actual no es correcta.',
    'date' => 'Ingresa una fecha válida en :attribute.',
    'decimal' => 'El campo :attribute admite máximo :decimal decimales.',
    'different' => 'El campo :attribute y :other deben ser diferentes.',
    'email' => 'Ingresa un correo electrónico válido.',
    'exists' => 'La opción seleccionada en :attribute no es válida.',
    'file' => 'Debes seleccionar un archivo válido.',
    'gt' => [
        'numeric' => 'El valor de :attribute debe ser mayor que :value.',
    ],
    'image' => 'El archivo debe ser una imagen válida.',
    'in' => 'La opción seleccionada en :attribute no es válida.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'file' => 'El archivo no puede pesar más de :max kilobytes.',
        'numeric' => 'El valor de :attribute no puede ser mayor a :max.',
        'string' => 'El campo :attribute no puede superar los :max caracteres.',
    ],
    'mimes' => 'El archivo debe ser de tipo: :values.',
    'min' => [
        'numeric' => 'El valor de :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => 'El campo :attribute debe ser un número.',
    'password' => [
        'letters' => 'La contraseña debe incluir al menos una letra.',
        'mixed' => 'La contraseña debe incluir mayúsculas y minúsculas.',
        'numbers' => 'La contraseña debe incluir al menos un número.',
        'symbols' => 'La contraseña debe incluir al menos un símbolo.',
        'uncompromised' => 'Esta contraseña no es segura. Por favor elige otra.',
    ],
    'required' => 'El campo :attribute es obligatorio.',
    'required_if' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto válido.',
    'unique' => 'Este valor de :attribute ya se encuentra registrado.',

    'attributes' => [
        'admin_name' => 'nombre',
        'admin_email' => 'correo electrónico',
        'admin_password' => 'contraseña',
        'data_directory' => 'carpeta de datos',
        'password' => 'contraseña',
        'email' => 'correo electrónico',
        'name' => 'nombre',
    ],
];
