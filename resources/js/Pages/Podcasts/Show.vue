<script setup>
import { ref, onMounted, onUnmounted } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import PodcastPlayer from "@/Components/Podcasts/PodcastPlayer.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import { useAudioStore } from "@/stores/audioStore.js";
import {
    ArrowLeft,
    Mic,
    Clock,
    Calendar,
    FileText,
    CheckCircle2,
    XCircle,
    Loader,
    Trash2,
    User,
    RotateCcw,
    Download,
} from "lucide-vue-next";

const props = defineProps({
    podcast: Object,
});

const toast = useToast();
const audioStore = useAudioStore();

// Modal state
const showDeleteModal = ref(false);
const showRegenerateModal = ref(false);
const isDeleting = ref(false);
const isRegenerating = ref(false);

// Audio state for closing player if deleted
const podcastData = ref(null);

// Store subscription
let unsubscribeAudio = null;

onMounted(() => {
    unsubscribeAudio = audioStore.subscribe((state) => {
        podcastData.value = state.podcastData;
    });
});

onUnmounted(() => {
    if (unsubscribeAudio) unsubscribeAudio();
});

const getStatusInfo = (status) => {
    const info = {
        pending: {
            class: "bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300",
            icon: Clock,
            label: "Oczekuje na przetworzenie",
        },
        generating_script: {
            class: "bg-blue-100 text-blue-600 dark:bg-blue-900/50 dark:text-blue-400",
            icon: Loader,
            label: "Generowanie skryptu dialogu...",
        },
        synthesizing: {
            class: "bg-purple-100 text-purple-600 dark:bg-purple-900/50 dark:text-purple-400",
            icon: Loader,
            label: "Synteza audio...",
        },
        completed: {
            class: "bg-emerald-100 text-emerald-600 dark:bg-emerald-900/50 dark:text-emerald-400",
            icon: CheckCircle2,
            label: "Gotowy do odsłuchu",
        },
        failed: {
            class: "bg-red-100 text-red-600 dark:bg-red-900/50 dark:text-red-400",
            icon: XCircle,
            label: "Błąd generowania",
        },
    };
    return info[status] || info.pending;
};

// Delete podcast
const confirmDelete = () => {
    showDeleteModal.value = true;
};

const deletePodcast = async () => {
    isDeleting.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(`/podcasts/${props.podcast.id}`, {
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
            if (podcastData.value?.id === props.podcast.id) {
                audioStore.closePodcast();
            }
            router.visit("/podcasts");
        } else {
            toast.error("Błąd usuwania podcastu");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
    } finally {
        isDeleting.value = false;
        showDeleteModal.value = false;
    }
};

// Regenerate failed podcast
const confirmRegenerate = () => {
    showRegenerateModal.value = true;
};

const regeneratePodcast = async () => {
    isRegenerating.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(
            `/podcasts/${props.podcast.id}/regenerate`,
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
            router.reload();
        } else {
            toast.error("Błąd regeneracji");
        }
    } catch (e) {
        toast.error("Błąd połączenia");
    } finally {
        isRegenerating.value = false;
        showRegenerateModal.value = false;
    }
};
</script>

<template>
    <Head :title="podcast.title" />

    <DashboardLayout>
        <div class="max-w-7xl mx-auto space-y-4">
            <!-- Back link -->
            <Link
                href="/podcasts"
                class="inline-flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors"
            >
                <ArrowLeft :size="16" />
                Wróć do podcastów
            </Link>

            <!-- Header -->
            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div
                            class="w-14 h-14 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 flex items-center justify-center flex-shrink-0"
                        >
                            <Mic :size="28" class="text-white" />
                        </div>
                        <div>
                            <h1
                                class="text-xl font-semibold text-gray-900 dark:text-white"
                            >
                                {{ podcast.title }}
                            </h1>
                            <p
                                class="text-sm text-gray-500 dark:text-gray-400 mt-1"
                            >
                                Wygenerowany z: {{ podcast.source_title }}
                            </p>

                            <!-- Status badge -->
                            <div class="mt-3">
                                <span
                                    :class="[
                                        'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-medium',
                                        getStatusInfo(podcast.status).class,
                                    ]"
                                >
                                    <component
                                        :is="getStatusInfo(podcast.status).icon"
                                        :size="14"
                                        :class="{
                                            'animate-spin':
                                                podcast.status ===
                                                    'generating_script' ||
                                                podcast.status ===
                                                    'synthesizing',
                                        }"
                                    />
                                    {{ getStatusInfo(podcast.status).label }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-2">
                        <!-- Download -->
                        <a
                            v-if="podcast.status === 'completed'"
                            :href="`/podcasts/${podcast.id}/download`"
                            class="p-2 text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/30 rounded-lg transition-colors"
                            title="Pobierz"
                        >
                            <Download :size="18" />
                        </a>

                        <!-- Regenerate (for failed) -->
                        <button
                            v-if="podcast.status === 'failed'"
                            @click="confirmRegenerate"
                            class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition-colors"
                            title="Regeneruj"
                        >
                            <RotateCcw :size="18" />
                        </button>

                        <!-- Delete button -->
                        <button
                            @click="confirmDelete"
                            class="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 rounded-lg transition-colors"
                            title="Usuń"
                        >
                            <Trash2 :size="18" />
                        </button>
                    </div>
                </div>

                <!-- Meta info -->
                <div class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div
                        class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400"
                    >
                        <Calendar :size="16" />
                        <span>{{
                            new Date(podcast.created_at).toLocaleDateString(
                                "pl-PL",
                            )
                        }}</span>
                    </div>
                    <div
                        v-if="podcast.duration"
                        class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400"
                    >
                        <Clock :size="16" />
                        <span>{{ podcast.duration }}</span>
                    </div>
                    <div
                        class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400"
                    >
                        <FileText :size="16" />
                        <span>{{ podcast.source_type }}</span>
                    </div>
                    <div
                        v-if="podcast.script || podcast.script_json"
                        class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400"
                    >
                        <User :size="16" />
                        <span
                            >{{
                                (podcast.script || podcast.script_json || [])
                                    .length
                            }}
                            segmentów</span
                        >
                    </div>
                </div>
            </div>

            <!-- Audio Player with Transcript (completed only) -->
            <PodcastPlayer
                v-if="podcast.status === 'completed' && podcast.file_path"
                :podcast="podcast"
            />

            <!-- Processing state -->
            <div
                v-else-if="
                    podcast.status === 'generating_script' ||
                    podcast.status === 'synthesizing'
                "
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-8 text-center"
            >
                <Loader
                    :size="40"
                    class="mx-auto text-emerald-500 animate-spin mb-4"
                />
                <h3
                    class="text-lg font-medium text-gray-900 dark:text-white mb-2"
                >
                    {{
                        podcast.status === "generating_script"
                            ? "Generowanie skryptu..."
                            : "Synteza audio..."
                    }}
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    To może potrwać kilka minut. Możesz opuścić tę stronę.
                </p>
            </div>

            <!-- Error state -->
            <div
                v-else-if="podcast.status === 'failed'"
                class="bg-red-50 dark:bg-red-900/20 rounded-2xl border border-red-200 dark:border-red-800 p-6"
            >
                <div class="flex items-start gap-3">
                    <XCircle :size="24" class="text-red-500 flex-shrink-0" />
                    <div class="flex-1">
                        <h3
                            class="text-lg font-medium text-red-800 dark:text-red-200 mb-1"
                        >
                            Błąd generowania
                        </h3>
                        <p class="text-sm text-red-600 dark:text-red-400 mb-4">
                            {{
                                podcast.error_message ||
                                "Wystąpił nieznany błąd podczas generowania podcastu."
                            }}
                        </p>
                        <button
                            @click="confirmRegenerate"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors"
                        >
                            <RotateCcw :size="16" />
                            Spróbuj ponownie
                        </button>
                    </div>
                </div>
            </div>
        </div>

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
    </DashboardLayout>
</template>
