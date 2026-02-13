<script setup>
import AuthLayout from "@/Components/AuthLayout.vue";
import Button from "@/Components/Button.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm } from "@inertiajs/vue3";

const form = useForm({
    password: "",
});

const submit = () => {
    form.post(route("password.confirm"), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <AuthLayout title="Potwierdź hasło">
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 border-2 border-[#DDDFDE] dark:border-gray-700"
        >
            <div class="text-center mb-8">
                <h1
                    class="text-3xl font-semibold text-gray-900 dark:text-white mb-2"
                >
                    Potwierdź hasło
                </h1>
                <p class="text-gray-600 dark:text-gray-400">
                    To jest bezpieczny obszar aplikacji. Potwierdź swoje hasło,
                    aby kontynuować.
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <div>
                    <InputLabel for="password" value="Hasło" />
                    <TextInput
                        id="password"
                        type="password"
                        class="mt-1 block w-full"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        autofocus
                        placeholder="••••••••"
                    />
                    <InputError class="mt-2" :message="form.errors.password" />
                </div>

                <Button
                    variant="primary"
                    class="w-full justify-center"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Potwierdź
                </Button>
            </form>
        </div>
    </AuthLayout>
</template>
