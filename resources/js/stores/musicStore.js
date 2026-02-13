// Global Music Store - singleton audio player
const MUSIC_STORAGE_KEY = 'summly_music_state';
let audioInstance = null;
let isPlaying = false;

export const useMusicStore = () => {
    const getAudioPlayer = () => {
        if (!audioInstance) {
            audioInstance = new Audio('https://stream.zeno.fm/f3wvbbqmdg8uv');
            audioInstance.volume = parseFloat(localStorage.getItem('summly_music_volume') || '0.5');

            // Restore playing state
            if (localStorage.getItem('summly_music_playing') === 'true') {
                audioInstance.play().then(() => isPlaying = true).catch(() => {});
            }
        }
        return audioInstance;
    };

    const play = () => {
        const player = getAudioPlayer();
        player.play().then(() => {
            isPlaying = true;
            localStorage.setItem('summly_music_playing', 'true');
            window.dispatchEvent(new CustomEvent('music-state-changed', { detail: { isPlaying: true } }));
        }).catch(() => {});
    };

    const pause = () => {
        if (audioInstance) {
            audioInstance.pause();
            isPlaying = false;
            localStorage.setItem('summly_music_playing', 'false');
            window.dispatchEvent(new CustomEvent('music-state-changed', { detail: { isPlaying: false } }));
        }
    };

    const toggle = () => {
        if (isPlaying) pause();
        else play();
    };

    const setVolume = (vol) => {
        if (audioInstance) audioInstance.volume = vol;
        localStorage.setItem('summly_music_volume', String(vol));
    };

    const getVolume = () => parseFloat(localStorage.getItem('summly_music_volume') || '0.5');

    const getIsPlaying = () => isPlaying;

    const onStateChange = (callback) => {
        const handler = (e) => callback(e.detail);
        window.addEventListener('music-state-changed', handler);
        return () => window.removeEventListener('music-state-changed', handler);
    };

    // Initialize on first call
    getAudioPlayer();

    return { play, pause, toggle, setVolume, getVolume, getIsPlaying, onStateChange };
};

export default useMusicStore;
