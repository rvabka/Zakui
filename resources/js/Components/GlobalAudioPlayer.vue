<script setup>
/**
 * GlobalAudioPlayer - Persistent audio player for Lofi Music and AI Podcasts
 * Lives in the main layout and handles both audio sources seamlessly
 */
import { ref, computed, onMounted, onUnmounted, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import { useAudioStore } from "@/stores/audioStore.js";
import {
    Play,
    Pause,
    X,
    Volume2,
    VolumeX,
    SkipBack,
    SkipForward,
    Music,
    Mic,
    Minimize2,
    Maximize2,
    ChevronUp,
    ChevronDown,
} from "lucide-vue-next";

const audioStore = useAudioStore();

// Reactive state from store
const currentSource = ref(audioStore.getCurrentSource());
const isPlaying = ref(audioStore.getIsPlaying());
const currentTime = ref(audioStore.getCurrentTime());
const duration = ref(audioStore.getDuration());
const playbackRate = ref(audioStore.getPlaybackRate());
const volume = ref(audioStore.getVolume());
const lofiVolume = ref(audioStore.getLofiVolume());
const podcastData = ref(audioStore.getPodcastData());

// UI state
const isMinimized = ref(false);
const showVolumeSlider = ref(false);
const showSpeedMenu = ref(false);
const isDragging = ref(false);

// Store subscription
let unsubscribeAudio = null;

// Subscribe to store changes
onMounted(() => {
    unsubscribeAudio = audioStore.subscribe((state) => {
        currentSource.value = state.currentSource;
        isPlaying.value = state.isPlaying;
        currentTime.value = state.currentTime;
        duration.value = state.duration;
        playbackRate.value = state.playbackRate;
        volume.value = state.volume;
        lofiVolume.value = state.lofiVolume;
        podcastData.value = state.podcastData;
    });
});

onUnmounted(() => {
    if (unsubscribeAudio) unsubscribeAudio();
});

// Computed
const isVisible = computed(() => {
    return currentSource.value === "podcast" && podcastData.value !== null;
});

const progress = computed(() => {
    // Use drag progress during dragging for smooth visual feedback
    if (dragProgress.value !== null) return dragProgress.value;
    if (!duration.value) return 0;
    return (currentTime.value / duration.value) * 100;
});

const formattedCurrentTime = computed(() => formatTime(currentTime.value));
const formattedDuration = computed(() => formatTime(duration.value));

const playbackRates = [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2];

// Helpers
const formatTime = (seconds) => {
    if (!seconds || isNaN(seconds)) return "0:00";
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs.toString().padStart(2, "0")}`;
};

// Controls
const togglePlay = () => {
    audioStore.togglePodcast();
};

const skip = (seconds) => {
    audioStore.skipPodcast(seconds);
};

// Progress bar element ref for drag calculations
const progressBarRef = ref(null);
const volumeSliderRef = ref(null);

// Local dragging progress for smooth visual feedback
const dragProgress = ref(null);

const seek = (event, targetElement = null, updateStore = true) => {
    if (!duration.value) return;
    const element = targetElement || progressBarRef.value;
    if (!element) return;
    const rect = element.getBoundingClientRect();
    const percent = Math.max(
        0,
        Math.min(1, (event.clientX - rect.left) / rect.width),
    );

    // Update local drag progress immediately for smooth UI
    dragProgress.value = percent * 100;

    if (updateStore) {
        audioStore.seekPodcast(percent * duration.value);
    }
};

const handleProgressMouseDown = (event) => {
    isDragging.value = true;
    document.body.style.userSelect = "none";
    document.body.style.cursor = "grabbing";
    const targetElement = event.currentTarget;
    seek(event, targetElement, false);

    const handleMouseMove = (e) => {
        if (isDragging.value) {
            e.preventDefault();
            seek(e, targetElement, false);
        }
    };

    const handleMouseUp = (e) => {
        if (isDragging.value) {
            // Final seek to store on release
            seek(e, targetElement, true);
        }
        isDragging.value = false;
        dragProgress.value = null;
        document.body.style.userSelect = "";
        document.body.style.cursor = "";
        document.removeEventListener("mousemove", handleMouseMove);
        document.removeEventListener("mouseup", handleMouseUp);
    };

    document.addEventListener("mousemove", handleMouseMove);
    document.addEventListener("mouseup", handleMouseUp);
};

// Volume dragging state
const isVolumeDragging = ref(false);

const updateVolume = (event, targetElement = null) => {
    const element = targetElement || volumeSliderRef.value;
    if (!element) return;
    const rect = element.getBoundingClientRect();
    const percent = Math.max(
        0,
        Math.min(1, (event.clientX - rect.left) / rect.width),
    );
    audioStore.setPodcastVolume(percent);
};

const handleVolumeMouseDown = (event) => {
    isVolumeDragging.value = true;
    const targetElement = event.currentTarget;
    updateVolume(event, targetElement);

    const handleMouseMove = (e) => {
        if (isVolumeDragging.value) {
            updateVolume(e, targetElement);
        }
    };

    const handleMouseUp = () => {
        isVolumeDragging.value = false;
        document.removeEventListener("mousemove", handleMouseMove);
        document.removeEventListener("mouseup", handleMouseUp);
    };

    document.addEventListener("mousemove", handleMouseMove);
    document.addEventListener("mouseup", handleMouseUp);
};

const setPlaybackRate = (rate) => {
    audioStore.setPlaybackRate(rate);
};

const cyclePlaybackRate = () => {
    const currentIndex = playbackRates.indexOf(playbackRate.value);
    const nextIndex = (currentIndex + 1) % playbackRates.length;
    setPlaybackRate(playbackRates[nextIndex]);
};

const toggleMute = () => {
    if (volume.value > 0) {
        audioStore.setPodcastVolume(0);
    } else {
        audioStore.setPodcastVolume(0.8);
    }
};

const closePodcast = () => {
    audioStore.closePodcast();
};

const toggleMinimize = () => {
    isMinimized.value = !isMinimized.value;
};

// Keyboard shortcuts
const handleKeydown = (event) => {
    if (!isVisible.value) return;

    // Don't capture if typing in an input
    if (event.target.tagName === "INPUT" || event.target.tagName === "TEXTAREA")
        return;

    switch (event.code) {
        case "Space":
            event.preventDefault();
            togglePlay();
            break;
        case "ArrowLeft":
            event.preventDefault();
            skip(-10);
            break;
        case "ArrowRight":
            event.preventDefault();
            skip(10);
            break;
    }
};

onMounted(() => {
    document.addEventListener("keydown", handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="translate-y-full opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-full opacity-0"
        >
            <div v-if="isVisible" class="fixed bottom-0 left-0 right-0 z-50">
                <!-- Minimized view -->
                <div
                    v-if="isMinimized"
                    class="mx-4 mb-4 sm:mx-auto sm:max-w-md"
                >
                    <div
                        class="flex items-center gap-3 px-4 py-3 bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700"
                    >
                        <!-- Icon -->
                        <div
                            class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center flex-shrink-0"
                        >
                            <Mic :size="18" class="text-white" />
                        </div>

                        <!-- Title & Progress -->
                        <div class="flex-1 min-w-0">
                            <p
                                class="text-sm font-medium text-gray-900 dark:text-white truncate"
                            >
                                {{ podcastData?.title || "Podcast" }}
                            </p>
                            <div class="flex items-center gap-2 mt-0.5">
                                <span
                                    class="text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ formattedCurrentTime }}
                                </span>
                                <div
                                    class="flex-1 h-1 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden"
                                >
                                    <div
                                        class="h-full bg-emerald-500 rounded-full transition-all"
                                        :style="{ width: `${progress}%` }"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Controls -->
                        <button
                            @click="togglePlay"
                            class="w-10 h-10 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white flex items-center justify-center transition-colors"
                        >
                            <Pause v-if="isPlaying" :size="20" />
                            <Play v-else :size="20" class="ml-0.5" />
                        </button>

                        <button
                            @click="toggleMinimize"
                            class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors"
                        >
                            <Maximize2 :size="18" />
                        </button>
                    </div>
                </div>

                <!-- Full view -->
                <div
                    v-else
                    class="bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 shadow-2xl"
                >
                    <!-- Progress bar (full width at top) -->
                    <div
                        @mousedown="handleProgressMouseDown"
                        @touchstart.prevent="handleProgressMouseDown"
                        class="relative h-1.5 sm:h-1.5 bg-gray-200 dark:bg-gray-700 cursor-pointer group select-none"
                    >
                        <div
                            class="absolute h-full bg-gradient-to-r from-emerald-500 to-teal-500"
                            :class="{ 'transition-all': !isDragging }"
                            :style="{ width: `${progress}%` }"
                        />
                        <!-- Hover indicator (hidden on mobile) -->
                        <div
                            class="absolute top-1/2 -translate-y-1/2 w-4 h-4 bg-emerald-500 rounded-full shadow-lg opacity-0 group-hover:opacity-100 transition-opacity hidden sm:block"
                            :style="{ left: `calc(${progress}% - 8px)` }"
                        />
                    </div>

                    <div class="max-w-6xl mx-auto px-3 sm:px-4 py-2 sm:py-3">
                        <div
                            class="flex items-center justify-between gap-2 sm:gap-4"
                        >
                            <!-- Podcast Info (left) -->
                            <div
                                class="flex items-center gap-2 sm:gap-3 min-w-0 flex-shrink-0 w-1/4"
                            >
                                <div
                                    class="w-9 h-9 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center flex-shrink-0"
                                >
                                    <Mic
                                        :size="18"
                                        class="sm:w-[22px] sm:h-[22px] text-white"
                                    />
                                </div>
                                <div class="min-w-0 hidden sm:block">
                                    <p
                                        class="text-xs sm:text-sm font-medium text-gray-900 dark:text-white truncate"
                                    >
                                        {{ podcastData?.title || "AI Podcast" }}
                                    </p>
                                    <p
                                        class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{ formattedCurrentTime }} /
                                        {{ formattedDuration }}
                                    </p>
                                </div>
                            </div>

                            <!-- Main Controls (center) -->
                            <div
                                class="flex items-center justify-center gap-1 sm:gap-2 flex-1"
                            >
                                <!-- Skip back -->
                                <button
                                    @click="skip(-10)"
                                    class="p-1.5 sm:p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                    title="-10s"
                                >
                                    <SkipBack
                                        :size="18"
                                        class="sm:w-5 sm:h-5"
                                    />
                                </button>

                                <!-- Play/Pause -->
                                <button
                                    @click="togglePlay"
                                    class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white flex items-center justify-center transition-all shadow-lg hover:shadow-xl"
                                >
                                    <Pause
                                        v-if="isPlaying"
                                        :size="20"
                                        class="sm:w-6 sm:h-6"
                                    />
                                    <Play
                                        v-else
                                        :size="20"
                                        class="sm:w-6 sm:h-6 ml-0.5"
                                    />
                                </button>

                                <!-- Skip forward -->
                                <button
                                    @click="skip(10)"
                                    class="p-1.5 sm:p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                    title="+10s"
                                >
                                    <SkipForward
                                        :size="18"
                                        class="sm:w-5 sm:h-5"
                                    />
                                </button>
                            </div>

                            <!-- Secondary Controls (right) -->
                            <div
                                class="flex items-center justify-end gap-1 sm:gap-2 w-1/4"
                            >
                                <!-- Playback Rate Dropdown (hidden on mobile) -->
                                <div class="relative hidden sm:block">
                                    <button
                                        @click="showSpeedMenu = !showSpeedMenu"
                                        class="px-3 py-1.5 text-xs font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-lg transition-colors min-w-[3rem]"
                                        title="Prędkość odtwarzania"
                                    >
                                        {{ playbackRate }}x
                                    </button>

                                    <!-- Speed dropdown (opens upward) -->
                                    <Transition
                                        enter-active-class="transition-all duration-150 ease-out"
                                        enter-from-class="opacity-0 translate-y-2"
                                        enter-to-class="opacity-100 translate-y-0"
                                        leave-active-class="transition-all duration-100 ease-in"
                                        leave-from-class="opacity-100 translate-y-0"
                                        leave-to-class="opacity-0 translate-y-2"
                                    >
                                        <div
                                            v-if="showSpeedMenu"
                                            class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 py-1 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-200 dark:border-gray-700 min-w-[80px] z-50"
                                        >
                                            <button
                                                v-for="rate in playbackRates"
                                                :key="rate"
                                                @click="
                                                    setPlaybackRate(rate);
                                                    showSpeedMenu = false;
                                                "
                                                :class="[
                                                    'w-full px-4 py-2 text-sm text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors',
                                                    playbackRate === rate
                                                        ? 'text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-50 dark:bg-emerald-900/20'
                                                        : 'text-gray-700 dark:text-gray-300',
                                                ]"
                                            >
                                                {{ rate }}x
                                            </button>
                                        </div>
                                    </Transition>
                                </div>

                                <!-- Volume (hidden on mobile) -->
                                <div class="relative hidden sm:block">
                                    <button
                                        @click="toggleMute"
                                        @mouseenter="showVolumeSlider = true"
                                        class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                    >
                                        <VolumeX
                                            v-if="volume === 0"
                                            :size="20"
                                        />
                                        <Volume2 v-else :size="20" />
                                    </button>

                                    <!-- Volume slider popup -->
                                    <Transition
                                        enter-active-class="transition-opacity duration-150"
                                        enter-from-class="opacity-0"
                                        leave-active-class="transition-opacity duration-150"
                                        leave-to-class="opacity-0"
                                    >
                                        <div
                                            v-if="showVolumeSlider"
                                            @mouseleave="
                                                showVolumeSlider = false
                                            "
                                            class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 px-3 py-2 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-200 dark:border-gray-700"
                                        >
                                            <div
                                                @click="updateVolume"
                                                @mousedown="
                                                    handleVolumeMouseDown
                                                "
                                                class="w-24 h-2 bg-gray-200 dark:bg-gray-700 rounded-full cursor-pointer"
                                                ref="volumeSliderRef"
                                            >
                                                <div
                                                    class="h-full bg-emerald-500 rounded-full pointer-events-none"
                                                    :style="{
                                                        width: `${volume * 100}%`,
                                                    }"
                                                />
                                            </div>
                                        </div>
                                    </Transition>
                                </div>

                                <!-- Minimize (hidden on mobile) -->
                                <button
                                    @click="toggleMinimize"
                                    class="hidden sm:block p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                    title="Minimalizuj"
                                >
                                    <Minimize2 :size="20" />
                                </button>

                                <!-- Close -->
                                <button
                                    @click="closePodcast"
                                    class="p-1.5 sm:p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors"
                                    title="Zamknij"
                                >
                                    <X :size="18" class="sm:w-5 sm:h-5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* Smooth transitions for player states */
.player-enter-active,
.player-leave-active {
    transition: all 0.3s ease;
}
</style>
