<script setup>
/**
 * PodcastTranscript - Interactive synchronized transcript viewer
 * Highlights current sentence and supports click-to-seek
 */
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from "vue";
import { useAudioStore } from "@/stores/audioStore.js";
import { MessageSquare, Clock, User, Volume2 } from "lucide-vue-next";

const props = defineProps({
    script: {
        type: Array,
        default: () => [],
    },
    podcastId: {
        type: [Number, String],
        required: true,
    },
    isCurrentPodcast: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["play-from"]);

const audioStore = useAudioStore();

// State from audio store
const currentTime = ref(0);
const isPlaying = ref(false);
const transcriptContainer = ref(null);

// Normalize speaker name
const normalizeSpeaker = (speaker) => {
    // Map A/B format to Host/Guest
    if (speaker === "A") return "Host";
    if (speaker === "B") return "Guest";
    return speaker || "Host";
};

// Parse script segments with timestamps
const segments = computed(() => {
    if (!props.script || !Array.isArray(props.script)) return [];

    return props.script.map((segment, index) => {
        // Expected format: { speaker: string, text: string, start_time?: number, end_time?: number }
        const startTime = segment.start_time ?? segment.startTime ?? index * 10; // Fallback timing
        const endTime = segment.end_time ?? segment.endTime ?? startTime + 10;

        return {
            id: index,
            speaker: normalizeSpeaker(segment.speaker),
            text: segment.text || "",
            startTime,
            endTime,
        };
    });
});

// Find active segment based on current time
const activeSegmentIndex = computed(() => {
    if (!props.isCurrentPodcast) return -1;

    return segments.value.findIndex(
        (segment) =>
            currentTime.value >= segment.startTime &&
            currentTime.value < segment.endTime,
    );
});

// Store subscription
let unsubscribeAudio = null;

// Subscribe to audio store
onMounted(() => {
    unsubscribeAudio = audioStore.subscribe((state) => {
        currentTime.value = state.currentTime;
        isPlaying.value = state.isPlaying;
    });
});

onUnmounted(() => {
    if (unsubscribeAudio) unsubscribeAudio();
});

// Auto-scroll to active segment
watch(activeSegmentIndex, async (newIndex) => {
    if (newIndex >= 0 && transcriptContainer.value) {
        await nextTick();
        const activeElement = transcriptContainer.value.querySelector(
            `[data-segment="${newIndex}"]`,
        );
        if (activeElement) {
            activeElement.scrollIntoView({
                behavior: "smooth",
                block: "center",
            });
        }
    }
});

// Click to seek
const seekToSegment = (segment) => {
    if (props.isCurrentPodcast) {
        audioStore.seekPodcast(segment.startTime);
    } else {
        // Emit event to load and play from this timestamp
        emit("play-from", {
            podcastId: props.podcastId,
            timestamp: segment.startTime,
        });
    }
};

// Format time helper
const formatTime = (seconds) => {
    if (!seconds || isNaN(seconds)) return "0:00";
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs.toString().padStart(2, "0")}`;
};

// Get speaker color
const getSpeakerColor = (speaker) => {
    const colors = {
        Host: "bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-700",
        Guest: "bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-700",
        Expert: "bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-700",
    };
    return colors[speaker] || colors["Host"];
};
</script>

<template>
    <div class="h-full flex flex-col">
        <!-- Header -->
        <div
            class="flex items-center justify-between mb-3 sm:mb-4 pb-2 sm:pb-3 border-b border-gray-200 dark:border-gray-700"
        >
            <div class="flex items-center gap-1.5 sm:gap-2">
                <MessageSquare
                    :size="16"
                    class="sm:w-[18px] sm:h-[18px] text-emerald-600 dark:text-emerald-400"
                />
                <h3
                    class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white"
                >
                    Transkrypcja
                </h3>
                <span
                    class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                >
                    ({{ segments.length }})
                </span>
            </div>
            <div
                v-if="isCurrentPodcast && isPlaying"
                class="flex items-center gap-1 sm:gap-1.5 px-1.5 sm:px-2 py-0.5 sm:py-1 bg-emerald-50 dark:bg-emerald-900/30 rounded-full"
            >
                <div
                    class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-emerald-500 animate-pulse"
                ></div>
                <span
                    class="text-[10px] sm:text-xs font-medium text-emerald-700 dark:text-emerald-300"
                    >Na żywo</span
                >
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-if="segments.length === 0"
            class="flex-1 flex flex-col items-center justify-center text-center py-8 sm:py-12 px-4"
        >
            <div
                class="w-12 h-12 sm:w-16 sm:h-16 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center mb-3 sm:mb-4"
            >
                <MessageSquare
                    :size="24"
                    class="sm:w-7 sm:h-7 text-gray-400 dark:text-gray-500"
                />
            </div>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                Brak transkrypcji
            </p>
        </div>

        <!-- Transcript list -->
        <div
            v-else
            ref="transcriptContainer"
            class="flex-1 overflow-y-auto space-y-2 sm:space-y-3 pr-1 sm:pr-2 custom-scrollbar"
        >
            <div
                v-for="(segment, index) in segments"
                :key="segment.id"
                :data-segment="index"
                @click="seekToSegment(segment)"
                :class="[
                    'group relative p-2.5 sm:p-4 rounded-lg sm:rounded-xl border-2 cursor-pointer transition-all duration-200',
                    activeSegmentIndex === index
                        ? 'bg-emerald-50 dark:bg-emerald-900/20 border-emerald-300 dark:border-emerald-600 shadow-sm'
                        : 'bg-white dark:bg-gray-800 border-gray-100 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-750',
                ]"
            >
                <!-- Speaker badge & time -->
                <div class="flex items-center justify-between mb-1.5 sm:mb-2">
                    <div
                        :class="[
                            'inline-flex items-center gap-1 sm:gap-1.5 px-2 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-xs font-medium border',
                            getSpeakerColor(segment.speaker),
                        ]"
                    >
                        <User :size="10" class="sm:w-3 sm:h-3" />
                        {{ segment.speaker }}
                    </div>
                    <div
                        class="flex items-center gap-1 text-[10px] sm:text-xs text-gray-400 dark:text-gray-500"
                    >
                        <Clock :size="10" class="sm:w-3 sm:h-3" />
                        {{ formatTime(segment.startTime) }}
                    </div>
                </div>

                <!-- Text content -->
                <p
                    :class="[
                        'text-xs sm:text-sm leading-relaxed transition-colors pr-6 sm:pr-8',
                        activeSegmentIndex === index
                            ? 'text-emerald-900 dark:text-emerald-100 font-medium'
                            : 'text-gray-700 dark:text-gray-300',
                    ]"
                >
                    {{ segment.text }}
                </p>

                <!-- Play indicator -->
                <div
                    v-if="activeSegmentIndex === index && isPlaying"
                    class="absolute right-6 sm:right-4 bottom-4 sm:bottom-4"
                >
                    <div class="flex items-center gap-0.5">
                        <div
                            class="w-0.5 sm:w-1 h-3 sm:h-4 bg-emerald-500 rounded-full animate-pulse"
                            style="animation-delay: 0ms"
                        ></div>
                        <div
                            class="w-0.5 sm:w-1 h-4 sm:h-6 bg-emerald-500 rounded-full animate-pulse"
                            style="animation-delay: 150ms"
                        ></div>
                        <div
                            class="w-0.5 sm:w-1 h-2 sm:h-3 bg-emerald-500 rounded-full animate-pulse"
                            style="animation-delay: 300ms"
                        ></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Legend -->
        <div
            class="mt-3 sm:mt-4 pt-2 sm:pt-3 border-t border-gray-200 dark:border-gray-700"
        >
            <p
                class="text-[10px] sm:text-xs text-gray-400 dark:text-gray-500 text-center"
            >
                Dotknij segment aby przejść do tego momentu
            </p>
        </div>
    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}

.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
    background-color: rgba(156, 163, 175, 0.3);
    border-radius: 3px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background-color: rgba(156, 163, 175, 0.5);
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb {
    background-color: rgba(75, 85, 99, 0.5);
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background-color: rgba(75, 85, 99, 0.7);
}

/* Smooth highlight animation */
@keyframes highlight-pulse {
    0%,
    100% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4);
    }
    50% {
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0);
    }
}

[data-segment].active {
    animation: highlight-pulse 2s ease-in-out infinite;
}
</style>
