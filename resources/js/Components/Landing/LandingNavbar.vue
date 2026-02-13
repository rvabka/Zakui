<script setup>
import { Link } from "@inertiajs/vue3";
import Button from "@/Components/Button.vue";
import { Menu, X } from "lucide-vue-next";
import { ref } from "vue";

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    authenticated: Boolean,
});

const mobileMenuOpen = ref(false);
</script>

<template>
    <nav
        class="fixed top-0 w-full z-50 bg-[#f6f6f8]/90 backdrop-blur-md border-b border-slate-200"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center gap-2">
                    <Link href="/" class="hover:opacity-80 transition-opacity">
                        <img
                            class="h-10 w-auto"
                            src="../../../assets/images/ZakuiLogo.png"
                            alt="Zakui"
                        />
                    </Link>
                </div>
                <div class="flex items-center gap-4">
                    <template v-if="authenticated">
                        <Link :href="route('dashboard')">
                            <Button variant="primary" size="sm">
                                Dashboard
                            </Button>
                        </Link>
                    </template>
                    <template v-else-if="canLogin">
                        <Link :href="route('login')" class="hidden sm:block">
                            <Button variant="ghost" size="sm">
                                Zaloguj się
                            </Button>
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="hidden sm:block"
                        >
                            <Button variant="primary" size="sm">
                                Zarejestruj się
                            </Button>
                        </Link>
                    </template>
                    <button
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="sm:hidden p-2 rounded-md text-slate-600 hover:bg-slate-100 transition-colors"
                    >
                        <Menu v-if="!mobileMenuOpen" :size="24" />
                        <X v-else :size="24" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile menu -->
        <div
            v-if="mobileMenuOpen && !authenticated"
            class="sm:hidden bg-white border-t border-slate-200 px-4 py-4 space-y-2"
        >
            <Link :href="route('login')" class="block w-full">
                <Button variant="ghost" size="sm" class="w-full justify-center">
                    Zaloguj się
                </Button>
            </Link>
            <Link
                v-if="canRegister"
                :href="route('register')"
                class="block w-full"
            >
                <Button
                    variant="primary"
                    size="sm"
                    class="w-full justify-center"
                >
                    Zarejestruj się
                </Button>
            </Link>
        </div>
    </nav>
</template>
