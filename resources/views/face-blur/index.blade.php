@extends('layouts.app')

@section('title', 'Face Blur Editor')

@push('styles')
<style>
    .status-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding: 0.75rem 1rem;
        border-radius: 10px;
        margin-bottom: 1rem;
        font-size: 0.88rem;
    }

    .status-strip.ready {
        background: rgba(34, 197, 94, 0.12);
        border: 1px solid rgba(34, 197, 94, 0.4);
        color: #bbf7d0;
    }

    .status-strip.missing {
        background: rgba(245, 158, 11, 0.12);
        border: 1px solid rgba(245, 158, 11, 0.4);
        color: #fde68a;
    }

    .dropzone {
        border: 2px dashed #475569;
        border-radius: 12px;
        padding: 3rem 1.5rem;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.2s, background-color 0.2s;
    }

    .dropzone:hover,
    .dropzone.dragover {
        border-color: var(--primary);
        background: rgba(59, 130, 246, 0.08);
    }

    .dropzone h2 { margin: 0 0 0.4rem; font-size: 1.15rem; }
    .dropzone p { margin: 0 0 1rem; color: var(--muted); font-size: 0.9rem; }

    .alert-error {
        display: none;
        margin-bottom: 1rem;
        padding: 0.85rem 1rem;
        border-radius: 8px;
        background: rgba(239, 68, 68, 0.15);
        border: 1px solid rgba(239, 68, 68, 0.5);
        color: #fecaca;
        font-size: 0.9rem;
    }

    .workspace {
        display: none;
        grid-template-columns: 1fr 315px;
        gap: 1.25rem;
        align-items: start;
    }

    @media (max-width: 900px) {
        .workspace { grid-template-columns: 1fr; }
    }

    .canvas-wrapper {
        position: relative;
        background: #020617;
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 280px;
        border: 1px solid var(--border);
    }

    #editorCanvas {
        display: block;
        max-width: 100%;
        height: auto;
        user-select: none;
        touch-action: none;
    }

    .loading-overlay {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.78);
        backdrop-filter: blur(4px);
        display: none;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 0.85rem;
        z-index: 10;
        text-align: center;
        padding: 1rem;
    }

    .spinner {
        width: 40px;
        height: 40px;
        border: 4px solid rgba(255, 255, 255, 0.2);
        border-top-color: var(--primary);
        border-radius: 50%;
        animation: spin 0.85s linear infinite;
    }

    @keyframes spin { to { transform: rotate(360deg); } }

    .sidebar {
        background: #0f172a;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 1rem;
    }

    .sidebar h3 { margin: 0 0 0.25rem; font-size: 1rem; }
    .sidebar .hint { margin: 0 0 0.9rem; color: var(--muted); font-size: 0.8rem; }

    .control-section {
        margin-bottom: 1rem;
        padding-bottom: 0.9rem;
        border-bottom: 1px solid var(--border);
    }

    .control-label {
        display: block;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--muted);
        margin-bottom: 0.45rem;
    }

    .segmented-group {
        display: grid;
        gap: 0.35rem;
    }

    .segmented-3 { grid-template-columns: repeat(3, 1fr); }
    .segmented-4 { grid-template-columns: repeat(4, 1fr); }

    .seg-btn {
        background: var(--surface);
        color: #cbd5e1;
        border: 1px solid var(--border);
        border-radius: 7px;
        padding: 0.45rem 0.35rem;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        text-align: center;
        transition: all 0.15s;
    }

    .seg-btn:hover {
        border-color: #64748b;
        color: #fff;
    }

    .seg-btn.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }

    .sticker-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.45rem;
    }

    .sticker-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.25rem;
        padding: 0.5rem 0.35rem;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 8px;
        color: #cbd5e1;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s;
    }

    .sticker-btn:hover { border-color: #64748b; color: #fff; }
    .sticker-btn.active {
        border-color: var(--primary);
        background: rgba(59, 130, 246, 0.18);
        color: #fff;
    }

    .toolbar { display: flex; flex-wrap: wrap; gap: 0.4rem; margin-bottom: 0.75rem; }
    .toolbar .btn { flex: 1 1 auto; padding: 0.42rem 0.6rem; font-size: 0.78rem; }

    .toggle-outline {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.84rem;
        color: var(--muted);
        margin-bottom: 0.85rem;
        cursor: pointer;
    }

    .face-list {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
        max-height: 260px;
        overflow-y: auto;
        margin-bottom: 1rem;
    }

    .face-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.5rem 0.7rem;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 8px;
        cursor: pointer;
        color: var(--text);
        transition: border-color 0.15s;
    }

    .face-item:hover,
    .face-item.selected {
        border-color: var(--primary);
    }

    .face-name { font-size: 0.86rem; font-weight: 600; display: flex; align-items: center; gap: 0.4rem; }

    .tag-you {
        font-size: 0.68rem;
        background: rgba(59, 130, 246, 0.25);
        color: #93c5fd;
        border: 1px solid rgba(59, 130, 246, 0.5);
        padding: 0.1rem 0.38rem;
        border-radius: 4px;
    }

    .badge {
        font-size: 0.73rem;
        font-weight: 700;
        padding: 0.2rem 0.5rem;
        border-radius: 999px;
    }

    .badge-blurred {
        background: rgba(239, 68, 68, 0.18);
        color: #fca5a5;
        border: 1px solid rgba(239, 68, 68, 0.4);
    }

    .badge-visible {
        background: rgba(34, 197, 94, 0.18);
        color: #86efac;
        border: 1px solid rgba(34, 197, 94, 0.4);
    }

    .actions-footer {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        border-top: 1px solid var(--border);
        padding-top: 0.9rem;
    }

    .actions-footer .btn { width: 100%; }
</style>
@endpush

@section('content')
<div class="header">
    <h1>Smart Face Auto-Blur</h1>
    <p>Upload a photo—Gemini detects every face, keeps yours visible, and lets you customize shape, pixelation, stickers, and box size.</p>
</div>

@if (Auth::user()->hasFace())
    <div class="status-strip ready">
        <span><strong>Smart Auto-Blur Active:</strong> Your saved profile face will stay unblurred by default.</span>
        <a href="{{ route('profile.show') }}" style="color: #86efac; font-weight: 600;">Manage Face</a>
    </div>
@else
    <div class="status-strip missing">
        <span><strong>No face saved yet:</strong> Upload your face in Profile so Gemini can recognize and keep you unblurred.</span>
        <a href="{{ route('profile.show') }}" style="color: #fde68a; font-weight: 600;">Upload My Face &rarr;</a>
    </div>
@endif

<div class="card">
    <div id="errorBanner" class="alert-error"></div>

    <input type="file" id="imageInput" accept="image/jpeg,image/png,image/webp" hidden>

    <div id="dropzone" class="dropzone">
        <h2>Drop an image here or click to upload</h2>
        <p>Supports JPG, PNG, WebP up to 10MB</p>
        <button type="button" class="btn btn-primary" id="browseBtn">Choose Image</button>
    </div>

    <div id="workspace" class="workspace">
        <div class="canvas-wrapper">
            <canvas id="editorCanvas"></canvas>
            <div id="loadingOverlay" class="loading-overlay">
                <div class="spinner"></div>
                <div>
                    <strong>Detecting &amp; matching faces with Gemini...</strong>
                    <div style="font-size: 0.85rem; color: #cbd5e1; margin-top: 0.25rem;">
                        {{ Auth::user()->hasFace() ? 'Comparing faces against your profile photo' : 'Calculating bounding box coordinates' }}
                    </div>
                </div>
            </div>
        </div>

        <aside class="sidebar">
            <h3 id="faceSummary">Detected Faces (0)</h3>
            <p class="hint">Click a face to toggle blur. Drag corners/edges to resize or drag inside to move.</p>

            {{-- Mask Shape Controls --}}
            <div class="control-section">
                <span class="control-label">Blur Shape</span>
                <div class="segmented-group segmented-3" id="shapeSelector">
                    <button type="button" class="seg-btn active" data-shape="rect">Rectangle</button>
                    <button type="button" class="seg-btn" data-shape="oval">Oval</button>
                    <button type="button" class="seg-btn" data-shape="sticker">Sticker</button>
                </div>

                {{-- Pixelation Level (shown for Rectangle / Oval) --}}
                <div id="pixelLevelGroup" style="margin-top: 0.85rem;">
                    <span class="control-label">Pixelation / Blur Level</span>
                    <div class="segmented-group segmented-4" id="pixelLevelSelector">
                        <button type="button" class="seg-btn" data-level="smooth">Smooth</button>
                        <button type="button" class="seg-btn" data-level="low">Low</button>
                        <button type="button" class="seg-btn active" data-level="medium">Medium</button>
                        <button type="button" class="seg-btn" data-level="high">High</button>
                    </div>
                </div>

                {{-- Sticker Picker (shown for Sticker) --}}
                <div id="stickerPickerGroup" style="margin-top: 0.85rem; display: none;">
                    <span class="control-label">Choose Sticker</span>
                    <div class="sticker-grid" id="stickerSelector">
                        <button type="button" class="sticker-btn active" data-sticker="cool">
                            <span style="font-size: 1.35rem; line-height: 1;">😎</span>
                            <span>Shades</span>
                        </button>
                        <button type="button" class="sticker-btn" data-sticker="star">
                            <span style="font-size: 1.35rem; line-height: 1;">🤩</span>
                            <span>Starry</span>
                        </button>
                        <button type="button" class="sticker-btn" data-sticker="incognito">
                            <span style="font-size: 1.35rem; line-height: 1;">🥷</span>
                            <span>Incognito</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="toolbar">
                <button type="button" id="blurAllBtn" class="btn btn-secondary">Blur All</button>
                <button type="button" id="unblurAllBtn" class="btn btn-secondary">Unblur All</button>
                <button type="button" id="resetBoxesBtn" class="btn btn-secondary">Reset Sizes</button>
            </div>

            <label class="toggle-outline">
                <input type="checkbox" id="showOutlinesToggle" checked>
                Show box outlines &amp; resize handles
            </label>

            <div id="faceList" class="face-list"></div>

            <div class="actions-footer">
                <button type="button" id="downloadBtn" class="btn btn-primary">Download Result</button>
                <button type="button" id="resetBtn" class="btn btn-secondary">Upload Another Image</button>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const detectUrl = @json(route('face-blur.detect'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const imageInput = document.getElementById('imageInput');
    const dropzone = document.getElementById('dropzone');
    const browseBtn = document.getElementById('browseBtn');
    const workspace = document.getElementById('workspace');
    const canvas = document.getElementById('editorCanvas');
    const ctx = canvas.getContext('2d');
    const loadingOverlay = document.getElementById('loadingOverlay');
    const errorBanner = document.getElementById('errorBanner');
    const faceSummary = document.getElementById('faceSummary');
    const faceList = document.getElementById('faceList');
    const showOutlinesToggle = document.getElementById('showOutlinesToggle');
    const blurAllBtn = document.getElementById('blurAllBtn');
    const unblurAllBtn = document.getElementById('unblurAllBtn');
    const resetBoxesBtn = document.getElementById('resetBoxesBtn');
    const downloadBtn = document.getElementById('downloadBtn');
    const resetBtn = document.getElementById('resetBtn');

    const shapeButtons = document.querySelectorAll('#shapeSelector .seg-btn');
    const pixelLevelGroup = document.getElementById('pixelLevelGroup');
    const pixelLevelButtons = document.querySelectorAll('#pixelLevelSelector .seg-btn');
    const stickerPickerGroup = document.getElementById('stickerPickerGroup');
    const stickerButtons = document.querySelectorAll('#stickerSelector .sticker-btn');

    let currentImage = null;
    let currentObjectUrl = null;
    let detectedFaces = [];
    let hoveredFaceId = null;
    let selectedFaceId = null;
    let isLoading = false;
    let dragState = null;

    // Visual settings
    let blurShape = 'rect';       // 'rect' | 'oval' | 'sticker'
    let pixelLevel = 'medium';    // 'smooth' | 'low' | 'medium' | 'high'
    let stickerType = 'cool';     // 'cool' | 'star' | 'incognito'

    function showError(message) {
        errorBanner.textContent = message;
        errorBanner.style.display = 'block';
    }

    function clearError() {
        errorBanner.textContent = '';
        errorBanner.style.display = 'none';
    }

    function setLoading(loading) {
        isLoading = loading;
        loadingOverlay.style.display = loading ? 'flex' : 'none';
        blurAllBtn.disabled = loading || detectedFaces.length === 0;
        unblurAllBtn.disabled = loading || detectedFaces.length === 0;
        resetBoxesBtn.disabled = loading || detectedFaces.length === 0;
        downloadBtn.disabled = loading || !currentImage;
    }

    function resetApp() {
        clearError();
        if (currentObjectUrl) {
            URL.revokeObjectURL(currentObjectUrl);
            currentObjectUrl = null;
        }
        currentImage = null;
        detectedFaces = [];
        hoveredFaceId = null;
        selectedFaceId = null;
        dragState = null;
        imageInput.value = '';
        workspace.style.display = 'none';
        dropzone.style.display = 'block';
        faceList.innerHTML = '';
        faceSummary.textContent = 'Detected Faces (0)';
    }

    function getDisplayScale() {
        const rect = canvas.getBoundingClientRect();
        if (!rect.width) return 1;
        return canvas.width / rect.width;
    }

    async function handleFileSelected(file) {
        if (!file) return;
        clearError();

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showError('Please upload a JPG, PNG, or WebP image.');
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            showError('Image must be 10MB or smaller.');
            return;
        }

        if (currentObjectUrl) {
            URL.revokeObjectURL(currentObjectUrl);
        }

        currentObjectUrl = URL.createObjectURL(file);
        const img = new Image();

        img.onload = async () => {
            currentImage = img;
            detectedFaces = [];
            hoveredFaceId = null;
            selectedFaceId = null;
            dragState = null;

            canvas.width = img.naturalWidth;
            canvas.height = img.naturalHeight;

            dropzone.style.display = 'none';
            workspace.style.display = 'grid';

            renderScene();
            renderFaceList();
            await detectFacesInBackground(file);
        };

        img.onerror = () => showError('Could not load the selected image.');
        img.src = currentObjectUrl;
    }

    async function detectFacesInBackground(file) {
        setLoading(true);

        try {
            const formData = new FormData();
            formData.append('image', file);

            const response = await fetch(detectUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationMsg = data.errors?.image?.[0];
                throw new Error(validationMsg || data.message || 'Face detection failed.');
            }

            const imgW = currentImage.naturalWidth;
            const imgH = currentImage.naturalHeight;
            const usedRef = Boolean(data.used_reference_face);

            detectedFaces = (data.faces || []).map((face) => {
                const { ymin, xmin, ymax, xmax } = face.box;
                const x1 = Math.max(0, Math.min(imgW - 1, Math.round((xmin / 1000) * imgW)));
                const y1 = Math.max(0, Math.min(imgH - 1, Math.round((ymin / 1000) * imgH)));
                const x2 = Math.max(x1 + 1, Math.min(imgW, Math.round((xmax / 1000) * imgW)));
                const y2 = Math.max(y1 + 1, Math.min(imgH, Math.round((ymax / 1000) * imgH)));
                const initialRect = { x: x1, y: y1, w: x2 - x1, h: y2 - y1 };

                return {
                    id: face.id,
                    label: face.label,
                    blurred: Boolean(face.blurred),
                    isUser: Boolean(face.is_user),
                    confidence: Number(face.confidence || 0),
                    usedRef,
                    rect: { ...initialRect },
                    originalRect: { ...initialRect },
                };
            });

            if (detectedFaces.length === 0) {
                showError('Gemini did not detect any faces in this image.');
            }

            renderScene();
            renderFaceList();
        } catch (err) {
            showError(err.message || 'An error occurred while communicating with Gemini.');
        } finally {
            setLoading(false);
        }
    }

    // --- Blur & Pixelation Renderers ---

    function boxBlurImageData(imageData, radius) {
        const { width: w, height: h, data } = imageData;
        const temp = new Uint8ClampedArray(data.length);
        const div = radius * 2 + 1;

        for (let pass = 0; pass < 3; pass++) {
            for (let row = 0; row < h; row++) {
                const rowOffset = row * w;
                let rSum = 0, gSum = 0, bSum = 0, aSum = 0;

                for (let k = -radius; k <= radius; k++) {
                    const cx = Math.max(0, Math.min(w - 1, k));
                    const idx = (rowOffset + cx) * 4;
                    rSum += data[idx];
                    gSum += data[idx + 1];
                    bSum += data[idx + 2];
                    aSum += data[idx + 3];
                }

                for (let col = 0; col < w; col++) {
                    const outIdx = (rowOffset + col) * 4;
                    temp[outIdx] = rSum / div;
                    temp[outIdx + 1] = gSum / div;
                    temp[outIdx + 2] = bSum / div;
                    temp[outIdx + 3] = aSum / div;

                    const leftX = Math.max(0, Math.min(w - 1, col - radius));
                    const rightX = Math.max(0, Math.min(w - 1, col + radius + 1));
                    const leftIdx = (rowOffset + leftX) * 4;
                    const rightIdx = (rowOffset + rightX) * 4;

                    rSum += data[rightIdx] - data[leftIdx];
                    gSum += data[rightIdx + 1] - data[leftIdx + 1];
                    bSum += data[rightIdx + 2] - data[leftIdx + 2];
                    aSum += data[rightIdx + 3] - data[leftIdx + 3];
                }
            }

            for (let col = 0; col < w; col++) {
                let rSum = 0, gSum = 0, bSum = 0, aSum = 0;

                for (let k = -radius; k <= radius; k++) {
                    const cy = Math.max(0, Math.min(h - 1, k));
                    const idx = (cy * w + col) * 4;
                    rSum += temp[idx];
                    gSum += temp[idx + 1];
                    bSum += temp[idx + 2];
                    aSum += temp[idx + 3];
                }

                for (let row = 0; row < h; row++) {
                    const outIdx = (row * w + col) * 4;
                    data[outIdx] = rSum / div;
                    data[outIdx + 1] = gSum / div;
                    data[outIdx + 2] = bSum / div;
                    data[outIdx + 3] = aSum / div;

                    const topY = Math.max(0, Math.min(h - 1, row - radius));
                    const bottomY = Math.max(0, Math.min(h - 1, row + radius + 1));
                    const topIdx = (topY * w + col) * 4;
                    const bottomIdx = (bottomY * w + col) * 4;

                    rSum += temp[bottomIdx] - temp[topIdx];
                    gSum += temp[bottomIdx + 1] - temp[topIdx + 1];
                    bSum += temp[bottomIdx + 2] - temp[topIdx + 2];
                    aSum += temp[bottomIdx + 3] - temp[topIdx + 3];
                }
            }
        }
    }

    function applySmoothBlur(targetCtx, img, rect) {
        const { x, y, w, h } = rect;
        const maxDim = 160;
        const scale = Math.min(1, maxDim / Math.max(w, h));
        const bw = Math.max(12, Math.round(w * scale));
        const bh = Math.max(12, Math.round(h * scale));

        const workCanvas = document.createElement('canvas');
        workCanvas.width = bw;
        workCanvas.height = bh;
        const workCtx = workCanvas.getContext('2d');

        workCtx.imageSmoothingEnabled = true;
        workCtx.drawImage(img, x, y, w, h, 0, 0, bw, bh);

        const imageData = workCtx.getImageData(0, 0, bw, bh);
        const radius = Math.max(5, Math.round(Math.max(bw, bh) * 0.10));
        boxBlurImageData(imageData, radius);
        workCtx.putImageData(imageData, 0, 0);

        targetCtx.imageSmoothingEnabled = true;
        targetCtx.imageSmoothingQuality = 'high';
        targetCtx.drawImage(workCanvas, 0, 0, bw, bh, x, y, w, h);
    }

    function applyPixelation(targetCtx, img, rect, level) {
        const { x, y, w, h } = rect;
        const blocksAcross = level === 'low' ? 24 : (level === 'high' ? 6 : 12);
        const blockSize = Math.max(3, Math.max(w, h) / blocksAcross);
        const smallW = Math.max(2, Math.round(w / blockSize));
        const smallH = Math.max(2, Math.round(h / blockSize));

        const tinyCanvas = document.createElement('canvas');
        tinyCanvas.width = smallW;
        tinyCanvas.height = smallH;
        const tinyCtx = tinyCanvas.getContext('2d');
        tinyCtx.imageSmoothingEnabled = true;
        tinyCtx.drawImage(img, x, y, w, h, 0, 0, smallW, smallH);

        targetCtx.imageSmoothingEnabled = false;
        targetCtx.drawImage(tinyCanvas, 0, 0, smallW, smallH, x, y, w, h);
    }

    // --- Crisp Vector Sticker Renderers ---

    function roundedRectPath(c, x, y, w, h, r) {
        const radius = Math.min(r, w / 2, h / 2);
        c.beginPath();
        c.moveTo(x + radius, y);
        c.lineTo(x + w - radius, y);
        c.quadraticCurveTo(x + w, y, x + w, y + radius);
        c.lineTo(x + w, y + h - radius);
        c.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
        c.lineTo(x + radius, y + h);
        c.quadraticCurveTo(x, y + h, x, y + h - radius);
        c.lineTo(x, y + radius);
        c.quadraticCurveTo(x, y, x + radius, y);
        c.closePath();
    }

    function drawStarShape(c, cx, cy, outerR, innerR) {
        c.beginPath();
        for (let i = 0; i < 10; i++) {
            const angle = (Math.PI / 5) * i - Math.PI / 2;
            const r = i % 2 === 0 ? outerR : innerR;
            const px = cx + Math.cos(angle) * r;
            const py = cy + Math.sin(angle) * r;
            if (i === 0) c.moveTo(px, py);
            else c.lineTo(px, py);
        }
        c.closePath();
    }

    function drawStickerOverlay(targetCtx, rect, type) {
        const { x, y, w, h } = rect;
        targetCtx.save();
        targetCtx.translate(x + w / 2, y + h / 2);
        targetCtx.scale(w / 100, h / 100);

        if (type === 'cool') {
            // Base yellow face
            targetCtx.beginPath();
            targetCtx.arc(0, 0, 48, 0, Math.PI * 2);
            targetCtx.fillStyle = '#facc15';
            targetCtx.fill();
            targetCtx.lineWidth = 3;
            targetCtx.strokeStyle = '#ca8a04';
            targetCtx.stroke();

            // Sunglasses arms & bridge
            targetCtx.strokeStyle = '#0f172a';
            targetCtx.lineWidth = 4;
            targetCtx.beginPath();
            targetCtx.moveTo(-47, -12);
            targetCtx.lineTo(47, -12);
            targetCtx.stroke();

            // Lenses
            targetCtx.fillStyle = '#0f172a';
            roundedRectPath(targetCtx, -39, -18, 34, 21, 5);
            targetCtx.fill();
            roundedRectPath(targetCtx, 5, -18, 34, 21, 5);
            targetCtx.fill();

            // Glare streaks
            targetCtx.strokeStyle = 'rgba(255, 255, 255, 0.45)';
            targetCtx.lineWidth = 2.5;
            targetCtx.lineCap = 'round';
            targetCtx.beginPath();
            targetCtx.moveTo(-32, -13);
            targetCtx.lineTo(-22, -3);
            targetCtx.moveTo(12, -13);
            targetCtx.lineTo(22, -3);
            targetCtx.stroke();

            // Confident smirk
            targetCtx.strokeStyle = '#713f12';
            targetCtx.lineWidth = 4.5;
            targetCtx.beginPath();
            targetCtx.moveTo(-16, 18);
            targetCtx.quadraticCurveTo(2, 29, 21, 13);
            targetCtx.stroke();
        } else if (type === 'star') {
            // Base yellow face
            targetCtx.beginPath();
            targetCtx.arc(0, 0, 48, 0, Math.PI * 2);
            targetCtx.fillStyle = '#facc15';
            targetCtx.fill();
            targetCtx.lineWidth = 3;
            targetCtx.strokeStyle = '#ca8a04';
            targetCtx.stroke();

            // Star eyes
            targetCtx.fillStyle = '#ef4444';
            targetCtx.strokeStyle = '#991b1b';
            targetCtx.lineWidth = 1.8;
            drawStarShape(targetCtx, -19, -8, 15, 6.5);
            targetCtx.fill();
            targetCtx.stroke();

            drawStarShape(targetCtx, 19, -8, 15, 6.5);
            targetCtx.fill();
            targetCtx.stroke();

            // Big excited smile
            targetCtx.beginPath();
            targetCtx.moveTo(-22, 12);
            targetCtx.lineTo(22, 12);
            targetCtx.quadraticCurveTo(22, 36, 0, 36);
            targetCtx.quadraticCurveTo(-22, 36, -22, 12);
            targetCtx.closePath();
            targetCtx.fillStyle = '#7c2d12';
            targetCtx.fill();

            // Tongue highlight
            targetCtx.beginPath();
            targetCtx.ellipse(0, 30, 11, 5.5, 0, 0, Math.PI * 2);
            targetCtx.fillStyle = '#fb7185';
            targetCtx.fill();
        } else {
            // Incognito ninja mask
            targetCtx.beginPath();
            targetCtx.arc(0, 0, 48, 0, Math.PI * 2);
            targetCtx.fillStyle = '#1e293b';
            targetCtx.fill();
            targetCtx.lineWidth = 3;
            targetCtx.strokeStyle = '#020617';
            targetCtx.stroke();

            // Headband
            targetCtx.save();
            targetCtx.beginPath();
            targetCtx.arc(0, 0, 46.5, 0, Math.PI * 2);
            targetCtx.clip();
            targetCtx.fillStyle = '#3b82f6';
            targetCtx.fillRect(-50, -30, 100, 9);
            targetCtx.restore();

            // Eye slit
            targetCtx.fillStyle = '#fed7aa';
            roundedRectPath(targetCtx, -35, -13, 70, 22, 11);
            targetCtx.fill();

            // Focused eyes
            targetCtx.fillStyle = '#0f172a';
            targetCtx.beginPath();
            targetCtx.ellipse(-16, -2, 5.5, 6.5, 0, 0, Math.PI * 2);
            targetCtx.ellipse(16, -2, 5.5, 6.5, 0, 0, Math.PI * 2);
            targetCtx.fill();

            targetCtx.fillStyle = '#ffffff';
            targetCtx.beginPath();
            targetCtx.arc(-14, -4, 2, 0, Math.PI * 2);
            targetCtx.arc(18, -4, 2, 0, Math.PI * 2);
            targetCtx.fill();
        }

        targetCtx.restore();
    }

    function applyFaceMask(targetCtx, img, rect) {
        if (blurShape === 'sticker') {
            drawStickerOverlay(targetCtx, rect, stickerType);
            return;
        }

        const { x, y, w, h } = rect;
        targetCtx.save();
        targetCtx.beginPath();

        if (blurShape === 'oval') {
            targetCtx.ellipse(x + w / 2, y + h / 2, w / 2, h / 2, 0, 0, Math.PI * 2);
        } else {
            targetCtx.rect(x, y, w, h);
        }

        targetCtx.clip();

        if (pixelLevel === 'smooth') {
            applySmoothBlur(targetCtx, img, rect);
        } else {
            applyPixelation(targetCtx, img, rect, pixelLevel);
        }

        targetCtx.restore();
    }

    // --- Resize Handle Helpers ---

    function getHandlesForRect(rect) {
        const { x, y, w, h } = rect;
        return [
            { name: 'nw', x: x, y: y, cursor: 'nwse-resize' },
            { name: 'n',  x: x + w / 2, y: y, cursor: 'ns-resize' },
            { name: 'ne', x: x + w, y: y, cursor: 'nesw-resize' },
            { name: 'e',  x: x + w, y: y + h / 2, cursor: 'ew-resize' },
            { name: 'se', x: x + w, y: y + h, cursor: 'nwse-resize' },
            { name: 's',  x: x + w / 2, y: y + h, cursor: 'ns-resize' },
            { name: 'sw', x: x, y: y + h, cursor: 'nesw-resize' },
            { name: 'w',  x: x, y: y + h / 2, cursor: 'ew-resize' },
        ];
    }

    function findHandleAtPoint(px, py) {
        const displayScale = getDisplayScale();
        const hitRadius = Math.max(10, 12 * displayScale);

        // Prioritize selected/hovered face handles first
        const orderedFaces = [...detectedFaces].sort((a, b) => {
            if (a.id === selectedFaceId) return -1;
            if (b.id === selectedFaceId) return 1;
            if (a.id === hoveredFaceId) return -1;
            if (b.id === hoveredFaceId) return 1;
            return (a.rect.w * a.rect.h) - (b.rect.w * b.rect.h);
        });

        for (const face of orderedFaces) {
            for (const handle of getHandlesForRect(face.rect)) {
                if (Math.hypot(px - handle.x, py - handle.y) <= hitRadius) {
                    return { face, handle };
                }
            }
        }

        return null;
    }

    function renderScene(targetCtx = ctx, targetCanvas = canvas, showOutlines = showOutlinesToggle.checked) {
        if (!currentImage) return;

        targetCtx.clearRect(0, 0, targetCanvas.width, targetCanvas.height);
        targetCtx.drawImage(currentImage, 0, 0, targetCanvas.width, targetCanvas.height);

        for (const face of detectedFaces) {
            if (face.blurred) {
                applyFaceMask(targetCtx, currentImage, face.rect);
            }
        }

        if (!showOutlines) return;

        const scaleFactor = Math.max(1, getDisplayScale());
        const baseLineWidth = Math.max(2, Math.round(2.5 * scaleFactor));
        const fontSize = Math.max(12, Math.round(13 * scaleFactor));
        const padX = Math.round(7 * scaleFactor);
        const padY = Math.round(3.5 * scaleFactor);
        const handleRadius = Math.max(4.5, Math.round(5.5 * scaleFactor));

        for (const face of detectedFaces) {
            const { x, y, w, h } = face.rect;
            const isHovered = face.id === hoveredFaceId;
            const isSelected = face.id === selectedFaceId;
            const strokeColor = face.blurred ? '#ef4444' : (face.isUser ? '#3b82f6' : '#22c55e');

            targetCtx.save();
            targetCtx.strokeStyle = strokeColor;
            targetCtx.lineWidth = (isHovered || isSelected) ? baseLineWidth + 1.5 : baseLineWidth;

            if (!face.blurred) {
                targetCtx.setLineDash([7 * scaleFactor, 4 * scaleFactor]);
            }

            // Draw actual mask outline (oval vs rect)
            targetCtx.beginPath();
            if (blurShape === 'oval') {
                targetCtx.ellipse(x + w / 2, y + h / 2, w / 2, h / 2, 0, 0, Math.PI * 2);
                targetCtx.stroke();

                // Light bounding frame for resize handles when selected/hovered
                if (isSelected || isHovered) {
                    targetCtx.save();
                    targetCtx.strokeStyle = 'rgba(255, 255, 255, 0.45)';
                    targetCtx.lineWidth = Math.max(1, scaleFactor);
                    targetCtx.setLineDash([4 * scaleFactor, 4 * scaleFactor]);
                    targetCtx.strokeRect(x, y, w, h);
                    targetCtx.restore();
                }
            } else {
                targetCtx.strokeRect(x, y, w, h);
            }

            if (isHovered && !dragState) {
                targetCtx.fillStyle = face.blurred
                    ? 'rgba(239, 68, 68, 0.12)'
                    : 'rgba(34, 197, 94, 0.12)';
                targetCtx.fill();
            }

            // Badge label
            targetCtx.setLineDash([]);
            targetCtx.font = `600 ${fontSize}px -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`;
            const labelPrefix = face.isUser ? `${face.label} (${face.confidence}%)` : face.label;
            const badgeText = `${labelPrefix} • ${face.blurred ? 'Blurred' : 'Visible'}`;
            const textMetrics = targetCtx.measureText(badgeText);
            const badgeW = textMetrics.width + padX * 2;
            const badgeH = fontSize + padY * 2;
            const badgeX = Math.max(0, Math.min(x, targetCanvas.width - badgeW));
            const badgeY = y - badgeH - 3 >= 0 ? y - badgeH - 3 : y + 4;

            targetCtx.fillStyle = strokeColor;
            targetCtx.fillRect(badgeX, badgeY, badgeW, badgeH);

            targetCtx.fillStyle = '#ffffff';
            targetCtx.textBaseline = 'top';
            targetCtx.fillText(badgeText, badgeX + padX, badgeY + padY);

            // Resize handles (always prominent on selected/hovered; subtle corners on others)
            const handles = getHandlesForRect(face.rect);
            for (const handle of handles) {
                const isCorner = handle.name.length === 2;
                if (!isSelected && !isHovered && !isCorner) continue;

                const r = (isSelected || isHovered) ? handleRadius : handleRadius * 0.72;
                targetCtx.beginPath();
                targetCtx.arc(handle.x, handle.y, r, 0, Math.PI * 2);
                targetCtx.fillStyle = '#ffffff';
                targetCtx.fill();
                targetCtx.lineWidth = Math.max(1.5, 2 * scaleFactor);
                targetCtx.strokeStyle = isSelected ? '#3b82f6' : strokeColor;
                targetCtx.stroke();
            }

            targetCtx.restore();
        }
    }

    function renderFaceList() {
        const blurredCount = detectedFaces.filter((f) => f.blurred).length;
        faceSummary.textContent = `Detected Faces (${detectedFaces.length}) • ${blurredCount} Blurred`;
        faceList.innerHTML = '';

        if (detectedFaces.length === 0) {
            const empty = document.createElement('div');
            empty.style.color = '#94a3b8';
            empty.style.fontSize = '0.85rem';
            empty.textContent = isLoading ? 'Scanning image...' : 'No faces detected.';
            faceList.appendChild(empty);
            return;
        }

        for (const face of detectedFaces) {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = `face-item${face.id === selectedFaceId ? ' selected' : ''}`;

            const nameWrap = document.createElement('span');
            nameWrap.style.display = 'flex';
            nameWrap.style.flexDirection = 'column';
            nameWrap.style.alignItems = 'flex-start';

            const nameSpan = document.createElement('span');
            nameSpan.className = 'face-name';
            nameSpan.textContent = face.label;

            if (face.isUser) {
                const youTag = document.createElement('span');
                youTag.className = 'tag-you';
                youTag.textContent = `YOU • ${face.confidence}%`;
                nameSpan.appendChild(youTag);
            }

            nameWrap.appendChild(nameSpan);

            if (face.usedRef && !face.isUser) {
                const confSub = document.createElement('span');
                confSub.style.fontSize = '0.72rem';
                confSub.style.color = '#94a3b8';
                confSub.textContent = `${face.confidence}% user match (<90%)`;
                nameWrap.appendChild(confSub);
            }

            const badge = document.createElement('span');
            badge.className = `badge ${face.blurred ? 'badge-blurred' : 'badge-visible'}`;
            badge.textContent = face.blurred ? 'Blurred' : 'Unblurred';

            item.appendChild(nameWrap);
            item.appendChild(badge);

            item.addEventListener('click', () => {
                if (isLoading) return;
                selectedFaceId = face.id;
                face.blurred = !face.blurred;
                renderScene();
                renderFaceList();
            });

            item.addEventListener('mouseenter', () => {
                hoveredFaceId = face.id;
                renderScene();
            });

            item.addEventListener('mouseleave', () => {
                hoveredFaceId = null;
                renderScene();
            });

            faceList.appendChild(item);
        }
    }

    function getCanvasCoordinates(event) {
        const rect = canvas.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;
        return {
            x: (event.clientX - rect.left) * scaleX,
            y: (event.clientY - rect.top) * scaleY,
        };
    }

    function findFaceAtPoint(px, py) {
        const matches = detectedFaces.filter(({ rect }) =>
            px >= rect.x &&
            px <= rect.x + rect.w &&
            py >= rect.y &&
            py <= rect.y + rect.h
        );

        if (matches.length === 0) return null;
        matches.sort((a, b) => (a.rect.w * a.rect.h) - (b.rect.w * b.rect.h));
        return matches[0];
    }

    // --- Interactive Pointer Events (Resize, Move, Toggle) ---

    canvas.addEventListener('pointerdown', (event) => {
        if (isLoading || detectedFaces.length === 0) return;

        const { x, y } = getCanvasCoordinates(event);

        if (showOutlinesToggle.checked) {
            const handleHit = findHandleAtPoint(x, y);
            if (handleHit) {
                selectedFaceId = handleHit.face.id;
                hoveredFaceId = handleHit.face.id;
                dragState = {
                    mode: 'resize',
                    face: handleHit.face,
                    handle: handleHit.handle.name,
                    startX: x,
                    startY: y,
                    startRect: { ...handleHit.face.rect },
                };
                canvas.setPointerCapture(event.pointerId);
                renderScene();
                renderFaceList();
                return;
            }
        }

        const faceHit = findFaceAtPoint(x, y);
        if (faceHit) {
            selectedFaceId = faceHit.id;
            dragState = {
                mode: 'move-or-click',
                face: faceHit,
                startX: x,
                startY: y,
                startRect: { ...faceHit.rect },
                moved: false,
            };
            canvas.setPointerCapture(event.pointerId);
            renderScene();
            renderFaceList();
            return;
        }

        if (selectedFaceId !== null) {
            selectedFaceId = null;
            renderScene();
            renderFaceList();
        }
    });

    canvas.addEventListener('pointermove', (event) => {
        if (isLoading || detectedFaces.length === 0) {
            canvas.style.cursor = 'default';
            return;
        }

        const { x, y } = getCanvasCoordinates(event);
        const displayScale = getDisplayScale();

        if (dragState) {
            const dx = x - dragState.startX;
            const dy = y - dragState.startY;
            const sr = dragState.startRect;
            const imgW = canvas.width;
            const imgH = canvas.height;

            if (dragState.mode === 'move-or-click') {
                if (!dragState.moved && Math.hypot(dx, dy) >= 5 * displayScale) {
                    dragState.moved = true;
                    canvas.style.cursor = 'grabbing';
                }

                if (dragState.moved) {
                    const nextX = Math.max(0, Math.min(imgW - sr.w, Math.round(sr.x + dx)));
                    const nextY = Math.max(0, Math.min(imgH - sr.h, Math.round(sr.y + dy)));
                    dragState.face.rect.x = nextX;
                    dragState.face.rect.y = nextY;
                    renderScene();
                }
                return;
            }

            if (dragState.mode === 'resize') {
                const minSize = Math.max(16, Math.round(16 * displayScale));
                let x1 = sr.x;
                let y1 = sr.y;
                let x2 = sr.x + sr.w;
                let y2 = sr.y + sr.h;
                const hName = dragState.handle;

                if (hName.includes('w')) {
                    x1 = Math.max(0, Math.min(x2 - minSize, Math.round(sr.x + dx)));
                }
                if (hName.includes('e')) {
                    x2 = Math.min(imgW, Math.max(x1 + minSize, Math.round(sr.x + sr.w + dx)));
                }
                if (hName.includes('n')) {
                    y1 = Math.max(0, Math.min(y2 - minSize, Math.round(sr.y + dy)));
                }
                if (hName.includes('s')) {
                    y2 = Math.min(imgH, Math.max(y1 + minSize, Math.round(sr.y + sr.h + dy)));
                }

                dragState.face.rect = {
                    x: x1,
                    y: y1,
                    w: x2 - x1,
                    h: y2 - y1,
                };
                renderScene();
                return;
            }
        }

        // Hover cursors
        if (showOutlinesToggle.checked) {
            const handleHit = findHandleAtPoint(x, y);
            if (handleHit) {
                canvas.style.cursor = handleHit.handle.cursor;
                if (hoveredFaceId !== handleHit.face.id) {
                    hoveredFaceId = handleHit.face.id;
                    renderScene();
                }
                return;
            }
        }

        const hit = findFaceAtPoint(x, y);
        const nextHoverId = hit ? hit.id : null;
        canvas.style.cursor = hit ? 'pointer' : 'default';

        if (nextHoverId !== hoveredFaceId) {
            hoveredFaceId = nextHoverId;
            renderScene();
        }
    });

    function finishPointerInteraction(event) {
        if (!dragState) return;

        if (canvas.hasPointerCapture(event.pointerId)) {
            canvas.releasePointerCapture(event.pointerId);
        }

        if (dragState.mode === 'move-or-click' && !dragState.moved) {
            dragState.face.blurred = !dragState.face.blurred;
            renderScene();
            renderFaceList();
        }

        canvas.style.cursor = 'pointer';
        dragState = null;
    }

    canvas.addEventListener('pointerup', finishPointerInteraction);
    canvas.addEventListener('pointercancel', finishPointerInteraction);

    canvas.addEventListener('pointerleave', () => {
        if (!dragState && hoveredFaceId !== null) {
            hoveredFaceId = null;
            renderScene();
        }
    });

    // --- Shape, Pixelation & Sticker Controls ---

    shapeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            blurShape = btn.dataset.shape;
            shapeButtons.forEach((b) => b.classList.toggle('active', b === btn));

            const isSticker = blurShape === 'sticker';
            pixelLevelGroup.style.display = isSticker ? 'none' : 'block';
            stickerPickerGroup.style.display = isSticker ? 'block' : 'none';

            renderScene();
        });
    });

    pixelLevelButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            pixelLevel = btn.dataset.level;
            pixelLevelButtons.forEach((b) => b.classList.toggle('active', b === btn));
            renderScene();
        });
    });

    stickerButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            stickerType = btn.dataset.sticker;
            stickerButtons.forEach((b) => b.classList.toggle('active', b === btn));
            renderScene();
        });
    });

    // --- Upload & Toolbar Actions ---

    browseBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        imageInput.click();
    });

    dropzone.addEventListener('click', () => imageInput.click());

    imageInput.addEventListener('change', (e) => {
        handleFileSelected(e.target.files[0]);
    });

    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('dragover');
    });

    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        const file = e.dataTransfer.files[0];
        if (file) handleFileSelected(file);
    });

    showOutlinesToggle.addEventListener('change', () => renderScene());

    blurAllBtn.addEventListener('click', () => {
        detectedFaces.forEach((f) => { f.blurred = true; });
        renderScene();
        renderFaceList();
    });

    unblurAllBtn.addEventListener('click', () => {
        detectedFaces.forEach((f) => { f.blurred = false; });
        renderScene();
        renderFaceList();
    });

    resetBoxesBtn.addEventListener('click', () => {
        detectedFaces.forEach((f) => {
            f.rect = { ...f.originalRect };
        });
        renderScene();
    });

    downloadBtn.addEventListener('click', () => {
        if (!currentImage) return;

        const exportCanvas = document.createElement('canvas');
        exportCanvas.width = canvas.width;
        exportCanvas.height = canvas.height;
        const exportCtx = exportCanvas.getContext('2d');

        renderScene(exportCtx, exportCanvas, false);

        const link = document.createElement('a');
        link.download = 'blurred-faces.png';
        link.href = exportCanvas.toDataURL('image/png');
        link.click();
    });

    resetBtn.addEventListener('click', resetApp);
})();
</script>
@endpush