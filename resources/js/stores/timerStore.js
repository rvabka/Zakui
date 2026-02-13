// Global Timer Store using localStorage for persistence
// Uses storage events for cross-component synchronization

const TIMER_STORAGE_KEY = 'summly_timer_state';

export const useTimerStore = () => {
    const getDefaultState = () => ({
        isRunning: false,
        mode: 'focus',
        remainingSeconds: 25 * 60,
        endTime: null,
        uploadId: null,
        customMinutes: null,
    });

    const loadState = () => {
        try {
            const stored = localStorage.getItem(TIMER_STORAGE_KEY);
            if (stored) {
                const state = JSON.parse(stored);
                if (state.isRunning && state.endTime) {
                    const remaining = Math.max(0, Math.floor((state.endTime - Date.now()) / 1000));
                    if (remaining > 0) {
                        return { ...state, remainingSeconds: remaining };
                    } else {
                        return { ...state, isRunning: false, remainingSeconds: 0 };
                    }
                }
                return state;
            }
        } catch (e) {
            console.error('Failed to load timer state', e);
        }
        return getDefaultState();
    };

    const saveState = (state) => {
        try {
            localStorage.setItem(TIMER_STORAGE_KEY, JSON.stringify(state));
            // Dispatch custom event for same-tab synchronization
            window.dispatchEvent(new CustomEvent('timer-state-changed', { detail: state }));
        } catch (e) {
            console.error('Failed to save timer state', e);
        }
    };

    const startTimer = (mode, seconds, uploadId = null, customMinutes = null) => {
        const endTime = Date.now() + (seconds * 1000);
        const state = { isRunning: true, mode, remainingSeconds: seconds, endTime, uploadId, customMinutes };
        saveState(state);
        return state;
    };

    const pauseTimer = (remainingSeconds, mode, uploadId = null) => {
        const state = { isRunning: false, mode, remainingSeconds, endTime: null, uploadId, customMinutes: null };
        saveState(state);
        return state;
    };

    const resetTimer = (mode, seconds) => {
        const state = { isRunning: false, mode, remainingSeconds: seconds, endTime: null, uploadId: null, customMinutes: null };
        saveState(state);
        return state;
    };

    const clearTimer = () => {
        localStorage.removeItem(TIMER_STORAGE_KEY);
        window.dispatchEvent(new CustomEvent('timer-state-changed', { detail: getDefaultState() }));
    };

    // Subscribe to changes from other components
    const onStateChange = (callback) => {
        const handler = (e) => callback(e.detail || loadState());
        window.addEventListener('timer-state-changed', handler);
        window.addEventListener('storage', (e) => {
            if (e.key === TIMER_STORAGE_KEY) callback(loadState());
        });
        return () => {
            window.removeEventListener('timer-state-changed', handler);
        };
    };

    return { loadState, saveState, startTimer, pauseTimer, resetTimer, clearTimer, getDefaultState, onStateChange };
};

export default useTimerStore;
