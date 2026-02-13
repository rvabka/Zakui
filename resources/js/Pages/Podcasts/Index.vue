<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import PodcastCard from "@/Components/Podcasts/PodcastCard.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import AddMaterialButton from "@/Components/AddMaterialButton.vue";
import { useAudioStore } from "@/stores/audioStore.js";
import { Mic, Search, RotateCcw, Folder } from "lucide-vue-next";

const props = defineProps({
    podcasts: Object,
    stats: Object,
    filters: Object,
    folders: Array,
    currentFolder: Object,
});

const toast = useToast();
const audioStore = useAudioStore();
const searchQuery = ref(props.filters?.search || "");
const selectedStatus = ref(props.filters?.status || "all");

// Audio state for closing player if deleted podcast was playing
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

// Delete modal state
const showDeleteModal = ref(false);
const showRegenerateModal = ref(false);
const podcastToDelete = ref(null);
const podcastToRegenerate = ref(null);
const isDeleting = ref(false);
const isRegenerating = ref(false);

// Filters
const filterByStatus = (status) => {
    selectedStatus.value = status;
    router.get(
        "/podcasts",
        {
            status: status === "all" ? null : status,
            search: searchQuery.value || null,
            folder: props.filters?.folder || null,
        },
        { preserveState: true },
    );
};

let searchTimeout;
const search = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            "/podcasts",
            {
                search: searchQuery.value || null,
                status:
                    selectedStatus.value === "all"
                        ? null
                        : selectedStatus.value,
                folder: props.filters?.folder || null,
            },
            { preserveState: true },
        );
    }, 500);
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
            router.reload({ only: ["podcasts", "stats"] });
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
            router.reload({ only: ["podcasts", "stats"] });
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
    <Head title="Podcasty" />

    <DashboardLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div>
                    <h1
                        class="text-2xl font-semibold text-gray-900 dark:text-white mb-2"
                    >
                        Podcasty
                    </h1>
                    <!-- Inline stats -->
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center"
                            >
                                <Mic
                                    :size="16"
                                    class="text-emerald-600 dark:text-emerald-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ stats.total }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >wszystkich</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-green-50 dark:bg-green-900/30 flex items-center justify-center"
                            >
                                <Mic
                                    :size="16"
                                    class="text-green-600 dark:text-green-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-green-600 dark:text-green-400"
                                    >{{ stats.completed }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >gotowych</span
                                >
                            </div>
                        </div>
                        <div
                            v-if="stats.processing > 0"
                            class="flex items-center gap-2"
                        >
                            <div
                                class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center"
                            >
                                <Mic
                                    :size="16"
                                    class="text-blue-600 dark:text-blue-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-blue-600 dark:text-blue-400"
                                    >{{ stats.processing }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >w trakcie</span
                                >
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Search -->
                    <div class="relative">
                        <Search
                            :size="18"
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500"
                        />
                        <input
                            v-model="searchQuery"
                            @input="search"
                            type="text"
                            placeholder="Szukaj..."
                            class="w-56 rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-2.5 pl-10 pr-4 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-emerald-500 dark:focus:border-emerald-400 focus:outline-none transition-colors"
                        />
                    </div>
                    <AddMaterialButton class="mb-0" variant="sidebar" />
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Status Filters -->
                <button
                    @click="filterByStatus('all')"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedStatus === 'all'
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    Wszystkie
                </button>
                <button
                    @click="filterByStatus('completed')"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedStatus === 'completed'
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    Gotowe
                </button>
                <button
                    @click="filterByStatus('processing')"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedStatus === 'processing'
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    W trakcie
                </button>

                <!-- Separator -->
                <div
                    v-if="folders && folders.length > 0"
                    class="h-6 w-px bg-gray-300 dark:bg-gray-600 mx-2"
                ></div>

                <!-- Folder Filters -->
                <template v-if="folders && folders.length > 0">
                    <button
                        @click="router.get('/podcasts')"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            !currentFolder
                                ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-emerald-300 dark:hover:border-emerald-500',
                        ]"
                    >
                        <Folder :size="14" />
                        Wszystkie
                    </button>
                    <button
                        v-for="folder in folders"
                        :key="folder.id"
                        @click="router.get(`/podcasts?folder=${folder.id}`)"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            currentFolder?.id === folder.id
                                ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-emerald-300 dark:hover:border-emerald-500',
                        ]"
                    >
                        <div
                            class="w-2 h-2 rounded-full"
                            :style="{ backgroundColor: folder.color }"
                        ></div>
                        {{ folder.name }}
                        <span class="text-xs opacity-60">{{
                            folder.uploads_count
                        }}</span>
                    </button>
                </template>
            </div>

            <!-- Podcasts grid -->
            <div
                v-if="podcasts.data.length > 0"
                class="grid gap-4 grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3"
            >
                <PodcastCard
                    v-for="podcast in podcasts.data"
                    :key="podcast.id"
                    :podcast="podcast"
                    @delete="confirmDelete"
                    @regenerate="confirmRegenerate"
                />
            </div>

            <!-- Empty state -->
            <div
                v-else
                class="rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800/50 p-12"
            >
                <div class="text-center">
                    <div
                        class="mx-auto rounded-full bg-white dark:bg-gray-700 p-4 w-16 h-16 flex items-center justify-center shadow-sm mb-4"
                    >
                        <Mic
                            :size="32"
                            class="text-gray-400 dark:text-gray-500"
                        />
                    </div>
                    <h3
                        class="text-lg font-medium text-gray-900 dark:text-white mb-2"
                    >
                        Brak podcastów
                    </h3>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400 font-light mb-6"
                    >
                        Prześlij plik aby wygenerować Podcast
                    </p>
                    <AddMaterialButton />
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="podcasts.links && podcasts.links.length > 3"
                class="flex justify-center gap-2"
            >
                <Link
                    v-for="link in podcasts.links"
                    :key="link.label"
                    :href="link.url"
                    :class="[
                        'px-4 py-2 rounded-lg text-sm font-medium transition-colors',
                        link.active
                            ? 'bg-emerald-600 text-white'
                            : link.url
                              ? 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700'
                              : 'text-gray-300 dark:text-gray-600 cursor-not-allowed',
                    ]"
                    v-html="link.label"
                />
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
