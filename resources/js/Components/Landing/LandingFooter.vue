<script setup>
import { Link } from "@inertiajs/vue3";
import { Heart, Twitter, Instagram, Linkedin } from "lucide-vue-next";
import { onMounted, onUnmounted, ref } from "vue";

const sectionRef = ref(null);
const isVisible = ref(false);

const productLinks = [
    { name: "Funkcje", href: "#" },
    { name: "Cennik", href: "#" },
    { name: "Dla szkół", href: "#" },
    { name: "Roadmapa", href: "#" },
];

const companyLinks = [
    { name: "O nas", href: "#" },
    { name: "Kariera", href: "#" },
    { name: "Blog", href: "#" },
    { name: "Kontakt", href: "#" },
];

const legalLinks = [
    { name: "Polityka prywatności", href: "#" },
    { name: "Regulamin", href: "#" },
    { name: "Cookies", href: "#" },
];

const socialLinks = [
    { icon: Twitter, href: "#", label: "Twitter" },
    { icon: Instagram, href: "#", label: "Instagram" },
    { icon: Linkedin, href: "#", label: "LinkedIn" },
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
    <footer
        ref="sectionRef"
        class="bg-slate-900 text-slate-300 py-16 border-t border-slate-800 overflow-hidden"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mb-12">
                <!-- Brand -->
                <div
                    class="col-span-2 md:col-span-1"
                    :class="{ 'animate-fade-in-up': isVisible }"
                >
                    <Link
                        href="/"
                        class="text-2xl font-bold text-white mb-4 block hover:text-[#4238CA] transition-colors"
                        >Zakui</Link
                    >
                    <p class="text-sm text-slate-400 mb-4">
                        Inteligentny asystent edukacyjny, który zmienia sposób w
                        jaki się uczysz.
                    </p>
                    <div class="flex gap-3">
                        <a
                            v-for="social in socialLinks"
                            :key="social.label"
                            :href="social.href"
                            :aria-label="social.label"
                            class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-[#4238CA] hover:text-white transition-all duration-300 hover:-translate-y-1"
                        >
                            <component :is="social.icon" :size="18" />
                        </a>
                    </div>
                </div>

                <!-- Product -->
                <div
                    :class="{ 'animate-fade-in-up': isVisible }"
                    style="animation-delay: 0.1s"
                >
                    <h4 class="font-bold text-white mb-4">Produkt</h4>
                    <ul class="space-y-2 text-sm">
                        <li v-for="link in productLinks" :key="link.name">
                            <a
                                :href="link.href"
                                class="hover:text-[#4238CA] transition-colors inline-block hover:translate-x-1 duration-200"
                            >
                                {{ link.name }}
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Company -->
                <div
                    :class="{ 'animate-fade-in-up': isVisible }"
                    style="animation-delay: 0.2s"
                >
                    <h4 class="font-bold text-white mb-4">Firma</h4>
                    <ul class="space-y-2 text-sm">
                        <li v-for="link in companyLinks" :key="link.name">
                            <a
                                :href="link.href"
                                class="hover:text-[#4238CA] transition-colors inline-block hover:translate-x-1 duration-200"
                            >
                                {{ link.name }}
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Legal -->
                <div
                    :class="{ 'animate-fade-in-up': isVisible }"
                    style="animation-delay: 0.3s"
                >
                    <h4 class="font-bold text-white mb-4">Prawne</h4>
                    <ul class="space-y-2 text-sm">
                        <li v-for="link in legalLinks" :key="link.name">
                            <a
                                :href="link.href"
                                class="hover:text-[#4238CA] transition-colors inline-block hover:translate-x-1 duration-200"
                            >
                                {{ link.name }}
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Bottom -->
            <div
                class="border-t border-slate-800 pt-8 flex flex-col md:flex-row justify-between items-center gap-4"
                :class="{ 'animate-fade-in-up': isVisible }"
                style="animation-delay: 0.4s"
            >
                <p class="text-sm text-slate-500">
                    © {{ new Date().getFullYear() }} Zakui App. Wszelkie prawa
                    zastrzeżone.
                </p>
                <div class="flex items-center gap-2 text-sm text-slate-500">
                    <span>Made with</span>
                    <Heart
                        :size="14"
                        class="text-red-500 animate-pulse"
                        fill="currentColor"
                    />
                    <span>for students</span>
                </div>
            </div>
        </div>
    </footer>
</template>

<style scoped>
.animate-fade-in-up {
    animation: fade-in-up 0.8s ease-out forwards;
    opacity: 0;
}

@keyframes fade-in-up {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
