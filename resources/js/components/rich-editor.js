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
            if (files.length === 0) return;
            e.preventDefault();
            for (const file of files) {
                await this.uploadAndInsert(file);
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

            // Strip any base64 data:image from pasted HTML
            const html = e.clipboardData?.getData('text/html');
            if (html && /data:image\//i.test(html)) {
                e.preventDefault();
                const text = e.clipboardData.getData('text/plain') || '';
                document.execCommand('insertText', false, text);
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
