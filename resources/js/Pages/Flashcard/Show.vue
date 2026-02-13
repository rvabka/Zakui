<script setup>
import { ref, computed, onMounted } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    ArrowLeft,
    Trash2,
    Calendar,
    Brain,
    Target,
    FileText,
    Play,
    ExternalLink,
} from "lucide-vue-next";

const props = defineProps({
    flashcard: Object,
});

const isFlipped = ref(false);
const showDeleteModal = ref(false);
const cameFromStudyMode = ref(false);

// Detect if user came from study mode
onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    const referrer = document.referrer;
    cameFromStudyMode.value =
        urlParams.get("from") === "study" || referrer.includes("/uploads/");
});

const goBack = () => {
    if (cameFromStudyMode.value && props.flashcard.upload_id) {
        router.visit(`/uploads/${props.flashcard.upload_id}`);
    } else {
        router.visit("/flashcards");
    }
};

const flipCard = () => (isFlipped.value = !isFlipped.value);

const deleteFlashcard = () => {
    router.delete(`/flashcards/${props.flashcard.id}`, {
        onSuccess: () => goBack(),
    });
};

const startReviewFromHere = () => {
    router.get(`/flashcards/review?start=${props.flashcard.id}`);
};

const getMasteryLevel = (rep) => {
    if (rep === 0) return { label: "Nowa", percent: 0, color: "gray" };
    if (rep < 3) return { label: "Początkujący", percent: 33, color: "blue" };
    if (rep < 5)
        return { label: "Średniozaawansowany", percent: 66, color: "yellow" };
    return { label: "Opanowana", percent: 100, color: "green" };
};

const backLabel = computed(() =>
    cameFromStudyMode.value ? "Wróć do trybu nauki" : "Wróć do listy",
);
</script>

<template>
    <Head :title="`Fiszka - ${flashcard.question}`" />

    <DashboardLayout>
        <div class="space-y-6">
            <div
                class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between"
            >
                <button
                    @click="goBack"
                    class="inline-flex items-center text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors"
                >
                    <ArrowLeft :size="18" class="mr-2" />
                    {{ backLabel }}
                </button>

                <div class="flex items-center gap-3">
                    <button
                        @click="startReviewFromHere"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors"
                    >
                        <Play :size="18" />
                        Rozpocznij naukę
                    </button>
                    <button
                        @click="showDeleteModal = true"
                        class="rounded-xl border-2 border-red-300 dark:border-red-700 p-2.5 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors"
                    >
                        <Trash2 :size="18" />
                    </button>
                </div>
            </div>

            <div class="mx-auto max-w-4xl space-y-6">
                <div class="perspective-1000 h-[400px]">
                    <div
                        :class="[
                            'preserve-3d relative h-full w-full cursor-pointer transition-all duration-700',
                            isFlipped ? 'rotate-y-180' : '',
                        ]"
                        @click="flipCard"
                    >
                        <div
                            class="backface-hidden absolute inset-0 rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-8 flex flex-col items-center justify-center"
                        >
                            <span
                                class="mb-6 inline-flex items-center rounded-xl bg-gray-100 dark:bg-gray-700 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                {{ flashcard.category }}
                            </span>
                            <h2
                                class="mb-8 text-center text-2xl font-semibold text-gray-900 dark:text-white sm:text-3xl"
                            >
                                {{ flashcard.question }}
                            </h2>
                            <div
                                class="rounded-xl bg-gray-50 dark:bg-gray-700 px-6 py-4"
                            >
                                <p
                                    class="text-center text-sm text-gray-600 dark:text-gray-400 font-light"
                                >
                                    Kliknij kartę aby zobaczyć odpowiedź
                                </p>
                            </div>
                        </div>

                        <div
                            class="backface-hidden rotate-y-180 absolute inset-0 rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-8 flex items-center justify-center"
                        >
                            <div class="text-center">
                                <p
                                    class="mb-4 text-sm font-medium text-gray-500 dark:text-gray-400"
                                >
                                    Odpowiedź
                                </p>
                                <p
                                    class="text-xl leading-relaxed text-gray-900 dark:text-white sm:text-2xl"
                                >
                                    {{ flashcard.answer }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-xl bg-gray-50 dark:bg-gray-700 p-2.5"
                            >
                                <FileText
                                    :size="20"
                                    class="text-gray-600 dark:text-gray-400"
                                />
                            </div>
                            <div>
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400 font-light"
                                >
                                    Kategoria
                                </p>
                                <p
                                    class="font-medium text-gray-900 dark:text-white"
                                >
                                    {{ flashcard.category }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                :class="[
                                    'rounded-xl p-2.5',
                                    flashcard.difficulty === 'easy'
                                        ? 'bg-green-50 dark:bg-green-900/30'
                                        : flashcard.difficulty === 'medium'
                                          ? 'bg-yellow-50 dark:bg-yellow-900/30'
                                          : 'bg-red-50 dark:bg-red-900/30',
                                ]"
                            >
                                <Target
                                    :size="20"
                                    :class="
                                        flashcard.difficulty === 'easy'
                                            ? 'text-green-600 dark:text-green-400'
                                            : flashcard.difficulty === 'medium'
                                              ? 'text-yellow-600 dark:text-yellow-400'
                                              : 'text-red-600 dark:text-red-400'
                                    "
                                />
                            </div>
                            <div>
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400 font-light"
                                >
                                    Trudność
                                </p>
                                <p
                                    class="font-medium text-gray-900 dark:text-white"
                                >
                                    {{
                                        flashcard.difficulty === "easy"
                                            ? "Łatwa"
                                            : flashcard.difficulty === "medium"
                                              ? "Średnia"
                                              : "Trudna"
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-xl bg-blue-50 dark:bg-blue-900/30 p-2.5"
                            >
                                <Brain
                                    :size="20"
                                    class="text-blue-600 dark:text-blue-400"
                                />
                            </div>
                            <div>
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400 font-light"
                                >
                                    Powtórek
                                </p>
                                <p
                                    class="font-medium text-gray-900 dark:text-white"
                                >
                                    {{ flashcard.repetitions }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div
                        class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-xl bg-indigo-50 dark:bg-indigo-900/30 p-2.5"
                            >
                                <Calendar
                                    :size="20"
                                    class="text-indigo-600 dark:text-indigo-400"
                                />
                            </div>
                            <div>
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400 font-light"
                                >
                                    Następna
                                </p>
                                <p
                                    class="text-sm font-medium text-gray-900 dark:text-white"
                                >
                                    {{
                                        flashcard.next_review_at
                                            ? new Date(
                                                  flashcard.next_review_at,
                                              ).toLocaleDateString("pl-PL")
                                            : "Nie zaplanowano"
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5"
                >
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h3
                                class="font-semibold text-gray-900 dark:text-white"
                            >
                                Poziom opanowania
                            </h3>
                            <span
                                class="text-sm font-medium text-gray-600 dark:text-gray-400"
                                >{{
                                    getMasteryLevel(flashcard.repetitions).label
                                }}</span
                            >
                        </div>
                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"
                        >
                            <div
                                :class="[
                                    'h-full transition-all',
                                    getMasteryLevel(flashcard.repetitions)
                                        .color === 'green'
                                        ? 'bg-green-500'
                                        : getMasteryLevel(flashcard.repetitions)
                                                .color === 'yellow'
                                          ? 'bg-yellow-500'
                                          : getMasteryLevel(
                                                  flashcard.repetitions,
                                              ).color === 'blue'
                                            ? 'bg-blue-500'
                                            : 'bg-gray-300',
                                ]"
                                :style="{
                                    width: `${getMasteryLevel(flashcard.repetitions).percent}%`,
                                }"
                            />
                        </div>
                        <div
                            class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 font-light"
                        >
                            <span
                                >Współczynnik łatwości:
                                {{
                                    flashcard.easiness_factor?.toFixed(2) ||
                                    "2.50"
                                }}</span
                            >
                            <span
                                >Interwał:
                                {{ flashcard.interval_days }} dni</span
                            >
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p
                                class="text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Plik źródłowy
                            </p>
                            <Link
                                :href="`/uploads/${flashcard.upload?.id}`"
                                class="mt-1 text-base font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 transition-colors flex items-center gap-1"
                            >
                                {{ flashcard.upload?.original_name }}
                                <ExternalLink :size="14" />
                            </Link>
                        </div>
                        <Link
                            :href="`/uploads/${flashcard.upload?.id}`"
                            class="px-4 py-2 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-sm font-medium transition-colors"
                        >
                            Tryb nauki
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <Transition
                enter-active-class="transition-opacity duration-200"
                leave-active-class="transition-opacity duration-200"
                enter-from-class="opacity-0"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="showDeleteModal"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    @click="showDeleteModal = false"
                >
                    <div
                        class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-8 max-w-md"
                        @click.stop
                    >
                        <h3
                            class="mb-4 text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            Usuń fiszkę
                        </h3>
                        <p
                            class="mb-6 text-sm text-gray-600 dark:text-gray-400 font-light"
                        >
                            Czy na pewno chcesz usunąć tę fiszkę? Tej operacji
                            nie można cofnąć.
                        </p>
                        <div class="flex gap-3">
                            <button
                                @click="showDeleteModal = false"
                                class="flex-1 rounded-xl border-2 border-gray-300 dark:border-gray-600 px-4 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                            >
                                Anuluj
                            </button>
                            <button
                                @click="deleteFlashcard"
                                class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 transition-colors"
                            >
                                <Trash2 :size="18" />Usuń
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </DashboardLayout>
</template>

<style scoped>
.perspective-1000 {
    perspective: 1000px;
}
.preserve-3d {
    transform-style: preserve-3d;
}
.backface-hidden {
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
}
.rotate-y-180 {
    transform: rotateY(180deg);
}
</style>
