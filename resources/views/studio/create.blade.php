<x-studio-layout :pageTitle="'Upload Experience Baru'">
    <div class="max-w-3xl mx-auto">
        {{-- Quick Start Guide --}}
        <div x-data="{ open: false }" class="bg-blue-50 border border-blue-200 dark:bg-blue-900/20 dark:border-blue-800 rounded-xl mb-6">
            <button @click="open = !open" class="w-full flex items-center justify-between px-6 py-4 text-left">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="font-semibold text-blue-900 dark:text-blue-200">Panduan Upload Experience</span>
                </div>
                <svg class="w-5 h-5 text-blue-600 transition-transform" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="open" x-collapse class="px-6 pb-4">
                <div class="text-sm text-blue-800 dark:text-blue-300 space-y-3">
                    <p><strong>Struktur ZIP Package:</strong></p>
                    <pre class="bg-blue-100 dark:bg-blue-800/30 dark:text-blue-200 rounded-lg p-3 text-xs font-mono">simulation.zip
├── manifest.json      # Metadata experience
├── index.html         # File entry point
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
└── README.md          # Dokumentasi (opsional)</pre>
                    <p><strong>Format manifest.json:</strong></p>
                    <pre class="bg-blue-100 dark:bg-blue-800/30 dark:text-blue-200 rounded-lg p-3 text-xs font-mono">{
    "name": "Hukum Newton",
    "version": "1.0.0",
    "category": "Fisika",
    "description": "Interactive experience...",
    "entryPoint": "index.html"
}</pre>
                    <p class="text-blue-700 dark:text-blue-300 text-sm space-y-1">
                        <span class="flex items-center gap-1.5"><svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Pastikan <code>index.html</code> ada di root ZIP</span>
                        <span class="flex items-center gap-1.5"><svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Ukuran maksimal: 50MB</span>
                        <span class="flex items-center gap-1.5"><svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Format yang didukung: .html, .js, .css, .json</span>
                    </p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('studio.simulations.store') }}" enctype="multipart/form-data" x-data="studioUpload()">
            @csrf

            <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Informasi Dasar</h3>

                {{-- Title --}}
                <div class="mb-4">
                    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Judul Experience <span class="text-red-500">*</span></label>
                    <input type="text" name="title" id="title" value="{{ old('title') }}" required maxlength="255"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm @error('title') border-red-500 @enderror"
                           placeholder="Contoh: Hukum Newton" />
                    @error('title')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="mb-4" x-data="{ descText: '{{ Str::replace("'", "\\'", old('description')) }}' }">
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="description" id="description" rows="4" maxlength="5000" x-model="descText"
                              class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm @error('description') border-red-500 @enderror"
                              placeholder="Jelaskan experience Anda...">{{ old('description') }}</textarea>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1 text-right"><span x-text="descText.length"></span>/5000 karakter</p>
                    @error('description')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Category --}}
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kategori <span class="text-red-500">*</span></label>
                        <select name="category" id="category" required
                                class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm @error('category') border-red-500 @enderror">
                            <option value="">Pilih Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ old('category') === $cat->slug ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="subcategory" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sub-kategori</label>
                        <input type="text" name="subcategory" id="subcategory" value="{{ old('subcategory') }}" maxlength="100"
                               class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                               placeholder="Opsional" />
                    </div>
                </div>

                {{-- Tags --}}
                <div class="mb-4">
                    <label for="tags" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tags</label>
                    <input type="text" name="tags" id="tags" value="{{ old('tags') }}" maxlength="500"
                           class="w-full px-4 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                           placeholder="fisika, newton, mekanika (pisahkan dengan koma)" />
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Pisahkan dengan koma</p>
                </div>
            </div>

            {{-- Simulation Package --}}
            <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Package Experience</h3>

                {{-- ZIP Upload --}}
                <div class="mb-4">
                    <label for="simulation_zip" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">File ZIP <span class="text-red-500">*</span></label>
                    <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-6 text-center hover:border-blue-400 transition cursor-pointer"
                         @click="$refs.zipInput.click()" @dragover.prevent @drop.prevent="handleZipDrop($event)">
                        <template x-if="!zipName">
                            <div>
                                <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Klik atau seret file ZIP ke sini</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Maksimal 50MB. Berisi index.html, assets, dan manifest.json (opsional)</p>
                            </div>
                        </template>
                        <template x-if="zipName">
                            <div>
                                <svg class="w-8 h-8 text-green-500 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="zipName"></p>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1" x-text="zipSize"></p>
                            </div>
                        </template>
                    </div>
                    <input type="file" name="simulation_zip" x-ref="zipInput" accept=".zip" required
                           class="hidden" @change="handleZipSelect($event)" />
                    @error('simulation_zip')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Thumbnail --}}
                <div>
                    <label for="thumbnail" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Thumbnail</label>
                    <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-blue-400 transition cursor-pointer"
                         @click="$refs.thumbInput.click()">
                        <template x-if="!thumbPreview">
                            <div>
                                <svg class="w-8 h-8 text-gray-300 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Upload thumbnail (opsional)</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500">JPEG/PNG/WebP, maks 2MB</p>
                            </div>
                        </template>
                        <template x-if="thumbPreview">
                            <div>
                                <img :src="thumbPreview" class="w-32 h-20 object-cover rounded-lg mx-auto" />
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1" x-text="thumbName"></p>
                            </div>
                        </template>
                    </div>
                    <input type="file" name="thumbnail" x-ref="thumbInput" accept="image/jpeg,image/png,image/webp"
                           class="hidden" @change="handleThumbSelect($event)" />
                    @error('thumbnail')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Publish Options --}}
            <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Opsi Publikasi</h3>
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_published" value="1" {{ old('is_published') ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" />
                    <div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white">Publikasikan sekarang</span>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Jika tidak dicentang, experience akan disimpan sebagai draft</p>
                    </div>
                </label>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-3">
                <a href="{{ route('studio.simulations') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 dark:text-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 rounded-lg transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition"
                        :disabled="uploading">
                    <span x-show="!uploading">Upload Experience</span>
                    <span x-show="uploading" class="flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" class="opacity-75"></path></svg>
                        Mengupload...
                    </span>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        function studioUpload() {
            return {
                uploading: false,
                zipName: '',
                zipSize: '',
                thumbPreview: '',
                thumbName: '',
                handleZipSelect(e) {
                    const file = e.target.files[0];
                    if (file) {
                        this.zipName = file.name;
                        this.zipSize = this.formatSize(file.size);
                    }
                },
                handleZipDrop(e) {
                    const file = e.dataTransfer.files[0];
                    if (file && file.name.endsWith('.zip')) {
                        this.$refs.zipInput.files = e.dataTransfer.files;
                        this.zipName = file.name;
                        this.zipSize = this.formatSize(file.size);
                    }
                },
                handleThumbSelect(e) {
                    const file = e.target.files[0];
                    if (file) {
                        this.thumbName = file.name;
                        const reader = new FileReader();
                        reader.onload = (ev) => { this.thumbPreview = ev.target.result; };
                        reader.readAsDataURL(file);
                    }
                },
                formatSize(bytes) {
                    if (bytes < 1024) return bytes + ' B';
                    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
                    return (bytes / 1048576).toFixed(1) + ' MB';
                }
            }
        }
    </script>
    @endpush
</x-studio-layout>
