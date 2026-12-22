<?php

/*
 * Turkish validation messages.
 * Any rule missing here automatically falls back to the English file (lang/en/validation.php).
 * :attribute is replaced by the field name from the 'attributes' list at the bottom.
 */
return [
    'accepted' => ':attribute kabul edilmelidir.',
    'alpha_dash' => ':attribute yalnızca harf, rakam ve tire içerebilir.',
    'array' => ':attribute bir liste olmalıdır.',
    'boolean' => ':attribute doğru ya da yanlış olmalıdır.',
    'confirmed' => ':attribute doğrulaması eşleşmiyor.',
    'current_password' => 'Şifre yanlış.',
    'date' => ':attribute geçerli bir tarih olmalıdır.',
    'after_or_equal' => ':attribute, :date tarihinden sonra veya aynı gün olmalıdır.',
    'before_or_equal' => ':attribute, :date tarihinden önce veya aynı gün olmalıdır.',
    'different' => ':attribute ile :other farklı olmalıdır.',
    'email' => ':attribute geçerli bir e-posta adresi olmalıdır.',
    'exists' => 'Seçilen :attribute bulunamadı.',
    'image' => ':attribute bir resim olmalıdır.',
    'in' => 'Seçilen :attribute geçersiz.',
    'integer' => ':attribute bir tam sayı olmalıdır.',
    'lowercase' => ':attribute küçük harflerle yazılmalıdır.',
    'max' => [
        'array' => ':attribute en fazla :max öğe içerebilir.',
        'file' => ':attribute en fazla :max kilobayt olabilir.',
        'numeric' => ':attribute en fazla :max olabilir.',
        'string' => ':attribute en fazla :max karakter olabilir.',
    ],
    'min' => [
        'array' => ':attribute en az :min öğe içermelidir.',
        'file' => ':attribute en az :min kilobayt olmalıdır.',
        'numeric' => ':attribute en az :min olmalıdır.',
        'string' => ':attribute en az :min karakter olmalıdır.',
    ],
    'numeric' => ':attribute bir sayı olmalıdır.',
    'password' => [
        'letters' => ':attribute en az bir harf içermelidir.',
        'mixed' => ':attribute en az bir büyük ve bir küçük harf içermelidir.',
        'numbers' => ':attribute en az bir rakam içermelidir.',
        'symbols' => ':attribute en az bir sembol içermelidir.',
        'uncompromised' => 'Bu :attribute bir veri sızıntısında görülmüş. Lütfen farklı bir :attribute seçin.',
    ],
    'required' => ':attribute alanı zorunludur.',
    'same' => ':attribute ile :other aynı olmalıdır.',
    'string' => ':attribute bir metin olmalıdır.',
    'unique' => 'Bu :attribute zaten kullanılıyor.',
    'url' => ':attribute geçerli bir bağlantı olmalıdır.',

    'custom' => [],

    // Field names as the user sees them.
    'attributes' => [
        'name' => 'Ad',
        'email' => 'E-posta',
        'password' => 'Şifre',
        'password_confirmation' => 'Şifre doğrulaması',
    ],
];
