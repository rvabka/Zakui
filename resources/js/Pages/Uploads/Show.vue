<script setup>
import { ref, computed, onMounted, onUnmounted, inject, watch } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import { useAudioStore } from "@/stores/audioStore.js";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    ArrowLeft,
    PanelLeftClose,
    PanelLeftOpen,
    FileText,
    Brain,
    Zap,
    FileIcon,
    Trash2,
    Flame,
    Loader,
    Mic,
} from "lucide-vue-next";
import SourceTab from "./Tabs/SourceTab.vue";
import SummaryTab from "./Tabs/SummaryTab.vue";
import FlashcardsTab from "./Tabs/FlashcardsTab.vue";
import QuizTab from "./Tabs/QuizTab.vue";
import PodcastTab from "./Tabs/PodcastTab.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";

const props = defineProps({
    upload: Object,
    flashcards: Array,
    flashcardsStats: Object,
    generationStatus: Object,
    isGenerating: Boolean,
    podcasts: Array,
});

const toast = useToast();
const audioStore = useAudioStore();
const dashboardLayoutRef = ref(null);
const showDeleteModal = ref(false);
const isDeleting = ref(false);

// Tab state from URL
const getInitialTab = () => {
    const params = new URLSearchParams(window.location.search);
    const tab = params.get("tab");
    return ["source", "summary", "flashcards", "quiz", "podcast"].includes(tab)
        ? tab
        : "source";
};
const activeTab = ref(getInitialTab());

// Update URL when tab changes
watch(activeTab, (newTab) => {
    const url = new URL(window.location.href);
    url.searchParams.set("tab", newTab);
    window.history.replaceState({}, "", url.toString());
});

// Stats from DB
const todayStats = ref({ focus_minutes: 0, completed_pomodoros: 0 });

const loadStats = async () => {
    try {
        const res = await fetch(`/study-sessions/${props.upload.id}`);
        const data = await res.json();
        todayStats.value = data.today;
    } catch (e) {}
};

const sidebarCollapsed = ref(false);
const toggleZenMode = () => {
    if (dashboardLayoutRef.value) {
        dashboardLayoutRef.value.toggleDesktopSidebar();
        sidebarCollapsed.value = !sidebarCollapsed.value;
    }
};

const tabs = [
    { id: "source", label: "Źródło", icon: FileIcon },
    { id: "summary", label: "Notatka", icon: FileText },
    { id: "flashcards", label: "Fiszki", icon: Brain },
    { id: "quiz", label: "Quiz", icon: Zap },
    { id: "podcast", label: "Podcast", icon: Mic },
];

const deleteUpload = () => {
    isDeleting.value = true;

    // Close audio player if currently playing podcast from this upload
    const currentPodcast = audioStore.getPodcastData();
    if (currentPodcast?.sourceId === props.upload.id) {
        audioStore.closePodcast();
    }

    router.delete(`/uploads/${props.upload.id}`, {
        onSuccess: () => toast.success("✅ Materiał usunięty"),
        onError: () => {
            isDeleting.value = false;
            showDeleteModal.value = false;
            toast.error("❌ Błąd");
        },
    });
};

// Polling for generation status
let generationPollInterval = null;

// Check if anything is processing (either by isGenerating flag or individual processing states)
const isAnythingProcessing = computed(() => {
    if (props.isGenerating) return true;

    const gs = props.generationStatus;
    if (!gs) return false;

    // Check processing flags
    if (gs.summary?.processing) return true;
    if (gs.flashcards?.processing) return true;
    if (gs.quiz?.processing) return true;
    if (gs.podcast?.processing) return true;

    // Check requested but not ready (fallback)
    if (gs.summary?.requested && !gs.summary?.ready) return true;
    if (gs.flashcards?.requested && !gs.flashcards?.ready) return true;
    if (gs.quiz?.requested && !gs.quiz?.ready) return true;
    if (gs.podcast?.requested && !gs.podcast?.ready) return true;

    return false;
});

const startPolling = () => {
    if (generationPollInterval) return; // Already polling

    generationPollInterval = setInterval(() => {
        router.reload({
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => {
                // Stop polling if nothing is generating anymore
                const stillGenerating =
                    page.props.isGenerating ||
                    page.props.generationStatus?.summary?.processing ||
                    page.props.generationStatus?.flashcards?.processing ||
                    page.props.generationStatus?.quiz?.processing ||
                    page.props.generationStatus?.podcast?.processing;

                if (!stillGenerating && generationPollInterval) {
                    clearInterval(generationPollInterval);
                    generationPollInterval = null;
                    toast.success("🎉 Wszystkie materiały gotowe!");
                }
            },
        });
    }, 4000);
};

const stopPolling = () => {
    if (generationPollInterval) {
        clearInterval(generationPollInterval);
        generationPollInterval = null;
    }
};

// Watch isGenerating and processing states to start/stop polling dynamically
watch(
    [() => props.isGenerating, isAnythingProcessing],
    ([newIsGenerating, newIsProcessing]) => {
        if (newIsGenerating || newIsProcessing) {
            startPolling();
        } else {
            stopPolling();
        }
    },
    { immediate: true },
);

onMounted(() => {
    loadStats();

    // Poll if still generating (handled by watch with immediate: true)
});

onUnmounted(() => {
    stopPolling();
});

// Compute what's pending
const pendingItems = computed(() => {
    const items = [];
    if (
        props.generationStatus?.summary?.requested &&
        !props.generationStatus?.summary?.ready
    ) {
        items.push({ key: "summary", label: "Streszczenie", icon: FileText });
    }
    if (
        props.generationStatus?.flashcards?.requested &&
        !props.generationStatus?.flashcards?.ready
    ) {
        items.push({ key: "flashcards", label: "Fiszki", icon: Brain });
    }
    if (
        props.generationStatus?.quiz?.requested &&
        !props.generationStatus?.quiz?.ready
    ) {
        items.push({ key: "quiz", label: "Quiz", icon: Zap });
    }
    if (
        props.generationStatus?.podcast?.requested &&
        !props.generationStatus?.podcast?.ready
    ) {
        items.push({ key: "podcast", label: "Podcast", icon: Mic });
    }
    return items;
});
</script>

<template>
    <Head :title="upload.ai_title || upload.filename" />

    <DashboardLayout ref="dashboardLayoutRef">
        <!-- Top Bar (simplified - no timer popup) -->
        <div
            class="flex items-center justify-between mb-3 sm:mb-4 sticky top-0 bg-gray-50/80 dark:bg-gray-900/80 backdrop-blur-sm z-10 py-2 -mx-3 px-3 sm:-mx-4 sm:px-4 md:-mx-8 md:px-8 border-b border-gray-200 dark:border-gray-700"
        >
            <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                <Link
                    href="/uploads"
                    class="p-1.5 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0"
                >
                    <ArrowLeft :size="18" />
                </Link>
                <h1
                    class="text-sm sm:text-base font-bold text-gray-900 dark:text-gray-100 leading-tight truncate"
                >
                    {{ upload.ai_title || upload.filename }}
                </h1>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                <!-- Stats Badge -->
                <div
                    v-if="todayStats.completed_pomodoros > 0"
                    class="hidden sm:flex items-center gap-2 px-3 py-1 bg-gray-100 dark:bg-gray-700 rounded-lg"
                >
                    <Flame
                        :size="14"
                        class="text-gray-600 dark:text-gray-400"
                    />
                    <span
                        class="text-xs font-medium text-gray-700 dark:text-gray-300"
                        >{{ todayStats.completed_pomodoros }} sesji dziś</span
                    >
                </div>

                <!-- Zen Mode -->
                <button
                    @click="toggleZenMode"
                    class="hidden lg:flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-medium transition-colors"
                    :class="{
                        'bg-indigo-50 dark:bg-indigo-900/30 border-indigo-200 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400':
                            sidebarCollapsed,
                    }"
                >
                    <component
                        :is="sidebarCollapsed ? PanelLeftOpen : PanelLeftClose"
                        :size="16"
                    />
                    {{ sidebarCollapsed ? "Menu" : "Zen" }}
                </button>

                <div class="h-4 w-px bg-gray-200 dark:bg-gray-600"></div>
                <button
                    @click="showDeleteModal = true"
                    class="p-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/30 text-gray-400 dark:text-gray-500 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                >
                    <Trash2 :size="18" />
                </button>
            </div>
        </div>

        <!-- Generation Progress Banner -->
        <div
            v-if="pendingItems.length > 0"
            class="mb-3 sm:mb-4 rounded-lg sm:rounded-xl bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700 p-3 sm:p-4"
        >
            <div class="flex items-start sm:items-center gap-2 sm:gap-3">
                <Loader
                    :size="16"
                    class="animate-spin text-indigo-600 dark:text-indigo-400 flex-shrink-0 mt-0.5 sm:mt-0"
                />
                <div class="flex-1 min-w-0">
                    <p
                        class="text-xs sm:text-sm font-medium text-indigo-900 dark:text-indigo-100"
                    >
                        Generowanie...
                    </p>
                    <div
                        class="flex flex-wrap items-center gap-1.5 sm:gap-2 mt-1"
                    >
                        <div
                            v-for="item in pendingItems"
                            :key="item.key"
                            class="flex items-center gap-1 sm:gap-1.5 px-1.5 sm:px-2 py-0.5 bg-white dark:bg-gray-800 rounded-full text-[10px] sm:text-xs font-medium text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-600"
                        >
                            <component
                                :is="item.icon"
                                :size="10"
                                class="sm:w-3 sm:h-3"
                            />
                            {{ item.label }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div
            class="mb-3 sm:mb-4 border-b border-gray-200 dark:border-gray-700 -mx-3 px-3 sm:-mx-4 sm:px-4 md:mx-0 md:px-0"
        >
            <div
                class="flex items-center gap-1 sm:gap-4 overflow-x-auto no-scrollbar pb-px"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    @click="activeTab = tab.id"
                    class="flex items-center gap-1.5 sm:gap-2 px-2 sm:px-1 pb-2.5 sm:pb-3 text-xs sm:text-sm font-medium border-b-2 transition-colors whitespace-nowrap flex-shrink-0"
                    :class="
                        activeTab === tab.id
                            ? 'border-indigo-600 dark:border-indigo-400 text-indigo-600 dark:text-indigo-400'
                            : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600'
                    "
                >
                    <component
                        :is="tab.icon"
                        :size="16"
                        class="sm:w-[18px] sm:h-[18px]"
                    />
                    <span class="hidden xs:inline sm:inline">{{
                        tab.label
                    }}</span>
                </button>
            </div>
        </div>

        <!-- Content -->
        <div
            class="h-[calc(100vh-160px)] sm:h-[calc(100vh-140px)] min-h-[400px] sm:min-h-[500px] overflow-hidden"
        >
            <Transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="opacity-0 translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition ease-in duration-150"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 translate-y-2"
                mode="out-in"
            >
                <component
                    :is="
                        activeTab === 'source'
                            ? SourceTab
                            : activeTab === 'summary'
                              ? SummaryTab
                              : activeTab === 'flashcards'
                                ? FlashcardsTab
                                : activeTab === 'quiz'
                                  ? QuizTab
                                  : PodcastTab
                    "
                    :upload="upload"
                    :summary="upload.summaries?.[0]"
                    :flashcards="flashcards"
                    :flashcards-stats="flashcardsStats"
                    :quizzes="upload.quizzes"
                    :podcasts="podcasts"
                    :generation-status="generationStatus"
                    class="h-full"
                />
            </Transition>
        </div>

        <DeleteConfirmModal
            :show="showDeleteModal"
            title="Usuń materiał"
            message="Czy na pewno chcesz usunąć ten materiał?"
            @close="showDeleteModal = false"
            @confirm="deleteUpload"
        />
    </DashboardLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
