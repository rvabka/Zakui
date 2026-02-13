<script setup>
import { ref, computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";
import AddMaterialButton from "@/Components/AddMaterialButton.vue";
import {
    FileText,
    Clock,
    Search,
    Zap,
    FileType,
    BookMarked,
    ArrowUpRight,
    Plus,
    Folder,
    Trash2,
    Eye,
} from "lucide-vue-next";

const props = defineProps({
    summaries: Object,
    filters: Object,
    folders: Array,
    currentFolder: Object,
});

const toast = useToast();
const showDeleteModal = ref(false);
const deleteTarget = ref(null);
const isDeleting = ref(false);

const searchQuery = ref("");
const selectedType = ref("all");

const summaryTypes = {
    all: { label: "Wszystkie", icon: FileText },
    short: { label: "Krótkie", icon: Zap },
    medium: { label: "Średnie", icon: FileType },
    detailed: { label: "Szczegółowe", icon: BookMarked },
};

const filteredSummaries = computed(() => {
    let results = [...props.summaries.data].filter((s) => s.upload !== null);

    if (selectedType.value !== "all") {
        results = results.filter((s) => s.type === selectedType.value);
    }

    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        results = results.filter(
            (s) =>
                s.upload?.filename?.toLowerCase().includes(query) ||
                s.content.toLowerCase().includes(query),
        );
    }

    return results.sort(
        (a, b) => new Date(b.created_at) - new Date(a.created_at),
    );
});

const getTypeStats = (type) =>
    props.summaries.data.filter((s) => s.type === type).length;

const formatDate = (date) => {
    const d = new Date(date);
    const now = new Date();
    const diffDays = Math.floor((now - d) / (1000 * 60 * 60 * 24));
    if (diffDays === 0) return "Dzisiaj";
    if (diffDays === 1) return "Wczoraj";
    if (diffDays < 7) return `${diffDays} dni temu`;
    return d.toLocaleDateString("pl-PL", { day: "numeric", month: "short" });
};

const getReadingTime = (content) =>
    Math.ceil((content?.split(/\s+/).length || 0) / 200);

const openDeleteModal = (id) => {
    deleteTarget.value = id;
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    router.delete(`/summaries/${deleteTarget.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success("✅ Streszczenie zostało usunięte");
            showDeleteModal.value = false;
            isDeleting.value = false;
        },
        onError: () => {
            toast.error("❌ Błąd podczas usuwania");
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="Streszczenia" />

    <DashboardLayout>
        <div class="space-y-6">
            <!-- Header z inline stats -->
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div>
                    <h1
                        class="text-2xl font-semibold text-gray-900 dark:text-white mb-2"
                    >
                        Streszczenia
                    </h1>
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center"
                            >
                                <FileText
                                    :size="16"
                                    class="text-blue-600 dark:text-blue-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ summaries.total }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >wszystkich</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center"
                            >
                                <Zap
                                    :size="16"
                                    class="text-indigo-600 dark:text-indigo-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ getTypeStats("short") }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >krótkich</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-900/30 flex items-center justify-center"
                            >
                                <BookMarked
                                    :size="16"
                                    class="text-purple-600 dark:text-purple-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ getTypeStats("detailed") }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >szczegółowych</span
                                >
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="relative">
                        <Search
                            :size="18"
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500"
                        />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Szukaj..."
                            class="w-56 rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-2.5 pl-10 pr-4 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-blue-500 dark:focus:border-blue-400 focus:outline-none transition-colors"
                        />
                    </div>
                    <AddMaterialButton class="mb-0" variant="sidebar" />
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="(type, key) in summaryTypes"
                    :key="key"
                    @click="selectedType = key"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedType === key
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    {{ type.label }}
                </button>

                <!-- Separator -->
                <div
                    v-if="folders && folders.length > 0"
                    class="h-6 w-px bg-gray-300 dark:bg-gray-600 mx-2"
                ></div>

                <!-- Folder Filters -->
                <template v-if="folders && folders.length > 0">
                    <button
                        @click="router.get('/summaries')"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            !currentFolder
                                ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-blue-300 dark:hover:border-blue-500',
                        ]"
                    >
                        <Folder :size="14" />
                        Wszystkie
                    </button>
                    <button
                        v-for="folder in folders"
                        :key="folder.id"
                        @click="router.get(`/summaries?folder=${folder.id}`)"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            currentFolder?.id === folder.id
                                ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-blue-300 dark:hover:border-blue-500',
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

            <!-- Grid -->
            <div
                v-if="filteredSummaries.length > 0"
                class="grid gap-4 grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3"
            >
                <div
                    v-for="summary in filteredSummaries"
                    :key="summary.id"
                    class="group relative bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 hover:border-blue-400 dark:hover:border-blue-500 transition-all p-4"
                >
                    <Link :href="`/summaries/${summary.id}`" class="block">
                        <div class="flex items-start gap-3 mb-3">
                            <div
                                :class="[
                                    'rounded-full w-10 h-10 flex items-center justify-center',
                                    summary.type === 'short'
                                        ? 'bg-blue-50 dark:bg-blue-900/30'
                                        : summary.type === 'medium'
                                          ? 'bg-indigo-50 dark:bg-indigo-900/30'
                                          : 'bg-purple-50 dark:bg-purple-900/30',
                                ]"
                            >
                                <component
                                    :is="
                                        summaryTypes[summary.type]?.icon ||
                                        FileText
                                    "
                                    :size="18"
                                    :class="
                                        summary.type === 'short'
                                            ? 'text-blue-600 dark:text-blue-400'
                                            : summary.type === 'medium'
                                              ? 'text-indigo-600 dark:text-indigo-400'
                                              : 'text-purple-600 dark:text-purple-400'
                                    "
                                />
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3
                                    class="text-sm font-medium text-gray-900 dark:text-white line-clamp-2 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors leading-snug"
                                >
                                    {{
                                        summary.upload?.ai_title ||
                                        summary.upload?.original_name ||
                                        "Usunięty plik"
                                    }}
                                </h3>
                                <span
                                    :class="[
                                        'text-xs font-medium mt-1 inline-block',
                                        summary.type === 'short'
                                            ? 'text-blue-600 dark:text-blue-400'
                                            : summary.type === 'medium'
                                              ? 'text-indigo-600 dark:text-indigo-400'
                                              : 'text-purple-600 dark:text-purple-400',
                                    ]"
                                >
                                    {{ summaryTypes[summary.type]?.label }}
                                </span>
                            </div>
                        </div>

                        <p
                            class="text-xs text-gray-500 dark:text-gray-400 font-light line-clamp-2 mb-3"
                        >
                            {{ summary.content.substring(0, 100) }}...
                        </p>

                        <div
                            class="flex items-center justify-between text-xs text-gray-400 dark:text-gray-500 mb-3"
                        >
                            <span>{{ formatDate(summary.created_at) }}</span>
                            <span class="flex items-center gap-1">
                                <Clock :size="12" />
                                ~{{ getReadingTime(summary.content) }} min
                            </span>
                        </div>
                    </Link>

                    <!-- Actions -->
                    <div
                        class="flex items-center gap-2 pt-3 border-t border-gray-100 dark:border-gray-700"
                    >
                        <Link
                            :href="`/summaries/${summary.id}`"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-500 px-3 py-2 text-sm font-medium text-white dark:text-white hover:bg-blue-600 transition-colors"
                        >
                            <Eye :size="14" />
                            Otwórz
                        </Link>
                        <button
                            @click.prevent="openDeleteModal(summary.id)"
                            class="p-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-400 hover:text-red-500 hover:bg-red-50 hover:border-red-200 dark:hover:bg-red-900/30 dark:hover:text-red-400 dark:hover:border-red-800 transition-colors"
                            title="Usuń streszczenie"
                        >
                            <Trash2 :size="14" />
                        </button>
                    </div>
                </div>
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
                        <FileText
                            :size="32"
                            class="text-gray-400 dark:text-gray-500"
                        />
                    </div>
                    <h3
                        class="text-lg font-medium text-gray-900 dark:text-white mb-2"
                    >
                        Brak streszczeń
                    </h3>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400 font-light mb-6"
                    >
                        Prześlij plik aby wygenerować Streszczenie
                    </p>
                    <AddMaterialButton />
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="summaries.links && summaries.links.length > 3"
                class="flex justify-center gap-2"
            >
                <Link
                    v-for="link in summaries.links"
                    :key="link.label"
                    :href="link.url"
                    :class="[
                        'px-4 py-2 rounded-lg text-sm font-medium transition-colors',
                        link.active
                            ? 'bg-indigo-600 text-white'
                            : link.url
                              ? 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'
                              : 'text-gray-300 dark:text-gray-600 cursor-not-allowed',
                    ]"
                    v-html="link.label"
                />
            </div>
        </div>

        <!-- Delete Modal -->
        <DeleteConfirmModal
            :show="showDeleteModal"
            title="Usuń streszczenie"
            message="Czy na pewno chcesz usunąć to streszczenie? Tej akcji nie można cofnąć."
            :is-deleting="isDeleting"
            @close="showDeleteModal = false"
            @confirm="confirmDelete"
        />
    </DashboardLayout>
</template>
