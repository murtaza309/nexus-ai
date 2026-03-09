jQuery(document).ready(function($) {
    var $wrapper = $('#nexus-wrapper');
    var $chatWindow = $('#nexus-chat-window');
    var $icon = $('#nexus-icon');
    
    // Lead Capture Variables
    var leadName = '';
    var leadEmail = '';
    var leadPhone = '';
    
    // Toast Timer Variable
    var toastTimeout;

    // --- PREMIUM SYNTHESIZED SOUNDS (Web Audio API) ---
    var audioCtx = null;

    function initAudio() {
        if (!audioCtx) {
            var AudioContext = window.AudioContext || window.webkitAudioContext;
            if (AudioContext) {
                audioCtx = new AudioContext();
            }
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
    }

    function playSendSound() {
        initAudio();
        if (!audioCtx) return;
        var osc = audioCtx.createOscillator();
        var gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);

        osc.type = 'sine';
        osc.frequency.setValueAtTime(150, audioCtx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(400, audioCtx.currentTime + 0.1);
        
        gain.gain.setValueAtTime(0, audioCtx.currentTime);
        gain.gain.linearRampToValueAtTime(0.1, audioCtx.currentTime + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.15);

        osc.start(audioCtx.currentTime);
        osc.stop(audioCtx.currentTime + 0.15);
    }

    function playReceiveSound() {
        initAudio();
        if (!audioCtx) return;
        
        function playTone(freq, delay, duration) {
            var osc = audioCtx.createOscillator();
            var gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);

            osc.type = 'sine';
            osc.frequency.value = freq;

            var startTime = audioCtx.currentTime + delay;
            gain.gain.setValueAtTime(0, startTime);
            gain.gain.linearRampToValueAtTime(0.1, startTime + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, startTime + duration);

            osc.start(startTime);
            osc.stop(startTime + duration);
        }

        playTone(880, 0, 0.4);       
        playTone(659.25, 0.15, 0.6); 
    }

    // --- NEW: FETCH CHAT HISTORY FUNCTION ---
    function loadChatHistory(email) {
        // Show loading indicator
        $('#nexus-messages').html(
            '<div class="bot-msg" id="history-loading">' +
                '<div class="typing-container">' +
                    '<div class="typing-dots"><span></span><span></span><span></span></div>' +
                    '<span class="typing-text">Loading previous chat...</span>' +
                '</div>' +
            '</div>'
        );

        $.post(nexus_ajax.ajax_url, {
            action: 'nexus_get_history',
            nonce: nexus_ajax.nonce,
            email: email
        }, function(response) {
            $('#history-loading').remove();
            
            if (response.success && response.data && response.data.length > 0) {
                $('#nexus-messages').empty(); 
                
                // Greeting for loaded history
                $('#nexus-messages').append('<div class="bot-msg">Welcome back, ' + escapeHtml(leadName) + '! I have loaded your previous conversation. How can I help you today?</div>');
                
                // Render the historical bubbles
                response.data.forEach(function(chat) {
                    $('#nexus-messages').append('<div class="user-msg">' + escapeHtml(chat.user) + '</div>');
                    var formattedBot = formatMessage(chat.bot);
                    $('#nexus-messages').append('<div class="bot-msg">' + formattedBot + '</div>');
                });
                
                scrollToBottom();
            } else {
                // If no DB history is found, fallback to basic welcome
                $('#nexus-messages').empty();
                $('#nexus-messages').append('<div class="bot-msg">Welcome back, ' + escapeHtml(leadName) + '! How can I assist you today?</div>');
            }
        }).fail(function() {
            $('#history-loading').remove();
            $('#nexus-messages').empty();
            $('#nexus-messages').append('<div class="bot-msg">Welcome back, ' + escapeHtml(leadName) + '! How can I assist you today?</div>');
        });
    }

    // --- 1. INITIALIZATION & LOCAL STORAGE ---
    if (!nexus_ajax.is_logged_in) {
        var storedName = localStorage.getItem('nexus_lead_name');
        var storedEmail = localStorage.getItem('nexus_lead_email');
        var storedPhone = localStorage.getItem('nexus_lead_phone');

        if (storedName && storedEmail) {
            leadName = storedName;
            leadEmail = storedEmail;
            leadPhone = storedPhone;

            $('#nexus-lead-capture').hide();
            $('#nexus-chat-area').css('display', 'flex');
            
            // Trigger the AJAX History Fetch
            loadChatHistory(leadEmail);
        }
    } else {
        // If they are a logged-in WP user, load their history automatically
        leadName = nexus_ajax.user_name;
        leadEmail = nexus_ajax.user_email;
        loadChatHistory(leadEmail);
    }

    // --- 2. OPEN / CLOSE TOGGLE ---
    $('#nexus-icon').on('click', function() {
        initAudio(); 
        if ($chatWindow.is(':visible')) {
            $chatWindow.fadeOut(200);
            $icon.fadeIn(200);
            $wrapper.removeClass('nexus-chat-open');
            hideNexusToast(); 
        } else {
            $icon.fadeOut(200);
            $wrapper.addClass('nexus-chat-open');
            $chatWindow.css('display', 'flex').hide().fadeIn(200);
            scrollToBottom();
        }
    });

    $('#nexus-close').on('click', function() {
        $chatWindow.fadeOut(200);
        $icon.fadeIn(200);
        $wrapper.removeClass('nexus-chat-open');
        hideNexusToast();
    });

    // --- 3. AUTO-FORMAT PHONE NUMBER (US FORMAT) ---
    $('#nexus-user-phone').on('input', function(e) {
        var x = e.target.value.replace(/\D/g, '').match(/(\d{0,3})(\d{0,3})(\d{0,4})/);
        if (!x[1]) {
            e.target.value = '';
        } else if (!x[2]) {
            e.target.value = '(' + x[1];
        } else if (!x[3]) {
            e.target.value = '(' + x[1] + ')-(' + x[2];
        } else {
            e.target.value = '(' + x[1] + ')-(' + x[2] + ')-(' + x[3] + (x[3].length === 4 ? ')' : '');
        }
    });

    // --- 4. CUSTOM TOAST NOTIFICATION LOGIC ---
    function showNexusToast(errors) {
        var $toast = $('#nexus-frontend-toast');
        var $msgContainer = $('#nexus-frontend-toast-msg');
        
        var html = 'Please correct the following:<ul>';
        errors.forEach(function(error) {
            html += '<li>' + error + '</li>';
        });
        html += '</ul>';
        
        $msgContainer.html(html);
        
        $toast.removeClass('animate-progress show');
        void $toast[0].offsetWidth; 
        $toast.addClass('show animate-progress');

        clearTimeout(toastTimeout);
        toastTimeout = setTimeout(function() {
            hideNexusToast();
        }, 5000);
    }

    function hideNexusToast() {
        $('#nexus-frontend-toast').removeClass('show animate-progress');
        clearTimeout(toastTimeout);
    }

    $('#nexus-toast-close').on('click', function() {
        hideNexusToast();
    });

    // --- 5. LEAD CAPTURE FORM SUBMISSION ---
    $('#nexus-start-btn').on('click', function() {
        initAudio(); 
        var nameVal = $('#nexus-user-name').val().trim();
        var emailVal = $('#nexus-user-email').val().trim();
        var phoneVal = $('#nexus-user-phone').val().trim();
        
        var errors = [];

        if (nameVal === '') {
            errors.push('Name is required.');
        } else {
            var nameRegex = /^[A-Za-z\s]+$/;
            if (!nameRegex.test(nameVal)) {
                errors.push('Name can only contain letters.');
            }
        }

        if (emailVal === '') {
            errors.push('Email is required.');
        } else {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(emailVal)) {
                errors.push('Enter a valid email address.');
            }
        }

        if (phoneVal === '') {
            errors.push('Phone number is required.');
        } else if (phoneVal.length !== 18) {
            errors.push('Enter a complete 10-digit phone number.');
        }

        if (errors.length > 0) {
            showNexusToast(errors);
            return;
        }

        hideNexusToast();

        leadName = nameVal;
        leadEmail = emailVal;
        leadPhone = phoneVal;

        localStorage.setItem('nexus_lead_name', leadName);
        localStorage.setItem('nexus_lead_email', leadEmail);
        localStorage.setItem('nexus_lead_phone', leadPhone);

        $('#nexus-lead-capture').fadeOut(200, function() {
            $('#nexus-chat-area').fadeIn(200).css('display', 'flex');
            
            // Note: Since they just filled out the form, we assume they are starting fresh,
            // but we could also load chat history here if they use an existing email!
            loadChatHistory(leadEmail);
        });
    });

    // --- 6. SEND MESSAGE LOGIC ---
    function sendMessage() {
        var msg = $('#nexus-user-input').val().trim();
        if (msg === '') return;

        playSendSound();

        $('#nexus-messages').append('<div class="user-msg">' + escapeHtml(msg) + '</div>');
        $('#nexus-user-input').val('');
        scrollToBottom();

        var loadingId = 'loading-' + Date.now();
        $('#nexus-messages').append(
            '<div class="bot-msg" id="' + loadingId + '">' +
                '<div class="typing-container">' +
                    '<div class="typing-dots"><span></span><span></span><span></span></div>' +
                    '<span class="typing-text">Thinking...</span>' +
                '</div>' +
            '</div>'
        );
        scrollToBottom();

        $.post(nexus_ajax.ajax_url, {
            action: 'nexus_chat',
            nonce: nexus_ajax.nonce,
            message: msg,
            name: leadName,
            email: leadEmail,
            phone: leadPhone
        }, function(response) {
            $('#' + loadingId).remove();
            if (response.success) {
                var formatted = formatMessage(response.data);
                $('#nexus-messages').append('<div class="bot-msg">' + formatted + '</div>');
                playReceiveSound();
            } else {
                $('#nexus-messages').append('<div class="bot-msg" style="color:red;">Error: ' + response.data + '</div>');
            }
            scrollToBottom();
        }).fail(function() {
            $('#' + loadingId).remove();
            $('#nexus-messages').append('<div class="bot-msg" style="color:red;">Connection error. Please try again.</div>');
            scrollToBottom();
        });
    }

    // --- 7. FORMATTING & UTILS ---
    function formatMessage(text) {
        if (!text) return '';
        
        // Bold text
        let formatted = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        
        // Numbered lists
        formatted = formatted.replace(/^\s*(\d+)\.\s+(.*)$/gm, '<div class="chat-list-item"><span class="chat-list-num">$1.</span> $2</div>');
        
        // Bullet lists
        formatted = formatted.replace(/^\s*[\-\*]\s+(.*)$/gm, '<div class="chat-list-item">• $1</div>');
        
        // --- INTELLIGENT LINK-TO-BUTTON CONVERTER ---
        formatted = formatted.replace(/(https?:\/\/[^\s<]+[^<.,:;"')\]\s])/g, '<a href="$1" target="_blank" class="nexus-chat-action-btn">$1</a>');
        
        // Line breaks
        formatted = formatted.replace(/\n/g, '<br>');
        
        return formatted;
    }

    $('#nexus-send').on('click', sendMessage);
    $('#nexus-user-input').on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    function scrollToBottom() {
        var chatDiv = $('#nexus-messages');
        setTimeout(function() { chatDiv.scrollTop(chatDiv[0].scrollHeight); }, 50);
    }
    
    function escapeHtml(text) {
        return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    }
});