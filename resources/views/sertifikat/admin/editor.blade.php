@extends('layouts.app')

@section('title', 'Live Editor Sertifikat - ' . $template->nama_template)

@push('styles')
<style>
    .editor-stage-wrap {
        background: #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        overflow: hidden;
        min-height: 520px;
    }
    .cert-scale-box {
        position: relative;
        flex-shrink: 0;
    }
    .cert-canvas {
        position: relative;
        background-color: #ffffff;
        box-shadow: 0 12px 32px rgba(0,0,0,0.18);
        overflow: hidden;
        user-select: none;
        transform-origin: top left;
    }
    .cert-canvas.landscape {
        width: 842px;
        height: 595px;
    }
    .cert-canvas.portrait {
        width: 595px;
        height: 842px;
    }
    .cert-bg-layer {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 1;
    }
    .cert-el {
        position: absolute;
        z-index: 10;
        cursor: move;
        border: 1px dashed transparent;
        box-sizing: border-box;
        line-height: 1.25;
    }
    .cert-el:hover {
        border-color: rgba(37, 99, 235, 0.6);
        background: rgba(37, 99, 235, 0.04);
    }
    .cert-el.selected {
        border: 1.5px solid #2563eb;
        background: rgba(37, 99, 235, 0.08);
        z-index: 20;
    }
    .resize-handle {
        position: absolute;
        right: -5px;
        bottom: -5px;
        width: 10px;
        height: 10px;
        background: #2563eb;
        border: 1.5px solid #fff;
        border-radius: 2px;
        cursor: se-resize;
        display: none;
    }
    .cert-el.selected .resize-handle {
        display: block;
    }
    .center-guide {
        position: absolute;
        top: 0;
        bottom: 0;
        left: 50%;
        width: 1px;
        background: rgba(220, 38, 38, 0.6);
        z-index: 5;
        pointer-events: none;
    }
</style>
@endpush

@section('content')
<div x-data="certLiveEditor()" x-init="init()">
    <!-- TOP TOOLBAR -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 bg-white p-3 rounded shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('sertifikat.admin.templates') }}" class="btn btn-sm btn-light border"><i class="fa-solid fa-arrow-left"></i></a>
                <h5 class="fw-bold mb-0">Live Editor: {{ $template->nama_template }}</h5>
                <span class="badge bg-secondary-subtle text-secondary">{{ $template->kode_template }}</span>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="form-check form-switch me-2">
                <input class="form-check-input" type="checkbox" id="toggleCustom" x-model="layout.enabled">
                <label class="form-check-label small fw-semibold" for="toggleCustom">Aktifkan Layout Drag & Drop</label>
            </div>
            <div class="form-check form-switch me-2">
                <input class="form-check-input" type="checkbox" id="togglePreviewData" x-model="showSampleData">
                <label class="form-check-label small" for="togglePreviewData">Preview Data Contoh</label>
            </div>
            <button type="button" class="btn btn-primary btn-sm px-3" @click="saveLayout()" :disabled="saving">
                <i class="fa-solid fa-floppy-disk me-1"></i>
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Layout'"></span>
            </button>
            <a href="{{ route('sertifikat.admin.templates.preview_pdf', $template->id) }}" target="_blank" class="btn btn-danger btn-sm px-3">
                <i class="fa-solid fa-file-pdf me-1"></i> Preview PDF Asli
            </a>
        </div>
    </div>

    <div x-show="toastMsg" class="alert alert-success py-2 px-3 small" x-text="toastMsg" x-transition></div>

    <div class="row g-3">
        <!-- LEFT TOOLBOX -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-2 fw-bold small">1. Kanvas & Background</div>
                <div class="card-body p-3">
                    <label class="form-label small fw-semibold">Orientasi A4</label>
                    <select class="form-select form-select-sm mb-2" x-model="orientasi">
                        <option value="L">Landscape (297 x 210 mm)</option>
                        <option value="P">Portrait (210 x 297 mm)</option>
                    </select>

                    <label class="form-label small fw-semibold">Upload Background (JPG/PNG/PDF)</label>
                    <input type="file" class="form-control form-control-sm mb-2" accept=".jpg,.jpeg,.png,.webp,.pdf" @change="uploadBackground($event)">

                    <label class="form-label small fw-semibold">Atau Pilih Aset Tersedia</label>
                    <select class="form-select form-select-sm" x-model="backgroundPath">
                        <option value="">-- Tanpa Background --</option>
                        @foreach($imageFiles as $img)
                            <option value="{{ $img }}">{{ basename($img) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 fw-bold small">2. Tambah Elemen ke Kanvas</div>
                <div class="card-body p-3 d-grid gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary text-start" @click="addText('Nama Penerima', '@{{nama_penerima}}', 22, 'bold')">
                        <i class="fa-solid fa-font me-1"></i> + Nama Penerima
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary text-start" @click="addText('Predikat / Juara', '@{{predikat}}', 18, 'bold')">
                        <i class="fa-solid fa-award me-1"></i> + Predikat / Juara
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary text-start" @click="addText('Tim / Instansi', '@{{asal_instansi_tim}}', 14, 'bold')">
                        <i class="fa-solid fa-users me-1"></i> + Tim / Instansi
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary text-start" @click="addText('Equipe (PA/PI)', '@{{equipe}}', 14, 'bold')">
                        <i class="fa-solid fa-venus-mars me-1"></i> + Equipe (PA / PI)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary text-start" @click="addText('Jabatan / Peran', '@{{jabatan_peran}}', 13, 'normal')">
                        <i class="fa-solid fa-user-tag me-1"></i> + Jabatan / Peran
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary text-start" @click="addText('Nomor Sertifikat', '@{{nomor_sertifikat}}', 11, 'bold')">
                        <i class="fa-solid fa-hashtag me-1"></i> + Nomor Sertifikat
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary text-start" @click="addText('Teks Kustom', 'Teks Sertifikat Kustom', 13, 'normal')">
                        <i class="fa-solid fa-pen-nib me-1"></i> + Teks Kustom Bebas
                    </button>
                    <hr class="my-1">
                    <label class="btn btn-sm btn-outline-success text-start mb-0">
                        <i class="fa-solid fa-signature me-1"></i> + Upload Logo / TTD / Stempel
                        <input type="file" hidden accept=".jpg,.jpeg,.png,.webp" @change="uploadAndAddImage($event)">
                    </label>
                    <button type="button" class="btn btn-sm btn-outline-dark text-start" @click="addQr()">
                        <i class="fa-solid fa-qrcode me-1"></i> + QR Code Validasi
                    </button>
                </div>
            </div>
        </div>

        <!-- CENTER DRAG & DROP CANVAS -->
        <div class="col-lg-6">
            <div id="stageWrap" class="editor-stage-wrap" @mousedown.self="selectedId = null">
                <div class="cert-scale-box" :style="`width: ${(orientasi === 'L' ? 842 : 595) * canvasScale}px; height: ${(orientasi === 'L' ? 595 : 842) * canvasScale}px;`">
                <div id="certCanvas" class="cert-canvas"
                     :class="orientasi === 'L' ? 'landscape' : 'portrait'"
                     :style="`transform: scale(${canvasScale});`">
                    <!-- Background Layer -->
                    <template x-if="backgroundPath && isPdf(backgroundPath)">
                        <iframe class="cert-bg-layer" :src="assetUrl(backgroundPath) + '#toolbar=0&navpanes=0&scrollbar=0'" style="border:0;"></iframe>
                    </template>
                    <template x-if="backgroundPath && !isPdf(backgroundPath)">
                        <img class="cert-bg-layer" :src="assetUrl(backgroundPath)" style="object-fit: fill;" alt="">
                    </template>

                    <div class="center-guide" x-show="showCenterGuide"></div>

                    <!-- Draggable Elements -->
                    <template x-for="el in layout.elements" :key="el.id">
                        <div class="cert-el"
                             :class="{ 'selected': selectedId === el.id }"
                             :style="`left: ${el.x}%; top: ${el.y}%; width: ${el.w}%;` + (el.type === 'text' ? `font-size: ${el.fontSize}px; font-weight: ${el.fontWeight}; font-family: ${el.fontFamily}; color: ${el.color}; text-align: ${el.textAlign};` : '')"
                             @mousedown.stop="startDrag($event, el)">

                            <template x-if="el.type === 'text'">
                                <div x-text="renderPreviewText(el.content)"></div>
                            </template>

                            <template x-if="el.type === 'image'">
                                <img :src="assetUrl(el.imagePath)" style="width: 100%; height: auto; pointer-events: none;" alt="">
                            </template>

                            <template x-if="el.type === 'qrcode'">
                                <div style="background: rgba(255,255,255,0.9); border: 1px solid #cbd5e1; padding: 4px; text-align: center;">
                                    <i class="fa-solid fa-qrcode" style="font-size: 48px; color: #111827;"></i>
                                    <div style="font-size: 9px; font-weight: bold;">QR VALIDASI</div>
                                </div>
                            </template>

                            <div class="resize-handle" @mousedown.stop="startResize($event, el)"></div>
                        </div>
                    </template>
                </div>
                </div>
            </div>
        </div>

        <!-- RIGHT INSPECTOR -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 fw-bold small">3. Properti Elemen</div>
                <div class="card-body p-3">
                    <template x-if="!selectedEl">
                        <div class="text-muted small py-4 text-center">
                            Klik salah satu elemen di kanvas untuk mengubah posisi, ukuran, warna, atau teksnya.
                        </div>
                    </template>

                    <template x-if="selectedEl">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1">Label</label>
                                <input type="text" class="form-control form-control-sm" x-model="selectedEl.label">
                            </div>

                            <template x-if="selectedEl.type === 'text'">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-1">Teks / Variabel</label>
                                    <textarea rows="2" class="form-control form-control-sm font-monospace" x-model="selectedEl.content"></textarea>
                                    <small class="text-muted" style="font-size: 10px;">
                                        Variabel: @{{nama_penerima}}, @{{predikat}}, @{{asal_instansi_tim}}, @{{equipe}}, @{{jabatan_peran}}, @{{nomor_sertifikat}}, @{{tanggal_terbit}}
                                    </small>
                                </div>
                            </template>

                            <template x-if="selectedEl.type === 'image'">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold mb-1">Pilih Gambar / TTD / Logo</label>
                                    <select class="form-select form-select-sm" x-model="selectedEl.imagePath">
                                        @foreach($imageFiles as $img)
                                            <option value="{{ $img }}">{{ basename($img) }}</option>
                                        @endforeach
                                        @foreach($logoFiles as $lg)
                                            <option value="{{ $lg }}">[Logo] {{ basename($lg) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </template>

                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">X (%)</label>
                                <input type="number" step="0.5" class="form-control form-control-sm" x-model.number="selectedEl.x">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Y (%)</label>
                                <input type="number" step="0.5" class="form-control form-control-sm" x-model.number="selectedEl.y">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Lebar (%)</label>
                                <input type="number" step="0.5" min="3" max="100" class="form-control form-control-sm" x-model.number="selectedEl.w">
                            </div>

                            <template x-if="selectedEl.type === 'text'">
                                <div class="col-12 row g-2 mt-0">
                                    <div class="col-4">
                                        <label class="form-label small fw-semibold mb-1">Ukuran (pt)</label>
                                        <input type="number" min="6" max="72" class="form-control form-control-sm" x-model.number="selectedEl.fontSize">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small fw-semibold mb-1">Warna</label>
                                        <input type="color" class="form-control form-control-sm form-control-color w-100" x-model="selectedEl.color">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small fw-semibold mb-1">Tebal</label>
                                        <select class="form-select form-select-sm" x-model="selectedEl.fontWeight">
                                            <option value="normal">Normal</option>
                                            <option value="bold">Bold</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold mb-1">Font</label>
                                        <select class="form-select form-select-sm" x-model="selectedEl.fontFamily">
                                            <option value="sans-serif">Sans-Serif</option>
                                            <option value="serif">Serif (Times)</option>
                                            <option value="monospace">Monospace</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold mb-1">Rata</label>
                                        <select class="form-select form-select-sm" x-model="selectedEl.textAlign">
                                            <option value="left">Kiri</option>
                                            <option value="center">Tengah</option>
                                            <option value="right">Kanan</option>
                                        </select>
                                    </div>
                                </div>
                            </template>

                            <div class="col-12 d-flex gap-2 mt-3">
                                <button type="button" class="btn btn-sm btn-outline-secondary w-100" @click="centerSelected()">
                                    <i class="fa-solid fa-align-center me-1"></i> Tengahkan X
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" @click="deleteSelected()">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $initBgPath = $template->background_image_path
        ? (str_contains($template->background_image_path, '/') ? $template->background_image_path : 'assets/sertifikat/images/' . $template->background_image_path)
        : '';
    $sampleVars = [
        '{{nama_penerima}}' => $sample->nama_penerima,
        '{{nomor_sertifikat}}' => $sample->nomor_sertifikat,
        '{{predikat}}' => strtoupper($sample->predikat ?: 'PESERTA'),
        '{{asal_instansi_tim}}' => $sample->asal_instansi_tim ?: 'KLUB CONTOH',
        '{{provinsi_nama}}' => $sample->provinsi_nama ?: 'JAWA TIMUR',
        '{{equipe}}' => $sample->equipe ?: 'PA',
        '{{jabatan_peran}}' => $sample->jabatan_peran ?: 'Pemain',
        '{{tanggal_terbit}}' => $sample->tanggal_terbit ? \Carbon\Carbon::parse($sample->tanggal_terbit)->translatedFormat('d F Y') : date('d F Y'),
        '{{edisi_nama}}' => $template->edisi?->nama_edisi ?: 'KEJUARAAN NASIONAL PBVSI',
    ];
    $baseAssetUrl = asset('');
@endphp
<script>
function certLiveEditor() {
    return {
        orientasi: @json($template->orientasi ?: 'L'),
        backgroundPath: @json($initBgPath),
        layout: @json($layout),
        selectedId: null,
        showSampleData: true,
        showCenterGuide: false,
        canvasScale: 1,
        saving: false,
        toastMsg: '',
        sampleVars: @json($sampleVars),
        baseAssetUrl: @json($baseAssetUrl),

        get selectedEl() {
            return this.layout.elements.find(e => e.id === this.selectedId) || null;
        },

        init() {
            if (this.layout.elements.length > 0) {
                this.selectedId = this.layout.elements[0].id;
            }
            this.updateScale();
            this.$watch('orientasi', () => this.$nextTick(() => this.updateScale()));
            window.addEventListener('resize', () => this.updateScale());
        },

        updateScale() {
            const wrap = document.getElementById('stageWrap');
            if (!wrap) return;
            const availW = Math.max(300, wrap.clientWidth - 32);
            const targetW = this.orientasi === 'L' ? 842 : 595;
            this.canvasScale = Math.min(1, Math.round((availW / targetW) * 1000) / 1000);
        },

        assetUrl(p) {
            if (!p) return '';
            if (p.startsWith('http')) return p;
            return this.baseAssetUrl.replace(/\/$/, '') + '/' + p.replace(/^\//, '');
        },

        isPdf(p) {
            return p && p.toLowerCase().endsWith('.pdf');
        },

        renderPreviewText(txt) {
            if (!this.showSampleData || !txt) return txt;
            let out = txt;
            for (const [k, v] of Object.entries(this.sampleVars)) {
                out = out.split(k).join(v || '');
            }
            return out;
        },

        addText(label, content, fontSize, fontWeight) {
            const id = 'el_' + Date.now();
            this.layout.elements.push({
                id, type: 'text', label, content,
                x: 15, y: 40, w: 70,
                fontSize, fontWeight, fontFamily: 'sans-serif',
                color: '#111827', textAlign: 'center',
            });
            this.selectedId = id;
            this.layout.enabled = true;
        },

        addQr() {
            const id = 'el_qr_' + Date.now();
            this.layout.elements.push({
                id, type: 'qrcode', label: 'QR Code Validasi',
                x: 78, y: 72, w: 13,
            });
            this.selectedId = id;
            this.layout.enabled = true;
        },

        async uploadFile(file) {
            const fd = new FormData();
            fd.append('file', file);
            fd.append('_token', '{{ csrf_token() }}');
            const res = await fetch('{{ route('sertifikat.admin.templates.upload_asset') }}', {
                method: 'POST',
                body: fd,
            });
            return await res.json();
        },

        async uploadBackground(e) {
            const file = e.target.files[0];
            if (!file) return;
            const json = await this.uploadFile(file);
            if (json.status === 'ok') {
                this.backgroundPath = json.path;
                this.layout.enabled = true;
            }
        },

        async uploadAndAddImage(e) {
            const file = e.target.files[0];
            if (!file) return;
            const json = await this.uploadFile(file);
            if (json.status === 'ok') {
                const id = 'el_img_' + Date.now();
                this.layout.elements.push({
                    id, type: 'image', label: file.name,
                    imagePath: json.path,
                    x: 35, y: 72, w: 28,
                });
                this.selectedId = id;
                this.layout.enabled = true;
            }
        },

        startDrag(e, el) {
            this.selectedId = el.id;
            this.layout.enabled = true;
            const canvas = document.getElementById('certCanvas');
            const rect = canvas.getBoundingClientRect();
            const startX = e.clientX;
            const startY = e.clientY;
            const origX = el.x;
            const origY = el.y;

            const onMove = (ev) => {
                const dxPct = ((ev.clientX - startX) / rect.width) * 100;
                const dyPct = ((ev.clientY - startY) / rect.height) * 100;
                let nx = Math.max(0, Math.min(98, origX + dxPct));
                let ny = Math.max(0, Math.min(98, origY + dyPct));

                // Snap ke tengah horizontal
                const center = nx + (el.w / 2);
                if (Math.abs(center - 50) < 1.2) {
                    nx = 50 - (el.w / 2);
                    this.showCenterGuide = true;
                } else {
                    this.showCenterGuide = false;
                }

                el.x = Math.round(nx * 10) / 10;
                el.y = Math.round(ny * 10) / 10;
            };

            const onUp = () => {
                this.showCenterGuide = false;
                window.removeEventListener('mousemove', onMove);
                window.removeEventListener('mouseup', onUp);
            };

            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
        },

        startResize(e, el) {
            this.layout.enabled = true;
            const canvas = document.getElementById('certCanvas');
            const rect = canvas.getBoundingClientRect();
            const startX = e.clientX;
            const origW = el.w;

            const onMove = (ev) => {
                const dxPct = ((ev.clientX - startX) / rect.width) * 100;
                el.w = Math.round(Math.max(4, Math.min(100 - el.x, origW + dxPct)) * 10) / 10;
            };

            const onUp = () => {
                window.removeEventListener('mousemove', onMove);
                window.removeEventListener('mouseup', onUp);
            };

            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
        },

        centerSelected() {
            if (!this.selectedEl) return;
            this.selectedEl.x = Math.round((50 - this.selectedEl.w / 2) * 10) / 10;
        },

        deleteSelected() {
            if (!this.selectedId) return;
            this.layout.elements = this.layout.elements.filter(e => e.id !== this.selectedId);
            this.selectedId = null;
        },

        async saveLayout() {
            this.saving = true;
            this.toastMsg = '';
            try {
                const res = await fetch('{{ route('sertifikat.admin.templates.save_layout', $template->id) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        orientasi: this.orientasi,
                        background_image_path: this.backgroundPath,
                        layout_json: JSON.stringify(this.layout),
                    }),
                });
                const json = await res.json();
                this.toastMsg = json.message || 'Tersimpan!';
            } finally {
                this.saving = false;
            }
        }
    };
}
</script>
@endpush
