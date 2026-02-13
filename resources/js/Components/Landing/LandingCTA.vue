<script setup>
import { Link } from "@inertiajs/vue3";
import { onMounted, onUnmounted, ref } from "vue";
import { Sparkles } from "lucide-vue-next";

defineProps({
    authenticated: Boolean,
});

const sectionRef = ref(null);
const isVisible = ref(false);

onMounted(() => {
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    isVisible.value = true;
                }
            });
        },
        { threshold: 0.3 },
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
        class="py-20 bg-[#4238CA] overflow-hidden relative"
    >
        <!-- Animated background -->
        <div class="absolute inset-0 overflow-hidden">
            <!-- Floating particles -->
            <div
                v-for="i in 20"
                :key="i"
                class="particle"
                :style="{
                    left: `${Math.random() * 100}%`,
                    animationDelay: `${Math.random() * 5}s`,
                    animationDuration: `${5 + Math.random() * 10}s`,
                }"
            ></div>

            <!-- Gradient orbs -->
            <div
                class="absolute top-0 left-1/4 w-64 h-64 bg-white/10 rounded-full blur-3xl animate-pulse-slow"
            ></div>
            <div
                class="absolute bottom-0 right-1/4 w-96 h-96 bg-white/5 rounded-full blur-3xl animate-pulse-slow"
                style="animation-delay: 2s"
            ></div>
        </div>

        <!-- Pattern overlay -->
        <div
            class="absolute inset-0 opacity-10"
            style="
                background-image: url('data:image/svg+xml,%3Csvg width=&quot;60&quot; height=&quot;60&quot; viewBox=&quot;0 0 60 60&quot; xmlns=&quot;http://www.w3.org/2000/svg&quot;%3E%3Cg fill=&quot;none&quot; fill-rule=&quot;evenodd&quot;%3E%3Cg fill=&quot;%23ffffff&quot; fill-opacity=&quot;0.4&quot;%3E%3Cpath d=&quot;M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z&quot;/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');
            "
        ></div>

        <div class="relative max-w-4xl mx-auto px-4 text-center">
            <div
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 mb-6"
                :class="{ 'animate-bounce-in': isVisible }"
            >
                <Sparkles :size="16" class="text-white" />
                <span class="text-white/90 text-sm font-medium"
                    >Dołącz do 5,000+ uczniów</span
                >
            </div>

            <h2
                class="text-3xl md:text-5xl font-bold text-white mb-6"
                :class="{ 'animate-fade-in-up': isVisible }"
                style="animation-delay: 0.1s"
            >
                Gotowy na lepsze wyniki?
            </h2>
            <p
                class="text-white/80 text-lg mb-8 max-w-2xl mx-auto"
                :class="{ 'animate-fade-in-up': isVisible }"
                style="animation-delay: 0.2s"
            >
                Dołącz do tysięcy uczniów, którzy uczą się szybciej i
                skuteczniej dzięki Zakui.
            </p>
            <Link
                :href="authenticated ? route('dashboard') : route('register')"
                class="inline-block group"
                :class="{ 'animate-fade-in-up': isVisible }"
                style="animation-delay: 0.3s"
            >
                <button
                    class="relative bg-white text-[#4238CA] hover:bg-slate-50 px-8 py-4 rounded-xl font-bold text-lg shadow-xl transition-all duration-300 transform hover:-translate-y-1 hover:shadow-2xl overflow-hidden"
                >
                    <span class="relative z-10">
                        {{
                            authenticated
                                ? "Przejdź do Dashboard"
                                : "Rozpocznij naukę teraz"
                        }}
                    </span>
                    <div
                        class="absolute inset-0 bg-gradient-to-r from-white via-slate-100 to-white opacity-0 group-hover:opacity-100 transition-opacity"
                    ></div>
                </button>
            </Link>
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

.particle {
    position: absolute;
    width: 4px;
    height: 4px;
    background: white;
    border-radius: 50%;
    opacity: 0.3;
    animation: float-up linear infinite;
}

@keyframes float-up {
    0% {
        transform: translateY(100vh) scale(0);
        opacity: 0;
    }
    10% {
        opacity: 0.3;
    }
    90% {
        opacity: 0.3;
    }
    100% {
        transform: translateY(-100px) scale(1);
        opacity: 0;
    }
}
</style>
