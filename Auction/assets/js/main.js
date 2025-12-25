// Real-Time Auction System - Complete Vanilla JavaScript
// Handles AJAX polling for bidding, chat, countdown timers, form validation
// No frameworks, pure JS for production-ready performance

document.addEventListener('DOMContentLoaded', function() {
    console.log('Auction system loaded - Real-time features initialized');

    // Assume window.currentUserId is set by PHP in pages that need it (e.g., <script>window.currentUserId = <?php echo $_SESSION['user_id']; ?>;</script>)
    // For chat and bidding pages

    // Global AJAX function with error handling
    function makeAjaxRequest(url, method = 'GET', data = null, callback) {
        const xhr = new XMLHttpRequest();
        xhr.open(method, url, true);
        const contentType = data ? 'application/x-www-form-urlencoded' : 'application/json';
        xhr.setRequestHeader('Content-Type', contentType);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        callback(JSON.parse(xhr.responseText));
                    } catch (e) {
                        console.error('JSON Parse Error:', e);
                        showAlert('Error parsing response.', 'error');
                    }
                } else {
                    console.error('AJAX Error:', xhr.status, xhr.responseText);
                    showAlert('Error loading data. Please refresh.', 'error');
                }
            }
        };
        if (data) {
            xhr.send(new URLSearchParams(data));
        } else {
            xhr.send();
        }
    }

    // Show alerts with animation
    function showAlert(message, type = 'success') {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.textContent = message;
        alertDiv.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 1000; max-width: 300px; padding: 15px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);';
        document.body.appendChild(alertDiv);
        // Animate in
        alertDiv.style.opacity = '0';
        alertDiv.style.transform = 'translateX(100%)';
        setTimeout(() => {
            alertDiv.style.transition = 'all 0.3s ease';
            alertDiv.style.opacity = '1';
            alertDiv.style.transform = 'translateX(0)';
        }, 100);
        setTimeout(() => {
            alertDiv.style.opacity = '0';
            alertDiv.style.transform = 'translateX(100%)';
            setTimeout(() => alertDiv.remove(), 300);
        }, 5000);
    }

    // Countdown timer for auctions
    function startCountdown(endTimeElement, displayElement) {
        const endTime = new Date(endTimeElement.dataset.endTime).getTime();
        const updateTimer = setInterval(() => {
            const now = new Date().getTime();
            const distance = endTime - now;

            if (distance < 0) {
                clearInterval(updateTimer);
                displayElement.innerHTML = '<span class="status-badge status-closed">Auction Ended</span>';
                if (displayElement.parentElement) {
                    displayElement.parentElement.style.opacity = '0.7';
                }
                return;
            }

            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            let timeStr = '';
            if (days > 0) timeStr += `${days}d `;
            timeStr += `${hours.toString().padStart(2, '0')}h ${minutes.toString().padStart(2, '0')}m ${seconds.toString().padStart(2, '0')}s`;
            displayElement.innerHTML = `<span class="countdown-text">${timeStr}</span>`;
        }, 1000);
    }

    // Initialize countdowns on auction pages
    const countdownElements = document.querySelectorAll('[data-end-time]');
    countdownElements.forEach(el => {
        const displayEl = el.nextElementSibling || el.parentElement.querySelector('.time-display');
        if (displayEl) startCountdown(el, displayEl);
    });

    // Real-time bidding polling on auction details page
    const auctionDetail = document.querySelector('.auction-detail-container');
    if (auctionDetail) {
        const auctionId = auctionDetail.dataset.auctionId;
        let pollInterval;

        function pollAuctionUpdates() {
            makeAjaxRequest(`../buyer/get_auction_updates.php?id=${auctionId}`, 'GET', null, function(data) {
                if (data.success) {
                    // Update current price
                    const priceEl = document.getElementById('current-price');
                    if (priceEl) {
                        priceEl.textContent = `$${data.current_price.toFixed(2)}`;
                        priceEl.dataset.minBid = data.current_price + data.bid_increment;
                    }

                    // Update bid count
                    const bidCountEl = document.getElementById('bid-count');
                    if (bidCountEl) bidCountEl.textContent = data.bid_count;

                    // Update time left
                    const timeEl = document.getElementById('time-left');
                    if (timeEl) timeEl.innerHTML = data.time_remaining;

                    // Update highest bidder
                    const bidderEl = document.getElementById('highest-bidder');
                    if (bidderEl && data.highest_bidder_name) bidderEl.textContent = data.highest_bidder_name;

                    // Reload bid history if new bids
                    if (data.new_bids) {
                        loadBidHistory(auctionId);
                    }

                    // Check if auction ended
                    if (data.ended) {
                        const bidForm = document.getElementById('bid-form');
                        const endedMsg = document.getElementById('auction-ended');
                        if (bidForm) bidForm.style.display = 'none';
                        if (endedMsg) endedMsg.style.display = 'block';
                        if (pollInterval) clearInterval(pollInterval);
                        showAlert('Auction has ended!', 'warning');
                    }
                }
            });
        }

        // Start polling every 5 seconds
        pollInterval = setInterval(pollAuctionUpdates, AUCTION_REFRESH_INTERVAL || 5000);
        pollAuctionUpdates(); // Initial load
    }

    // Bid submission with validation
    const bidForm = document.getElementById('bid-form');
    if (bidForm) {
        bidForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const bidAmountInput = document.getElementById('bid-amount');
            const bidAmount = parseFloat(bidAmountInput.value);
            const auctionId = bidForm.dataset.auctionId;
            const currentPrice = parseFloat(document.getElementById('current-price').dataset.minBid || 0);
            const increment = parseFloat(document.getElementById('bid-increment').dataset.increment || 1);

            if (!bidAmount || bidAmount <= currentPrice || (bidAmount - currentPrice) < increment) {
                showAlert(`Bid must be at least $${(currentPrice + increment).toFixed(2)}`, 'error');
                return;
            }

            // Show loading
            const submitBtn = bidForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="loading"></span> Placing Bid...';
            submitBtn.disabled = true;

            makeAjaxRequest('../buyer/place_bid.php', 'POST', { auction_id: auctionId, amount: bidAmount }, function(data) {
                if (data.success) {
                    showAlert('Bid placed successfully!', 'success');
                    bidAmountInput.value = '';
                    // Trigger immediate update
                    if (typeof pollAuctionUpdates === 'function') pollAuctionUpdates();
                } else {
                    showAlert(data.message || 'Bid failed. Please try again.', 'error');
                }
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }

    // Load bid history
    function loadBidHistory(auctionId) {
        makeAjaxRequest(`../buyer/get_bid_history.php?id=${auctionId}`, 'GET', null, function(data) {
            const historyEl = document.getElementById('bid-history');
            if (historyEl && data.bids) {
                historyEl.innerHTML = data.bids.map(bid => `
                    <div class="bidder-item">
                        <span>${bid.user_name || 'Anonymous'}</span>
                        <span class="bid-amount">$${bid.amount.toFixed(2)}</span>
                        <span class="bid-time">${new Date(bid.bid_time).toLocaleString()}</span>
                    </div>
                `).join('');
            } else if (historyEl) {
                historyEl.innerHTML = '<p class="no-results">No bids yet.</p>';
            }
        });
    }

    const bidHistoryContainer = document.getElementById('bid-history');
    if (bidHistoryContainer) {
        const auctionId = new URLSearchParams(window.location.search).get('id');
        if (auctionId) loadBidHistory(auctionId);
    }

    // Real-time chat polling on chat page
    const chatContainer = document.querySelector('.chat-container');
    if (chatContainer && window.currentUserId) {
        const chatId = chatContainer.dataset.chatId;
        let chatPollInterval;

        function pollChatMessages() {
            makeAjaxRequest(`../buyer/get_messages.php?chat_id=${chatId}`, 'GET', null, function(data) {
                if (data.success && data.messages) {
                    const messagesEl = document.getElementById('messages-list');
                    if (messagesEl) {
                        messagesEl.innerHTML = data.messages.map(msg => `
                            <div class="message ${msg.sender_id === window.currentUserId ? 'sent' : 'received'}">
                                <div>${escapeHtml(msg.message)}</div>
                                <div class="message-time">${new Date(msg.sent_at).toLocaleString()}</div>
                            </div>
                        `).join('');
                        messagesEl.scrollTop = messagesEl.scrollHeight;
                    }
                }
            });
        }

        // Start polling every 3 seconds
        chatPollInterval = setInterval(pollChatMessages, CHAT_REFRESH_INTERVAL || 3000);
        pollChatMessages(); // Initial load
    }

    // Chat message submission
    const chatForm = document.getElementById('chat-form');
    if (chatForm && window.currentUserId) {
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const messageInput = document.getElementById('message-input');
            const message = messageInput.value.trim();
            const chatId = chatForm.dataset.chatId;

            if (!message) return;

            // Show loading
            const submitBtn = chatForm.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="loading"></span> Sending...';

            makeAjaxRequest('../buyer/send_message.php', 'POST', { chat_id: chatId, message: message }, function(data) {
                if (data.success) {
                    messageInput.value = '';
                    // Trigger poll for update
                    if (typeof pollChatMessages === 'function') pollChatMessages();
                } else {
                    showAlert(data.message || 'Message failed to send.', 'error');
                }
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }

    // Multiple image upload preview
    const fileInput = document.getElementById('auction-images');
    const previewContainer = document.getElementById('image-preview');
    if (fileInput && previewContainer) {
        fileInput.addEventListener('change', function(e) {
            previewContainer.innerHTML = '';
            const files = Array.from(e.target.files);
            if (files.length > 5) { // Limit to 5 images
                showAlert('Maximum 5 images allowed.', 'error');
                return;
            }
            files.forEach(file => {
                if (file.type.startsWith('image/') && file.size <= MAX_FILE_SIZE) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const imgWrapper = document.createElement('div');
                        imgWrapper.style.cssText = 'position: relative; display: inline-block; margin: 5px;';
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.style.cssText = 'width: 100px; height: 100px; object-fit: cover; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);';
                        const removeBtn = document.createElement('button');
                        removeBtn.innerHTML = '&times;';
                        removeBtn.style.cssText = 'position: absolute; top: -5px; right: -5px; background: #dc3545; color: #fff; border: none; border-radius: 50%; width: 20px; height: 20px; cursor: pointer; font-size: 12px;';
                        removeBtn.onclick = () => imgWrapper.remove();
                        imgWrapper.appendChild(img);
                        imgWrapper.appendChild(removeBtn);
                        previewContainer.appendChild(imgWrapper);
                    };
                    reader.readAsDataURL(file);
                } else {
                    showAlert('Invalid file type or size. Only images up to 5MB.', 'error');
                }
            });
        });

        // Drag and drop support
        const uploadArea = document.getElementById('upload-area');
        if (uploadArea) {
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                uploadArea.addEventListener(eventName, preventDefaults, false);
            });
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            ['dragenter', 'dragover'].forEach(eventName => {
                uploadArea.addEventListener(eventName, highlight, false);
            });
            ['dragleave', 'drop'].forEach(eventName => {
                uploadArea.addEventListener(eventName, unhighlight, false);
            });
            function highlight(e) {
                uploadArea.classList.add('dragover');
            }
            function unhighlight(e) {
                uploadArea.classList.remove('dragover');
            }
            uploadArea.addEventListener('drop', handleDrop, false);
            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                fileInput.files = files;
                fileInput.dispatchEvent(new Event('change'));
            }
        }
    }

    // Form validation helper
    function validateForm(formId, customRules = {}) {
        const form = document.getElementById(formId);
        if (form) {
            form.addEventListener('submit', function(e) {
                let valid = true;
                const requiredFields = form.querySelectorAll('[required]');
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        field.style.borderColor = '#dc3545';
                        field.style.boxShadow = '0 0 0 2px rgba(220,53,69,0.2)';
                        valid = false;
                    } else {
                        field.style.borderColor = '#28a745';
                        field.style.boxShadow = '0 0 0 2px rgba(40,167,69,0.2)';
                    }
                });

                // Custom rules (e.g., email, password match)
                if (customRules.email) {
                    const email = form.querySelector('#email').value;
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(email)) {
                        showAlert('Please enter a valid email.', 'error');
                        valid = false;
                    }
                }

                if (customRules.passwordMatch) {
                    const pass1 = form.querySelector('#password').value;
                    const pass2 = form.querySelector('#confirm_password').value;
                    if (pass1 !== pass2) {
                        showAlert('Passwords do not match.', 'error');
                        valid = false;
                    }
                }

                if (!valid) {
                    e.preventDefault();
                    showAlert('Please fill all required fields correctly.', 'error');
                }
            });

            // Real-time validation on input
            requiredFields.forEach(field => {
                field.addEventListener('blur', function() {
                    if (this.value.trim()) {
                        this.style.borderColor = '#28a745';
                    }
                });
            });
        }
    }

    // Initialize validation on all forms with custom rules
    validateForm('register-form', { email: true, passwordMatch: true });
    validateForm('login-form', { email: true });
    validateForm('create-auction-form');
    validateForm('bid-form');
    validateForm('chat-form');

    // Mobile menu toggle for sidebar
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const sidebar = document.querySelector('.sidebar');
    if (mobileMenuBtn && sidebar) {
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            document.body.classList.toggle('sidebar-open');
        });

        // Close on outside click
        document.addEventListener('click', function(e) {
            if (!sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                sidebar.classList.remove('active');
                document.body.classList.remove('sidebar-open');
            }
        });
    }

    // Smooth scrolling for internal links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Auto-refresh for dashboard every 30s (optional)
    if (document.querySelector('.dashboard-grid')) {
        setInterval(() => {
            location.reload(); // Or AJAX update stats
        }, 30000);
    }

    // Utility: Escape HTML to prevent XSS
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});

// Global constants (set by PHP if needed)
const AUCTION_REFRESH_INTERVAL = 5000;
const CHAT_REFRESH_INTERVAL = 3000;
const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
