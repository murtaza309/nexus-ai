<?php
/**
 * Admin Dashboard and Settings logic for Nexus AI
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

class Nexus_AI_Admin {

    public function add_plugin_admin_menu() {
        add_menu_page(
            'Nexus AI Dashboard',
            'Nexus AI',
            'manage_options',
            'nexus-ai-settings',
            array( $this, 'display_admin_page' ),
            'dashicons-format-chat',
            50
        );
    }

    public function register_settings() {
        // Enqueue WP Color Picker
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        
        // Register AJAX action for background saving
        add_action( 'wp_ajax_nexus_save_settings_ajax', array( $this, 'save_settings_ajax' ) );
    }

    public function enqueue_scripts( $hook ) {
        if ( $hook != 'toplevel_page_nexus-ai-settings' ) {
            return;
        }
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
    }

    /**
     * Handles the secure REAL-TIME AJAX saving of settings
     */
    public function save_settings_ajax() {
        check_ajax_referer( 'nexus_save_settings', 'nexus_ai_nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized action.' );
        }

        // 1. API Keys
        for ( $i = 1; $i <= 5; $i++ ) {
            if ( isset( $_POST["api_key_$i"] ) ) update_option( "nexus_ai_api_key_$i", sanitize_text_field( $_POST["api_key_$i"] ) );
        }

        // 2. Core Configuration & Guardrails
        if ( isset( $_POST['kb'] ) ) update_option( 'nexus_ai_kb', sanitize_textarea_field( $_POST['kb'] ) );
        if ( isset( $_POST['guardrails'] ) ) update_option( 'nexus_ai_guardrails', sanitize_textarea_field( $_POST['guardrails'] ) );

        // 3. Appearance & Branding
        if ( isset( $_POST['header_text'] ) ) update_option( 'nexus_ai_header_text', sanitize_text_field( $_POST['header_text'] ) );
        if ( isset( $_POST['help_text'] ) ) update_option( 'nexus_ai_help_text', sanitize_text_field( $_POST['help_text'] ) );
        if ( isset( $_POST['icon_url'] ) ) update_option( 'nexus_ai_icon_url', esc_url_raw( $_POST['icon_url'] ) );
        
        // Theme Color & Custom Hex
        if ( isset( $_POST['theme_color'] ) ) {
            $theme = sanitize_text_field( $_POST['theme_color'] );
            update_option( 'nexus_ai_theme_color', $theme );
            if ( $theme === 'custom' && isset( $_POST['custom_theme_color'] ) ) {
                update_option( 'nexus_ai_custom_color', sanitize_hex_color( $_POST['custom_theme_color'] ) );
            }
        }
        
        if ( isset( $_POST['widget_width'] ) ) update_option( 'nexus_ai_widget_width', absint( $_POST['widget_width'] ) );
        if ( isset( $_POST['widget_height'] ) ) update_option( 'nexus_ai_widget_height', absint( $_POST['widget_height'] ) );
        if ( isset( $_POST['position'] ) ) update_option( 'nexus_ai_position', sanitize_text_field( $_POST['position'] ) );
        if ( isset( $_POST['vertical_offset'] ) ) update_option( 'nexus_ai_vertical_offset', absint( $_POST['vertical_offset'] ) );

        // 4. Notifications
        update_option( 'nexus_ai_enable_notify', isset( $_POST['enable_notify'] ) ? '1' : '0' );
        if ( isset( $_POST['notify_email'] ) ) update_option( 'nexus_ai_notify_email', sanitize_email( $_POST['notify_email'] ) );

        wp_send_json_success( 'Settings saved successfully.' );
    }

    /**
     * Fallback for non-AJAX saves (just in case)
     */
    public function save_settings() {
        // We leave this here for architecture integrity, but the AJAX handler does the work now.
    }

    /**
     * Renders the admin dashboard
     */
    public function display_admin_page() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'nexus_ai_chat_logs';

        // Handle Test Email
        if ( isset( $_POST['send_test_email'] ) && isset( $_POST['test_notify_email'] ) ) {
            $test_to = sanitize_email( $_POST['test_notify_email'] );
            if ( is_email( $test_to ) ) {
                wp_mail( $test_to, 'Nexus AI: Test Notification', 'Success! Your email notifications are working.' );
                echo '<div class="notice notice-success is-dismissible"><p>Test email sent!</p></div>';
            }
        }

        // Handle Bulk Delete
        if ( isset( $_POST['action'] ) && $_POST['action'] === 'delete_bulk' && isset( $_POST['bulk_delete'] ) ) {
            $emails_to_delete = array_map( 'sanitize_email', $_POST['bulk_delete'] );
            if ( ! empty( $emails_to_delete ) ) {
                $placeholders = implode( ',', array_fill( 0, count( $emails_to_delete ), '%s' ) );
                $wpdb->query( $wpdb->prepare( "DELETE FROM $table_name WHERE user_email IN ($placeholders)", $emails_to_delete ) );
                echo '<div class="notice notice-success is-dismissible"><p>History deleted.</p></div>';
            }
        }

        // Fetch Data for Logs
        $logs = [];
        if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) == $table_name ) {
            $logs = $wpdb->get_results( "SELECT * FROM $table_name ORDER BY time DESC" );
        }

        $conversations = [];
        foreach ( $logs as $log ) {
            $email = $log->user_email;
            if ( ! isset( $conversations[$email] ) ) {
                $conversations[$email] = ['name' => $log->user_name, 'phone' => $log->user_phone, 'email' => $email, 'last_active' => $log->time, 'messages' => []];
            }
            $conversations[$email]['messages'][] = $log;
        }

        // Load Themes
        $themes = [
            'default' => 'Default Dark (#333333)',
            'blue'    => 'Elegant Blue (#0052cc)',
            'green'   => 'Emerald Green (#10b981)',
            'purple'  => 'Royal Purple (#6b21a8)',
            'gold'    => 'Executive Gold (#DF9F14)'
        ];
        $current_theme = get_option( 'nexus_ai_theme_color', 'default' );

        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">Nexus AI Dashboard</h1>
            <hr class="wp-header-end">

            <h2 class="nav-tab-wrapper">
                <a href="#logs" class="nav-tab nav-tab-active" onclick="switchNexusTab(event, 'logs')">Lead Inbox & Logs</a>
                <a href="#settings" class="nav-tab" onclick="switchNexusTab(event, 'settings')">AI Configuration</a>
                <a href="#appearance" class="nav-tab" onclick="switchNexusTab(event, 'appearance')">Appearance & Branding</a>
                <a href="#email" class="nav-tab" onclick="switchNexusTab(event, 'email')">Email Alerts</a>
            </h2>

            <form id="nexus-admin-form" method="post">
                <?php wp_nonce_field( 'nexus_save_settings', 'nexus_ai_nonce' ); ?>

                <div id="tab-settings" class="tab-content" style="display:none; margin-top: 20px;">
                    <div class="card" style="max-width: 100%; padding: 0;">
                        <h3 style="padding: 15px; margin: 0; background: #f0f0f1; border-bottom: 1px solid #c3c4c7;">AI Brain & Guardrails</h3>
                        <div style="padding: 15px;">
                            <table class="form-table">
                                <tr>
                                    <th>Knowledge Base (KB)<br><small>What the AI knows</small></th>
                                    <td><textarea name="kb" rows="6" class="large-text"><?php echo esc_textarea( get_option( 'nexus_ai_kb' ) ); ?></textarea></td>
                                </tr>
                                <tr>
                                    <th>Guardrails<br><small>Strict rules (What NOT to do)</small></th>
                                    <td>
                                        <textarea name="guardrails" rows="6" class="large-text" placeholder="e.g., Do not provide code. Do not offer discounts."><?php echo esc_textarea( get_option( 'nexus_ai_guardrails' ) ); ?></textarea>
                                        <p class="description">These rules are injected into the system prompt with high priority.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Groq API Keys<br><small>(Failover System)</small></th>
                                    <td>
                                        <?php for ( $i = 1; $i <= 5; $i++ ) : ?>
                                            <strong style="display:inline-block; width: 50px;">Key <?php echo $i; ?>:</strong>
                                            <input type="password" name="api_key_<?php echo $i; ?>" value="<?php echo esc_attr( get_option( "nexus_ai_api_key_$i" ) ); ?>" class="regular-text"> <br><br>
                                        <?php endfor; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="tab-appearance" class="tab-content" style="display:none; margin-top: 20px;">
                    <div class="card" style="max-width: 100%; padding: 0;">
                        <h3 style="padding: 15px; margin: 0; background: #f0f0f1; border-bottom: 1px solid #c3c4c7;">Widget Branding & Sizing</h3>
                        <div style="padding: 15px;">
                            <table class="form-table">
                                <tr>
                                    <th>Theme Color Preset</th>
                                    <td>
                                        <select name="theme_color" id="theme_color_select">
                                            <?php 
                                            foreach ( $themes as $val => $label ) {
                                                echo '<option value="' . esc_attr( $val ) . '" ' . selected( $current_theme, $val, false ) . '>' . esc_html( $label ) . '</option>';
                                            }
                                            ?>
                                            <option value="custom" <?php selected($current_theme, 'custom'); ?>>Custom Hex Color</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr id="custom_color_row" style="display:none;">
                                    <th>Custom Hex Color</th>
                                    <td>
                                        <input type="text" name="custom_theme_color" value="<?php echo esc_attr( get_option('nexus_ai_custom_color', '#DF9F14') ); ?>" class="nexus-color-picker">
                                        <p class="description">Select your brand's exact color.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Chat Header Text</th>
                                    <td><input type="text" name="header_text" value="<?php echo esc_attr( get_option( 'nexus_ai_header_text', 'Nexus AI Support' ) ); ?>" class="regular-text"></td>
                                </tr>
                                <tr>
                                    <th>Help Popup Text</th>
                                    <td><input type="text" name="help_text" value="<?php echo esc_attr( get_option( 'nexus_ai_help_text', 'Need Help??' ) ); ?>" class="regular-text"></td>
                                </tr>
                                <tr>
                                    <th>Custom Icon URL</th>
                                    <td>
                                        <input type="url" name="icon_url" value="<?php echo esc_attr( get_option( 'nexus_ai_icon_url' ) ); ?>" class="regular-text" placeholder="https://yoursite.com/icon.png">
                                        <p class="description">Leave blank to use the default professional icon.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Widget Dimensions</th>
                                    <td>
                                        Width: <input type="number" name="widget_width" value="<?php echo esc_attr( get_option( 'nexus_ai_widget_width', '360' ) ); ?>" style="width: 70px;"> px &nbsp;&nbsp;
                                        Height: <input type="number" name="widget_height" value="<?php echo esc_attr( get_option( 'nexus_ai_widget_height', '500' ) ); ?>" style="width: 70px;"> px
                                    </td>
                                </tr>
                                <tr>
                                    <th>Position on Screen</th>
                                    <td>
                                        <select name="position">
                                            <option value="right" <?php selected( get_option( 'nexus_ai_position', 'right' ), 'right' ); ?>>Bottom Right</option>
                                            <option value="left" <?php selected( get_option( 'nexus_ai_position', 'right' ), 'left' ); ?>>Bottom Left</option>
                                        </select>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Vertical Offset</th>
                                    <td><input type="number" name="vertical_offset" value="<?php echo esc_attr( get_option( 'nexus_ai_vertical_offset', '20' ) ); ?>" style="width: 70px;"> px</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="tab-email" class="tab-content" style="display:none; margin-top: 20px;">
                    <div class="card" style="max-width: 100%; padding: 0;">
                        <h3 style="padding: 15px; margin: 0; background: #f0f0f1; border-bottom: 1px solid #c3c4c7;">Email Alerts</h3>
                        <div style="padding: 15px;">
                            <table class="form-table">
                                <tr>
                                    <th>Enable Alerts</th>
                                    <td><label><input type="checkbox" name="enable_notify" value="1" <?php checked( get_option( 'nexus_ai_enable_notify', '0' ), '1' ); ?>> Send me email alerts for new leads</label></td>
                                </tr>
                                <tr>
                                    <th>Send To</th>
                                    <td><input type="email" name="notify_email" value="<?php echo esc_attr( get_option( 'nexus_ai_notify_email', get_option('admin_email') ) ); ?>" class="regular-text"></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <p class="submit" id="global-submit-btn" style="display:none;">
                    <input type="submit" class="button button-primary button-hero" value="Save All Settings">
                </p>
            </form>

            <div id="tab-email-test" class="tab-content" style="display:none; margin-top: -10px;">
                <form method="post" style="padding: 0 15px 15px;">
                    <input type="hidden" name="test_notify_email" value="<?php echo esc_attr( get_option( 'nexus_ai_notify_email', get_option('admin_email') ) ); ?>">
                    <input type="submit" name="send_test_email" class="button button-secondary" value="Send Test Email Now">
                </form>
            </div>

            <div id="tab-logs" class="tab-content" style="display:block; margin-top: 20px;">
                <form method="post">
                    <input type="hidden" name="action" value="delete_bulk">
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <td class="manage-column column-cb check-column"><input type="checkbox" id="cb-select-all-1"></td>
                                <th style="width: 25%;">Lead Info</th>
                                <th style="width: 15%;">Last Active</th>
                                <th style="width: 10%;">Messages</th>
                                <th style="width: 45%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ( ! empty( $conversations ) ) : ?>
                                <?php foreach ( $conversations as $email => $data ) : ?>
                                    <tr>
                                        <th class="check-column"><input type="checkbox" name="bulk_delete[]" value="<?php echo esc_attr( $email ); ?>"></th>
                                        <td>
                                            <strong><?php echo esc_html( $data['name'] ); ?></strong><br>
                                            <a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a><br>
                                            <a href="tel:<?php echo esc_attr( $data['phone'] ); ?>"><?php echo esc_html( $data['phone'] ); ?></a>
                                        </td>
                                        <td><?php echo date( 'M j, Y g:i a', strtotime( $data['last_active'] ) ); ?></td>
                                        <td><span class="badge"><?php echo count( $data['messages'] ); ?> msgs</span></td>
                                        <td><button type="button" class="button button-small toggle-conv" onclick="toggleNexusHistory('<?php echo md5( $email ); ?>')">View Conversation</button></td>
                                    </tr>
                                    <tr id="hist-<?php echo md5( $email ); ?>" style="display:none; background-color: #f6f7f7;">
                                        <td colspan="5" style="padding: 0;">
                                            <div style="padding: 20px; border-left: 4px solid #0052cc; max-height: 400px; overflow-y: auto;">
                                                <h4>Chat History with <?php echo esc_html( $data['name'] ); ?></h4>
                                                <?php foreach ( array_reverse( $data['messages'] ) as $msg ) : ?>
                                                    <div style="margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                                                        <div style="font-size: 11px; color: #888; margin-bottom: 4px;"><?php echo $msg->time; ?></div>
                                                        <div style="display: flex; margin-bottom: 5px;"><span style="font-weight: bold; width: 60px; color: #004a99;">User:</span><span style="flex: 1;"><?php echo esc_html( $msg->message ); ?></span></div>
                                                        <div style="display: flex;"><span style="font-weight: bold; width: 60px; color: #10b981;">AI:</span><span style="flex: 1; color: #444;"><?php echo wp_kses_post( $msg->response ); ?></span></div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr><td colspan="5">No leads or conversations yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="manage-column column-cb check-column"><input type="checkbox" id="cb-select-all-2"></td>
                                <th colspan="4"><input type="submit" class="button button-secondary" value="Delete Selected" onclick="return confirm('Delete permanently?');"></th>
                            </tr>
                        </tfoot>
                    </table>
                </form>
            </div>
        </div>

        <div id="nexus-toast">
            <div id="nexus-toast-msg">✅ Settings Saved Successfully!</div>
            <div id="nexus-toast-progress"></div>
        </div>

        <style>
            .badge { background: #e5e5e5; color: #333; padding: 3px 8px; border-radius: 10px; font-size: 11px; font-weight: bold; }
            /* Toast Animation Styles */
            #nexus-toast {
                visibility: hidden; min-width: 250px; background-color: #2c3e50; color: #fff;
                text-align: center; border-radius: 6px; padding: 16px; position: fixed;
                z-index: 999999; left: 50%; bottom: 30px; transform: translateX(-50%);
                box-shadow: 0px 5px 20px rgba(0,0,0,0.3); overflow: hidden; font-weight: bold;
            }
            #nexus-toast.show { visibility: visible; animation: nexusFadeIn 0.3s, nexusFadeOut 0.3s 2.7s forwards; }
            #nexus-toast-progress { height: 4px; background: #2ecc71; position: absolute; bottom: 0; left: 0; width: 100%; }
            #nexus-toast.show #nexus-toast-progress { animation: nexusShrink 3s linear forwards; }
            @keyframes nexusFadeIn { from { bottom: 0; opacity: 0; } to { bottom: 30px; opacity: 1; } }
            @keyframes nexusFadeOut { from { bottom: 30px; opacity: 1; } to { bottom: 0; opacity: 0; } }
            @keyframes nexusShrink { from { width: 100%; } to { width: 0%; } }
        </style>

        <script>
        jQuery(document).ready(function($) {
            // Initialize WP Color Picker
            $('.nexus-color-picker').wpColorPicker();

            // Toggle custom color row based on selection
            $('#theme_color_select').on('change', function() {
                if ($(this).val() === 'custom') {
                    $('#custom_color_row').fadeIn(200);
                } else {
                    $('#custom_color_row').fadeOut(200);
                }
            }).trigger('change');

            // AJAX Save
            $('#nexus-admin-form').on('submit', function(e) {
                e.preventDefault();
                var $btn = $('#global-submit-btn input');
                $btn.val('Saving...').prop('disabled', true);

                var formData = $(this).serialize() + '&action=nexus_save_settings_ajax';

                $.post(ajaxurl, formData, function(response) {
                    $btn.val('Save All Settings').prop('disabled', false);
                    if(response.success) {
                        // Trigger Toast
                        var toast = $('#nexus-toast');
                        toast.removeClass('show'); // Reset animation
                        void toast[0].offsetWidth; // Trigger reflow
                        toast.addClass('show');
                    } else {
                        alert('Error: ' + response.data);
                    }
                });
            });
        });

        // Tab Switching Logic
        function switchNexusTab(evt, tabName) {
            evt.preventDefault();
            var contents = document.getElementsByClassName("tab-content");
            for (var i = 0; i < contents.length; i++) contents[i].style.display = "none";
            
            var links = document.getElementsByClassName("nav-tab");
            for (var i = 0; i < links.length; i++) links[i].className = links[i].className.replace(" nav-tab-active", "");
            
            document.getElementById('tab-' + tabName).style.display = "block";
            if(tabName === 'email') document.getElementById('tab-email-test').style.display = "block";
            
            if(tabName !== 'logs') {
                document.getElementById('global-submit-btn').style.display = "block";
            } else {
                document.getElementById('global-submit-btn').style.display = "none";
            }
            evt.currentTarget.className += " nav-tab-active";
        }

        function toggleNexusHistory(id) {
            var row = document.getElementById('hist-' + id);
            row.style.display = (row.style.display === 'none') ? 'table-row' : 'none';
        }

        // Bulk Delete Toggle
        document.getElementById('cb-select-all-1').addEventListener('click', function(e) {
            var checkboxes = document.querySelectorAll('input[name="bulk_delete[]"]');
            for (var i = 0; i < checkboxes.length; i++) checkboxes[i].checked = e.target.checked;
        });
        </script>
        <?php
    }
}