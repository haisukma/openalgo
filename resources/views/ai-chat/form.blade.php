@extends('layouts.app')

@section('page-title')
    {{ __('OpenAlgo.AI - Stock Analysis Assistant') }}
@endsection

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-10">

            {{-- Main card --}}
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-robot me-2"></i>OpenAlgo.AI Stock Analysis
                    </h4>
                    <small class="opacity-75">Ask questions about stocks, upload charts, or analyze documents</small>
                </div>

                <div class="card-body">
                    {{-- Chat Messages Area --}}
                    <div id="chat-box" class="card p-3 mb-4" style="height: 500px; overflow-y: auto; background: #f8f9fa; border: 1px solid #e9ecef;">
                        <div id="messages">
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-comments fa-2x mb-2"></i>
                                <p>💬 Welcome! Ask me about stocks, technical analysis, or upload charts for AI analysis.</p>
                                <small class="text-muted">Supported languages: English, Japanese, Italian, and more</small>
                            </div>
                        </div>
                    </div>

                    {{-- Uploaded Files Preview --}}
                    <div id="file-preview" class="mb-3" style="display: none;">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-light py-2">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <i class="fas fa-paperclip me-2"></i>
                                        <span class="fw-bold">Attached Files</span>
                                        <small class="text-muted ms-2" id="file-count"></small>
                                    </div>
                                    <button type="button" id="clear-all-files" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-times me-1"></i>Clear All
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                <div id="file-thumbnails" class="row g-2">
                                    {{-- Thumbnail will be injected by JS --}}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Chat Form --}}
                    <form id="chat-form" action="{{ route('ai.chat.api') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="row g-2 mb-3">
                            <div class="col-md-3">
                                <label for="language" class="form-label small fw-bold">Language</label>
                                <select name="language" id="language" class="form-select form-select-sm">
                                    <option value="auto">Auto Detect</option>
                                    <option value="en">English</option>
                                    <option value="ja">Japanese</option>
                                    <option value="fr">French</option>
                                    <option value="de">German</option>
                                    <option value="es">Spanish</option>
                                    <option value="it">Italian</option>
                                    <option value="pt">Portuguese</option>
                                    <option value="ru">Russian</option>
                                    <option value="ar">Arabic</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="symbols" class="form-label small fw-bold">Stock Symbols (optional)</label>
                                <input type="text" name="symbols" id="symbols" class="form-control form-control-sm" placeholder="e.g., TSLA, AAPL, MSFT">
                            </div>

                            <div class="col-md-3">
                                <label for="files" class="form-label small fw-bold">Attach Files</label>
                                <div class="input-group input-group-sm">
                                    <input type="file" name="files[]" id="files" multiple accept="image/*,.pdf,.doc,.docx,.txt,.csv,.xlsx,.xls" class="form-control" style="display: none;">
                                    <button type="button" id="file-trigger" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-plus me-1"></i>Add Files
                                    </button>
                                </div>
                            </div>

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

                        <div class="input-group mb-3">
                            <input type="text" name="question" id="question-input" class="form-control" placeholder="Ask about stocks, technical analysis, options, or upload charts for AI analysis..." required>
                            <button class="btn btn-primary" type="submit" id="submit-btn">
                                <i class="fas fa-paper-plane me-1"></i>Send
                            </button>
                        </div>

                        <div class="text-muted small">
                            <i class="fas fa-info-circle me-1"></i>
                            Supported files: Images (PNG, JPG, GIF), PDF, Word, Excel, CSV, Text files. Max 10MB per file.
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
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="What is the current price of TSLA?">TSLA Current Price</button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="テスラの株価は現在いくらですか？">テスラ株価 (Japanese)</button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="Show top gainers today">Top Gainers</button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="Analyze MSFT options data">MSFT Options Analysis</button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="Analyze multiple charts for trend analysis">Multi-Chart Analysis</button>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 example-btn" data-question="Compare financial reports">Compare Documents</button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

{{-- Styles --}}
@section('styles')
<style>
/* ---- file thumbnails ---- */
.file-thumbnail {
    position: relative;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 8px;
    background: white;
    transition: all 0.18s ease;
}
.file-thumbnail:hover { 
    box-shadow: 0 6px 18px rgba(13,110,253,0.08); 
    transform: translateY(-2px); 
}
.file-thumbnail-image { 
    width: 100%; 
    height: 80px; 
    object-fit: cover; 
    border-radius: 4px; 
    background: #f8f9fa; 
}
.file-thumbnail-icon { 
    width: 100%; 
    height: 80px; 
    display:flex; 
    align-items:center; 
    justify-content:center; 
    background: #f8f9fa; 
    border-radius:4px; 
    font-size:1.6rem; 
    color:#6c757d; 
}
.file-thumbnail-info { 
    margin-top:8px; 
    text-align:center; 
}
.file-thumbnail-name { 
    font-size:0.75rem; 
    font-weight:600; 
    white-space:nowrap; 
    overflow:hidden; 
    text-overflow:ellipsis; 
}
.file-thumbnail-remove { 
    position:absolute; 
    top:-6px; 
    right:-6px; 
    width:22px; 
    height:22px; 
    border-radius:50%; 
    background:#dc3545; 
    color:white; 
    border:none; 
    display:flex; 
    align-items:center; 
    justify-content:center; 
    font-size:0.75rem; 
    opacity:0; 
    transition:opacity .18s; 
}
.file-thumbnail:hover .file-thumbnail-remove { 
    opacity:1; 
}

/* ---- Enhanced Chat Bubbles & Markdown ---- */
.max-w-85 { 
    max-width: 85%; 
    min-width: 60%;
}
.chat-user { 
    background: linear-gradient(135deg, #0d6efd, #0b5ed7); 
    color:#fff; 
    border-radius: 18px 18px 4px 18px; 
    padding: 12px 16px;
    box-shadow: 0 2px 8px rgba(13, 110, 253, 0.2);
}
.chat-ai { 
    background: #fff; 
    border-radius: 18px 18px 18px 4px; 
    padding: 16px; 
    border-left: 4px solid #0d6efd; 
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    border: 1px solid #e9ecef;
}
.ai-meta { 
    font-size:0.78rem; 
    color:#6c757d; 
    margin-top: 12px;
    padding-top: 8px;
    border-top: 1px solid #f1f3f4;
}

/* ---- ENHANCED MARKDOWN STYLING ---- */
.ai-response-enhanced {
    line-height: 1.7;
    color: #2d3748;
    font-size: 0.95rem;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
}

/* Headings with better hierarchy */
.ai-response-enhanced h1 {
    font-size: 1.5em;
    font-weight: 700;
    color: #1a202c;
    margin: 1.2em 0 0.8em 0;
    padding-bottom: 0.4em;
    border-bottom: 2px solid #e2e8f0;
}

.ai-response-enhanced h2 {
    font-size: 1.35em;
    font-weight: 600;
    color: #2d3748;
    margin: 1.5em 0 0.8em 0;
    padding-bottom: 0.3em;
    border-bottom: 1px solid #e2e8f0;
}

.ai-response-enhanced h3 {
    font-size: 1.2em;
    font-weight: 600;
    color: #2d3748;
    margin: 1.3em 0 0.6em 0;
}

.ai-response-enhanced h4 {
    font-size: 1.1em;
    font-weight: 600;
    color: #4a5568;
    margin: 1.2em 0 0.5em 0;
}

/* Paragraphs and text */
.ai-response-enhanced p {
    margin: 0 0 1em 0;
    color: #4a5568;
}

.ai-response-enhanced strong {
    color: #2d3748;
    font-weight: 700;
}

.ai-response-enhanced em {
    color: #4a5568;
    font-style: italic;
}

/* Lists with better spacing and bullets */
.ai-response-enhanced ul, 
.ai-response-enhanced ol {
    margin: 1em 0 1.2em 0;
    padding-left: 1.8em;
}

.ai-response-enhanced li {
    margin-bottom: 0.6em;
    padding-left: 0.4em;
    line-height: 1.6;
}

.ai-response-enhanced ul li {
    list-style-type: disc;
}

.ai-response-enhanced ol li {
    list-style-type: decimal;
}

.ai-response-enhanced li > ul,
.ai-response-enhanced li > ol {
    margin-top: 0.5em;
    margin-bottom: 0.5em;
}

/* Code blocks with enhanced styling */
.ai-response-enhanced pre {
    background: #1a1b26;
    color: #c0caf5;
    padding: 1.2em;
    border-radius: 10px;
    overflow-x: auto;
    margin: 1.5em 0;
    border-left: 4px solid #0d6efd;
    font-family: 'SFMono-Regular', 'Consolas', 'Liberation Mono', 'Menlo', 'Monaco', 'Ubuntu Mono', monospace;
    font-size: 0.875em;
    line-height: 1.5;
    position: relative;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.ai-response-enhanced code {
    background: #f7fafc;
    color: #e53e3e;
    padding: 0.2em 0.4em;
    border-radius: 4px;
    font-size: 0.875em;
    font-family: 'SFMono-Regular', 'Consolas', 'Liberation Mono', 'Menlo', monospace;
    border: 1px solid #e2e8f0;
}

.ai-response-enhanced pre code {
    background: transparent;
    color: inherit;
    padding: 0;
    border: none;
    font-size: 0.9em;
}

/* Tables with professional styling */
.ai-response-enhanced table {
    width: 100%;
    border-collapse: collapse;
    margin: 1.5em 0;
    font-size: 0.9em;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    border-radius: 8px;
    overflow: hidden;
}

.ai-response-enhanced th {
    background: linear-gradient(135deg, #f8fafc, #f1f5f9);
    font-weight: 600;
    color: #2d3748;
    padding: 0.9em 1em;
    border-bottom: 2px solid #e2e8f0;
    text-align: left;
}

.ai-response-enhanced td {
    padding: 0.75em 1em;
    border-bottom: 1px solid #f1f5f9;
    text-align: left;
}

.ai-response-enhanced tr:nth-child(even) {
    background: #fafbfc;
}

.ai-response-enhanced tr:hover {
    background: #f7fafc;
}

/* Blockquotes with elegant styling */
.ai-response-enhanced blockquote {
    border-left: 4px solid #0d6efd;
    background: linear-gradient(135deg, #f7fbff, #f0f7ff);
    padding: 1.2em 1.5em;
    margin: 1.5em 0;
    border-radius: 0 8px 8px 0;
    color: #4a5568;
    font-style: italic;
    box-shadow: 0 2px 4px rgba(13, 110, 253, 0.1);
}

.ai-response-enhanced blockquote p:last-child {
    margin-bottom: 0;
}

/* Horizontal rules */
.ai-response-enhanced hr {
    border: none;
    border-top: 2px solid #e2e8f0;
    margin: 2em 0;
}

/* Enhanced action buttons */
.btn-copy-html, .btn-collapse {
    font-size: 0.8rem;
    padding: 0.4em 0.8em;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-copy-html:hover, .btn-collapse:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Code copy button styling */
.copy-code-btn {
    position: absolute;
    top: 8px;
    right: 8px;
    z-index: 5;
    opacity: 0;
    transition: opacity 0.2s ease;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #c0caf5;
}

.ai-response-enhanced pre:hover .copy-code-btn {
    opacity: 1;
}

.copy-code-btn:hover {
    background: rgba(255, 255, 255, 0.2);
    border-color: rgba(255, 255, 255, 0.3);
}

/* Collapsible content */
.collapsible-content {
    max-height: 220px;
    overflow: hidden;
    position: relative;
}

.collapsible-content.expanded {
    max-height: none;
}

.collapsible-content::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 40px;
    background: linear-gradient(transparent, white);
    pointer-events: none;
    opacity: 1;
    transition: opacity 0.3s ease;
}

.collapsible-content.expanded::after {
    opacity: 0;
}

/* Alert and message styling */
.alert-inline { 
    margin-top:8px; 
    padding:8px 12px; 
    font-size:0.9rem; 
    border-radius: 8px;
}

.loading-indicator {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #6c757d;
    font-size: 0.9rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .max-w-85 {
        max-width: 95%;
        min-width: 85%;
    }
    
    .ai-response-enhanced {
        font-size: 0.9rem;
    }
    
    .chat-ai {
        padding: 12px;
    }
}

/* Animation for new messages */
@keyframes messageSlideIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.chat-message {
    animation: messageSlideIn 0.3s ease-out;
}
</style>
@endsection

{{-- Scripts --}}
@section('scripts')
<!-- Libraries -->
<script src="/js/marked.min.js"></script>
<script src="/js/purify.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
<script src="/js/highlight.min.js"></script>

<script>
// ---------- Globals ----------
let currentSessionId = 'session_' + Date.now();
let uploadedFiles = [];
let fileThumbnailData = {}; // base64 thumbnails keyed by filename

// Initialize highlight.js options
document.addEventListener('DOMContentLoaded', () => {
    updateSessionIndicator();
    forceHideAllLoaders();
    adjustChatBoxHeight();
});

// ----- Helpers: UI + loaders -----
function forceHideAllLoaders() {
    const btn = document.getElementById('submit-btn');
    if (btn) { 
        btn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Send'; 
        btn.disabled = false; 
    }
    document.getElementById("inline-loader")?.remove();
    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
    const loadingModal = document.getElementById("loadingModal");
    if (loadingModal) loadingModal.remove();
    document.body.classList.remove('modal-open');
}

function showInlineLoader(container) {
    hideInlineLoader();
    const loader = document.createElement("div");
    loader.id = "inline-loader";
    loader.className = "loading-indicator mb-3";
    loader.innerHTML = `
        <div class="spinner-border spinner-border-sm text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <span>AI is analyzing ${uploadedFiles.length > 0 ? uploadedFiles.length + ' file(s)...' : 'your question...'}</span>
    `;
    container.appendChild(loader);
}

function hideInlineLoader() { 
    document.getElementById("inline-loader")?.remove(); 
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

// ----- ENHANCED MARKDOWN RENDERER -----
function renderMarkdownWithEnhancedStyling(markdownRaw) {
    try {
        // Pre-process markdown untuk konsistensi yang lebih baik
        let processedMarkdown = markdownRaw
            // Ensure proper spacing around headings
            .replace(/^(#{1,6})\s*(.+?)\s*$/gm, '$1 $2\n')
            // Convert basic lists to proper markdown
            .replace(/^[-*]\s+(.+)$/gm, '- $1')
            // Ensure code blocks have proper spacing
            .replace(/```(\w+)?\n([\s\S]*?)```/g, '```$1\n$2\n```');
        
        let rawHtml = marked.parse(processedMarkdown);
        
        // Sanitize HTML dengan allowed tags yang lebih spesifik
        const clean = DOMPurify.sanitize(rawHtml, {
            ALLOWED_TAGS: [
                'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'br', 'strong', 'em', 'b', 'i',
                'ul', 'ol', 'li', 'code', 'pre', 'blockquote', 'table', 'thead', 'tbody', 
                'tfoot', 'tr', 'th', 'td', 'hr', 'div', 'span', 'a', 'img'
            ],
            ALLOWED_ATTR: ['class', 'style', 'id', 'href', 'src', 'alt', 'title'],
            ALLOWED_URI_REGEXP: /^(?:(?:(?:f|ht)tps?|mailto|tel|data):|[^a-z]|[a-z+.\-]+(?:[^a-z+.\-:]|$))/i
        });
        
        return clean;
    } catch (err) {
        console.error('Markdown rendering error:', err);
        return `<div class="ai-response-error">
                    <p><strong>Render Error:</strong> Could not format the response properly.</p>
                    <pre>${escapeHtml(markdownRaw)}</pre>
                </div>`;
    }
}

// ----- File upload (thumbnails) -----
document.getElementById('file-trigger').addEventListener('click', () => document.getElementById('files').click());

document.getElementById('files').addEventListener('change', async function(e) {
    const files = Array.from(e.target.files);
    const maxSize = 10 * 1024 * 1024;
    const valid = [];
    
    for (const f of files) {
        if (f.size > maxSize) { 
            showInlineAlert(`File "${f.name}" is too large (max 10MB)`, 'warning'); 
            continue; 
        }
        // dedupe by name+size
        if (!uploadedFiles.some(x => x.name === f.name && x.size === f.size)) valid.push(f);
    }
    
    for (const file of valid) {
        uploadedFiles.push(file);
        if (file.type.startsWith('image/')) {
            try {
                fileThumbnailData[file.name] = await readFileAsBase64(file);
            } catch (err) { 
                fileThumbnailData[file.name] = null; 
            }
        }
    }
    
    updateFilePreview();
    
    // autofill question for images
    const questionInput = document.getElementById('question-input');
    if (!questionInput.value.trim() && uploadedFiles.some(f => f.type.startsWith('image/'))) {
        questionInput.value = "Please analyze these trading charts";
    }
});

function readFileAsBase64(file) {
    return new Promise((resolve, reject) => {
        const r = new FileReader();
        r.onload = () => resolve(r.result);
        r.onerror = reject;
        r.readAsDataURL(file);
    });
}

function updateFilePreview() {
    const filePreview = document.getElementById('file-preview');
    const thumbContainer = document.getElementById('file-thumbnails');
    const fileCountEl = document.getElementById('file-count');
    
    if (uploadedFiles.length === 0) {
        filePreview.style.display = 'none';
        thumbContainer.innerHTML = '';
        fileCountEl.textContent = '';
        fileThumbnailData = {};
        return;
    }
    
    filePreview.style.display = 'block';
    fileCountEl.textContent = `(${uploadedFiles.length} file${uploadedFiles.length>1?'s':''})`;
    thumbContainer.innerHTML = '';
    
    uploadedFiles.forEach((file, idx) => {
        const col = document.createElement('div');
        col.className = 'col-6 col-sm-4 col-md-3 col-lg-2';
        const thumbnail = document.createElement('div');
        thumbnail.className = 'file-thumbnail';
        const fileIconHtml = getFileIconHtml(file);
        
        thumbnail.innerHTML = `
            <button type="button" class="file-thumbnail-remove" data-index="${idx}" title="Remove file">
                <i class="fas fa-times"></i>
            </button>
            ${fileIconHtml}
            <div class="file-thumbnail-info">
                <div class="file-thumbnail-name" title="${file.name}">${file.name}</div>
                <div class="file-thumbnail-size">${formatFileSize(file.size)}</div>
            </div>
        `;
        
        col.appendChild(thumbnail);
        thumbContainer.appendChild(col);
    });
}

function getFileIconHtml(file) {
    if (file.type.startsWith('image/') && fileThumbnailData[file.name]) {
        return `<img src="${fileThumbnailData[file.name]}" alt="${file.name}" class="file-thumbnail-image">`;
    }
    
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    const iconClass = getFileIconTypeClass(ext);
    return `<div class="file-thumbnail-icon ${iconClass}"><i class="${getFileIconType(ext)}"></i></div>`;
}

function getFileIconTypeClass(ext) {
    switch(ext){ 
        case 'pdf': return 'file-type-pdf text-danger'; 
        case 'doc': case 'docx': return 'file-type-doc text-primary'; 
        case 'xls': case 'xlsx': return 'file-type-xls text-success'; 
        case 'csv': return 'file-type-csv text-info'; 
        default: return 'file-type-txt text-secondary'; 
    }
}

function getFileIconType(ext) {
    switch(ext){ 
        case 'pdf': return 'fas fa-file-pdf'; 
        case 'doc': case 'docx': return 'fas fa-file-word'; 
        case 'xls': case 'xlsx': return 'fas fa-file-excel'; 
        case 'csv': return 'fas fa-file-csv'; 
        default: return 'fas fa-file-alt'; 
    }
}

function formatFileSize(bytes) {
    if (!bytes) return '0 B';
    const k = 1024; 
    const sizes = ['B','KB','MB','GB']; 
    const i = Math.floor(Math.log(bytes)/Math.log(k));
    return (bytes/Math.pow(k,i)).toFixed(2) + ' ' + sizes[i];
}

document.addEventListener('click', function(e) {
    const rem = e.target.closest('.file-thumbnail-remove');
    if (rem) {
        const idx = parseInt(rem.dataset.index);
        const removed = uploadedFiles[idx];
        uploadedFiles.splice(idx,1);
        delete fileThumbnailData[removed.name];
        updateFilePreview();
    }
});

document.getElementById('clear-all-files').addEventListener('click', () => { 
    uploadedFiles = []; 
    fileThumbnailData = {}; 
    updateFilePreview(); 
});

// ----- Session management & helpers -----
document.getElementById('clear-session').addEventListener('click', function(){
    currentSessionId = 'session_' + Date.now();
    updateSessionIndicator();
    clearChatMessages();
    showInlineAlert('New session started!', 'success');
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
        </div>`;
}

function showInlineAlert(msg, type='info') {
    const container = document.querySelector('.card-body');
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show mt-3`;
    alert.innerHTML = `${msg}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    container.prepend(alert);
    setTimeout(()=>alert.remove(), 4000);
}

// ----- Utility: escape HTML (for user message) -----
function escapeHtml(unsafe) {
    return String(unsafe)
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;')
        .replace(/'/g,'&#039;');
}

// ----- ENHANCED MESSAGE RENDERING -----
function addUserMessage(text) {
    const messages = document.getElementById('messages');
    const messageId = 'msg_' + Date.now();
    
    const html = `
        <div class="d-flex justify-content-end mb-3 chat-message" id="${messageId}">
            <div class="chat-user">${escapeHtml(text)}</div>
        </div>
    `;
    messages.insertAdjacentHTML('beforeend', html);
    scrollChat();
}

function addAIMessage(markdownRaw, metadata = {}) {
    const messages = document.getElementById('messages');
    const messageId = 'ai_msg_' + Date.now();

    // Gunakan enhanced markdown renderer
    const clean = renderMarkdownWithEnhancedStyling(markdownRaw);

    // Build metadata HTML
    const metaHtmlParts = [];
    if (metadata.symbols?.length) {
        metaHtmlParts.push(`<div class="ai-meta"><strong>Symbols:</strong> ${escapeHtml(metadata.symbols.join(', '))}</div>`);
    }
    if (metadata.mode) {
        metaHtmlParts.push(`<div class="ai-meta"><strong>Mode:</strong> ${escapeHtml(metadata.mode)}</div>`);
    }
    if (typeof metadata.files_processed === 'number' && metadata.files_processed > 0) {
        metaHtmlParts.push(`<div class="ai-meta"><strong>Files processed:</strong> ${metadata.files_processed}</div>`);
    }
    if (metadata.file_types?.length) {
        metaHtmlParts.push(`<div class="ai-meta"><strong>File types:</strong> ${escapeHtml(metadata.file_types.join(', '))}</div>`);
    }
    if (metadata.warning) {
        metaHtmlParts.push(`<div class="alert alert-warning mt-2 p-2 small">${escapeHtml(metadata.warning)}</div>`);
    }

    const wrapper = document.createElement('div');
    wrapper.className = 'd-flex justify-content-start mb-4 chat-message';
    wrapper.id = messageId;
    
    wrapper.innerHTML = `
        <div class="chat-ai max-w-85">
            <div class="ai-response-enhanced" style="text-align: justify;">${clean}</div>
            ${metaHtmlParts.length ? metaHtmlParts.join('') : ''}
            <div class="mt-3 d-flex gap-2 flex-wrap">
                <button class="btn btn-sm btn-outline-primary btn-copy-html" title="Copy full response">
                    <i class="fas fa-copy me-1"></i>Copy Text
                </button>
                <button class="btn btn-sm btn-outline-secondary btn-collapse" title="Toggle full response">
                    <i class="fas fa-compress me-1"></i>Toggle View
                </button>
            </div>
        </div>
    `;
    
    messages.appendChild(wrapper);

    // Setup enhanced functionality
    setTimeout(() => {
        // Highlight code blocks
        document.querySelectorAll('.ai-response-enhanced pre code').forEach((block) => {
            hljs.highlightElement(block);
            
            // Add copy button to each code block
            if (!block.parentElement.querySelector('.copy-code-btn')) {
                const copyBtn = document.createElement('button');
                copyBtn.className = 'copy-code-btn btn btn-sm';
                copyBtn.innerHTML = '<i class="fas fa-copy"></i>';
                copyBtn.title = 'Copy code';
                copyBtn.addEventListener('click', () => {
                    navigator.clipboard.writeText(block.textContent).then(() => {
                        copyBtn.innerHTML = '<i class="fas fa-check"></i>';
                        setTimeout(() => copyBtn.innerHTML = '<i class="fas fa-copy"></i>', 1500);
                    });
                });
                
                const pre = block.parentElement;
                pre.style.position = 'relative';
                pre.appendChild(copyBtn);
            }
        });

        // Wire copy whole answer button
        const copyBtn = wrapper.querySelector('.btn-copy-html');
        copyBtn.addEventListener('click', () => {
            const text = wrapper.querySelector('.ai-response-enhanced').innerText;
            navigator.clipboard.writeText(text).then(() => {
                const originalHtml = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="fas fa-check me-1"></i>Copied!';
                copyBtn.classList.remove('btn-outline-primary');
                copyBtn.classList.add('btn-success');
                
                setTimeout(() => {
                    copyBtn.innerHTML = originalHtml;
                    copyBtn.classList.remove('btn-success');
                    copyBtn.classList.add('btn-outline-primary');
                }, 2000);
            });
        });

        // Wire collapse toggle with enhanced functionality
        const collapseBtn = wrapper.querySelector('.btn-collapse');
        const contentEl = wrapper.querySelector('.ai-response-enhanced');
        let isCollapsed = contentEl.scrollHeight > 400; // Auto-collapse if content is tall
        
        if (isCollapsed) {
            contentEl.classList.add('collapsible-content');
            collapseBtn.innerHTML = '<i class="fas fa-expand me-1"></i>Expand';
        }
        
        collapseBtn.addEventListener('click', () => {
            if (contentEl.classList.contains('collapsible-content')) {
                // Expand
                contentEl.classList.remove('collapsible-content');
                contentEl.classList.add('expanded');
                collapseBtn.innerHTML = '<i class="fas fa-compress me-1"></i>Collapse';
            } else {
                // Collapse
                contentEl.classList.add('collapsible-content');
                contentEl.classList.remove('expanded');
                collapseBtn.innerHTML = '<i class="fas fa-expand me-1"></i>Expand';
            }
        });

        // Auto-collapse very long responses
        const plainTextLen = wrapper.querySelector('.ai-response-enhanced').innerText.length;
        if (plainTextLen > 1500 && !contentEl.classList.contains('collapsible-content')) {
            contentEl.classList.add('collapsible-content');
            collapseBtn.innerHTML = '<i class="fas fa-expand me-1"></i>Expand';
        }

        // Finally scroll and hide loaders
        hideInlineLoader();
        hideButtonLoader();
        scrollChat();
    }, 100);
}

// ----- Form submit: send to Laravel controller -----
document.getElementById('chat-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    const questionInput = document.getElementById('question-input');
    const question = questionInput.value.trim();
    const messages = document.getElementById('messages');

    if (!question && uploadedFiles.length === 0) {
        showInlineAlert('Please enter a question or upload files for analysis.', 'warning');
        return;
    }

    // Remove initial placeholder
    if (messages.querySelector('.text-center.text-muted')) {
        messages.innerHTML = '';
    }

    // Show user message
    addUserMessage(question);

    // Show loader
    showInlineLoader(messages);
    showButtonLoader();

    try {
        const formData = new FormData();
        formData.append('question', question || 'Analyze this content');
        formData.append('session_id', currentSessionId);
        formData.append('language', document.getElementById('language').value);

        const symbols = document.getElementById('symbols').value;
        if (symbols) formData.append('symbols', symbols);

        uploadedFiles.forEach(f => formData.append('files[]', f));

        // send to Laravel
        const laravelUrl = '{{ route("ai.chat.api") }}';
        const response = await fetch(laravelUrl, {
            method: 'POST',
            headers: {
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                "Accept": "application/json"
            },
            body: formData
        });

        if (!response.ok) {
            const text = await response.text();
            throw new Error(`Server ${response.status}: ${text}`);
        }

        const data = await response.json();
        
        // Expect data.answer (markdown) and optional metadata fields
        if (data.answer) {
            addAIMessage(data.answer, {
                symbols: data.symbols || [],
                mode: data.mode || null,
                files_processed: data.files_processed || 0,
                file_types: data.file_types || [],
                warning: data.warning || null
            });
        } else {
            throw new Error(data.error || 'No response from AI');
        }
    } catch (err) {
        console.error('Chat error:', err);
        addAIMessage(`**Error:** ${err.message || 'Unknown error occurred. Please try again.'}`);
    } finally {
        // Cleanup
        forceHideAllLoaders();
        questionInput.value = '';
        uploadedFiles = [];
        fileThumbnailData = {};
        updateFilePreview();
        questionInput.focus();
    }
});

// ----- Utility: scroll & resize -----
function scrollChat() {
    const chatBox = document.getElementById('chat-box');
    setTimeout(() => {
        chatBox.scrollTop = chatBox.scrollHeight;
    }, 100);
}

function adjustChatBoxHeight() {
    const chatBox = document.getElementById('chat-box');
    const windowHeight = window.innerHeight;
    chatBox.style.height = Math.min(600, Math.max(350, windowHeight * 0.55)) + 'px';
}

// ----- Example quick buttons wiring -----
document.querySelectorAll('.example-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('question-input').value = this.dataset.question;
        document.getElementById('question-input').focus();
    });
});

// ----- Keyboard: submit on Enter (but allow shift+enter) -----
document.getElementById('question-input').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        document.getElementById('submit-btn').click();
    }
});

// Window resize handler
window.addEventListener('resize', adjustChatBoxHeight);
</script>
@endsection
