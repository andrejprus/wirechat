@script
<script>
    window.WirechatProfileEditor = () => {
        let image = null;
        let pointer = null;

        return {
            editing: false,
            removing: false,
            busy: false,
            saving: false,
            invalid: false,
            zoom: 1,
            x: 0,
            y: 0,

            async choose(file) {
                if (!file || this.busy || this.saving) return;
                this.$refs.photoFile.value = '';
                this.invalid = false;
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 8 * 1024 * 1024) {
                    this.invalid = true;
                    return;
                }

                this.busy = true;
                const url = URL.createObjectURL(file);
                try {
                    const next = new Image();
                    next.src = url;
                    await next.decode();
                    if (!this.$root.isConnected) return;
                    if (!next.naturalWidth || !next.naturalHeight || next.naturalWidth * next.naturalHeight > 40000000) {
                        this.invalid = true;
                        return;
                    }
                    image = next;
                    this.editing = true;
                    this.removing = false;
                    this.zoom = 1;
                    this.x = this.y = 0;
                    this.draw();
                    this.$nextTick(() => this.$refs.crop?.focus());
                } catch {
                    this.invalid = true;
                } finally {
                    URL.revokeObjectURL(url);
                    this.busy = false;
                    if (this.invalid) this.$nextTick(() => this.$refs.choose?.focus());
                }
            },

            draw(dx = 0, dy = 0) {
                if (!image) return;
                const canvas = this.$refs.crop;
                const size = canvas.width;
                const scale = size * this.zoom / Math.min(image.naturalWidth, image.naturalHeight);
                const width = image.naturalWidth * scale;
                const height = image.naturalHeight * scale;
                const clamp = (value, limit) => Math.min(limit, Math.max(-limit, value));

                // Offsets are measured in output pixels. No zoom or pan may uncover a border.
                this.x = clamp(this.x + dx, (width - size) / 2);
                this.y = clamp(this.y + dy, (height - size) / 2);
                const context = canvas.getContext('2d');
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, size, size);
                // Exclude the corners that the circular preview hides from the user.
                context.save();
                context.beginPath();
                context.arc(size / 2, size / 2, size / 2, 0, Math.PI * 2);
                context.clip();
                context.imageSmoothingQuality = 'high';
                context.drawImage(image, (size - width) / 2 + this.x, (size - height) / 2 + this.y, width, height);
                context.restore();
            },

            magnify(value) {
                const ratio = value / this.zoom;
                this.zoom = value;
                this.x *= ratio;
                this.y *= ratio;
                this.draw();
            },

            startPan(event) {
                if (!event.isPrimary || event.button !== 0 || this.saving) return;
                event.currentTarget.setPointerCapture(event.pointerId);
                pointer = { id: event.pointerId, x: event.clientX, y: event.clientY };
            },

            pan(event) {
                if (pointer?.id !== event.pointerId) return;
                const scale = event.currentTarget.width / event.currentTarget.clientWidth;
                this.draw((event.clientX - pointer.x) * scale, (event.clientY - pointer.y) * scale);
                pointer.x = event.clientX;
                pointer.y = event.clientY;
            },

            nudge(event) {
                const move = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
                if (!move || this.saving) return;
                event.preventDefault();
                const step = event.shiftKey ? 32 : 8;
                this.draw(move[0] * step, move[1] * step);
            },

            endPan() {
                pointer = null;
            },

            resetPhoto(remove = false) {
                image = pointer = null;
                this.editing = this.invalid = false;
                this.removing = remove;
                this.$nextTick(() => (remove ? this.$refs.undo : this.$refs.choose ?? this.$refs.remove)?.focus());
            },

            async saveProfile() {
                if (this.busy || this.saving || this.invalid) return;
                this.saving = true;
                try {
                    const photo = this.editing ? this.$refs.crop.toDataURL('image/jpeg', 0.92)
                        : (this.removing ? 'remove' : null);
                    await this.$wire.save(photo);
                } finally {
                    this.saving = false;
                }

                // Firefox can leave focus on the submit button when it is disabled.
                // Wait for Livewire to render the error before focusing the field.
                this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"]')?.focus());
            },
        };
    };
</script>
@endscript
