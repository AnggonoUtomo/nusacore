import { ImagePlus, RotateCcw, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { cropRectangle, decodeImageFile, DEFAULT_CROP, drawImageCrop, validateImageFile, type ImageCrop } from '../Support/ImageUpload';

type Props = { id: string; value: File | null; crop: ImageCrop; onChange: (value: File | null) => void; onCropChange: (crop: ImageCrop) => void; onReadyChange: (ready: boolean) => void; disabled?: boolean; describedBy?: string; invalid?: true; existingUrl?: string | null };
// Bagian formulir bersama, dipakai seluruh konsumen unggahan gambar.
export default function ImageUploadField({ id, value, crop, onChange, onCropChange, onReadyChange, disabled = false, describedBy, invalid, existingUrl }: Props) {
    const [image, setImage] = useState<HTMLImageElement | null>(null);
    const [error, setError] = useState('');
    const input = useRef<HTMLInputElement>(null);
    const canvas = useRef<HTMLCanvasElement>(null);
    const avatar = useRef<HTMLCanvasElement>(null);
    const drag = useRef<{ x: number; y: number; crop: ImageCrop } | null>(null);
    const callbacks = useRef({ onReadyChange }); callbacks.current = { onReadyChange };
    useEffect(() => {
        const controller = new AbortController(); let release: (() => void) | undefined;
        setImage(null); setError(''); callbacks.current.onReadyChange(!value);
        if (value) void decodeImageFile(value, controller.signal).then(decoded => {
            if (controller.signal.aborted) { decoded.dispose(); return; }
            release = decoded.dispose; setImage(decoded.image); callbacks.current.onReadyChange(true);
        }).catch(error => { if (!controller.signal.aborted) { setError(error instanceof Error ? error.message : 'Gambar belum dapat dibaca.'); callbacks.current.onReadyChange(false); } });
        return () => { controller.abort(); release?.(); };
    }, [value]);
    useEffect(() => { if (image && canvas.current && avatar.current) { drawImageCrop(canvas.current, image, crop); drawImageCrop(avatar.current, image, crop, 96); } }, [image, crop]);
    const clear = () => { onChange(null); onCropChange(DEFAULT_CROP); setError(''); callbacks.current.onReadyChange(true); if (input.current) input.current.value = ''; };
    const choose = (file?: File) => {
        if (!file) return;
        try { validateImageFile(file); setError(''); onCropChange(DEFAULT_CROP); onChange(file); }
        catch (error) { setError(error instanceof Error ? error.message : 'Gambar tidak sah.'); callbacks.current.onReadyChange(false); }
    };
    return <div className="image-upload-field" data-image-upload>
        <div className="image-upload-picker"><ImagePlus size={20} aria-hidden="true" /><input ref={input} id={id} type="file" accept="image/jpeg,image/png,image/webp" disabled={disabled} aria-describedby={describedBy} aria-invalid={invalid || (error ? true : undefined)} onChange={event => choose(event.target.files?.[0])} /></div>
        {error && <p className="field-error" role="alert">{error}</p>}
        {value && !image && !error && <p className="field-description" role="status">Membaca gambar…</p>}
        {image && <div className="image-crop-editor"><div className="image-crop-preview"><div><span>Potongan gambar</span><canvas ref={canvas} className="image-crop-canvas" role="img" aria-label="Pratinjau potongan gambar" onPointerDown={event => { if (disabled) return; event.currentTarget.setPointerCapture(event.pointerId); drag.current = { x: event.clientX, y: event.clientY, crop }; }} onPointerUp={() => { drag.current = null; }} onPointerCancel={() => { drag.current = null; }} onPointerMove={event => {
            if (!drag.current || disabled) return;
            const start = drag.current, rect = cropRectangle(image.naturalWidth, image.naturalHeight, start.crop), box = event.currentTarget.getBoundingClientRect();
            const x = image.naturalWidth > rect.width ? start.crop.x - (event.clientX - start.x) / box.width * rect.width / (image.naturalWidth - rect.width) * 100 : start.crop.x;
            const y = image.naturalHeight > rect.height ? start.crop.y - (event.clientY - start.y) / box.height * rect.height / (image.naturalHeight - rect.height) * 100 : start.crop.y;
            onCropChange({ ...start.crop, x: Math.max(0, Math.min(100, x)), y: Math.max(0, Math.min(100, y)) });
        }} /><small>Geser gambar atau gunakan pengaturan di bawah.</small></div><div className="image-avatar-preview"><span>Pratinjau avatar</span><canvas ref={avatar} role="img" aria-label="Pratinjau avatar" /><small>Hasil yang akan disimpan</small></div></div>
            <div className="image-crop-controls">{([['zoom', 'Pembesaran', 1, Math.max(1, Math.min(4, image.naturalWidth, image.naturalHeight)), .05], ['x', 'Posisi mendatar', 0, 100, 1], ['y', 'Posisi tegak', 0, 100, 1]] as const).map(([key, label, min, max, step]) => <label key={key} htmlFor={`${id}-${key}`}><span>{label}<output>{key === 'zoom' ? `${crop[key].toFixed(2)}×` : `${Math.round(crop[key])}%`}</output></span><input id={`${id}-${key}`} type="range" min={min} max={max} step={step} value={crop[key]} disabled={disabled} onChange={event => onCropChange({ ...crop, [key]: Number(event.target.value) })} /></label>)}</div>
            <p className="field-description">Potongan dikompres menjadi WebP saat disimpan, maksimal 512 piksel.</p><button type="button" className="text-button" disabled={disabled} onClick={() => onCropChange(DEFAULT_CROP)}><RotateCcw size={15} />Atur ulang potongan</button>
        </div>}
        {!value && existingUrl && <img className="image-existing-preview" src={existingUrl} alt="Avatar saat ini" />}
        {(value || error) && <button type="button" className="text-button danger-text" disabled={disabled} onClick={clear}><X size={15} />Batal unggah</button>}
    </div>;
}
