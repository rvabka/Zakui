<script setup>
/**
 * PodcastPlayer - Full-featured podcast player with transcript
 * Used on podcast detail page (Show.vue)
 * Integrates with GlobalAudioPlayer via audioStore
 */
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from "vue";
import { useAudioStore } from "@/stores/audioStore.js";
import PodcastTranscript from "@/Components/PodcastTranscript.vue";
import {
    Play,
    Pause,
    SkipBack,
    SkipForward,
    Volume2,
    VolumeX,
    MessageSquare,
    Loader,
} from "lucide-vue-next";

const props = defineProps({
    podcast: {
        type: Object,
        required: true,
    },
});

const audioStore = useAudioStore();

// State from audio store
const currentSource = ref(null);
const isPlaying = ref(false);
const currentTime = ref(0);
const duration = ref(0);
const playbackRate = ref(1);
const volume = ref(0.8);
const podcastData = ref(null);

// UI state
const showTranscript = ref(true);
const isLoading = ref(false);
const showSpeedMenu = ref(false);

// Store subscription
let unsubscribeAudio = null;

// Subscribe to audio store
onMounted(() => {
    unsubscribeAudio = audioStore.subscribe((state) => {
        currentSource.value = state.currentSource;
        isPlaying.value = state.isPlaying;
        currentTime.value = state.currentTime;
        duration.value = state.duration;
        playbackRate.value = state.playbackRate;
        volume.value = state.volume;
        podcastData.value = state.podcastData;
    });

    // Auto-load this podcast if not already playing something else
    if (props.podcast.status === "completed" && props.podcast.file_path) {
        // Check if this podcast is not already loaded
        const currentState = audioStore.getState();
        if (currentState.podcastData?.id !== props.podcast.id) {
            loadPodcast();
        }
    }
});

onUnmounted(() => {
    if (unsubscribeAudio) unsubscribeAudio();
});

// Computed
const isCurrentPodcastLoaded = computed(() => {
    return (
        currentSource.value === "podcast" &&
        podcastData.value?.id === props.podcast.id
    );
});

const isCurrentPodcastPlaying = computed(() => {
    return isCurrentPodcastLoaded.value && isPlaying.value;
});

const progress = computed(() => {
    if (!isCurrentPodcastLoaded.value) return 0;
    if (!duration.value) return 0;
    return (currentTime.value / duration.value) * 100;
});

const formattedCurrentTime = computed(() =>
    formatTime(isCurrentPodcastLoaded.value ? currentTime.value : 0),
);
const formattedDuration = computed(() =>
    formatTime(duration.value || props.podcast.duration_seconds || 0),
);

const hasTranscript = computed(() => {
    const script = props.podcast.script_json || props.podcast.script;
    return script && Array.isArray(script) && script.length > 0;
});

const playbackRates = [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2];

// Helpers
const formatTime = (seconds) => {
    if (!seconds || isNaN(seconds)) return "0:00";
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs.toString().padStart(2, "0")}`;
};

// Load podcast into audio store
const loadPodcast = () => {
    isLoading.value = true;
    audioStore.loadPodcast({
        id: props.podcast.id,
        title: props.podcast.title,
        script: props.podcast.script_json || props.podcast.script || [],
        audioUrl: `/podcasts/${props.podcast.id}/stream`,
        duration_seconds: props.podcast.duration_seconds || 0,
        sourceId: props.podcast.source_id || null,
    });
    isLoading.value = false;
};

// Controls
const togglePlay = () => {
    if (props.podcast.status !== "completed") return;

    if (!isCurrentPodcastLoaded.value) {
        loadPodcast();
        setTimeout(() => {
            audioStore.playPodcast();
        }, 100);
    } else {
        audioStore.togglePodcast();
    }
};

const skip = (seconds) => {
    if (!isCurrentPodcastLoaded.value) {
        loadPodcast();
    }
    audioStore.skipPodcast(seconds);
};

const seek = (event) => {
    if (!isCurrentPodcastLoaded.value) {
        loadPodcast();
    }
    const rect = event.currentTarget.getBoundingClientRect();
    const percent = Math.max(
        0,
        Math.min(1, (event.clientX - rect.left) / rect.width),
    );
    const targetDuration =
        duration.value || props.podcast.duration_seconds || 0;
    audioStore.seekPodcast(percent * targetDuration);
};

const setPlaybackRate = (rate) => {
    audioStore.setPlaybackRate(rate);
    showSpeedMenu.value = false;
};

const toggleMute = () => {
    if (volume.value > 0) {
        audioStore.setPodcastVolume(0);
    } else {
        audioStore.setPodcastVolume(0.8);
    }
};

// Handle play-from event from transcript
const handlePlayFrom = ({ podcastId, timestamp }) => {
    if (podcastId !== props.podcast.id) return;

    if (!isCurrentPodcastLoaded.value) {
        loadPodcast();
    }

    setTimeout(() => {
        audioStore.seekPodcast(timestamp);
        audioStore.playPodcast();
    }, 100);
};
</script>

<template>
    <div class="space-y-6">
        <!-- Main Player -->
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6"
        >
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-medium text-gray-900 dark:text-white">
                    Odtwarzacz
                </h2>

                <!-- Transcript toggle -->
                <button
                    v-if="hasTranscript"
                    @click="showTranscript = !showTranscript"
                    :class="[
                        'flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        showTranscript
                            ? 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300'
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600',
                    ]"
                >
                    <MessageSquare :size="16" />
                    Transkrypcja
                </button>
            </div>

            <!-- Progress bar -->
            <div
                @click="seek"
                class="relative h-2 bg-gray-200 dark:bg-gray-700 rounded-full cursor-pointer mb-4 group"
            >
                <div
                    class="absolute h-full bg-gradient-to-r from-emerald-500 to-teal-500 rounded-full transition-all"
                    :style="{ width: `${progress}%` }"
                />
                <!-- Hover indicator -->
                <div
                    class="absolute top-1/2 -translate-y-1/2 w-4 h-4 bg-white dark:bg-gray-100 rounded-full shadow-md opacity-0 group-hover:opacity-100 transition-opacity"
                    :style="{ left: `calc(${progress}% - 8px)` }"
                />
            </div>

            <!-- Time display -->
            <div
                class="flex justify-between text-sm text-gray-500 dark:text-gray-400 mb-6"
            >
                <span>{{ formattedCurrentTime }}</span>
                <span>{{ formattedDuration }}</span>
            </div>

            <!-- Controls -->
            <div class="flex items-center justify-center gap-4">
                <!-- Playback rate dropdown -->
                <div class="relative">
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
                                @click="setPlaybackRate(rate)"
                                :class="[
                                    'w-full px-4 py-2 text-sm text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors',
                                    playbackRate === rate
                                        ? 'text-emerald-600 dark:text-emerald-400 font-bold bg-emerald-50 dark:bg-emerald-900/20'
                                        : 'text-gray-700 dark:text-gray-300'
                                ]"
                            >
                                {{ rate }}x
                            </button>
                        </div>
                    </Transition>
                </div>

                <!-- Skip back -->
                <button
                    @click="skip(-10)"
                    class="p-3 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-full transition-colors"
                    title="-10s"
                >
                    <SkipBack :size="24" />
                </button>

                <!-- Play/Pause -->
                <button
                    @click="togglePlay"
                    :disabled="isLoading"
                    class="w-16 h-16 rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 text-white hover:from-emerald-600 hover:to-teal-600 flex items-center justify-center transition-all shadow-lg hover:shadow-xl disabled:opacity-50"
                >
                    <Loader v-if="isLoading" :size="28" class="animate-spin" />
                    <Pause v-else-if="isCurrentPodcastPlaying" :size="28" />
                    <Play v-else :size="28" class="ml-1" />
                </button>

                <!-- Skip forward -->
                <button
                    @click="skip(10)"
                    class="p-3 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-full transition-colors"
                    title="+10s"
                >
                    <SkipForward :size="24" />
                </button>

                <!-- Volume -->
                <button
                    @click="toggleMute"
                    class="p-3 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-full transition-colors"
                >
                    <VolumeX v-if="volume === 0" :size="24" />
                    <Volume2 v-else :size="24" />
                </button>
            </div>

            <!-- Now playing indicator -->
            <div
                v-if="isCurrentPodcastLoaded"
                class="mt-4 flex items-center justify-center gap-2"
            >
                <div
                    class="w-2 h-2 rounded-full"
                    :class="
                        isPlaying
                            ? 'bg-emerald-500 animate-pulse'
                            : 'bg-gray-400'
                    "
                />
                <span
                    class="text-sm font-medium"
                    :class="
                        isPlaying
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-gray-500 dark:text-gray-400'
                    "
                >
                    {{ isPlaying ? "Odtwarzanie" : "Wstrzymano" }}
                </span>
            </div>
        </div>

        <!-- Transcript Panel -->
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0 -translate-y-4"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-4"
        >
            <div
                v-if="showTranscript && hasTranscript"
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6"
            >
                <PodcastTranscript
                    :script="podcast.script_json || podcast.script || []"
                    :podcast-id="podcast.id"
                    :is-current-podcast="isCurrentPodcastLoaded"
                    @play-from="handlePlayFrom"
                />
            </div>
        </Transition>
    </div>
</template>
