// Product photo field. A phone photo is often 3-8 MB, more than many servers accept, so it is shrunk
// here (max 1280 px, JPEG) before it is sent; the server shrinks it again and keeps only 640 px.

export default function photoPicker(current) {
    return {
        preview: current || null,
        remove: false,
        busy: false,
        error: '',

        async pick(event) {
            const input = event.target;
            const file = input.files[0];
            this.error = '';
            if (!file) return;
            if (!/^image\//.test(file.type)) {
                this.error = 'File harus berupa gambar JPG, PNG, atau WebP.';
                input.value = '';
                return;
            }
            this.busy = true;
            try {
                // 'from-image' turns a sideways phone photo the right way up.
                const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
                const scale = Math.min(1, 1280 / Math.max(bmp.width, bmp.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(bmp.width * scale));
                canvas.height = Math.max(1, Math.round(bmp.height * scale));
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(bmp, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise(res => canvas.toBlob(res, 'image/jpeg', 0.85));
                if (blob) {
                    const small = new File([blob], 'foto.jpg', { type: 'image/jpeg' });
                    const dt = new DataTransfer();
                    dt.items.add(small);
                    input.files = dt.files;
                    this.preview = URL.createObjectURL(small);
                }
            } catch (e) {
                this.preview = URL.createObjectURL(file); // could not shrink here: send the original, the server checks its size
            }
            this.remove = false;
            this.busy = false;
        },

        clear(input) {
            input.value = '';
            this.preview = current || null;
        },
    };
}
