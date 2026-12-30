export interface PreviewUrlParams {
    previewUuid: string | null;
    isFullscreen: boolean;
    isCommentsOpen: boolean;
}

const PREVIEW_PARAM = 'preview';
const FULLSCREEN_PARAM = 'fullscreen';
const COMMENTS_PARAM = 'comments';

export function readPreviewParams(): PreviewUrlParams {
    if (typeof window === 'undefined') {
        return { previewUuid: null, isFullscreen: false, isCommentsOpen: false };
    }

    const params = new URLSearchParams(window.location.search);
    const previewUuid = params.get(PREVIEW_PARAM);
    const rawFullscreen = params.get(FULLSCREEN_PARAM);
    const rawComments = params.get(COMMENTS_PARAM);

    return {
        previewUuid: previewUuid && previewUuid.trim() !== '' ? previewUuid.trim() : null,
        isFullscreen: rawFullscreen === '1' || rawFullscreen === 'true',
        isCommentsOpen: rawComments === '1' || rawComments === 'true',
    };
}

export function syncPreviewUrl(previewUuid: string | null, isFullscreen: boolean, isCommentsOpen = false): void {
    if (typeof window === 'undefined') {
        return;
    }

    const url = new URL(window.location.href);

    if (!previewUuid) {
        url.searchParams.delete(PREVIEW_PARAM);
        url.searchParams.delete(FULLSCREEN_PARAM);
        url.searchParams.delete(COMMENTS_PARAM);
    } else {
        url.searchParams.set(PREVIEW_PARAM, previewUuid);
        if (isFullscreen) {
            url.searchParams.set(FULLSCREEN_PARAM, '1');
        } else {
            url.searchParams.delete(FULLSCREEN_PARAM);
        }
        if (isCommentsOpen) {
            url.searchParams.set(COMMENTS_PARAM, '1');
        } else {
            url.searchParams.delete(COMMENTS_PARAM);
        }
    }

    const next = `${url.pathname}${url.search}${url.hash}`;
    const current = `${window.location.pathname}${window.location.search}${window.location.hash}`;

    if (next !== current) {
        window.history.replaceState(window.history.state, '', next);
    }
}
