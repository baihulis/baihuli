<?php
defined('ABSPATH') || exit;

function baihuli_fox_defaults() {
    return [
        'avatar' => '',
        'name' => '',
        'signature' => '',
        'verse' => '',
        'mode' => 'fixed',
        'quotes' => '',
        'seconds' => 8,
        'typing' => '1',
        'arrow_motion' => '1',
        'speed' => 85,
        'color' => '#ffffff',
        'shadow' => '1',
    ];
}

function baihuli_bundled_avatar($url) {
    return is_string($url) && str_ends_with((string)wp_parse_url($url,PHP_URL_PATH),'/baihuli/assets/custom/portrait.png');
}
function baihuli_fox_options() {
    $defaults=baihuli_fox_defaults();
    $options=wp_parse_args(get_option('baihuli_fox_profile', []),$defaults);
    if(baihuli_bundled_avatar($options['avatar'])) $options['avatar']=$defaults['avatar'];
    return $options;
}

function baihuli_fox_clean($input) {
    $clean = baihuli_fox_options();
    foreach ($clean as $key => $old) {
        if (!isset($input[$key]) || !is_scalar($input[$key])) continue;
        $value = (string) $input[$key];
        switch ($key) {
            case 'avatar':
                $clean[$key] = esc_url_raw($value, ['http','https']);
                break;
            case 'name':
            case 'signature':
                $clean[$key] = sanitize_text_field($value);
                break;
            case 'verse':
            case 'quotes':
                $clean[$key] = sanitize_textarea_field(str_replace(["\r\n","\r"], "\n", $value));
                break;
            case 'mode':
                if (in_array($value, ['fixed','random','rotate'], true)) $clean[$key] = $value;
                break;
            case 'seconds':
                $clean[$key] = max(3, min(120, (int) $value));
                break;
            case 'color':
                if (preg_match('/^#[0-9a-f]{6}$/iD', $value)) $clean[$key] = $value;
                break;
            case 'speed':
                $clean[$key] = max(20, min(300, (int) $value));
                break;
            case 'arrow_motion':
            case 'typing':
            case 'shadow':
                $clean[$key] = $value === '1' ? '1' : '0';
        }
    }
    return $clean;
}
