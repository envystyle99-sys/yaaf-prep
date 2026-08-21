/**
 * YAAF-Prep Test Timer Module
 * Advanced timer with pause/resume, warnings, and auto-submission
 */

class TestTimer {
    constructor(config = {}) {
        // Default configuration
        this.defaults = {
            totalTime: 3600, // Total time in seconds (60 minutes)
            warningTime: 300, // Show warning at 5 minutes
            dangerTime: 60, // Show danger at 1 minute
            updateInterval: 1000, // Update every second
            elementId: 'testTimer', // Default timer element ID
            onTimeUpdate: null, // Callback for time updates
            onWarning: null, // Callback for warning
            onDanger: null, // Callback for danger
            onComplete: null, // Callback when time's up
            autoSubmit: true, // Auto-submit when time expires
            allowPause: true, // Allow pausing the timer
            maxPauses: 3, // Maximum allowed pauses
            pauseDuration: 300 // Pause duration in seconds (5 minutes)
        };

        // Merge config with defaults
        this.config = { ...this.defaults, ...config };
        
        // Timer state
        this.state = {
            timeLeft: this.config.totalTime,
            isRunning: false,
            isPaused: false,
            startTime: null,
            pauseTime: null,
            pausesUsed: 0,
            totalPauseTime: 0,
            interval: null
        };

        // Bind methods
        this.start = this.start.bind(this);
        this.pause = this.pause.bind(this);
        this.resume = this.resume.bind(this);
        this.stop = this.stop.bind(this);
        this.reset = this.reset.bind(this);
        this.getFormattedTime = this.getFormattedTime.bind(this);
        this.updateDisplay = this.updateDisplay.bind(this);

        // Initialize
        this.init();
    }

    /**
     * Initialize the timer
     */
    init() {
        this.timerElement = document.getElementById(this.config.elementId);
        if (!this.timerElement) {
            console.warn(`Timer element with ID "${this.config.elementId}" not found. Creating one.`);
            this.createTimerElement();
        }

        this.createControls();
        this.updateDisplay();
        this.setupKeyboardShortcuts();
        this.setupVisibilityHandlers();
    }

    /**
     * Create timer element if it doesn't exist
     */
    createTimerElement() {
        this.timerElement = document.createElement('div');
        this.timerElement.id = this.config.elementId;
        this.timerElement.className = 'test-timer';
        this.timerElement.innerHTML = `
            <div class="timer-display">
                <span class="time">00:00:00</span>
                <span class="status"></span>
            </div>
            <div class="timer-progress">
                <div class="progress-bar"></div>
            </div>
        `;
        document.body.appendChild(this.timerElement);
    }

    /**
     * Create control buttons
     */
    createControls() {
        if (this.config.allowPause) {
            const controls = document.createElement('div');
            controls.className = 'timer-controls';
            controls.innerHTML = `
                <button class="btn btn-sm btn-outline-primary pause-btn" title="Pause Timer (Space)">
                    <i class="fas fa-pause"></i> Pause
                </button>
                <button class="btn btn-sm btn-outline-success resume-btn" style="display: none;" title="Resume Timer (Space)">
                    <i class="fas fa-play"></i> Resume
                </button>
                <button class="btn btn-sm btn-outline-warning add-time-btn" title="Add 5 Minutes (Alt+T)">
                    <i class="fas fa-plus"></i> Add Time
                </button>
                <span class="pause-count">
                    Pauses: <span class="count">0</span>/${this.config.maxPauses}
                </span>
            `;
            
            this.timerElement.appendChild(controls);

            // Add event listeners
            this.timerElement.querySelector('.pause-btn').addEventListener('click', this.pause);
            this.timerElement.querySelector('.resume-btn').addEventListener('click', this.resume);
            this.timerElement.querySelector('.add-time-btn').addEventListener('click', () => this.addTime(300));
        }
    }

    /**
     * Setup keyboard shortcuts
     */
    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Space to pause/resume (only when not in input/textarea)
            if (e.code === 'Space' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                e.preventDefault();
                if (this.state.isRunning && !this.state.isPaused) {
                    this.pause();
                } else if (this.state.isPaused) {
                    this.resume();
                }
            }

            // Alt+T to add time
            if (e.altKey && e.code === 'KeyT') {
                e.preventDefault();
                this.addTime(300); // Add 5 minutes
            }

            // Alt+R to reset
            if (e.altKey && e.code === 'KeyR') {
                e.preventDefault();
                this.reset();
            }
        });
    }

    /**
     * Handle visibility changes (tab switch)
     */
    setupVisibilityHandlers() {
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                // Tab switched away - show warning if timer is running
                if (this.state.isRunning && !this.state.isPaused) {
                    this.showTabSwitchWarning();
                }
            }
        });

        // Prevent right-click on timer
        this.timerElement.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            return false;
        });
    }

    /**
     * Show warning when user switches tabs
     */
    showTabSwitchWarning() {
        if (this.config.showTabWarning) {
            const warning = document.createElement('div');
            warning.className = 'alert alert-warning tab-warning';
            warning.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Warning:</strong> You switched away from the test. 
                Repeated tab switching may be flagged as suspicious behavior.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            // Insert at top of page
            document.body.insertBefore(warning, document.body.firstChild);
            
            // Auto-dismiss after 5 seconds
            setTimeout(() => {
                if (warning.parentNode) {
                    warning.remove();
                }
            }, 5000);
        }
    }

    /**
     * Start the timer
     */
    start() {
        if (this.state.isRunning) return;

        this.state.isRunning = true;
        this.state.startTime = Date.now();
        this.state.timeLeft = this.config.totalTime;

        this.interval = setInterval(() => {
            if (!this.state.isPaused) {
                this.state.timeLeft--;

                this.updateDisplay();

                // Check for warnings
                if (this.state.timeLeft === this.config.warningTime) {
                    this.triggerWarning();
                }

                if (this.state.timeLeft === this.config.dangerTime) {
                    this.triggerDanger();
                }

                // Check if time's up
                if (this.state.timeLeft <= 0) {
                    this.timeUp();
                }

                // Call update callback
                if (typeof this.config.onTimeUpdate === 'function') {
                    this.config.onTimeUpdate(this.state.timeLeft);
                }
            }
        }, this.config.updateInterval);

        this.updateButtonStates();
        this.saveToLocalStorage();
    }

    /**
     * Pause the timer
     */
    pause() {
        if (!this.state.isRunning || this.state.isPaused || this.state.pausesUsed >= this.config.maxPauses) {
            return;
        }

        this.state.isPaused = true;
        this.state.pauseTime = Date.now();
        this.state.pausesUsed++;

        // Update pause count display
        const pauseCount = this.timerElement.querySelector('.pause-count .count');
        if (pauseCount) {
            pauseCount.textContent = this.state.pausesUsed;
        }

        // Update button states
        const pauseBtn = this.timerElement.querySelector('.pause-btn');
        const resumeBtn = this.timerElement.querySelector('.resume-btn');
        if (pauseBtn && resumeBtn) {
            pauseBtn.style.display = 'none';
            resumeBtn.style.display = 'inline-block';
        }

        // Show pause notification
        this.showNotification('Timer Paused', 'You can resume when ready.', 'info');

        this.saveToLocalStorage();
    }

    /**
     * Resume the timer
     */
    resume() {
        if (!this.state.isPaused) return;

        const pauseDuration = Math.floor((Date.now() - this.state.pauseTime) / 1000);
        this.state.totalPauseTime += pauseDuration;
        this.state.isPaused = false;

        // Update button states
        const pauseBtn = this.timerElement.querySelector('.pause-btn');
        const resumeBtn = this.timerElement.querySelector('.resume-btn');
        if (pauseBtn && resumeBtn) {
            pauseBtn.style.display = 'inline-block';
            resumeBtn.style.display = 'none';
        }

        // Show resume notification
        this.showNotification('Timer Resumed', 'Time is running again!', 'success');

        this.saveToLocalStorage();
    }

    /**
     * Stop the timer
     */
    stop() {
        this.state.isRunning = false;
        this.state.isPaused = false;
        
        if (this.interval) {
            clearInterval(this.interval);
            this.interval = null;
        }

        this.updateButtonStates();
        this.clearLocalStorage();
    }

    /**
     * Reset the timer
     */
    reset() {
        this.stop();
        this.state.timeLeft = this.config.totalTime;
        this.state.pausesUsed = 0;
        this.state.totalPauseTime = 0;
        
        this.updateDisplay();
        this.updateButtonStates();
    }

    /**
     * Add time to the timer
     * @param {number} seconds - Seconds to add
     */
    addTime(seconds) {
        this.state.timeLeft += seconds;
        this.updateDisplay();
        
        this.showNotification(
            'Time Added', 
            `${seconds} seconds added to your timer.`, 
            'success'
        );
    }

    /**
     * Handle time up event
     */
    timeUp() {
        this.stop();
        
        // Update display to show time's up
        this.timerElement.classList.add('time-up');
        
        // Call completion callback
        if (typeof this.config.onComplete === 'function') {
            this.config.onComplete();
        }
        
        // Show time's up notification
        this.showNotification(
            'Time\'s Up!', 
            'The test time has expired.', 
            'danger'
        );
        
        // Auto-submit if enabled
        if (this.config.autoSubmit) {
            setTimeout(() => {
                this.autoSubmitTest();
            }, 2000);
        }
    }

    /**
     * Auto-submit the test
     */
    autoSubmitTest() {
        const submitBtn = document.querySelector('#submitTest, [type="submit"]');
        if (submitBtn) {
            this.showNotification(
                'Auto-Submitting', 
                'Your test is being submitted automatically...', 
                'warning'
            );
            
            setTimeout(() => {
                submitBtn.click();
            }, 1000);
        }
    }

    /**
     * Trigger warning callback
     */
    triggerWarning() {
        // Visual warning
        this.timerElement.classList.add('warning');
        
        // Audio warning (if allowed)
        this.playSound('warning');
        
        // Show notification
        this.showNotification(
            'Time Warning', 
            `Only ${Math.floor(this.config.warningTime/60)} minutes remaining!`, 
            'warning'
        );
        
        // Call callback
        if (typeof this.config.onWarning === 'function') {
            this.config.onWarning();
        }
    }

    /**
     * Trigger danger callback
     */
    triggerDanger() {
        // Visual danger
        this.timerElement.classList.add('danger');
        
        // Audio warning
        this.playSound('danger');
        
        // Show notification
        this.showNotification(
            'Final Warning', 
            'Less than 1 minute remaining!', 
            'danger'
        );
        
        // Call callback
        if (typeof this.config.onDanger === 'function') {
            this.config.onDanger();
        }
    }

    /**
     * Play notification sound
     * @param {string} type - Sound type (warning/danger)
     */
    playSound(type) {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.type = 'sine';
            oscillator.frequency.value = type === 'warning' ? 800 : 1200;
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.5);
        } catch (e) {
            console.log('Audio not supported or blocked by browser');
        }
    }

    /**
     * Show notification
     */
    showNotification(title, message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show notification`;
        notification.innerHTML = `
            <strong>${title}</strong> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 350px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }

    /**
     * Update the timer display
     */
    updateDisplay() {
        if (!this.timerElement) return;

        const timeDisplay = this.timerElement.querySelector('.time');
        const statusDisplay = this.timerElement.querySelector('.status');
        const progressBar = this.timerElement.querySelector('.progress-bar');
        
        if (timeDisplay) {
            timeDisplay.textContent = this.getFormattedTime();
        }
        
        if (statusDisplay) {
            if (this.state.isPaused) {
                statusDisplay.textContent = 'PAUSED';
                statusDisplay.className = 'status paused';
            } else if (this.state.isRunning) {
                statusDisplay.textContent = 'RUNNING';
                statusDisplay.className = 'status running';
            } else {
                statusDisplay.textContent = 'STOPPED';
                statusDisplay.className = 'status stopped';
            }
        }
        
        if (progressBar) {
            const percentage = (this.state.timeLeft / this.config.totalTime) * 100;
            progressBar.style.width = `${percentage}%`;
            
            // Update color based on time left
            if (percentage <= 10) {
                progressBar.className = 'progress-bar bg-danger';
            } else if (percentage <= 25) {
                progressBar.className = 'progress-bar bg-warning';
            } else {
                progressBar.className = 'progress-bar bg-primary';
            }
        }
        
        // Update document title
        this.updatePageTitle();
    }

    /**
     * Update page title with timer
     */
    updatePageTitle() {
        const timeStr = this.getFormattedTime();
        const baseTitle = document.title.replace(/\[\d+:\d+:\d+\]\s*/, '');
        
        if (this.state.isRunning && !this.state.isPaused) {
            document.title = `[${timeStr}] ${baseTitle}`;
        } else if (this.state.isPaused) {
            document.title = `[PAUSED] ${baseTitle}`;
        } else {
            document.title = baseTitle;
        }
    }

    /**
     * Get formatted time string
     * @returns {string} Formatted time (HH:MM:SS)
     */
    getFormattedTime() {
        const hours = Math.floor(this.state.timeLeft / 3600);
        const minutes = Math.floor((this.state.timeLeft % 3600) / 60);
        const seconds = this.state.timeLeft % 60;
        
        return [
            hours.toString().padStart(2, '0'),
            minutes.toString().padStart(2, '0'),
            seconds.toString().padStart(2, '0')
        ].join(':');
    }

    /**
     * Update control button states
     */
    updateButtonStates() {
        const pauseBtn = this.timerElement.querySelector('.pause-btn');
        const resumeBtn = this.timerElement.querySelector('.resume-btn');
        const addTimeBtn = this.timerElement.querySelector('.add-time-btn');
        
        if (pauseBtn) {
            pauseBtn.disabled = !this.state.isRunning || this.state.isPaused || 
                               this.state.pausesUsed >= this.config.maxPauses;
        }
        
        if (resumeBtn) {
            resumeBtn.disabled = !this.state.isPaused;
        }
        
        if (addTimeBtn) {
            addTimeBtn.disabled = !this.state.isRunning;
        }
    }

    /**
     * Save timer state to localStorage
     */
    saveToLocalStorage() {
        if (!this.config.persistState) return;
        
        const state = {
            timeLeft: this.state.timeLeft,
            isRunning: this.state.isRunning,
            isPaused: this.state.isPaused,
            startTime: this.state.startTime,
            pauseTime: this.state.pauseTime,
            pausesUsed: this.state.pausesUsed,
            totalPauseTime: this.state.totalPauseTime
        };
        
        localStorage.setItem('testTimerState', JSON.stringify(state));
    }

    /**
     * Load timer state from localStorage
     */
    loadFromLocalStorage() {
        if (!this.config.persistState) return;
        
        const saved = localStorage.getItem('testTimerState');
        if (saved) {
            try {
                const state = JSON.parse(saved);
                
                // Calculate elapsed time if timer was running
                if (state.isRunning && !state.isPaused && state.startTime) {
                    const elapsed = Math.floor((Date.now() - state.startTime) / 1000);
                    state.timeLeft = Math.max(0, state.timeLeft - elapsed);
                }
                
                // Apply saved state
                this.state = { ...this.state, ...state };
                this.updateDisplay();
                
            } catch (e) {
                console.error('Failed to load timer state:', e);
            }
        }
    }

    /**
     * Clear localStorage
     */
    clearLocalStorage() {
        localStorage.removeItem('testTimerState');
    }

    /**
     * Get current timer statistics
     * @returns {Object} Timer statistics
     */
    getStats() {
        return {
            timeLeft: this.state.timeLeft,
            isRunning: this.state.isRunning,
            isPaused: this.state.isPaused,
            pausesUsed: this.state.pausesUsed,
            totalPauseTime: this.state.totalPauseTime,
            elapsedTime: this.config.totalTime - this.state.timeLeft,
            percentageComplete: ((this.config.totalTime - this.state.timeLeft) / this.config.totalTime) * 100
        };
    }

    /**
     * Destroy timer and cleanup
     */
    destroy() {
        this.stop();
        this.clearLocalStorage();
        
        if (this.timerElement && this.timerElement.parentNode) {
            this.timerElement.remove();
        }
    }
}

/**
 * Initialize test timer with data attributes
 */
function initializeTestTimer() {
    const timerElements = document.querySelectorAll('[data-timer]');
    
    timerElements.forEach(element => {
        const config = {
            totalTime: parseInt(element.dataset.totalTime) || 3600,
            warningTime: parseInt(element.dataset.warningTime) || 300,
            dangerTime: parseInt(element.dataset.dangerTime) || 60,
            elementId: element.id || 'testTimer',
            autoSubmit: element.dataset.autoSubmit !== 'false',
            allowPause: element.dataset.allowPause !== 'false',
            maxPauses: parseInt(element.dataset.maxPauses) || 3
        };
        
        window.testTimer = new TestTimer(config);
        
        // Auto-start if specified
        if (element.dataset.autoStart === 'true') {
            setTimeout(() => window.testTimer.start(), 1000);
        }
    });
}

/**
 * Timer CSS (inject if not present)
 */
function injectTimerStyles() {
    if (!document.getElementById('timer-styles')) {
        const styles = `
            .test-timer {
                position: fixed;
                top: 70px;
                right: 20px;
                background: white;
                border: 2px solid #0d6efd;
                border-radius: 10px;
                padding: 15px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 1000;
                min-width: 250px;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            
            .timer-display {
                text-align: center;
                margin-bottom: 10px;
            }
            
            .timer-display .time {
                font-size: 1.8rem;
                font-weight: bold;
                font-family: 'Courier New', monospace;
                color: #0d6efd;
            }
            
            .timer-display .status {
                display: block;
                font-size: 0.8rem;
                text-transform: uppercase;
                letter-spacing: 1px;
                margin-top: 5px;
            }
            
            .status.running { color: #198754; }
            .status.paused { color: #ffc107; }
            .status.stopped { color: #6c757d; }
            
            .timer-progress {
                height: 8px;
                background: #e9ecef;
                border-radius: 4px;
                overflow: hidden;
                margin: 10px 0;
            }
            
            .timer-progress .progress-bar {
                height: 100%;
                transition: width 1s linear;
            }
            
            .timer-controls {
                display: flex;
                gap: 8px;
                flex-wrap: wrap;
                align-items: center;
                margin-top: 10px;
            }
            
            .pause-count {
                font-size: 0.85rem;
                color: #6c757d;
                margin-left: auto;
            }
            
            .pause-count .count {
                font-weight: bold;
            }
            
            .test-timer.warning {
                border-color: #ffc107;
                animation: pulse 1s infinite;
            }
            
            .test-timer.danger {
                border-color: #dc3545;
                animation: danger-pulse 0.5s infinite;
            }
            
            .test-timer.time-up {
                border-color: #dc3545;
                background-color: #fff5f5;
            }
            
            @keyframes pulse {
                0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.4); }
                70% { box-shadow: 0 0 0 10px rgba(255, 193, 7, 0); }
                100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); }
            }
            
            @keyframes danger-pulse {
                0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.4); }
                70% { box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); }
                100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
            }
            
            @media (max-width: 768px) {
                .test-timer {
                    position: static;
                    margin: 10px auto;
                    max-width: 100%;
                }
            }
        `;
        
        const styleElement = document.createElement('style');
        styleElement.id = 'timer-styles';
        styleElement.textContent = styles;
        document.head.appendChild(styleElement);
    }
}

// Auto-initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    injectTimerStyles();
    initializeTestTimer();
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = TestTimer;
}

// Make available globally
window.TestTimer = TestTimer;