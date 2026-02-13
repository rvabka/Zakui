<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import { useAudioStore } from "@/stores/audioStore.js";
import PodcastTranscript from "@/Components/PodcastTranscript.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import {
    Mic,
    Play,
    Pause,
    Loader2,
    AlertCircle,
    Clock,
    RotateCcw,
    Volume2,
    VolumeX,
    SkipBack,
    SkipForward,
    Download,
    Trash2,
    MessageSquare,
    ExternalLink,
    X,
    RefreshCw,
} from "lucide-vue-next";

const props = defineProps({
    upload: Object,
    podcasts: Array,
    generationStatus: Object,
});

const toast = useToast();
const audioStore = useAudioStore();

// Audio state from store
const currentSource = ref(null);
const isPlaying = ref(false);
const currentTime = ref(0);
const duration = ref(0);
const podcastData = ref(null);

// Local UI state
const showTranscript = ref(false);
const showDeleteModal = ref(false);
const showRegenerateModal = ref(false);
const podcastToDelete = ref(null);
const podcastToRegenerate = ref(null);
const isDeleting = ref(false);
const isRegenerating = ref(false);
const isCancelling = ref(false);

// Generate state
const isGeneratingPodcast = ref(false);
const showGenerateModal = ref(false);

const openGenerateModal = () => {
    showGenerateModal.value = true;
};

const generatePodcast = async () => {
    if (isGeneratingPodcast.value) return;
    isGeneratingPodcast.value = true;
    showGenerateModal.value = false;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        const response = await fetch(
            `/uploads/${props.upload.id}/podcasts/generate`,
            {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            },
        );

        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            if (response.ok) {
                toast.success("Generowanie podcastu rozpoczęte!");
                router.reload();
            } else {
                toast.error("Błąd generowania podcastu");
            }
            return;
        }

        const data = await response.json();

        if (data.success || response.ok) {
            toast.success(data.message || "Generowanie podcastu rozpoczęte!");
            router.reload();
        } else {
            toast.error(data.message || "Błąd generowania podcastu");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
        console.error(e);
    } finally {
        isGeneratingPodcast.value = false;
    }
};

// Cancel generation
const cancelGeneration = async () => {
    if (isCancelling.value) return;
    isCancelling.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        const response = await fetch(
            `/uploads/${props.upload.id}/cancel-generation`,
            {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({ type: "podcast" }),
            },
        );

        const contentType = response.headers.get("content-type");
        if (contentType && contentType.includes("application/json")) {
            const data = await response.json();
            if (data.success) {
                toast.success("Generowanie anulowane");
                router.reload();
            } else {
                toast.error(data.message || "Błąd anulowania");
            }
        } else if (response.ok) {
            toast.success("Generowanie anulowane");
            router.reload();
        } else {
            toast.error("Błąd anulowania");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
        console.error(e);
    } finally {
        isCancelling.value = false;
    }
};

// Check if generation is stuck (more than 5 minutes)
const isGenerationStuck = computed(() => {
    if (!props.generationStatus?.podcast?.processing) return false;
    if (!props.generationStatus?.podcast?.started_at) return false;

    const startedAt = new Date(props.generationStatus.podcast.started_at);
    const now = new Date();
    const diffMinutes = (now - startedAt) / 1000 / 60;

    return diffMinutes > 5;
});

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

// Computed
const stats = computed(() => {
    const list = props.podcasts || [];
    return {
        total: list.length,
        completed: list.filter((p) => p.status === "completed").length,
        processing: list.filter((p) =>
            ["pending", "generating_script", "synthesizing"].includes(p.status),
        ).length,
        failed: list.filter((p) => p.status === "failed").length,
    };
});

const currentPodcast = computed(() => {
    if (!podcastData.value) return null;
    return props.podcasts?.find((p) => p.id === podcastData.value.id) || null;
});

const isCurrentPodcastPlaying = (podcast) => {
    return (
        currentSource.value === "podcast" &&
        podcastData.value?.id === podcast.id &&
        isPlaying.value
    );
};

const isCurrentPodcastLoaded = (podcast) => {
    return (
        currentSource.value === "podcast" &&
        podcastData.value?.id === podcast.id
    );
};

// Status helpers
const getStatusInfo = (status) => {
    const statusMap = {
        pending: {
            label: "Oczekuje",
            color: "text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-gray-700",
            icon: Clock,
        },
        generating_script: {
            label: "Generowanie skryptu",
            color: "text-blue-600 dark:text-blue-400 bg-blue-100 dark:bg-blue-900/30",
            icon: Loader2,
            spin: true,
        },
        synthesizing: {
            label: "Synteza audio",
            color: "text-indigo-600 dark:text-indigo-400 bg-indigo-100 dark:bg-indigo-900/30",
            icon: Loader2,
            spin: true,
        },
        completed: {
            label: "Gotowy",
            color: "text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-900/30",
            icon: Mic,
        },
        failed: {
            label: "Błąd",
            color: "text-red-600 dark:text-red-400 bg-red-100 dark:bg-red-900/30",
            icon: AlertCircle,
        },
    };
    return statusMap[status] || statusMap.pending;
};

const formatTime = (seconds) => {
    if (!seconds || isNaN(seconds)) return "0:00";
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs.toString().padStart(2, "0")}`;
};

// Audio controls using global store
const playPodcast = (podcast) => {
    if (podcast.status !== "completed") return;

    // If already playing this podcast, toggle play/pause
    if (isCurrentPodcastLoaded(podcast)) {
        audioStore.togglePodcast();
        return;
    }

    // Load and play new podcast
    audioStore.loadPodcast({
        id: podcast.id,
        title: podcast.title,
        script: podcast.script_json || [],
        audioUrl: `/podcasts/${podcast.id}/stream`,
        duration_seconds: podcast.duration_seconds || 0,
        sourceId: props.upload.id, // Track which upload this podcast belongs to
    });

    // Auto-play after loading
    setTimeout(() => {
        audioStore.playPodcast();
    }, 100);
};

const toggleTranscript = () => {
    showTranscript.value = !showTranscript.value;
};

// Handle play-from event from transcript
const handlePlayFrom = ({ podcastId, timestamp }) => {
    const podcast = props.podcasts?.find((p) => p.id === podcastId);
    if (!podcast || podcast.status !== "completed") return;

    // Debug log
    console.log("[PodcastTab] handlePlayFrom:", {
        podcastId,
        timestamp,
        podcast: podcast.title,
    });

    if (!isCurrentPodcastLoaded(podcast)) {
        // Load podcast first, then seek after a longer delay to ensure audio is ready
        audioStore.loadPodcast({
            id: podcast.id,
            title: podcast.title,
            script: podcast.script_json || [],
            audioUrl: `/podcasts/${podcast.id}/stream`,
            duration_seconds: podcast.duration_seconds || 0,
            sourceId: props.upload.id, // Track which upload this podcast belongs to
        });

        // Seek and play after loading
        setTimeout(() => {
            console.log("[PodcastTab] Seeking to:", timestamp);
            audioStore.seekPodcast(timestamp);
            audioStore.playPodcast();
        }, 500);
    } else {
        // Already loaded, seek immediately
        console.log("[PodcastTab] Already loaded, seeking to:", timestamp);
        audioStore.seekPodcast(timestamp);
        if (!isPlaying.value) {
            audioStore.playPodcast();
        }
    }
};

// Delete podcast
const confirmDelete = (podcast) => {
    podcastToDelete.value = podcast;
    showDeleteModal.value = true;
};

const deletePodcast = async () => {
    if (!podcastToDelete.value) return;
    isDeleting.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(`/podcasts/${podcastToDelete.value.id}`, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });

        if (response.ok) {
            toast.success("Podcast usunięty");
            // Close player if this podcast was playing
            if (podcastData.value?.id === podcastToDelete.value.id) {
                audioStore.closePodcast();
            }
            router.reload({ only: ["podcasts"] });
        } else {
            toast.error("Błąd usuwania podcastu");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
    } finally {
        isDeleting.value = false;
        showDeleteModal.value = false;
        podcastToDelete.value = null;
    }
};

// Regenerate failed podcast
const confirmRegenerate = (podcast) => {
    podcastToRegenerate.value = podcast;
    showRegenerateModal.value = true;
};

const regeneratePodcast = async () => {
    if (!podcastToRegenerate.value) return;
    isRegenerating.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(
            `/podcasts/${podcastToRegenerate.value.id}/regenerate`,
            {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": csrfToken,
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            },
        );

        if (response.ok) {
            toast.success("Regeneracja rozpoczęta");
            router.reload({ only: ["podcasts"] });
        } else {
            toast.error("Błąd regeneracji");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
    } finally {
        isRegenerating.value = false;
        showRegenerateModal.value = false;
        podcastToRegenerate.value = null;
    }
};
</script>

<template>
    <div
        class="h-full flex flex-col bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
    >
        <!-- Header (matching QuizTab style) -->
        <div
            class="flex items-center justify-between px-3 sm:px-4 py-2 sm:py-2.5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
        >
            <div class="flex items-center gap-2">
                <div
                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0"
                >
                    <Mic
                        :size="14"
                        class="sm:w-4 sm:h-4 text-emerald-600 dark:text-emerald-400"
                    />
                </div>
                <div>
                    <span
                        class="font-medium text-gray-900 dark:text-white text-sm"
                        >Podcasty</span
                    >
                    <div
                        class="flex items-center gap-2 text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                    >
                        <span class="flex items-center gap-1"
                            ><Mic
                                :size="10"
                                class="text-emerald-600 dark:text-emerald-400"
                            />{{ stats.completed }}/{{ stats.total }}</span
                        >
                        <span
                            v-if="stats.processing > 0"
                            class="text-blue-600 dark:text-blue-400 hidden sm:inline"
                        >
                            {{ stats.processing }} w trakcie
                        </span>
                    </div>
                </div>
            </div>
            <!-- Transcript Toggle -->
            <button
                v-if="currentPodcast && currentPodcast.script_json?.length > 0"
                @click="toggleTranscript"
                :class="[
                    'flex items-center gap-1.5 px-2 py-1.5 sm:px-3 rounded-lg text-xs font-medium transition-colors',
                    showTranscript
                        ? 'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300'
                        : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-600',
                ]"
            >
                <MessageSquare :size="14" />
                <span class="hidden sm:inline">Transkrypcja</span>
            </button>
        </div>

        <!-- Main Content Area -->
        <div class="flex-1 overflow-y-auto p-2 sm:p-3">
            <!-- Processing State with Cancel Option -->
            <div
                v-if="generationStatus?.podcast?.processing"
                class="text-center py-8 px-4"
            >
                <div class="relative inline-block mb-3">
                    <Loader2 :size="32" class="animate-spin text-emerald-500" />
                </div>
                <p class="text-gray-700 dark:text-gray-300 font-medium mb-1">
                    Generowanie podcastu...
                </p>
                <p class="text-gray-500 dark:text-gray-400 text-sm mb-4">
                    {{
                        generationStatus?.podcast?.status ===
                        "generating_script"
                            ? "Tworzenie skryptu..."
                            : generationStatus?.podcast?.status ===
                                "synthesizing"
                              ? "Synteza audio..."
                              : "Przetwarzanie..."
                    }}
                </p>
                <div v-if="isGenerationStuck" class="mb-4">
                    <div
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 text-xs"
                    >
                        <AlertCircle :size="14" />
                        Proces trwa dłużej niż zwykle
                    </div>
                </div>
                <button
                    @click="cancelGeneration"
                    :disabled="isCancelling"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors disabled:opacity-50"
                >
                    <X v-if="!isCancelling" :size="16" />
                    <Loader2 v-else :size="16" class="animate-spin" />
                    {{ isCancelling ? "Anulowanie..." : "Anuluj generowanie" }}
                </button>
            </div>

            <!-- Empty State -->
            <div
                v-else-if="!podcasts || podcasts.length === 0"
                class="text-center py-8 px-4"
            >
                <Mic
                    :size="28"
                    class="mx-auto mb-2 text-gray-300 dark:text-gray-600"
                />
                <p class="text-gray-500 dark:text-gray-400 text-sm mb-4">
                    Brak podcastów
                </p>
                <button
                    @click="openGenerateModal"
                    :disabled="
                        isGeneratingPodcast ||
                        (generationStatus?.podcast?.requested &&
                            !generationStatus?.podcast?.ready)
                    "
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <Loader2
                        v-if="isGeneratingPodcast"
                        :size="16"
                        class="animate-spin"
                    />
                    <RefreshCw v-else :size="16" />
                    {{ isGeneratingPodcast ? "Generuję..." : "Dogeneruj z AI" }}
                </button>
            </div>

            <!-- Podcast Grid -->
            <div v-else class="grid gap-2">
                <div
                    v-for="podcast in podcasts"
                    :key="podcast.id"
                    class="p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 flex flex-col gap-2 hover:border-emerald-300 dark:hover:border-emerald-600 hover:shadow-sm transition-all bg-white dark:bg-gray-800 group"
                    :class="[
                        isCurrentPodcastLoaded(podcast)
                            ? 'border-emerald-400 dark:border-emerald-500 ring-1 ring-emerald-100 dark:ring-emerald-900/50'
                            : '',
                    ]"
                >
                    <!-- Top Row: Play Button + Info -->
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <!-- Play Button -->
                        <div
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg flex items-center justify-center flex-shrink-0 cursor-pointer"
                            :class="
                                podcast.status === 'completed'
                                    ? isCurrentPodcastPlaying(podcast)
                                        ? 'bg-emerald-500 text-white'
                                        : 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400'
                                    : getStatusInfo(podcast.status).color
                            "
                            @click="playPodcast(podcast)"
                        >
                            <component
                                :is="
                                    getStatusInfo(podcast.status).spin
                                        ? Loader2
                                        : isCurrentPodcastPlaying(podcast)
                                          ? Pause
                                          : podcast.status === 'completed'
                                            ? Play
                                            : getStatusInfo(podcast.status).icon
                                "
                                :size="18"
                                :class="{
                                    'animate-spin': getStatusInfo(
                                        podcast.status,
                                    ).spin,
                                    'ml-0.5':
                                        podcast.status === 'completed' &&
                                        !isCurrentPodcastPlaying(podcast),
                                }"
                            />
                        </div>

                        <!-- Info -->
                        <div
                            class="flex-1 min-w-0 cursor-pointer"
                            @click="playPodcast(podcast)"
                        >
                            <p
                                class="font-medium text-gray-900 dark:text-white text-sm truncate"
                            >
                                {{ podcast.title }}
                            </p>
                            <div
                                class="flex items-center flex-wrap gap-1.5 text-[10px] sm:text-xs text-gray-500 dark:text-gray-400"
                            >
                                <span
                                    v-if="podcast.status !== 'completed'"
                                    :class="getStatusInfo(podcast.status).color"
                                    class="px-1.5 py-0.5 rounded text-xs font-medium"
                                >
                                    {{ getStatusInfo(podcast.status).label }}
                                </span>
                                <span v-if="podcast.duration_seconds">
                                    {{ formatTime(podcast.duration_seconds) }}
                                </span>
                                <span class="hidden sm:inline">
                                    {{
                                        new Date(
                                            podcast.created_at,
                                        ).toLocaleDateString("pl-PL")
                                    }}
                                </span>
                            </div>
                        </div>

                        <!-- Actions (desktop) -->
                        <div class="hidden sm:flex items-center gap-2">
                            <button
                                v-if="podcast.status === 'failed'"
                                @click.stop="confirmRegenerate(podcast)"
                                class="p-2 rounded-lg text-gray-400 dark:text-gray-500 hover:bg-blue-50 dark:hover:bg-blue-900/30 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
                                title="Regeneruj"
                            >
                                <RotateCcw :size="16" />
                            </button>
                            <button
                                @click.stop="playPodcast(podcast)"
                                v-if="podcast.status === 'completed'"
                                class="px-2 py-1 rounded-md text-xs font-medium"
                                :class="
                                    isCurrentPodcastPlaying(podcast)
                                        ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400'
                                        : 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400'
                                "
                            >
                                <Pause
                                    v-if="isCurrentPodcastPlaying(podcast)"
                                    :size="12"
                                    class="inline mr-1"
                                />
                                <Play v-else :size="12" class="inline mr-1" />
                                {{
                                    isCurrentPodcastPlaying(podcast)
                                        ? "Pauza"
                                        : isCurrentPodcastLoaded(podcast)
                                          ? "Wznów"
                                          : "Odtwórz"
                                }}
                            </button>
                            <button
                                @click.stop="confirmDelete(podcast)"
                                class="p-2 rounded-lg text-gray-400 dark:text-gray-500 hover:bg-red-50 dark:hover:bg-red-900/30 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                title="Usuń"
                            >
                                <Trash2 :size="16" />
                            </button>
                            <a
                                v-if="podcast.status === 'completed'"
                                :href="`/podcasts/${podcast.id}/stream`"
                                download
                                @click.stop
                                class="p-2 rounded-lg text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-600 dark:hover:text-gray-300 transition-colors"
                                title="Pobierz"
                            >
                                <Download :size="16" />
                            </a>
                        </div>
                    </div>

                    <!-- Progress bar for currently playing -->
                    <div
                        v-if="isCurrentPodcastLoaded(podcast)"
                        class="flex items-center gap-2 w-full sm:hidden"
                    >
                        <span
                            class="text-xs text-gray-500 dark:text-gray-400 w-8 text-right"
                        >
                            {{ formatTime(currentTime) }}
                        </span>
                        <div
                            class="flex-1 h-1 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden"
                        >
                            <div
                                class="h-full bg-emerald-500 rounded-full transition-all"
                                :style="{
                                    width: `${duration ? (currentTime / duration) * 100 : 0}%`,
                                }"
                            />
                        </div>
                        <span
                            class="text-xs text-gray-500 dark:text-gray-400 w-8"
                        >
                            {{ formatTime(duration) }}
                        </span>
                    </div>

                    <!-- Mobile Actions -->
                    <div
                        class="flex sm:hidden items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-700"
                    >
                        <div class="flex items-center gap-1">
                            <button
                                v-if="podcast.status === 'failed'"
                                @click.stop="confirmRegenerate(podcast)"
                                class="p-2 rounded-lg text-gray-400 hover:bg-blue-50 hover:text-blue-600 transition-colors"
                            >
                                <RotateCcw :size="16" />
                            </button>
                            <a
                                v-if="podcast.status === 'completed'"
                                :href="`/podcasts/${podcast.id}/stream`"
                                download
                                @click.stop
                                class="p-2 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors"
                            >
                                <Download :size="16" />
                            </a>
                            <button
                                @click.stop="confirmDelete(podcast)"
                                class="p-2 rounded-lg text-gray-400 hover:bg-red-50 hover:text-red-600 transition-colors"
                            >
                                <Trash2 :size="16" />
                            </button>
                        </div>
                        <button
                            @click.stop="playPodcast(podcast)"
                            v-if="podcast.status === 'completed'"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium bg-emerald-500 text-white"
                        >
                            <Pause
                                v-if="isCurrentPodcastPlaying(podcast)"
                                :size="12"
                                class="inline mr-1"
                            />
                            <Play v-else :size="12" class="inline mr-1" />
                            {{
                                isCurrentPodcastPlaying(podcast)
                                    ? "Pauza"
                                    : isCurrentPodcastLoaded(podcast)
                                      ? "Wznów"
                                      : "Odtwórz"
                            }}
                        </button>
                    </div>
                </div>

                <!-- Error Message (outside main row, for failed podcasts) -->
                <template
                    v-for="podcast in podcasts"
                    :key="'error-' + podcast.id"
                >
                    <div
                        v-if="
                            podcast.status === 'failed' && podcast.error_message
                        "
                        class="ml-2 sm:ml-13 p-2 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg -mt-1"
                    >
                        <p class="text-xs text-red-700 dark:text-red-300">
                            {{ podcast.error_message }}
                        </p>
                    </div>
                </template>
            </div>
        </div>

        <!-- Transcript Modal/Overlay -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition-all duration-300 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-all duration-200 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="showTranscript && currentPodcast"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
                >
                    <!-- Backdrop -->
                    <div
                        class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                        @click="showTranscript = false"
                    />

                    <!-- Modal Content -->
                    <div
                        class="relative w-full max-w-4xl max-h-[85vh] bg-white dark:bg-gray-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col"
                    >
                        <!-- Modal Header -->
                        <div
                            class="flex items-center justify-between px-4 sm:px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex-shrink-0"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center"
                                >
                                    <MessageSquare
                                        :size="20"
                                        class="text-emerald-600 dark:text-emerald-400"
                                    />
                                </div>
                                <div>
                                    <h2
                                        class="text-lg font-semibold text-gray-900 dark:text-white"
                                    >
                                        Transkrypcja
                                    </h2>
                                    <p
                                        class="text-sm text-gray-500 dark:text-gray-400 truncate max-w-[200px] sm:max-w-none"
                                    >
                                        {{ currentPodcast.title }}
                                    </p>
                                </div>
                            </div>
                            <button
                                @click="showTranscript = false"
                                class="p-2 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                            >
                                <X :size="20" />
                            </button>
                        </div>

                        <!-- Transcript Content (scrollable) -->
                        <div class="flex-1 overflow-y-auto p-4 sm:p-6">
                            <PodcastTranscript
                                :script="currentPodcast.script_json || []"
                                :podcast-id="currentPodcast.id"
                                :is-current-podcast="
                                    isCurrentPodcastLoaded(currentPodcast)
                                "
                                @play-from="handlePlayFrom"
                            />
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- Delete Modal -->
        <DeleteConfirmModal
            :show="showDeleteModal"
            :is-deleting="isDeleting"
            title="Usuń podcast"
            message="Czy na pewno chcesz usunąć ten podcast? Tej akcji nie można cofnąć."
            @close="showDeleteModal = false"
            @confirm="deletePodcast"
        />

        <!-- Regenerate Modal -->
        <ConfirmModal
            :show="showRegenerateModal"
            :is-loading="isRegenerating"
            variant="info"
            title="Regeneruj podcast"
            message="Czy chcesz ponownie wygenerować ten podcast? Poprzednia wersja zostanie nadpisana."
            confirm-text="Regeneruj"
            :icon="RotateCcw"
            @close="showRegenerateModal = false"
            @confirm="regeneratePodcast"
        />

        <!-- Generate Modal -->
        <Teleport to="body">
            <div
                v-if="showGenerateModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
                @click.self="showGenerateModal = false"
            >
                <div
                    class="bg-white dark:bg-gray-800 rounded-xl shadow-xl p-6 w-full max-w-md mx-4"
                >
                    <div class="flex items-center gap-3 mb-4">
                        <div
                            class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/50 flex items-center justify-center"
                        >
                            <Mic
                                :size="20"
                                class="text-emerald-600 dark:text-emerald-400"
                            />
                        </div>
                        <div>
                            <h3
                                class="text-lg font-semibold text-gray-900 dark:text-white"
                            >
                                Generuj podcast z AI
                            </h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Czas generowania: ~3-5 min
                            </p>
                        </div>
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
                        AI wygeneruje podcast audio na podstawie materiału.
                        Podcast będzie zawierał narrację z naturalnym głosem.
                    </p>
                    <div class="flex justify-end gap-2">
                        <button
                            @click="showGenerateModal = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                        >
                            Anuluj
                        </button>
                        <button
                            @click="generatePodcast"
                            :disabled="isGeneratingPodcast"
                            class="px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition-colors disabled:opacity-50"
                        >
                            <Loader2
                                v-if="isGeneratingPodcast"
                                :size="16"
                                class="animate-spin inline mr-1"
                            />
                            Generuj podcast
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
