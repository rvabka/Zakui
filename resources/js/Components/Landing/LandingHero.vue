<script setup>
import { Link } from "@inertiajs/vue3";
import Button from "@/Components/Button.vue";
import {
    BookOpen,
    FileText,
    HelpCircle,
    Layers,
    Bell,
    Headphones,
} from "lucide-vue-next";
import { onMounted, ref } from "vue";

defineProps({
    authenticated: Boolean,
});

const isVisible = ref(false);

onMounted(() => {
    setTimeout(() => {
        isVisible.value = true;
    }, 100);
});

const floatingCards = [
    {
        title: "Notatki",
        icon: BookOpen,
        position: "top-12 -left-32",
        rotation: "-rotate-6",
        color: "bg-[#4238CA]/10 text-[#4238CA]",
        delay: "0.8s",
        duration: "6s",
    },
    {
        title: "Podcast",
        icon: Headphones,
        position: "bottom-32 -left-32",
        rotation: "rotate-3",
        color: "bg-green-100 text-green-600",
        delay: "1s",
        duration: "7s",
    },
    {
        title: "Quiz",
        icon: HelpCircle,
        position: "top-20 -right-28",
        rotation: "rotate-6",
        color: "bg-yellow-100 text-yellow-600",
        delay: "0.6s",
        duration: "5s",
    },
    {
        title: "Fiszki",
        icon: Layers,
        position: "bottom-24 -right-32",
        rotation: "-rotate-3",
        color: "bg-purple-100 text-purple-600",
        delay: "1.2s",
        duration: "8s",
    },
];
</script>

<template>
    <section
        class="relative overflow-hidden bg-dots flex items-center py-8 lg:py-0"
        style="min-height: calc(100vh - 64px)"
    >
        <!-- Animated gradient blobs -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="blob blob-1"></div>
            <div class="blob blob-2"></div>
            <div class="blob blob-3"></div>
        </div>

        <!-- Gradient overlay -->
        <div
            class="absolute inset-0 bg-gradient-to-b from-transparent via-[#f6f6f8]/30 to-[#f6f6f8] pointer-events-none"
        ></div>

        <div
            class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-6 lg:gap-12 items-center w-full"
        >
            <!-- Left content -->
            <div
                class="flex flex-col items-center lg:items-start text-center lg:text-left z-20"
                :class="{ 'animate-fade-in-up': isVisible }"
            >
                <!-- Badge -->
                <div
                    class="mb-4 animate-bounce-in"
                    style="animation-delay: 0.2s"
                >
                    <div
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/80 backdrop-blur-sm border border-slate-200 shadow-sm hover:shadow-md transition-shadow cursor-default"
                    >
                        <span class="relative flex h-2 w-2">
                            <span
                                class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#4238CA]/60 opacity-75"
                            ></span>
                            <span
                                class="relative inline-flex rounded-full h-2 w-2 bg-[#4238CA]"
                            ></span>
                        </span>
                        <span
                            class="text-[#4238CA] font-bold tracking-tight text-sm uppercase"
                            >Nowość</span
                        >
                        <span class="text-slate-600 text-sm"
                            >AI Learning Assistant</span
                        >
                    </div>
                </div>

                <!-- Heading -->
                <h1
                    class="text-4xl sm:text-5xl lg:text-6xl font-bold leading-tight tracking-tight text-slate-900 mb-4"
                    :class="{ 'animate-fade-in-up': isVisible }"
                    style="animation-delay: 0.3s"
                >
                    Nie trać czasu na przepisywanie. <br />
                    <span
                        class="text-transparent bg-clip-text bg-gradient-to-r from-[#4238CA] to-[#6366f1] animate-gradient"
                        >Ucz się od razu.</span
                    >
                </h1>

                <!-- Description -->
                <p
                    class="text-lg lg:text-xl text-slate-600 leading-relaxed max-w-xl mb-6"
                    :class="{ 'animate-fade-in-up': isVisible }"
                    style="animation-delay: 0.4s"
                >
                    Zrób zdjęcie notatek lub dodaj PDF, a Zakui przygotuje dla
                    Ciebie gotowe fiszki, zrozumiałe streszczenie i quiz, który
                    sprawdzi Twoją wiedzę.
                </p>

                <!-- CTA -->
                <div
                    class="flex flex-col sm:flex-row items-center gap-4 w-full sm:w-auto"
                    :class="{ 'animate-fade-in-up': isVisible }"
                    style="animation-delay: 0.5s"
                >
                    <Link
                        v-if="!authenticated"
                        :href="route('register')"
                        class="w-full sm:w-auto group"
                    >
                        <button
                            class="w-full sm:w-auto bg-[#4238CA] hover:bg-[#3730a3] text-white px-10 py-4 rounded-xl font-bold text-lg shadow-lg shadow-[#4238CA]/25 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-[#4238CA]/30 group-hover:scale-[1.02] relative overflow-hidden"
                        >
                            <span class="relative z-10">Zacznij za darmo</span>
                            <div
                                class="absolute inset-0 bg-gradient-to-r from-[#4238CA] to-[#6366f1] opacity-0 group-hover:opacity-100 transition-opacity"
                            ></div>
                        </button>
                    </Link>
                    <Link
                        v-else
                        :href="route('dashboard')"
                        class="w-full sm:w-auto group"
                    >
                        <button
                            class="w-full sm:w-auto bg-[#4238CA] hover:bg-[#3730a3] text-white px-10 py-4 rounded-xl font-bold text-lg shadow-lg shadow-[#4238CA]/25 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-xl hover:shadow-[#4238CA]/30 group-hover:scale-[1.02]"
                        >
                            Przejdź do Dashboard
                        </button>
                    </Link>
                    <span
                        v-if="!authenticated"
                        class="text-sm text-slate-500 font-medium"
                        >Karta kredytowa niepotrzebna</span
                    >
                </div>

                <!-- Social proof -->
                <div
                    class="mt-6 flex items-center gap-4"
                    :class="{ 'animate-fade-in-up': isVisible }"
                    style="animation-delay: 0.6s"
                >
                    <div class="flex -space-x-2">
                        <div
                            class="w-10 h-10 rounded-full bg-gradient-to-br from-[#4238CA]/70 to-[#4238CA] border-2 border-white shadow-sm"
                        ></div>
                        <div
                            class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-400 to-purple-600 border-2 border-white shadow-sm"
                        ></div>
                        <div
                            class="w-10 h-10 rounded-full bg-gradient-to-br from-pink-400 to-pink-600 border-2 border-white shadow-sm"
                        ></div>
                    </div>
                    <div class="text-base text-slate-600">
                        <span class="font-bold text-slate-900">5,000+</span>
                        uczniów już korzysta z Zakui
                    </div>
                </div>
            </div>

            <!-- Right - Phone mockup -->
            <div
                class="relative w-full flex justify-center lg:justify-center"
                :class="{ 'animate-fade-in-right': isVisible }"
                style="animation-delay: 0.4s"
            >
                <!-- Glow effect behind phone -->
                <div
                    class="absolute inset-0 flex items-center justify-center lg:justify-end pointer-events-none"
                >
                    <div
                        class="w-[350px] h-[450px] bg-[#4238CA]/20 rounded-full blur-3xl animate-pulse-slow"
                    ></div>
                </div>

                <!-- Phone wrapper for floating cards positioning -->
                <div class="relative">
                    <!-- Phone -->
                    <div
                        class="relative z-10 w-[240px] sm:w-[260px] lg:w-[325px] aspect-[9/19] bg-slate-900 rounded-[2.5rem] border-[6px] border-slate-800 shadow-2xl overflow-hidden phone-float"
                    >
                        <div
                            class="w-full h-full bg-white flex flex-col relative"
                            style="
                                background: linear-gradient(
                                    135deg,
                                    #4f46e5 0%,
                                    #818cf8 50%,
                                    #c084fc 100%
                                );
                            "
                        >
                            <div
                                class="absolute inset-0 bg-gradient-to-b from-slate-900/10 via-transparent to-slate-900/60"
                            ></div>

                            <!-- Shimmer effect -->
                            <div class="absolute inset-0 shimmer"></div>

                            <!-- Phone header -->
                            <div
                                class="absolute top-8 sm:top-10 left-4 sm:left-5 right-4 sm:right-5 flex justify-between items-center text-white"
                            >
                                <div>
                                    <h3 class="font-bold text-lg sm:text-xl">
                                        Witaj, Alex!
                                    </h3>
                                    <p class="text-xs sm:text-sm text-white/80">
                                        Gotowy na naukę?
                                    </p>
                                </div>
                                <div
                                    class="w-8 h-8 sm:w-10 sm:h-10 bg-white/20 backdrop-blur-md rounded-full flex items-center justify-center"
                                >
                                    <Bell :size="16" class="text-white" />
                                </div>
                            </div>

                            <!-- Stats cards -->
                            <div
                                class="absolute top-24 sm:top-28 left-3 sm:left-5 right-3 sm:right-5 grid grid-cols-3 gap-1.5 sm:gap-2"
                            >
                                <div
                                    class="bg-white/15 backdrop-blur-sm rounded-xl p-1.5 sm:p-3 border border-white/10"
                                >
                                    <p
                                        class="text-white/70 text-[10px] sm:text-xs"
                                    >
                                        Fiszki
                                    </p>
                                    <p
                                        class="text-white font-bold text-sm sm:text-lg"
                                    >
                                        247
                                    </p>
                                </div>
                                <div
                                    class="bg-white/15 backdrop-blur-sm rounded-xl p-1.5 sm:p-3 border border-white/10"
                                >
                                    <p
                                        class="text-white/70 text-[10px] sm:text-xs"
                                    >
                                        Quizy
                                    </p>
                                    <p
                                        class="text-white font-bold text-sm sm:text-lg"
                                    >
                                        12
                                    </p>
                                </div>
                                <div
                                    class="bg-white/15 backdrop-blur-sm rounded-xl p-1.5 sm:p-3 border border-white/10"
                                >
                                    <div class="flex items-center gap-1">
                                        <Headphones
                                            :size="10"
                                            class="text-green-400 sm:hidden"
                                        />
                                        <Headphones
                                            :size="12"
                                            class="text-green-400 hidden sm:block"
                                        />
                                        <p
                                            class="text-white/70 text-[10px] sm:text-xs"
                                        >
                                            Podcast
                                        </p>
                                    </div>
                                    <p
                                        class="text-white font-bold text-sm sm:text-lg"
                                    >
                                        8
                                    </p>
                                </div>
                            </div>

                            <!-- Streak card -->
                            <div
                                class="absolute bottom-4 sm:bottom-6 left-3 sm:left-4 right-3 sm:right-4 bg-white/15 backdrop-blur-md border border-white/20 p-3 sm:p-4 rounded-2xl shadow-lg"
                            >
                                <div
                                    class="flex justify-between items-center mb-2"
                                >
                                    <span
                                        class="text-white text-xs sm:text-sm font-bold"
                                        >Dzisiejszy streak</span
                                    >
                                    <span
                                        class="text-[#4238CA] bg-white px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-bold shadow-sm"
                                        >🔥 12 dni</span
                                    >
                                </div>
                                <div
                                    class="flex justify-between gap-1 sm:gap-1.5 mt-2"
                                >
                                    <div
                                        class="h-5 sm:h-7 w-full bg-white/30 rounded-md"
                                    ></div>
                                    <div
                                        class="h-5 sm:h-7 w-full bg-white/30 rounded-md"
                                    ></div>
                                    <div
                                        class="h-5 sm:h-7 w-full bg-white rounded-md shadow-sm animate-pulse"
                                    ></div>
                                    <div
                                        class="h-5 sm:h-7 w-full bg-white/20 rounded-md"
                                    ></div>
                                    <div
                                        class="h-5 sm:h-7 w-full bg-white/20 rounded-md"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <!-- Notch -->
                        <div
                            class="absolute top-0 left-1/2 transform -translate-x-1/2 w-1/3 h-5 sm:h-6 bg-slate-900 rounded-b-2xl z-20"
                        ></div>
                    </div>

                    <!-- Floating cards - now positioned relative to phone wrapper -->
                    <div
                        v-for="(card, index) in floatingCards"
                        :key="card.title"
                        :class="[
                            'absolute bg-white/95 backdrop-blur-sm p-3 rounded-xl shadow-lg shadow-slate-900/10 w-32 lg:w-36 z-20 hidden lg:block card-float border border-slate-100',
                            card.position,
                            card.rotation,
                        ]"
                        :style="{
                            animationDelay: card.delay,
                        }"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                :class="[
                                    'w-8 h-8 rounded-lg flex items-center justify-center',
                                    card.color,
                                ]"
                            >
                                <component :is="card.icon" :size="16" />
                            </div>
                            <div>
                                <h3
                                    class="font-semibold text-sm text-slate-900"
                                >
                                    {{ card.title }}
                                </h3>
                                <div
                                    class="h-1.5 w-12 bg-slate-200 rounded-full mt-1"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scroll indicator -->
        <div
            class="absolute bottom-4 left-1/2 -translate-x-1/2 animate-bounce hidden lg:block"
        >
            <div
                class="w-6 h-10 border-2 border-slate-400 rounded-full flex justify-center pt-2"
            >
                <div
                    class="w-1.5 h-3 bg-slate-400 rounded-full animate-scroll-down"
                ></div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.bg-dots {
    background-color: #f6f6f8;
    background-image: radial-gradient(#94a3b8 1px, transparent 1px);
    background-size: 20px 20px;
}

/* Animated gradient blobs */
.blob {
    position: absolute;
    border-radius: 50%;
    filter: blur(60px);
    opacity: 0.5;
    animation: blob-move 20s ease-in-out infinite;
}

.blob-1 {
    width: 400px;
    height: 400px;
    background: linear-gradient(135deg, #818cf8 0%, #c084fc 100%);
    top: -100px;
    right: 10%;
    animation-delay: 0s;
}

.blob-2 {
    width: 350px;
    height: 350px;
    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    bottom: -50px;
    left: 10%;
    animation-delay: -5s;
}

.blob-3 {
    width: 300px;
    height: 300px;
    background: linear-gradient(135deg, #a5b4fc 0%, #c4b5fd 100%);
    top: 50%;
    left: 50%;
    animation-delay: -10s;
}

@keyframes blob-move {
    0%,
    100% {
        transform: translate(0, 0) scale(1);
    }
    25% {
        transform: translate(30px, -50px) scale(1.1);
    }
    50% {
        transform: translate(-20px, 20px) scale(0.9);
    }
    75% {
        transform: translate(20px, 40px) scale(1.05);
    }
}

/* Phone floating animation */
.phone-float {
    animation: phone-float 6s ease-in-out infinite;
}

@keyframes phone-float {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

/* Card floating animation */
.card-float {
    animation: card-float 5s ease-in-out infinite;
}

@keyframes card-float {
    0%,
    100% {
        transform: translateY(0) rotate(var(--tw-rotate));
    }
    50% {
        transform: translateY(-12px) rotate(var(--tw-rotate));
    }
}

/* Shimmer effect */
.shimmer {
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255, 255, 255, 0.1) 50%,
        transparent 100%
    );
    animation: shimmer 3s ease-in-out infinite;
}

@keyframes shimmer {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(100%);
    }
}

/* Fade in animations */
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

.animate-fade-in-right {
    animation: fade-in-right 0.8s ease-out forwards;
    opacity: 0;
}

@keyframes fade-in-right {
    from {
        opacity: 0;
        transform: translateX(50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Bounce in animation */
.animate-bounce-in {
    animation: bounce-in 0.6s ease-out forwards;
    opacity: 0;
}

@keyframes bounce-in {
    0% {
        opacity: 0;
        transform: scale(0.3);
    }
    50% {
        transform: scale(1.05);
    }
    70% {
        transform: scale(0.9);
    }
    100% {
        opacity: 1;
        transform: scale(1);
    }
}

/* Gradient text animation */
.animate-gradient {
    background-size: 200% 200%;
    animation: gradient-shift 3s ease infinite;
}

@keyframes gradient-shift {
    0%,
    100% {
        background-position: 0% 50%;
    }
    50% {
        background-position: 100% 50%;
    }
}

/* Pulse slow */
.animate-pulse-slow {
    animation: pulse-slow 4s ease-in-out infinite;
}

@keyframes pulse-slow {
    0%,
    100% {
        opacity: 0.3;
        transform: scale(1);
    }
    50% {
        opacity: 0.5;
        transform: scale(1.1);
    }
}

/* Scroll down indicator */
.animate-scroll-down {
    animation: scroll-down 1.5s ease-in-out infinite;
}

@keyframes scroll-down {
    0%,
    100% {
        transform: translateY(0);
        opacity: 1;
    }
    50% {
        transform: translateY(8px);
        opacity: 0.3;
    }
}
</style>
