<?php
/**
 * Plugin Name:       Servitechnology WhatsApp Button
 * Plugin URI:        https://servitechnology.cl
 * Description:       Botón flotante de WhatsApp premium con detección inteligente de colisiones. Se reposiciona automáticamente si detecta otros botones flotantes en la misma zona.
 * Version:           1.1.0
 * Author:            Christopher Rivera - Servitechnology
 * Author URI:        https://servitechnology.cl
 * License:           GPL v2 or later
 * Text Domain:       servitechnology-whatsapp
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'SERVITECH_WAB_PATH', plugin_dir_path( __FILE__ ) );
define( 'SERVITECH_WAB_URL', plugin_dir_url( __FILE__ ) );
define( 'SERVITECH_WAB_VERSION', '1.1.0' );

// ============================================================

// Load Textdomain and Custom Translations
add_action( 'plugins_loaded', 'servitech_wab_load_textdomain' );
function servitech_wab_load_textdomain() {
    load_plugin_textdomain( 'servitechnology-whatsapp', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
}

add_filter( 'gettext', 'servitech_wab_custom_translations', 10, 3 );
function servitech_wab_custom_translations( $translated_text, $text, $domain ) {
    if ( $domain !== 'servitechnology-whatsapp' ) {
        return $translated_text;
    }

    static $resolved_lang = null;
    if ( $resolved_lang === null ) {
        $lang = get_option( 'servitech_wab_language', 'auto' );
        if ( $lang === 'auto' ) {
            $locale = get_locale();
            $resolved_lang = ( strpos( $locale, 'es_' ) === 0 ) ? 'es' : 'en';
        } else {
            $resolved_lang = $lang;
        }
    }

    if ( $resolved_lang === 'es' ) {
        static $translations = null;
        if ( $translations === null ) {
            $dict_path = plugin_dir_path( __FILE__ ) . 'languages/translations.php';
            if ( file_exists( $dict_path ) ) {
                $dict = include $dict_path;
                $translations = isset( $dict['es'] ) ? $dict['es'] : array();
            } else {
                $translations = array();
            }
        }
        if ( isset( $translations[ $text ] ) ) {
            return $translations[ $text ];
        }
    }

    return $translated_text;
}

// 1. MENÚ INDEPENDIENTE + REGISTRO DE SETTINGS (wp_options)
// ============================================================
add_action( 'admin_menu', 'servitech_wab_register_menu' );
function servitech_wab_register_menu() {
    add_menu_page(
        'WhatsApp Button — Servitechnology',   // page_title
        'Servitech WhatsApp',                   // menu_title
        'manage_options',                       // capability
        'servitech-whatsapp-settings',          // menu_slug
        'servitech_wab_render_admin_page',      // callback
        'dashicons-whatsapp',                   // icon (custom SVG below)
        82                                      // position (justo después de Facturación)
    );
}

// Icono SVG personalizado para el menú
add_action( 'admin_head', 'servitech_wab_admin_icon_css' );
function servitech_wab_admin_icon_css() {
    echo '<style>
        #adminmenu .toplevel_page_servitech-whatsapp-settings .wp-menu-image::before {
            content: "\f457";
        }
    </style>';
}

add_action( 'admin_init', 'servitech_wab_register_settings' );
function servitech_wab_register_settings() {
    // Generales
    register_setting( 'servitech_wab_group', 'servitech_wab_enabled', 'servitech_wab_sanitize_checkbox' );
    register_setting( 'servitech_wab_group', 'servitech_wab_phone', 'servitech_wab_sanitize_phone' );
    register_setting( 'servitech_wab_group', 'servitech_wab_message', 'sanitize_textarea_field' );
    register_setting( 'servitech_wab_group', 'servitech_wab_language', 'servitech_wab_sanitize_language' );
    // Tooltip
    register_setting( 'servitech_wab_group', 'servitech_wab_tooltip', 'sanitize_text_field' );
    register_setting( 'servitech_wab_group', 'servitech_wab_show_tooltip', 'servitech_wab_sanitize_checkbox' );
    // Apariencia
    register_setting( 'servitech_wab_group', 'servitech_wab_position', 'servitech_wab_sanitize_position' );
    register_setting( 'servitech_wab_group', 'servitech_wab_color', 'servitech_wab_sanitize_color' );
    register_setting( 'servitech_wab_group', 'servitech_wab_size', 'servitech_wab_sanitize_size' );
    register_setting( 'servitech_wab_group', 'servitech_wab_hide_mobile', 'servitech_wab_sanitize_checkbox' );
    // Horario
    register_setting( 'servitech_wab_group', 'servitech_wab_schedule_enabled', 'servitech_wab_sanitize_checkbox' );
    register_setting( 'servitech_wab_group', 'servitech_wab_schedule_start', 'servitech_wab_sanitize_time' );
    register_setting( 'servitech_wab_group', 'servitech_wab_schedule_end', 'servitech_wab_sanitize_time' );
}

function servitech_wab_sanitize_checkbox( $value ) {
    return ( 'yes' === $value ) ? 'yes' : 'no';
}

function servitech_wab_sanitize_phone( $value ) {
    return preg_replace( '/\D+/', '', (string) $value );
}

function servitech_wab_sanitize_language( $value ) {
    return in_array( $value, array( 'auto', 'es', 'en' ), true ) ? $value : 'auto';
}

function servitech_wab_sanitize_position( $value ) {
    return in_array( $value, array( 'bottom-right', 'bottom-left' ), true ) ? $value : 'bottom-right';
}

function servitech_wab_sanitize_color( $value ) {
    $hex = sanitize_hex_color( $value );
    return $hex ? $hex : '#25D366';
}

function servitech_wab_sanitize_size( $value ) {
    $size = absint( $value );
    if ( $size < 40 || $size > 80 ) {
        return 60;
    }
    return $size;
}

function servitech_wab_sanitize_time( $value ) {
    $val = sanitize_text_field( $value );
    return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $val ) ? $val : '09:00';
}


// ============================================================
// 2. PÁGINA DE ADMINISTRACIÓN — DISEÑO DARK PREMIUM
// ============================================================
function servitech_wab_render_admin_page() {
    // Leer valores de wp_options con defaults
    $enabled          = get_option( 'servitech_wab_enabled', 'yes' );
    $phone            = get_option( 'servitech_wab_phone', '' );
    $language         = get_option( 'servitech_wab_language', 'auto' );
    $message          = get_option( 'servitech_wab_message', __( 'Hello! I would like to get more information.', 'servitechnology-whatsapp' ) );
    $tooltip          = get_option( 'servitech_wab_tooltip', __( 'Need help? Message us!', 'servitechnology-whatsapp' ) );
    $show_tooltip     = get_option( 'servitech_wab_show_tooltip', 'yes' );
    $position         = get_option( 'servitech_wab_position', 'bottom-right' );
    $color            = get_option( 'servitech_wab_color', '#25D366' );
    $size             = get_option( 'servitech_wab_size', '60' );
    $hide_mobile      = get_option( 'servitech_wab_hide_mobile', 'no' );
    $schedule_enabled = get_option( 'servitech_wab_schedule_enabled', 'no' );
    $schedule_start   = get_option( 'servitech_wab_schedule_start', '09:00' );
    $schedule_end     = get_option( 'servitech_wab_schedule_end', '18:00' );
    ?>
    <div class="wrap servitech-wab-wrap">
        <h1 class="wp-heading-inline">Servitech WhatsApp Button</h1>
        <hr class="wp-header-end">

        <!-- Menú de Pestañas -->
        <h2 class="nav-tab-wrapper" style="margin-top: 15px; margin-bottom: 20px;">
            <a href="#tab-settings" class="nav-tab nav-tab-active" onclick="switchWabTab(event, 'tab-settings')">⚙️ <?php esc_html_e( 'Settings', 'servitechnology-whatsapp' ); ?></a>
            <a href="#tab-diagnostics" class="nav-tab" onclick="switchWabTab(event, 'tab-diagnostics')">🛡️ <?php esc_html_e( 'Diagnostics', 'servitechnology-whatsapp' ); ?></a>
            <a href="#tab-preview" class="nav-tab" onclick="switchWabTab(event, 'tab-preview')">👁️ <?php esc_html_e( 'Preview', 'servitechnology-whatsapp' ); ?></a>
        </h2>

        <!-- ============================================ -->
        <!-- TAB: CONFIGURACIÓN -->
        <!-- ============================================ -->
        <div id="tab-settings" class="servitech-wab-tab-content" style="display: block;">
            <form method="post" action="options.php">
                <?php settings_fields( 'servitech_wab_group' ); ?>

                <div class="servitech-wab-layout">
                    <!-- COLUMNA PRINCIPAL -->
                    <div class="servitech-wab-main">

                        <!-- Card: General -->
                        <div class="servitech-wab-card">
                            <h2>📱 <?php esc_html_e( 'General Settings', 'servitechnology-whatsapp' ); ?></h2>
                            <p class="servitech-wab-subtitle"><?php esc_html_e( 'Main connection data for WhatsApp.', 'servitechnology-whatsapp' ); ?></p>

                            <table class="servitech-wab-table">
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Button Status', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <label class="servitech-wab-switch">
                                            <input type="hidden" name="servitech_wab_enabled" value="no">
                                            <input type="checkbox" name="servitech_wab_enabled" value="yes" <?php checked( $enabled, 'yes' ); ?>>
                                            <span class="servitech-wab-slider"></span>
                                            <span class="servitech-wab-switch-label"><?php echo ($enabled === 'yes') ? __( '🟢 Active', 'servitechnology-whatsapp' ) : __( '🔴 Inactive', 'servitechnology-whatsapp' ); ?></span>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'WhatsApp Number', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <input type="text" name="servitech_wab_phone" value="<?php echo esc_attr( $phone ); ?>" 
                                               class="servitech-wab-input" placeholder="56912345678"
                                               style="max-width:320px;">
                                        <p class="servitech-wab-hint"><?php esc_html_e( 'Country code + number. No +, spaces or dashes.', 'servitechnology-whatsapp' ); ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Default Message', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <textarea name="servitech_wab_message" class="servitech-wab-input" rows="3" style="max-width:480px;"><?php echo esc_textarea( $message ); ?></textarea>
                                        <p class="servitech-wab-hint"><?php esc_html_e( 'It will be pre-loaded when opening the conversation.', 'servitechnology-whatsapp' ); ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Plugin Language', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <select name="servitech_wab_language" class="servitech-wab-input" style="max-width:200px;">
                                            <option value="auto" <?php selected($language, 'auto'); ?>><?php esc_html_e('Auto (Site Default)', 'servitechnology-whatsapp'); ?></option>
                                            <option value="es" <?php selected($language, 'es'); ?>>Español</option>
                                            <option value="en" <?php selected($language, 'en'); ?>>English</option>
                                        </select>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Card: Tooltip -->
                        <div class="servitech-wab-card">
                            <h2>💬 <?php esc_html_e( 'Tooltip Bubble', 'servitechnology-whatsapp' ); ?></h2>
                            <p class="servitech-wab-subtitle"><?php esc_html_e( 'Floating message next to the button.', 'servitechnology-whatsapp' ); ?></p>

                            <table class="servitech-wab-table">
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Show Tooltip', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <label class="servitech-wab-switch">
                                            <input type="hidden" name="servitech_wab_show_tooltip" value="no">
                                            <input type="checkbox" name="servitech_wab_show_tooltip" value="yes" <?php checked( $show_tooltip, 'yes' ); ?>>
                                            <span class="servitech-wab-slider"></span>
                                            <span class="servitech-wab-switch-label"><?php echo ($show_tooltip === 'yes') ? __( 'Visible', 'servitechnology-whatsapp' ) : __( 'Hidden', 'servitechnology-whatsapp' ); ?></span>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Tooltip Text', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <input type="text" name="servitech_wab_tooltip" value="<?php echo esc_attr( $tooltip ); ?>" 
                                               class="servitech-wab-input" style="max-width:400px;">
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Card: Horario -->
                        <div class="servitech-wab-card">
                            <h2>🕐 <?php esc_html_e( 'Business Hours', 'servitechnology-whatsapp' ); ?></h2>
                            <p class="servitech-wab-subtitle"><?php esc_html_e( 'If enabled, the button will only be visible during the configured hours.', 'servitechnology-whatsapp' ); ?></p>

                            <table class="servitech-wab-table">
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Enable Schedule', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <label class="servitech-wab-switch">
                                            <input type="hidden" name="servitech_wab_schedule_enabled" value="no">
                                            <input type="checkbox" name="servitech_wab_schedule_enabled" value="yes" <?php checked( $schedule_enabled, 'yes' ); ?>>
                                            <span class="servitech-wab-slider"></span>
                                            <span class="servitech-wab-switch-label"><?php echo ($schedule_enabled === 'yes') ? __( 'Active', 'servitechnology-whatsapp' ) : __( '24/7', 'servitechnology-whatsapp' ); ?></span>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Start Time', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <input type="time" name="servitech_wab_schedule_start" value="<?php echo esc_attr( $schedule_start ); ?>" 
                                               class="servitech-wab-input" style="max-width:160px;">
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'End Time', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <input type="time" name="servitech_wab_schedule_end" value="<?php echo esc_attr( $schedule_end ); ?>" 
                                               class="servitech-wab-input" style="max-width:160px;">
                                    </td>
                                </tr>
                            </table>
                        </div>

                    </div>

                    <!-- SIDEBAR -->
                    <div class="servitech-wab-sidebar">

                        <!-- Card: Apariencia -->
                        <div class="servitech-wab-card">
                            <h2>🎨 <?php esc_html_e( 'Appearance', 'servitechnology-whatsapp' ); ?></h2>

                            <table class="servitech-wab-table">
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Position', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <select name="servitech_wab_position" class="servitech-wab-input">
                                            <option value="bottom-right" <?php selected( $position, 'bottom-right' ); ?>>↘ <?php esc_html_e( 'Bottom Right', 'servitechnology-whatsapp' ); ?></option>
                                            <option value="bottom-left" <?php selected( $position, 'bottom-left' ); ?>>↙ <?php esc_html_e( 'Bottom Left', 'servitechnology-whatsapp' ); ?></option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Color', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <input type="color" name="servitech_wab_color" value="<?php echo esc_attr( $color ); ?>" 
                                                   style="width:48px; height:36px; border:2px solid #cbd5e1; border-radius:8px; cursor:pointer; background:#fff; padding:2px;">
                                            <code style="color:#94a3b8; font-size:13px;"><?php echo esc_html( $color ); ?></code>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Size (px)', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <input type="number" name="servitech_wab_size" value="<?php echo esc_attr( $size ); ?>" 
                                               class="servitech-wab-input" min="40" max="80" step="2" style="max-width:100px;">
                                    </td>
                                </tr>
                                <tr>
                                    <td class="servitech-wab-label"><?php esc_html_e( 'Hide on Mobile', 'servitechnology-whatsapp' ); ?></td>
                                    <td>
                                        <label class="servitech-wab-switch">
                                            <input type="hidden" name="servitech_wab_hide_mobile" value="no">
                                            <input type="checkbox" name="servitech_wab_hide_mobile" value="yes" <?php checked( $hide_mobile, 'yes' ); ?>>
                                            <span class="servitech-wab-slider"></span>
                                        </label>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Card: Guardar -->
                        <div class="servitech-wab-card" style="text-align:center;">
                            <?php submit_button( '💾 ' . __( 'Save Changes', 'servitechnology-whatsapp' ), 'primary', 'submit', false, array('class' => 'servitech-wab-save-btn') ); ?>
                        </div>

                        <!-- Tarjeta del Creador -->
                        <div class="servitech-wab-card servitech-wab-dev-card">
                            <h2><?php esc_html_e( 'Technical Support', 'servitechnology-whatsapp' ); ?></h2>
                            <div class="servitech-wab-dev-info">
                                <div class="servitech-wab-dev-avatar">CR</div>
                                <div>
                                    <span class="servitech-wab-dev-name">Christopher Rivera</span><br>
                                    <span class="servitech-wab-dev-role"><?php esc_html_e( 'Lead Developer', 'servitechnology-whatsapp' ); ?></span>
                                </div>
                            </div>
                            <p style="font-size: 12px; color: #94a3b8; line-height: 1.4; margin-bottom: 15px;">
                                <?php esc_html_e( 'Direct WhatsApp communication plugin, with intelligent collision detection and automatic repositioning of floating buttons.', 'servitechnology-whatsapp' ); ?>
                            </p>
                            <hr class="servitech-wab-dev-divider">
                            <div class="servitech-wab-dev-links">
                                <a href="https://www.servitechnology.cl/" target="_blank" rel="noopener noreferrer" class="servitech-wab-dev-link-btn servitech-wab-portfolio-btn">
                                    <span class="dashicons dashicons-admin-links"></span> <?php esc_html_e( 'My Portfolio', 'servitechnology-whatsapp' ); ?>
                                </a>
                                <a href="https://www.linkedin.com/in/christopher-rivera-a07107260/" target="_blank" rel="noopener noreferrer" class="servitech-wab-dev-link-btn servitech-wab-linkedin-btn">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg> <?php esc_html_e( 'LinkedIn Profile', 'servitechnology-whatsapp' ); ?>
                                </a>
                                <a href="https://github.com/ChristopherRivera" target="_blank" rel="noopener noreferrer" class="servitech-wab-dev-link-btn servitech-wab-github-btn">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.332-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/></svg> <?php esc_html_e( 'GitHub Profile', 'servitechnology-whatsapp' ); ?>
                                </a>
                                <a href="mailto:cris.orwen@gmail.com" class="servitech-wab-dev-link-btn servitech-wab-email-btn">
                                    <span class="dashicons dashicons-email"></span> <?php esc_html_e( 'Contact Email', 'servitechnology-whatsapp' ); ?>
                                </a>
                            </div>
                            <p style="font-size: 10px; color: #475569; margin-top: 14px; margin-bottom: 0; text-align:center;">WhatsApp Button v<?php echo SERVITECH_WAB_VERSION; ?></p>
                        </div>

                    </div><!-- /sidebar -->
                </div><!-- /layout -->
            </form>
        </div>

        <!-- ============================================ -->
        <!-- TAB: DIAGNÓSTICO -->
        <!-- ============================================ -->
        <div id="tab-diagnostics" class="servitech-wab-tab-content" style="display: none;">
            <div class="servitech-wab-layout">
                <div class="servitech-wab-main">

                    <div class="servitech-wab-card">
                        <h2>📊 <?php esc_html_e( 'System Status', 'servitechnology-whatsapp' ); ?></h2>
                        <p class="servitech-wab-subtitle"><?php esc_html_e( 'Diagnostics of the current plugin configuration.', 'servitechnology-whatsapp' ); ?></p>

                        <div class="servitech-wab-diag-grid">
                            <!-- Plugin Activo -->
                            <div class="servitech-wab-diag-item">
                                <div class="servitech-wab-diag-icon <?php echo ($enabled === 'yes') ? 'success' : 'danger'; ?>">
                                    <?php echo ($enabled === 'yes') ? '✓' : '✕'; ?>
                                </div>
                                <div>
                                    <strong><?php esc_html_e( 'Plugin Active', 'servitechnology-whatsapp' ); ?></strong>
                                    <span><?php echo ($enabled === 'yes') ? 'Habilitado' : 'Deshabilitado'; ?></span>
                                </div>
                            </div>

                            <!-- Número Configurado -->
                            <div class="servitech-wab-diag-item">
                                <div class="servitech-wab-diag-icon <?php echo !empty($phone) ? 'success' : 'danger'; ?>">
                                    <?php echo !empty($phone) ? '✓' : '!'; ?>
                                </div>
                                <div>
                                    <strong><?php esc_html_e( 'WhatsApp Number', 'servitechnology-whatsapp' ); ?></strong>
                                    <span><?php echo !empty($phone) ? '+' . esc_html($phone) : __( 'Not configured', 'servitechnology-whatsapp' ); ?></span>
                                </div>
                            </div>

                            <!-- Formato Válido -->
                            <?php 
                            $valid_phone = preg_match('/^\d{8,15}$/', $phone); 
                            ?>
                            <div class="servitech-wab-diag-item">
                                <div class="servitech-wab-diag-icon <?php echo $valid_phone ? 'success' : 'warning'; ?>">
                                    <?php echo $valid_phone ? '✓' : '⚠'; ?>
                                </div>
                                <div>
                                    <strong><?php esc_html_e( 'Number Format', 'servitechnology-whatsapp' ); ?></strong>
                                    <span><?php echo $valid_phone ? __( 'Valid (8-15 digits)', 'servitechnology-whatsapp' ) : __( 'Check format', 'servitechnology-whatsapp' ); ?></span>
                                </div>
                            </div>

                            <!-- Posición -->
                            <div class="servitech-wab-diag-item">
                                <div class="servitech-wab-diag-icon neutral">ℹ</div>
                                <div>
                                    <strong><?php esc_html_e( 'Position', 'servitechnology-whatsapp' ); ?></strong>
                                    <span><?php echo ($position === 'bottom-left') ? '↙ ' . __( 'Bottom Left', 'servitechnology-whatsapp' ) : '↘ ' . __( 'Bottom Right', 'servitechnology-whatsapp' ); ?></span>
                                </div>
                            </div>

                            <!-- Tamaño -->
                            <div class="servitech-wab-diag-item">
                                <div class="servitech-wab-diag-icon neutral">ℹ</div>
                                <div>
                                    <strong><?php esc_html_e( 'Button Size', 'servitechnology-whatsapp' ); ?></strong>
                                    <span><?php echo esc_html($size); ?>px</span>
                                </div>
                            </div>

                            <!-- Horario -->
                            <div class="servitech-wab-diag-item">
                                <div class="servitech-wab-diag-icon <?php echo ($schedule_enabled === 'yes') ? 'success' : 'neutral'; ?>">
                                    <?php echo ($schedule_enabled === 'yes') ? '⏰' : '∞'; ?>
                                </div>
                                <div>
                                    <strong><?php esc_html_e( 'Schedule', 'servitechnology-whatsapp' ); ?></strong>
                                    <span><?php echo ($schedule_enabled === 'yes') ? esc_html($schedule_start) . ' — ' . esc_html($schedule_end) : __( 'Always visible (24/7)', 'servitechnology-whatsapp' ); ?></span>
                                </div>
                            </div>

                            <!-- Tooltip -->
                            <div class="servitech-wab-diag-item">
                                <div class="servitech-wab-diag-icon <?php echo ($show_tooltip === 'yes') ? 'success' : 'neutral'; ?>">
                                    💬
                                </div>
                                <div>
                                    <strong><?php esc_html_e( 'Tooltip', 'servitechnology-whatsapp' ); ?></strong>
                                    <span><?php echo ($show_tooltip === 'yes') ? __( 'Visible', 'servitechnology-whatsapp' ) : __( 'Hidden', 'servitechnology-whatsapp' ); ?></span>
                                </div>
                            </div>

                            <!-- Colisiones -->
                            <div class="servitech-wab-diag-item">
                                <div class="servitech-wab-diag-icon success">🛡️</div>
                                <div>
                                    <strong><?php esc_html_e( 'Collision Detection', 'servitechnology-whatsapp' ); ?></strong>
                                    <span><?php esc_html_e( 'Automatic (MutationObserver + Scan)', 'servitechnology-whatsapp' ); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card: Cómo Funciona -->
                    <div class="servitech-wab-card">
                        <h2>🛡️ <?php esc_html_e( 'Intelligent Collision Detection', 'servitechnology-whatsapp' ); ?></h2>
                        <p class="servitech-wab-subtitle" style="line-height:1.7;">
                            El plugin escanea automáticamente todos los elementos con <code style="color:#818cf8;">position: fixed</code> en la zona inferior de la página 
                            (como el botón de Dark Mode del tema, botones de cookies, chatbots de terceros, etc.) y reposiciona el botón de WhatsApp hacia arriba 
                            para evitar solapamiento visual.<br><br>
                            También monitoriza cambios en el DOM mediante <strong>MutationObserver</strong> para reaccionar a elementos inyectados dinámicamente por otros plugins o scripts.
                        </p>
                    </div>

                </div>
                <div class="servitech-wab-sidebar">
                    <!-- Anti-Colisión Info -->
                    <div class="servitech-wab-card servitech-wab-brand-card">
                        <div class="servitech-wab-brand-icon">🛡️</div>
                        <div>
                            <strong style="color:#e2e8f0; font-size:13px;">Anti-Colisión Engine</strong>
                            <p style="margin:2px 0 0; color:#64748b; font-size:11px;">Powered by DOM Inspector</p>
                        </div>
                    </div>

                    <!-- Tarjeta del Creador -->
                    <div class="servitech-wab-card servitech-wab-dev-card">
                        <h2><?php esc_html_e( 'Technical Support', 'servitechnology-whatsapp' ); ?></h2>
                        <div class="servitech-wab-dev-info">
                            <div class="servitech-wab-dev-avatar">CR</div>
                            <div>
                                <span class="servitech-wab-dev-name">Christopher Rivera</span><br>
                                <span class="servitech-wab-dev-role"><?php esc_html_e( 'Lead Developer', 'servitechnology-whatsapp' ); ?></span>
                            </div>
                        </div>
                        <p style="font-size: 12px; color: #94a3b8; line-height: 1.4; margin-bottom: 15px;">
                            <?php esc_html_e( 'Direct WhatsApp communication plugin, with intelligent collision detection and automatic repositioning of floating buttons.', 'servitechnology-whatsapp' ); ?>
                        </p>
                        <hr class="servitech-wab-dev-divider">
                        <div class="servitech-wab-dev-links">
                            <a href="https://www.servitechnology.cl/" target="_blank" rel="noopener noreferrer" class="servitech-wab-dev-link-btn servitech-wab-portfolio-btn">
                                <span class="dashicons dashicons-admin-links"></span> <?php esc_html_e( 'My Portfolio', 'servitechnology-whatsapp' ); ?>
                            </a>
                            <a href="https://www.linkedin.com/in/christopher-rivera-a07107260/" target="_blank" rel="noopener noreferrer" class="servitech-wab-dev-link-btn servitech-wab-linkedin-btn">
                                <span class="dashicons dashicons-networking"></span> <?php esc_html_e( 'LinkedIn Profile', 'servitechnology-whatsapp' ); ?>
                            </a>
                            <a href="https://github.com/ChristopherRivera" target="_blank" rel="noopener noreferrer" class="servitech-wab-dev-link-btn servitech-wab-github-btn">
                                <span class="dashicons dashicons-translation"></span> <?php esc_html_e( 'GitHub Profile', 'servitechnology-whatsapp' ); ?>
                            </a>
                            <a href="mailto:cris.orwen@gmail.com" class="servitech-wab-dev-link-btn servitech-wab-email-btn">
                                <span class="dashicons dashicons-email"></span> <?php esc_html_e( 'Contact Email', 'servitechnology-whatsapp' ); ?>
                            </a>
                        </div>
                        <p style="font-size: 10px; color: #475569; margin-top: 14px; margin-bottom: 0; text-align:center;">WhatsApp Button v<?php echo SERVITECH_WAB_VERSION; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- TAB: VISTA PREVIA -->
        <!-- ============================================ -->
        <div id="tab-preview" class="servitech-wab-tab-content" style="display: none;">
            <div class="servitech-wab-card" style="text-align:center; padding: 48px 24px;">
                <h2 style="margin-bottom:8px;">👁️ <?php esc_html_e( 'Button Preview', 'servitechnology-whatsapp' ); ?></h2>
                <p class="servitech-wab-subtitle" style="margin-bottom:30px;"><?php esc_html_e( 'This is how the button will look on your website (relative position, not fixed in this preview).', 'servitechnology-whatsapp' ); ?></p>

                <div style="display:inline-flex; flex-direction: column; align-items:<?php echo ($position === 'bottom-left') ? 'flex-start' : 'flex-end'; ?>; gap: 14px; position:relative;">
                    <!-- Preview Button -->
                    <div style="position:relative; display:inline-flex; align-items:center; gap: 14px; flex-direction: <?php echo ($position === 'bottom-left') ? 'row-reverse' : 'row'; ?>;">
                        <?php if ($show_tooltip === 'yes'): ?>
                            <div style="background:#fff; color:#3c434a; border: 1px solid #ccd0d4; font-size:13px; font-weight:600; padding:10px 16px; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.1); max-width:200px; white-space:normal; line-height:1.4;">
                                <?php echo esc_html($tooltip); ?>
                            </div>
                        <?php endif; ?>

                        <div style="
                            width:<?php echo intval($size); ?>px; 
                            height:<?php echo intval($size); ?>px; 
                            border-radius:50%; 
                            background:<?php echo esc_attr($color); ?>; 
                            display:flex; 
                            align-items:center; 
                            justify-content:center;
                            box-shadow: 0 4px 15px <?php echo esc_attr($color); ?>66, 0 2px 6px rgba(0,0,0,0.15);
                            cursor:pointer;
                            transition: transform 0.3s ease;
                            flex-shrink:0;
                        " onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                            <svg width="<?php echo round(intval($size)*0.55); ?>" height="<?php echo round(intval($size)*0.55); ?>" viewBox="0 0 32 32" fill="#fff" xmlns="http://www.w3.org/2000/svg">
                                <path d="M16.004 0h-.008C7.174 0 0 7.176 0 16c0 3.5 1.128 6.744 3.046 9.378L1.054 31.29l6.118-1.958A15.89 15.89 0 0016.004 32C24.826 32 32 24.822 32 16S24.826 0 16.004 0zm9.302 22.612c-.39 1.1-1.932 2.014-3.168 2.28-.846.18-1.95.324-5.67-1.218-4.762-1.972-7.826-6.802-8.064-7.116-.23-.314-1.932-2.572-1.932-4.904 0-2.332 1.222-3.476 1.656-3.952.39-.428 1.03-.624 1.642-.624.198 0 .376.01.536.018.434.02.652.046.938.724.358.85 1.228 2.998 1.336 3.216.11.218.218.512.072.806-.138.3-.262.434-.48.686-.218.252-.426.446-.644.718-.198.242-.42.502-.174.936.246.428 1.094 1.802 2.35 2.92 1.616 1.438 2.978 1.886 3.402 2.094.434.218.686.182.938-.11.258-.3 1.1-1.282 1.392-1.722.286-.434.578-.362.972-.218.398.144 2.526 1.192 2.96 1.408.434.218.722.324.832.506.108.182.108 1.058-.282 2.156z"/>
                            </svg>
                        </div>
                    </div>

                    <!-- Simulated collision element -->
                    <div style="display:flex; align-items:center; gap:10px; margin-top:10px; flex-direction: <?php echo ($position === 'bottom-left') ? 'row-reverse' : 'row'; ?>;">
                        <span style="color:#64748b; font-size:11px; font-style:italic;"><?php esc_html_e( '← Other floating buttons detected stack here', 'servitechnology-whatsapp' ); ?></span>
                        <div style="width:44px; height:44px; border-radius:50%; background:#f8fafc; border:2px dashed #cbd5e1; display:flex; align-items:center; justify-content:center; color:#64748b; font-size:18px; flex-shrink:0;">
                            🌙
                        </div>
                    </div>
                </div>

                <p style="color:#64748b; font-size:12px; margin-top:28px;">
                    💡 <?php esc_html_e( 'Changes will be visible on the frontend after saving.', 'servitechnology-whatsapp' ); ?>
                </p>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- ESTILOS PREMIUM DARK -->
        <!-- ============================================ -->
        <style>
            .servitech-wab-wrap {
                max-width: 1200px;
                margin-top: 20px;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            }

            /* Layout 2 columnas */
            .servitech-wab-layout {
                display: flex;
                flex-direction: column;
                gap: 20px;
                margin-top: 20px;
            }
            @media (min-width: 960px) {
                .servitech-wab-layout {
                    flex-direction: row;
                }
            }
            .servitech-wab-main { flex: 3; }
            .servitech-wab-sidebar { flex: 1; min-width: 300px; }

            /* Cards */
            .servitech-wab-card {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 12px;
                padding: 24px;
                margin-bottom: 20px;
                color: #3c434a;
                box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            }
            .servitech-wab-card h2 {
                color: #1e293b;
                margin: 0 0 4px 0;
                font-size: 16px;
                font-weight: 700;
                border: none;
                padding: 0;
            }
            .servitech-wab-subtitle {
                color: #64748b;
                font-size: 13px;
                margin: 0 0 18px 0;
            }

            /* Table / Form Fields */
            .servitech-wab-table {
                width: 100%;
                border-collapse: collapse;
            }
            .servitech-wab-table tr {
                border-bottom: 1px solid #e2e8f0;
            }
            .servitech-wab-table tr:last-child { border-bottom: none; }
            .servitech-wab-table td {
                padding: 14px 8px;
                vertical-align: middle;
            }
            .servitech-wab-label {
                font-weight: 600;
                color: #475569;
                font-size: 13px;
                white-space: nowrap;
                width: 180px;
            }
            .servitech-wab-input {
                background: #fff !important;
                border: 1px solid #cbd5e1 !important;
                color: #1e293b !important;
                border-radius: 8px !important;
                padding: 10px 14px !important;
                font-size: 14px !important;
                width: 100%;
                transition: border-color 0.2s ease, box-shadow 0.2s ease;
            }
            .servitech-wab-input:focus {
                border-color: #6366f1 !important;
                box-shadow: 0 0 0 3px rgba(99,102,241,0.15) !important;
                outline: none !important;
            }
            .servitech-wab-hint {
                color: #64748b;
                font-size: 11px;
                margin: 6px 0 0 0;
            }

            /* Toggle Switch */
            .servitech-wab-switch {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                cursor: pointer;
            }
            .servitech-wab-switch input[type="checkbox"] {
                display: none;
            }
            .servitech-wab-slider {
                width: 44px;
                height: 24px;
                background: #cbd5e1;
                border-radius: 24px;
                position: relative;
                transition: background 0.3s ease;
                flex-shrink: 0;
            }
            .servitech-wab-slider::after {
                content: '';
                position: absolute;
                width: 18px;
                height: 18px;
                background: #94a3b8;
                border-radius: 50%;
                top: 3px;
                left: 3px;
                transition: all 0.3s ease;
            }
            .servitech-wab-switch input:checked + .servitech-wab-slider {
                background: #10b981;
            }
            .servitech-wab-switch input:checked + .servitech-wab-slider::after {
                left: 23px;
                background: #fff;
            }
            .servitech-wab-switch-label {
                font-size: 12px;
                color: #94a3b8;
                font-weight: 600;
            }

            /* Save Button */
            .servitech-wab-save-btn,
            .servitech-wab-card input[type="submit"].button-primary {
                background: #6366f1 !important;
                border: none !important;
                color: #fff !important;
                padding: 12px 32px !important;
                border-radius: 10px !important;
                font-size: 14px !important;
                font-weight: 700 !important;
                cursor: pointer !important;
                transition: all 0.2s ease !important;
                text-shadow: none !important;
                box-shadow: 0 4px 12px rgba(99,102,241,0.3) !important;
            }
            .servitech-wab-save-btn:hover,
            .servitech-wab-card input[type="submit"].button-primary:hover {
                background: #4f46e5 !important;
                box-shadow: 0 6px 20px rgba(99,102,241,0.4) !important;
            }

            /* Diagnostics Grid */
            .servitech-wab-diag-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
                gap: 14px;
            }
            .servitech-wab-diag-item {
                display: flex;
                align-items: center;
                gap: 14px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 14px 18px;
            }
            .servitech-wab-diag-item strong {
                display: block;
                color: #475569;
                font-size: 13px;
            }
            .servitech-wab-diag-item span {
                display: block;
                color: #64748b;
                font-size: 12px;
                margin-top: 2px;
            }
            .servitech-wab-diag-icon {
                width: 38px;
                height: 38px;
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                font-weight: 700;
                flex-shrink: 0;
            }
            .servitech-wab-diag-icon.success { background: rgba(16,185,129,0.15); color: #10b981; }
            .servitech-wab-diag-icon.danger  { background: rgba(244,63,94,0.15);  color: #f43f5e; }
            .servitech-wab-diag-icon.warning { background: rgba(251,191,36,0.15); color: #fbbf24; }
            .servitech-wab-diag-icon.neutral { background: rgba(99,102,241,0.15); color: #818cf8; }

            /* Brand Card */
            .servitech-wab-brand-card {
                display: flex;
                align-items: center;
                gap: 14px;
            }
            .servitech-wab-brand-icon {
                width: 42px;
                height: 42px;
                background: rgba(99,102,241,0.12);
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                flex-shrink: 0;
            }

            /* Developer Card */
            .servitech-wab-dev-card {
                border-top: 4px solid #6366f1;
                background: #fafafa;
            }
            .servitech-wab-dev-avatar {
                width: 45px;
                height: 45px;
                border-radius: 50%;
                background: #6366f1;
                color: #fff;
                font-weight: 800;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 18px;
                flex-shrink: 0;
                box-shadow: 0 4px 10px rgba(99, 102, 241, 0.2);
            }
            .servitech-wab-dev-info {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 15px;
            }
            .servitech-wab-dev-name {
                font-weight: 700;
                color: #1e293b;
            }
            .servitech-wab-dev-role {
                font-size: 11px;
                color: #6366f1;
                font-weight: 600;
            }
            .servitech-wab-dev-divider {
                border: 0;
                height: 1px;
                background: #e2e8f0;
                margin: 15px 0;
            }
            .servitech-wab-dev-links {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            .servitech-wab-dev-link-btn {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 10px 14px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 600;
                text-decoration: none;
                transition: all 0.2s ease;
                box-shadow: 0 1px 2px rgba(0,0,0,0.2);
            }
            .servitech-wab-dev-link-btn span {
                font-size: 18px;
                width: 18px;
                height: 18px;
            }
            .servitech-wab-portfolio-btn { background: #6366f1; color: #fff !important; }
            .servitech-wab-portfolio-btn:hover { background: #4f46e5; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); }
            .servitech-wab-linkedin-btn { background: #0077b5; color: #fff !important; }
            .servitech-wab-linkedin-btn:hover { background: #005f92; box-shadow: 0 4px 12px rgba(0, 119, 181, 0.3); }
            .servitech-wab-github-btn { background: #1f2937; color: #fff !important; border: 1px solid #cbd5e1; }
            .servitech-wab-github-btn:hover { background: #111827; box-shadow: 0 4px 12px rgba(31, 41, 55, 0.3); }
            .servitech-wab-email-btn { background: #fff; color: #334155 !important; border: 1px solid #cbd5e1; }
            .servitech-wab-email-btn:hover { background: #f8fafc; color: #0f172a !important; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); border-color: #6366f1; }

            /* Tabs */
            .servitech-wab-wrap .nav-tab-wrapper {
                border-bottom: 1px solid #ccd0d4;
            }
            .servitech-wab-wrap .nav-tab {
                background: transparent;
                border: 1px solid transparent;
                border-bottom: none;
                color: #64748b;
                font-weight: 600;
                padding: 10px 18px;
                transition: all 0.2s ease;
            }
            .servitech-wab-wrap .nav-tab:hover {
                color: #94a3b8;
                background: rgba(99,102,241,0.06);
            }
            .servitech-wab-wrap .nav-tab-active,
            .servitech-wab-wrap .nav-tab-active:hover {
                background: #fff;
                color: #1e293b;
                border-color: #ccd0d4;
                border-bottom-color: #fff;
            }

            /* Override WP default card bg in wrap */
            .servitech-wab-wrap code {
                background: #1e1e2e;
                color: #818cf8;
                padding: 2px 6px;
                border-radius: 4px;
            }

            /* Fix WP notice styling inside dark theme */
            .servitech-wab-wrap .notice {
                border-radius: 8px;
                margin: 0 0 20px 0;
            }
        </style>

        <!-- Tab Switcher Script -->
        <script>
            function switchWabTab(event, tabId) {
                event.preventDefault();
                // Hide all tabs
                document.querySelectorAll('.servitech-wab-tab-content').forEach(function(el) {
                    el.style.display = 'none';
                });
                // Show target
                document.getElementById(tabId).style.display = 'block';
                // Toggle active nav tab
                document.querySelectorAll('.servitech-wab-wrap .nav-tab').forEach(function(el) {
                    el.classList.remove('nav-tab-active');
                });
                event.currentTarget.classList.add('nav-tab-active');
            }
        </script>

    </div><!-- .servitech-wab-wrap -->
    <?php
}


// ============================================================
// 3. RENDERIZAR EL BOTÓN EN EL FRONTEND (wp_footer)
// ============================================================
add_action( 'wp_footer', 'servitech_wab_render_button', 99 );
function servitech_wab_render_button() {
    // No mostrar en admin
    if ( is_admin() ) return;

    // Verificar estado
    $enabled = get_option( 'servitech_wab_enabled', 'yes' );
    if ( $enabled !== 'yes' ) return;

    $phone = servitech_wab_sanitize_phone( get_option( 'servitech_wab_phone', '' ) );
    if ( empty( $phone ) ) return;

    $message       = get_option( 'servitech_wab_message', __( 'Hello! I would like to get more information.', 'servitechnology-whatsapp' ) );
    $tooltip       = get_option( 'servitech_wab_tooltip', __( 'Need help? Message us!', 'servitechnology-whatsapp' ) );
    $show_tooltip  = get_option( 'servitech_wab_show_tooltip', 'yes' );
    $position      = servitech_wab_sanitize_position( get_option( 'servitech_wab_position', 'bottom-right' ) );
    $hide_mobile   = get_option( 'servitech_wab_hide_mobile', 'no' );
    $color         = servitech_wab_sanitize_color( get_option( 'servitech_wab_color', '#25D366' ) );
    $size          = servitech_wab_sanitize_size( get_option( 'servitech_wab_size', 60 ) );
    $icon_size     = round( $size * 0.55 );
    $schedule_on   = get_option( 'servitech_wab_schedule_enabled', 'no' );
    $schedule_start = get_option( 'servitech_wab_schedule_start', '09:00' );
    $schedule_end   = get_option( 'servitech_wab_schedule_end', '18:00' );

    $wa_url = 'https://wa.me/' . rawurlencode( $phone ) . '?text=' . rawurlencode( $message );

    $pos_css          = ( $position === 'bottom-left' ) ? 'left: 24px;' : 'right: 24px;';
    $align_items      = ( $position === 'bottom-left' ) ? 'flex-start' : 'flex-end';
    $tooltip_side     = ( $position === 'bottom-left' ) ? 'left: calc(100% + 14px);' : 'right: calc(100% + 14px);';
    $tooltip_arrow_css = ( $position === 'bottom-left' ) 
        ? 'left: -6px; border-width: 6px 6px 6px 0; border-color: transparent currentColor transparent transparent;'
        : 'right: -6px; border-width: 6px 0 6px 6px; border-color: transparent transparent transparent currentColor;';
    $tooltip_close_pos = ( $position === 'bottom-left' ) ? 'right: -6px;' : 'left: -6px;';
    ?>
    <!-- Servitechnology WhatsApp Button v<?php echo SERVITECH_WAB_VERSION; ?> -->
    <style>
        #servitech-wab-container {
            position: fixed;
            bottom: 24px;
            <?php echo $pos_css; ?>
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: <?php echo $align_items; ?>;
            transition: bottom 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            animation: servitech-wab-entrance 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) 1s both;
        }
        #servitech-wab-btn {
            width: <?php echo $size; ?>px;
            height: <?php echo $size; ?>px;
            border-radius: 50%;
            background: <?php echo esc_attr($color); ?>;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px <?php echo esc_attr($color); ?>66, 0 2px 6px rgba(0,0,0,0.15);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            text-decoration: none;
            outline: none;
        }
        #servitech-wab-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 25px <?php echo esc_attr($color); ?>88, 0 4px 10px rgba(0,0,0,0.2);
        }
        #servitech-wab-btn:active { transform: scale(0.95); }
        #servitech-wab-btn svg {
            width: <?php echo $icon_size; ?>px;
            height: <?php echo $icon_size; ?>px;
            fill: #ffffff;
            filter: drop-shadow(0 1px 2px rgba(0,0,0,0.15));
        }
        #servitech-wab-btn::before {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            background: <?php echo esc_attr($color); ?>;
            opacity: 0;
            animation: servitech-wab-pulse 2s ease-out infinite;
            pointer-events: none;
        }
        @keyframes servitech-wab-pulse {
            0%   { transform: scale(1); opacity: 0.5; }
            100% { transform: scale(1.5); opacity: 0; }
        }
        @keyframes servitech-wab-entrance {
            0%   { opacity: 0; transform: translateY(30px) scale(0.8); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        #servitech-wab-tooltip {
            position: absolute;
            <?php echo $tooltip_side; ?>
            top: 50%;
            transform: translateY(-50%);
            background: #ffffff;
            color: #1a1a2e;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 16px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.12), 0 1px 4px rgba(0,0,0,0.08);
            opacity: 1;
            transition: opacity 0.3s ease, transform 0.3s ease;
            pointer-events: none;
            line-height: 1.3;
            max-width: 220px;
            white-space: normal;
        }
        .dark #servitech-wab-tooltip {
            background: #1a1a2e;
            color: #e2e8f0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.35);
        }
        #servitech-wab-tooltip::after {
            content: '';
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 0; height: 0;
            border-style: solid;
            <?php echo $tooltip_arrow_css; ?>
            color: #ffffff;
        }
        .dark #servitech-wab-tooltip::after { color: #1a1a2e; }
        #servitech-wab-tooltip.hidden {
            opacity: 0 !important;
            pointer-events: none !important;
            transform: translateY(-50%) scale(0.9);
        }
        .servitech-wab-tooltip-close {
            position: absolute;
            top: -6px;
            <?php echo $tooltip_close_pos; ?>
            width: 18px; height: 18px;
            border-radius: 50%;
            background: #ef4444;
            color: #fff;
            border: 2px solid #fff;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            pointer-events: all;
            transition: transform 0.2s ease;
            font-weight: bold;
            line-height: 1;
        }
        .dark .servitech-wab-tooltip-close { border-color: #1a1a2e; }
        .servitech-wab-tooltip-close:hover { transform: scale(1.15); }
        <?php if ($hide_mobile === 'yes'): ?>
        @media (max-width: 768px) {
            #servitech-wab-container { display: none !important; }
        }
        <?php endif; ?>
        #servitech-wab-container.outside-hours { display: none !important; }
    </style>

    <div id="servitech-wab-container">
        <a id="servitech-wab-btn"
           href="<?php echo esc_url($wa_url); ?>"
           target="_blank"
           rel="noopener noreferrer"
           aria-label="Enviar mensaje por WhatsApp"
           title="WhatsApp">
            <svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                <path d="M16.004 0h-.008C7.174 0 0 7.176 0 16c0 3.5 1.128 6.744 3.046 9.378L1.054 31.29l6.118-1.958A15.89 15.89 0 0016.004 32C24.826 32 32 24.822 32 16S24.826 0 16.004 0zm9.302 22.612c-.39 1.1-1.932 2.014-3.168 2.28-.846.18-1.95.324-5.67-1.218-4.762-1.972-7.826-6.802-8.064-7.116-.23-.314-1.932-2.572-1.932-4.904 0-2.332 1.222-3.476 1.656-3.952.39-.428 1.03-.624 1.642-.624.198 0 .376.01.536.018.434.02.652.046.938.724.358.85 1.228 2.998 1.336 3.216.11.218.218.512.072.806-.138.3-.262.434-.48.686-.218.252-.426.446-.644.718-.198.242-.42.502-.174.936.246.428 1.094 1.802 2.35 2.92 1.616 1.438 2.978 1.886 3.402 2.094.434.218.686.182.938-.11.258-.3 1.1-1.282 1.392-1.722.286-.434.578-.362.972-.218.398.144 2.526 1.192 2.96 1.408.434.218.722.324.832.506.108.182.108 1.058-.282 2.156z"/>
            </svg>

            <?php if ($show_tooltip === 'yes'): ?>
                <div id="servitech-wab-tooltip">
                    <span class="servitech-wab-tooltip-close" id="servitech-wab-tooltip-close">✕</span>
                    <?php echo esc_html($tooltip); ?>
                </div>
            <?php endif; ?>
        </a>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var wabContainer = document.getElementById('servitech-wab-container');
        if (!wabContainer) return;

        var position = '<?php echo esc_js($position); ?>';
        var wabSize  = <?php echo $size; ?>;

        // ── A. DETECCIÓN INTELIGENTE DE COLISIONES (OPTIMIZADA CON DEBOUNCE) ──
        var collisionTimer = null;
        function scheduleCollisionCheck(delay) {
            if (collisionTimer) clearTimeout(collisionTimer);
            collisionTimer = setTimeout(detectCollisions, delay);
        }

        function detectCollisions() {
            var candidates = document.querySelectorAll('body > *, div, a, button, aside, section, iframe');
            var colliders = [];
            var viewW = window.innerWidth;
            var viewH = window.innerHeight;

            for (var i = 0; i < candidates.length; i++) {
                var el = candidates[i];
                if (el === wabContainer || wabContainer.contains(el) || el.contains(wabContainer)) continue;

                var style = window.getComputedStyle(el);
                if (style.position !== 'fixed') continue;
                if (style.display === 'none' || style.visibility === 'hidden' || style.opacity === '0') continue;

                var rect = el.getBoundingClientRect();
                if (rect.width > 200 || rect.height > 200) continue;
                if (rect.width === 0 || rect.height === 0) continue;

                var isBottom = (rect.bottom > viewH - 120);
                var isRight  = (position === 'bottom-right') ? (rect.right > viewW - 120) : false;
                var isLeft   = (position === 'bottom-left')  ? (rect.left < 120) : false;

                if (isBottom && (isRight || isLeft)) {
                    colliders.push({ rect: rect, bottom: viewH - rect.bottom });
                }
            }

            if (colliders.length === 0) {
                wabContainer.style.bottom = '24px';
                return;
            }

            var highestPoint = 0;
            colliders.forEach(function(c) {
                var elTop = c.bottom + c.rect.height;
                if (elTop > highestPoint) highestPoint = elTop;
            });

            wabContainer.style.bottom = (highestPoint + 14) + 'px';
        }

        scheduleCollisionCheck(900);
        window.addEventListener('resize', function() { scheduleCollisionCheck(250); });

        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(function(mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    if (mutations[i].addedNodes.length || mutations[i].removedNodes.length) {
                        scheduleCollisionCheck(400);
                        break;
                    }
                }
            }).observe(document.body, { childList: true, subtree: false });
        }

        // ── B. TOOLTIP DISMISS ──
        var tooltipClose = document.getElementById('servitech-wab-tooltip-close');
        var tooltip = document.getElementById('servitech-wab-tooltip');
        if (tooltipClose && tooltip) {
            tooltipClose.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                tooltip.classList.add('hidden');
                try { sessionStorage.setItem('servitech_wab_dismissed', '1'); } catch(err) {}
            });
            try {
                if (sessionStorage.getItem('servitech_wab_dismissed') === '1') {
                    tooltip.classList.add('hidden');
                }
            } catch(err) {}
        }

        // ── C. HORARIO DE ATENCIÓN (SOPORTA HORARIO DIURNO Y NOCTURNO) ──
        <?php if ($schedule_on === 'yes'): ?>
        (function() {
            var start = '<?php echo esc_js($schedule_start); ?>';
            var end   = '<?php echo esc_js($schedule_end); ?>';
            function checkSchedule() {
                var now = new Date();
                var current = now.getHours() * 60 + now.getMinutes();
                var ps = start.split(':'), pe = end.split(':');
                var sm = parseInt(ps[0],10)*60 + parseInt(ps[1]||0,10);
                var em = parseInt(pe[0],10)*60 + parseInt(pe[1]||0,10);
                var inHours = (sm <= em) ? (current >= sm && current < em) : (current >= sm || current < em);
                wabContainer.classList.toggle('outside-hours', !inHours);
            }
            checkSchedule();
            setInterval(checkSchedule, 60000);
        })();
        <?php endif; ?>
    });
    </script>
    <?php
}
