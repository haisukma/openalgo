@extends('layouts.app')

@section('page-title')
    {{ __('OpenAlgo.AI - Stock Analysis Assistant') }}
@endsection

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-robot me-2"></i>OpenAlgo.AI Stock Analysis
                    </h4>
                    <small class="opacity-75">Ask questions about stocks, upload charts, or analyze documents</small>
                </div>

                <div class="card-body">
                    {{-- Chat Messages Area --}}
                    <div id="chat-box" class="card p-3 mb-4" style="height: 400px; overflow-y: auto; background: #f8f9fa;">
                        <div id="messages">
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-comments fa-2x mb-2"></i>
                                <p>💬 Welcome! Ask me about stocks, technical analysis, or upload charts for AI analysis.</p>
                                <small class="text-muted">Supported languages: English, Japanese, Indonesian, and more</small>
                            </div>
                        </div>
                    </div>

                    {{-- Uploaded Files Preview --}}
                    <div id="file-preview" class="mb-3" style="display: none;">
                        <div class="d-flex align-items-center justify-content-between bg-light p-2 rounded">
                            <div>
                                <i class="fas fa-paperclip me-2"></i>
                                <span id="file-names"></span>
                                <small class="text-muted ms-2" id="file-count"></small>
                            </div>
                            <button type="button" id="clear-files" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Chat Form --}}
                    <form id="chat-form" action="{{ route('ai.chat.api') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="row g-2 mb-3">
                            {{-- Language Selection --}}
                            <div class="col-md-3">
                                <label for="language" class="form-label small fw-bold">Language</label>
                                <select name="language" id="language" class="form-select form-select-sm">
                                    <option value="auto">Auto Detect</option>
                                    <option value="en">English</option>
                                    <option value="ja">Japanese</option>
                                    <option value="id">Indonesian</option>
                                    <option value="fr">French</option>
                                    <option value="de">German</option>
                                    <option value="es">Spanish</option>
                                    <option value="it">Italian</option>
                                    <option value="pt">Portuguese</option>
                                    <option value="ru">Russian</option>
                                    <option value="ar">Arabic</option>
                                </select>
                            </div>

                            {{-- Symbols Input --}}
                            <div class="col-md-4">
                                <label for="symbols" class="form-label small fw-bold">Stock Symbols (optional)</label>
                                <input type="text" name="symbols" id="symbols" class="form-control form-control-sm" 
                                       placeholder="e.g., TSLA, AAPL, MSFT">
                            </div>

                            {{-- File Upload Button --}}
                            <div class="col-md-3">
                                <label for="files" class="form-label small fw-bold">Attach Files</label>
                                <div class="input-group input-group-sm">
                                    <input type="file" name="files[]" id="files" multiple 
                                           accept="image/*,.pdf,.doc,.docx,.txt" 
                                           class="form-control" style="display: none;">
                                    <button type="button" id="file-trigger" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-paperclip me-1"></i>Choose Files
                                    </button>
                                </div>
                            </div>

                            {{-- Session Info --}}
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Session</label>
                                <div class="d-flex align-items-center">
                                    <small id="session-indicator" class="text-muted">Active</small>
                                    <button type="button" id="clear-session" class="btn btn-sm btn-outline-danger ms-2" title="Clear Session">
                                        <i class="fas fa-refresh"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Question Input --}}
                        <div class="input-group mb-3">
                            <input type="text" name="question" id="question-input" class="form-control" 
                                   placeholder="Ask about stocks, technical analysis, options, or upload charts for AI analysis... (e.g., テスラの株価は現在いくらですか？, Analyze this chart, What's AAPL RSI?)" 
                                   required>
                            <button class="btn btn-primary" type="submit" id="submit-btn">
                                <i class="fas fa-paper-plane me-1"></i>Send
                            </button>
                        </div>

                        {{-- File Types Info --}}
                        <div class="text-muted small">
                            <i class="fas fa-info-circle me-1"></i>
                            Supported files: Images (PNG, JPG), PDF, Word, Text files. Max 10MB per file.
                        </div>
                    </form>
                </div>
            </div>

            {{-- Quick Examples --}}
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-lightbulb me-2"></i>Quick Examples</h6>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="What is the current price of TSLA?">
                                TSLA Current Price
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="Show me AAPL RSI and MACD">
                                AAPL Technical Analysis
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="テスラの株価は現在いくらですか？">
                                テスラ株価 (Japanese)
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="Bagaimana sentiment saham AAPL?">
                                AAPL Sentiment (Indonesian)
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="Show top gainers today">
                                Top Gainers
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="Analyze MSFT options data">
                                MSFT Options Analysis
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/marked.min.js') }}"></script>

<script>
// Global variables
let currentSessionId = 'session_' + Date.now();
let uploadedFiles = [];

document.addEventListener("DOMContentLoaded", function () {
    // Initialize session
    updateSessionIndicator();
    
    // Hide global loader if exists
    const loaderModal = document.getElementById("loadingModal");
    if (loaderModal) {
        const modalInstance = bootstrap.Modal.getInstance(loaderModal);
        if (modalInstance) modalInstance.hide();
    }
});

// File upload handling
document.getElementById('file-trigger').addEventListener('click', function() {
    document.getElementById('files').click();
});

document.getElementById('files').addEventListener('change', function(e) {
    const files = Array.from(e.target.files);
    uploadedFiles = files;
    
    if (files.length > 0) {
        const fileNames = files.map(f => f.name).join(', ');
        const fileCount = files.length > 1 ? `(${files.length} files)` : '';
        
        document.getElementById('file-names').textContent = fileNames;
        document.getElementById('file-count').textContent = fileCount;
        document.getElementById('file-preview').style.display = 'block';
        
        // Auto-fill question if empty and image is uploaded
        const questionInput = document.getElementById('question-input');
        if (!questionInput.value.trim() && files.some(f => f.type.startsWith('image/'))) {
            questionInput.value = "Please analyze this trading chart";
        }
    }
});

document.getElementById('clear-files').addEventListener('click', function() {
    document.getElementById('files').value = '';
    document.getElementById('file-preview').style.display = 'none';
    uploadedFiles = [];
});

// Example buttons
document.querySelectorAll('.example-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('question-input').value = this.dataset.question;
        document.getElementById('question-input').focus();
    });
});

// Session management
document.getElementById('clear-session').addEventListener('click', function() {
    currentSessionId = 'session_' + Date.now();
    updateSessionIndicator();
    clearChatMessages();
    showSessionAlert('New session started!', 'success');
});

function updateSessionIndicator() {
    const indicator = document.getElementById('session-indicator');
    indicator.innerHTML = `<i class="fas fa-circle text-success me-1"></i>Active`;
}

function clearChatMessages() {
    document.getElementById('messages').innerHTML = `
        <div class="text-center text-muted py-4">
            <i class="fas fa-comments fa-2x mb-2"></i>
            <p>💬 New session started! Ask me about stocks or upload charts for analysis.</p>
        </div>
    `;
}

function showSessionAlert(message, type = 'info') {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show mt-3`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.querySelector('.card-body').prepend(alert);
    
    setTimeout(() => {
        alert.remove();
    }, 3000);
}

// Loading indicators
function showInlineLoader(messages) {
    const loader = document.createElement("div");
    loader.id = "inline-loader";
    loader.className = "text-muted mb-2 d-flex align-items-center";
    loader.innerHTML = `
        <div class="spinner-border spinner-border-sm me-2" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <span>AI is analyzing...</span>
    `;
    messages.appendChild(loader);
}

function hideInlineLoader() {
    const loader = document.getElementById("inline-loader");
    if (loader) loader.remove();
}

function showButtonLoader() {
    const btn = document.getElementById('submit-btn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Processing...';
    btn.disabled = true;
}

function hideButtonLoader() {
    const btn = document.getElementById('submit-btn');
    btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Send';
    btn.disabled = false;
}

// Main chat form handler
document.getElementById('chat-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    const form = e.target;
    const questionInput = document.getElementById('question-input');
    const question = questionInput.value.trim();
    const messages = document.getElementById('messages');
    const chatBox = document.getElementById('chat-box');
    const language = document.getElementById('language').value;
    const symbols = document.getElementById('symbols').value;

    if (!question && uploadedFiles.length === 0) {
        showSessionAlert('Please enter a question or upload files for analysis.', 'warning');
        return;
    }

    // Clear welcome message if it's the first interaction
    if (messages.querySelector('.text-center.text-muted')) {
        messages.innerHTML = '';
    }

    // Show user message
    let userMessageHtml = `
        <div class="d-flex justify-content-end mb-3">
            <div class="bg-primary text-white rounded-3 px-3 py-2 max-w-75">
                <div class="fw-bold">You</div>
    `;
    
    if (question) {
        userMessageHtml += `<div class="mb-1">${escapeHtml(question)}</div>`;
    }
    
    if (uploadedFiles.length > 0) {
        const fileTypes = uploadedFiles.map(f => {
            const icon = f.type.startsWith('image/') ? 'fa-image' : 
                        f.type === 'application/pdf' ? 'fa-file-pdf' : 'fa-file';
            return `<i class="fas ${icon} me-1"></i>${f.name}`;
        }).join('<br>');
        userMessageHtml += `<div class="small opacity-75">${fileTypes}</div>`;
    }
    
    userMessageHtml += `</div></div>`;
    messages.innerHTML += userMessageHtml;

    // Show loading
    showInlineLoader(messages);
    showButtonLoader();

    try {
        const formData = new FormData(form);
        formData.append('session_id', currentSessionId);
        
        // Append files manually
        uploadedFiles.forEach(file => {
            formData.append('files[]', file);
        });

        // Debug info
        console.log('Sending data:', {
            question: formData.get('question'),
            symbols: formData.get('symbols'),
            language: formData.get('language'),
            session_id: formData.get('session_id'),
            files: uploadedFiles.length
        });

        const response = await fetch(form.action, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                "Accept": "application/json"
            },
            body: formData
        });

        const contentType = response.headers.get("content-type");
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        if (contentType && contentType.includes("application/json")) {
            const data = await response.json();
            console.log('AI Response:', data);
            
            if (data.answer) {
                let formattedAnswer = data.answer;
                
                // Format with marked.js if available
                if (window.marked) {
                    try {
                        formattedAnswer = marked.parse(data.answer);
                    } catch (mdError) {
                        console.warn('Marked.js error:', mdError);
                    }
                }
                
                let aiMessageHtml = `
                    <div class="d-flex justify-content-start mb-3">
                        <div class="bg-light text-dark rounded-3 px-3 py-2 max-w-75">
                            <div class="fw-bold">AI Assistant</div>
                            <div class="ai-response">${formattedAnswer}</div>
                `;

                // Add metadata if available
                if (data.symbols && data.symbols.length > 0) {
                    aiMessageHtml += `<div class="small text-muted mt-1"><strong>Symbols:</strong> ${data.symbols.join(', ')}</div>`;
                }
                if (data.mode) {
                    aiMessageHtml += `<div class="small text-muted"><strong>Mode:</strong> ${data.mode}</div>`;
                }
                if (data.warning) {
                    aiMessageHtml += `<div class="alert alert-warning mt-2 p-2 small">${data.warning}</div>`;
                }

                aiMessageHtml += `</div></div>`;
                messages.innerHTML += aiMessageHtml;
                
            } else {
                throw new Error(data.error || 'No response from AI');
            }
        } else {
            const textResponse = await response.text();
            console.error('Non-JSON response:', textResponse);
            throw new Error('Invalid response format from server');
        }

    } catch (error) {
        console.error("Chat error:", error);
        messages.innerHTML += `
            <div class="d-flex justify-content-start mb-3">
                <div class="bg-danger text-white rounded-3 px-3 py-2 max-w-75">
                    <div class="fw-bold">Error</div>
                    <div>${escapeHtml(error.message)}</div>
                </div>
            </div>
        `;
    } finally {
        hideInlineLoader();
        hideButtonLoader();
        questionInput.value = '';
        document.getElementById('file-preview').style.display = 'none';
        document.getElementById('files').value = '';
        uploadedFiles = [];
        
        // Scroll to bottom
        chatBox.scrollTop = chatBox.scrollHeight;
    }
});

// Utility functions
function escapeHtml(unsafe) {
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// Auto-resize chat box
function adjustChatBoxHeight() {
    const chatBox = document.getElementById('chat-box');
    const windowHeight = window.innerHeight;
    chatBox.style.height = Math.min(400, windowHeight * 0.5) + 'px';
}

window.addEventListener('resize', adjustChatBoxHeight);
adjustChatBoxHeight();

// AI Response Styling
const style = document.createElement('style');
style.textContent = `
    .max-w-75 {
        max-width: 75%;
    }
    .ai-response {
        line-height: 1.5;
    }
    .ai-response table {
        width: 100%;
        border-collapse: collapse;
        margin: 10px 0;
        font-size: 0.9em;
    }
    .ai-response table, .ai-response th, .ai-response td {
        border: 1px solid #dee2e6;
    }
    .ai-response th, .ai-response td {
        padding: 8px 12px;
        text-align: left;
    }
    .ai-response th {
        background-color: #e9ecef;
        font-weight: 600;
    }
    .ai-response code {
        background: #f8f9fa;
        padding: 2px 6px;
        border-radius: 3px;
        font-family: 'Courier New', monospace;
        color: #e83e8c;
    }
    .ai-response pre {
        background: #f8f9fa;
        padding: 12px;
        border-radius: 5px;
        overflow-x: auto;
        border-left: 4px solid #007bff;
    }
    .ai-response blockquote {
        border-left: 4px solid #007bff;
        padding-left: 1rem;
        margin-left: 0;
        color: #6c757d;
    }
    #file-preview {
        border-left: 4px solid #28a745;
    }
    .chat-message {
        transition: all 0.3s ease;
    }
`;
document.head.appendChild(style);
</script>
@endsection
