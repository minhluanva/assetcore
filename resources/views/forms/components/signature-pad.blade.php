<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div 
        wire:ignore
        x-data="{
            canvas: null,
            ctx: null,
            isDrawing: false,
            state: $wire.entangle('{{ $getStatePath() }}'),
            ratio: 1,
            
            init() {
                this.canvas = this.$refs.canvas;
                if (!this.canvas) return;

                this.checkDimensions();

                window.addEventListener('resize', () => {
                    if (this.canvas.offsetWidth > 0 && this.canvas.offsetHeight > 0) {
                        this.handleResize();
                    }
                });
            },

            checkDimensions() {
                if (this.canvas.offsetWidth > 0 && this.canvas.offsetHeight > 0) {
                    this.setupCanvas();
                    this.restoreSignature();
                } else {
                    setTimeout(() => this.checkDimensions(), 100);
                }
            },

            setupCanvas() {
                const cssWidth = this.canvas.offsetWidth || 0;
                const cssHeight = this.canvas.offsetHeight || 0;
                if (!cssWidth || !cssHeight) return;

                this.ratio = Math.max(window.devicePixelRatio || 1, 1);
                this.canvas.width = Math.floor(cssWidth * this.ratio);
                this.canvas.height = Math.floor(cssHeight * this.ratio);

                this.ctx = this.canvas.getContext('2d');
                this.ctx.setTransform(this.ratio, 0, 0, this.ratio, 0, 0);
                this.ctx.fillStyle = '#ffffff';
                this.ctx.fillRect(0, 0, cssWidth, cssHeight);
                this.ctx.strokeStyle = '#000000';
                this.ctx.lineWidth = 3;
                this.ctx.lineJoin = 'round';
                this.ctx.lineCap = 'round';
            },

            restoreSignature() {
                if (!this.state || !this.ctx) return;
                const img = new Image();
                img.onload = () => {
                    this.ctx.drawImage(img, 0, 0, this.canvas.offsetWidth, this.canvas.offsetHeight);
                };
                img.src = this.state;
            },

            handleResize() {
                const previousState = this.state;
                this.setupCanvas();
                if (previousState) {
                    this.state = previousState;
                    this.restoreSignature();
                }
            },

            getPos(e) {
                const rect = this.canvas.getBoundingClientRect();
                const clientX = (e.touches && e.touches.length > 0) ? e.touches[0].clientX : e.clientX;
                const clientY = (e.touches && e.touches.length > 0) ? e.touches[0].clientY : e.clientY;
                return {
                    x: clientX - rect.left,
                    y: clientY - rect.top
                };
            },

            startDrawing(e) {
                if (!this.ctx) return;
                this.isDrawing = true;
                const pos = this.getPos(e);
                this.ctx.beginPath();
                this.ctx.moveTo(pos.x, pos.y);
            },

            draw(e) {
                if (!this.isDrawing) return;
                const pos = this.getPos(e);
                this.ctx.lineTo(pos.x, pos.y);
                this.ctx.stroke();
                e.preventDefault(); 
            },

            stopDrawing() {
                if (this.isDrawing) {
                    this.isDrawing = false;
                    const dataUrl = this.canvas.toDataURL('image/png');
                    this.state = dataUrl;
                    this.$wire.set('{{ $getStatePath() }}', dataUrl);
                }
            },

            clear() {
                if (!this.ctx) return;
                this.ctx.clearRect(0, 0, this.canvas.offsetWidth, this.canvas.offsetHeight);
                this.ctx.fillStyle = '#ffffff';
                this.ctx.fillRect(0, 0, this.canvas.offsetWidth, this.canvas.offsetHeight);
                this.state = null;
                this.$wire.set('{{ $getStatePath() }}', null);
            }
        }"
    >
        <div class="relative w-full border-2 border-gray-300 rounded-lg overflow-hidden shadow-sm" style="height: 350px;">
            <canvas 
                x-ref="canvas" 
                class="w-full h-full cursor-crosshair"
                style="touch-action: none; background-color: #ffffff; display: block;"
                x-on:mousedown="startDrawing($event)"
                x-on:mousemove="draw($event)"
                x-on:mouseup="stopDrawing()"
                x-on:mouseleave="stopDrawing()"
                x-on:touchstart="startDrawing($event)"
                x-on:touchmove="draw($event)"
                x-on:touchend="stopDrawing()"
            ></canvas>
        </div>
        <div class="mt-3 flex justify-end">
            <button
                type="button"
                @click="clear()"
                class="inline-flex items-center gap-2 rounded-md border border-red-700 bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                {{ __('Clear Signature') }}
            </button>
        </div>
    </div>
</x-dynamic-component>