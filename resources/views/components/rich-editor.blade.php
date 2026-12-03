@props([
    'name' => null,
    'value' => '',
    'uploadUrl' => '',
    'placeholder' => 'Tulis konten atau tempel/tarik gambar di sini...',
    'compact' => false,
    'xModel' => null,
    'id' => null,
    'nameBinding' => null,
    'uploadUrlBinding' => null,
])

<div
    x-data="richEditor({
        value: @js(\App\Services\HtmlSanitizer::sanitize($value)),
        uploadUrl: @js($uploadUrl),
        placeholder: @js($placeholder),
        compact: @js($compact),
    })"
    @if($uploadUrlBinding) x-init="$watch(() => {{ $uploadUrlBinding }}, (url) => uploadUrl = url)" @endif
    @if($id) id="{{ $id }}" @endif
    {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white overflow-hidden transition-all focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/15']) }}
    :class="isDragging ? 'border-primary ring-2 ring-primary/20 bg-primary-50/30' : ''"
>
    @if($name || $nameBinding)
        <input type="hidden" @if($name) name="{{ $name }}" @endif @if($nameBinding) :name="{{ $nameBinding }}" @endif :value="value" />
    @endif

    <!-- Hidden File Inputs -->
    <input type="file" x-ref="fileInput" accept="image/jpeg,image/png,image/gif,image/webp" multiple class="hidden" @change="handleFileInput($event)">
    <input type="file" x-ref="replaceInput" accept="image/jpeg,image/png,image/gif,image/webp" class="hidden" @change="handleReplaceFile($event)">

    <!-- Toolbar -->
    <div class="flex flex-wrap items-center justify-between gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200/80">
        <div class="flex flex-wrap items-center gap-0.5">
            <button type="button" @mousedown.prevent @click="exec('bold')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Tebal (Bold)" aria-label="Tebal">
                <i data-lucide="bold" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="exec('italic')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Miring (Italic)" aria-label="Miring">
                <i data-lucide="italic" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="exec('underline')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Garis Bawah (Underline)" aria-label="Garis bawah">
                <i data-lucide="underline" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="exec('strikeThrough')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Coret (Strikethrough)" aria-label="Coret">
                <i data-lucide="strikethrough" class="w-3.5 h-3.5"></i>
            </button>

            <span class="w-px h-4 bg-slate-200 mx-1"></span>

            <button type="button" @mousedown.prevent @click="formatBlock('h1')" class="px-1.5 py-1 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Heading 1">H1</button>
            <button type="button" @mousedown.prevent @click="formatBlock('h2')" class="px-1.5 py-1 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Heading 2">H2</button>
            <button type="button" @mousedown.prevent @click="formatBlock('h3')" class="px-1.5 py-1 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Heading 3">H3</button>
            <button type="button" @mousedown.prevent @click="formatBlock('p')" class="px-1.5 py-1 rounded-lg text-[11px] font-medium text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Paragraf">P</button>

            <span class="w-px h-4 bg-slate-200 mx-1"></span>

            <button type="button" @mousedown.prevent @click="exec('insertUnorderedList')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Daftar Poin (Bullet List)">
                <i data-lucide="list" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="exec('insertOrderedList')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Daftar Bernomor (Ordered List)">
                <i data-lucide="list-ordered" class="w-3.5 h-3.5"></i>
            </button>

            <span class="w-px h-4 bg-slate-200 mx-1"></span>

            <button type="button" @mousedown.prevent @click="exec('justifyLeft')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Rata Kiri">
                <i data-lucide="align-left" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="exec('justifyCenter')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Rata Tengah">
                <i data-lucide="align-center" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="exec('justifyRight')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Rata Kanan">
                <i data-lucide="align-right" class="w-3.5 h-3.5"></i>
            </button>

            <button type="button" @mousedown.prevent @click="insertLink()" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Sisipkan tautan" aria-label="Sisipkan tautan">
                <i data-lucide="link" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="insertBlockquote()" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Blockquote" aria-label="Blockquote">
                <i data-lucide="quote" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="insertTable()" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Sisipkan tabel" aria-label="Sisipkan tabel">
                <i data-lucide="table" class="w-3.5 h-3.5"></i>
            </button>

            <span class="w-px h-4 bg-slate-200 mx-1"></span>

            <button type="button" @mousedown.prevent @click="exec('undo')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Urungkan" aria-label="Urungkan">
                <i data-lucide="undo-2" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" @mousedown.prevent @click="exec('redo')" class="p-1.5 rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-2xs transition-colors" title="Ulangi" aria-label="Ulangi">
                <i data-lucide="redo-2" class="w-3.5 h-3.5"></i>
            </button>

            @if($uploadUrl || $uploadUrlBinding)
            <span class="w-px h-4 bg-slate-200 mx-1"></span>
            <button type="button" @mousedown.prevent @click="triggerImagePick()" :disabled="uploading" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-xs font-semibold text-primary hover:bg-primary-50 transition-colors disabled:opacity-50" title="Sisipkan / Unggah Gambar">
                <i data-lucide="image-plus" class="w-3.5 h-3.5"></i>
                <span x-show="!uploading">{{ $compact ? 'Gambar' : 'Sisipkan Gambar' }}</span>
                <span x-show="uploading" x-cloak>Mengunggah...</span>
            </button>
            @endif
        </div>

        <span class="text-[10px] text-slate-400 hidden sm:inline" x-show="!compact">
            Drag &amp; drop atau Ctrl+V gambar
        </span>
    </div>

    <!-- Selected Image Action Bar -->
    <div x-show="selectedImg" x-cloak class="px-3 py-1.5 bg-primary-50/70 border-b border-primary-100 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-1.5">
            <span class="font-semibold text-primary-700 text-[11px]">Ukuran Gambar:</span>
            <button type="button" @click="resizeSelected('25%')" class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:border-primary text-[11px] font-medium">25%</button>
            <button type="button" @click="resizeSelected('50%')" class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:border-primary text-[11px] font-medium">50%</button>
            <button type="button" @click="resizeSelected('75%')" class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:border-primary text-[11px] font-medium">75%</button>
            <button type="button" @click="resizeSelected('100%')" class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:border-primary text-[11px] font-medium">100%</button>
        </div>
        <div class="flex items-center gap-1.5">
            <button type="button" @click="previewSelected()" class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200 hover:text-primary text-[11px] font-semibold">
                <i data-lucide="zoom-in" class="w-3 h-3"></i><span>Pratinjau</span>
            </button>
            <button type="button" @click="replaceSelected()" class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200 hover:text-primary text-[11px] font-semibold">
                <i data-lucide="refresh-cw" class="w-3 h-3"></i><span>Ganti</span>
            </button>
            <button type="button" @click="deleteSelected()" class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-[11px] font-semibold">
                <i data-lucide="trash-2" class="w-3 h-3"></i><span>Hapus</span>
            </button>
        </div>
    </div>

    <!-- Error Notice -->
    <div x-show="uploadError" x-cloak class="px-3 py-1.5 bg-rose-50 border-b border-rose-200 text-rose-700 text-xs flex items-center justify-between">
        <span x-text="uploadError"></span>
        <button type="button" @click="uploadError = ''" class="text-rose-500 hover:text-rose-700 font-bold">&times;</button>
    </div>

    <!-- Editable Area -->
    <div
        x-ref="editor"
        contenteditable="true"
        role="textbox"
        aria-multiline="true"
        @input="syncFromEditor()"
        @blur="syncFromEditor()"
        @click="handleEditorClick($event)"
        @paste="handlePaste($event)"
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop="handleDrop($event)"
        data-placeholder="{{ $placeholder }}"
        class="rich-content px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none overflow-y-auto {{ $compact ? 'min-h-[64px] max-h-[180px]' : 'min-h-[120px] max-h-[340px]' }}"
    ></div>

    <!-- Lightbox Preview Modal -->
    <div x-show="previewSrc" x-cloak @click.self="previewSrc = null" class="fixed inset-0 z-[200] bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="relative max-w-3xl max-h-[90vh] bg-white rounded-2xl p-2 shadow-2xl">
            <button type="button" @click="previewSrc = null" class="absolute -top-3 -right-3 w-8 h-8 rounded-full bg-white border border-slate-200 text-slate-700 hover:text-rose-600 shadow-md flex items-center justify-center font-bold">&times;</button>
            <img :src="previewSrc" alt="Pratinjau Gambar" class="max-h-[82vh] max-w-full rounded-xl object-contain">
        </div>
    </div>
</div>
