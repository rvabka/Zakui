<script setup>
import { computed } from "vue";
import { Head, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import FlashcardReviewGame from "@/Components/FlashcardReviewGame.vue";
import { Trophy, BookOpen, ArrowLeft, Plus } from "lucide-vue-next";

const props = defineProps({
    flashcards: Array,
    stats: Object,
    filters: Object,
    sessionInfo: {
        type: Object,
        default: () => ({
            completed: false,
            noFlashcards: false,
            hasDueCards: false,
            hasNewCards: false,
            totalInFilter: 0,
            sessionSize: 0,
        }),
    },
});

const goBack = () => {
    router.visit(route("flashcards.index"));
};

// Sprawdź czy sesja jest "ukończona" (brak fiszek do nauki)
const isSessionCompleted = computed(
    () => props.sessionInfo?.completed || false,
);
const hasNoFlashcards = computed(
    () => props.sessionInfo?.noFlashcards || false,
);
</script>

<template>
    <Head title="Tryb nauki" />

    <DashboardLayout>
        <div class="min-h-screen pb-20">
            <!-- Stan: Wszystko zrobione na dziś! -->
            <div v-if="isSessionCompleted" class="max-w-2xl mx-auto px-4 py-12">
                <div
                    class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-8 text-center space-y-6"
                >
                    <div
                        class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-green-50 dark:bg-green-900/30"
                    >
                        <Trophy
                            class="w-10 h-10 text-green-600 dark:text-green-400"
                        />
                    </div>

                    <div>
                        <h2
                            class="mb-2 text-2xl sm:text-3xl font-semibold text-gray-900 dark:text-white"
                        >
                            Wszystko na dziś zrobione!
                        </h2>
                        <p class="text-gray-600 dark:text-gray-400">
                            Świetna robota! Nie masz żadnych fiszek do powtórki.
                            Wróć jutro, aby kontynuować naukę.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 justify-center">
                        <button
                            @click="goBack"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border-2 border-gray-300 dark:border-gray-600 px-6 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                        >
                            <ArrowLeft :size="18" />
                            Wróć do listy
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stan: Brak fiszek w ogóle -->
            <div
                v-else-if="hasNoFlashcards"
                class="max-w-2xl mx-auto px-4 py-12"
            >
                <div
                    class="rounded-2xl border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800/50 p-8 text-center space-y-6"
                >
                    <div
                        class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700"
                    >
                        <BookOpen
                            class="w-10 h-10 text-gray-400 dark:text-gray-500"
                        />
                    </div>

                    <div>
                        <h2
                            class="mb-2 text-xl sm:text-2xl font-semibold text-gray-900 dark:text-white"
                        >
                            Brak fiszek do nauki
                        </h2>
                        <p class="text-gray-600 dark:text-gray-400">
                            Prześlij materiały, aby wygenerować fiszki i
                            rozpocząć naukę.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 justify-center">
                        <button
                            @click="goBack"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border-2 border-gray-300 dark:border-gray-600 px-6 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                        >
                            <ArrowLeft :size="18" />
                            Wróć do listy
                        </button>
                    </div>
                </div>
            </div>

            <!-- Normalny tryb nauki -->
            <FlashcardReviewGame
                v-else
                :flashcards="flashcards"
                :onExit="goBack"
            />
        </div>
    </DashboardLayout>
</template>
