export function formatBytes(bytes: number, locale = 'pt-BR'): string {
    if (!bytes || bytes <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.min(units.length - 1, Math.floor(Math.log(bytes) / Math.log(1024)));
    const value = bytes / Math.pow(1024, i);
    const formatted = new Intl.NumberFormat(locale, {
        maximumFractionDigits: i === 0 ? 0 : value >= 100 ? 0 : 1,
    }).format(value);
    return `${formatted} ${units[i]}`;
}

export function formatCurrency(cents: number, locale = 'pt-BR', currency = 'BRL'): string {
    return new Intl.NumberFormat(locale, {
        style: 'currency',
        currency,
    }).format(cents / 100);
}

export function formatDate(iso: string | null | undefined, locale = 'pt-BR'): string {
    if (!iso) return '—';
    return new Intl.DateTimeFormat(locale, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(iso));
}

export function fileIcon(extension?: string | null, mimeType?: string | null): { icon: string; color: string } {
    const ext = (extension || '').toLowerCase();
    const mime = (mimeType || '').toLowerCase();

    if (ext === 'pdf' || mime.includes('pdf')) {
        return { icon: 'mdi:file-pdf-box', color: '#BA1A1A' };
    }
    if (['doc', 'docx'].includes(ext) || mime.includes('word')) {
        return { icon: 'mdi:file-word-box', color: '#1D4ED8' };
    }
    if (['xls', 'xlsx', 'csv'].includes(ext) || mime.includes('sheet') || mime.includes('excel')) {
        return { icon: 'mdi:file-excel-box', color: '#006C4A' };
    }
    if (['ppt', 'pptx'].includes(ext) || mime.includes('presentation') || mime.includes('powerpoint')) {
        return { icon: 'mdi:file-powerpoint-box', color: '#A73400' };
    }
    if (mime.startsWith('image/') || ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'].includes(ext)) {
        return { icon: 'mdi:file-image', color: '#006C4A' };
    }
    if (mime.startsWith('video/') || ['mp4', 'webm', 'mov', 'mkv'].includes(ext)) {
        return { icon: 'mdi:file-video', color: '#7F2500' };
    }
    if (mime.startsWith('audio/') || ['mp3', 'wav', 'ogg', 'flac'].includes(ext)) {
        return { icon: 'mdi:file-music', color: '#434655' };
    }
    if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) {
        return { icon: 'mdi:folder-zip', color: '#747686' };
    }

    return { icon: 'mdi:file-document-outline', color: '#434655' };
}

export function previewKind(
    extension?: string | null,
    mimeType?: string | null
): 'pdf' | 'docx' | 'xlsx' | 'pptx' | 'image' | 'video' | 'unsupported' {
    const ext = (extension || '').toLowerCase();
    const mime = (mimeType || '').toLowerCase();

    if (ext === 'pdf' || mime === 'application/pdf') return 'pdf';
    if (ext === 'docx' || mime.includes('wordprocessingml')) return 'docx';
    if (['xlsx', 'xls', 'csv'].includes(ext) || mime.includes('spreadsheetml')) return 'xlsx';
    if (ext === 'pptx' || mime.includes('presentationml')) return 'pptx';
    if (mime.startsWith('image/') || ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'avif'].includes(ext)) return 'image';
    if (mime.startsWith('video/') || ['mp4', 'webm', 'mov', 'm4v'].includes(ext)) return 'video';

    return 'unsupported';
}
