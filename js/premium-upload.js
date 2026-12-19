/**
 * Eighteen ERP — Premium Attachment Upload Component (AlpineJS 3.x)
 * - Drag & drop + click-to-browse with real <input type="file"> DataTransfer sync
 * - Client-side extension & file size guard
 * - Live 56x56 thumbnail for images and crisp styled document badges for PDF/vector/office files
 * - Click thumbnail or "Pratinjau" to inspect images or embedded PDF documents before uploading
 */
(function () {
    'use strict';

    function formatBytes(bytes) {
        const size = Number(bytes) || 0;
        if (size < 1024) return size + ' B';
        if (size < 1024 * 1024) return (size / 1024).toFixed(1) + ' KB';
        return (size / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function parseAllowedExtensions(acceptStr) {
        if (!acceptStr || typeof acceptStr !== 'string') return [];
        return acceptStr
            .split(',')
            .map(s => s.trim().toLowerCase())
            .filter(Boolean);
    }

    function matchesAccept(file, allowedList) {
        if (!allowedList.length) return true;
        const name = (file.name || '').toLowerCase();
        const type = (file.type || '').toLowerCase();
        return allowedList.some(rule => {
            if (rule === '*/*') return true;
            if (rule.endsWith('/*')) {
                const prefix = rule.slice(0, -1);
                return type.startsWith(prefix);
            }
            if (rule.startsWith('.')) {
                return name.endsWith(rule);
            }
            return type === rule;
        });
    }

    document.addEventListener('alpine:init', function () {
        Alpine.data('premiumFileUpload', function (config = {}) {
            const accept = config.accept || '.jpg,.jpeg,.png,.webp,.pdf';
            const maxMb = Number(config.maxMb) > 0 ? Number(config.maxMb) : 10;
            const allowedList = parseAllowedExtensions(accept);
            const resetEvent = config.resetEvent || '';

            return {
                dragging: false,
                file: null,
                errorMsg: '',
                _resetHandler: null,

                init() {
                    if (resetEvent) {
                        this._resetHandler = () => this.clearFile(false);
                        window.addEventListener(resetEvent, this._resetHandler);
                    }
                },

                destroy() {
                    if (this._resetHandler && resetEvent) {
                        window.removeEventListener(resetEvent, this._resetHandler);
                    }
                    this.revokeUrl();
                },

                revokeUrl() {
                    if (this.file && this.file.url) {
                        try {
                            URL.revokeObjectURL(this.file.url);
                        } catch (e) {}
                    }
                },

                triggerPicker() {
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.click();
                    }
                },

                onInputChange(event) {
                    const picked = event.target.files && event.target.files[0] ? event.target.files[0] : null;
                    if (!picked) {
                        this.clearFile(true);
                        return;
                    }
                    this.applyFile(picked, false);
                },

                onDrop(event) {
                    this.dragging = false;
                    const dropped = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0]
                        ? event.dataTransfer.files[0]
                        : null;
                    if (!dropped) return;
                    this.applyFile(dropped, true);
                },

                applyFile(rawFile, syncToInput) {
                    this.errorMsg = '';

                    if (!matchesAccept(rawFile, allowedList)) {
                        this.errorMsg = `Format berkas tidak didukung. Gunakan: ${accept.replace(/\./g, '').toUpperCase().replace(/,/g, ', ')}.`;
                        this.clearFile(true, true);
                        return;
                    }

                    const maxBytes = maxMb * 1024 * 1024;
                    if (rawFile.size > maxBytes) {
                        this.errorMsg = `Ukuran berkas melebihi batas maksimal ${maxMb} MB (${formatBytes(rawFile.size)}).`;
                        this.clearFile(true, true);
                        return;
                    }

                    if (syncToInput && this.$refs.fileInput && typeof DataTransfer !== 'undefined') {
                        try {
                            const dt = new DataTransfer();
                            dt.items.add(rawFile);
                            this.$refs.fileInput.files = dt.files;
                        } catch (e) {}
                    }

                    this.revokeUrl();

                    const ext = (rawFile.name.split('.').pop() || 'FILE').toUpperCase().slice(0, 5);
                    const mime = (rawFile.type || '').toLowerCase();
                    const isImage = mime.startsWith('image/') || /\.(jpe?g|png|webp|gif)$/i.test(rawFile.name);
                    const isPdf = mime === 'application/pdf' || /\.pdf$/i.test(rawFile.name);
                    const url = (isImage || isPdf) ? URL.createObjectURL(rawFile) : null;

                    this.file = {
                        raw: rawFile,
                        name: rawFile.name,
                        ext: ext,
                        size: rawFile.size,
                        sizeText: formatBytes(rawFile.size),
                        isImage: isImage,
                        isPdf: isPdf,
                        url: url,
                    };

                    this.$dispatch('file-changed', {
                        file: rawFile,
                        name: rawFile.name,
                        size: rawFile.size,
                        sizeText: this.file.sizeText,
                        ext: ext,
                        isImage: isImage,
                        isPdf: isPdf,
                    });
                },

                clearFile(emitEvent = true, keepError = false) {
                    this.revokeUrl();
                    this.file = null;
                    if (!keepError) {
                        this.errorMsg = '';
                    }
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.value = '';
                    }
                    if (emitEvent) {
                        this.$dispatch('file-changed', { file: null });
                    }
                },

                openPreview() {
                    if (!this.file) return;
                    window.dispatchEvent(new CustomEvent('app:preview-file', {
                        detail: {
                            url: this.file.url,
                            name: this.file.name,
                            ext: this.file.ext,
                            sizeText: this.file.sizeText,
                            isImage: this.file.isImage,
                            isPdf: this.file.isPdf,
                        }
                    }));
                }
            };
        });
    });
})();
