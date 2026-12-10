export type ImageCrop = { zoom: number; x: number; y: number };
export const DEFAULT_CROP: ImageCrop = { zoom: 1, x: 50, y: 50 };
const clamp = (value: number, min: number, max: number) => Math.min(max, Math.max(min, Number.isFinite(value) ? value : min));
export function cropRectangle(width: number, height: number, crop: ImageCrop, aspectRatio = 1) {
    if (![width, height, aspectRatio].every(value => Number.isFinite(value) && value > 0)) throw new Error('Dimensi gambar tidak sah.');
    const baseWidth = Math.min(width, height * aspectRatio);
    const baseHeight = baseWidth / aspectRatio;
    const zoom = clamp(crop.zoom, 1, Math.max(1, Math.min(4, baseWidth, baseHeight)));
    const croppedWidth = baseWidth / zoom, croppedHeight = baseHeight / zoom;
    return { x: (width - croppedWidth) * clamp(crop.x, 0, 100) / 100, y: (height - croppedHeight) * clamp(crop.y, 0, 100) / 100, width: croppedWidth, height: croppedHeight };
}
export function validateImageFile(file: Pick<File, 'name' | 'size' | 'type'>) {
    const formats: Record<string, string[]> = { 'image/jpeg': ['jpg', 'jpeg'], 'image/png': ['png'], 'image/webp': ['webp'] };
    if (!formats[file.type]?.includes(file.name.split('.').pop()?.toLowerCase() ?? '')) throw new Error('Pilih gambar JPEG, PNG atau WebP dengan ekstensi yang sesuai.');
    if (file.size > 2097152 || file.size === 0) throw new Error('Ukuran gambar harus lebih dari nol dan maksimal 2 MiB.');
}
export async function decodeImageFile(file: File, signal?: AbortSignal) {
    validateImageFile(file);
    const url = URL.createObjectURL(file), image = new Image();
    const dispose = () => URL.revokeObjectURL(url);
    try {
        await new Promise<void>((resolve, reject) => {
            const finish = (error?: Error) => { clearTimeout(timer); signal?.removeEventListener('abort', aborted); image.onload = null; image.onerror = null; error ? reject(error) : resolve(); };
            const aborted = () => finish(new Error('Pemrosesan gambar dibatalkan.'));
            const timer = setTimeout(() => finish(new Error('Gambar belum dapat dibaca. Pilih ulang gambar.')), 15000);
            image.onload = () => finish(); image.onerror = () => finish(new Error('Gambar rusak atau tidak dapat dibaca.'));
            if (signal?.aborted) { aborted(); return; }
            signal?.addEventListener('abort', aborted, { once: true }); image.src = url;
        });
        if (!image.naturalWidth || !image.naturalHeight || Math.max(image.naturalWidth, image.naturalHeight) > 4096) throw new Error('Dimensi gambar maksimal 4096 × 4096 piksel.');
        return { image, dispose };
    } catch (error) { dispose(); throw error; }
}
export function drawImageCrop(canvas: HTMLCanvasElement, image: HTMLImageElement, crop: ImageCrop, maxEdge = 512) {
    const rect = cropRectangle(image.naturalWidth, image.naturalHeight, crop);
    const side = Math.max(1, Math.floor(Math.min(maxEdge, rect.width)));
    canvas.width = side; canvas.height = side;
    const context = canvas.getContext('2d');
    if (!context) throw new Error('Peramban belum mendukung pengolahan gambar.');
    context.imageSmoothingEnabled = true; context.imageSmoothingQuality = 'high';
    context.drawImage(image, rect.x, rect.y, rect.width, rect.height, 0, 0, side, side);
}
export async function prepareImageCrop(file: File, crop: ImageCrop, signal?: AbortSignal): Promise<File> {
    const decoded = await decodeImageFile(file, signal);
    try {
        const canvas = document.createElement('canvas'); drawImageCrop(canvas, decoded.image, crop);
        // PNG sementara menghindari kompresi lossy berulang sebelum WebP pada server.
        const blob = await new Promise<Blob>((resolve, reject) => canvas.toBlob(value => value ? resolve(value) : reject(new Error('Potongan gambar belum dapat disiapkan.')), 'image/png'));
        if (signal?.aborted) throw new Error('Pemrosesan gambar dibatalkan.');
        return new File([blob], 'potongan.png', { type: 'image/png' });
    } finally { decoded.dispose(); }
}
