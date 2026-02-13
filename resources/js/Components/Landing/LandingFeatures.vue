<script setup>
import {
    Calendar,
    Brain,
    Timer,
    HelpCircle,
    FileText,
    TrendingUp,
} from "lucide-vue-next";
import { onMounted, onUnmounted, ref } from "vue";

const sectionRef = ref(null);
const isVisible = ref(false);

const features = [
    {
        icon: Calendar,
        title: "Spaced Repetition",
        description:
            "Algorytm, który planuje powtórki dokładnie wtedy, gdy zaczynasz zapominać materiał.",
    },
    {
        icon: Brain,
        title: "Asystent AI",
        description:
            "Twój osobisty korepetytor dostępny 24/7. Wyjaśni każde zagadnienie.",
    },
    {
        icon: Timer,
        title: "Focus Timer",
        description:
            "Wbudowany timer Pomodoro pomaga utrzymać koncentrację podczas sesji nauki.",
    },
    {
        icon: HelpCircle,
        title: "Quizy z wyjaśnieniami",
        description:
            "Sprawdź swoją wiedzę i dowiedz się, dlaczego dana odpowiedź jest poprawna.",
    },
    {
        icon: FileText,
        title: "Wsparcie PDF",
        description:
            "Wgraj całe podręczniki lub skrypty i pozwól AI wyciągnąć z nich to, co najważniejsze.",
    },
    {
        icon: TrendingUp,
        title: "Statystyki postępów",
        description:
            "Śledź swoje wyniki i motywuj się do dalszej pracy widząc, jak rośnie Twoja wiedza.",
    },
];

onMounted(() => {
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    isVisible.value = true;
                }
            });
        },
        { threshold: 0.1 },
    );

    if (sectionRef.value) {
        observer.observe(sectionRef.value);
    }

    onUnmounted(() => observer.disconnect());
});
</script>

<template>
    <section
        ref="sectionRef"
        class="py-20 bg-[#f6f6f8] border-t border-slate-200 overflow-hidden"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div
                class="text-center mb-16"
                :class="{ 'animate-fade-in-up': isVisible }"
            >
                <h2
                    class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl mb-4"
                >
                    Wszystko czego potrzebujesz
                </h2>
                <p class="text-lg text-slate-600 max-w-2xl mx-auto">
                    Kompleksowe narzędzia wspierające Twój proces nauki.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div
                    v-for="(feature, index) in features"
                    :key="feature.title"
                    class="group p-8 bg-white rounded-3xl border border-slate-200 hover:border-[#4238CA]/50 transition-all duration-500 shadow-sm hover:shadow-xl hover:-translate-y-2 feature-card"
                    :class="{ 'animate-fade-in-up': isVisible }"
                    :style="{ animationDelay: `${0.1 + index * 0.1}s` }"
                >
                    <div
                        class="w-14 h-14 rounded-2xl bg-[#4238CA]/10 flex items-center justify-center mb-6 group-hover:scale-110 group-hover:bg-[#4238CA] transition-all duration-300"
                    >
                        <component
                            :is="feature.icon"
                            :size="28"
                            class="text-[#4238CA] group-hover:text-white transition-colors duration-300"
                        />
                    </div>
                    <h3
                        class="text-xl font-bold text-slate-900 mb-3 group-hover:text-[#4238CA] transition-colors"
                    >
                        {{ feature.title }}
                    </h3>
                    <p class="text-slate-600 leading-relaxed">
                        {{ feature.description }}
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.animate-fade-in-up {
    animation: fade-in-up 0.8s ease-out forwards;
    opacity: 0;
}

@keyframes fade-in-up {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.feature-card {
    position: relative;
    overflow: hidden;
}

.feature-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(
        90deg,
        transparent,
        rgba(66, 56, 202, 0.05),
        transparent
    );
    transition: left 0.5s ease;
}

.feature-card:hover::before {
    left: 100%;
}
</style>
