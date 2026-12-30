import { ref } from 'vue';
import type { Theme } from '@/types';

export type DriveViewMode = 'table' | 'grid';
export type CommentDrawerSize = 'md' | 'lg' | 'xl';
export type CommentSort = 'latest' | 'oldest';

const COOKIE_MAX_AGE_SECONDS = 60 * 60 * 24 * 365;
const SIDEBAR_KEY = 'nv_sidebar_collapsed';
const VIEW_MODE_KEY = 'nv_drive_view';
const GRID_PREVIEWS_KEY = 'nv_grid_previews';
const COMMENT_HINTS_KEY = 'nv_comment_hints';
const COMMENT_DRAWER_SIZE_KEY = 'nv_comment_drawer_size';
const COMMENT_SORT_KEY = 'nv_comment_sort';
const THEME_KEY = 'nv_theme';

function readCookie(name: string): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));

    return match ? decodeURIComponent(match[1]) : null;
}

function writeCookie(name: string, value: string): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.cookie = `${name}=${encodeURIComponent(value)}; max-age=${COOKIE_MAX_AGE_SECONDS}; path=/; SameSite=Lax`;
}

function readStoredValue(key: string): string | null {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const localVal = window.localStorage.getItem(key);
        if (localVal !== null) {
            return localVal;
        }
    } catch {
        // Ignore storage errors (private mode / quota)
    }

    return readCookie(key);
}

function writeStoredValue(key: string, value: string): void {
    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(key, value);
        } catch {
            // Ignore storage errors
        }
    }

    writeCookie(key, value);
}

const isSidebarCollapsed = ref<boolean>(readStoredValue(SIDEBAR_KEY) === '1');
const initialView = readStoredValue(VIEW_MODE_KEY);
const driveViewMode = ref<DriveViewMode>(initialView === 'grid' ? 'grid' : 'table');
const showGridPreviews = ref<boolean>(readStoredValue(GRID_PREVIEWS_KEY) !== '0');
const showCommentHints = ref<boolean>(readStoredValue(COMMENT_HINTS_KEY) !== '0');
const storedSize = readStoredValue(COMMENT_DRAWER_SIZE_KEY);
const commentDrawerSize = ref<CommentDrawerSize>(storedSize === 'lg' || storedSize === 'xl' ? storedSize : 'md');
const storedSort = readStoredValue(COMMENT_SORT_KEY);
const commentSort = ref<CommentSort>(storedSort === 'oldest' ? 'oldest' : 'latest');

export function useUiPreferences() {
    function toggleSidebar(): void {
        isSidebarCollapsed.value = !isSidebarCollapsed.value;
        writeStoredValue(SIDEBAR_KEY, isSidebarCollapsed.value ? '1' : '0');
    }

    function setDriveViewMode(mode: DriveViewMode): void {
        driveViewMode.value = mode;
        writeStoredValue(VIEW_MODE_KEY, mode);
    }

    function toggleGridPreviews(): void {
        showGridPreviews.value = !showGridPreviews.value;
        writeStoredValue(GRID_PREVIEWS_KEY, showGridPreviews.value ? '1' : '0');
    }

    function toggleCommentHints(): void {
        showCommentHints.value = !showCommentHints.value;
        writeStoredValue(COMMENT_HINTS_KEY, showCommentHints.value ? '1' : '0');
    }

    function setCommentDrawerSize(size: CommentDrawerSize): void {
        commentDrawerSize.value = size;
        writeStoredValue(COMMENT_DRAWER_SIZE_KEY, size);
    }

    function setCommentSort(sort: CommentSort): void {
        commentSort.value = sort;
        writeStoredValue(COMMENT_SORT_KEY, sort);
    }

    function persistThemePreference(theme: Theme): void {
        writeStoredValue(THEME_KEY, theme);
    }

    return {
        isSidebarCollapsed,
        driveViewMode,
        showGridPreviews,
        showCommentHints,
        commentDrawerSize,
        commentSort,
        toggleSidebar,
        setDriveViewMode,
        toggleGridPreviews,
        toggleCommentHints,
        setCommentDrawerSize,
        setCommentSort,
        persistThemePreference,
    };
}
