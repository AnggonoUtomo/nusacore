import { useEffect, useState } from 'react';

export default function NusaAvatar({ name, src, size = 'medium' }: { name: string; src?: string | null; size?: 'small' | 'medium' | 'large' }) {
    const [failed, setFailed] = useState(false);
    useEffect(() => setFailed(false), [src]);
    const words = name.trim().split(/\s+/).filter(Boolean);
    const initials = (Array.from(words[0] ?? 'N')[0] + (words.length > 1 ? Array.from(words[words.length - 1])[0] : '')).toLocaleUpperCase('id-ID');
    return <span className="nusa-avatar" data-size={size} role="img" aria-label={`Avatar ${name}`}>
        {src && !failed ? <img src={src} alt="" onError={() => setFailed(true)} referrerPolicy="no-referrer" /> : <span aria-hidden="true">{initials}</span>}
    </span>;
}
