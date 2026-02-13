<script setup>
import { ref, computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import DeleteConfirmModal from "@/Components/DeleteConfirmModal.vue";
import AddMaterialButton from "@/Components/AddMaterialButton.vue";
import {
    Zap,
    Clock,
    Trophy,
    Target,
    Play,
    Eye,
    RotateCcw,
    Plus,
    FileText,
    Folder,
    Search,
    Trash2,
} from "lucide-vue-next";

const props = defineProps({
    quizzes: Object,
    stats: Object,
    filters: Object,
    folders: Array,
    currentFolder: Object,
});

const toast = useToast();
const showDeleteModal = ref(false);
const deleteTarget = ref(null);
const isDeleting = ref(false);
const searchQuery = ref(props.filters?.search || "");
const selectedStatus = ref(props.filters?.status || "all");

const getStatusBadge = (status) => {
    switch (status) {
        case "draft":
            return {
                label: "Nowy",
                class: "bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400",
            };
        case "in_progress":
            return {
                label: "W trakcie",
                class: "bg-yellow-50 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400",
            };
        case "completed":
            return {
                label: "Ukończony",
                class: "bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400",
            };
        default:
            return {
                label: status,
                class: "bg-gray-50 dark:bg-gray-700 text-gray-700 dark:text-gray-300",
            };
    }
};

// Filter functions
const filterByStatus = (status) => {
    selectedStatus.value = status;
    router.get(
        "/quizzes",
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
            "/quizzes",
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

const startQuiz = (quiz) => {
    if (quiz.status === "draft") {
        router.post(`/quizzes/${quiz.id}/start`);
    } else if (quiz.status === "completed") {
        router.visit(`/quizzes/${quiz.id}/results`);
    } else {
        router.visit(`/quizzes/${quiz.id}/take`);
    }
};

const resetQuiz = (id) => {
    router.post(
        `/quizzes/${id}/reset`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success("Quiz zresetowany"),
            onError: () => toast.error("Błąd resetowania"),
        },
    );
};

const openDeleteModal = (id) => {
    deleteTarget.value = id;
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    isDeleting.value = true;
    router.delete(`/quizzes/${deleteTarget.value}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success("Quiz usunięty");
            showDeleteModal.value = false;
            isDeleting.value = false;
        },
        onError: () => {
            toast.error("Błąd usuwania");
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="Quizy" />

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
                        Quizy
                    </h1>
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-900/30 flex items-center justify-center"
                            >
                                <Zap
                                    :size="16"
                                    class="text-orange-600 dark:text-orange-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white"
                                    >{{ stats?.total || 0 }}</span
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
                                <Trophy
                                    :size="16"
                                    class="text-green-600 dark:text-green-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-green-600 dark:text-green-400"
                                    >{{ stats?.completed || 0 }}</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >ukończonych</span
                                >
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center"
                            >
                                <Trophy
                                    :size="16"
                                    class="text-indigo-600 dark:text-indigo-400"
                                />
                            </div>
                            <div>
                                <span
                                    class="font-semibold text-indigo-600 dark:text-indigo-400"
                                    >{{ stats?.average_score || 0 }}%</span
                                >
                                <span
                                    class="text-gray-500 dark:text-gray-400 ml-1"
                                    >średni wynik</span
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
                            class="w-56 rounded-xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-2.5 pl-10 pr-4 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-orange-500 dark:focus:border-orange-400 focus:outline-none transition-colors"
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
                    @click="filterByStatus('draft')"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedStatus === 'draft'
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    Nowe
                </button>
                <button
                    @click="filterByStatus('in_progress')"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors',
                        selectedStatus === 'in_progress'
                            ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700',
                    ]"
                >
                    W trakcie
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
                    Ukończone
                </button>

                <!-- Separator -->
                <div
                    v-if="folders && folders.length > 0"
                    class="h-6 w-px bg-gray-300 dark:bg-gray-600 mx-2"
                ></div>

                <!-- Folder Filters -->
                <template v-if="folders && folders.length > 0">
                    <button
                        @click="router.get('/quizzes')"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            !currentFolder
                                ? 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-orange-300 dark:hover:border-orange-500',
                        ]"
                    >
                        <Folder :size="14" />
                        Wszystkie
                    </button>
                    <button
                        v-for="folder in folders"
                        :key="folder.id"
                        @click="router.get(`/quizzes?folder=${folder.id}`)"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                            currentFolder?.id === folder.id
                                ? 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400'
                                : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-orange-300 dark:hover:border-orange-500',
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

            <!-- Quiz Grid -->
            <div
                v-if="quizzes?.data?.length > 0"
                class="grid gap-4 grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3"
            >
                <div
                    v-for="quiz in quizzes.data"
                    :key="quiz.id"
                    class="flex flex-col group relative bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 hover:border-orange-400 dark:hover:border-orange-500 transition-all p-4"
                >
                    <div class="flex items-center justify-between mb-3">
                        <span
                            :class="[
                                'text-xs font-medium px-2 py-1 rounded-lg',
                                getStatusBadge(quiz.status).class,
                            ]"
                        >
                            {{ getStatusBadge(quiz.status).label }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400"
                            >{{ quiz.questions?.length || 0 }} pytań</span
                        >
                    </div>
                    <h3
                        class="text-sm font-medium text-gray-900 dark:text-white line-clamp-2 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors mb-2"
                    >
                        {{ quiz.title }}
                    </h3>
                    <p
                        v-if="quiz.upload"
                        class="text-xs text-gray-500 dark:text-gray-400 truncate mb-3"
                    >
                        {{ quiz.upload.ai_title || quiz.upload.original_name }}
                    </p>

                    <!-- Score -->
                    <div v-if="quiz.status === 'completed'" class="mb-3">
                        <div
                            class="flex items-center justify-between text-xs text-gray-600 dark:text-gray-400 mb-1"
                        >
                            <span>Wynik</span>
                            <span class="font-semibold"
                                >{{ quiz.score }}/{{ quiz.max_score }}</span
                            >
                        </div>
                        <div
                            class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden"
                        >
                            <div
                                :class="[
                                    'h-full transition-all',
                                    quiz.percentage >= 70
                                        ? 'bg-green-500'
                                        : quiz.percentage >= 50
                                          ? 'bg-yellow-500'
                                          : 'bg-red-500',
                                ]"
                                :style="{ width: quiz.percentage + '%' }"
                            />
                        </div>
                        <p
                            :class="[
                                'mt-1 text-center font-semibold',
                                quiz.percentage >= 70
                                    ? 'text-green-600 dark:text-green-400'
                                    : quiz.percentage >= 50
                                      ? 'text-yellow-600 dark:text-yellow-400'
                                      : 'text-red-600 dark:text-red-400',
                            ]"
                        >
                            {{ Math.round(quiz.percentage) }}%
                        </p>
                    </div>

                    <!-- Actions -->
                    <div
                        class="flex items-center gap-2 pt-3 border-t border-gray-100 dark:border-gray-700 mt-auto"
                    >
                        <button
                            v-if="
                                quiz.status === 'draft' ||
                                quiz.status === 'in_progress'
                            "
                            @click="startQuiz(quiz)"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-orange-500 px-3 py-2 text-sm font-medium text-white hover:bg-orange-600 transition-colors"
                        >
                            <Play :size="14" />
                            {{
                                quiz.status === "in_progress"
                                    ? "Kontynuuj"
                                    : "Rozwiąż"
                            }}
                        </button>
                        <button
                            v-else-if="quiz.status === 'completed'"
                            @click="startQuiz(quiz)"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-orange-500 px-3 py-2 text-sm font-medium text-white hover:bg-orange-600 transition-colors"
                        >
                            <Eye :size="14" />
                            Wyniki
                        </button>
                        <button
                            v-if="quiz.status === 'completed'"
                            @click="resetQuiz(quiz.id)"
                            class="p-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                            title="Spróbuj ponownie"
                        >
                            <RotateCcw :size="14" />
                        </button>
                        <button
                            @click.prevent="openDeleteModal(quiz.id)"
                            class="p-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-400 hover:text-red-500 hover:bg-red-50 hover:border-red-200 dark:hover:bg-red-900/30 dark:hover:text-red-400 dark:hover:border-red-800 transition-colors"
                            title="Usuń quiz"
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
                        <Zap
                            :size="32"
                            class="text-gray-400 dark:text-gray-500"
                        />
                    </div>
                    <h3
                        class="text-lg font-medium text-gray-900 dark:text-white mb-2"
                    >
                        Brak quizów
                    </h3>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400 font-light mb-6"
                    >
                        Prześlij plik aby wygenerować Quiz
                    </p>
                    <AddMaterialButton />
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="quizzes?.links?.length > 3"
                class="flex justify-center gap-2"
            >
                <Link
                    v-for="link in quizzes.links"
                    :key="link.label"
                    :href="link.url"
                    :class="[
                        'px-4 py-2 rounded-lg text-sm font-medium transition-colors',
                        link.active
                            ? 'bg-orange-600 text-white'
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
            title="Usuń quiz"
            message="Czy na pewno chcesz usunąć ten quiz?"
            :is-deleting="isDeleting"
            @close="showDeleteModal = false"
            @confirm="confirmDelete"
        />
    </DashboardLayout>
</template>
