const AUDIO_STORAGE_KEY = "summly_audio_state";
const LOFI_STREAM_URL = "https://stream.zeno.fm/f3wvbbqmdg8uv";

let lofiAudioInstance = null;
let podcastAudioInstance = null;
let stateInitialized = false;

let state = {
    currentSource: null,
    isPlaying: false,
    playbackRate: 1,
    currentTime: 0,
    duration: 0,
    volume: 0.5,
    lofiVolume: 0.5,
    podcastData: null,
};

const subscribers = new Set();

const notifySubscribers = () => {
    const eventData = { ...state };
    window.dispatchEvent(
        new CustomEvent("audio-state-changed", { detail: eventData }),
    );
    subscribers.forEach((callback) => callback(eventData));
};

const loadState = () => {
    try {
        const stored = localStorage.getItem(AUDIO_STORAGE_KEY);
        if (stored) {
            const parsed = JSON.parse(stored);
            state = { ...state, ...parsed };
            state.isPlaying = false;
        }
    } catch (e) {
        // Failed to load state
    }
};

const saveState = () => {
    try {
        const toSave = {
            volume: state.volume,
            lofiVolume: state.lofiVolume,
            playbackRate: state.playbackRate,
        };
        localStorage.setItem(AUDIO_STORAGE_KEY, JSON.stringify(toSave));
    } catch (e) {
        // Failed to save state
    }
};

export const useAudioStore = () => {
    if (!stateInitialized) {
        loadState();
        stateInitialized = true;
    }

    const getLofiPlayer = () => {
        if (!lofiAudioInstance) {
            lofiAudioInstance = new Audio(LOFI_STREAM_URL);
            lofiAudioInstance.volume = state.lofiVolume;
            lofiAudioInstance.preload = "none";
        }
        return lofiAudioInstance;
    };

    const playLofi = () => {
        if (state.currentSource === "podcast" && state.isPlaying) {
            pausePodcast();
        }

        const player = getLofiPlayer();
        player.volume = state.lofiVolume;

        player
            .play()
            .then(() => {
                state.currentSource = "lofi";
                state.isPlaying = true;
                notifySubscribers();
            })
            .catch(() => {});
    };

    const pauseLofi = () => {
        if (lofiAudioInstance) {
            lofiAudioInstance.pause();
            if (state.currentSource === "lofi") {
                state.isPlaying = false;
                notifySubscribers();
            }
        }
    };

    const toggleLofi = () => {
        if (state.currentSource === "lofi" && state.isPlaying) {
            pauseLofi();
        } else {
            playLofi();
        }
    };

    const setLofiVolume = (vol) => {
        state.lofiVolume = Math.max(0, Math.min(1, vol));
        if (lofiAudioInstance) {
            lofiAudioInstance.volume = state.lofiVolume;
        }
        saveState();
        notifySubscribers();
    };

    const getPodcastPlayer = () => {
        if (!podcastAudioInstance) {
            podcastAudioInstance = new Audio();
            podcastAudioInstance.preload = "auto";

            podcastAudioInstance.addEventListener("timeupdate", () => {
                if (state.currentSource === "podcast") {
                    state.currentTime = podcastAudioInstance.currentTime;
                    notifySubscribers();
                }
            });

            podcastAudioInstance.addEventListener("loadedmetadata", () => {
                if (state.currentSource === "podcast") {
                    state.duration = podcastAudioInstance.duration;
                    notifySubscribers();
                }
            });

            podcastAudioInstance.addEventListener("ended", () => {
                if (state.currentSource === "podcast") {
                    state.isPlaying = false;
                    state.currentTime = 0;
                    notifySubscribers();
                }
            });

            podcastAudioInstance.addEventListener("play", () => {
                if (state.currentSource === "podcast") {
                    state.isPlaying = true;
                    notifySubscribers();
                }
            });

            podcastAudioInstance.addEventListener("pause", () => {
                if (state.currentSource === "podcast") {
                    state.isPlaying = false;
                    notifySubscribers();
                }
            });
        }
        return podcastAudioInstance;
    };

    const loadPodcast = (podcastData) => {
        if (state.currentSource === "lofi" && state.isPlaying) {
            pauseLofi();
        }

        const player = getPodcastPlayer();

        state.podcastData = {
            id: podcastData.id,
            title: podcastData.title,
            script: podcastData.script || podcastData.script_json || [],
            audioUrl:
                podcastData.audioUrl || `/podcasts/${podcastData.id}/stream`,
            duration_seconds: podcastData.duration_seconds || 0,
            sourceId: podcastData.sourceId || null,
        };

        player.src = state.podcastData.audioUrl;
        player.playbackRate = state.playbackRate;
        player.volume = state.volume;
        player.load();

        state.currentSource = "podcast";
        state.currentTime = 0;
        state.duration = state.podcastData.duration_seconds || 0;

        notifySubscribers();
    };

    const playPodcast = () => {
        if (state.currentSource === "lofi" && state.isPlaying) {
            pauseLofi();
        }

        if (!podcastAudioInstance || !state.podcastData) return;

        podcastAudioInstance
            .play()
            .then(() => {
                state.currentSource = "podcast";
                state.isPlaying = true;
                notifySubscribers();
            })
            .catch(() => {});
    };

    const pausePodcast = () => {
        if (podcastAudioInstance) {
            podcastAudioInstance.pause();
            if (state.currentSource === "podcast") {
                state.isPlaying = false;
                notifySubscribers();
            }
        }
    };

    const togglePodcast = () => {
        if (state.currentSource === "podcast" && state.isPlaying) {
            pausePodcast();
        } else if (state.podcastData) {
            playPodcast();
        }
    };

    const seekPodcast = (time) => {
        if (!podcastAudioInstance) return;

        if (
            !podcastAudioInstance.src ||
            podcastAudioInstance.src === window.location.href
        ) {
            if (state.podcastData?.audioUrl) {
                podcastAudioInstance.src = state.podcastData.audioUrl;
                podcastAudioInstance.load();
            } else {
                return;
            }
        }

        const doSeek = () => {
            const targetTime = Math.max(
                0,
                Math.min(
                    time,
                    podcastAudioInstance.duration || state.duration || Infinity,
                ),
            );

            try {
                podcastAudioInstance.currentTime = targetTime;
            } catch (e) {
                // Error setting currentTime
            }

            state.currentTime = podcastAudioInstance.currentTime;
            notifySubscribers();
        };

        if (podcastAudioInstance.readyState >= 1) {
            doSeek();
        } else {
            const onCanSeek = () => {
                doSeek();
                podcastAudioInstance.removeEventListener(
                    "loadedmetadata",
                    onCanSeek,
                );
                podcastAudioInstance.removeEventListener("canplay", onCanSeek);
            };
            podcastAudioInstance.addEventListener("loadedmetadata", onCanSeek);
            podcastAudioInstance.addEventListener("canplay", onCanSeek);
        }
    };

    const skipPodcast = (seconds) => {
        if (podcastAudioInstance && state.currentSource === "podcast") {
            const newTime = podcastAudioInstance.currentTime + seconds;
            seekPodcast(newTime);
        }
    };

    const setPlaybackRate = (rate) => {
        state.playbackRate = Math.max(0.5, Math.min(2, rate));
        if (podcastAudioInstance) {
            podcastAudioInstance.playbackRate = state.playbackRate;
        }
        saveState();
        notifySubscribers();
    };

    const setPodcastVolume = (vol) => {
        state.volume = Math.max(0, Math.min(1, vol));
        if (podcastAudioInstance) {
            podcastAudioInstance.volume = state.volume;
        }
        saveState();
        notifySubscribers();
    };

    const closePodcast = () => {
        if (podcastAudioInstance) {
            podcastAudioInstance.pause();
            podcastAudioInstance.src = "";
        }
        state.podcastData = null;
        state.currentSource = null;
        state.isPlaying = false;
        state.currentTime = 0;
        state.duration = 0;
        notifySubscribers();
    };

    const togglePlay = () => {
        if (state.currentSource === "podcast") {
            togglePodcast();
        } else if (state.currentSource === "lofi") {
            toggleLofi();
        }
    };

    const stop = () => {
        pauseLofi();
        pausePodcast();
        state.isPlaying = false;
        notifySubscribers();
    };

    const getState = () => ({ ...state });
    const getCurrentSource = () => state.currentSource;
    const getIsPlaying = () => state.isPlaying;
    const getCurrentTime = () => state.currentTime;
    const getDuration = () => state.duration;
    const getPlaybackRate = () => state.playbackRate;
    const getVolume = () => state.volume;
    const getLofiVolume = () => state.lofiVolume;
    const getPodcastData = () => state.podcastData;
    const hasPodcastLoaded = () => state.podcastData !== null;

    const subscribe = (callback) => {
        subscribers.add(callback);
        callback({ ...state });
        return () => subscribers.delete(callback);
    };

    const onStateChange = (callback) => {
        const handler = (e) => callback(e.detail);
        window.addEventListener("audio-state-changed", handler);
        return () => window.removeEventListener("audio-state-changed", handler);
    };

    return {
        playLofi,
        pauseLofi,
        toggleLofi,
        setLofiVolume,
        getLofiVolume,
        loadPodcast,
        playPodcast,
        pausePodcast,
        togglePodcast,
        seekPodcast,
        skipPodcast,
        setPlaybackRate,
        setPodcastVolume,
        closePodcast,
        hasPodcastLoaded,
        getPodcastData,
        togglePlay,
        stop,
        getState,
        getCurrentSource,
        getIsPlaying,
        getCurrentTime,
        getDuration,
        getPlaybackRate,
        getVolume,
        subscribe,
        onStateChange,
    };
};

export default useAudioStore;
