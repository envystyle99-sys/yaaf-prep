/**
 * YAAF-Prep AI Explanation System
 * Interactive AI-powered question explanations and analysis
 */

class AIExplain {
    constructor(config = {}) {
        // Default configuration
        this.defaults = {
            apiEndpoint: '/api/ai/explain',
            apiKey: null,
            useMock: true, // Use mock data for demo
            animationSpeed: 300,
            theme: 'light',
            language: 'en',
            showConfidence: true,
            showSources: true,
            allowFeedback: true,
            maxExplanationLength: 500,
            enableVoice: false,
            voiceSpeed: 1.0
        };

        // Merge config with defaults
        this.config = { ...this.defaults, ...config };

        // State
        this.state = {
            isExplaining: false,
            currentQuestionId: null,
            explanations: {},
            voiceEnabled: false,
            speechSynthesis: null
        };

        // Initialize speech synthesis if available
        if ('speechSynthesis' in window) {
            this.state.speechSynthesis = window.speechSynthesis;
        }

        // Bind methods
        this.explainQuestion = this.explainQuestion.bind(this);
        this.generateExplanation = this.generateExplanation.bind(this);
        this.displayExplanation = this.displayExplanation.bind(this);
        this.voiceExplain = this.voiceExplain.bind(this);
        this.stopVoice = this.stopVoice.bind(this);
        this.askFollowup = this.askFollowup.bind(this);
        this.rateExplanation = this.rateExplanation.bind(this);
        this.saveExplanation = this.saveExplanation.bind(this);

        // Initialize
        this.init();
    }

    /**
     * Initialize the AI explain system
     */
    init() {
        this.injectStyles();
        this.setupEventListeners();
        this.loadSavedExplanations();
    }

    /**
     * Inject required CSS styles
     */
    injectStyles() {
        if (!document.getElementById('ai-explain-styles')) {
            const styles = `
                .ai-explain-container {
                    position: relative;
                    margin: 20px 0;
                }
                
                .ai-explain-btn {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 25px;
                    cursor: pointer;
                    font-weight: 600;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    transition: all 0.3s ease;
                    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
                }
                
                .ai-explain-btn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
                }
                
                .ai-explain-btn:disabled {
                    opacity: 0.6;
                    cursor: not-allowed;
                    transform: none;
                }
                
                .ai-explanation-modal {
                    position: fixed;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    background: white;
                    border-radius: 15px;
                    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                    z-index: 9999;
                    width: 90%;
                    max-width: 600px;
                    max-height: 80vh;
                    overflow: hidden;
                    display: none;
                }
                
                .ai-explanation-modal.active {
                    display: block;
                    animation: modalSlideIn 0.3s ease;
                }
                
                @keyframes modalSlideIn {
                    from {
                        opacity: 0;
                        transform: translate(-50%, -60%);
                    }
                    to {
                        opacity: 1;
                        transform: translate(-50%, -50%);
                    }
                }
                
                .modal-header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 20px;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }
                
                .modal-header h3 {
                    margin: 0;
                    font-size: 1.4rem;
                }
                
                .modal-close {
                    background: none;
                    border: none;
                    color: white;
                    font-size: 1.5rem;
                    cursor: pointer;
                    padding: 0;
                    width: 30px;
                    height: 30px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 50%;
                    transition: background 0.3s;
                }
                
                .modal-close:hover {
                    background: rgba(255,255,255,0.2);
                }
                
                .modal-body {
                    padding: 25px;
                    max-height: 60vh;
                    overflow-y: auto;
                }
                
                .explanation-content {
                    line-height: 1.6;
                }
                
                .explanation-step {
                    margin-bottom: 20px;
                    padding-bottom: 20px;
                    border-bottom: 1px solid #eee;
                }
                
                .explanation-step:last-child {
                    border-bottom: none;
                }
                
                .step-number {
                    display: inline-block;
                    width: 30px;
                    height: 30px;
                    background: #667eea;
                    color: white;
                    border-radius: 50%;
                    text-align: center;
                    line-height: 30px;
                    margin-right: 10px;
                    font-weight: bold;
                }
                
                .step-title {
                    font-weight: 600;
                    color: #333;
                    margin-bottom: 8px;
                }
                
                .step-content {
                    color: #555;
                    margin-left: 40px;
                }
                
                .confidence-meter {
                    margin: 15px 0;
                    padding: 10px;
                    background: #f8f9fa;
                    border-radius: 8px;
                }
                
                .confidence-label {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 5px;
                }
        
                .confidence-bar {
                    height: 8px;
                    background: #e9ecef;
                    border-radius: 4px;
                    overflow: hidden;
                }
                
                .confidence-fill {
                    height: 100%;
                    background: linear-gradient(90deg, #20c997, #198754);
                    border-radius: 4px;
                    transition: width 1s ease;
                }
                
                .sources-section {
                    margin-top: 20px;
                    padding-top: 20px;
                    border-top: 1px solid #eee;
                }
                
                .source-item {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    margin-bottom: 10px;
                    padding: 8px;
                    background: #f8f9fa;
                    border-radius: 6px;
                }
                
                .source-icon {
                    color: #667eea;
                }
                
                .modal-footer {
                    padding: 15px 25px;
                    background: #f8f9fa;
                    border-top: 1px solid #eee;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }
                
                .feedback-buttons {
                    display: flex;
                    gap: 10px;
                }
                
                .feedback-btn {
                    padding: 8px 16px;
                    border: none;
                    border-radius: 20px;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    transition: all 0.3s;
                }
                
                .feedback-btn.like {
                    background: #d1e7dd;
                    color: #0f5132;
                }
                
                .feedback-btn.dislike {
                    background: #f8d7da;
                    color: #842029;
                }
                
                .feedback-btn:hover {
                    transform: translateY(-2px);
                }
                
                .voice-controls {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }
                
                .voice-btn {
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    border: none;
                    background: #0d6efd;
                    color: white;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    transition: all 0.3s;
                }
                
                .voice-btn:hover {
                    background: #0b5ed7;
                    transform: scale(1.1);
                }
                
                .voice-btn.active {
                    background: #dc3545;
                    animation: pulse 1.5s infinite;
                }
                
                @keyframes pulse {
                    0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.4); }
                    70% { box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); }
                    100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
                }
                
                .ai-loading {
                    text-align: center;
                    padding: 40px;
                }
                
                .ai-loading-spinner {
                    width: 40px;
                    height: 40px;
                    border: 4px solid #f3f3f3;
                    border-top: 4px solid #667eea;
                    border-radius: 50%;
                    animation: spin 1s linear infinite;
                    margin: 0 auto 20px;
                }
                
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
                
                .ai-thinking {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    margin: 20px 0;
                    padding: 15px;
                    background: #f8f9fa;
                    border-radius: 10px;
                }
                
                .thinking-dots {
                    display: flex;
                    gap: 4px;
                }
                
                .thinking-dots span {
                    width: 8px;
                    height: 8px;
                    background: #667eea;
                    border-radius: 50%;
                    animation: bounce 1.4s infinite ease-in-out;
                }
                
                .thinking-dots span:nth-child(1) { animation-delay: -0.32s; }
                .thinking-dots span:nth-child(2) { animation-delay: -0.16s; }
                
                @keyframes bounce {
                    0%, 80%, 100% { transform: scale(0); }
                    40% { transform: scale(1); }
                }
                
                .followup-section {
                    margin-top: 25px;
                }
                
                .followup-input {
                    width: 100%;
                    padding: 12px;
                    border: 2px solid #dee2e6;
                    border-radius: 8px;
                    margin-bottom: 10px;
                    font-size: 1rem;
                }
                
                .followup-input:focus {
                    outline: none;
                    border-color: #667eea;
                }
                
                .followup-btn {
                    background: #6c757d;
                    color: white;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 20px;
                    cursor: pointer;
                }
                
                .followup-response {
                    margin-top: 15px;
                    padding: 15px;
                    background: #e7f1ff;
                    border-radius: 8px;
                    animation: fadeIn 0.5s ease;
                }
                
                @keyframes fadeIn {
                    from { opacity: 0; transform: translateY(10px); }
                    to { opacity: 1; transform: translateY(0); }
                }
                
                .dark-theme .ai-explanation-modal {
                    background: #2d3748;
                    color: #e2e8f0;
                }
                
                .dark-theme .modal-header {
                    background: #4a5568;
                }
                
                .dark-theme .step-content {
                    color: #cbd5e0;
                }
                
                .dark-theme .confidence-meter {
                    background: #4a5568;
                }
                
                .dark-theme .source-item {
                    background: #4a5568;
                }
                
                .modal-overlay {
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0,0,0,0.5);
                    z-index: 9998;
                    display: none;
                }
                
                .modal-overlay.active {
                    display: block;
                }
            `;

            const styleElement = document.createElement('style');
            styleElement.id = 'ai-explain-styles';
            styleElement.textContent = styles;
            document.head.appendChild(styleElement);
        }
    }

    /**
     * Setup event listeners for AI explain buttons
     */
    setupEventListeners() {
        // Delegate clicks to dynamically added buttons
        document.addEventListener('click', (e) => {
            // AI explain button
            if (e.target.closest('.ai-explain-btn')) {
                const button = e.target.closest('.ai-explain-btn');
                const questionId = button.dataset.questionId;
                this.explainQuestion(questionId);
            }

            // Close modal
            if (e.target.closest('.modal-close') || e.target.closest('.modal-overlay')) {
                this.closeModal();
            }

            // Voice control
            if (e.target.closest('.voice-btn')) {
                const button = e.target.closest('.voice-btn');
                if (button.classList.contains('active')) {
                    this.stopVoice();
                } else {
                    this.voiceExplain();
                }
            }

            // Feedback buttons
            if (e.target.closest('.feedback-btn.like')) {
                this.rateExplanation('like');
            }
            if (e.target.closest('.feedback-btn.dislike')) {
                this.rateExplanation('dislike');
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            // Ctrl+E to explain current question
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                const activeQuestion = document.querySelector('.question.active');
                if (activeQuestion) {
                    const questionId = activeQuestion.dataset.questionId;
                    this.explainQuestion(questionId);
                }
            }

            // Escape to close modal
            if (e.key === 'Escape') {
                this.closeModal();
            }
        });
    }

    /**
     * Create AI explain button for a question
     * @param {string} questionId - Question identifier
     * @param {HTMLElement} container - Container to append button to
     */
    createExplainButton(questionId, container) {
        const button = document.createElement('button');
        button.className = 'ai-explain-btn';
        button.dataset.questionId = questionId;
        button.innerHTML = `
            <i class="fas fa-robot"></i>
            <span>AI Explanation</span>
        `;
        container.appendChild(button);
        return button;
    }

    /**
     * Explain a specific question
     * @param {string} questionId - Question identifier
     */
    async explainQuestion(questionId) {
        if (this.state.isExplaining) return;

        this.state.isExplaining = true;
        this.state.currentQuestionId = questionId;

        // Show loading state
        this.showLoadingModal();

        try {
            // Get question data
            const questionData = this.getQuestionData(questionId);
            
            // Generate explanation
            const explanation = await this.generateExplanation(questionData);
            
            // Store explanation
            this.state.explanations[questionId] = explanation;
            
            // Display explanation
            this.displayExplanation(questionId, explanation);
            
            // Save to localStorage
            this.saveToLocalStorage(questionId, explanation);
            
        } catch (error) {
            console.error('Failed to generate explanation:', error);
            this.showErrorModal('Failed to generate AI explanation. Please try again.');
        } finally {
            this.state.isExplaining = false;
        }
    }

    /**
     * Get question data from DOM
     * @param {string} questionId - Question identifier
     * @returns {Object} Question data
     */
    getQuestionData(questionId) {
        const questionElement = document.querySelector(`[data-question-id="${questionId}"]`);
        if (!questionElement) {
            throw new Error(`Question with ID ${questionId} not found`);
        }

        return {
            id: questionId,
            text: questionElement.querySelector('.question-text')?.textContent || '',
            options: Array.from(questionElement.querySelectorAll('.option')).map(opt => ({
                text: opt.textContent,
                isCorrect: opt.classList.contains('correct')
            })),
            topic: questionElement.dataset.topic || '',
            difficulty: questionElement.dataset.difficulty || 'medium',
            subject: questionElement.dataset.subject || ''
        };
    }

    /**
     * Generate AI explanation
     * @param {Object} questionData - Question data
     * @returns {Promise<Object>} Explanation object
     */
    async generateExplanation(questionData) {
        if (this.config.useMock) {
            // Return mock data for demo
            return this.generateMockExplanation(questionData);
        }

        // Real API call
        try {
            const response = await fetch(this.config.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${this.config.apiKey}`
                },
                body: JSON.stringify({
                    question: questionData,
                    language: this.config.language,
                    detail_level: 'detailed'
                })
            });

            if (!response.ok) {
                throw new Error(`API error: ${response.status}`);
            }

            return await response.json();
        } catch (error) {
            console.warn('API call failed, falling back to mock data:', error);
            return this.generateMockExplanation(questionData);
        }
    }

    /**
     * Generate mock explanation for demo
     * @param {Object} questionData - Question data
     * @returns {Object} Mock explanation
     */
    generateMockExplanation(questionData) {
        // Simulate API delay
        return new Promise(resolve => {
            setTimeout(() => {
                const correctOption = questionData.options.find(opt => opt.isCorrect);
                const incorrectOptions = questionData.options.filter(opt => !opt.isCorrect);
                
                resolve({
                    id: `expl_${Date.now()}`,
                    questionId: questionData.id,
                    steps: [
                        {
                            title: "Understanding the Question",
                            content: `The question is about ${questionData.topic || 'the given topic'}. It requires understanding of ${questionData.subject || 'the subject'}.`
                        },
                        {
                            title: "Analyzing the Correct Answer",
                            content: `The correct answer is "${correctOption?.text || 'Option C'}" because it aligns with the fundamental principles of the topic.`
                        },
                        {
                            title: "Why Other Options Are Incorrect",
                            content: incorrectOptions.map((opt, i) => 
                                `• Option ${String.fromCharCode(65 + i)}: ${opt.text} - This is incorrect because...`
                            ).join('<br>')
                        },
                        {
                            title: "Key Learning Points",
                            content: "1. Remember the core concept<br>2. Pay attention to specific details<br>3. Apply logical reasoning<br>4. Check for common pitfalls"
                        }
                    ],
                    confidence: Math.floor(Math.random() * 30) + 70, // 70-100%
                    sources: [
                        { title: "Textbook Reference", url: "#", type: "book" },
                        { title: "Online Resource", url: "#", type: "web" },
                        { title: "Video Tutorial", url: "#", type: "video" }
                    ],
                    generatedAt: new Date().toISOString()
                });
            }, 1500); // Simulate 1.5 second delay
        });
    }

    /**
     * Display explanation in modal
     * @param {string} questionId - Question identifier
     * @param {Object} explanation - Explanation data
     */
    displayExplanation(questionId, explanation) {
        // Create modal if it doesn't exist
        if (!document.getElementById('ai-explanation-modal')) {
            this.createModal();
        }

        const modal = document.getElementById('ai-explanation-modal');
        const overlay = document.getElementById('ai-modal-overlay');

        // Populate modal content
        const modalBody = modal.querySelector('.modal-body');
        modalBody.innerHTML = this.generateExplanationHTML(explanation);

        // Show modal and overlay
        modal.classList.add('active');
        overlay.classList.add('active');

        // Disable body scroll
        document.body.style.overflow = 'hidden';

        // Update theme
        if (this.config.theme === 'dark') {
            modal.classList.add('dark-theme');
        } else {
            modal.classList.remove('dark-theme');
        }
    }

    /**
     * Create modal HTML
     */
    createModal() {
        // Create overlay
        const overlay = document.createElement('div');
        overlay.id = 'ai-modal-overlay';
        overlay.className = 'modal-overlay';
        document.body.appendChild(overlay);

        // Create modal
        const modal = document.createElement('div');
        modal.id = 'ai-explanation-modal';
        modal.className = 'ai-explanation-modal';
        modal.innerHTML = `
            <div class="modal-header">
                <h3><i class="fas fa-robot me-2"></i>AI Explanation</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="ai-loading">
                    <div class="ai-loading-spinner"></div>
                    <p>Generating AI explanation...</p>
                    <div class="ai-thinking">
                        <span>AI is thinking</span>
                        <div class="thinking-dots">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <div class="feedback-buttons">
                    <button class="feedback-btn like" title="Helpful explanation">
                        <i class="fas fa-thumbs-up"></i> Helpful
                    </button>
                    <button class="feedback-btn dislike" title="Needs improvement">
                        <i class="fas fa-thumbs-down"></i> Not Helpful
                    </button>
                </div>
                <div class="voice-controls">
                    <button class="voice-btn" title="Listen to explanation">
                        <i class="fas fa-volume-up"></i>
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
    }

    /**
     * Generate explanation HTML
     * @param {Object} explanation - Explanation data
     * @returns {string} HTML string
     */
    generateExplanationHTML(explanation) {
        let html = '<div class="explanation-content">';

        // Add steps
        explanation.steps.forEach((step, index) => {
            html += `
                <div class="explanation-step">
                    <div class="step-title">
                        <span class="step-number">${index + 1}</span>
                        ${step.title}
                    </div>
                    <div class="step-content">${step.content}</div>
                </div>
            `;
        });

        // Add confidence meter
        if (this.config.showConfidence) {
            html += `
                <div class="confidence-meter">
                    <div class="confidence-label">
                        <span>AI Confidence</span>
                        <span>${explanation.confidence}%</span>
                    </div>
                    <div class="confidence-bar">
                        <div class="confidence-fill" style="width: ${explanation.confidence}%"></div>
                    </div>
                </div>
            `;
        }

        // Add sources
        if (this.config.showSources && explanation.sources) {
            html += `
                <div class="sources-section">
                    <h4><i class="fas fa-book me-2"></i>References</h4>
                    ${explanation.sources.map(source => `
                        <div class="source-item">
                            <i class="fas fa-${source.type === 'book' ? 'book' : source.type === 'video' ? 'video' : 'link'} source-icon"></i>
                            <span>${source.title}</span>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        // Add followup section
        if (this.config.allowFeedback) {
            html += `
                <div class="followup-section">
                    <h4><i class="fas fa-comment me-2"></i>Ask AI a Follow-up Question</h4>
                    <textarea class="followup-input" placeholder="Ask for more clarification or examples..." rows="2"></textarea>
                    <button class="followup-btn">Ask AI</button>
                    <div class="followup-response" style="display: none;"></div>
                </div>
            `;
        }

        html += '</div>';
        return html;
    }

    /**
     * Show loading modal
     */
    showLoadingModal() {
        if (!document.getElementById('ai-explanation-modal')) {
            this.createModal();
        }

        const modal = document.getElementById('ai-explanation-modal');
        const overlay = document.getElementById('ai-modal-overlay');

        modal.classList.add('active');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    /**
     * Show error modal
     * @param {string} message - Error message
     */
    showErrorModal(message) {
        const modal = document.getElementById('ai-explanation-modal');
        if (modal) {
            const modalBody = modal.querySelector('.modal-body');
            modalBody.innerHTML = `
                <div class="text-center py-5">
                    <i class="fas fa-exclamation-triangle fa-3x text-danger mb-3"></i>
                    <h4>Unable to Generate Explanation</h4>
                    <p class="text-muted">${message}</p>
                    <button class="btn btn-primary retry-btn">Try Again</button>
                </div>
            `;

            // Add retry event listener
            modal.querySelector('.retry-btn').addEventListener('click', () => {
                if (this.state.currentQuestionId) {
                    this.explainQuestion(this.state.currentQuestionId);
                }
            });
        }
    }

    /**
     * Close modal
     */
    closeModal() {
        const modal = document.getElementById('ai-explanation-modal');
        const overlay = document.getElementById('ai-modal-overlay');

        if (modal) {
            modal.classList.remove('active');
        }
        if (overlay) {
            overlay.classList.remove('active');
        }

        // Re-enable body scroll
        document.body.style.overflow = '';

        // Stop voice if playing
        this.stopVoice();
    }

    /**
     * Voice explanation using Web Speech API
     */
    voiceExplain() {
        if (!this.state.speechSynthesis) {
            alert('Text-to-speech is not supported in your browser.');
            return;
        }

        const modal = document.getElementById('ai-explanation-modal');
        if (!modal) return;

        const explanationText = this.getExplanationText();
        const voiceBtn = modal.querySelector('.voice-btn');

        // Stop any ongoing speech
        this.stopVoice();

        // Create speech utterance
        const utterance = new SpeechSynthesisUtterance(explanationText);
        utterance.rate = this.config.voiceSpeed;
        utterance.pitch = 1;
        utterance.volume = 1;

        // Set voice if available
        const voices = this.state.speechSynthesis.getVoices();
        const preferredVoice = voices.find(voice => 
            voice.lang.startsWith(this.config.language)
        );
        if (preferredVoice) {
            utterance.voice = preferredVoice;
        }

        // Update button state
        voiceBtn.classList.add('active');
        voiceBtn.innerHTML = '<i class="fas fa-stop"></i>';

        // Speech events
        utterance.onend = () => {
            voiceBtn.classList.remove('active');
            voiceBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
        };

        utterance.onerror = (error) => {
            console.error('Speech synthesis error:', error);
            voiceBtn.classList.remove('active');
            voiceBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
        };

        // Start speaking
        this.state.speechSynthesis.speak(utterance);
        this.state.currentUtterance = utterance;
    }

    /**
     * Stop voice explanation
     */
    stopVoice() {
        if (this.state.speechSynthesis && this.state.speechSynthesis.speaking) {
            this.state.speechSynthesis.cancel();
            
            const voiceBtn = document.querySelector('.voice-btn');
            if (voiceBtn) {
                voiceBtn.classList.remove('active');
                voiceBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
            }
        }
    }

    /**
     * Get explanation text for voice synthesis
     * @returns {string} Explanation text
     */
    getExplanationText() {
        const explanation = this.state.explanations[this.state.currentQuestionId];
        if (!explanation) return '';

        return explanation.steps.map(step => 
            `${step.title}. ${step.content.replace(/<br>/g, '. ')}`
        ).join('. ');
    }

    /**
     * Ask follow-up question
     */
    async askFollowup(question) {
        const followupResponse = document.querySelector('.followup-response');
        if (!followupResponse) return;

        // Show loading in response area
        followupResponse.style.display = 'block';
        followupResponse.innerHTML = `
            <div class="ai-thinking">
                <span>AI is thinking</span>
                <div class="thinking-dots">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        `;

        try {
            // Simulate API call
            await new Promise(resolve => setTimeout(resolve, 2000));

            // Generate mock response
            const responses = [
                "That's an excellent question! Let me elaborate further...",
                "I understand your confusion. Here's a more detailed explanation...",
                "Great follow-up! This relates to an important concept...",
                "Let me provide some additional examples to clarify..."
            ];

            const randomResponse = responses[Math.floor(Math.random() * responses.length)];
            
            followupResponse.innerHTML = `
                <strong>AI Response:</strong>
                <p>${randomResponse}</p>
                <p>${this.generateMockFollowupContent()}</p>
            `;

        } catch (error) {
            followupResponse.innerHTML = `
                <div class="text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Failed to get AI response. Please try again.
                </div>
            `;
        }
    }

    /**
     * Generate mock followup content
     * @returns {string} Mock content
     */
    generateMockFollowupContent() {
        return "In more detail, this concept builds upon fundamental principles that are essential for understanding advanced topics. Consider reviewing the basics and practicing related questions to reinforce your understanding.";
    }

    /**
     * Rate explanation
     * @param {string} rating - 'like' or 'dislike'
     */
    rateExplanation(rating) {
        const questionId = this.state.currentQuestionId;
        if (!questionId) return;

        // Send rating to server (simulated)
        console.log(`Rating for question ${questionId}: ${rating}`);

        // Show thank you message
        const feedbackButtons = document.querySelector('.feedback-buttons');
        if (feedbackButtons) {
            feedbackButtons.innerHTML = `
                <div class="text-success">
                    <i class="fas fa-check-circle me-2"></i>
                    Thank you for your feedback!
                </div>
            `;
        }

        // Store rating in localStorage
        const ratings = JSON.parse(localStorage.getItem('ai_explanation_ratings') || '{}');
        ratings[questionId] = rating;
        localStorage.setItem('ai_explanation_ratings', JSON.stringify(ratings));
    }

    /**
     * Save explanation to localStorage
     * @param {string} questionId - Question identifier
     * @param {Object} explanation - Explanation data
     */
    saveToLocalStorage(questionId, explanation) {
        const explanations = JSON.parse(localStorage.getItem('ai_explanations') || '{}');
        explanations[questionId] = {
            ...explanation,
            savedAt: new Date().toISOString()
        };
        localStorage.setItem('ai_explanations', JSON.stringify(explanations));
    }

    /**
     * Load saved explanations from localStorage
     */
    loadSavedExplanations() {
        const saved = localStorage.getItem('ai_explanations');
        if (saved) {
            try {
                this.state.explanations = JSON.parse(saved);
            } catch (error) {
                console.error('Failed to load saved explanations:', error);
            }
        }
    }

    /**
     * Get explanation for a question
     * @param {string} questionId - Question identifier
     * @returns {Object|null} Explanation or null
     */
    getExplanation(questionId) {
        return this.state.explanations[questionId] || null;
    }

    /**
     * Check if explanation exists
     * @param {string} questionId - Question identifier
     * @returns {boolean} True if explanation exists
     */
    hasExplanation(questionId) {
        return !!this.state.explanations[questionId];
    }

    /**
     * Clear all explanations
     */
    clearExplanations() {
        this.state.explanations = {};
        localStorage.removeItem('ai_explanations');
    }

    /**
     * Update configuration
     * @param {Object} newConfig - New configuration
     */
    updateConfig(newConfig) {
        this.config = { ...this.config, ...newConfig };
    }

    /**
     * Destroy and cleanup
     */
    destroy() {
        this.stopVoice();
        this.closeModal();
        
        const modal = document.getElementById('ai-explanation-modal');
        const overlay = document.getElementById('ai-modal-overlay');
        const styles = document.getElementById('ai-explain-styles');
        
        if (modal) modal.remove();
        if (overlay) overlay.remove();
        if (styles) styles.remove();
        
        // Remove event listeners
        document.removeEventListener('click', this.setupEventListeners);
        document.removeEventListener('keydown', this.setupEventListeners);
    }
}

/**
 * Initialize AI explain system automatically
 */
function initializeAIExplain() {
    // Check for AI explain containers
    const explainContainers = document.querySelectorAll('[data-ai-explain]');
    
    if (explainContainers.length > 0) {
        // Initialize with default config
        window.aiExplain = new AIExplain();
        
        // Add buttons to containers
        explainContainers.forEach(container => {
            const questionId = container.dataset.questionId || 
                              container.closest('[data-question-id]')?.dataset.questionId;
            
            if (questionId) {
                window.aiExplain.createExplainButton(questionId, container);
            }
        });
    }
}

// Auto-initialize on DOM ready
document.addEventListener('DOMContentLoaded', initializeAIExplain);

// Initialize followup questions
document.addEventListener('click', function(e) {
    if (e.target.closest('.followup-btn')) {
        const input = e.target.closest('.followup-section').querySelector('.followup-input');
        const question = input.value.trim();
        
        if (question && window.aiExplain) {
            window.aiExplain.askFollowup(question);
            input.value = '';
        }
    }
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AIExplain;
}

// Make available globally
window.AIExplain = AIExplain;