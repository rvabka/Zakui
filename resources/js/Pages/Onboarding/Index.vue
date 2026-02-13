<script setup>
import { ref, computed } from "vue";
import { Head, useForm, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    Clock,
    Compass,
    Briefcase,
    Palette,
    Timer,
    Zap,
    Calendar,
    Moon,
    BookOpen,
    Smile,
    Book,
    AlertCircle,
    Star,
    CheckSquare,
    Flame,
    FileText,
    Layers,
    List,
    ChevronRight,
    ChevronLeft,
    Sparkles,
    Check,
    ArrowRight,
} from "lucide-vue-next";

const props = defineProps({
    questions: {
        type: Array,
        required: true,
    },
    currentPreferences: {
        type: Object,
        default: () => ({}),
    },
});

const iconMap = {
    clock: Clock,
    compass: Compass,
    briefcase: Briefcase,
    palette: Palette,
    hourglass: Timer,
    zap: Zap,
    calendar: Calendar,
    moon: Moon,
    "book-open": BookOpen,
    smile: Smile,
    book: Book,
    "alert-circle": AlertCircle,
    star: Star,
    "check-square": CheckSquare,
    fire: Flame,
    "file-text": FileText,
    layers: Layers,
    list: List,
};

const currentStep = ref(0);
const isAnimating = ref(false);
const showSuccess = ref(false);

const form = useForm({
    goal: props.currentPreferences?.goal || "",
    time: props.currentPreferences?.time || "",
    tone: props.currentPreferences?.tone || "",
    attitude: props.currentPreferences?.attitude || "",
    format: props.currentPreferences?.format || "",
});

const currentQuestion = computed(() => props.questions[currentStep.value]);
const progress = computed(
    () => ((currentStep.value + 1) / props.questions.length) * 100
);
const isLastStep = computed(
    () => currentStep.value === props.questions.length - 1
);
const canGoBack = computed(() => currentStep.value > 0);

const selectOption = (value) => {
    if (isAnimating.value) return;

    const questionId = currentQuestion.value.id;
    form[questionId] = value;

    // Auto-advance after short delay
    isAnimating.value = true;
    setTimeout(() => {
        if (!isLastStep.value) {
            currentStep.value++;
        } else {
            submitForm();
        }
        isAnimating.value = false;
    }, 400);
};

const goBack = () => {
    if (canGoBack.value && !isAnimating.value) {
        currentStep.value--;
    }
};

const submitForm = () => {
    showSuccess.value = true;

    setTimeout(() => {
        form.post(route("onboarding.store"), {
            onSuccess: () => {
                // Will redirect to dashboard
            },
        });
    }, 2000);
};

const skipOnboarding = () => {
    router.post(route("onboarding.skip"));
};

const getIcon = (iconName) => {
    return iconMap[iconName] || Star;
};

const isSelected = (value) => {
    const questionId = currentQuestion.value?.id;
    return form[questionId] === value;
};
</script>

<template>
    <Head title="Personalizacja" />

    <DashboardLayout>
        <!-- Success Animation Overlay -->
        <Transition
            enter-active-class="transition-all duration-500 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-300 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showSuccess"
                class="fixed inset-0 z-50 flex items-center justify-center bg-indigo-600"
            >
                <div class="text-center text-white">
                    <div
                        class="w-20 h-20 mx-auto mb-6 rounded-full bg-white/20 flex items-center justify-center animate-bounce"
                    >
                        <Sparkles :size="40" class="text-white" />
                    </div>
                    <h1 class="text-3xl font-bold mb-2">Profil gotowy! 🎉</h1>
                    <p class="text-lg text-white/80 mb-6">
                        Zaczynamy naukę...
                    </p>
                    <div class="flex justify-center gap-2">
                        <div
                            class="w-2 h-2 rounded-full bg-white/50 animate-pulse"
                        ></div>
                        <div
                            class="w-2 h-2 rounded-full bg-white/50 animate-pulse delay-100"
                        ></div>
                        <div
                            class="w-2 h-2 rounded-full bg-white/50 animate-pulse delay-200"
                        ></div>
                    </div>
                </div>
            </div>
        </Transition>

        <div class="max-w-3xl mx-auto">
            <!-- Header -->
            <div class="mb-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h1
                            class="text-2xl font-semibold text-gray-900 dark:text-white"
                        >
                            Personalizacja
                        </h1>
                        <p class="text-gray-500 dark:text-gray-400 mt-1">
                            Dostosuj aplikację do swoich potrzeb
                        </p>
                    </div>
                    <button
                        @click="skipOnboarding"
                        class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 transition-colors"
                    >
                        Pomiń ten krok
                    </button>
                </div>

                <!-- Progress Bar -->
                <div class="flex items-center gap-4">
                    <div
                        class="flex-1 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden"
                    >
                        <div
                            class="h-full bg-indigo-600 rounded-full transition-all duration-500 ease-out"
                            :style="{ width: `${progress}%` }"
                        ></div>
                    </div>
                    <span
                        class="text-sm font-medium text-gray-600 dark:text-gray-400 whitespace-nowrap"
                    >
                        {{ currentStep + 1 }} / {{ questions.length }}
                    </span>
                </div>
            </div>

            <!-- Question Card -->
            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border-2 border-gray-200 dark:border-gray-700 p-6 md:p-8"
            >
                <Transition
                    mode="out-in"
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 translate-x-4"
                    enter-to-class="opacity-100 translate-x-0"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 translate-x-0"
                    leave-to-class="opacity-0 -translate-x-4"
                >
                    <div :key="currentStep">
                        <!-- Question Header -->
                        <div class="mb-6">
                            <h2
                                class="text-xl font-semibold text-gray-900 dark:text-white mb-1"
                            >
                                {{ currentQuestion?.title }}
                            </h2>
                            <p class="text-gray-500 dark:text-gray-400">
                                {{ currentQuestion?.subtitle }}
                            </p>
                        </div>

                        <!-- Options Grid -->
                        <div
                            class="grid gap-3"
                            :class="{
                                'grid-cols-1 md:grid-cols-2':
                                    currentQuestion?.options?.length === 4,
                                'grid-cols-1':
                                    currentQuestion?.options?.length === 3,
                            }"
                        >
                            <button
                                v-for="option in currentQuestion?.options"
                                :key="option.value"
                                @click="selectOption(option.value)"
                                class="group relative p-4 rounded-xl border-2 text-left transition-all duration-200 hover:scale-[1.01]"
                                :class="[
                                    isSelected(option.value)
                                        ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30'
                                        : 'border-gray-200 dark:border-gray-600 hover:border-indigo-300 dark:hover:border-indigo-500 bg-gray-50 dark:bg-gray-700/50',
                                ]"
                            >
                                <div class="flex items-center gap-4">
                                    <div
                                        class="flex-shrink-0 w-10 h-10 rounded-xl flex items-center justify-center transition-colors"
                                        :class="[
                                            isSelected(option.value)
                                                ? 'bg-indigo-500 text-white'
                                                : 'bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/50 group-hover:text-indigo-600 dark:group-hover:text-indigo-400',
                                        ]"
                                    >
                                        <component
                                            :is="getIcon(option.icon)"
                                            :size="20"
                                        />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3
                                            class="font-medium transition-colors"
                                            :class="[
                                                isSelected(option.value)
                                                    ? 'text-indigo-700 dark:text-indigo-300'
                                                    : 'text-gray-900 dark:text-white',
                                            ]"
                                        >
                                            {{ option.label }}
                                        </h3>
                                        <p
                                            class="text-sm mt-0.5"
                                            :class="[
                                                isSelected(option.value)
                                                    ? 'text-indigo-600 dark:text-indigo-400'
                                                    : 'text-gray-500 dark:text-gray-400',
                                            ]"
                                        >
                                            {{ option.description }}
                                        </p>
                                    </div>
                                    <div
                                        v-if="isSelected(option.value)"
                                        class="flex-shrink-0 w-6 h-6 rounded-full bg-indigo-500 flex items-center justify-center"
                                    >
                                        <Check :size="14" class="text-white" />
                                    </div>
                                    <ArrowRight
                                        v-else
                                        :size="16"
                                        class="flex-shrink-0 text-gray-300 dark:text-gray-600 group-hover:text-indigo-400 transition-colors"
                                    />
                                </div>
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>

            <!-- Navigation -->
            <div class="mt-6">
                <div class="flex items-center justify-center gap-4">
                    <button
                        v-if="canGoBack"
                        @click="goBack"
                        class="absolute left-0 flex items-center gap-2 px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800"
                    >
                        <ChevronLeft :size="18" />
                        <span>Wstecz</span>
                    </button>

                    <p class="text-sm text-gray-500 dark:text-gray-400 text-center">
                        <span v-if="!isLastStep">
                            Wybierz opcję, aby przejść dalej
                        </span>
                        <span v-else class="text-indigo-600 dark:text-indigo-400">
                            Ostatnie pytanie!
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>

<style scoped>
.delay-100 {
    animation-delay: 100ms;
}

.delay-200 {
    animation-delay: 200ms;
}
</style>
