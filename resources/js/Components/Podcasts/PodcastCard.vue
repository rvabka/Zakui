<script setup>
/**
 * PodcastCard - Individual podcast card with global audio store integration
 * Shows status, controls playback, and integrates with GlobalAudioPlayer
 */
import { ref, computed, onMounted, onUnmounted } from "vue";
import { Link } from "@inertiajs/vue3";
import { useAudioStore } from "@/stores/audioStore.js";
import {
    Clock,
    Loader,
    Play,
    Pause,
    Trash2,
    RotateCcw,
    Download,
    ExternalLink,
} from "lucide-vue-next";

const props = defineProps({
    podcast: {
        type: Object,
        required: true,
    },
    showSourceInfo: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(["delete", "regenerate"]);

const audioStore = useAudioStore();

// State from audio store
const currentSource = ref(null);
const isPlaying = ref(false);
const currentTime = ref(0);
const duration = ref(0);
const podcastData = ref(null);

// Store subscription
let unsubscribeAudio = null;

// Subscribe to audio store
onMounted(() => {
    unsubscribeAudio = audioStore.subscribe((state) => {
        currentSource.value = state.currentSource;
        isPlaying.value = state.isPlaying;
        currentTime.value = state.currentTime;
        duration.value = state.duration;
        podcastData.value = state.podcastData;
    });
});

onUnmounted(() => {
    if (unsubscribeAudio) unsubscribeAudio();
});

// Check if this podcast is currently loaded/playing
const isCurrentPodcastLoaded = computed(() => {
    return (
        currentSource.value === "podcast" &&
        podcastData.value?.id === props.podcast.id
    );
});

const isCurrentPodcastPlaying = computed(() => {
    return isCurrentPodcastLoaded.value && isPlaying.value;
});

// Progress for currently playing podcast
const progress = computed(() => {
    if (!isCurrentPodcastLoaded.value || !duration.value) return 0;
    return (currentTime.value / duration.value) * 100;
});

// Status badge config
const getStatusBadge = (status) => {
    const badges = {
        pending: {
            class: "bg-gray-50 dark:bg-gray-700 text-gray-700 dark:text-gray-300",
            label: "Oczekuje",
        },
        generating_script: {
            class: "bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400",
            label: "Skrypt...",
        },
        synthesizing: {
            class: "bg-purple-50 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400",
            label: "Synteza...",
        },
        completed: {
            class: "bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400",
            label: "Gotowy",
        },
        failed: {
            class: "bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400",
            label: "Błąd",
        },
    };
    return badges[status] || badges.pending;
};

// Format time
const formatTime = (seconds) => {
    if (!seconds || isNaN(seconds)) return "0:00";
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs.toString().padStart(2, "0")}`;
};

// Play/Pause podcast using global audio store
const togglePlay = () => {
    if (props.podcast.status !== "completed") return;

    if (isCurrentPodcastLoaded.value) {
        // Already loaded - just toggle play/pause
        audioStore.togglePodcast();
    } else {
        // Load and play new podcast
        audioStore.loadPodcast({
            id: props.podcast.id,
            title: props.podcast.title,
            script: props.podcast.script_json || props.podcast.script || [],
            audioUrl: `/podcasts/${props.podcast.id}/stream`,
            duration_seconds: props.podcast.duration_seconds || 0,
            sourceId: props.podcast.source_id || null,
        });

        // Auto-play after loading
        setTimeout(() => {
            audioStore.playPodcast();
        }, 100);
    }
};

// Handle delete
const handleDelete = () => {
    emit("delete", props.podcast);
};

// Handle regenerate
const handleRegenerate = () => {
    emit("regenerate", props.podcast);
};
</script>

<template>
    <div
        class="flex flex-col group bg-white dark:bg-gray-800 rounded-xl border-2 transition-all"
        :class="[
            isCurrentPodcastLoaded
                ? 'border-emerald-400 dark:border-emerald-500'
                : 'border-gray-200 dark:border-gray-700 hover:border-emerald-400 dark:hover:border-emerald-500',
        ]"
    >
        <!-- Clickable card area -->
        <Link
            :href="`/podcasts/${podcast.id}`"
            class="p-4 block cursor-pointer"
        >
            <!-- Header: Status + Duration -->
            <div class="flex items-center justify-between mb-3">
                <span
                    :class="[
                        'text-xs font-medium px-2 py-1 rounded-lg',
                        getStatusBadge(podcast.status).class,
                    ]"
                >
                    {{ getStatusBadge(podcast.status).label }}
                </span>
                <span
                    v-if="podcast.duration"
                    class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1"
                >
                    <Clock :size="12" />
                    {{ podcast.duration }}
                </span>
            </div>

            <!-- Title -->
            <h3
                class="text-sm font-medium text-gray-900 dark:text-white line-clamp-2 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors mb-2"
            >
                {{ podcast.title }}
            </h3>

            <!-- Source info -->
            <p
                v-if="showSourceInfo && podcast.source_title"
                class="text-xs text-gray-500 dark:text-gray-400 truncate mb-3"
            >
                {{ podcast.source_title }}
            </p>

            <!-- Completed state - Progress bar -->
            <div
                v-if="podcast.status === 'completed' && isCurrentPodcastLoaded"
                class="mb-3"
            >
                <div
                    class="flex items-center justify-between text-xs text-gray-600 dark:text-gray-400 mb-1"
                >
                    <span>{{ isPlaying ? "Odtwarzanie" : "Wstrzymano" }}</span>
                    <span class="font-semibold"
                        >{{ formatTime(currentTime) }} /
                        {{
                            podcast.duration || formatTime(podcast.duration_seconds)
                        }}</span
                    >
                </div>
                <div
                    class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden"
                >
                    <div
                        class="h-full bg-emerald-500 transition-all"
                        :style="{ width: progress + '%' }"
                    />
                </div>
            </div>

            <!-- Processing state -->
            <div
                v-else-if="
                    podcast.status === 'generating_script' ||
                    podcast.status === 'synthesizing'
                "
                class="flex items-center gap-2 py-2 text-sm text-gray-500 dark:text-gray-400 mb-3"
            >
                <Loader :size="14" class="animate-spin" />
                <span class="text-xs">Generowanie...</span>
            </div>

            <!-- Failed state -->
            <div v-else-if="podcast.status === 'failed'" class="py-2 mb-3">
                <p class="text-xs text-red-500 dark:text-red-400">
                    Generowanie nie powiodło się
                </p>
            </div>
        </Link>

        <!-- Actions (outside of Link to prevent navigation on button clicks) -->
        <div
            class="flex items-center gap-2 px-4 pb-4 pt-3 border-t border-gray-100 dark:border-gray-700 mt-auto"
        >
            <!-- Play button for completed -->
            <button
                v-if="podcast.status === 'completed'"
                @click="togglePlay"
                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-500 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-600 transition-colors"
            >
                <Pause v-if="isCurrentPodcastPlaying" :size="14" />
                <Play v-else :size="14" />
                {{ isCurrentPodcastPlaying ? "Pauza" : "Odtwórz" }}
            </button>

            <!-- Regenerate for failed -->
            <button
                v-else-if="podcast.status === 'failed'"
                @click="handleRegenerate"
                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-500 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-600 transition-colors"
            >
                <RotateCcw :size="14" />
                Spróbuj ponownie
            </button>

            <!-- Processing placeholder -->
            <div
                v-else
                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-gray-100 dark:bg-gray-700 px-3 py-2 text-sm font-medium text-gray-400 dark:text-gray-500"
            >
                <Loader :size="14" class="animate-spin" />
                Generowanie...
            </div>

            <!-- Download button -->
            <a
                v-if="podcast.status === 'completed'"
                :href="`/podcasts/${podcast.id}/download`"
                class="p-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                title="Pobierz"
            >
                <Download :size="14" />
            </a>

            <!-- Delete button -->
            <button
                @click="handleDelete"
                class="p-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-red-50 dark:hover:bg-red-900/30 hover:text-red-500 hover:border-red-200 dark:hover:border-red-800 transition-colors"
                title="Usuń"
            >
                <Trash2 :size="14" />
            </button>
        </div>
    </div>
</template>
