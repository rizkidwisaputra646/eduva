const allowedPasteTags = new Set([
    'P', 'BR', 'DIV', 'SPAN', 'STRONG', 'B', 'EM', 'I', 'U', 'S', 'STRIKE', 'DEL',
    'OL', 'UL', 'LI', 'SUB', 'SUP', 'H1', 'H2', 'H3', 'BLOCKQUOTE', 'CODE', 'PRE',
    'IMG', 'A', 'TABLE', 'THEAD', 'TBODY', 'TFOOT', 'TR', 'TH', 'TD',
]);

function isSafePastedUrl(value) {
    const url = value.trim();
    if (!url || /[\u0000-\u0020\\]/.test(url) || url.startsWith('//')) return false;
    if (/^(https?:\/\/|mailto:)/i.test(url)) return true;
    if (/^[a-z][a-z0-9+.-]*:/i.test(url)) return false;
    return true;
}

function isSafePastedImageUrl(value) {
    const url = value.trim();
    return /^https?:\/\/[^\s\\]+$/i.test(url)
        || /^\/(?:quiz-media|rich-content-media)\/\d+\/[A-Za-z0-9._-]+$/.test(url);
}

function sanitizePastedNode(node) {
    for (const child of Array.from(node.childNodes)) {
        if (!(child instanceof Element)) continue;

        if (!allowedPasteTags.has(child.tagName)) {
            if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'FORM', 'LINK', 'META'].includes(child.tagName)) {
                child.remove();
            } else {
                sanitizePastedNode(child);
                child.replaceWith(...Array.from(child.childNodes));
            }
            continue;
        }

        const tag = child.tagName;
        for (const attribute of Array.from(child.attributes)) {
            const name = attribute.name.toLowerCase();
            const value = attribute.value.trim();
            let keep = false;

            if (tag === 'IMG') {
                keep = name === 'src' ? isSafePastedImageUrl(value)
                    : ['alt', 'title'].includes(name)
                        || (['width', 'height'].includes(name) && /^\d+(%|px)?$/.test(value) && parseInt(value, 10) <= 10000)
                        || (name === 'class' && value.split(/\s+/).every((item) => ['rounded-xl', 'border', 'border-slate-200', 'my-2'].includes(item)));
            } else if (tag === 'A') {
                keep = name === 'href' ? isSafePastedUrl(value)
                    : name === 'target' && ['_blank', '_self'].includes(value)
                        || name === 'title';
            } else if (['TH', 'TD'].includes(tag)) {
                keep = ['colspan', 'rowspan'].includes(name) && /^[1-9]\d{0,2}$/.test(value) && parseInt(value, 10) <= 100
                    || (tag === 'TH' && name === 'scope' && ['col', 'row', 'colgroup', 'rowgroup'].includes(value));
            }

            if (name === 'style') {
                const textAlign = value.match(/(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\s*(?:;|$)/i);
                const dimension = tag === 'IMG' ? value.match(/(?:^|;)\s*(width|max-width|height)\s*:\s*(\d+(?:px|%)|auto)\s*(?:;|$)/i) : null;
                child.removeAttribute(attribute.name);
                if (textAlign) child.style.textAlign = textAlign[1].toLowerCase();
                if (dimension) child.style.setProperty(dimension[1].toLowerCase(), dimension[2].toLowerCase());
                continue;
            }

            if (name.startsWith('on') || !keep) child.removeAttribute(attribute.name);
        }

        if (tag === 'IMG' && !child.hasAttribute('src')) {
            child.remove();
            continue;
        }
        if (tag === 'A' && child.getAttribute('target') === '_blank') {
            child.setAttribute('rel', 'noopener noreferrer');
        }
        sanitizePastedNode(child);
    }
}

function sanitizePastedHtml(html) {
    const template = document.createElement('template');
    template.innerHTML = html;
    sanitizePastedNode(template.content);
    return template.innerHTML;
}

export function richEditor(config = {}) {
    return {
        value: config.value || '',
        uploadUrl: config.uploadUrl || '',
        placeholder: config.placeholder || 'Tulis teks atau sisipkan gambar...',
        compact: Boolean(config.compact),
        uploading: false,
        uploadError: '',
        isDragging: false,
        selectedImg: null,
        previewSrc: null,
        _syncingFromSelf: false,

        init() {
            this.$nextTick(() => {
                if (this.$refs.editor) {
                    this.$refs.editor.innerHTML = this.value || '';
                }
                if (window.refreshLucideIcons) {
                    window.refreshLucideIcons();
                }
            });

            this.$watch('value', (newVal) => {
                if (this._syncingFromSelf) {
                    this._syncingFromSelf = false;
                    return;
                }
                if (this.$refs.editor && this.$refs.editor.innerHTML !== (newVal || '')) {
                    this.$refs.editor.innerHTML = newVal || '';
                    this.selectedImg = null;
                }
            });
        },

        setContent(html) {
            this.value = html || '';
            if (this.$refs.editor) {
                this.$refs.editor.innerHTML = this.value;
            }
            this.selectedImg = null;
        },

        syncFromEditor() {
            if (!this.$refs.editor) return;
            this._syncingFromSelf = true;
            let html = this.$refs.editor.innerHTML;
            if (html === '<br>' || html === '<p><br></p>') {
                html = '';
            }
            this.value = html;
            if (typeof config.onChange === 'function') {
                config.onChange(this.value);
            }
            this.$dispatch('rich-editor-change', { value: this.value });
        },

        exec(command, val = null) {
            if (!this.$refs.editor) return;
            this.$refs.editor.focus();
            document.execCommand(command, false, val);
            this.syncFromEditor();
        },

        formatBlock(tag) {
            if (!['p', 'h1', 'h2', 'h3'].includes(tag) || !this.$refs.editor) return;
            this.$refs.editor.focus();
            document.execCommand('formatBlock', false, `<${tag}>`);
            this.syncFromEditor();
        },

        insertLink() {
            if (!this.$refs.editor) return;
            const url = window.prompt('Masukkan URL tautan:')?.trim();
            if (!url) return;
            if (/[\u0000-\u0020\\]/.test(url) || url.startsWith('//') || /^[a-z][a-z0-9+.-]*:/i.test(url) && !/^(https?:\/\/|mailto:)/i.test(url)) {
                this.uploadError = 'Gunakan tautan HTTP, HTTPS, email, atau alamat relatif yang aman.';
                return;
            }

            this.uploadError = '';
            this.$refs.editor.focus();
            document.execCommand('createLink', false, url);
            this.syncFromEditor();
        },

        insertBlockquote() {
            if (!this.$refs.editor) return;
            this.$refs.editor.focus();
            document.execCommand('formatBlock', false, '<blockquote>');
            this.syncFromEditor();
        },

        insertTable() {
            if (!this.$refs.editor) return;
            this.$refs.editor.focus();
            document.execCommand(
                'insertHTML',
                false,
                '<table><thead><tr><th>Kolom 1</th><th>Kolom 2</th></tr></thead><tbody><tr><td><br></td><td><br></td></tr></tbody></table><p><br></p>',
            );
            this.syncFromEditor();
        },

        handleEditorClick(e) {
            if (e.target && e.target.tagName === 'IMG') {
                this.selectedImg = e.target;
            } else {
                this.selectedImg = null;
            }
        },

        resizeSelected(width) {
            if (!this.selectedImg) return;
            this.selectedImg.style.width = width;
            this.selectedImg.style.maxWidth = '100%';
            this.selectedImg.style.height = 'auto';
            this.syncFromEditor();
        },

        previewSelected() {
            if (!this.selectedImg) return;
            this.previewSrc = this.selectedImg.getAttribute('src');
        },

        replaceSelected() {
            if (!this.selectedImg || !this.$refs.replaceInput) return;
            this.$refs.replaceInput.click();
        },

        async handleReplaceFile(e) {
            const file = e.target.files?.[0];
            e.target.value = '';
            if (!file || !this.selectedImg) return;
            const url = await this.uploadFile(file);
            if (url) {
                this.selectedImg.setAttribute('src', url);
                this.syncFromEditor();
            }
        },

        deleteSelected() {
            if (!this.selectedImg) return;
            this.selectedImg.remove();
            this.selectedImg = null;
            this.syncFromEditor();
        },

        triggerImagePick() {
            if (!this.uploadUrl) {
                this.uploadError = 'Upload gambar belum dikonfigurasi.';
                return;
            }
            this.$refs.fileInput?.click();
        },

        async handleFileInput(e) {
            const files = Array.from(e.target.files || []);
            e.target.value = '';
            for (const file of files) {
                await this.uploadAndInsert(file);
            }
        },

        async handleDrop(e) {
            this.isDragging = false;
            const files = Array.from(e.dataTransfer?.files || []).filter(f => f.type.startsWith('image/'));
            if (files.length > 0) {
                e.preventDefault();
                for (const file of files) {
                    await this.uploadAndInsert(file);
                }
                return;
            }

            const html = e.dataTransfer?.getData('text/html');
            if (html) {
                e.preventDefault();
                this.$refs.editor?.focus();
                document.execCommand('insertHTML', false, sanitizePastedHtml(html));
                this.syncFromEditor();
            }
        },

        async handlePaste(e) {
            const items = Array.from(e.clipboardData?.items || []);
            const imageItems = items.filter(item => item.type.startsWith('image/'));
            if (imageItems.length > 0) {
                e.preventDefault();
                for (const item of imageItems) {
                    const file = item.getAsFile();
                    if (file) {
                        await this.uploadAndInsert(file);
                    }
                }
                return;
            }

            const html = e.clipboardData?.getData('text/html');
            if (html) {
                e.preventDefault();
                this.$refs.editor?.focus();
                document.execCommand('insertHTML', false, sanitizePastedHtml(html));
                this.syncFromEditor();
            }
        },

        async uploadAndInsert(file) {
            const url = await this.uploadFile(file);
            if (!url || !this.$refs.editor) return;
            this.$refs.editor.focus();
            const imgHtml = `<img src="${url}" alt="Gambar Soal" style="width: 360px; max-width: 100%; height: auto;" class="rounded-xl border border-slate-200 my-2" />`;
            document.execCommand('insertHTML', false, imgHtml);
            this.syncFromEditor();
        },

        async uploadFile(file) {
            if (!this.uploadUrl) {
                this.uploadError = 'Endpoint upload gambar tidak tersedia.';
                return null;
            }
            if (!file.type.startsWith('image/')) {
                this.uploadError = 'Hanya file gambar (JPEG, PNG, GIF, WebP) yang diizinkan.';
                return null;
            }
            if (file.size > 5 * 1024 * 1024) {
                this.uploadError = 'Ukuran gambar maksimal 5MB.';
                return null;
            }

            this.uploading = true;
            this.uploadError = '';

            try {
                const formData = new FormData();
                formData.append('image', file);

                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(this.uploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await res.json();
                if (!res.ok) {
                    this.uploadError = data.message || 'Gagal mengunggah gambar.';
                    return null;
                }
                return data.url;
            } catch (err) {
                this.uploadError = 'Koneksi gagal saat mengunggah gambar.';
                return null;
            } finally {
                this.uploading = false;
            }
        },
    };
}
