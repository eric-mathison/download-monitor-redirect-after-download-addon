<?php
/**
 * Plugin Name: Download Monitor - Redirect After Download
 * Description: Adds a per-download Redirect URL and Delay. When a download link is clicked, file opens in new tab (or same tab) and original page redirects after the configured delay.
 * Version: 1.1.1
 * Author: Eric
 * Text Domain: dlm-redirect-after-download
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DLM_Redirect_After_Download {

    const META_URL   = '_dlm_redirect_url';
    const META_DELAY = '_dlm_redirect_delay';
    const REST_NS    = 'dlm-redirect/v1';
    const OPTION_KEY = 'dlm_redirect_settings';

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
        add_action( 'save_post', array( $this, 'save_meta' ), 10, 2 );
        add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_notices', array( $this, 'download_monitor_check_notice' ) );
    }

    public function download_monitor_check_notice() {
        if ( ! post_type_exists( 'dlm_download' ) ) {
            if ( current_user_can( 'activate_plugins' ) ) {
                echo '<div class="notice notice-warning"><p>';
                echo esc_html__( 'Download Monitor not detected. This plugin extends Download Monitor and will not function until Download Monitor is installed and active.', 'dlm-redirect-after-download' );
                echo '</p></div>';
            }
        }
    }

    public function add_meta_box() {
        if ( post_type_exists( 'dlm_download' ) ) {
            add_meta_box(
                'dlm_redirect_after_download',
                __( 'Redirect After Download', 'dlm-redirect-after-download' ),
                array( $this, 'render_meta_box' ),
                'dlm_download',
                'side',
                'default'
            );
        }
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'dlm_redirect_after_download_save', 'dlm_redirect_after_download_nonce' );

        $url   = get_post_meta( $post->ID, self::META_URL, true );
        $delay = get_post_meta( $post->ID, self::META_DELAY, true );

        ?>
        <p>
            <label for="dlm_redirect_url"><strong><?php esc_html_e( 'Redirect URL', 'dlm-redirect-after-download' ); ?></strong></label>
            <input type="url" id="dlm_redirect_url" name="dlm_redirect_url" value="<?php echo esc_attr( $url ); ?>" style="width:100%;" placeholder="https://example.com/thank-you" />
            <small class="description"><?php esc_html_e( 'Leave empty to disable redirect for this download.', 'dlm-redirect-after-download' ); ?></small>
        </p>
        <p>
            <label for="dlm_redirect_delay"><strong><?php esc_html_e( 'Delay (seconds)', 'dlm-redirect-after-download' ); ?></strong></label>
            <input type="number" id="dlm_redirect_delay" name="dlm_redirect_delay" value="<?php echo esc_attr( $delay === '' ? 0 : $delay ); ?>" min="0" step="1" style="width:100%;" />
            <small class="description"><?php esc_html_e( 'How many seconds to wait before redirecting. 0 = immediate.', 'dlm-redirect-after-download' ); ?></small>
        </p>
        <?php
    }

    public function save_meta( $post_id, $post ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( $post->post_type !== 'dlm_download' ) {
            return;
        }

        if ( ! isset( $_POST['dlm_redirect_after_download_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['dlm_redirect_after_download_nonce'] ), 'dlm_redirect_after_download_save' ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $url   = isset( $_POST['dlm_redirect_url'] ) ? trim( wp_unslash( $_POST['dlm_redirect_url'] ) ) : '';
        $delay = isset( $_POST['dlm_redirect_delay'] ) ? intval( $_POST['dlm_redirect_delay'] ) : 0;

        if ( $url === '' ) {
            delete_post_meta( $post_id, self::META_URL );
        } else {
            update_post_meta( $post_id, self::META_URL, esc_url_raw( $url ) );
        }

        update_post_meta( $post_id, self::META_DELAY, $delay );
    }

    public function register_rest_routes() {
        register_rest_route( self::REST_NS, '/redirect/(?P<id>\d+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'rest_get_redirect' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'id' => array(
                    'validate_callback' => function ( $param ) {
                        return is_numeric( $param ) && intval( $param ) > 0;
                    },
                ),
            ),
        ) );
    }

    public function rest_get_redirect( $request ) {
        $id = intval( $request['id'] );

        if ( ! $id || get_post_type( $id ) !== 'dlm_download' ) {
            return rest_ensure_response( array( 'redirect_url' => '', 'delay' => 0 ) );
        }

        $url   = get_post_meta( $id, self::META_URL, true );
        $delay = intval( get_post_meta( $id, self::META_DELAY, true ) );

        return rest_ensure_response( array(
            'redirect_url' => $url ? esc_url( $url ) : '',
            'delay'        => $delay ? $delay : 0,
        ) );
    }

    public function enqueue_assets() {
        if ( is_admin() ) {
            return;
        }

        wp_register_script(
            'dlm-redirect-js',
            plugins_url( 'assets/js/dlm-redirect.js', __FILE__ ),
            array( 'jquery' ),
            '1.1.0',
            true
        );

        $settings = get_option( self::OPTION_KEY, array() );

        $defaults = array(
            'open_in_new_tab' => true,
            'global_delay'    => 0,
            'enable_redirects'=> true,
        );

        $settings = wp_parse_args( $settings, $defaults );

        wp_localize_script( 'dlm-redirect-js', 'DLM_Redirect_Settings', array(
            'rest_base'        => esc_url_raw( rest_url( self::REST_NS . '/redirect/' ) ),
            'nonce'            => wp_create_nonce( 'wp_rest' ),
            'open_in_new_tab'  => ! empty( $settings['open_in_new_tab'] ) ? true : false,
            'global_delay'     => intval( $settings['global_delay'] ),
            'enable_redirects' => ! empty( $settings['enable_redirects'] ) ? true : false,
        ) );

        wp_enqueue_script( 'dlm-redirect-js' );
    }

    public function add_settings_page() {
        add_submenu_page(
            'edit.php?post_type=dlm_download',
            __( 'DLM Redirect', 'dlm-redirect-after-download' ),
            __( 'DLM Redirect', 'dlm-redirect-after-download' ),
            'manage_options',
            'dlm-redirect-settings',
            array( $this, 'render_settings_page' )
        );
    }

    public function register_settings() {
        register_setting( 'dlm_redirect_group', self::OPTION_KEY, array( $this, 'sanitize_settings' ) );

        add_settings_section( 'dlm_redirect_section', __( 'Global Settings', 'dlm-redirect-after-download' ), '__return_false', 'dlm-redirect-settings' );

        add_settings_field( 'open_in_new_tab', __( 'Open downloads in new tab', 'dlm-redirect-after-download' ), array( $this, 'field_open_in_new_tab' ), 'dlm-redirect-settings', 'dlm_redirect_section' );
        add_settings_field( 'global_delay', __( 'Global Delay (seconds)', 'dlm-redirect-after-download' ), array( $this, 'field_global_delay' ), 'dlm-redirect-settings', 'dlm_redirect_section' );
        add_settings_field( 'enable_redirects', __( 'Enable redirects', 'dlm-redirect-after-download' ), array( $this, 'field_enable_redirects' ), 'dlm-redirect-settings', 'dlm_redirect_section' );
    }

    public function sanitize_settings( $input ) {
        $out = array();
        $out['open_in_new_tab']  = ! empty( $input['open_in_new_tab'] ) ? 1 : 0;
        $out['global_delay']     = isset( $input['global_delay'] ) ? intval( $input['global_delay'] ) : 0;
        $out['enable_redirects'] = ! empty( $input['enable_redirects'] ) ? 1 : 0;
        return $out;
    }

    public function field_open_in_new_tab() {
        $options = get_option( self::OPTION_KEY );
        $checked = ! empty( $options['open_in_new_tab'] ) ? 'checked' : '';
        echo '<label><input type="checkbox" name="' . esc_attr( self::OPTION_KEY ) . '[open_in_new_tab]" ' . $checked . ' /> ' . esc_html__( 'Open downloads in a new tab before redirecting the current page.', 'dlm-redirect-after-download' ) . '</label>';
    }

    public function field_global_delay() {
        $options = get_option( self::OPTION_KEY );
        $val = isset( $options['global_delay'] ) ? intval( $options['global_delay'] ) : 0;
        echo '<input type="number" min="0" name="' . esc_attr( self::OPTION_KEY ) . '[global_delay]" value="' . esc_attr( $val ) . '" /> <small class="description">'. esc_html__( 'Default delay in seconds if not specified per-download.', 'dlm-redirect-after-download' ) .'</small>';
    }

    public function field_enable_redirects() {
        $options = get_option( self::OPTION_KEY );
        $checked = ! empty( $options['enable_redirects'] ) ? 'checked' : '';
        echo '<label><input type="checkbox" name="' . esc_attr( self::OPTION_KEY ) . '[enable_redirects]" ' . $checked . ' /> ' . esc_html__( 'Enable redirect behavior globally (per-download settings can still disable by leaving URL empty).', 'dlm-redirect-after-download' ) . '</label>';
    }

    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Download Monitor Redirect Settings', 'dlm-redirect-after-download' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'dlm_redirect_group' );
                do_settings_sections( 'dlm-redirect-settings' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}

new DLM_Redirect_After_Download();
