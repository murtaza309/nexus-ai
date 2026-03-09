<?php
/**
 * Public-facing functionality, AJAX handlers, and HTML rendering for Nexus AI.
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

class Nexus_AI_Public {

    public function enqueue_scripts() {
        // Enqueue styles and scripts
        wp_enqueue_style( 'nexus-ai-style', NEXUS_AI_PLUGIN_URL . 'assets/css/nexus-chat.css', array(), NEXUS_AI_VERSION );
        wp_enqueue_script( 'nexus-ai-script', NEXUS_AI_PLUGIN_URL . 'assets/js/nexus-chat.js', array('jquery'), NEXUS_AI_VERSION, true );
        
        $is_logged_in = is_user_logged_in();
        $current_user = wp_get_current_user();

        // Pass dynamic variables to our JavaScript
        wp_localize_script( 'nexus-ai-script', 'nexus_ajax', array(
            'ajax_url'     => admin_url( 'admin-ajax.php' ),
            'nonce'        => wp_create_nonce( 'nexus_ai_nonce' ),
            'is_logged_in' => $is_logged_in,
            'user_name'    => $is_logged_in ? $current_user->display_name : '',
            'user_email'   => $is_logged_in ? $current_user->user_email : ''
        ));

        // Generate dynamic CSS based on admin settings
        $this->generate_inline_css();
    }

    private function generate_inline_css() {
        $width = get_option( 'nexus_ai_widget_width', '360' );
        $height = get_option( 'nexus_ai_widget_height', '500' );
        $offset = get_option( 'nexus_ai_vertical_offset', '20' );
        $position = get_option( 'nexus_ai_position', 'right' );
        
        // Handle Theme Colors & Custom Hex
        $theme = get_option( 'nexus_ai_theme_color', 'default' );
        $custom_color = get_option( 'nexus_ai_custom_color', '#DF9F14' );

        $colors = array(
            'default' => '#333333',
            'blue'    => '#0052cc',
            'green'   => '#10b981',
            'purple'  => '#6b21a8',
            'gold'    => '#DF9F14',
            'custom'  => $custom_color
        );
        $primary_color = isset( $colors[$theme] ) ? $colors[$theme] : $colors['default'];

        $pos_css = ( $position === 'left' ) ? "left: 20px;" : "right: 20px;";

        $custom_css = "
            :root {
                --nexus-primary: {$primary_color};
                --nexus-width: {$width}px;
                --nexus-height: {$height}px;
            }
            #nexus-wrapper {
                bottom: {$offset}px !important;
                {$pos_css}
            }
        ";
        wp_add_inline_style( 'nexus-ai-style', $custom_css );
    }

    public function render_chat_widget() {
        $header_text = get_option( 'nexus_ai_header_text', 'Nexus AI Support' );
        $help_text = get_option( 'nexus_ai_help_text', 'Need Help??' );
        $custom_icon = get_option( 'nexus_ai_icon_url' );
        $icon_src = ! empty( $custom_icon ) ? esc_url( $custom_icon ) : NEXUS_AI_PLUGIN_URL . 'assets/images/default-icon.png';
        
        $is_logged_in = is_user_logged_in();
        
        ?>
        <div id="nexus-wrapper">
            <div id="nexus-chat-window">
                <div id="nexus-header">
                    <div class="nexus-header-info">
                        <span class="nexus-title"><?php echo esc_html( $header_text ); ?></span>
                        <span class="nexus-status"><span class="nexus-status-dot"></span> Online</span>
                    </div>
                    <span id="nexus-close">&times;</span>
                </div>
                
                <div id="nexus-lead-capture" style="display: <?php echo $is_logged_in ? 'none' : 'flex'; ?>;">
                    <div class="nexus-lead-inner">
                        <p>Please enter your details to start the chat:</p>
                        <input type="text" id="nexus-user-name" placeholder="Your Name" required>
                        <input type="email" id="nexus-user-email" placeholder="Your Email" required>
                        <input type="tel" id="nexus-user-phone" placeholder="(xxx)-(xxx)-(xxxx)" required maxlength="18">
                        <button id="nexus-start-btn">Start Chat</button>
                    </div>
                </div>

                <div id="nexus-chat-area" style="display: <?php echo $is_logged_in ? 'flex' : 'none'; ?>;">
                    <div id="nexus-messages">
                        <div class="bot-msg">
                            <?php 
                            if ( $is_logged_in ) {
                                $current_user = wp_get_current_user();
                                echo "Hello " . esc_html( $current_user->display_name ) . "! How can I assist you today?";
                            } else {
                                echo "Hello! How can I assist you today?";
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div id="nexus-input-area">
                        <input type="text" id="nexus-user-input" placeholder="Type your message..." autocomplete="off">
                        <button id="nexus-send">➤</button>
                    </div>
                </div>
            </div>

            <div class="nexus-help-bubble"><?php echo esc_html( $help_text ); ?></div>

            <div id="nexus-icon">
                <img src="<?php echo $icon_src; ?>" alt="Chat Icon">
            </div>

            <div id="nexus-frontend-toast">
                <div class="nexus-toast-header">
                    <span class="nexus-toast-title">Action Required</span>
                    <span id="nexus-toast-close">&times;</span>
                </div>
                <div id="nexus-frontend-toast-msg"></div>
                <div id="nexus-frontend-toast-progress"></div>
            </div>
        </div>
        <?php
    }

    public function handle_chat_request() {
        check_ajax_referer( 'nexus_ai_nonce', 'nonce' );
        
        $user_msg = sanitize_text_field( $_POST['message'] );
        
        // --- SECURE DATA HANDLING: Bypass JS data if logged in ---
        if ( is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $user_name = $current_user->display_name;
            $user_email = $current_user->user_email;
            $user_phone = 'Logged In User'; // Skip phone for logged in users
            $current_user_id = $current_user->ID;
        } else {
            $user_name = sanitize_text_field( $_POST['name'] );
            $user_email = sanitize_email( $_POST['email'] );
            $user_phone = sanitize_text_field( $_POST['phone'] );
            $current_user_id = 0;
        }

        if ( empty( $user_msg ) || empty( $user_email ) ) {
            wp_send_json_error( 'Invalid data provided.' );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'nexus_ai_chat_logs';
        
        // --- 1. EMAIL ALERT (Lead Notification) ---
        $enable_notify = get_option( 'nexus_ai_enable_notify', '0' );
        if ( $enable_notify === '1' ) {
            $last_time = $wpdb->get_var( $wpdb->prepare(
                "SELECT time FROM $table_name WHERE user_email = %s ORDER BY time DESC LIMIT 1",
                $user_email
            ));
            
            if ( ! $last_time || ( strtotime( current_time('mysql') ) - strtotime( $last_time ) > 3600 ) ) {
                $notify_to = get_option( 'nexus_ai_notify_email', get_option('admin_email') );
                $subject = 'New Lead via Nexus AI: ' . $user_name;
                $body = "New chat started.\n\nName: $user_name\nEmail: $user_email\nPhone: $user_phone\n\nInitial Message:\n$user_msg";
                @wp_mail( $notify_to, $subject, $body );
            }
        }

        // --- 2. BUILD AI CONTEXT ---
        $kb_text = get_option( 'nexus_ai_kb', '' );
        $guardrails = get_option( 'nexus_ai_guardrails', '' );
        
        $history = $wpdb->get_results( $wpdb->prepare(
            "SELECT message, response FROM $table_name WHERE user_email = %s ORDER BY time DESC LIMIT 6",
            $user_email
        ));
        
        $api_messages = [];
        $system_content = "You are a helpful support agent. \n\nKNOWLEDGE BASE:\n" . $kb_text . "\n\nCRITICAL RULES (GUARDRAILS):\n" . $guardrails;
        $api_messages[] = ['role' => 'system', 'content' => $system_content];
        
        if ( $history ) {
            $history = array_reverse( $history );
            foreach ( $history as $chat ) {
                $api_messages[] = ['role' => 'user', 'content' => $chat->message];
                $clean_response = preg_replace('/ \[\s*Key \d+\s*\]$/', '', $chat->response);
                $api_messages[] = ['role' => 'assistant', 'content' => $clean_response];
            }
        }
        
        $api_messages[] = ['role' => 'user', 'content' => $user_msg];
        
        // --- 3. FAILOVER API LOGIC ---
        $keys_config = [];
        for ( $i = 1; $i <= 5; $i++ ) {
            $key = trim( get_option( "nexus_ai_api_key_$i" ) );
            if ( ! empty( $key ) ) {
                $keys_config[] = ['id' => $i, 'key' => $key];
            }
        }

        if ( empty( $keys_config ) ) {
            wp_send_json_success( "Error: API keys are not configured in the admin dashboard." );
        }

        shuffle( $keys_config ); 
        $bot_reply = "I apologize, our connection is currently experiencing difficulties.";
        $used_key_label = "None"; 

        foreach ( $keys_config as $key_data ) {
            $api_token = $key_data['key'];
            $key_id = $key_data['id'];

            $response = wp_remote_post( 'https://api.groq.com/openai/v1/chat/completions', [
                'headers' => ['Authorization' => 'Bearer ' . $api_token, 'Content-Type' => 'application/json'],
                'body' => wp_json_encode([
                    'model' => 'llama-3.3-70b-versatile',
                    'messages' => $api_messages
                ]),
                'timeout' => 25
            ]);

            if ( ! is_wp_error( $response ) ) {
                $code = wp_remote_retrieve_response_code( $response );
                if ( $code === 200 ) {
                    $body = json_decode( wp_remote_retrieve_body( $response ), true );
                    $bot_reply = $body['choices'][0]['message']['content'] ?? 'Error processing response.';
                    $used_key_label = "Key " . $key_id; 
                    break;
                }
            }
        }

        // --- 4. SAVE TO DB ---
        $log_reply = $bot_reply . " [" . $used_key_label . "]";

        $wpdb->insert(
            $table_name,
            array(
                'user_id'    => $current_user_id,
                'user_email' => $user_email,
                'user_name'  => $user_name,
                'user_phone' => $user_phone,
                'message'    => $user_msg,
                'response'   => $log_reply,
                'time'       => current_time( 'mysql' )
            )
        );

        wp_send_json_success( $bot_reply );
    }

    // --- NEW: FETCH CHAT HISTORY ON RETURN ---
    public function get_chat_history() {
        check_ajax_referer( 'nexus_ai_nonce', 'nonce' );
        
        if ( is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $user_email = $current_user->user_email;
        } else {
            $user_email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        }

        if ( empty( $user_email ) ) {
            wp_send_json_error( 'No email provided.' );
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'nexus_ai_chat_logs';

        // Fetch the last 20 messages for this specific user
        $history = $wpdb->get_results( $wpdb->prepare(
            "SELECT message, response FROM $table_name WHERE user_email = %s ORDER BY time DESC LIMIT 20",
            $user_email
        ));

        $formatted_history = [];
        
        if ( $history ) {
            $history = array_reverse( $history ); // Ensure chronological order for the front-end
            foreach ( $history as $chat ) {
                // Strip the internal API key labels before showing the user
                $clean_response = preg_replace('/ \[\s*Key \d+\s*\]$/', '', $chat->response);
                
                $formatted_history[] = [
                    'user' => $chat->message,
                    'bot'  => $clean_response
                ];
            }
        }

        wp_send_json_success( $formatted_history );
    }
}